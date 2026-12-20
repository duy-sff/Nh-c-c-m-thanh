<?php

declare(strict_types=1);

namespace App\Models;

/**
 * SampleRepository (app-php/src/Models/SampleRepository.php)
 * Manages the sound sample catalog, multi-note instrument grouping, filtering, and persistence.
 */
class SampleRepository
{
    public const FAMILIES = ['Dây', 'Phím', 'Hơi', 'Gõ', 'Dân tộc'];

    private string $dataFile;

    public function __construct(string $storageDir)
    {
        $dataDir = rtrim($storageDir, '/\\') . '/data';
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0775, true);
        }
        $this->dataFile = $dataDir . '/samples.json';
        if (!file_exists($this->dataFile)) {
            $this->saveAll($this->defaultSeedSamples());
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $raw = @file_get_contents($this->dataFile);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($decoded) ? $decoded : $this->defaultSeedSamples();
    }

    /**
     * @param array<int, array<string, mixed>> $samples
     */
    public function saveAll(array $samples): void
    {
        file_put_contents(
            $this->dataFile,
            json_encode(array_values($samples), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(string $id): ?array
    {
        foreach ($this->getAll() as $sample) {
            if (($sample['id'] ?? '') === $id) {
                return $sample;
            }
        }
        return null;
    }

    /**
     * @param array<string, mixed> $sample
     */
    public function create(array $sample): void
    {
        $samples = $this->getAll();
        array_unshift($samples, $sample);
        $this->saveAll($samples);
    }

    /**
     * @param array<string, mixed> $updates
     */
    public function update(string $id, array $updates): bool
    {
        $samples = $this->getAll();
        $found = false;
        foreach ($samples as &$sample) {
            if (($sample['id'] ?? '') === $id) {
                foreach ($updates as $key => $value) {
                    $sample[$key] = $value;
                }
                $found = true;
                break;
            }
        }
        unset($sample);
        if ($found) {
            $this->saveAll($samples);
        }
        return $found;
    }

    public function delete(string $id): bool
    {
        $samples = $this->getAll();
        $filtered = array_values(array_filter(
            $samples,
            static fn(array $s): bool => ($s['id'] ?? '') !== $id
        ));
        if (count($filtered) === count($samples)) {
            return false;
        }
        $this->saveAll($filtered);
        return true;
    }

    public function incrementCounter(string $id, string $field): void
    {
        if (!in_array($field, ['playCount', 'downloadCount'], true)) {
            return;
        }
        $samples = $this->getAll();
        foreach ($samples as &$sample) {
            if (($sample['id'] ?? '') === $id) {
                $sample[$field] = (int) ($sample[$field] ?? 0) + 1;
                $this->saveAll($samples);
                return;
            }
        }
    }

    public function rebuildIndex(): int
    {
        $samples = $this->getAll();
        $indexed = 0;
        foreach ($samples as &$sample) {
            $sample['indexed'] = ($sample['status'] ?? '') === 'published';
            if ($sample['indexed']) {
                $indexed++;
            }
        }
        unset($sample);
        $this->saveAll($samples);
        return $indexed;
    }

    /**
     * @param array<int, array<string, mixed>> $samples
     * @return array<int, array<string, mixed>>
     */
    public function filterPublished(
        array $samples,
        string $search = '',
        string $family = 'Tất cả',
        string $pitch = 'Tất cả'
    ): array {
        $q = mb_strtolower(trim($search));
        return array_values(array_filter($samples, static function (array $s) use ($q, $family, $pitch): bool {
            if (($s['status'] ?? '') !== 'published') {
                return false;
            }
            if ($family !== 'Tất cả' && ($s['family'] ?? '') !== $family) {
                return false;
            }
            if ($pitch !== 'Tất cả' && ($s['pitch'] ?? '') !== $pitch) {
                return false;
            }
            if ($q !== '') {
                $haystack = mb_strtolower(
                    ($s['title'] ?? '') . ' ' .
                    ($s['instrumentName'] ?? '') . ' ' .
                    ($s['pitch'] ?? '') . ' ' .
                    ($s['family'] ?? '')
                );
                if (!str_contains($haystack, $q)) {
                    return false;
                }
            }
            return true;
        }));
    }

    /**
     * @param array<int, array<string, mixed>> $samples
     * @return array<int, array<string, mixed>>
     */
    public function groupByInstrument(array $samples): array
    {
        $map = [];
        foreach ($samples as $sample) {
            $name = trim((string) ($sample['instrumentName'] ?? 'Khác'));
            $family = (string) ($sample['family'] ?? 'Dây');
            $key = $family . '::' . mb_strtolower($name);

            if (!isset($map[$key])) {
                $map[$key] = [
                    'key' => $key,
                    'instrumentName' => $name,
                    'family' => $family,
                    'image' => (string) ($sample['image'] ?? ''),
                    'notes' => [],
                    'totalPlays' => 0,
                    'totalDownloads' => 0,
                    'source' => (string) ($sample['source'] ?? ''),
                    'license' => (string) ($sample['license'] ?? ''),
                ];
            }

            $map[$key]['notes'][] = $sample;
            $map[$key]['totalPlays'] += (int) ($sample['playCount'] ?? 0);
            $map[$key]['totalDownloads'] += (int) ($sample['downloadCount'] ?? 0);
        }

        foreach ($map as &$group) {
            usort(
                $group['notes'],
                static fn(array $a, array $b): int => ((float) ($a['frequencyHz'] ?? 0)) <=> ((float) ($b['frequencyHz'] ?? 0))
            );
        }
        unset($group);

        $groups = array_values($map);
        usort(
            $groups,
            static fn(array $a, array $b): int => $b['totalPlays'] <=> $a['totalPlays']
        );
        return $groups;
    }

    /**
     * @param array<int, array<string, mixed>> $samples
     * @return array<int, string>
     */
    public function listAvailablePitches(array $samples): array
    {
        $map = [];
        foreach ($samples as $s) {
            $pitch = (string) ($s['pitch'] ?? '');
            $freq = (float) ($s['frequencyHz'] ?? 0);
            if ($pitch !== '' && (!isset($map[$pitch]) || $map[$pitch] > $freq)) {
                $map[$pitch] = $freq;
            }
        }
        asort($map);
        return array_merge(['Tất cả'], array_keys($map));
    }

    /**
     * Curated multi-note catalog with all counters strictly initialized to 0.
     *
     * @return array<int, array<string, mixed>>
     */
    private function defaultSeedSamples(): array
    {
        $instruments = [
            [
                'slug' => 'guitar-acoustic',
                'name' => 'Guitar Acoustic',
                'family' => 'Dây',
                'source' => 'Thu mẫu phòng thu Âm Sắc (Mono WAV)',
                'license' => 'CC BY 4.0',
                'image' => '/assets/images/guitar_acoustic.jpg',
                'variant' => 1,
                'notes' => [
                    ['E3', 164.81], ['G3', 196.00], ['A3', 220.00],
                    ['C4', 261.63], ['D4', 293.66], ['E4', 329.63],
                ],
            ],
            [
                'slug' => 'violin-classic',
                'name' => 'Violin cổ điển',
                'family' => 'Dây',
                'source' => 'Bộ lưu trữ dây giao hưởng',
                'license' => 'CC BY 4.0',
                'image' => '/assets/images/violin_classic.jpg',
                'variant' => 2,
                'notes' => [
                    ['G3', 196.00], ['D4', 293.66], ['A4', 440.00],
                    ['C5', 523.25], ['E5', 659.25],
                ],
            ],
            [
                'slug' => 'cello-strings',
                'name' => 'Cello dây trầm',
                'family' => 'Dây',
                'source' => 'Phòng thu giao hưởng Hà Nội',
                'license' => 'CC0 1.0',
                'image' => '/assets/images/cello_strings.jpg',
                'variant' => 2,
                'notes' => [
                    ['C3', 130.81], ['G3', 196.00], ['D4', 293.66], ['A4', 440.00],
                ],
            ],
            [
                'slug' => 'grand-piano',
                'name' => 'Grand Piano Steinway',
                'family' => 'Phím',
                'source' => 'Grand Hall Recording',
                'license' => 'CC BY 4.0',
                'image' => '/assets/images/grand_piano.jpg',
                'variant' => 1,
                'notes' => [
                    ['C4', 261.63], ['D4', 293.66], ['E4', 329.63],
                    ['F4', 349.23], ['G4', 392.00], ['A4', 440.00], ['C5', 523.25],
                ],
            ],
            [
                'slug' => 'dan-tranh',
                'name' => 'Đàn Tranh 16 dây',
                'family' => 'Dân tộc',
                'source' => 'Bộ sưu tập nhạc cụ cổ truyền Việt Nam',
                'license' => 'CC BY 4.0',
                'image' => '/assets/images/dan_tranh.jpg',
                'variant' => 1,
                'notes' => [
                    ['C4', 261.63], ['D4', 293.66], ['G4', 392.00],
                    ['A4', 440.00], ['C5', 523.25], ['D5', 587.33],
                ],
            ],
            [
                'slug' => 'sao-truc',
                'name' => 'Sáo Trúc Việt Nam',
                'family' => 'Dân tộc',
                'source' => 'Bộ sưu tập nhạc cụ cổ truyền Việt Nam',
                'license' => 'CC BY 4.0',
                'image' => '/assets/images/sao_truc.jpg',
                'variant' => 2,
                'notes' => [
                    ['G4', 392.00], ['A4', 440.00], ['C5', 523.25],
                    ['D5', 587.33], ['E5', 659.25],
                ],
            ],
            [
                'slug' => 'concert-flute',
                'name' => 'Sáo Bạc Concert Flute',
                'family' => 'Hơi',
                'source' => 'Phòng thu khí nhạc Âm Sắc',
                'license' => 'CC0 1.0',
                'image' => '/assets/images/concert_flute.jpg',
                'variant' => 1,
                'notes' => [
                    ['C4', 261.63], ['E4', 329.63], ['G4', 392.00],
                    ['A4', 440.00], ['C5', 523.25],
                ],
            ],
            [
                'slug' => 'brass-trumpet',
                'name' => 'Kèn Trumpet đồng',
                'family' => 'Hơi',
                'source' => 'Phòng thu khí nhạc Âm Sắc',
                'license' => 'CC BY 4.0',
                'image' => '/assets/images/brass_trumpet.jpg',
                'variant' => 2,
                'notes' => [
                    ['C4', 261.63], ['E4', 329.63], ['G4', 392.00],
                    ['Bb4', 466.16], ['C5', 523.25],
                ],
            ],
            [
                'slug' => 'snare-drum',
                'name' => 'Trống Snare gỗ phong',
                'family' => 'Gõ',
                'source' => 'Phòng thu bộ gõ mộc',
                'license' => 'CC0 1.0',
                'image' => '/assets/images/snare_drum.jpg',
                'variant' => 1,
                'notes' => [
                    ['D3', 146.83], ['G3', 196.00], ['A3', 220.00], ['C4', 261.63],
                ],
            ],
        ];

        $out = [];
        $index = 1;
        foreach ($instruments as $inst) {
            foreach ($inst['notes'] as [$pitch, $freq]) {
                $id = $inst['slug'] . '-' . strtolower($pitch) . '-' . str_pad((string) $index, 2, '0', STR_PAD_LEFT);
                $out[] = [
                    'id' => $id,
                    'title' => $inst['name'] . ' ' . $pitch . ' #' . str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                    'instrumentName' => $inst['name'],
                    'family' => $inst['family'],
                    'pitch' => $pitch,
                    'frequencyHz' => $freq,
                    'durationSec' => 2.4,
                    'audioUrl' => '/?route=audio&id=' . rawurlencode($id)
                        . '&family=' . rawurlencode($inst['family'])
                        . '&freq=' . rawurlencode((string) $freq)
                        . '&dur=2.4&variant=' . $inst['variant'],
                    'source' => $inst['source'],
                    'license' => $inst['license'],
                    'image' => $inst['image'],
                    'status' => 'published',
                    'uploaderId' => 'system-admin',
                    'uploaderName' => 'Ban biên tập Âm Sắc',
                    'playCount' => 0,
                    'downloadCount' => 0,
                    'indexed' => true,
                ];
                $index++;
            }
        }

        return $out;
    }
}
