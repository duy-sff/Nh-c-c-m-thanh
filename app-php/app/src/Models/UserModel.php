<?php

declare(strict_types=1);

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
