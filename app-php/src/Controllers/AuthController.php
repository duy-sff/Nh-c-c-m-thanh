<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\UserModel;

/**
 * AuthController (app-php/src/Controllers/AuthController.php)
 * Handles Email+Password registration/login (password_hash/password_verify), Guest session, and CSRF protection.
 */
class AuthController
{
    public function __construct(private UserModel $users)
    {
    }

    public function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }

    public function verifyCsrfToken(?string $token): bool
    {
        $expected = (string) ($_SESSION['csrf_token'] ?? '');
        return $expected !== '' && is_string($token) && hash_equals($expected, $token);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function currentUser(): ?array
    {
        $user = $_SESSION['user'] ?? null;
        return is_array($user) ? $user : null;
    }

    public function isAdmin(): bool
    {
        $user = $this->currentUser();
        return $user !== null && ($user['role'] ?? '') === 'admin';
    }

    /**
     * @param array<string, mixed> $post
     * @return array{ok: bool, error?: string}
     */
    public function handleLogin(array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'error' => 'Phiên làm việc không hợp lệ (CSRF). Vui lòng thử lại.'];
        }

        $email = trim((string) ($post['email'] ?? ''));
        $password = (string) ($post['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Địa chỉ email không hợp lệ.'];
        }
        if (strlen($password) < 6) {
            return ['ok' => false, 'error' => 'Mật khẩu phải có tối thiểu 6 ký tự.'];
        }

        $user = $this->users->verifyCredentials($email, $password);
        if (!$user) {
            return ['ok' => false, 'error' => 'Email hoặc mật khẩu không chính xác.'];
        }

        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        return ['ok' => true];
    }

    /**
     * @param array<string, mixed> $post
     * @return array{ok: bool, error?: string}
     */
    public function handleRegister(array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'error' => 'Phiên làm việc không hợp lệ (CSRF). Vui lòng thử lại.'];
        }

        $displayName = trim((string) ($post['display_name'] ?? ''));
        $email = trim((string) ($post['email'] ?? ''));
        $password = (string) ($post['password'] ?? '');
        $confirm = (string) ($post['confirm_password'] ?? '');
        $family = (string) ($post['favorite_family'] ?? 'Dây');

        if (mb_strlen($displayName) < 2 || mb_strlen($displayName) > 80) {
            return ['ok' => false, 'error' => 'Tên hiển thị phải từ 2 đến 80 ký tự.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Địa chỉ email không hợp lệ.'];
        }
        if (strlen($password) < 6) {
            return ['ok' => false, 'error' => 'Mật khẩu bắt buộc tối thiểu 6 ký tự.'];
        }
        if ($password !== $confirm) {
            return ['ok' => false, 'error' => 'Mật khẩu xác nhận không khớp.'];
        }
        if ($this->users->findByEmail($email) !== null) {
            return ['ok' => false, 'error' => 'Email này đã được đăng ký. Vui lòng chuyển sang Đăng nhập.'];
        }

        // Configured ADMIN_EMAIL always takes precedence; otherwise allow a single first-run admin claim
        $adminEnvEmail = trim((string) getenv('ADMIN_EMAIL'));
        if ($adminEnvEmail !== '') {
            $role = strcasecmp($email, $adminEnvEmail) === 0 ? 'admin' : 'user';
        } else {
            $role = ($this->users->countAdmins() === 0 && !empty($post['claim_first_admin'])) ? 'admin' : 'user';
        }

        $user = $this->users->register($displayName, $email, $password, $family, $role, 'email');
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        return ['ok' => true];
    }

    /**
     * @param array<string, mixed> $post
     * @return array{ok: bool, error?: string}
     */
    public function handleGuestLogin(array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'error' => 'Phiên làm việc không hợp lệ (CSRF).'];
        }
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => 'guest_' . bin2hex(random_bytes(4)),
            'displayName' => 'Khách trải nghiệm',
            'email' => '',
            'role' => 'user',
            'provider' => 'guest',
        ];
        return ['ok' => true];
    }

    public function handleLogout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }
        session_destroy();
    }
}
