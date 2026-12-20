<?php

declare(strict_types=1);

namespace App\Services;

/**
 * AudioStorageService (app-php/src/Services/AudioStorageService.php)
 * Validates and persists uploaded audio safely under storage/uploads and synthesizes acoustic WAV previews.
 */
class AudioStorageService
{
    private const MAX_BYTES = 6 * 1024 * 1024;
    private const ALLOWED_EXT = ['wav', 'mp3', 'ogg', 'webm', 'm4a', 'flac'];

    private string $uploadsDir;

    public function __construct(string $storageDir)
    {
        $this->uploadsDir = rtrim($storageDir, '/\\') . '/uploads';
        if (!is_dir($this->uploadsDir)) {
            mkdir($this->uploadsDir, 0775, true);
        }
    }

    /**
     * @param array<string, mixed> $file $_FILES entry
     * @return array{fileId: string, audioUrl: string, mimeType: string}
     */
    public function saveUploadedFile(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Không thể tải tệp âm thanh lên.');
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new \RuntimeException('Kích thước tệp phải nằm trong khoảng 1 byte đến 6 MB.');
        }

        $originalName = basename((string) ($file['name'] ?? 'sample.wav'));
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXT, true)) {
            throw new \RuntimeException('Định dạng âm thanh không được hỗ trợ (WAV, MP3, OGG, WEBM, M4A, FLAC).');
        }

        $fileId = 'uploaded-' . time() . '-' . bin2hex(random_bytes(4));
        $safeTarget = $this->uploadsDir . '/' . $fileId . '.' . $ext;
        $tmpName = (string) ($file['tmp_name'] ?? '');

        if (!is_uploaded_file($tmpName) || !move_uploaded_file($tmpName, $safeTarget)) {
            throw new \RuntimeException('Không thể lưu tệp âm thanh vào kho lưu trữ.');
        }

        return [
            'fileId' => $fileId . '.' . $ext,
            'audioUrl' => '/?route=audio&id=' . rawurlencode($fileId . '.' . $ext),
            'mimeType' => mime_content_type($safeTarget) ?: 'audio/wav',
        ];
    }

    public function resolveSafeUploadedPath(string $fileName): ?string
    {
        $clean = basename($fileName);
        if (!preg_match('/^uploaded-[a-zA-Z0-9._\-]+$/', $clean)) {
            return null;
        }
        $base = realpath($this->uploadsDir);
        $target = realpath($this->uploadsDir . '/' . $clean);
        if ($base === false || $target === false) {
            return null;
        }
        if (!str_starts_with($target, $base . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return is_file($target) ? $target : null;
    }

    /**
     * Synthesizes a clean mono 16-bit PCM WAV preview matching instrument family and pitch.
     */
    public function synthesizeWav(string $family, float $freq, float $duration = 2.0, int $variant = 1): string
    {
        $sampleRate = 22050;
        $dur = max(0.5, min(5.0, $duration));
        $f0 = max(55.0, min(2500.0, $freq));
        $numSamples = (int) floor($sampleRate * $dur);
        $pcm = '';

        for ($i = 0; $i < $numSamples; $i++) {
            $t = $i / $sampleRate;
            if ($family === 'Phím') {
                $env = min(1.0, $t / 0.008) * exp(-2.6 * $t);
                $sample = (0.55 * sin(2 * M_PI * $f0 * $t) + 0.25 * sin(2 * M_PI * $f0 * 2.001 * $t) * exp(-3.2 * $t)) * $env;
            } elseif ($family === 'Hơi') {
                $attack = min(1.0, $t / 0.07);
                $release = $t > $dur - 0.12 ? max(0.0, ($dur - $t) / 0.12) : 1.0;
                $sample = (0.6 * sin(2 * M_PI * $f0 * $t) + 0.2 * sin(2 * M_PI * $f0 * 2 * $t)) * $attack * $release * 0.85;
            } elseif ($family === 'Gõ') {
                $body = exp(-8.5 * $t);
                $pitchDrop = $f0 * (1 + 0.8 * exp(-28 * $t));
                $sample = 0.65 * sin(2 * M_PI * $pitchDrop * $t) * $body + 0.25 * (mt_rand(-1000, 1000) / 1000) * exp(-16 * $t);
            } elseif ($family === 'Dân tộc') {
                $env = min(1.0, $t / 0.006) * exp(-1.9 * $t);
                $bend = 1 + 0.012 * exp(-10 * $t) * sin(2 * M_PI * 6 * $t);
                $sample = (0.52 * sin(2 * M_PI * $f0 * $bend * $t) + 0.28 * sin(2 * M_PI * $f0 * 2 * $t)) * $env;
            } else {
                // Dây (plucked vs bowed)
                if ($variant % 2 === 0) {
                    $attack = min(1.0, $t / 0.09);
                    $release = $t > $dur - 0.15 ? max(0.0, ($dur - $t) / 0.15) : 1.0;
                    $vib = 1 + 0.004 * sin(2 * M_PI * 5.5 * $t);
                    $sample = (0.52 * sin(2 * M_PI * $f0 * $vib * $t) + 0.25 * sin(2 * M_PI * $f0 * 2 * $t)) * $attack * $release * 0.85;
                } else {
                    $env = min(1.0, $t / 0.005) * exp(-2.2 * $t);
                    $sample = (0.58 * sin(2 * M_PI * $f0 * $t) + 0.24 * sin(2 * M_PI * $f0 * 2 * $t)) * $env;
                }
            }
            $clamped = max(-0.95, min(0.95, $sample));
            $pcm .= pack('v', (int) round($clamped * 32767) & 0xFFFF);
        }

        $dataSize = strlen($pcm);
        return 'RIFF'
            . pack('V', 36 + $dataSize)
            . 'WAVEfmt '
            . pack('VvvVVvv', 16, 1, 1, $sampleRate, $sampleRate * 2, 2, 16)
            . 'data'
            . pack('V', $dataSize)
            . $pcm;
    }
}
