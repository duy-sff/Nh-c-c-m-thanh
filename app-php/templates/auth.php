<?php
/**
 * Standalone full-screen Auth page (app-php/templates/auth.php)
 * Rendered outside layout.php so Login / Register opens on a dedicated full-screen page.
 *
 * @var string $authMode ('login'|'register')
 * @var string|null $error
 * @var string $csrfToken
 * @var bool $hasAdmin
 */
$esc = static fn(mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$families = ['Dây', 'Phím', 'Hơi', 'Gõ', 'Dân tộc'];
?>
<!doctype html>
<html lang="vi">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= $authMode === 'register' ? 'Đăng ký' : 'Đăng nhập' ?> — Âm Sắc Studio</title>
    <link rel="stylesheet" href="/assets/css/style.css" />
  </head>
  <body class="auth-body">
    <div class="auth-shell">
      <aside class="auth-visual">
        <div class="auth-visual-top">
          <a href="/?route=home" class="auth-back-link">← Về trang chủ</a>
          <span class="brand-white">♪ Âm Sắc Studio</span>
        </div>
        <div class="auth-visual-copy">
          <p class="eyebrow-amber">Kho âm mẫu nhạc cụ &amp; AI nhận diện giai điệu</p>
          <h2><?= $authMode === 'register' ? 'Tạo tài khoản mới với mật khẩu bảo mật' : 'Đăng nhập vào Âm Sắc Studio' ?></h2>
          <p>Hỗ trợ tài khoản Email + Mật khẩu được mã hóa an toàn trên máy chủ PHP bằng bcrypt/Argon2, kèm đăng nhập nhanh với tư cách Khách.</p>
        </div>
        <ul class="auth-benefits">
          <li>Mật khẩu mã hóa chuẩn <code>password_hash()</code></li>
          <li>Bảo vệ phiên đăng nhập &amp; chống giả mạo CSRF</li>
          <li>Tự động phân quyền Người dùng / Quản trị viên</li>
        </ul>
      </aside>

      <main class="auth-panel">
        <div class="auth-card">
          <div class="auth-header">
            <div>
              <h1><?= $authMode === 'register' ? 'Đăng ký tài khoản' : 'Đăng nhập' ?></h1>
              <p class="muted">
                <?= $authMode === 'register'
                    ? 'Tài khoản Email bắt buộc phải có mật khẩu tối thiểu 6 ký tự.'
                    : 'Nhập email và mật khẩu để truy cập đầy đủ tính năng.' ?>
              </p>
            </div>
            <div class="segmented">
              <a href="/?route=login" class="seg-btn <?= $authMode === 'login' ? 'active' : '' ?>">Đăng nhập</a>
              <a href="/?route=register" class="seg-btn <?= $authMode === 'register' ? 'active' : '' ?>">Đăng ký</a>
            </div>
          </div>

          <?php if ($error): ?>
            <div role="alert" class="alert alert-error"><?= $esc($error) ?></div>
          <?php endif; ?>

          <?php if ($authMode === 'login'): ?>
            <form method="post" action="/?route=login" class="stack-form">
              <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>" />
              <input type="hidden" name="action" value="login" />

              <label class="field">
                <span>Email</span>
                <input type="email" name="email" required autocomplete="email" placeholder="ten@example.com" />
              </label>

              <label class="field">
                <span>Mật khẩu</span>
                <div class="password-wrap">
                  <input type="password" name="password" required minlength="6" autocomplete="current-password" placeholder="Nhập mật khẩu" />
                  <button type="button" class="toggle-pw-btn" aria-label="Hiện/ẩn mật khẩu">Hiện</button>
                </div>
              </label>

              <button type="submit" class="btn btn-dark btn-block">Đăng nhập bằng Email</button>
            </form>
          <?php else: ?>
            <form method="post" action="/?route=register" class="stack-form">
              <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>" />
              <input type="hidden" name="action" value="register" />

              <label class="field">
                <span>Tên hiển thị / Nghệ danh</span>
                <input type="text" name="display_name" required maxlength="80" placeholder="Nguyễn Minh Quân" />
              </label>

              <label class="field">
                <span>Email</span>
                <input type="email" name="email" required autocomplete="email" placeholder="ten@example.com" />
              </label>

              <div class="grid-2">
                <label class="field">
                  <span>Mật khẩu *</span>
                  <div class="password-wrap">
                    <input type="password" name="password" required minlength="6" autocomplete="new-password" placeholder="Tối thiểu 6 ký tự" />
                    <button type="button" class="toggle-pw-btn" aria-label="Hiện/ẩn mật khẩu">Hiện</button>
                  </div>
                </label>

                <label class="field">
                  <span>Xác nhận mật khẩu *</span>
                  <div class="password-wrap">
                    <input type="password" name="confirm_password" required minlength="6" autocomplete="new-password" placeholder="Nhập lại mật khẩu" />
                    <button type="button" class="toggle-pw-btn" aria-label="Hiện/ẩn mật khẩu xác nhận">Hiện</button>
                  </div>
                </label>
              </div>

              <label class="field">
                <span>Họ nhạc cụ yêu thích</span>
                <select name="favorite_family">
                  <?php foreach ($families as $fam): ?>
                    <option value="<?= $esc($fam) ?>"><?= $esc($fam) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>

              <?php if (!$hasAdmin): ?>
                <label class="checkbox-row">
                  <input type="checkbox" name="claim_first_admin" value="1" />
                  <span>Thiết lập tài khoản đầu tiên này làm Quản trị viên (Admin)</span>
                </label>
              <?php endif; ?>

              <button type="submit" class="btn btn-amber btn-block">Tạo tài khoản mới</button>
            </form>
          <?php endif; ?>

          <div class="auth-divider"><span>Hoặc tiếp tục nhanh</span></div>
          <form method="post" action="/?route=<?= $esc($authMode) ?>">
            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>" />
            <input type="hidden" name="action" value="guest" />
            <button type="submit" class="btn btn-outline btn-block">Vào nhanh với tư cách Khách</button>
          </form>

          <p class="auth-switch-hint">
            <?php if ($authMode === 'login'): ?>
              Chưa có tài khoản? <a href="/?route=register">Đăng ký ngay</a>
            <?php else: ?>
              Đã có tài khoản? <a href="/?route=login">Đăng nhập ngay</a>
            <?php endif; ?>
          </p>
        </div>
      </main>
    </div>
    <script src="/assets/js/app.js"></script>
  </body>
</html>
