<?php

declare(strict_types=1);

namespace App\Services;

/**
 * AnalyticsService (app-php/src/Services/AnalyticsService.php)
 * Tracks real visits, plays, downloads, and AI searches starting strictly from zero.
 */
class AnalyticsService
{
    private string $dataFile;

    public function __construct(string $storageDir)
    {
        $dataDir = rtrim($storageDir, '/\\') . '/data';
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0775, true);
        }
        $this->dataFile = $dataDir . '/analytics.json';
        if (!file_exists($this->dataFile)) {
            $this->save($this->emptyStore());
        }
    }

    public function track(string $eventType): void
    {
        if (!in_array($eventType, ['visits', 'plays', 'downloads', 'aiSearches'], true)) {
            return;
        }
        $store = $this->load();
        $today = gmdate('Y-m-d');
        if (!isset($store['daily'][$today])) {
            $store['daily'][$today] = [
                'visits' => 0,
                'plays' => 0,
                'downloads' => 0,
                'aiSearches' => 0,
            ];
        }
        $store['daily'][$today][$eventType]++;
        $store['totals'][$eventType] = (int) ($store['totals'][$eventType] ?? 0) + 1;
        $this->save($store);
    }

    /**
     * @return array<string, mixed>
     */
    public function getSummary(): array
    {
        $store = $this->load();
        $series = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = gmdate('Y-m-d', strtotime("-{$i} days"));
            $label = gmdate('d/m', strtotime("-{$i} days"));
            $row = $store['daily'][$day] ?? ['visits' => 0, 'plays' => 0, 'downloads' => 0, 'aiSearches' => 0];
            $series[] = [
                'day' => $day,
                'label' => $label,
                'visits' => (int) ($row['visits'] ?? 0),
                'plays' => (int) ($row['plays'] ?? 0),
                'downloads' => (int) ($row['downloads'] ?? 0),
                'aiSearches' => (int) ($row['aiSearches'] ?? 0),
            ];
        }
        return [
            'totals' => $store['totals'],
            'series' => $series,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function load(): array
    {
        $raw = @file_get_contents($this->dataFile);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($decoded) ? $decoded : $this->emptyStore();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function save(array $data): void
    {
        file_put_contents(
            $this->dataFile,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyStore(): array
    {
        return [
            'totals' => [
                'visits' => 0,
                'plays' => 0,
                'downloads' => 0,
                'aiSearches' => 0,
            ],
            'daily' => [],
        ];
    }
}
