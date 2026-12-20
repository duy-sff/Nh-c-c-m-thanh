<?php
/**
 * Shared layout template (app-php/templates/layout.php)
 * Top navigation stays pinned at the top on both desktop and mobile.
 *
 * @var string $route
 * @var array<int, array{id: string, label: string}> $navItems
 * @var array<string, mixed>|null $user
 * @var bool $isAdmin
 * @var string $csrfToken
 * @var string|null $flash
 * @var string $flashType
 * @var string $pageFile
 */
$esc = static fn(mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="vi">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Âm Sắc Studio — Kho âm thanh nhạc cụ (PHP MVC)</title>
    <link rel="stylesheet" href="/assets/css/style.css" />
  </head>
  <body>
    <header class="site-header">
      <div class="header-inner">
        <a href="/?route=home" class="brand">
          <span class="brand-mark" aria-hidden="true">♪</span>
          <span>Âm Sắc Studio</span>
        </a>

        <nav class="nav-desktop" aria-label="Điều hướng chính">
          <?php foreach ($navItems as $item): ?>
            <a
              href="/?route=<?= $esc($item['id']) ?>"
              class="nav-link <?= $route === $item['id'] ? 'active' : '' ?>"
            ><?= $esc($item['label']) ?></a>
          <?php endforeach; ?>
        </nav>

        <div class="header-actions">
          <?php if ($user): ?>
            <form method="post" action="/?route=logout" class="inline-form">
              <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>" />
              <button type="submit" class="btn btn-dark btn-sm">
                <?= $esc($user['displayName'] ?? 'Thành viên') ?> (<?= $isAdmin ? 'Admin' : 'Người dùng' ?>) · Đăng xuất
              </button>
            </form>
          <?php else: ?>
            <a href="/?route=login" class="btn btn-dark btn-sm">Đăng nhập / Đăng ký</a>
          <?php endif; ?>
        </div>
      </div>

      <!-- Mobile Top Navigation Bar (always visible directly beneath brand row, matching desktop) -->
      <nav class="nav-mobile-top" aria-label="Điều hướng chính trên di động">
        <?php foreach ($navItems as $item): ?>
          <a
            href="/?route=<?= $esc($item['id']) ?>"
            class="nav-link-mobile <?= $route === $item['id'] ? 'active' : '' ?>"
          ><?= $esc($item['label']) ?></a>
        <?php endforeach; ?>
      </nav>
    </header>

    <main class="container main-content">
      <?php if ($flash): ?>
        <div role="status" class="alert <?= $flashType === 'error' ? 'alert-error' : 'alert-success' ?>">
          <?= $esc($flash) ?>
        </div>
      <?php endif; ?>

      <section class="player-bar" aria-label="Trạng thái trình phát âm thanh">
        <div id="audio-status" role="status" aria-live="polite" class="player-status">
          Sẵn sàng phát âm mẫu. Chọn nốt nhạc hoặc nhấn "Phát" để nghe.
        </div>
        <div class="player-controls">
          <button type="button" id="global-stop-btn" class="btn btn-sm">Dừng phát</button>
          <button type="button" id="broken-test-btn" class="btn btn-outline btn-sm">Kiểm tra lỗi tệp</button>
        </div>
      </section>

      <?php require $pageFile; ?>
    </main>

    <footer class="site-footer">
      <div class="container footer-inner">
        <span><strong>Âm Sắc Studio</strong> · Kho âm thanh nhạc cụ PHP 8 MVC</span>
        <a href="/embed/demo-host.html" target="_blank" rel="noreferrer">Trình nhúng iframe</a>
      </div>
    </footer>

    <audio id="global-audio" preload="none"></audio>
    <script src="/assets/js/app.js"></script>
  </body>
</html>
