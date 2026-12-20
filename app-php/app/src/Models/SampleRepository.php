<?php

declare(strict_types=1);

final class SampleRepository
{
    private StorageManager $storage;
    private string $file;

    public const INSTRUMENT_IMAGES = [
        'guitar-acoustic' => 'images/guitar_acoustic_1797691970234.jpg',
        'violin-classic' => 'images/violin_classic_1797691967641.jpg',
        'cello-strings' => 'images/cello_strings_1797691970341.jpg',
        'grand-piano' => 'images/instrument_piano_1797564712581.jpg',
        'dan-tranh' => 'images/dan_tranh_1797691972406.jpg',
        'sao-truc' => 'images/sao_truc_1797691972409.jpg',
        'concert-flute' => 'images/concert_flute_1797691972292.jpg',
        'brass-trumpet' => 'images/brass_trumpet_1797691973035.jpg',
        'snare-drum' => 'images/instrument_percussion_1797564714296.jpg',
    ];

    public const FAMILY_IMAGES = [
        'Dây' => 'images/instrument_strings_1797564712108.jpg',
        'Phím' => 'images/instrument_piano_1797564712581.jpg',
        'Hơi' => 'images/instrument_wind_1797564712568.jpg',
        'Gõ' => 'images/instrument_percussion_1797564714296.jpg',
        'Dân tộc' => 'images/instrument_traditional_1797564714345.jpg',
    ];

    public function __construct(StorageManager $storage)
    {
        $this->storage = $storage;
        $this->file = $storage->libraryPath('samples.json');
        if (!file_exists($this->file)) {
            $this->saveAll($this->seedCatalog());
        }
    }

    public static function imageForInstrument(string $slug, string $family = 'Dây'): string
    {
        $rel = self::INSTRUMENT_IMAGES[$slug] ?? (self::FAMILY_IMAGES[$family] ?? 'images/hero_acoustic_studio_1797564713508.jpg');
        return AppHelper::asset($rel);
    }

    public static function imageForFamily(string $family): string
    {
        $rel = self::FAMILY_IMAGES[$family] ?? 'images/hero_acoustic_studio_1797564713508.jpg';
        return AppHelper::asset($rel);
    }

    /**
     * Catalog mặc định: 9 nhạc cụ chính với nhiều nốt nhạc riêng biệt.
     * Mọi lượt nghe / lượt tải bắt đầu từ 0 (chỉ thay đổi khi người dùng tương tác thật).
     */
    private function seedCatalog(): array
    {
        $instruments = [
            [
                'slug' => 'guitar-acoustic',
                'name' => 'Guitar Acoustic',
                'family' => 'Dây',
                'source' => 'Thu mẫu phòng thu Âm Sắc (Mono WAV)',
                'license' => 'CC BY 4.0',
                'variant' => 1,
                'notes' => [['E3', 164.81], ['G3', 196.00], ['A3', 220.00], ['C4', 261.63], ['D4', 293.66], ['E4', 329.63]],
            ],
            [
                'slug' => 'violin-classic',
                'name' => 'Violin cổ điển',
                'family' => 'Dây',
                'source' => 'Bộ lưu trữ dây giao hưởng',
                'license' => 'CC BY 4.0',
                'variant' => 2,
                'notes' => [['G3', 196.00], ['D4', 293.66], ['A4', 440.00], ['C5', 523.25], ['E5', 659.25]],
            ],
            [
                'slug' => 'cello-strings',
                'name' => 'Cello dây trầm',
                'family' => 'Dây',
                'source' => 'Phòng thu giao hưởng Hà Nội',
                'license' => 'CC0 1.0',
                'variant' => 2,
                'notes' => [['C3', 130.81], ['G3', 196.00], ['D4', 293.66], ['A4', 440.00]],
            ],
            [
                'slug' => 'grand-piano',
                'name' => 'Grand Piano Steinway',
                'family' => 'Phím',
                'source' => 'Grand Hall Recording',
                'license' => 'CC BY 4.0',
                'variant' => 1,
                'notes' => [['C4', 261.63], ['D4', 293.66], ['E4', 329.63], ['F4', 349.23], ['G4', 392.00], ['A4', 440.00], ['C5', 523.25]],
            ],
            [
                'slug' => 'dan-tranh',
                'name' => 'Đàn Tranh 16 dây',
                'family' => 'Dân tộc',
                'source' => 'Bộ sưu tập nhạc cụ cổ truyền Việt Nam',
                'license' => 'CC BY 4.0',
                'variant' => 1,
                'notes' => [['C4', 261.63], ['D4', 293.66], ['G4', 392.00], ['A4', 440.00], ['C5', 523.25], ['D5', 587.33]],
            ],
            [
                'slug' => 'sao-truc',
                'name' => 'Sáo Trúc Việt Nam',
                'family' => 'Dân tộc',
                'source' => 'Bộ sưu tập nhạc cụ cổ truyền Việt Nam',
                'license' => 'CC BY 4.0',
                'variant' => 2,
                'notes' => [['G4', 392.00], ['A4', 440.00], ['C5', 523.25], ['D5', 587.33], ['E5', 659.25]],
            ],
            [
                'slug' => 'concert-flute',
                'name' => 'Sáo Bạc Concert Flute',
                'family' => 'Hơi',
                'source' => 'Phòng thu khí nhạc Âm Sắc',
                'license' => 'CC0 1.0',
                'variant' => 1,
                'notes' => [['C4', 261.63], ['E4', 329.63], ['G4', 392.00], ['A4', 440.00], ['C5', 523.25]],
            ],
            [
                'slug' => 'brass-trumpet',
                'name' => 'Kèn Trumpet đồng',
                'family' => 'Hơi',
                'source' => 'Phòng thu khí nhạc Âm Sắc',
                'license' => 'CC BY 4.0',
                'variant' => 2,
                'notes' => [['C4', 261.63], ['E4', 329.63], ['G4', 392.00], ['Bb4', 466.16], ['C5', 523.25]],
            ],
            [
                'slug' => 'snare-drum',
                'name' => 'Trống Snare gỗ phong',
                'family' => 'Gõ',
                'source' => 'Phòng thu bộ gõ mộc',
                'license' => 'CC0 1.0',
                'variant' => 1,
                'notes' => [['D3', 146.83], ['G3', 196.00], ['A3', 220.00], ['C4', 261.63]],
            ],
        ];

        $out = [];
        $idx = 1;
        foreach ($instruments as $inst) {
            foreach ($inst['notes'] as [$pitch, $freq]) {
                $num = str_pad((string) $idx, 2, '0', STR_PAD_LEFT);
                $id = $inst['slug'] . '-' . strtolower($pitch) . '-' . $num;
                $out[] = [
                    'id' => $id,
                    'instrumentSlug' => $inst['slug'],
                    'title' => $inst['name'] . ' ' . $pitch . ' #' . $num,
                    'instrumentName' => $inst['name'],
                    'family' => $inst['family'],
                    'pitch' => $pitch,
                    'frequencyHz' => (float) $freq,
                    'durationSec' => 2.4,
                    'audioUrl' => AppHelper::url('audio', [
                        'id' => $id,
                        'family' => $inst['family'],
                        'freq' => (string) $freq,
                        'dur' => '2.4',
                        'variant' => (string) $inst['variant'],
                    ]),
                    'imageUrl' => self::imageForInstrument($inst['slug'], $inst['family']),
                    'source' => $inst['source'],
                    'license' => $inst['license'],
                    'status' => 'published',
                    'uploaderId' => 'system-admin',
                    'uploaderName' => 'Ban biên tập Âm Sắc',
                    'playCount' => 0,
                    'downloadCount' => 0,
                    'indexed' => true,
                    'createdAt' => gmdate('c'),
                ];
                $idx++;
            }
        }
        return $out;
    }

    public function all(): array
    {
        return $this->storage->readJson($this->file, []);
    }

    public function saveAll(array $samples): void
    {
        $this->storage->writeJson($this->file, array_values($samples));
    }

    public function findById(string $id): ?array
    {
        foreach ($this->all() as $s) {
            if (($s['id'] ?? '') === $id) {
                return $s;
            }
        }
        return null;
    }

    public function add(array $sample): array
    {
        $all = $this->all();
        array_unshift($all, $sample);
        $this->saveAll($all);
        return $sample;
    }

    public function update(string $id, array $patch): bool
    {
        $all = $this->all();
        $found = false;
        foreach ($all as &$s) {
            if (($s['id'] ?? '') === $id) {
                foreach ($patch as $k => $v) {
                    $s[$k] = $v;
                }
                $found = true;
                break;
            }
        }
        unset($s);
        if ($found) {
            $this->saveAll($all);
        }
        return $found;
    }

    public function delete(string $id): bool
    {
        $all = $this->all();
        $next = array_values(array_filter($all, static fn(array $s): bool => ($s['id'] ?? '') !== $id));
        if (count($next) === count($all)) {
            return false;
        }
        $this->saveAll($next);
        return true;
    }

    public function incrementCounter(string $id, string $field): void
    {
        if (!in_array($field, ['playCount', 'downloadCount'], true)) {
            return;
        }
        $all = $this->all();
        foreach ($all as &$s) {
            if (($s['id'] ?? '') === $id) {
                $s[$field] = (int) ($s[$field] ?? 0) + 1;
                $this->saveAll($all);
                return;
            }
        }
    }

    public function rebuildIndex(): int
    {
        $all = $this->all();
        $count = 0;
        foreach ($all as &$s) {
            $pub = ($s['status'] ?? '') === 'published';
            $s['indexed'] = $pub;
            if ($pub) {
                $count++;
            }
        }
        unset($s);
        $this->saveAll($all);
        return $count;
    }

    public function filterPublished(string $q = '', string $family = 'Tất cả', string $pitch = 'Tất cả'): array
    {
        $needle = mb_strtolower(trim($q));
        return array_values(array_filter($this->all(), static function (array $s) use ($needle, $family, $pitch): bool {
            if (($s['status'] ?? '') !== 'published') {
                return false;
            }
            if ($family !== 'Tất cả' && $family !== '' && ($s['family'] ?? '') !== $family) {
                return false;
            }
            if ($pitch !== 'Tất cả' && $pitch !== '' && ($s['pitch'] ?? '') !== $pitch) {
                return false;
            }
            if ($needle !== '') {
                $hay = mb_strtolower(
                    ($s['title'] ?? '') . ' ' .
                    ($s['instrumentName'] ?? '') . ' ' .
                    ($s['pitch'] ?? '') . ' ' .
                    ($s['family'] ?? '') . ' ' .
                    ($s['source'] ?? '')
                );
                if (!str_contains($hay, $needle)) {
                    return false;
                }
            }
            return true;
        }));
    }

    public function groupByInstrument(array $samples): array
    {
        $map = [];
        foreach ($samples as $s) {
            $name = trim((string) ($s['instrumentName'] ?? 'Khác'));
            $family = (string) ($s['family'] ?? 'Dây');
            $key = $family . '::' . mb_strtolower($name);
            if (!isset($map[$key])) {
                $slug = (string) ($s['instrumentSlug'] ?? AppHelper::slugify($name));
                $map[$key] = [
                    'key' => $key,
                    'slug' => $slug,
                    'instrumentName' => $name,
                    'family' => $family,
                    'imageUrl' => self::imageForInstrument($slug, $family),
                    'notes' => [],
                    'totalPlays' => 0,
                    'totalDownloads' => 0,
                    'license' => (string) ($s['license'] ?? 'CC BY 4.0'),
                    'source' => (string) ($s['source'] ?? ''),
                ];
            }
            $map[$key]['notes'][] = $s;
            $map[$key]['totalPlays'] += (int) ($s['playCount'] ?? 0);
            $map[$key]['totalDownloads'] += (int) ($s['downloadCount'] ?? 0);
        }
        foreach ($map as &$g) {
            usort(
                $g['notes'],
                static fn(array $a, array $b): int => ((float) ($a['frequencyHz'] ?? 0)) <=> ((float) ($b['frequencyHz'] ?? 0))
            );
        }
        unset($g);
        $groups = array_values($map);
        usort($groups, static fn(array $a, array $b): int => $b['totalPlays'] <=> $a['totalPlays']);
        return $groups;
    }

    public function listPitches(array $samples): array
    {
        $map = [];
        foreach ($samples as $s) {
            $p = (string) ($s['pitch'] ?? '');
            $f = (float) ($s['frequencyHz'] ?? 0);
            if ($p !== '' && (!isset($map[$p]) || $map[$p] > $f)) {
                $map[$p] = $f;
            }
        }
        asort($map);
        return array_merge(['Tất cả'], array_keys($map));
    }
}
