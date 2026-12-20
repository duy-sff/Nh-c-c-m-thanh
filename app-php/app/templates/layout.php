<?php
/** @var string $route */
/** @var string $pageTitle */
/** @var array|null $user */
/** @var bool $isGuest */
/** @var bool $isRegisteredUser */
/** @var bool $isAdmin */
/** @var string $csrf */
/** @var string|null $flash */
/** @var string $flashType */
/** @var string $contentHtml */

$isGuest = $isGuest ?? false;
$isRegisteredUser = $isRegisteredUser ?? ($user !== null && !$isGuest);
$lockedForGuest = !$isRegisteredUser && !$isAdmin;
$navItems = [
    ['home', 'Trang chủ', false],
    ['library', 'Kho âm thanh', false],
    ['search', 'Nhận diện AI', $lockedForGuest],
    ['compare', 'So sánh A/B', $lockedForGuest],
    ['contribute', 'Đóng góp', $lockedForGuest],
];
if ($isAdmin) {
    $navItems[] = ['admin', 'Quản trị', false];
}
?><!doctype html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title><?= AppHelper::e($pageTitle) ?> — <?= AppHelper::e(AppConfig::APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= AppHelper::e(AppHelper::asset('css/style.css')) ?>">
</head>
<body data-csrf="<?= AppHelper::e($csrf) ?>">
  <header class="hdr">
    <div class="hdr-in">
      <a href="<?= AppHelper::e(AppHelper::url('home')) ?>" class="brand">
        <span class="logo">♪</span>
        <span><?= AppHelper::e(AppConfig::APP_NAME) ?></span>
      </a>
      <nav class="nav-d" aria-label="Điều hướng chính">
        <?php foreach ($navItems as [$id, $lbl, $isLocked]): ?>
          <a href="<?= AppHelper::e(AppHelper::url($id)) ?>" class="<?= $route === $id ? 'on' : '' ?>" <?= $isLocked ? 'title="Đăng nhập hoặc đăng ký tài khoản để sử dụng"' : '' ?>><?= AppHelper::e($lbl) ?><?= $isLocked ? ' 🔒' : '' ?></a>
        <?php endforeach; ?>
      </nav>
      <div>
        <?php if ($user !== null): ?>
          <form method="post" action="<?= AppHelper::e(AppHelper::url('logout')) ?>" class="inl">
            <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
            <button type="submit" class="btn btn-dark btn-sm">
              <?= AppHelper::e($user['displayName']) ?> (<?= $isAdmin ? 'Admin' : ($isGuest ? 'Khách' : 'Người dùng') ?>) · Đăng xuất
            </button>
          </form>
        <?php else: ?>
          <a href="<?= AppHelper::e(AppHelper::url('login')) ?>" class="btn btn-dark btn-sm">Đăng nhập / Đăng ký</a>
        <?php endif; ?>
      </div>
    </div>
    <nav class="nav-m" aria-label="Điều hướng di động">
      <?php foreach ($navItems as [$id, $lbl, $isLocked]): ?>
        <a href="<?= AppHelper::e(AppHelper::url($id)) ?>" class="<?= $route === $id ? 'on' : '' ?>" <?= $isLocked ? 'title="Đăng nhập hoặc đăng ký tài khoản để sử dụng"' : '' ?>><?= AppHelper::e($lbl) ?><?= $isLocked ? ' 🔒' : '' ?></a>
      <?php endforeach; ?>
    </nav>
  </header>

  <main class="wrap main">
    <?php if ($flash !== null && $flash !== ''): ?>
      <div role="status" class="alert <?= $flashType === 'error' ? 'err' : 'ok' ?>"><?= AppHelper::e($flash) ?></div>
    <?php endif; ?>

    <section class="pbar" aria-label="Trình phát âm thanh">
      <div id="ps" role="status" aria-live="polite" class="pstatus">Sẵn sàng phát âm mẫu. Bấm chọn nốt nhạc hoặc nút "Phát" để nghe.</div>
      <div class="row">
        <button type="button" id="pstop" class="btn btn-out btn-sm">Dừng phát</button>
        <button type="button" id="pbrk" class="btn btn-out btn-sm" data-url="<?= AppHelper::e(AppHelper::url('audio', ['id' => 'broken-test-sample'])) ?>">Kiểm tra lỗi tệp</button>
      </div>
    </section>

    <?= $contentHtml ?>
  </main>

  <footer class="ftr">
    <div class="wrap ftr-in">
      <span><strong><?= AppHelper::e(AppConfig::APP_NAME) ?></strong> · Kho âm thanh nhạc cụ chuẩn âm học</span>
      <div class="row">
        <a href="<?= AppHelper::e(AppHelper::embedUrl('index.html')) ?>" target="_blank" rel="noreferrer">Trình nhúng iframe</a>
        <span>·</span>
        <a href="<?= AppHelper::e(AppHelper::embedUrl('demo-host.html')) ?>" target="_blank" rel="noreferrer">Demo Host</a>
      </div>
    </div>
  </footer>
  <audio id="ga" preload="none"></audio>
  <script src="<?= AppHelper::e(AppHelper::asset('js/app.js')) ?>"></script>
</body>
</html>
