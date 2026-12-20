<?php
/** @var string $authMode */
/** @var string|null $authError */
/** @var bool $showFirstAdmin */
/** @var string $csrf */
$isRegister = $authMode === 'register';
$authHero = AppHelper::asset('images/hero_acoustic_studio_1797564713508.jpg');
?><!doctype html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title><?= $isRegister ? 'Đăng ký' : 'Đăng nhập' ?> — <?= AppHelper::e(AppConfig::APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= AppHelper::e(AppHelper::asset('css/style.css')) ?>">
</head>
<body class="auth-bg" data-csrf="<?= AppHelper::e($csrf) ?>">
  <div class="auth-shell">
    <aside class="auth-left auth-left-photo" style="background-image:linear-gradient(160deg,rgba(15,23,42,.88),rgba(15,23,42,.72)),url('<?= AppHelper::e($authHero) ?>')">
      <div class="sec-h">
        <a href="<?= AppHelper::e(AppHelper::url('home')) ?>" class="back">← Về trang chủ</a>
        <strong>♪ <?= AppHelper::e(AppConfig::APP_NAME) ?></strong>
      </div>
      <div>
        <p style="color:#fbbf24;font-size:12px;font-weight:700;text-transform:uppercase;margin:0">Kho âm mẫu &amp; AI nhận diện giai điệu</p>
        <h2><?= $isRegister ? 'Tạo tài khoản mới với mật khẩu bảo mật' : 'Đăng nhập vào Âm Sắc Studio' ?></h2>
        <p>Tài khoản Email bắt buộc mật khẩu riêng (được mã hóa an toàn bằng <code>password_hash</code>), kèm chế độ vào nhanh Khách.</p>
      </div>
      <div class="small" style="color:#cbd5e1">Bảo vệ CSRF · Tự động phân quyền Người dùng / Admin</div>
    </aside>

    <main class="auth-right">
      <div class="auth-box">
        <div class="auth-head">
          <div>
            <h1><?= $isRegister ? 'Đăng ký tài khoản' : 'Đăng nhập' ?></h1>
            <p class="muted small" style="margin:4px 0 0"><?= $isRegister ? 'Vui lòng nhập đầy đủ thông tin và mật khẩu tối thiểu 6 ký tự.' : 'Nhập email và mật khẩu để tiếp tục.' ?></p>
          </div>
          <div class="seg">
            <a href="<?= AppHelper::e(AppHelper::url('login')) ?>" class="sb <?= !$isRegister ? 'on' : '' ?>">Đăng nhập</a>
            <a href="<?= AppHelper::e(AppHelper::url('register')) ?>" class="sb <?= $isRegister ? 'on' : '' ?>">Đăng ký</a>
          </div>
        </div>

        <?php if ($authError !== null && $authError !== ''): ?>
          <div role="alert" class="alert err"><?= AppHelper::e($authError) ?></div>
        <?php endif; ?>

        <?php if (!$isRegister): ?>
          <form method="post" action="<?= AppHelper::e(AppHelper::url('login')) ?>" class="stack">
            <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
            <input type="hidden" name="action" value="login">
            <label class="fld"><span>Email</span><input type="email" name="email" required autocomplete="email" placeholder="ten@example.com"></label>
            <label class="fld"><span>Mật khẩu</span>
              <div class="pw"><input type="password" name="password" required minlength="6" autocomplete="current-password" placeholder="Nhập mật khẩu"><button type="button" class="pw-tgl">Hiện</button></div>
            </label>
            <button type="submit" class="btn btn-dark btn-full">Đăng nhập bằng Email</button>
          </form>
        <?php else: ?>
          <form method="post" action="<?= AppHelper::e(AppHelper::url('register')) ?>" class="stack">
            <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
            <input type="hidden" name="action" value="register">
            <label class="fld"><span>Tên hiển thị / Nghệ danh</span><input type="text" name="display_name" required maxlength="80" placeholder="Nguyễn Minh Quân"></label>
            <label class="fld"><span>Email</span><input type="email" name="email" required autocomplete="email" placeholder="ten@example.com"></label>
            <div class="g2">
              <label class="fld"><span>Mật khẩu *</span>
                <div class="pw"><input id="pw-reg" type="password" name="password" required minlength="6" autocomplete="new-password" placeholder=">= 6 ký tự"><button type="button" class="pw-tgl">Hiện</button></div>
              </label>
              <label class="fld"><span>Xác nhận mật khẩu *</span>
                <div class="pw"><input type="password" name="confirm_password" required minlength="6" autocomplete="new-password" placeholder="Nhập lại"><button type="button" class="pw-tgl">Hiện</button></div>
              </label>
            </div>
            <div>
              <div class="pw-meter"><span id="pw-bar"></span></div>
              <div id="pw-txt" class="tiny">Độ mạnh: chưa nhập mật khẩu</div>
            </div>
            <label class="fld"><span>Họ nhạc cụ yêu thích</span>
              <select name="favorite_family">
                <?php foreach (AppConfig::FAMILIES as $fam): ?>
                  <option value="<?= AppHelper::e($fam) ?>"><?= AppHelper::e($fam) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <?php if ($showFirstAdmin): ?>
              <label class="chk">
                <input type="checkbox" name="claim_first_admin" value="1">
                <span>Thiết lập tài khoản đầu tiên này làm Quản trị viên (Admin)</span>
              </label>
            <?php endif; ?>
            <button type="submit" class="btn btn-amber btn-full">Tạo tài khoản mới</button>
          </form>
        <?php endif; ?>

        <div class="divr"><span>Hoặc tiếp tục nhanh</span></div>
        <form method="post" action="<?= AppHelper::e(AppHelper::url($authMode)) ?>">
          <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
          <input type="hidden" name="action" value="guest">
          <button type="submit" class="btn btn-out btn-full">Vào nhanh với tư cách Khách</button>
        </form>
        <p class="tiny" style="text-align:center;margin:0">
          Chế độ <strong>Khách</strong> chỉ xem và nghe kho âm thanh (không dùng Nhận diện AI, So sánh A/B, Đánh giá &amp; Đóng góp).
        </p>
        <p class="small muted" style="text-align:center;margin:0">
          <?php if (!$isRegister): ?>
            Chưa có tài khoản? <a href="<?= AppHelper::e(AppHelper::url('register')) ?>" style="color:#b45309;font-weight:600">Đăng ký ngay</a>
          <?php else: ?>
            Đã có tài khoản? <a href="<?= AppHelper::e(AppHelper::url('login')) ?>" style="color:#b45309;font-weight:600">Đăng nhập ngay</a>
          <?php endif; ?>
        </p>
      </div>
    </main>
  </div>
  <script src="<?= AppHelper::e(AppHelper::asset('js/app.js')) ?>"></script>
</body>
</html>
