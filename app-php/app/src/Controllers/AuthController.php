<?php

declare(strict_types=1);

final class AuthController
{
    private UserModel $users;
    private string $templatesDir;

    public function __construct(UserModel $users, string $templatesDir)
    {
        $this->users = $users;
        $this->templatesDir = $templatesDir;
    }

    public function currentUser(): ?array
    {
        $u = $_SESSION['user'] ?? null;
        return is_array($u) ? $u : null;
    }

    public function isGuest(): bool
    {
        $u = $this->currentUser();
        return $u !== null && (($u['role'] ?? '') === 'guest' || ($u['provider'] ?? '') === 'guest');
    }

    public function isRegisteredUser(): bool
    {
        $u = $this->currentUser();
        return $u !== null && !$this->isGuest();
    }

    public function isAdmin(): bool
    {
        $u = $this->currentUser();
        return $this->isRegisteredUser() && ($u['role'] ?? '') === 'admin';
    }

    public function handleAuthPage(string $mode): void
    {
        $authError = null;
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'POST') {
            if (!AppHelper::csrfValid($_POST['csrf_token'] ?? null)) {
                $authError = 'Phiên làm việc không hợp lệ (CSRF). Vui lòng thử lại.';
            } else {
                $action = (string) ($_POST['action'] ?? $mode);
                if ($action === 'guest') {
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'id' => 'guest_' . bin2hex(random_bytes(4)),
                        'displayName' => 'Khách trải nghiệm',
                        'email' => '',
                        'role' => 'guest',
                        'provider' => 'guest',
                    ];
                    AppHelper::redirect(AppHelper::url('home'));
                } elseif ($action === 'register') {
                    $authError = $this->register();
                } else {
                    $authError = $this->login();
                }
            }
        }
        $showFirstAdmin = $this->users->countAdmins() === 0 && AppConfig::adminEmailEnv() === '';
        $csrf = AppHelper::csrfToken();
        $authMode = $mode;
        require $this->templatesDir . '/auth.php';
        exit;
    }

    private function register(): ?string
    {
        $name = trim((string) ($_POST['display_name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $pw = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $fam = (string) ($_POST['favorite_family'] ?? 'Dây');

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            return 'Tên hiển thị phải từ 2 đến 80 ký tự.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Địa chỉ email không hợp lệ.';
        }
        if (strlen($pw) < 6) {
            return 'Mật khẩu bắt buộc tối thiểu 6 ký tự.';
        }
        if ($pw !== $confirm) {
            return 'Mật khẩu xác nhận không khớp.';
        }
        if ($this->users->findByEmail($email) !== null) {
            return 'Email này đã được đăng ký. Vui lòng chuyển sang Đăng nhập.';
        }

        // ADMIN_EMAIL trong .env/môi trường máy chủ luôn ưu tiên tuyệt đối
        $adminEnv = AppConfig::adminEmailEnv();
        if ($adminEnv !== '') {
            $role = strcasecmp($email, $adminEnv) === 0 ? 'admin' : 'user';
        } else {
            $role = ($this->users->countAdmins() === 0 && !empty($_POST['claim_first_admin'])) ? 'admin' : 'user';
        }

        $record = $this->users->create([
            'id' => 'usr_' . bin2hex(random_bytes(6)),
            'displayName' => $name,
            'email' => $email,
            'passwordHash' => password_hash($pw, PASSWORD_DEFAULT),
            'favoriteFamily' => in_array($fam, AppConfig::FAMILIES, true) ? $fam : 'Dây',
            'provider' => 'email',
            'role' => $role,
            'createdAt' => gmdate('c'),
        ]);

        session_regenerate_id(true);
        $_SESSION['user'] = $this->users->sanitize($record);
        AppHelper::redirect(AppHelper::url('home'));
        return null;
    }

    private function login(): ?string
    {
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $pw = (string) ($_POST['password'] ?? '');
        $found = $this->users->findByEmail($email);
        if (!$found || empty($found['passwordHash']) || !password_verify($pw, (string) $found['passwordHash'])) {
            return 'Email hoặc mật khẩu không chính xác.';
        }
        session_regenerate_id(true);
        $_SESSION['user'] = $this->users->sanitize($found);
        AppHelper::redirect(AppHelper::url('home'));
        return null;
    }

    public function handleLogout(): void
    {
        if (AppHelper::csrfValid($_POST['csrf_token'] ?? null)) {
            $_SESSION = [];
            session_destroy();
        }
        AppHelper::redirect(AppHelper::url('home'));
    }
}
