<?php

declare(strict_types=1);

/**
 * Bootstrap, cấu hình chung, hàm tiện ích và StorageManager cho app-php/app.
 */

// Nạp biến môi trường từ .env (nếu có) mà không ghi đè biến đã đặt sẵn trên hệ thống.
(static function (): void {
    $envPath = dirname(__DIR__) . '/.env';
    if (!is_file($envPath)) {
        return;
    }
    $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return;
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $trimmed, 2);
        $key = trim($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }
    }
})();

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

    public static function basePath(): string
    {
        $scriptDir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
        $clean = rtrim($scriptDir, '/');
        if ($clean === '.' || $clean === '/') {
            return '';
        }
        return $clean;
    }

    public static function url(string $route, array $params = []): string
    {
        $base = self::basePath();
        $prefix = $base !== '' ? $base . '/index.php' : '/index.php';
        $query = array_merge(['route' => $route], $params);
        return $prefix . '?' . http_build_query($query);
    }

    public static function asset(string $relativePath): string
    {
        $base = self::basePath();
        return ($base !== '' ? $base : '') . '/assets/' . ltrim($relativePath, '/');
    }

    public static function embedUrl(string $file = 'index.html'): string
    {
        $base = self::basePath();
        return ($base !== '' ? $base : '') . '/embed/' . ltrim($file, '/');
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
        return ((int) $m[3] + 1) * 12 + $semi;
    }
}

final class StorageManager
{
    private string $baseDir;
    private string $libraryDir;
    private string $uploadsDir;
    private string $queriesDir;

    public function __construct(?string $preferredBase = null)
    {
        $base = $preferredBase ?? (dirname(__DIR__) . '/storage');
        $library = $base . '/library';
        $uploads = $base . '/uploads';
        $queries = $library . '/queries';

        if (!$this->ensureDir($library)) {
            $base = rtrim(sys_get_temp_dir(), '/\\') . '/amsac_studio_php';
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
