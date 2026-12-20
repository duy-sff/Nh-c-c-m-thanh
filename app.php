<?php

declare(strict_types=1);

/**
 * Âm Sắc Studio — Toàn bộ ứng dụng PHP 8+ theo đúng cấu trúc module,
 * được gộp gọn trong MỘT tệp duy nhất: app.php
 *
 * Sơ đồ module tương ứng bên trong tệp:
 *   - storage/                  -> StorageManager (library/, uploads/)
 *   - src/Models/               -> SampleRepository, CommentModel, FeedbackModel, UserModel
 *   - src/Services/             -> AudioStorageService, AudioClassifierService, AnalyticsService
 *   - public/assets/css/        -> AssetsModule::css()
 *   - public/assets/js/         -> AssetsModule::js()
 *   - public/embed/             -> EmbedModule (index.html, embed.js, demo-host.html)
 *   - templates/                -> LayoutTemplate, HomeTemplate, BrowseTemplate, SearchTemplate,
 *                                  CompareTemplate, ContributeTemplate, AuthTemplate, AdminTemplate
 *   - src/Controllers/          -> AuthController, WebController
 *   - tests/                    -> AppTestSuite (CLI: php app.php --test | Admin: ?route=tests)
 *   - public/index.php          -> FrontController (Router & Entrypoint)
 *
 * Chạy nhanh:
 *   php -S 127.0.0.1:8000 app.php
 *   php app.php --test
 *
 * Hoặc đặt trực tiếp vào thư mục htdocs/www của XAMPP/Laragon và mở:
 *   http://localhost/app.php
 *
 * Biến môi trường tùy chọn:
 *   GEMINI_API_KEY   - bật nhận diện nhạc cụ / giai điệu bằng Gemini AI
 *   ADMIN_EMAIL      - khóa quyền Admin đầu tiên cho email chỉ định
 */

// =============================================================================
// 0. CONFIG & HELPERS
// =============================================================================

final class AppConfig
{
    public const APP_NAME = 'Âm Sắc Studio';
    public const FAMILIES = ['Dây', 'Phím', 'Hơi', 'Gõ', 'Dân tộc'];
    public const QUALITY_TAGS = ['Chuẩn phòng thu', 'Ấm & tự nhiên', 'Rõ nét', 'Có tạp âm nhẹ'];
    public const FEEDBACK_REASONS = [
        'Sai họ nhạc cụ',
        'Sai tên nhạc cụ',
        'Sai cao độ / nốt nhạc',
        'Âm sắc không tương đồng',
        'Mẫu tham chiếu kém chất lượng',
    ];
    public const MAX_UPLOAD_BYTES = 6 * 1024 * 1024;
    public const MAX_AI_DURATION_SEC = 5.5;
    public const ALLOWED_AUDIO_EXT = ['wav', 'mp3', 'ogg', 'webm', 'm4a', 'flac'];
    public const ALLOWED_SAMPLE_STATUS = ['published', 'unpublished', 'rejected', 'pending'];
    public const GEMINI_MODEL = 'gemini-3.5-flash-lite';
    public const GEMINI_ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/interactions';
    public const MAX_SAVED_QUERIES = 30;

    public static function geminiApiKey(): string
    {
        return trim((string) getenv('GEMINI_API_KEY'));
    }

    public static function adminEmailEnv(): string
    {
        return trim((string) getenv('ADMIN_EMAIL'));
    }
}

final class AppHelper
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    public static function url(string $route, array $params = []): string
    {
        $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'app.php'));
        $base = ($script === 'index.php' || $script === '') ? '/' : '/' . $script;
        $query = array_merge(['route' => $route], $params);
        return $base . '?' . http_build_query($query);
    }

    public static function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    public static function jsonResponse(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }

    public static function csrfValid(?string $token): bool
    {
        $expected = (string) ($_SESSION['csrf_token'] ?? '');
        return $expected !== '' && is_string($token) && hash_equals($expected, $token);
    }

    public static function requestCsrfToken(?array $jsonBody = null): ?string
    {
        if (!empty($_POST['csrf_token'])) {
            return (string) $_POST['csrf_token'];
        }
        $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (is_string($header) && $header !== '') {
            return $header;
        }
        if (is_array($jsonBody) && !empty($jsonBody['csrf_token'])) {
            return (string) $jsonBody['csrf_token'];
        }
        return null;
    }

    public static function readJsonBody(): array
    {
        $raw = (string) file_get_contents('php://input');
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public static function slugify(string $text): string
    {
        $lower = mb_strtolower(trim($text));
        $clean = preg_replace('/[^a-z0-9]+/i', '-', $lower);
        return trim((string) $clean, '-') ?: 'sample';
    }

    public static function pitchToNumber(string $pitch): float
    {
        $map = ['C' => 0, 'D' => 2, 'E' => 4, 'F' => 5, 'G' => 7, 'A' => 9, 'B' => 11];
        if (!preg_match('/^([A-Ga-g])([#b]?)(-?\d)$/', trim($pitch), $m)) {
            return 0.0;
        }
        $semi = $map[strtoupper($m[1])] ?? 0;
        if ($m[2] === '#') {
            $semi += 1;
        } elseif ($m[2] === 'b') {
            $semi -= 1;
        }
        $octave = (int) $m[3];
        return ($octave + 1) * 12 + $semi;
    }
}

// =============================================================================
// 1. MODULE: storage/  (library/ & uploads/)
// =============================================================================

final class StorageManager
{
    private string $baseDir;
    private string $libraryDir;
    private string $uploadsDir;
    private string $queriesDir;

    public function __construct(?string $preferredBase = null)
    {
        $base = $preferredBase ?? (__DIR__ . '/storage');
        $library = $base . '/library';
        $uploads = $base . '/uploads';
        $queries = $library . '/queries';

        if (!$this->ensureDir($library)) {
            $base = rtrim(sys_get_temp_dir(), '/\\') . '/amsac_studio';
            $library = $base . '/library';
            $uploads = $base . '/uploads';
            $queries = $library . '/queries';
            $this->ensureDir($library);
        }
        $this->ensureDir($uploads);
        $this->ensureDir($queries);

        $this->baseDir = $base;
        $this->libraryDir = $library;
        $this->uploadsDir = $uploads;
        $this->queriesDir = $queries;
    }

    private function ensureDir(string $dir): bool
    {
        return is_dir($dir) || @mkdir($dir, 0775, true);
    }

    public function baseDir(): string
    {
        return $this->baseDir;
    }

    public function libraryPath(string $filename): string
    {
        return $this->libraryDir . '/' . basename($filename);
    }

    public function uploadsDir(): string
    {
        return $this->uploadsDir;
    }

    public function queriesDir(): string
    {
        return $this->queriesDir;
    }

    public function readJson(string $path, array $default = []): array
    {
        if (!is_file($path)) {
            return $default;
        }
        $raw = @file_get_contents($path);
        if (!is_string($raw) || $raw === '') {
            return $default;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : $default;
    }

    public function writeJson(string $path, array $data): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($encoded === false) {
            throw new RuntimeException('Không thể mã hóa dữ liệu JSON.');
        }
        file_put_contents($path, $encoded, LOCK_EX);
    }
}

// =============================================================================
// 2. MODULE: src/Models/
// =============================================================================

final class SampleRepository
{
    private StorageManager $storage;
    private string $file;

    public function __construct(StorageManager $storage)
    {
        $this->storage = $storage;
        $this->file = $storage->libraryPath('samples.json');
        if (!file_exists($this->file)) {
            $this->saveAll($this->seedCatalog());
        }
    }

    /**
     * Catalog mặc định: 9 nhạc cụ chính với nhiều nốt nhạc riêng biệt.
     * Mọi lượt nghe / lượt tải bắt đầu từ 0 (chỉ thay đổi khi người dùng nghe/tải thật).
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

    /**
     * Hình minh họa SVG riêng biệt, chính xác cho từng loại nhạc cụ (không bị trùng ảnh/sai nhạc cụ).
     */
    public static function instrumentSvg(string $slug, string $family = 'Dây'): string
    {
        $icons = [
            'guitar-acoustic' => '<svg viewBox="0 0 64 64" width="44" height="44" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#fef3c7"/><path d="M44 10l10 10-4 4-4-4-9 9c2 4 1 10-3 14-5 5-13 6-18 1s-4-13 1-18c4-4 10-5 14-3l9-9-4-4 4-4z" fill="#b45309"/><circle cx="23" cy="41" r="4" fill="#451a03"/><path d="M18 46l-4 4" stroke="#451a03" stroke-width="2.5" stroke-linecap="round"/></svg>',
            'violin-classic' => '<svg viewBox="0 0 64 64" width="44" height="44" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#ffedd5"/><path d="M43 9l6 6-3 3-3-3-8 8c3 3 2 7-1 10-2 2-3 2-3 4 2 1 2 4 0 8-4 5-11 7-16 3s-4-11 1-16c3-3 6-3 8-2 2 0 3-1 4-3 2-3 6-4 9-1l8-8-3-3 5-6z" fill="#9a3412"/><path d="M14 52l36-36" stroke="#78350f" stroke-width="1.8" stroke-linecap="round"/></svg>',
            'cello-strings' => '<svg viewBox="0 0 64 64" width="44" height="44" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#fee2e2"/><ellipse cx="32" cy="41" rx="12" ry="13" fill="#7f1d1d"/><ellipse cx="32" cy="28" rx="9" ry="8" fill="#7f1d1d"/><rect x="30" y="9" width="4" height="22" rx="1.5" fill="#450a0a"/><line x1="32" y1="53" x2="32" y2="59" stroke="#450a0a" stroke-width="2.5"/><path d="M31 35v10M33 35v10" stroke="#fca5a5" stroke-width="1"/></svg>',
            'grand-piano' => '<svg viewBox="0 0 64 64" width="44" height="44" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#e2e8f0"/><rect x="10" y="18" width="44" height="28" rx="4" fill="#0f172a"/><rect x="13" y="29" width="6" height="14" fill="#fff"/><rect x="20" y="29" width="6" height="14" fill="#fff"/><rect x="27" y="29" width="6" height="14" fill="#fff"/><rect x="34" y="29" width="6" height="14" fill="#fff"/><rect x="41" y="29" width="6" height="14" fill="#fff"/><rect x="17" y="29" width="4" height="8" fill="#0f172a"/><rect x="24" y="29" width="4" height="8" fill="#0f172a"/><rect x="38" y="29" width="4" height="8" fill="#0f172a"/></svg>',
            'dan-tranh' => '<svg viewBox="0 0 64 64" width="44" height="44" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#fef9c3"/><path d="M10 38c0-6 5-10 12-10h24c5 0 8 3 8 8s-3 8-8 8H20c-6 0-10-2-10-6z" fill="#a16207"/><path d="M14 33h34M14 36h34M14 39h34" stroke="#fde047" stroke-width="1.2"/><circle cx="23" cy="33" r="1.8" fill="#451a03"/><circle cx="31" cy="36" r="1.8" fill="#451a03"/><circle cx="39" cy="39" r="1.8" fill="#451a03"/></svg>',
            'sao-truc' => '<svg viewBox="0 0 64 64" width="44" height="44" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#dcfce7"/><path d="M10 39L50 19l4 7-40 20-4-7z" fill="#15803d"/><circle cx="22" cy="37" r="2" fill="#052e16"/><circle cx="28" cy="34" r="2" fill="#052e16"/><circle cx="34" cy="31" r="2" fill="#052e16"/><circle cx="40" cy="28" r="2" fill="#052e16"/><circle cx="46" cy="25" r="1.6" fill="#fef08a"/></svg>',
            'concert-flute' => '<svg viewBox="0 0 64 64" width="44" height="44" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#e0f2fe"/><path d="M9 36l44-12 2 6-44 12-2-6z" fill="#64748b"/><path d="M10 36l44-12" stroke="#e2e8f0" stroke-width="2"/><circle cx="21" cy="36" r="2.2" fill="#0f172a"/><circle cx="29" cy="33.8" r="2.2" fill="#0f172a"/><circle cx="37" cy="31.6" r="2.2" fill="#0f172a"/><circle cx="45" cy="29.4" r="2.2" fill="#0f172a"/></svg>',
            'brass-trumpet' => '<svg viewBox="0 0 64 64" width="44" height="44" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#fef3c7"/><path d="M12 31h26l12-9v24l-12-9H12v-6z" fill="#d97706"/><rect x="24" y="21" width="3" height="14" rx="1" fill="#92400e"/><rect x="29" y="21" width="3" height="14" rx="1" fill="#92400e"/><rect x="34" y="21" width="3" height="14" rx="1" fill="#92400e"/><ellipse cx="51" cy="34" rx="3" ry="12" fill="#fbbf24"/></svg>',
            'snare-drum' => '<svg viewBox="0 0 64 64" width="44" height="44" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#f3e8ff"/><ellipse cx="32" cy="24" rx="19" ry="7" fill="#f8fafc" stroke="#475569" stroke-width="2"/><path d="M13 24v16c0 4 8.5 7 19 7s19-3 19-7V24" fill="#7e22ce"/><path d="M13 33c0 4 8.5 7 19 7s19-3 19-7" stroke="#e9d5ff" stroke-width="1.5" fill="none"/><line x1="20" y1="14" x2="36" y2="25" stroke="#92400e" stroke-width="2.5" stroke-linecap="round"/><line x1="44" y1="14" x2="29" y2="24" stroke="#92400e" stroke-width="2.5" stroke-linecap="round"/></svg>',
        ];
        if (isset($icons[$slug])) {
            return $icons[$slug];
        }
        $fallbackColor = match ($family) {
            'Phím' => '#334155',
            'Hơi' => '#0284c7',
            'Gõ' => '#7e22ce',
            'Dân tộc' => '#15803d',
            default => '#b45309',
        };
        return '<svg viewBox="0 0 64 64" width="44" height="44" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#f1f5f9"/><circle cx="32" cy="32" r="16" fill="' . $fallbackColor . '" opacity="0.16"/><text x="32" y="39" text-anchor="middle" font-size="24" fill="' . $fallbackColor . '">♪</text></svg>';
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

final class CommentModel
{
    private StorageManager $storage;
    private string $file;

    public function __construct(StorageManager $storage)
    {
        $this->storage = $storage;
        $this->file = $storage->libraryPath('comments.json');
        if (!file_exists($this->file)) {
            $this->storage->writeJson($this->file, []);
        }
    }

    public function all(): array
    {
        return $this->storage->readJson($this->file, []);
    }

    public function approvedForSample(string $sampleId): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn(array $c): bool => ($c['sampleId'] ?? '') === $sampleId && ($c['status'] ?? '') === 'approved'
        ));
    }

    public function ratingStats(string $sampleId): array
    {
        $list = $this->approvedForSample($sampleId);
        $count = count($list);
        $sum = array_reduce($list, static fn(int $acc, array $c): int => $acc + (int) ($c['rating'] ?? 0), 0);
        $avg = $count > 0 ? round($sum / $count, 1) : 0.0;
        return [
            'count' => $count,
            'avg' => $avg,
            'label' => $count > 0 ? number_format($avg, 1) : '0.0',
        ];
    }

    public function add(array $comment): array
    {
        $all = $this->all();
        array_unshift($all, $comment);
        $this->storage->writeJson($this->file, array_values($all));
        return $comment;
    }

    public function updateStatus(string $id, string $status): bool
    {
        if (!in_array($status, ['approved', 'hidden'], true)) {
            return false;
        }
        $all = $this->all();
        $found = false;
        foreach ($all as &$c) {
            if (($c['id'] ?? '') === $id) {
                $c['status'] = $status;
                $found = true;
                break;
            }
        }
        unset($c);
        if ($found) {
            $this->storage->writeJson($this->file, array_values($all));
        }
        return $found;
    }

    public function delete(string $id): bool
    {
        $all = $this->all();
        $next = array_values(array_filter($all, static fn(array $c): bool => ($c['id'] ?? '') !== $id));
        if (count($next) === count($all)) {
            return false;
        }
        $this->storage->writeJson($this->file, $next);
        return true;
    }
}

final class FeedbackModel
{
    private StorageManager $storage;
    private string $file;

    public function __construct(StorageManager $storage)
    {
        $this->storage = $storage;
        $this->file = $storage->libraryPath('feedback.json');
        if (!file_exists($this->file)) {
            $this->storage->writeJson($this->file, []);
        }
    }

    public function all(): array
    {
        return $this->storage->readJson($this->file, []);
    }

    public function add(string $queryId, string $sampleId, string $reason, string $note = '', string $reporter = 'Khách'): array
    {
        $record = [
            'id' => 'fb_' . bin2hex(random_bytes(5)),
            'queryId' => mb_substr(trim($queryId), 0, 64),
            'sampleId' => mb_substr(trim($sampleId), 0, 120),
            'reason' => mb_substr(trim($reason), 0, 120),
            'note' => mb_substr(trim($note), 0, 300),
            'reporter' => mb_substr(trim($reporter), 0, 80),
            'status' => 'open',
            'createdAt' => gmdate('c'),
        ];
        $all = $this->all();
        array_unshift($all, $record);
        $this->storage->writeJson($this->file, array_values($all));
        return $record;
    }

    public function updateStatus(string $id, string $status): bool
    {
        if (!in_array($status, ['open', 'resolved'], true)) {
            return false;
        }
        $all = $this->all();
        $found = false;
        foreach ($all as &$f) {
            if (($f['id'] ?? '') === $id) {
                $f['status'] = $status;
                $found = true;
                break;
            }
        }
        unset($f);
        if ($found) {
            $this->storage->writeJson($this->file, array_values($all));
        }
        return $found;
    }

    public function delete(string $id): bool
    {
        $all = $this->all();
        $next = array_values(array_filter($all, static fn(array $f): bool => ($f['id'] ?? '') !== $id));
        if (count($next) === count($all)) {
            return false;
        }
        $this->storage->writeJson($this->file, $next);
        return true;
    }
}

final class UserModel
{
    private StorageManager $storage;
    private string $file;

    public function __construct(StorageManager $storage)
    {
        $this->storage = $storage;
        $this->file = $storage->libraryPath('users.json');
        if (!file_exists($this->file)) {
            $this->storage->writeJson($this->file, []);
        }
    }

    public function all(): array
    {
        return $this->storage->readJson($this->file, []);
    }

    public function allPublic(): array
    {
        return array_map([$this, 'sanitize'], $this->all());
    }

    public function findByEmail(string $email): ?array
    {
        $needle = mb_strtolower(trim($email));
        foreach ($this->all() as $u) {
            if (mb_strtolower((string) ($u['email'] ?? '')) === $needle) {
                return $u;
            }
        }
        return null;
    }

    public function countAdmins(): int
    {
        return count(array_filter($this->all(), static fn(array $u): bool => ($u['role'] ?? '') === 'admin'));
    }

    public function create(array $record): array
    {
        $all = $this->all();
        $all[] = $record;
        $this->storage->writeJson($this->file, array_values($all));
        return $record;
    }

    public function updateRole(string $id, string $role): bool
    {
        if (!in_array($role, ['user', 'admin'], true)) {
            return false;
        }
        $all = $this->all();
        $found = false;
        foreach ($all as &$u) {
            if (($u['id'] ?? '') === $id) {
                $u['role'] = $role;
                $found = true;
                break;
            }
        }
        unset($u);
        if ($found) {
            $this->storage->writeJson($this->file, array_values($all));
        }
        return $found;
    }

    public function sanitize(array $user): array
    {
        unset($user['passwordHash']);
        return $user;
    }
}

// =============================================================================
// 3. MODULE: src/Services/
// =============================================================================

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

final class AudioStorageService
{
    private StorageManager $storage;

    public function __construct(StorageManager $storage)
    {
        $this->storage = $storage;
    }

    public function synthesizeWav(string $family, float $freq, float $duration = 2.0, int $variant = 1): string
    {
        $sr = 22050;
        $dur = max(0.5, min(5.0, $duration));
        $f0 = max(55.0, min(2500.0, $freq));
        $n = (int) floor($sr * $dur);
        $pcm = '';

        for ($i = 0; $i < $n; $i++) {
            $t = $i / $sr;
            if ($family === 'Phím') {
                $env = min(1.0, $t / 0.008) * exp(-2.6 * $t);
                $s = (0.55 * sin(2 * M_PI * $f0 * $t) + 0.25 * sin(2 * M_PI * $f0 * 2.001 * $t) * exp(-3.2 * $t)) * $env;
            } elseif ($family === 'Hơi') {
                $a = min(1.0, $t / 0.07);
                $r = $t > $dur - 0.12 ? max(0.0, ($dur - $t) / 0.12) : 1.0;
                $s = (0.60 * sin(2 * M_PI * $f0 * $t) + 0.20 * sin(2 * M_PI * $f0 * 2.0 * $t)) * $a * $r * 0.85;
            } elseif ($family === 'Gõ') {
                $drop = $f0 * (1.0 + 0.8 * exp(-28.0 * $t));
                $s = 0.65 * sin(2 * M_PI * $drop * $t) * exp(-8.5 * $t) + 0.25 * (mt_rand(-1000, 1000) / 1000.0) * exp(-16.0 * $t);
            } elseif ($family === 'Dân tộc') {
                $env = min(1.0, $t / 0.006) * exp(-1.9 * $t);
                $bend = 1.0 + 0.012 * exp(-10.0 * $t) * sin(2 * M_PI * 6.0 * $t);
                $s = (0.52 * sin(2 * M_PI * $f0 * $bend * $t) + 0.28 * sin(2 * M_PI * $f0 * 2.0 * $t)) * $env;
            } else {
                if ($variant % 2 === 0) {
                    $a = min(1.0, $t / 0.09);
                    $r = $t > $dur - 0.15 ? max(0.0, ($dur - $t) / 0.15) : 1.0;
                    $vib = 1.0 + 0.004 * sin(2 * M_PI * 5.5 * $t);
                    $s = (0.52 * sin(2 * M_PI * $f0 * $vib * $t) + 0.25 * sin(2 * M_PI * $f0 * 2.0 * $t)) * $a * $r * 0.85;
                } else {
                    $env = min(1.0, $t / 0.005) * exp(-2.2 * $t);
                    $s = (0.58 * sin(2 * M_PI * $f0 * $t) + 0.24 * sin(2 * M_PI * $f0 * 2.0 * $t)) * $env;
                }
            }
            $pcm .= pack('v', (int) round(max(-0.95, min(0.95, $s)) * 32767) & 0xFFFF);
        }

        $dataSize = strlen($pcm);
        return 'RIFF' . pack('V', 36 + $dataSize) . 'WAVEfmt '
            . pack('VvvVVvv', 16, 1, 1, $sr, $sr * 2, 2, 16)
            . 'data' . pack('V', $dataSize) . $pcm;
    }

    public function saveUploadedFile(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Không thể tải tệp âm thanh lên.');
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > AppConfig::MAX_UPLOAD_BYTES) {
            throw new RuntimeException('Tệp âm thanh phải nhỏ hơn hoặc bằng 6 MB.');
        }
        $ext = strtolower(pathinfo(basename((string) ($file['name'] ?? 'sample.wav')), PATHINFO_EXTENSION));
        if (!in_array($ext, AppConfig::ALLOWED_AUDIO_EXT, true)) {
            throw new RuntimeException('Định dạng không hỗ trợ (WAV, MP3, OGG, WEBM, M4A, FLAC).');
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmp)) {
            throw new RuntimeException('Tệp tải lên không hợp lệ.');
        }
        if (function_exists('finfo_open')) {
            $fi = finfo_open(FILEINFO_MIME_TYPE);
            if ($fi !== false) {
                $mime = (string) finfo_file($fi, $tmp);
                finfo_close($fi);
                $allowedMimePrefixes = ['audio/', 'video/webm', 'application/ogg', 'application/octet-stream'];
                $okMime = false;
                foreach ($allowedMimePrefixes as $prefix) {
                    if (str_starts_with($mime, $prefix)) {
                        $okMime = true;
                        break;
                    }
                }
                if (!$okMime) {
                    throw new RuntimeException('Nội dung tệp không phải âm thanh hợp lệ.');
                }
            }
        }
        $fileId = 'uploaded-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = $this->storage->uploadsDir() . '/' . $fileId;
        if (!move_uploaded_file($tmp, $dest)) {
            throw new RuntimeException('Không thể lưu tệp âm thanh trên máy chủ.');
        }
        return AppHelper::url('audio', ['id' => $fileId]);
    }

    public function resolveUploadedPath(string $id): ?string
    {
        $clean = basename($id);
        if (!preg_match('/^uploaded-[a-zA-Z0-9._\-]+$/', $clean)) {
            return null;
        }
        $base = realpath($this->storage->uploadsDir());
        $target = realpath($this->storage->uploadsDir() . '/' . $clean);
        if ($base === false || $target === false || !str_starts_with($target, $base . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return is_file($target) ? $target : null;
    }
}

final class AudioClassifierService
{
    private StorageManager $storage;
    private SampleRepository $samples;

    public function __construct(StorageManager $storage, SampleRepository $samples)
    {
        $this->storage = $storage;
        $this->samples = $samples;
    }

    private function queryFilePath(string $queryId): ?string
    {
        if (!preg_match('/^qry_[a-f0-9]{12}$/', $queryId)) {
            return null;
        }
        $dir = realpath($this->storage->queriesDir());
        if ($dir === false) {
            return null;
        }
        return $dir . DIRECTORY_SEPARATOR . $queryId . '.json';
    }

    public function createQuery(string $audioBase64, string $mimeType, string $fileName, float $durationSec = 0.0): array
    {
        $clean = str_contains($audioBase64, ',')
            ? substr($audioBase64, strpos($audioBase64, ',') + 1)
            : $audioBase64;
        $decoded = base64_decode($clean, true);
        if ($decoded === false || strlen($decoded) === 0) {
            throw new RuntimeException('Dữ liệu âm thanh không hợp lệ.');
        }
        if (strlen($decoded) > AppConfig::MAX_UPLOAD_BYTES) {
            throw new RuntimeException('Tệp âm thanh vượt quá giới hạn 6 MB.');
        }

        $queryId = 'qry_' . bin2hex(random_bytes(6));
        $record = [
            'queryId' => $queryId,
            'fileName' => mb_substr(basename($fileName), 0, 120),
            'mimeType' => preg_match('#^audio/[a-zA-Z0-9.+\-]+$#', $mimeType) ? $mimeType : 'audio/wav',
            'durationSec' => round($durationSec, 2),
            'audioBase64' => $clean,
            'createdAt' => gmdate('c'),
        ];

        $path = $this->queryFilePath($queryId);
        if ($path === null) {
            throw new RuntimeException('Không thể tạo mã truy vấn.');
        }
        $this->storage->writeJson($path, $record);
        $this->pruneOldQueries();

        if ($durationSec > AppConfig::MAX_AI_DURATION_SEC) {
            return [
                'queryId' => $queryId,
                'tooLong' => true,
            ];
        }
        return $record;
    }

    private function pruneOldQueries(): void
    {
        $files = glob($this->storage->queriesDir() . '/qry_*.json') ?: [];
        if (count($files) <= AppConfig::MAX_SAVED_QUERIES) {
            return;
        }
        usort($files, static fn(string $a, string $b): int => filemtime($b) <=> filemtime($a));
        foreach (array_slice($files, AppConfig::MAX_SAVED_QUERIES) as $old) {
            @unlink($old);
        }
    }

    public function loadQuery(string $queryId): ?array
    {
        $path = $this->queryFilePath($queryId);
        if ($path === null || !is_file($path)) {
            return null;
        }
        $data = $this->storage->readJson($path, []);
        return !empty($data['audioBase64']) ? $data : null;
    }

    public function classifyQuery(array $query): array
    {
        $queryId = (string) ($query['queryId'] ?? '');
        if ((float) ($query['durationSec'] ?? 0) > AppConfig::MAX_AI_DURATION_SEC) {
            throw new RuntimeException('Tệp âm thanh dài hơn 5 giây. Vui lòng cắt ngắn đoạn nốt đơn rồi thử lại.');
        }

        $apiKey = AppConfig::geminiApiKey();
        if ($apiKey === '') {
            throw new RuntimeException('Chưa cấu hình GEMINI_API_KEY trên máy chủ PHP để gọi mô hình AI.');
        }
        if (!function_exists('curl_init')) {
            throw new RuntimeException('Máy chủ PHP chưa bật extension cURL để kết nối AI.');
        }

        $catalog = $this->samples->filterPublished();
        $lines = [];
        foreach ($catalog as $item) {
            $lines[] = sprintf(
                '- id: "%s", title: "%s", instrument: "%s", family: "%s", pitch: "%s", freq: %sHz',
                $item['id'] ?? '',
                $item['title'] ?? '',
                $item['instrumentName'] ?? '',
                $item['family'] ?? '',
                $item['pitch'] ?? '',
                $item['frequencyHz'] ?? 0
            );
        }

        $fileName = (string) ($query['fileName'] ?? 'sample.wav');
        $prompt = "Bạn là chuyên gia âm học. Nghe đoạn âm thanh ({$fileName}) và trả về JSON gồm:\n"
            . "- predictedFamily: một trong [Dây, Phím, Hơi, Gõ, Dân tộc]\n"
            . "- predictedInstrument: tên nhạc cụ dự đoán bằng tiếng Việt\n"
            . "- detectedPitch: nốt nhạc gần nhất (ví dụ A4, C4)\n"
            . "- timbreSummary: mô tả ngắn gọn âm sắc bằng tiếng Việt\n"
            . "- confidence: số nguyên từ 0 đến 100\n"
            . "- matchedIds: mảng tối đa 5 id mẫu gần âm sắc nhất từ danh mục sau\n"
            . "Danh mục mẫu:\n" . implode("\n", $lines);

        $ch = curl_init(AppConfig::GEMINI_ENDPOINT);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'model' => AppConfig::GEMINI_MODEL,
                'store' => false,
                'input' => [
                    [
                        'type' => 'audio',
                        'mime_type' => (string) ($query['mimeType'] ?? 'audio/wav'),
                        'data' => (string) ($query['audioBase64'] ?? ''),
                    ],
                    [
                        'type' => 'text',
                        'text' => $prompt,
                    ],
                ],
                'response_format' => [
                    'type' => 'text',
                    'mime_type' => 'application/json',
                ],
            ], JSON_UNESCAPED_UNICODE),
        ]);

        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($resp === false) {
            throw new RuntimeException('Lỗi kết nối AI / timeout: ' . $err);
        }
        if ($code >= 400) {
            throw new RuntimeException("Máy chủ AI trả về lỗi HTTP {$code}.");
        }

        $decoded = json_decode((string) $resp, true);
        $text = is_array($decoded) ? (string) ($decoded['output_text'] ?? '') : '';
        $parsed = json_decode(trim((string) preg_replace('/^```json\s*|\s*```$/i', '', trim($text))), true);
        if (!is_array($parsed)) {
            throw new RuntimeException('Không thể đọc kết quả JSON từ mô hình AI.');
        }

        $family = (string) ($parsed['predictedFamily'] ?? 'Dây');
        if (!in_array($family, AppConfig::FAMILIES, true)) {
            $family = 'Dây';
        }
        $matchedIds = is_array($parsed['matchedIds'] ?? null) ? $parsed['matchedIds'] : [];
        $matches = $this->resolveMatches($catalog, $matchedIds, $family, (string) ($parsed['detectedPitch'] ?? ''));

        return [
            'queryId' => $queryId,
            'predictedFamily' => $family,
            'predictedInstrument' => (string) ($parsed['predictedInstrument'] ?? 'Không xác định'),
            'detectedPitch' => (string) ($parsed['detectedPitch'] ?? '—'),
            'timbreSummary' => (string) ($parsed['timbreSummary'] ?? ''),
            'confidence' => max(0, min(100, (int) round((float) ($parsed['confidence'] ?? 75)))),
            'matches' => $matches,
        ];
    }

    private function resolveMatches(array $catalog, array $matchedIds, string $family, string $pitch): array
    {
        $byId = [];
        foreach ($catalog as $s) {
            $byId[(string) $s['id']] = $s;
        }
        $picked = [];
        foreach ($matchedIds as $mid) {
            $key = (string) $mid;
            if (isset($byId[$key])) {
                $picked[$key] = $byId[$key];
            }
        }
        if (empty($picked)) {
            $targetPitch = AppHelper::pitchToNumber($pitch);
            $candidates = array_values(array_filter(
                $catalog,
                static fn(array $s): bool => ($s['family'] ?? '') === $family
            ));
            if (empty($candidates)) {
                $candidates = $catalog;
            }
            if ($targetPitch > 0) {
                usort(
                    $candidates,
                    static fn(array $a, array $b): int => abs(AppHelper::pitchToNumber((string) $a['pitch']) - $targetPitch)
                        <=> abs(AppHelper::pitchToNumber((string) $b['pitch']) - $targetPitch)
                );
            }
            foreach (array_slice($candidates, 0, 5) as $c) {
                $picked[(string) $c['id']] = $c;
            }
        }
        return array_values($picked);
    }
}

// =============================================================================
// 4. MODULE: public/assets/  (css/style.css & js/app.js)
// =============================================================================

final class AssetsModule
{
    public static function css(): string
    {
        return <<<'CSS'
:root{--bg:#f8fafc;--card:#fff;--border:#e2e8f0;--ink:#0f172a;--muted:#64748b;--amber:#b45309;--amber-d:#92400e;--amber-l:#fef3c7;--red:#b91c1c;--green:#047857}
*{box-sizing:border-box}
html,body{margin:0;padding:0}
body{font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;background:var(--bg);color:var(--ink);line-height:1.5}
a{color:inherit;text-decoration:none}
a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible,summary:focus-visible{outline:2px solid var(--amber);outline-offset:2px}
.mono{font-family:ui-monospace,SFMono-Regular,Menlo,monospace}
.small{font-size:13px}.tiny{font-size:11px;color:var(--muted)}.muted{color:var(--muted)}
.wrap{max-width:1200px;margin:0 auto;padding:0 16px}
.main{padding:20px 16px 40px;display:flex;flex-direction:column;gap:18px}
.hdr{position:sticky;top:0;z-index:40;background:rgba(255,255,255,.97);backdrop-filter:blur(8px);border-bottom:1px solid var(--border)}
.hdr-in{max-width:1200px;margin:0 auto;padding:0 16px;height:60px;display:flex;align-items:center;justify-content:space-between;gap:12px}
.brand{display:inline-flex;align-items:center;gap:8px;font-weight:800;font-size:17px;white-space:nowrap}
.logo{width:30px;height:30px;border-radius:8px;background:#0f172a;color:#f59e0b;display:inline-flex;align-items:center;justify-content:center;font-weight:800}
.nav-d{display:none;gap:22px;font-size:14px;font-weight:500;color:var(--muted)}
.nav-d a{padding:6px 0;border-bottom:2px solid transparent;white-space:nowrap}
.nav-d a.on,.nav-d a:hover{color:var(--ink);border-bottom-color:var(--amber)}
.nav-m{display:flex;gap:4px;overflow-x:auto;padding:0 12px;border-top:1px solid #f1f5f9;scrollbar-width:none;background:#fff}
.nav-m::-webkit-scrollbar{display:none}
.nav-m a{padding:10px 12px;font-size:13px;font-weight:500;color:var(--muted);border-bottom:2px solid transparent;white-space:nowrap;flex-shrink:0}
.nav-m a.on{color:var(--ink);border-bottom-color:var(--amber)}
@media(min-width:768px){.nav-d{display:flex}.nav-m{display:none}}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:9px 14px;border-radius:8px;border:1px solid transparent;font-size:14px;font-weight:600;cursor:pointer;white-space:nowrap;background:#fff;transition:background .15s}
.btn-sm{padding:6px 11px;font-size:12px}.btn-full{width:100%}
.btn-dark{background:#0f172a;color:#fff}.btn-dark:hover{background:#1e293b}
.btn-amber{background:var(--amber);color:#fff}.btn-amber:hover{background:var(--amber-d)}
.btn-out{background:#fff;color:var(--ink);border-color:#cbd5e1}.btn-out:hover{background:#f8fafc}
.btn-del{background:#fef2f2;color:var(--red);border-color:#fecaca}.btn-del:hover{background:#fee2e2}
.row{display:flex;flex-wrap:wrap;gap:8px;align-items:center}.inl{display:inline}
.card,.hero,.inst,.pbar{background:var(--card);border:1px solid var(--border);border-radius:12px;padding:18px}
.hero{padding:28px}.hero h1{margin:6px 0 10px;font-size:clamp(25px,4vw,38px);line-height:1.15}
.eyebrow{margin:0;font-size:12px;font-weight:700;color:var(--amber);text-transform:uppercase;letter-spacing:.03em}
.pbar{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;padding:11px 16px;border-left:4px solid var(--amber)}
.pstatus{font-size:13px;font-weight:500}.pstatus.err{color:var(--red)}.pstatus.ok{color:var(--green)}
.sec{display:flex;flex-direction:column;gap:14px}
.sec-h{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px}
.sec-h h1,.sec-h h2{margin:0}
.stack{display:flex;flex-direction:column;gap:12px}
.g2{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px}
.g3{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px}
.g4{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px}
.fg{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:12px}
.ig{display:grid;grid-template-columns:repeat(auto-fit,minmax(310px,1fr));gap:14px}
.fcard{background:#fff;border:1px solid var(--border);border-radius:10px;padding:15px;display:flex;flex-direction:column;gap:4px}
.fcard:hover{border-color:var(--amber)}
.stat strong{font-size:24px;display:block;margin-top:2px}
.filters{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end}
.filters .fld{min-width:155px;flex:1}
input,select,textarea{padding:9px 11px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px;width:100%;background:#fff;color:var(--ink)}
label.fld{display:flex;flex-direction:column;gap:5px;font-size:13px;font-weight:600}
.inst{display:flex;flex-direction:column;gap:12px}
.inst-h{display:flex;justify-content:space-between;gap:10px;align-items:flex-start}
.inst-title{display:flex;gap:10px;align-items:center}
.inst-h h2{margin:0;font-size:17px}
.notes{display:flex;flex-wrap:wrap;gap:6px}
.nbtn{display:inline-flex;flex-direction:column;align-items:center;padding:6px 10px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;cursor:pointer;color:var(--ink)}
.nbtn:hover{border-color:var(--amber)}
.nbtn.on{background:#0f172a;color:#fff;border-color:#0f172a}.nbtn.on .tiny{color:#cbd5e1}
.meta{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px}
details summary{cursor:pointer;font-size:13px;font-weight:600;color:var(--amber);padding:2px 0}
.cmt{padding:10px 12px;border:1px solid var(--border);border-radius:8px;font-size:13px;background:#fff}.cmt p{margin:4px 0 0}
.alert{padding:11px 14px;border-radius:8px;border:1px solid var(--border);background:#f1f5f9;font-size:13px}
.alert.err{background:#fef2f2;border-color:#fecaca;color:#991b1b}
.alert.ok{background:#ecfdf5;border-color:#a7f3d0;color:#065f46}
.badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600;background:#f1f5f9;color:#334155}
.badge.pub{background:#ecfdf5;color:#065f46}.badge.pen{background:#fef3c7;color:#92400e}.badge.unp{background:#fef2f2;color:#991b1b}
.twrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;font-size:13px}
th,td{text-align:left;padding:9px;border-bottom:1px solid var(--border);vertical-align:top}
th{font-size:12px;color:var(--muted);font-weight:600;background:#f8fafc}
.seg{display:inline-flex;background:#f1f5f9;padding:3px;border-radius:8px;gap:4px}
.seg .sb{padding:6px 12px;border-radius:6px;font-size:12px;font-weight:600;border:0;background:transparent;cursor:pointer;color:var(--muted)}
.seg .sb.on{background:#fff;color:var(--ink);box-shadow:0 1px 2px rgba(0,0,0,.08)}
.ftr{border-top:1px solid var(--border);background:#fff;margin-top:20px;padding:16px 0;font-size:12px;color:var(--muted)}
.ftr-in{display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px}
.terms{font-size:12px;color:var(--muted);background:#f8fafc;border:1px dashed #cbd5e1;border-radius:8px;padding:10px 12px}
/* Standalone Auth Page */
.auth-bg{background:#fff}
.auth-shell{min-height:100vh;display:grid;grid-template-columns:1fr}
@media(min-width:960px){.auth-shell{grid-template-columns:5fr 7fr}}
.auth-left{background:linear-gradient(160deg,#0f172a,#1e293b);color:#fff;padding:32px;display:flex;flex-direction:column;justify-content:space-between;gap:24px}
.auth-left h2{margin:8px 0;font-size:clamp(24px,3vw,34px);line-height:1.2}.auth-left p{color:#cbd5e1;font-size:14px}
.back{font-size:12px;padding:6px 10px;border-radius:6px;background:rgba(255,255,255,.12);color:#fff}
.auth-right{display:flex;align-items:center;justify-content:center;padding:32px 20px}
.auth-box{width:100%;max-width:480px;display:flex;flex-direction:column;gap:16px}
.auth-head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:12px;border-bottom:1px solid var(--border);padding-bottom:14px}
.auth-head h1{margin:0;font-size:24px}
.pw{position:relative}.pw input{padding-right:58px}
.pw-tgl{position:absolute;right:8px;top:50%;transform:translateY(-50%);border:0;background:transparent;font-size:12px;font-weight:600;color:var(--amber);cursor:pointer}
.pw-meter{height:5px;border-radius:99px;background:#e2e8f0;overflow:hidden;margin-top:4px}
.pw-meter > span{display:block;height:100%;width:0;background:#b91c1c;transition:width .2s,background .2s}
.chk{display:flex;gap:8px;align-items:flex-start;font-size:13px}
.chk input{width:auto;margin-top:3px}
.divr{text-align:center;font-size:12px;color:var(--muted);border-top:1px solid var(--border);margin-top:4px}
.divr span{background:#fff;padding:0 10px;position:relative;top:-10px}
CSS;
    }

    public static function js(): string
    {
        return <<<'JS'
(function(){
  const audio = document.getElementById('ga');
  const statusEl = document.getElementById('ps');
  const stopBtn = document.getElementById('pstop');
  const brokenBtn = document.getElementById('pbrk');
  const csrf = document.body ? (document.body.dataset.csrf || '') : '';
  let currentTitle = '';
  let queue = [];

  const setStatus = (msg, kind) => {
    if (!statusEl) return;
    statusEl.textContent = msg;
    statusEl.className = kind === 'err' ? 'pstatus err' : (kind === 'ok' ? 'pstatus ok' : 'pstatus');
  };

  const playAudio = (url, title) => {
    if (!audio || !url) return;
    currentTitle = title || 'mẫu âm thanh';
    setStatus('Đang phát: ' + currentTitle, 'ok');
    audio.src = url;
    audio.play().catch(() => {
      // Lỗi tải/decode sẽ được xử lý qua sự kiện error nếu file hỏng.
    });
  };

  if (audio) {
    audio.addEventListener('ended', () => {
      if (queue.length > 0) {
        const next = queue.shift();
        setTimeout(() => playAudio(next.url, next.title), 320);
        return;
      }
      setStatus('Đã phát xong: ' + currentTitle, '');
    });
    audio.addEventListener('error', () => {
      queue = [];
      setStatus('Lỗi phát tệp âm thanh (audio.onerror): không thể tải hoặc giải mã "' + currentTitle + '".', 'err');
    });
  }

  if (stopBtn && audio) {
    stopBtn.addEventListener('click', () => {
      queue = [];
      audio.pause();
      audio.currentTime = 0;
      setStatus('Đã dừng phát âm thanh.', '');
    });
  }

  if (brokenBtn) {
    brokenBtn.addEventListener('click', () => {
      playAudio(brokenBtn.dataset.url || '', 'Mẫu kiểm tra lỗi #00');
    });
  }

  // Nút chọn nốt nhạc trong từng khung nhạc cụ (cập nhật nút Phát mang tên mẫu rõ ràng)
  document.querySelectorAll('.play-note').forEach((btn) => {
    btn.addEventListener('click', () => {
      const card = btn.closest('.inst');
      const url = btn.dataset.url || '';
      const title = btn.dataset.title || '';
      const sampleId = btn.dataset.id || '';
      if (card) {
        card.querySelectorAll('.nbtn.on').forEach((x) => x.classList.remove('on'));
        btn.classList.add('on');
        const mainPlay = card.querySelector('.main-play-btn');
        if (mainPlay) {
          mainPlay.dataset.url = url;
          mainPlay.dataset.title = title;
          mainPlay.textContent = '▶ Phát: ' + title;
        }
        const dl = card.querySelector('.sample-dl-btn');
        if (dl && url) {
          dl.setAttribute('href', url + (url.includes('?') ? '&' : '?') + 'download=1');
        }
        const cmtSampleInput = card.querySelector('.cmt-sample-id');
        if (cmtSampleInput && sampleId) {
          cmtSampleInput.value = sampleId;
        }
      }
      playAudio(url, title);
    });
  });

  // Nút phát bất kỳ (main play button / admin preview / AI match play)
  document.addEventListener('click', (ev) => {
    const target = ev.target && ev.target.closest ? ev.target.closest('.js-play') : null;
    if (!target) return;
    playAudio(target.dataset.url || '', target.dataset.title || 'âm mẫu');
  });

  // Password show/hide toggle & strength bar
  document.querySelectorAll('.pw-tgl').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = btn.parentElement ? btn.parentElement.querySelector('input') : null;
      if (!input) return;
      const hidden = input.type === 'password';
      input.type = hidden ? 'text' : 'password';
      btn.textContent = hidden ? 'Ẩn' : 'Hiện';
    });
  });

  const pwReg = document.getElementById('pw-reg');
  const pwBar = document.getElementById('pw-bar');
  const pwTxt = document.getElementById('pw-txt');
  if (pwReg && pwBar && pwTxt) {
    pwReg.addEventListener('input', () => {
      const v = pwReg.value || '';
      let score = 0;
      if (v.length >= 6) score += 25;
      if (v.length >= 10) score += 25;
      if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score += 25;
      if (/\d|[^A-Za-z0-9]/.test(v)) score += 25;
      pwBar.style.width = score + '%';
      if (score <= 25) {
        pwBar.style.background = '#b91c1c';
        pwTxt.textContent = 'Độ mạnh: Yếu (cần tối thiểu 6 ký tự)';
      } else if (score <= 50) {
        pwBar.style.background = '#d97706';
        pwTxt.textContent = 'Độ mạnh: Trung bình';
      } else if (score <= 75) {
        pwBar.style.background = '#0284c7';
        pwTxt.textContent = 'Độ mạnh: Khá tốt';
      } else {
        pwBar.style.background = '#047857';
        pwTxt.textContent = 'Độ mạnh: Rất mạnh';
      }
    });
  }

  // So sánh A/B: hỗ trợ lấy tệp ngoài HOẶC lấy mẫu trong kho cho cả A và B
  const extUrl = { A: null, B: null };
  const extName = { A: '', B: '' };
  const modes = { A: 'upload', B: 'library' };

  document.querySelectorAll('[data-ab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const parts = (btn.dataset.ab || '').split(':');
      const slot = parts[0];
      const mode = parts[1];
      modes[slot] = mode;
      btn.parentElement.querySelectorAll('.sb').forEach((x) => x.classList.remove('on'));
      btn.classList.add('on');
      const up = document.getElementById('ab-up-' + slot);
      const lb = document.getElementById('ab-lb-' + slot);
      if (up) up.style.display = mode === 'upload' ? 'flex' : 'none';
      if (lb) lb.style.display = mode === 'library' ? 'flex' : 'none';
    });
  });

  const resolveSlot = (slot) => {
    if (modes[slot] === 'upload') {
      return extUrl[slot] ? { url: extUrl[slot], title: 'Tệp ngoài ' + slot + ': ' + extName[slot] } : null;
    }
    const sel = document.getElementById('ab-sel-' + slot);
    if (!sel || !sel.value) return null;
    const label = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text : ('Mẫu ' + slot);
    return { url: sel.value, title: label };
  };

  ['A', 'B'].forEach((slot) => {
    const inp = document.getElementById('ab-f-' + slot);
    if (inp) {
      inp.addEventListener('change', () => {
        const f = inp.files && inp.files[0];
        if (!f) return;
        if (extUrl[slot]) URL.revokeObjectURL(extUrl[slot]);
        extUrl[slot] = URL.createObjectURL(f);
        extName[slot] = f.name;
      });
    }
    const playBtn = document.getElementById('ab-p-' + slot);
    if (playBtn) {
      playBtn.addEventListener('click', () => {
        const r = resolveSlot(slot);
        if (!r) {
          setStatus('Vui lòng chọn tệp ngoài hoặc mẫu trong kho cho Mẫu ' + slot + '.', 'err');
          return;
        }
        playAudio(r.url, r.title);
      });
    }
  });

  const seqBtn = document.getElementById('ab-seq');
  if (seqBtn) {
    seqBtn.addEventListener('click', () => {
      const a = resolveSlot('A');
      const b = resolveSlot('B');
      if (!a || !b) {
        setStatus('Cần chọn đủ cả Mẫu A và Mẫu B trước khi phát nối tiếp.', 'err');
        return;
      }
      queue = [b];
      playAudio(a.url, a.title);
    });
  }

  // Nhận diện AI: đủ 3 trạng thái, lưu query_id để Thử lại không cần chọn lại tệp & gửi Phản hồi
  const aiGo = document.getElementById('ai-go');
  const aiFile = document.getElementById('ai-f');
  const aiSt = document.getElementById('ai-st');
  const aiErrActions = document.getElementById('ai-err-actions');
  const aiRetry = document.getElementById('ai-retry');
  const aiResult = document.getElementById('ai-result');
  const aiMatches = document.getElementById('ai-matches');
  const aiFamFilter = document.getElementById('ai-fam-filter');
  const fbQuery = document.getElementById('fb-query');
  const fbSample = document.getElementById('fb-sample');
  const fbForm = document.getElementById('fb-form');
  const fbMsg = document.getElementById('fb-msg');
  let lastQueryId = '';
  let lastMatches = [];

  const escapeHtml = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[c]));

  const renderMatches = () => {
    if (!aiMatches) return;
    const fam = aiFamFilter ? aiFamFilter.value : 'Tất cả';
    const list = fam === 'Tất cả' ? lastMatches : lastMatches.filter((m) => m.family === fam);
    if (!list.length) {
      aiMatches.innerHTML = '<div class="alert">Chưa có kết quả phù hợp với bộ lọc hiện tại.</div>';
      return;
    }
    aiMatches.innerHTML = list.map((m) => (
      '<article class="cmt meta">' +
        '<div>' +
          '<strong>' + escapeHtml(m.title) + '</strong>' +
          '<div class="tiny">Họ ' + escapeHtml(m.family) + ' · Cao độ ' + escapeHtml(m.pitch) + ' (' + escapeHtml(m.frequencyHz) + ' Hz) · Nguồn: ' + escapeHtml(m.source) + '</div>' +
        '</div>' +
        '<div class="row">' +
          '<button type="button" class="btn btn-dark btn-sm js-play" data-url="' + escapeHtml(m.audioUrl) + '" data-title="' + escapeHtml(m.title) + '">▶ Phát: ' + escapeHtml(m.pitch) + '</button>' +
        '</div>' +
      '</article>'
    )).join('');
  };

  if (aiFamFilter) {
    aiFamFilter.addEventListener('change', renderMatches);
  }

  const handleAiResponse = (ok, body) => {
    if (body && body.queryId) {
      lastQueryId = body.queryId;
      if (fbQuery) fbQuery.value = lastQueryId;
    }
    if (!ok) {
      if (aiSt) {
        aiSt.className = 'alert err';
        aiSt.textContent = 'Có lỗi: ' + ((body && body.error) || 'Không thể xử lý tệp âm thanh.');
      }
      if (aiErrActions) aiErrActions.style.display = lastQueryId ? 'flex' : 'none';
      if (aiResult) aiResult.style.display = 'none';
      return;
    }
    if (aiErrActions) aiErrActions.style.display = 'none';
    if (aiSt) {
      aiSt.className = 'alert ok';
      aiSt.textContent = 'Hoàn tất phân tích (query_id: ' + lastQueryId + ').';
    }
    const summary = document.getElementById('ai-summary');
    if (summary) {
      summary.innerHTML =
        '<strong>Nhạc cụ dự đoán: ' + escapeHtml(body.predictedInstrument) + '</strong>' +
        ' · <span class="badge pub">Họ ' + escapeHtml(body.predictedFamily) + '</span>' +
        ' · Cao độ: <strong>' + escapeHtml(body.detectedPitch) + '</strong>' +
        ' · Độ tin cậy: <strong>' + escapeHtml(body.confidence) + '%</strong>' +
        (body.timbreSummary ? '<p class="small muted" style="margin:6px 0 0">' + escapeHtml(body.timbreSummary) + '</p>' : '');
    }
    lastMatches = Array.isArray(body.matches) ? body.matches : [];
    renderMatches();
    if (fbSample) {
      fbSample.innerHTML = lastMatches.map((m) => (
        '<option value="' + escapeHtml(m.id) + '">' + escapeHtml(m.title) + ' (' + escapeHtml(m.family) + ')</option>'
      )).join('');
    }
    if (aiResult) aiResult.style.display = 'flex';
  };

  if (aiGo && aiFile) {
    aiGo.addEventListener('click', () => {
      const f = aiFile.files && aiFile.files[0];
      if (!f) {
        if (aiSt) {
          aiSt.style.display = 'block';
          aiSt.className = 'alert err';
          aiSt.textContent = 'Chưa có kết quả: Vui lòng chọn tệp âm thanh trước khi phân tích.';
        }
        return;
      }
      if (aiSt) {
        aiSt.style.display = 'block';
        aiSt.className = 'alert';
        aiSt.textContent = 'Đang xử lý tệp "' + f.name + '"...';
      }
      if (aiErrActions) aiErrActions.style.display = 'none';
      if (aiResult) aiResult.style.display = 'none';

      const readAndSend = (durationSec) => {
        const rd = new FileReader();
        rd.onload = () => {
          fetch(aiGo.dataset.api || '', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
            body: JSON.stringify({
              audioBase64: rd.result,
              mimeType: f.type || 'audio/wav',
              fileName: f.name,
              durationSec: durationSec || 0,
              csrf_token: csrf
            })
          })
            .then((r) => r.json().then((body) => ({ ok: r.ok, body })))
            .then((res) => handleAiResponse(res.ok, res.body))
            .catch((err) => handleAiResponse(false, { error: err.message || 'Lỗi mạng', queryId: lastQueryId }));
        };
        rd.readAsDataURL(f);
      };

      const tmpAudio = document.createElement('audio');
      const objUrl = URL.createObjectURL(f);
      tmpAudio.preload = 'metadata';
      tmpAudio.onloadedmetadata = () => {
        const d = Number.isFinite(tmpAudio.duration) ? tmpAudio.duration : 0;
        URL.revokeObjectURL(objUrl);
        readAndSend(d);
      };
      tmpAudio.onerror = () => {
        URL.revokeObjectURL(objUrl);
        readAndSend(0);
      };
      tmpAudio.src = objUrl;
    });
  }

  if (aiRetry) {
    aiRetry.addEventListener('click', () => {
      if (!lastQueryId) return;
      if (aiSt) {
        aiSt.style.display = 'block';
        aiSt.className = 'alert';
        aiSt.textContent = 'Đang thử lại truy vấn đã lưu (' + lastQueryId + ')...';
      }
      fetch(aiRetry.dataset.api || '', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
        body: JSON.stringify({ query_id: lastQueryId, csrf_token: csrf })
      })
        .then((r) => r.json().then((body) => ({ ok: r.ok, body })))
        .then((res) => handleAiResponse(res.ok, res.body))
        .catch((err) => handleAiResponse(false, { error: err.message || 'Lỗi kết nối', queryId: lastQueryId }));
    });
  }

  if (fbForm) {
    fbForm.addEventListener('submit', (ev) => {
      ev.preventDefault();
      const qid = fbQuery ? fbQuery.value : lastQueryId;
      const sid = fbSample ? fbSample.value : '';
      const reasonEl = document.getElementById('fb-reason');
      const noteEl = document.getElementById('fb-note');
      if (!qid || !sid) {
        if (fbMsg) {
          fbMsg.style.display = 'block';
          fbMsg.className = 'alert err';
          fbMsg.textContent = 'Thiếu query_id hoặc mẫu để gửi phản hồi.';
        }
        return;
      }
      fetch(fbForm.dataset.api || '', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
        body: JSON.stringify({
          query_id: qid,
          sample_id: sid,
          reason: reasonEl ? reasonEl.value : '',
          note: noteEl ? noteEl.value : '',
          csrf_token: csrf
        })
      })
        .then((r) => r.json().then((body) => ({ ok: r.ok, body })))
        .then((res) => {
          if (!fbMsg) return;
          fbMsg.style.display = 'block';
          if (res.ok) {
            fbMsg.className = 'alert ok';
            fbMsg.textContent = 'Đã ghi nhận phản hồi cho truy vấn ' + qid + ' (mẫu ' + sid + ').';
            if (noteEl) noteEl.value = '';
          } else {
            fbMsg.className = 'alert err';
            fbMsg.textContent = (res.body && res.body.error) || 'Không thể gửi phản hồi.';
          }
        })
        .catch((err) => {
          if (!fbMsg) return;
          fbMsg.style.display = 'block';
          fbMsg.className = 'alert err';
          fbMsg.textContent = 'Lỗi gửi phản hồi: ' + err.message;
        });
    });
  }
})();
JS;
    }
}

// =============================================================================
// 5. MODULE: public/embed/  (index.html, embed.js, demo-host.html)
// =============================================================================

final class EmbedModule
{
    public static function renderIndex(SampleRepository $samples): void
    {
        $groups = $samples->groupByInstrument($samples->filterPublished());
        $css = AssetsModule::css();
        $js = AssetsModule::js();
        $csrf = AppHelper::csrfToken();
        $apiUrl = AppHelper::url('api_samples');
        ?><!doctype html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Trình nhúng — <?= AppHelper::e(AppConfig::APP_NAME) ?></title>
  <style><?= $css ?></style>
</head>
<body data-csrf="<?= AppHelper::e($csrf) ?>" style="padding:14px">
  <div class="card stack">
    <div class="sec-h">
      <div>
        <strong><?= AppHelper::e(AppConfig::APP_NAME) ?> · Trình nhúng âm mẫu (iframe)</strong>
        <div class="tiny">API JSON: <code><?= AppHelper::e($apiUrl) ?></code></div>
      </div>
      <button id="pstop" type="button" class="btn btn-out btn-sm">Dừng phát</button>
    </div>
    <div id="ps" class="pstatus alert" role="status" aria-live="polite">Chọn nốt nhạc để nghe trực tiếp trong khung nhúng.</div>
    <div class="ig">
      <?php foreach ($groups as $g): ?>
        <div class="inst">
          <div class="inst-title">
            <?= SampleRepository::instrumentSvg((string) $g['slug'], (string) $g['family']) ?>
            <div>
              <strong><?= AppHelper::e($g['instrumentName']) ?></strong>
              <div class="tiny">Họ <?= AppHelper::e($g['family']) ?> · <?= AppHelper::e($g['license']) ?></div>
            </div>
          </div>
          <div class="notes">
            <?php foreach ($g['notes'] as $n): ?>
              <button type="button" class="nbtn play-note" data-id="<?= AppHelper::e($n['id']) ?>" data-url="<?= AppHelper::e($n['audioUrl']) ?>" data-title="<?= AppHelper::e($n['title']) ?>">
                <strong><?= AppHelper::e($n['pitch']) ?></strong>
                <span class="mono tiny"><?= AppHelper::e($n['frequencyHz']) ?>Hz</span>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <audio id="ga" preload="none"></audio>
  <script><?= $js ?></script>
</body>
</html><?php
        exit;
    }

    public static function renderScript(): void
    {
        header('Content-Type: application/javascript; charset=utf-8');
        $embedUrl = json_encode(AppHelper::url('embed'), JSON_UNESCAPED_UNICODE);
        echo <<<JS
(function(){
  var target = document.getElementById('amsac-embed') || document.body;
  var iframe = document.createElement('iframe');
  iframe.src = {$embedUrl};
  iframe.title = 'Trình nhúng Âm Sắc Studio';
  iframe.style.width = '100%';
  iframe.style.minHeight = '420px';
  iframe.style.border = '1px solid #e2e8f0';
  iframe.style.borderRadius = '12px';
  iframe.setAttribute('allow', 'autoplay');
  target.appendChild(iframe);
})();
JS;
        exit;
    }

    public static function renderDemoHost(): void
    {
        $css = AssetsModule::css();
        $embedUrl = AppHelper::url('embed');
        $scriptUrl = AppHelper::url('embed_js');
        $snippet = '<iframe src="' . $embedUrl . '" width="100%" height="460" style="border:1px solid #e2e8f0;border-radius:12px" title="Âm Sắc Studio"></iframe>';
        ?><!doctype html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Demo nhúng iframe — <?= AppHelper::e(AppConfig::APP_NAME) ?></title>
  <style><?= $css ?></style>
</head>
<body style="padding:20px">
  <div class="wrap stack">
    <div class="sec-h">
      <div>
        <h1 style="margin:0">Trang ví dụ nhúng iframe (demo-host)</h1>
        <p class="muted small" style="margin:4px 0 0">Minh họa cách nhúng trực tiếp kho âm mẫu Âm Sắc Studio vào một website khác.</p>
      </div>
      <a href="<?= AppHelper::e(AppHelper::url('home')) ?>" class="btn btn-out btn-sm">← Về trang chủ</a>
    </div>
    <div class="card stack">
      <strong>Mã nhúng iframe:</strong>
      <textarea rows="2" readonly class="mono small"><?= AppHelper::e($snippet) ?></textarea>
      <div class="tiny">Hoặc dùng script nhúng: <code>&lt;div id="amsac-embed"&gt;&lt;/div&gt;&lt;script src="<?= AppHelper::e($scriptUrl) ?>"&gt;&lt;/script&gt;</code></div>
    </div>
    <iframe src="<?= AppHelper::e($embedUrl) ?>" width="100%" height="520" style="border:1px solid #e2e8f0;border-radius:12px;background:#fff" title="Khung nhúng Âm Sắc Studio"></iframe>
  </div>
</body>
</html><?php
        exit;
    }
}

// =============================================================================
// 6. MODULE: templates/
// =============================================================================

final class LayoutTemplate
{
    public static function render(string $route, string $title, ?array $user, bool $isAdmin, string $csrf, ?string $flash, string $flashType, string $contentHtml): void
    {
        $navItems = [
            ['home', 'Trang chủ'],
            ['library', 'Kho âm thanh'],
            ['search', 'Nhận diện AI'],
            ['compare', 'So sánh A/B'],
            $isAdmin ? ['admin', 'Quản trị'] : ['contribute', 'Đóng góp'],
        ];
        $css = AssetsModule::css();
        $js = AssetsModule::js();
        ?><!doctype html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title><?= AppHelper::e($title) ?> — <?= AppHelper::e(AppConfig::APP_NAME) ?></title>
  <style><?= $css ?></style>
</head>
<body data-csrf="<?= AppHelper::e($csrf) ?>">
  <header class="hdr">
    <div class="hdr-in">
      <a href="<?= AppHelper::e(AppHelper::url('home')) ?>" class="brand">
        <span class="logo">♪</span>
        <span><?= AppHelper::e(AppConfig::APP_NAME) ?></span>
      </a>
      <nav class="nav-d" aria-label="Điều hướng chính">
        <?php foreach ($navItems as [$id, $lbl]): ?>
          <a href="<?= AppHelper::e(AppHelper::url($id)) ?>" class="<?= $route === $id ? 'on' : '' ?>"><?= AppHelper::e($lbl) ?></a>
        <?php endforeach; ?>
      </nav>
      <div>
        <?php if ($user !== null): ?>
          <form method="post" action="<?= AppHelper::e(AppHelper::url('logout')) ?>" class="inl">
            <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
            <button type="submit" class="btn btn-dark btn-sm">
              <?= AppHelper::e($user['displayName']) ?> (<?= $isAdmin ? 'Admin' : 'Người dùng' ?>) · Đăng xuất
            </button>
          </form>
        <?php else: ?>
          <a href="<?= AppHelper::e(AppHelper::url('login')) ?>" class="btn btn-dark btn-sm">Đăng nhập / Đăng ký</a>
        <?php endif; ?>
      </div>
    </div>
    <nav class="nav-m" aria-label="Điều hướng di động">
      <?php foreach ($navItems as [$id, $lbl]): ?>
        <a href="<?= AppHelper::e(AppHelper::url($id)) ?>" class="<?= $route === $id ? 'on' : '' ?>"><?= AppHelper::e($lbl) ?></a>
      <?php endforeach; ?>
    </nav>
  </header>

  <main class="wrap main">
    <?php if ($flash !== null && $flash !== ''): ?>
      <div role="status" class="alert <?= $flashType === 'error' ? 'err' : 'ok' ?>"><?= AppHelper::e($flash) ?></div>
    <?php endif; ?>

    <section class="pbar" aria-label="Trình phát âm thanh">
      <div id="ps" role="status" aria-live="polite" class="pstatus">Sẵn sàng phát âm mẫu. Bấm chọn nốt nhạc hoặc nút "Phát" để nghe.</div>
      <div class="row">
        <button type="button" id="pstop" class="btn btn-out btn-sm">Dừng phát</button>
        <button type="button" id="pbrk" class="btn btn-out btn-sm" data-url="<?= AppHelper::e(AppHelper::url('audio', ['id' => 'broken-test-sample'])) ?>">Kiểm tra lỗi tệp</button>
      </div>
    </section>

    <?= $contentHtml ?>
  </main>

  <footer class="ftr">
    <div class="wrap ftr-in">
      <span><strong><?= AppHelper::e(AppConfig::APP_NAME) ?></strong> · Kho âm thanh nhạc cụ PHP 8+ theo module (gộp trong 1 tệp app.php)</span>
      <div class="row">
        <a href="<?= AppHelper::e(AppHelper::url('embed')) ?>" target="_blank" rel="noreferrer">Trình nhúng iframe</a>
        <span>·</span>
        <a href="<?= AppHelper::e(AppHelper::url('demo_host')) ?>" target="_blank" rel="noreferrer">Demo Host</a>
        <?php if ($isAdmin): ?>
          <span>·</span>
          <a href="<?= AppHelper::e(AppHelper::url('tests')) ?>">Kiểm thử module</a>
        <?php endif; ?>
      </div>
    </div>
  </footer>
  <audio id="ga" preload="none"></audio>
  <script><?= $js ?></script>
</body>
</html><?php
    }
}

final class HomeTemplate
{
    public static function render(array $published, ?array $user): string
    {
        ob_start(); ?>
        <section class="hero">
          <p class="eyebrow">Kho âm mẫu nhạc cụ chuẩn phòng thu · PHP 8 Module (app.php)</p>
          <h1>Tìm nhạc cụ qua âm mẫu và nhận diện giai điệu tức thì</h1>
          <p class="muted" style="max-width:680px">
            Duyệt kho âm mẫu gom theo từng loại nhạc cụ chính (Guitar, Violin, Cello, Grand Piano, Đàn Tranh, Sáo Trúc, Sáo Bạc, Kèn Trumpet, Trống Snare),
            chọn từng nốt để nghe thử, so sánh A/B từ tệp ngoài hoặc từ kho mẫu, đánh giá cộng đồng và nhận diện bằng AI.
          </p>
          <div class="row" style="margin-top:16px">
            <a href="<?= AppHelper::e(AppHelper::url('search')) ?>" class="btn btn-amber">Tải âm mẫu &amp; Nhận diện AI</a>
            <a href="<?= AppHelper::e(AppHelper::url('library')) ?>" class="btn btn-out">Mở kho âm thanh (<?= count($published) ?> nốt)</a>
          </div>
        </section>

        <section class="sec">
          <div class="sec-h">
            <h2>Khám phá theo họ nhạc cụ</h2>
            <a href="<?= AppHelper::e(AppHelper::url('library')) ?>" class="small" style="color:#b45309;font-weight:600">Xem tất cả</a>
          </div>
          <div class="fg">
            <?php foreach (AppConfig::FAMILIES as $fam):
              $fn = array_filter($published, static fn(array $s): bool => ($s['family'] ?? '') === $fam);
              $ic = count(array_unique(array_map(static fn(array $s): string => mb_strtolower((string) ($s['instrumentName'] ?? '')), $fn))); ?>
              <a href="<?= AppHelper::e(AppHelper::url('library', ['family' => $fam])) ?>" class="fcard">
                <strong>Họ <?= AppHelper::e($fam) ?></strong>
                <span class="mono tiny"><?= $ic ?> nhạc cụ · <?= count($fn) ?> nốt</span>
              </a>
            <?php endforeach; ?>
          </div>
        </section>

        <section class="g3">
          <div class="card">
            <h3>Nhận diện giai điệu AI</h3>
            <p class="muted small">Tải tệp nốt đơn (&le; 5 giây), hiển thị rõ 3 trạng thái, hỗ trợ Thử lại theo query_id và gửi phản hồi kết quả chưa phù hợp.</p>
            <a href="<?= AppHelper::e(AppHelper::url('search')) ?>" class="small" style="color:#b45309;font-weight:600">Mở Nhận diện AI →</a>
          </div>
          <div class="card">
            <h3>So sánh âm sắc A/B</h3>
            <p class="muted small">Đẩy tệp âm thanh từ ngoài thiết bị hoặc chọn mẫu từ kho cho cả Mẫu A và Mẫu B, phát nối tiếp A → B.</p>
            <a href="<?= AppHelper::e(AppHelper::url('compare')) ?>" class="small" style="color:#b45309;font-weight:600">Mở So sánh A/B →</a>
          </div>
          <div class="card">
            <h3><?= $user !== null ? 'Đóng góp âm mẫu' : 'Tài khoản &amp; Đánh giá' ?></h3>
            <p class="muted small"><?= $user !== null ? 'Gửi mẫu nhạc cụ mới lên kho để Quản trị viên kiểm duyệt.' : 'Đăng ký tài khoản Email kèm mật khẩu để đánh giá sao và bình luận từng mẫu.' ?></p>
            <a href="<?= AppHelper::e(AppHelper::url($user !== null ? 'contribute' : 'register')) ?>" class="small" style="color:#b45309;font-weight:600"><?= $user !== null ? 'Đi tới Đóng góp →' : 'Đăng ký ngay →' ?></a>
          </div>
        </section>
        <?php return (string) ob_get_clean();
    }
}

final class BrowseTemplate
{
    public static function render(array $groups, array $pitches, string $q, string $famFilter, string $pitchFilter, CommentModel $comments, ?array $user, string $csrf): string
    {
        ob_start(); ?>
        <section class="sec">
          <div class="sec-h">
            <div>
              <h1>Kho âm thanh nhạc cụ</h1>
              <p class="muted small" style="margin:4px 0 0">Mỗi khung là 1 loại nhạc cụ chính với hình minh họa riêng; chọn nốt bên trong để nghe thử, tải WAV và đánh giá.</p>
            </div>
          </div>

          <form method="get" action="" class="filters card">
            <input type="hidden" name="route" value="library">
            <label class="fld">
              <span>Từ khóa tìm kiếm</span>
              <input type="search" name="q" value="<?= AppHelper::e($q) ?>" placeholder="Violin, Guitar, Sáo Trúc, C4...">
            </label>
            <label class="fld">
              <span>Lọc theo họ nhạc cụ</span>
              <select name="family">
                <?php foreach (array_merge(['Tất cả'], AppConfig::FAMILIES) as $fam): ?>
                  <option value="<?= AppHelper::e($fam) ?>" <?= $famFilter === $fam ? 'selected' : '' ?>><?= AppHelper::e($fam) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="fld">
              <span>Lọc theo cao độ (Pitch)</span>
              <select name="pitch">
                <?php foreach ($pitches as $p): ?>
                  <option value="<?= AppHelper::e($p) ?>" <?= $pitchFilter === $p ? 'selected' : '' ?>><?= AppHelper::e($p) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <div class="row">
              <button type="submit" class="btn btn-dark btn-sm">Lọc kho mẫu</button>
              <a href="<?= AppHelper::e(AppHelper::url('library')) ?>" class="btn btn-out btn-sm">Đặt lại</a>
            </div>
          </form>

          <?php if (empty($groups)): ?>
            <div class="card alert">Chưa có mẫu âm thanh nào khớp với bộ lọc hiện tại.</div>
          <?php else: ?>
            <div class="ig">
              <?php foreach ($groups as $g):
                $first = $g['notes'][0];
                $st = $comments->ratingStats((string) $first['id']);
                $cmts = $comments->approvedForSample((string) $first['id']); ?>
                <article class="inst">
                  <div class="inst-h">
                    <div class="inst-title">
                      <?= SampleRepository::instrumentSvg((string) $g['slug'], (string) $g['family']) ?>
                      <div>
                        <h2><?= AppHelper::e($g['instrumentName']) ?></h2>
                        <p class="tiny" style="margin:2px 0 0">Họ <?= AppHelper::e($g['family']) ?> · <?= count($g['notes']) ?> nốt · <?= AppHelper::e($g['license']) ?></p>
                      </div>
                    </div>
                    <span class="mono tiny"><?= (int) $g['totalPlays'] ?> nghe · <?= (int) $g['totalDownloads'] ?> tải</span>
                  </div>

                  <div class="notes" role="group" aria-label="Chọn nốt nhạc <?= AppHelper::e($g['instrumentName']) ?>">
                    <?php foreach ($g['notes'] as $idx => $n): ?>
                      <button type="button" class="nbtn play-note <?= $idx === 0 ? 'on' : '' ?>"
                              data-id="<?= AppHelper::e($n['id']) ?>"
                              data-url="<?= AppHelper::e($n['audioUrl']) ?>"
                              data-title="<?= AppHelper::e($n['title']) ?>">
                        <strong><?= AppHelper::e($n['pitch']) ?></strong>
                        <span class="mono tiny"><?= AppHelper::e($n['frequencyHz']) ?>Hz</span>
                      </button>
                    <?php endforeach; ?>
                  </div>

                  <details>
                    <summary>Thông tin nguồn &amp; giấy phép</summary>
                    <p class="small muted" style="margin:6px 0 0">
                      Nguồn thu: <strong><?= AppHelper::e($g['source']) ?></strong><br>
                      Giấy phép: <strong><?= AppHelper::e($g['license']) ?></strong> · Người tải: <?= AppHelper::e($first['uploaderName'] ?? 'Ban biên tập') ?>
                    </p>
                  </details>

                  <div class="meta">
                    <button type="button" class="btn btn-dark btn-sm js-play main-play-btn"
                            data-url="<?= AppHelper::e($first['audioUrl']) ?>"
                            data-title="<?= AppHelper::e($first['title']) ?>">
                      ▶ Phát: <?= AppHelper::e($first['title']) ?>
                    </button>
                    <a href="<?= AppHelper::e($first['audioUrl'] . '&download=1') ?>" class="btn btn-out btn-sm sample-dl-btn">Tải WAV</a>
                  </div>

                  <div class="meta tiny">
                    <span>Đánh giá: <strong><?= $st['count'] > 0 ? AppHelper::e($st['label']) . '/5 sao' : 'Chưa có đánh giá' ?></strong> (<?= $st['count'] ?>)</span>
                    <span><?= (int) ($first['playCount'] ?? 0) ?> lượt nghe nốt đầu</span>
                  </div>

                  <details>
                    <summary>Đánh giá &amp; Bình luận (<?= count($cmts) ?>)</summary>
                    <div class="stack" style="margin-top:10px">
                      <?php if ($user !== null): ?>
                        <form method="post" action="<?= AppHelper::e(AppHelper::url('library')) ?>" class="stack">
                          <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
                          <input type="hidden" name="action" value="submit_comment">
                          <input type="hidden" name="sample_id" class="cmt-sample-id" value="<?= AppHelper::e($first['id']) ?>">
                          <div class="g2">
                            <label class="fld">
                              <span>Số sao</span>
                              <select name="rating">
                                <option value="5">5 sao</option>
                                <option value="4">4 sao</option>
                                <option value="3">3 sao</option>
                                <option value="2">2 sao</option>
                                <option value="1">1 sao</option>
                              </select>
                            </label>
                            <label class="fld">
                              <span>Chất lượng âm thanh</span>
                              <select name="quality_tag">
                                <?php foreach (AppConfig::QUALITY_TAGS as $tg): ?>
                                  <option value="<?= AppHelper::e($tg) ?>"><?= AppHelper::e($tg) ?></option>
                                <?php endforeach; ?>
                              </select>
                            </label>
                          </div>
                          <label class="fld">
                            <span>Nhận xét của bạn</span>
                            <textarea name="content" rows="2" maxlength="500" required placeholder="Chia sẻ cảm nhận về độ rõ, tạp âm, âm sắc..."></textarea>
                          </label>
                          <button type="submit" class="btn btn-amber btn-sm">Gửi đánh giá</button>
                        </form>
                      <?php else: ?>
                        <p class="small muted" style="margin:0">Vui lòng <a href="<?= AppHelper::e(AppHelper::url('login')) ?>" style="color:#b45309;font-weight:600">đăng nhập</a> để gửi đánh giá và bình luận.</p>
                      <?php endif; ?>
                      <?php if (empty($cmts)): ?>
                        <p class="small muted" style="margin:0">Chưa có bình luận nào cho mẫu này.</p>
                      <?php endif; ?>
                      <?php foreach ($cmts as $c): ?>
                        <div class="cmt">
                          <strong><?= AppHelper::e($c['authorName']) ?></strong> · <?= (int) $c['rating'] ?>/5 sao · <span class="badge"><?= AppHelper::e($c['qualityTag']) ?></span>
                          <p><?= AppHelper::e($c['content']) ?></p>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </details>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
        <?php return (string) ob_get_clean();
    }
}

final class SearchTemplate
{
    public static function render(): string
    {
        ob_start(); ?>
        <section class="card stack">
          <div>
            <h1 style="margin:0">Tìm và nhận diện giai điệu / nhạc cụ từ một nốt</h1>
            <p class="muted small" style="margin:4px 0 0">Tải tệp âm thanh nốt đơn ngắn (&le; 5 giây; WAV, MP3, OGG, M4A, WEBM, FLAC). Máy chủ PHP sử dụng biến môi trường <code>GEMINI_API_KEY</code> để phân tích.</p>
          </div>

          <label class="fld">
            <span>Chọn tệp âm thanh nốt đơn (giới hạn thời lượng &le; 5 giây, tối đa 6 MB)</span>
            <input id="ai-f" type="file" accept="audio/*">
          </label>

          <div class="terms">
            Điều kiện sử dụng: Tệp âm thanh tải lên chỉ dùng để phân tích đặc trưng âm học và đối chiếu mẫu trong kho; không công bố công khai nếu bạn không gửi đóng góp ở mục Đóng góp.
          </div>

          <div class="row">
            <button id="ai-go" type="button" class="btn btn-amber" data-api="<?= AppHelper::e(AppHelper::url('api_ai_recognize')) ?>">Phân tích &amp; Nhận diện AI</button>
            <a href="<?= AppHelper::e(AppHelper::url('library')) ?>" class="btn btn-out">Chuyển sang lọc kho mẫu thủ công</a>
          </div>

          <div id="ai-st" class="alert" role="status" aria-live="polite">Chưa có kết quả. Hãy chọn một tệp âm thanh và bấm "Phân tích &amp; Nhận diện AI".</div>

          <div id="ai-err-actions" class="row" style="display:none">
            <button id="ai-retry" type="button" class="btn btn-dark btn-sm" data-api="<?= AppHelper::e(AppHelper::url('api_ai_retry')) ?>">↻ Thử lại (dùng lại query_id đã lưu)</button>
            <a href="<?= AppHelper::e(AppHelper::url('library')) ?>" class="btn btn-out btn-sm">Lọc kho mẫu thủ công</a>
          </div>

          <div id="ai-result" class="stack" style="display:none">
            <div id="ai-summary" class="card" style="background:#f8fafc"></div>

            <div class="sec-h">
              <h2 style="margin:0;font-size:18px">Các mẫu âm sắc gần nhất</h2>
              <label class="fld" style="min-width:180px">
                <span class="tiny">Lọc kết quả theo họ nhạc cụ</span>
                <select id="ai-fam-filter">
                  <option value="Tất cả">Tất cả họ</option>
                  <?php foreach (AppConfig::FAMILIES as $fam): ?>
                    <option value="<?= AppHelper::e($fam) ?>"><?= AppHelper::e($fam) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
            </div>

            <div id="ai-matches" class="stack"></div>

            <form id="fb-form" class="card stack" data-api="<?= AppHelper::e(AppHelper::url('api_feedback')) ?>" style="background:#fffbeb;border-color:#fde68a">
              <strong>Phản hồi kết quả không phù hợp</strong>
              <input type="hidden" id="fb-query" value="">
              <div class="g2">
                <label class="fld">
                  <span>Chọn mẫu chưa phù hợp</span>
                  <select id="fb-sample" required></select>
                </label>
                <label class="fld">
                  <span>Lý do</span>
                  <select id="fb-reason">
                    <?php foreach (AppConfig::FEEDBACK_REASONS as $reason): ?>
                      <option value="<?= AppHelper::e($reason) ?>"><?= AppHelper::e($reason) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
              </div>
              <label class="fld">
                <span>Ghi chú thêm (tùy chọn)</span>
                <input type="text" id="fb-note" maxlength="300" placeholder="Ví dụ: Đây là tiếng Sáo Trúc chứ không phải Violin...">
              </label>
              <div class="row">
                <button type="submit" class="btn btn-dark btn-sm">Gửi phản hồi kèm query_id</button>
              </div>
              <div id="fb-msg" class="alert" role="status" style="display:none"></div>
            </form>
          </div>
        </section>
        <?php return (string) ob_get_clean();
    }
}

final class CompareTemplate
{
    public static function render(array $allGroups): string
    {
        ob_start(); ?>
        <section class="sec">
          <div class="sec-h">
            <div>
              <h1>So sánh âm sắc A/B</h1>
              <p class="muted small" style="margin:4px 0 0">Hỗ trợ đẩy tệp âm thanh từ ngoài thiết bị hoặc lấy mẫu từ kho cho cả Mẫu A và Mẫu B để đối chiếu trực tiếp.</p>
            </div>
            <button type="button" id="ab-seq" class="btn btn-amber btn-sm">Phát nối tiếp A → B</button>
          </div>

          <div class="g2">
            <?php foreach ([['A', 'upload', 'library'], ['B', 'library', 'upload']] as [$slot, $defaultMode, $other]): ?>
              <article class="card stack">
                <div class="sec-h">
                  <h2 style="margin:0">Mẫu <?= AppHelper::e($slot) ?></h2>
                  <div class="seg" role="tablist" aria-label="Nguồn Mẫu <?= AppHelper::e($slot) ?>">
                    <button type="button" class="sb <?= $defaultMode === 'upload' ? 'on' : '' ?>" data-ab="<?= AppHelper::e($slot) ?>:upload">Tải tệp ngoài</button>
                    <button type="button" class="sb <?= $defaultMode === 'library' ? 'on' : '' ?>" data-ab="<?= AppHelper::e($slot) ?>:library">Từ kho mẫu</button>
                  </div>
                </div>
                <label id="ab-up-<?= AppHelper::e($slot) ?>" class="fld" style="display:<?= $defaultMode === 'upload' ? 'flex' : 'none' ?>">
                  <span>Đẩy tệp âm thanh từ thiết bị</span>
                  <input id="ab-f-<?= AppHelper::e($slot) ?>" type="file" accept="audio/*">
                </label>
                <label id="ab-lb-<?= AppHelper::e($slot) ?>" class="fld" style="display:<?= $defaultMode === 'library' ? 'flex' : 'none' ?>">
                  <span>Chọn mẫu tham chiếu từ kho</span>
                  <select id="ab-sel-<?= AppHelper::e($slot) ?>">
                    <?php foreach ($allGroups as $g): ?>
                      <optgroup label="<?= AppHelper::e($g['instrumentName']) ?> (<?= AppHelper::e($g['family']) ?>)">
                        <?php foreach ($g['notes'] as $n): ?>
                          <option value="<?= AppHelper::e($n['audioUrl']) ?>"><?= AppHelper::e($n['title'] . ' · ' . $n['frequencyHz'] . 'Hz') ?></option>
                        <?php endforeach; ?>
                      </optgroup>
                    <?php endforeach; ?>
                  </select>
                </label>
                <button type="button" id="ab-p-<?= AppHelper::e($slot) ?>" class="btn btn-dark btn-sm">▶ Phát Mẫu <?= AppHelper::e($slot) ?></button>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
        <?php return (string) ob_get_clean();
    }
}

final class ContributeTemplate
{
    public static function render(?array $user, bool $isAdmin, string $csrf): string
    {
        ob_start(); ?>
        <section class="card stack">
          <div>
            <h1 style="margin:0">Đóng góp âm mẫu mới</h1>
            <p class="muted small" style="margin:4px 0 0"><?= $isAdmin ? 'Mẫu do Admin thêm sẽ được công bố ngay trên kho.' : 'Mẫu đóng góp sẽ ở trạng thái chờ duyệt cho đến khi Admin kiểm duyệt.' ?></p>
          </div>
          <?php if ($user === null): ?>
            <div class="alert">Vui lòng <a href="<?= AppHelper::e(AppHelper::url('login')) ?>" style="color:#b45309;font-weight:600">đăng nhập</a> hoặc <a href="<?= AppHelper::e(AppHelper::url('register')) ?>" style="color:#b45309;font-weight:600">đăng ký</a> trước khi đóng góp mẫu.</div>
          <?php else: ?>
            <form method="post" action="<?= AppHelper::e(AppHelper::url('contribute')) ?>" enctype="multipart/form-data" class="stack">
              <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
              <input type="hidden" name="action" value="create_sample">
              <div class="g2">
                <label class="fld"><span>Tên mẫu *</span><input type="text" name="title" required maxlength="100" placeholder="Đàn Bầu C4 phòng thu"></label>
                <label class="fld"><span>Tên nhạc cụ chính *</span><input type="text" name="instrument_name" required maxlength="80" placeholder="Đàn Bầu"></label>
              </div>
              <div class="g3">
                <label class="fld"><span>Họ nhạc cụ</span><select name="family"><?php foreach (AppConfig::FAMILIES as $fam): ?><option value="<?= AppHelper::e($fam) ?>"><?= AppHelper::e($fam) ?></option><?php endforeach; ?></select></label>
                <label class="fld"><span>Nốt (Pitch)</span><input type="text" name="pitch" required maxlength="16" value="C4"></label>
                <label class="fld"><span>Tần số (Hz)</span><input type="number" step="0.01" min="20" max="8000" name="frequency_hz" required value="261.63"></label>
              </div>
              <div class="g2">
                <label class="fld"><span>Nguồn thu</span><input type="text" name="source" maxlength="150" placeholder="Phòng thu cá nhân"></label>
                <label class="fld"><span>Giấy phép</span><select name="license"><option value="CC BY 4.0">CC BY 4.0</option><option value="CC0 1.0">CC0 1.0</option></select></label>
              </div>
              <label class="fld"><span>Tệp âm thanh (WAV/MP3/OGG/M4A/WEBM/FLAC, &le; 6 MB)</span><input type="file" name="audio_file" accept="audio/*"></label>
              <div><button type="submit" class="btn btn-amber">Gửi mẫu đóng góp</button></div>
            </form>
          <?php endif; ?>
        </section>
        <?php return (string) ob_get_clean();
    }
}

final class AuthTemplate
{
    public static function render(string $mode, ?string $error, bool $showFirstAdminClaim, string $csrf): void
    {
        $isRegister = $mode === 'register';
        $css = AssetsModule::css();
        $js = AssetsModule::js();
        ?><!doctype html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title><?= $isRegister ? 'Đăng ký' : 'Đăng nhập' ?> — <?= AppHelper::e(AppConfig::APP_NAME) ?></title>
  <style><?= $css ?></style>
</head>
<body class="auth-bg" data-csrf="<?= AppHelper::e($csrf) ?>">
  <div class="auth-shell">
    <aside class="auth-left">
      <div class="sec-h">
        <a href="<?= AppHelper::e(AppHelper::url('home')) ?>" class="back">← Về trang chủ</a>
        <strong>♪ <?= AppHelper::e(AppConfig::APP_NAME) ?></strong>
      </div>
      <div>
        <p style="color:#fbbf24;font-size:12px;font-weight:700;text-transform:uppercase;margin:0">Kho âm mẫu &amp; AI nhận diện giai điệu</p>
        <h2><?= $isRegister ? 'Tạo tài khoản mới với mật khẩu bảo mật' : 'Đăng nhập vào Âm Sắc Studio' ?></h2>
        <p>Tài khoản Email bắt buộc mật khẩu riêng (được băm an toàn bằng <code>password_hash</code>), kèm tùy chọn vào nhanh với tư cách Khách. Để dùng thêm đăng nhập Google/GitHub trong PHP tự host, bạn có thể gắn OAuth Client ID riêng.</p>
      </div>
      <div class="small" style="color:#cbd5e1">Bảo vệ CSRF · Phân quyền Người dùng / Admin chặt chẽ · Gộp gọn trong 1 tệp app.php</div>
    </aside>

    <main class="auth-right">
      <div class="auth-box">
        <div class="auth-head">
          <div>
            <h1><?= $isRegister ? 'Đăng ký tài khoản' : 'Đăng nhập' ?></h1>
            <p class="muted small" style="margin:4px 0 0"><?= $isRegister ? 'Vui lòng nhập đầy đủ thông tin và mật khẩu tối thiểu 6 ký tự.' : 'Nhập email và mật khẩu để tiếp tục.' ?></p>
          </div>
          <div class="seg">
            <a href="<?= AppHelper::e(AppHelper::url('login')) ?>" class="sb <?= !$isRegister ? 'on' : '' ?>">Đăng nhập</a>
            <a href="<?= AppHelper::e(AppHelper::url('register')) ?>" class="sb <?= $isRegister ? 'on' : '' ?>">Đăng ký</a>
          </div>
        </div>

        <?php if ($error !== null && $error !== ''): ?>
          <div role="alert" class="alert err"><?= AppHelper::e($error) ?></div>
        <?php endif; ?>

        <?php if (!$isRegister): ?>
          <form method="post" action="<?= AppHelper::e(AppHelper::url('login')) ?>" class="stack">
            <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
            <input type="hidden" name="action" value="login">
            <label class="fld"><span>Email</span><input type="email" name="email" required autocomplete="email" placeholder="ten@example.com"></label>
            <label class="fld"><span>Mật khẩu</span>
              <div class="pw"><input type="password" name="password" required minlength="6" autocomplete="current-password" placeholder="Nhập mật khẩu"><button type="button" class="pw-tgl">Hiện</button></div>
            </label>
            <button type="submit" class="btn btn-dark btn-full">Đăng nhập bằng Email</button>
          </form>
        <?php else: ?>
          <form method="post" action="<?= AppHelper::e(AppHelper::url('register')) ?>" class="stack">
            <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
            <input type="hidden" name="action" value="register">
            <label class="fld"><span>Tên hiển thị / Nghệ danh</span><input type="text" name="display_name" required maxlength="80" placeholder="Nguyễn Minh Quân"></label>
            <label class="fld"><span>Email</span><input type="email" name="email" required autocomplete="email" placeholder="ten@example.com"></label>
            <div class="g2">
              <label class="fld"><span>Mật khẩu *</span>
                <div class="pw"><input id="pw-reg" type="password" name="password" required minlength="6" autocomplete="new-password" placeholder=">= 6 ký tự"><button type="button" class="pw-tgl">Hiện</button></div>
              </label>
              <label class="fld"><span>Xác nhận mật khẩu *</span>
                <div class="pw"><input type="password" name="confirm_password" required minlength="6" autocomplete="new-password" placeholder="Nhập lại"><button type="button" class="pw-tgl">Hiện</button></div>
              </label>
            </div>
            <div>
              <div class="pw-meter"><span id="pw-bar"></span></div>
              <div id="pw-txt" class="tiny">Độ mạnh: chưa nhập mật khẩu</div>
            </div>
            <label class="fld"><span>Họ nhạc cụ yêu thích</span>
              <select name="favorite_family">
                <?php foreach (AppConfig::FAMILIES as $fam): ?>
                  <option value="<?= AppHelper::e($fam) ?>"><?= AppHelper::e($fam) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <?php if ($showFirstAdminClaim): ?>
              <label class="chk">
                <input type="checkbox" name="claim_first_admin" value="1">
                <span>Thiết lập tài khoản đầu tiên này làm Quản trị viên (Admin)</span>
              </label>
            <?php endif; ?>
            <button type="submit" class="btn btn-amber btn-full">Tạo tài khoản mới</button>
          </form>
        <?php endif; ?>

        <div class="divr"><span>Hoặc tiếp tục nhanh</span></div>
        <form method="post" action="<?= AppHelper::e(AppHelper::url($mode)) ?>">
          <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
          <input type="hidden" name="action" value="guest">
          <button type="submit" class="btn btn-out btn-full">Vào nhanh với tư cách Khách</button>
        </form>
        <p class="small muted" style="text-align:center;margin:0">
          <?php if (!$isRegister): ?>
            Chưa có tài khoản? <a href="<?= AppHelper::e(AppHelper::url('register')) ?>" style="color:#b45309;font-weight:600">Đăng ký ngay</a>
          <?php else: ?>
            Đã có tài khoản? <a href="<?= AppHelper::e(AppHelper::url('login')) ?>" style="color:#b45309;font-weight:600">Đăng nhập ngay</a>
          <?php endif; ?>
        </p>
      </div>
    </main>
  </div>
  <script><?= $js ?></script>
</body>
</html><?php
        exit;
    }
}

final class AdminTemplate
{
    public static function render(array $totals, array $allSamples, array $allComments, array $allFeedback, array $allUsers, string $csrf): string
    {
        $pendingCount = count(array_filter($allSamples, static fn(array $s): bool => ($s['status'] ?? '') === 'pending'));
        $openFbCount = count(array_filter($allFeedback, static fn(array $f): bool => ($f['status'] ?? '') === 'open'));
        ob_start(); ?>
        <section class="sec">
          <div class="sec-h">
            <div>
              <h1>Quản trị hệ thống (Admin)</h1>
              <p class="muted small" style="margin:4px 0 0">Chỉ hiển thị cho tài khoản Admin: thống kê, thêm/sửa/công bố mẫu, đồng bộ chỉ mục, phản hồi AI, bình luận và phân quyền.</p>
            </div>
            <div class="row">
              <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="inl">
                <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
                <input type="hidden" name="action" value="rebuild_index">
                <button type="submit" class="btn btn-amber btn-sm">Cập nhật danh sách tìm kiếm</button>
              </form>
              <a href="<?= AppHelper::e(AppHelper::url('tests')) ?>" class="btn btn-out btn-sm">Chạy kiểm thử module</a>
            </div>
          </div>

          <div class="g4">
            <div class="card stat"><span class="tiny">Lượt truy cập</span><strong><?= (int) ($totals['visits'] ?? 0) ?></strong></div>
            <div class="card stat"><span class="tiny">Lượt nghe</span><strong><?= (int) ($totals['plays'] ?? 0) ?></strong></div>
            <div class="card stat"><span class="tiny">Lượt tải file</span><strong><?= (int) ($totals['downloads'] ?? 0) ?></strong></div>
            <div class="card stat"><span class="tiny">Nhận diện AI</span><strong><?= (int) ($totals['aiSearches'] ?? 0) ?></strong></div>
            <div class="card stat"><span class="tiny">Mẫu chờ duyệt</span><strong><?= $pendingCount ?></strong></div>
            <div class="card stat"><span class="tiny">Phản hồi AI mới</span><strong><?= $openFbCount ?></strong></div>
          </div>

          <details class="card">
            <summary>+ Thêm mẫu âm thanh mới trực tiếp (công bố ngay)</summary>
            <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" enctype="multipart/form-data" class="stack" style="margin-top:12px">
              <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
              <input type="hidden" name="action" value="create_sample">
              <div class="g2">
                <label class="fld"><span>Tên mẫu *</span><input type="text" name="title" required maxlength="100" placeholder="Đàn Nguyệt G4"></label>
                <label class="fld"><span>Tên nhạc cụ chính *</span><input type="text" name="instrument_name" required maxlength="80" placeholder="Đàn Nguyệt"></label>
              </div>
              <div class="g3">
                <label class="fld"><span>Họ nhạc cụ</span><select name="family"><?php foreach (AppConfig::FAMILIES as $fam): ?><option value="<?= AppHelper::e($fam) ?>"><?= AppHelper::e($fam) ?></option><?php endforeach; ?></select></label>
                <label class="fld"><span>Nốt (Pitch)</span><input type="text" name="pitch" required maxlength="16" value="G4"></label>
                <label class="fld"><span>Tần số (Hz)</span><input type="number" step="0.01" min="20" max="8000" name="frequency_hz" required value="392.00"></label>
              </div>
              <div class="g3">
                <label class="fld"><span>Nguồn thu</span><input type="text" name="source" maxlength="150" value="Phòng thu Âm Sắc"></label>
                <label class="fld"><span>Giấy phép</span><select name="license"><option value="CC BY 4.0">CC BY 4.0</option><option value="CC0 1.0">CC0 1.0</option></select></label>
                <label class="fld"><span>Tệp âm thanh (&le; 6 MB)</span><input type="file" name="audio_file" accept="audio/*"></label>
              </div>
              <div><button type="submit" class="btn btn-dark btn-sm">Thêm và công bố</button></div>
            </form>
          </details>

          <div class="card stack">
            <h2 style="margin:0">Quản lý kho nhạc cụ (<?= count($allSamples) ?> mẫu)</h2>
            <div class="twrap">
              <table>
                <thead>
                  <tr><th>Mẫu &amp; Sửa nhãn</th><th>Nhạc cụ</th><th>Nốt</th><th>Lượt nghe / tải</th><th>Trạng thái</th><th>Thao tác</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($allSamples as $s):
                    $stClass = match ($s['status'] ?? '') {
                        'published' => 'pub',
                        'pending' => 'pen',
                        default => 'unp',
                    }; ?>
                    <tr>
                      <td>
                        <strong><?= AppHelper::e($s['title']) ?></strong>
                        <details style="margin-top:4px">
                          <summary class="tiny">Sửa nhãn</summary>
                          <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="stack" style="margin-top:6px;min-width:220px">
                            <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
                            <input type="hidden" name="action" value="update_sample">
                            <input type="hidden" name="sample_id" value="<?= AppHelper::e($s['id']) ?>">
                            <input type="text" name="title" value="<?= AppHelper::e($s['title']) ?>" required>
                            <input type="text" name="instrument_name" value="<?= AppHelper::e($s['instrumentName']) ?>" required>
                            <div class="g2">
                              <select name="family"><?php foreach (AppConfig::FAMILIES as $fam): ?><option value="<?= AppHelper::e($fam) ?>" <?= ($s['family'] ?? '') === $fam ? 'selected' : '' ?>><?= AppHelper::e($fam) ?></option><?php endforeach; ?></select>
                              <input type="text" name="pitch" value="<?= AppHelper::e($s['pitch']) ?>" required>
                            </div>
                            <input type="text" name="license" value="<?= AppHelper::e($s['license'] ?? 'CC BY 4.0') ?>">
                            <button type="submit" class="btn btn-dark btn-sm">Lưu nhãn</button>
                          </form>
                        </details>
                      </td>
                      <td><?= AppHelper::e($s['instrumentName']) ?><div class="tiny">Họ <?= AppHelper::e($s['family']) ?></div></td>
                      <td class="mono"><?= AppHelper::e($s['pitch']) ?></td>
                      <td class="mono tiny"><?= (int) ($s['playCount'] ?? 0) ?> / <?= (int) ($s['downloadCount'] ?? 0) ?></td>
                      <td><span class="badge <?= $stClass ?>"><?= AppHelper::e($s['status']) ?></span></td>
                      <td>
                        <div class="row">
                          <button type="button" class="btn btn-out btn-sm js-play" data-url="<?= AppHelper::e($s['audioUrl']) ?>" data-title="<?= AppHelper::e($s['title']) ?>">Nghe thử</button>
                          <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="inl">
                            <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
                            <input type="hidden" name="action" value="sample_status">
                            <input type="hidden" name="sample_id" value="<?= AppHelper::e($s['id']) ?>">
                            <input type="hidden" name="status" value="<?= ($s['status'] ?? '') === 'published' ? 'unpublished' : 'published' ?>">
                            <button type="submit" class="btn btn-out btn-sm"><?= ($s['status'] ?? '') === 'published' ? 'Gỡ xuống' : 'Công bố' ?></button>
                          </form>
                          <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="inl">
                            <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
                            <input type="hidden" name="action" value="delete_sample">
                            <input type="hidden" name="sample_id" value="<?= AppHelper::e($s['id']) ?>">
                            <button type="submit" class="btn btn-del btn-sm">Xóa</button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="card stack">
            <h2 style="margin:0">Phản hồi kết quả AI không phù hợp (<?= count($allFeedback) ?>)</h2>
            <?php if (empty($allFeedback)): ?>
              <p class="small muted" style="margin:0">Chưa có phản hồi nào từ người dùng.</p>
            <?php else: ?>
              <div class="twrap">
                <table>
                  <thead><tr><th>query_id</th><th>sample_id</th><th>Lý do &amp; ghi chú</th><th>Trạng thái</th><th>Hành động</th></tr></thead>
                  <tbody>
                    <?php foreach ($allFeedback as $f): ?>
                      <tr>
                        <td class="mono tiny"><?= AppHelper::e($f['queryId']) ?></td>
                        <td class="mono tiny"><?= AppHelper::e($f['sampleId']) ?></td>
                        <td><strong><?= AppHelper::e($f['reason']) ?></strong><?php if (!empty($f['note'])): ?><div class="tiny"><?= AppHelper::e($f['note']) ?></div><?php endif; ?></td>
                        <td><span class="badge <?= ($f['status'] ?? '') === 'resolved' ? 'pub' : 'pen' ?>"><?= AppHelper::e($f['status']) ?></span></td>
                        <td class="row">
                          <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="inl">
                            <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
                            <input type="hidden" name="action" value="feedback_status">
                            <input type="hidden" name="feedback_id" value="<?= AppHelper::e($f['id']) ?>">
                            <input type="hidden" name="status" value="<?= ($f['status'] ?? '') === 'resolved' ? 'open' : 'resolved' ?>">
                            <button type="submit" class="btn btn-out btn-sm"><?= ($f['status'] ?? '') === 'resolved' ? 'Mở lại' : 'Đã xử lý' ?></button>
                          </form>
                          <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="inl">
                            <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
                            <input type="hidden" name="action" value="delete_feedback">
                            <input type="hidden" name="feedback_id" value="<?= AppHelper::e($f['id']) ?>">
                            <button type="submit" class="btn btn-del btn-sm">Xóa</button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>

          <div class="g2">
            <div class="card stack">
              <h2 style="margin:0">Kiểm duyệt bình luận (<?= count($allComments) ?>)</h2>
              <?php if (empty($allComments)): ?><p class="small muted" style="margin:0">Chưa có bình luận nào.</p><?php endif; ?>
              <?php foreach ($allComments as $c): ?>
                <div class="cmt">
                  <strong><?= AppHelper::e($c['authorName']) ?></strong> · <?= (int) $c['rating'] ?>/5 · <span class="badge"><?= AppHelper::e($c['status']) ?></span>
                  <p><?= AppHelper::e($c['content']) ?></p>
                  <div class="row" style="margin-top:6px">
                    <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="inl">
                      <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
                      <input type="hidden" name="action" value="comment_status">
                      <input type="hidden" name="comment_id" value="<?= AppHelper::e($c['id']) ?>">
                      <input type="hidden" name="status" value="<?= ($c['status'] ?? '') === 'approved' ? 'hidden' : 'approved' ?>">
                      <button type="submit" class="btn btn-out btn-sm"><?= ($c['status'] ?? '') === 'approved' ? 'Ẩn' : 'Duyệt' ?></button>
                    </form>
                    <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="inl">
                      <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
                      <input type="hidden" name="action" value="delete_comment">
                      <input type="hidden" name="comment_id" value="<?= AppHelper::e($c['id']) ?>">
                      <button type="submit" class="btn btn-del btn-sm">Xóa</button>
                    </form>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <div class="card stack">
              <h2 style="margin:0">Phân quyền người dùng (<?= count($allUsers) ?>)</h2>
              <?php if (empty($allUsers)): ?><p class="small muted" style="margin:0">Chưa có tài khoản đăng ký.</p><?php endif; ?>
              <?php foreach ($allUsers as $usr): ?>
                <div class="cmt meta">
                  <div>
                    <strong><?= AppHelper::e($usr['displayName']) ?></strong>
                    <div class="tiny"><?= AppHelper::e($usr['email']) ?> · <?= AppHelper::e($usr['role']) ?></div>
                  </div>
                  <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="inl">
                    <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
                    <input type="hidden" name="action" value="user_role">
                    <input type="hidden" name="user_id" value="<?= AppHelper::e($usr['id']) ?>">
                    <input type="hidden" name="role" value="<?= ($usr['role'] ?? '') === 'admin' ? 'user' : 'admin' ?>">
                    <button type="submit" class="btn btn-out btn-sm">Đổi sang <?= ($usr['role'] ?? '') === 'admin' ? 'User' : 'Admin' ?></button>
                  </form>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </section>
        <?php return (string) ob_get_clean();
    }
}

// =============================================================================
// 7. MODULE: src/Controllers/
// =============================================================================

final class AuthController
{
    private UserModel $users;

    public function __construct(UserModel $users)
    {
        $this->users = $users;
    }

    public function currentUser(): ?array
    {
        $u = $_SESSION['user'] ?? null;
        return is_array($u) ? $u : null;
    }

    public function isAdmin(): bool
    {
        $u = $this->currentUser();
        return $u !== null && ($u['role'] ?? '') === 'admin';
    }

    public function handleAuthPage(string $mode): void
    {
        $error = null;
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'POST') {
            if (!AppHelper::csrfValid($_POST['csrf_token'] ?? null)) {
                $error = 'Phiên làm việc không hợp lệ (CSRF). Vui lòng thử lại.';
            } else {
                $action = (string) ($_POST['action'] ?? $mode);
                if ($action === 'guest') {
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'id' => 'guest_' . bin2hex(random_bytes(4)),
                        'displayName' => 'Khách trải nghiệm',
                        'email' => '',
                        'role' => 'user',
                        'provider' => 'guest',
                    ];
                    AppHelper::redirect(AppHelper::url('home'));
                } elseif ($action === 'register') {
                    $error = $this->register();
                } else {
                    $error = $this->login();
                }
            }
        }
        $showFirstAdmin = $this->users->countAdmins() === 0 && AppConfig::adminEmailEnv() === '';
        AuthTemplate::render($mode, $error, $showFirstAdmin, AppHelper::csrfToken());
    }

    private function register(): ?string
    {
        $name = trim((string) ($_POST['display_name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $pw = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $fam = (string) ($_POST['favorite_family'] ?? 'Dây');

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            return 'Tên hiển thị phải từ 2 đến 80 ký tự.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Địa chỉ email không hợp lệ.';
        }
        if (strlen($pw) < 6) {
            return 'Mật khẩu bắt buộc tối thiểu 6 ký tự.';
        }
        if ($pw !== $confirm) {
            return 'Mật khẩu xác nhận không khớp.';
        }
        if ($this->users->findByEmail($email) !== null) {
            return 'Email này đã được đăng ký. Vui lòng chuyển sang Đăng nhập.';
        }

        // ADMIN_EMAIL trên môi trường máy chủ luôn có quyền ưu tiên tuyệt đối
        $adminEnv = AppConfig::adminEmailEnv();
        if ($adminEnv !== '') {
            $role = strcasecmp($email, $adminEnv) === 0 ? 'admin' : 'user';
        } else {
            $role = ($this->users->countAdmins() === 0 && !empty($_POST['claim_first_admin'])) ? 'admin' : 'user';
        }

        $record = $this->users->create([
            'id' => 'usr_' . bin2hex(random_bytes(6)),
            'displayName' => $name,
            'email' => $email,
            'passwordHash' => password_hash($pw, PASSWORD_DEFAULT),
            'favoriteFamily' => in_array($fam, AppConfig::FAMILIES, true) ? $fam : 'Dây',
            'provider' => 'email',
            'role' => $role,
            'createdAt' => gmdate('c'),
        ]);

        session_regenerate_id(true);
        $_SESSION['user'] = $this->users->sanitize($record);
        AppHelper::redirect(AppHelper::url('home'));
        return null;
    }

    private function login(): ?string
    {
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $pw = (string) ($_POST['password'] ?? '');
        $found = $this->users->findByEmail($email);
        if (!$found || empty($found['passwordHash']) || !password_verify($pw, (string) $found['passwordHash'])) {
            return 'Email hoặc mật khẩu không chính xác.';
        }
        session_regenerate_id(true);
        $_SESSION['user'] = $this->users->sanitize($found);
        AppHelper::redirect(AppHelper::url('home'));
        return null;
    }

    public function handleLogout(): void
    {
        if (AppHelper::csrfValid($_POST['csrf_token'] ?? null)) {
            $_SESSION = [];
            session_destroy();
        }
        AppHelper::redirect(AppHelper::url('home'));
    }
}

final class WebController
{
    private SampleRepository $samples;
    private CommentModel $comments;
    private FeedbackModel $feedback;
    private UserModel $users;
    private AudioStorageService $audioStorage;
    private AudioClassifierService $classifier;
    private AnalyticsService $analytics;
    private AuthController $auth;

    public function __construct(
        SampleRepository $samples,
        CommentModel $comments,
        FeedbackModel $feedback,
        UserModel $users,
        AudioStorageService $audioStorage,
        AudioClassifierService $classifier,
        AnalyticsService $analytics,
        AuthController $auth
    ) {
        $this->samples = $samples;
        $this->comments = $comments;
        $this->feedback = $feedback;
        $this->users = $users;
        $this->audioStorage = $audioStorage;
        $this->classifier = $classifier;
        $this->analytics = $analytics;
        $this->auth = $auth;
    }

    public function dispatch(string $route, string $method): void
    {
        if ($route === 'audio') {
            $this->handleAudio();
        }
        if ($route === 'api_samples') {
            $pub = $this->samples->filterPublished();
            AppHelper::jsonResponse([
                'samples' => $pub,
                'groups' => $this->samples->groupByInstrument($pub),
            ]);
        }
        if ($route === 'api_ai_recognize' && $method === 'POST') {
            $this->handleApiAiRecognize();
        }
        if ($route === 'api_ai_retry' && $method === 'POST') {
            $this->handleApiAiRetry();
        }
        if ($route === 'api_feedback' && $method === 'POST') {
            $this->handleApiFeedback();
        }
        if ($route === 'embed') {
            EmbedModule::renderIndex($this->samples);
        }
        if ($route === 'embed_js') {
            EmbedModule::renderScript();
        }
        if ($route === 'demo_host') {
            EmbedModule::renderDemoHost();
        }
        if ($route === 'logout' && $method === 'POST') {
            $this->auth->handleLogout();
        }
        if ($route === 'login' || $route === 'register') {
            $this->auth->handleAuthPage($route);
        }
        if ($route === 'admin' && !$this->auth->isAdmin()) {
            AppHelper::redirect(AppHelper::url('home'));
        }
        if ($route === 'tests') {
            if (!$this->auth->isAdmin()) {
                AppHelper::redirect(AppHelper::url('home'));
            }
            $this->renderTestsPage();
            return;
        }

        if ($method === 'GET' && in_array($route, ['home', 'library', 'search', 'compare'], true)) {
            $this->analytics->track('visits');
        }

        $flash = null;
        $flashType = 'success';
        if ($method === 'POST') {
            [$flash, $flashType] = $this->handlePostAction($route);
        }

        $user = $this->auth->currentUser();
        $isAdmin = $this->auth->isAdmin();
        $csrf = AppHelper::csrfToken();
        $published = $this->samples->filterPublished();

        switch ($route) {
            case 'library':
                $q = (string) ($_GET['q'] ?? '');
                $fam = (string) ($_GET['family'] ?? 'Tất cả');
                $pitch = (string) ($_GET['pitch'] ?? 'Tất cả');
                $groups = $this->samples->groupByInstrument($this->samples->filterPublished($q, $fam, $pitch));
                $content = BrowseTemplate::render($groups, $this->samples->listPitches($published), $q, $fam, $pitch, $this->comments, $user, $csrf);
                $title = 'Kho âm thanh';
                break;
            case 'search':
                $content = SearchTemplate::render();
                $title = 'Nhận diện AI';
                break;
            case 'compare':
                $content = CompareTemplate::render($this->samples->groupByInstrument($published));
                $title = 'So sánh A/B';
                break;
            case 'contribute':
                $content = ContributeTemplate::render($user, $isAdmin, $csrf);
                $title = 'Đóng góp âm mẫu';
                break;
            case 'admin':
                $snap = $this->analytics->snapshot();
                $totals = $snap['totals'] ?? ['visits' => 0, 'plays' => 0, 'downloads' => 0, 'aiSearches' => 0];
                $content = AdminTemplate::render(
                    $totals,
                    $this->samples->all(),
                    $this->comments->all(),
                    $this->feedback->all(),
                    $this->users->allPublic(),
                    $csrf
                );
                $title = 'Quản trị hệ thống';
                break;
            case 'home':
            default:
                $route = 'home';
                $content = HomeTemplate::render($published, $user);
                $title = 'Trang chủ';
                break;
        }

        LayoutTemplate::render($route, $title, $user, $isAdmin, $csrf, $flash, $flashType, $content);
    }

    private function handleAudio(): void
    {
        $id = (string) ($_GET['id'] ?? '');
        $download = ($_GET['download'] ?? '') === '1';

        if ($id === 'broken-test-sample') {
            AppHelper::jsonResponse(['error' => 'Tệp âm thanh lỗi mô phỏng.'], 404);
        }

        if (str_starts_with($id, 'uploaded-')) {
            $path = $this->audioStorage->resolveUploadedPath($id);
            if ($path === null) {
                http_response_code(404);
                echo 'Không tìm thấy tệp âm thanh.';
                exit;
            }
            $mime = function_exists('mime_content_type') ? (mime_content_type($path) ?: 'audio/wav') : 'audio/wav';
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . (string) filesize($path));
            if ($download) {
                header('Content-Disposition: attachment; filename="' . basename($path) . '"');
                $this->samples->incrementCounter($id, 'downloadCount');
                $this->analytics->track('downloads');
            } else {
                $this->samples->incrementCounter($id, 'playCount');
                $this->analytics->track('plays');
            }
            readfile($path);
            exit;
        }

        if ($download) {
            $this->samples->incrementCounter($id, 'downloadCount');
            $this->analytics->track('downloads');
        } else {
            $this->samples->incrementCounter($id, 'playCount');
            $this->analytics->track('plays');
        }

        $wav = $this->audioStorage->synthesizeWav(
            (string) ($_GET['family'] ?? 'Dây'),
            (float) ($_GET['freq'] ?? 261.63),
            (float) ($_GET['dur'] ?? 2.2),
            (int) ($_GET['variant'] ?? 1)
        );
        header('Content-Type: audio/wav');
        header('Content-Length: ' . (string) strlen($wav));
        if ($download) {
            $safe = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $id) ?: 'sample';
            header('Content-Disposition: attachment; filename="' . $safe . '.wav"');
        }
        echo $wav;
        exit;
    }

    private function handleApiAiRecognize(): void
    {
        $body = AppHelper::readJsonBody();
        if (!AppHelper::csrfValid(AppHelper::requestCsrfToken($body))) {
            AppHelper::jsonResponse(['error' => 'Phiên làm việc không hợp lệ (CSRF).'], 403);
        }
        if (empty($body['audioBase64'])) {
            AppHelper::jsonResponse(['error' => 'Thiếu dữ liệu âm thanh để phân tích.'], 400);
        }
        $queryId = '';
        try {
            $query = $this->classifier->createQuery(
                (string) $body['audioBase64'],
                (string) ($body['mimeType'] ?? 'audio/wav'),
                (string) ($body['fileName'] ?? 'sample.wav'),
                (float) ($body['durationSec'] ?? 0)
            );
            $queryId = (string) ($query['queryId'] ?? '');
            if (!empty($query['tooLong'])) {
                AppHelper::jsonResponse([
                    'queryId' => $queryId,
                    'error' => 'Tệp âm thanh vượt quá 5 giây. Vui lòng cắt ngắn đoạn nốt đơn.',
                ], 400);
            }
            $result = $this->classifier->classifyQuery($query);
            $this->analytics->track('aiSearches');
            AppHelper::jsonResponse($result);
        } catch (Throwable $ex) {
            AppHelper::jsonResponse(['error' => $ex->getMessage(), 'queryId' => $queryId], 502);
        }
    }

    private function handleApiAiRetry(): void
    {
        $body = AppHelper::readJsonBody();
        if (!AppHelper::csrfValid(AppHelper::requestCsrfToken($body))) {
            AppHelper::jsonResponse(['error' => 'Phiên làm việc không hợp lệ (CSRF).'], 403);
        }
        $queryId = trim((string) ($body['query_id'] ?? ''));
        $query = $this->classifier->loadQuery($queryId);
        if ($query === null) {
            AppHelper::jsonResponse(['error' => 'Không tìm thấy truy vấn đã lưu (query_id không hợp lệ hoặc đã hết hạn).'], 404);
        }
        try {
            $result = $this->classifier->classifyQuery($query);
            $this->analytics->track('aiSearches');
            AppHelper::jsonResponse($result);
        } catch (Throwable $ex) {
            AppHelper::jsonResponse(['error' => $ex->getMessage(), 'queryId' => $queryId], 502);
        }
    }

    private function handleApiFeedback(): void
    {
        $body = AppHelper::readJsonBody();
        if (!AppHelper::csrfValid(AppHelper::requestCsrfToken($body))) {
            AppHelper::jsonResponse(['error' => 'Phiên làm việc không hợp lệ (CSRF).'], 403);
        }
        $queryId = trim((string) ($body['query_id'] ?? ''));
        $sampleId = trim((string) ($body['sample_id'] ?? ''));
        $reason = trim((string) ($body['reason'] ?? 'Sai họ nhạc cụ'));
        $note = trim((string) ($body['note'] ?? ''));
        if ($queryId === '' || $sampleId === '') {
            AppHelper::jsonResponse(['error' => 'Thiếu query_id hoặc sample_id khi gửi phản hồi.'], 400);
        }
        $user = $this->auth->currentUser();
        $fb = $this->feedback->add($queryId, $sampleId, $reason, $note, (string) ($user['displayName'] ?? 'Khách'));
        AppHelper::jsonResponse(['ok' => true, 'feedback' => $fb], 201);
    }

    private function handlePostAction(string $route): array
    {
        if (!AppHelper::csrfValid($_POST['csrf_token'] ?? null)) {
            return ['Phiên làm việc không hợp lệ (CSRF).', 'error'];
        }
        $action = (string) ($_POST['action'] ?? '');
        $user = $this->auth->currentUser();
        $isAdmin = $this->auth->isAdmin();

        if ($action === 'submit_comment') {
            if ($user === null) {
                return ['Vui lòng đăng nhập để gửi đánh giá.', 'error'];
            }
            $sampleId = trim((string) ($_POST['sample_id'] ?? ''));
            $content = trim((string) ($_POST['content'] ?? ''));
            $rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
            $tag = (string) ($_POST['quality_tag'] ?? AppConfig::QUALITY_TAGS[0]);
            if (!in_array($tag, AppConfig::QUALITY_TAGS, true)) {
                $tag = AppConfig::QUALITY_TAGS[0];
            }
            if ($sampleId === '' || $content === '') {
                return ['Vui lòng nhập nhận xét trước khi gửi.', 'error'];
            }
            $this->comments->add([
                'id' => 'cmt_' . bin2hex(random_bytes(5)),
                'sampleId' => $sampleId,
                'authorId' => (string) ($user['id'] ?? 'user'),
                'authorName' => (string) ($user['displayName'] ?? 'Thành viên'),
                'rating' => $rating,
                'qualityTag' => $tag,
                'content' => mb_substr($content, 0, 500),
                'status' => 'approved',
                'createdAt' => gmdate('c'),
            ]);
            return ['Đã ghi nhận đánh giá chất lượng âm thanh của bạn.', 'success'];
        }

        if ($action === 'create_sample' && ($route === 'contribute' || ($route === 'admin' && $isAdmin))) {
            if ($user === null) {
                return ['Vui lòng đăng nhập trước khi đóng góp mẫu.', 'error'];
            }
            try {
                $title = trim((string) ($_POST['title'] ?? ''));
                $inst = trim((string) ($_POST['instrument_name'] ?? ''));
                $fam = (string) ($_POST['family'] ?? 'Dây');
                if (!in_array($fam, AppConfig::FAMILIES, true)) {
                    $fam = 'Dây';
                }
                $pitch = trim((string) ($_POST['pitch'] ?? 'C4'));
                $freq = max(20.0, min(8000.0, (float) ($_POST['frequency_hz'] ?? 261.63)));
                $source = trim((string) ($_POST['source'] ?? 'Đóng góp cộng đồng'));
                $license = trim((string) ($_POST['license'] ?? 'CC BY 4.0'));
                if ($title === '' || $inst === '') {
                    throw new RuntimeException('Vui lòng nhập tên mẫu và tên nhạc cụ.');
                }
                $id = 'smp_' . bin2hex(random_bytes(5));
                $audioUrl = AppHelper::url('audio', [
                    'id' => $id,
                    'family' => $fam,
                    'freq' => (string) $freq,
                    'dur' => '2.2',
                    'variant' => '1',
                ]);
                if (!empty($_FILES['audio_file']) && ($_FILES['audio_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $audioUrl = $this->audioStorage->saveUploadedFile($_FILES['audio_file']);
                }
                $this->samples->add([
                    'id' => $id,
                    'instrumentSlug' => AppHelper::slugify($inst),
                    'title' => mb_substr($title, 0, 100),
                    'instrumentName' => mb_substr($inst, 0, 80),
                    'family' => $fam,
                    'pitch' => mb_substr($pitch, 0, 16),
                    'frequencyHz' => $freq,
                    'durationSec' => 2.2,
                    'audioUrl' => $audioUrl,
                    'source' => mb_substr($source, 0, 150),
                    'license' => mb_substr($license, 0, 80),
                    'status' => $isAdmin ? 'published' : 'pending',
                    'uploaderId' => (string) ($user['id'] ?? 'user'),
                    'uploaderName' => (string) ($user['displayName'] ?? 'Thành viên'),
                    'playCount' => 0,
                    'downloadCount' => 0,
                    'indexed' => $isAdmin,
                    'createdAt' => gmdate('c'),
                ]);
                return [$isAdmin ? 'Đã thêm và công bố mẫu mới.' : 'Đã gửi mẫu đóng góp, chờ Admin kiểm duyệt.', 'success'];
            } catch (Throwable $ex) {
                return [$ex->getMessage(), 'error'];
            }
        }

        if ($route === 'admin' && $isAdmin) {
            if ($action === 'update_sample') {
                $sid = (string) ($_POST['sample_id'] ?? '');
                $fam = (string) ($_POST['family'] ?? 'Dây');
                if (!in_array($fam, AppConfig::FAMILIES, true)) {
                    $fam = 'Dây';
                }
                $inst = mb_substr(trim((string) ($_POST['instrument_name'] ?? '')), 0, 80);
                $this->samples->update($sid, [
                    'title' => mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 100),
                    'instrumentName' => $inst,
                    'instrumentSlug' => AppHelper::slugify($inst),
                    'family' => $fam,
                    'pitch' => mb_substr(trim((string) ($_POST['pitch'] ?? 'C4')), 0, 16),
                    'license' => mb_substr(trim((string) ($_POST['license'] ?? 'CC BY 4.0')), 0, 80),
                ]);
                return ['Đã cập nhật nhãn mẫu âm thanh.', 'success'];
            }
            if ($action === 'sample_status') {
                $sid = (string) ($_POST['sample_id'] ?? '');
                $st = (string) ($_POST['status'] ?? 'published');
                if (in_array($st, AppConfig::ALLOWED_SAMPLE_STATUS, true)) {
                    $this->samples->update($sid, ['status' => $st, 'indexed' => $st === 'published']);
                    return ['Đã cập nhật trạng thái công bố của mẫu.', 'success'];
                }
            }
            if ($action === 'delete_sample') {
                $this->samples->delete((string) ($_POST['sample_id'] ?? ''));
                return ['Đã xóa mẫu khỏi kho.', 'success'];
            }
            if ($action === 'rebuild_index') {
                $cnt = $this->samples->rebuildIndex();
                return ["Đã cập nhật danh sách tìm kiếm ({$cnt} mẫu công bố).", 'success'];
            }
            if ($action === 'comment_status') {
                $this->comments->updateStatus((string) ($_POST['comment_id'] ?? ''), (string) ($_POST['status'] ?? 'hidden'));
                return ['Đã cập nhật trạng thái bình luận.', 'success'];
            }
            if ($action === 'delete_comment') {
                $this->comments->delete((string) ($_POST['comment_id'] ?? ''));
                return ['Đã xóa bình luận.', 'success'];
            }
            if ($action === 'feedback_status') {
                $this->feedback->updateStatus((string) ($_POST['feedback_id'] ?? ''), (string) ($_POST['status'] ?? 'resolved'));
                return ['Đã cập nhật trạng thái phản hồi AI.', 'success'];
            }
            if ($action === 'delete_feedback') {
                $this->feedback->delete((string) ($_POST['feedback_id'] ?? ''));
                return ['Đã xóa phản hồi AI.', 'success'];
            }
            if ($action === 'user_role') {
                $this->users->updateRole((string) ($_POST['user_id'] ?? ''), (string) ($_POST['role'] ?? 'user'));
                return ['Đã cập nhật phân quyền tài khoản.', 'success'];
            }
        }

        return [null, 'success'];
    }

    private function renderTestsPage(): void
    {
        $results = AppTestSuite::runAll();
        $passed = count(array_filter($results, static fn(array $r): bool => $r['pass']));
        $total = count($results);
        ob_start(); ?>
        <section class="card stack">
          <div class="sec-h">
            <div>
              <h1 style="margin:0">Kết quả kiểm thử module (tests/)</h1>
              <p class="muted small" style="margin:4px 0 0">Đạt <?= $passed ?>/<?= $total ?> ca kiểm thử tự động trên dữ liệu tạm.</p>
            </div>
            <a href="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="btn btn-out btn-sm">← Quay lại Quản trị</a>
          </div>
          <div class="twrap">
            <table>
              <thead><tr><th>Ca kiểm thử</th><th>Trạng thái</th><th>Chi tiết</th></tr></thead>
              <tbody>
                <?php foreach ($results as $r): ?>
                  <tr>
                    <td><strong><?= AppHelper::e($r['name']) ?></strong></td>
                    <td><span class="badge <?= $r['pass'] ? 'pub' : 'unp' ?>"><?= $r['pass'] ? 'PASS' : 'FAIL' ?></span></td>
                    <td class="small muted"><?= AppHelper::e($r['detail']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
        <?php
        $content = (string) ob_get_clean();
        LayoutTemplate::render('admin', 'Kiểm thử module', $this->auth->currentUser(), true, AppHelper::csrfToken(), null, 'success', $content);
    }
}

// =============================================================================
// 8. MODULE: tests/
// =============================================================================

final class AppTestSuite
{
    public static function runAll(): array
    {
        $tmpDir = rtrim(sys_get_temp_dir(), '/\\') . '/amsac_test_' . bin2hex(random_bytes(4));
        $storage = new StorageManager($tmpDir);
        $samples = new SampleRepository($storage);
        $comments = new CommentModel($storage);
        $feedback = new FeedbackModel($storage);
        $users = new UserModel($storage);
        $audio = new AudioStorageService($storage);
        $results = [];

        $check = static function (string $name, bool $cond, string $detail) use (&$results): void {
            $results[] = ['name' => $name, 'pass' => $cond, 'detail' => $detail];
        };

        $pub = $samples->filterPublished();
        $groups = $samples->groupByInstrument($pub);
        $check('SampleRepository: seed 9 nhạc cụ chính', count($groups) === 9, 'Số nhóm nhạc cụ: ' . count($groups));

        $allZero = true;
        foreach ($pub as $s) {
            if ((int) ($s['playCount'] ?? 0) !== 0 || (int) ($s['downloadCount'] ?? 0) !== 0) {
                $allZero = false;
                break;
            }
        }
        $check('SampleRepository: lượt nghe/tải khởi tạo bằng 0', $allZero, 'Không có số liệu giả khi mới khởi tạo.');

        $firstId = (string) ($pub[0]['id'] ?? '');
        $emptyStats = $comments->ratingStats($firstId);
        $check('CommentModel: chưa đánh giá phải trả 0/0.0', $emptyStats['count'] === 0 && $emptyStats['avg'] === 0.0, 'count=' . $emptyStats['count']);

        $comments->add([
            'id' => 'cmt_test',
            'sampleId' => $firstId,
            'authorId' => 'u1',
            'authorName' => 'Test User',
            'rating' => 4,
            'qualityTag' => 'Rõ nét',
            'content' => 'Âm thanh tốt',
            'status' => 'approved',
            'createdAt' => gmdate('c'),
        ]);
        $afterStats = $comments->ratingStats($firstId);
        $check('CommentModel: tính sao thật sau khi đánh giá', $afterStats['count'] === 1 && $afterStats['avg'] === 4.0, 'avg=' . $afterStats['avg']);

        $fb = $feedback->add('qry_0123456789ab', $firstId, 'Sai họ nhạc cụ', 'Kiểm tra');
        $check('FeedbackModel: lưu phản hồi kèm query_id', !empty($fb['id']) && count($feedback->all()) === 1, 'id=' . ($fb['id'] ?? ''));

        $wav = $audio->synthesizeWav('Dây', 440.0, 0.5, 1);
        $check('AudioStorageService: tổng hợp RIFF/WAVE hợp lệ', str_starts_with($wav, 'RIFF') && str_contains(substr($wav, 0, 16), 'WAVE'), 'bytes=' . strlen($wav));

        $users->create([
            'id' => 'u_test',
            'displayName' => 'Tester',
            'email' => 'tester@example.com',
            'passwordHash' => password_hash('Secret123', PASSWORD_DEFAULT),
            'role' => 'user',
        ]);
        $found = $users->findByEmail('tester@example.com');
        $check('UserModel: băm và xác thực mật khẩu', $found !== null && password_verify('Secret123', (string) ($found['passwordHash'] ?? '')), 'password_verify ok');

        $clean = $users->sanitize($found ?? []);
        $check('UserModel: sanitize ẩn passwordHash', !array_key_exists('passwordHash', $clean), 'Không lộ hash ra giao diện.');

        self::cleanupDir($tmpDir);
        return $results;
    }

    private static function cleanupDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = @scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                self::cleanupDir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}

// =============================================================================
// 9. MODULE: public/index.php  (FrontController & Entrypoint)
// =============================================================================

final class FrontController
{
    public static function boot(): void
    {
        if (PHP_SAPI === 'cli') {
            $args = $_SERVER['argv'] ?? [];
            if (in_array('--test', $args, true)) {
                $results = AppTestSuite::runAll();
                $failed = 0;
                foreach ($results as $r) {
                    echo ($r['pass'] ? '[PASS] ' : '[FAIL] ') . $r['name'] . ' — ' . $r['detail'] . PHP_EOL;
                    if (!$r['pass']) {
                        $failed++;
                    }
                }
                exit($failed === 0 ? 0 : 1);
            }
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            ]);
            session_start();
        }

        $storage = new StorageManager();
        $samples = new SampleRepository($storage);
        $comments = new CommentModel($storage);
        $feedback = new FeedbackModel($storage);
        $users = new UserModel($storage);
        $audioStorage = new AudioStorageService($storage);
        $classifier = new AudioClassifierService($storage, $samples);
        $analytics = new AnalyticsService($storage);
        $auth = new AuthController($users);

        $controller = new WebController(
            $samples,
            $comments,
            $feedback,
            $users,
            $audioStorage,
            $classifier,
            $analytics,
            $auth
        );

        $route = (string) ($_GET['route'] ?? 'home');
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $controller->dispatch($route, $method);
    }
}

FrontController::boot();
