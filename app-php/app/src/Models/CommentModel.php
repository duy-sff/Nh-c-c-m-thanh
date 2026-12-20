<?php

declare(strict_types=1);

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
