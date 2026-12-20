<?php

declare(strict_types=1);

final class AnalyticsService
{
    private StorageManager $storage;
    private string $file;

    public function __construct(StorageManager $storage)
    {
        $this->storage = $storage;
        $this->file = $storage->libraryPath('analytics.json');
        if (!file_exists($this->file)) {
            $this->storage->writeJson($this->file, [
                'totals' => ['visits' => 0, 'plays' => 0, 'downloads' => 0, 'aiSearches' => 0],
                'daily' => [],
            ]);
        }
    }

    public function track(string $type): void
    {
        if (!in_array($type, ['visits', 'plays', 'downloads', 'aiSearches'], true)) {
            return;
        }
        $store = $this->snapshot();
        $today = gmdate('Y-m-d');
        if (!isset($store['daily'][$today])) {
            $store['daily'][$today] = ['visits' => 0, 'plays' => 0, 'downloads' => 0, 'aiSearches' => 0];
        }
        $store['daily'][$today][$type]++;
        $store['totals'][$type] = (int) ($store['totals'][$type] ?? 0) + 1;
        $this->storage->writeJson($this->file, $store);
    }

    public function snapshot(): array
    {
        return $this->storage->readJson($this->file, [
            'totals' => ['visits' => 0, 'plays' => 0, 'downloads' => 0, 'aiSearches' => 0],
            'daily' => [],
        ]);
    }
}
