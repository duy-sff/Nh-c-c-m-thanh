<?php

declare(strict_types=1);

namespace App\Services;

/**
 * AudioClassifierService (app-php/src/Services/AudioClassifierService.php)
 * Sends uploaded audio clips to the Gemini Interactions API (server-side GEMINI_API_KEY only).
 */
class AudioClassifierService
{
    private string $apiKey;

    public function __construct(?string $apiKey = null)
    {
        $this->apiKey = $apiKey !== null ? trim($apiKey) : trim((string) getenv('GEMINI_API_KEY'));
    }

    /**
     * @param array<int, array<string, mixed>> $catalog
     * @return array<string, mixed>
     */
    public function recognize(
        string $base64Audio,
        string $mimeType,
        string $fileName,
        array $catalog
    ): array {
        if ($this->apiKey === '') {
            throw new \RuntimeException(
                'Chưa cấu hình biến môi trường GEMINI_API_KEY trên máy chủ PHP để nhận diện AI.'
            );
        }

        $cleanBase64 = str_contains($base64Audio, ',')
            ? substr($base64Audio, strpos($base64Audio, ',') + 1)
            : $base64Audio;

        $lines = [];
        foreach ($catalog as $item) {
            if (($item['status'] ?? '') !== 'published') {
                continue;
            }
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

        $prompt = "Bạn là chuyên gia âm học. Nghe đoạn âm thanh ({$fileName}) và trả về JSON gồm: "
            . "predictedFamily (Dây|Phím|Hơi|Gõ|Dân tộc), predictedInstrument, detectedPitch, "
            . "melodyNotes (mảng chuỗi), timbreSummary, confidence (0-100), matches (mảng {sampleId, similarityScore, matchReason}).\n"
            . "Danh mục kho mẫu:\n" . implode("\n", $lines);

        $payload = [
            'model' => 'gemini-3.5-flash-lite',
            'store' => false,
            'input' => [
                [
                    'type' => 'audio',
                    'mime_type' => $mimeType !== '' ? $mimeType : 'audio/wav',
                    'data' => $cleanBase64,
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
        ];

        $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/interactions');
        if ($ch === false) {
            throw new \RuntimeException('Không thể khởi tạo cURL trên máy chủ PHP.');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $this->apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new \RuntimeException('Lỗi kết nối AI: ' . $curlError);
        }

        if ($httpCode >= 400) {
            throw new \RuntimeException("Máy chủ AI trả về mã lỗi HTTP {$httpCode}.");
        }

        $decoded = json_decode((string) $response, true);
        $text = is_array($decoded) ? (string) ($decoded['output_text'] ?? '') : '';
        $cleanJson = trim((string) preg_replace('/^```json\s*|\s*```$/i', '', trim($text)));
        $result = json_decode($cleanJson, true);

        if (!is_array($result)) {
            throw new \RuntimeException('Không thể giải mã kết quả JSON từ mô hình AI.');
        }

        $result['queryId'] = 'qry_' . bin2hex(random_bytes(5));
        $result['confidence'] = max(0, min(100, (int) round((float) ($result['confidence'] ?? 80))));
        return $result;
    }
}
