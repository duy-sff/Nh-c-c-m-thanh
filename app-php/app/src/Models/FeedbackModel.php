<?php

declare(strict_types=1);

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
