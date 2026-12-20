<?php

declare(strict_types=1);

namespace App\Models;

/**
 * UserModel (app-php/src/Models/UserModel.php)
 * Stores user accounts with password_hash()/password_verify() and role-based access control.
 */
class UserModel
{
    private string $dataFile;

    public function __construct(string $storageDir)
    {
        $dataDir = rtrim($storageDir, '/\\') . '/data';
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0775, true);
        }
        $this->dataFile = $dataDir . '/users.json';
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
     * @param array<int, array<string, mixed>> $users
     */
    public function saveAll(array $users): void
    {
        file_put_contents(
            $this->dataFile,
            json_encode(array_values($users), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $needle = mb_strtolower(trim($email));
        foreach ($this->getAll() as $user) {
            if (mb_strtolower((string) ($user['email'] ?? '')) === $needle) {
                return $user;
            }
        }
        return null;
    }

    public function countAdmins(): int
    {
        return count(array_filter(
            $this->getAll(),
            static fn(array $u): bool => ($u['role'] ?? '') === 'admin'
        ));
    }

    /**
     * Creates a new account with securely hashed password.
     *
     * @return array<string, mixed>
     */
    public function register(
        string $displayName,
        string $email,
        string $plainPassword,
        string $favoriteFamily = 'Dây',
        string $role = 'user',
        string $provider = 'email'
    ): array {
        $users = $this->getAll();
        $id = 'usr_' . bin2hex(random_bytes(6));
        $record = [
            'id' => $id,
            'displayName' => trim($displayName),
            'email' => mb_strtolower(trim($email)),
            'passwordHash' => $plainPassword !== '' ? password_hash($plainPassword, PASSWORD_DEFAULT) : '',
            'favoriteFamily' => $favoriteFamily,
            'provider' => $provider,
            'role' => $role === 'admin' ? 'admin' : 'user',
            'createdAt' => gmdate('c'),
        ];
        $users[] = $record;
        $this->saveAll($users);
        return $this->sanitizePublic($record);
    }

    public function verifyCredentials(string $email, string $plainPassword): ?array
    {
        $user = $this->findByEmail($email);
        if (!$user) {
            return null;
        }
        $hash = (string) ($user['passwordHash'] ?? '');
        if ($hash === '' || !password_verify($plainPassword, $hash)) {
            return null;
        }
        return $this->sanitizePublic($user);
    }

    public function updateRole(string $userId, string $role): bool
    {
        if (!in_array($role, ['user', 'admin'], true)) {
            return false;
        }
        $users = $this->getAll();
        foreach ($users as &$user) {
            if (($user['id'] ?? '') === $userId) {
                $user['role'] = $role;
                $this->saveAll($users);
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function sanitizePublic(array $user): array
    {
        unset($user['passwordHash']);
        return $user;
    }
}
