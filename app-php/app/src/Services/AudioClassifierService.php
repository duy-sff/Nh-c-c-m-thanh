<?php

declare(strict_types=1);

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
            return ['queryId' => $queryId, 'tooLong' => true];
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
            throw new RuntimeException('Chưa cấu hình GEMINI_API_KEY trong .env hoặc biến môi trường máy chủ.');
        }
        if (!function_exists('curl_init')) {
            throw new RuntimeException('Máy chủ PHP chưa bật extension cURL để gọi AI.');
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
                    ['type' => 'text', 'text' => $prompt],
                ],
                'response_format' => ['type' => 'text', 'mime_type' => 'application/json'],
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
        $out = [];
        foreach (array_values($picked) as $item) {
            if (empty($item['imageUrl'])) {
                $item['imageUrl'] = SampleRepository::imageForInstrument(
                    (string) ($item['instrumentSlug'] ?? $item['instrumentName'] ?? ''),
                    (string) ($item['family'] ?? 'Dây')
                );
            }
            $out[] = $item;
        }
        return $out;
    }
}
