<?php

declare(strict_types=1);

namespace App\Models;

/**
 * CommentModel (app-php/src/Models/CommentModel.php)
 * Stores real community ratings/comments and computes averages strictly from submitted records.
 */
class CommentModel
{
    public const QUALITY_TAGS = [
        'Chuẩn phòng thu',
        'Ấm & tự nhiên',
        'Rõ nét',
        'Có tạp âm nhẹ',
    ];

    private string $dataFile;

    public function __construct(string $storageDir)
    {
        $dataDir = rtrim($storageDir, '/\\') . '/data';
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0775, true);
        }
        $this->dataFile = $dataDir . '/comments.json';
        if (!file_exists($this->dataFile)) {
            $this->saveAll([]);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $raw = @file_get_contents($this->dataFile);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<int, array<string, mixed>> $comments
     */
    public function saveAll(array $comments): void
    {
        file_put_contents(
            $this->dataFile,
            json_encode(array_values($comments), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getApprovedForSample(string $sampleId): array
    {
        return array_values(array_filter(
            $this->getAll(),
            static fn(array $c): bool => ($c['sampleId'] ?? '') === $sampleId && ($c['status'] ?? '') === 'approved'
        ));
    }

    /**
     * @return array{count: int, sum: int, average: float, label: string}
     */
    public function computeStatsForSample(string $sampleId): array
    {
        $list = $this->getApprovedForSample($sampleId);
        $count = count($list);
        $sum = array_reduce($list, static fn(int $acc, array $c): int => $acc + (int) ($c['rating'] ?? 0), 0);
        $avg = $count > 0 ? round($sum / $count, 1) : 0.0;
        return [
            'count' => $count,
            'sum' => $sum,
            'average' => $avg,
            'label' => $count > 0 ? number_format($avg, 1) : '0.0',
        ];
    }

    /**
     * @param array<string, mixed> $comment
     */
    public function add(array $comment): void
    {
        $comments = $this->getAll();
        array_unshift($comments, $comment);
        $this->saveAll($comments);
    }

    public function updateStatus(string $commentId, string $status): bool
    {
        if (!in_array($status, ['approved', 'flagged', 'hidden'], true)) {
            return false;
        }
        $comments = $this->getAll();
        foreach ($comments as &$comment) {
            if (($comment['id'] ?? '') === $commentId) {
                $comment['status'] = $status;
                $this->saveAll($comments);
                return true;
            }
        }
        return false;
    }

    public function delete(string $commentId): bool
    {
        $comments = $this->getAll();
        $filtered = array_values(array_filter(
            $comments,
            static fn(array $c): bool => ($c['id'] ?? '') !== $commentId
        ));
        if (count($filtered) === count($comments)) {
            return false;
        }
        $this->saveAll($filtered);
        return true;
    }
}
