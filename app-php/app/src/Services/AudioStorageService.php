<?php

declare(strict_types=1);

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
