<?php
/**
 * Home view template (app-php/templates/home.php)
 *
 * @var array<int, array<string, mixed>> $publishedSamples
 * @var array<string, mixed>|null $user
 */
$esc = static fn(mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$families = ['Dây', 'Phím', 'Hơi', 'Gõ', 'Dân tộc'];
?>
<section class="hero-card">
  <div class="hero-body">
    <p class="eyebrow">Kho âm mẫu nhạc cụ chuẩn phòng thu · PHP 8 MVC</p>
    <h1>Tìm nhạc cụ qua âm mẫu và nhận diện giai điệu tức thì</h1>
    <p class="muted">
      Duyệt kho nốt mẫu theo từng loại nhạc cụ chính (Violin, Guitar, Grand Piano, Sáo Trúc, Đàn Tranh...), so sánh A/B trực tiếp từ tệp ngoài hoặc kho mẫu, và nhận diện bằng AI.
    </p>
    <div class="btn-row">
      <a href="/?route=search" class="btn btn-amber">Tải âm mẫu &amp; Nhận diện AI</a>
      <a href="/?route=library" class="btn btn-outline">Mở kho âm thanh (<?= count($publishedSamples) ?> nốt)</a>
    </div>
  </div>
</section>

<section class="section-block">
  <div class="section-head">
    <h2>Khám phá theo họ nhạc cụ</h2>
    <a href="/?route=library">Xem tất cả</a>
  </div>
  <div class="family-grid">
    <?php foreach ($families as $fam): ?>
      <?php
        $notes = array_filter($publishedSamples, static fn(array $s): bool => ($s['family'] ?? '') === $fam);
        $instNames = array_unique(array_map(static fn(array $s): string => mb_strtolower((string) ($s['instrumentName'] ?? '')), $notes));
      ?>
      <a href="/?route=library&family=<?= rawurlencode($fam) ?>" class="family-card">
        <strong>Họ <?= $esc($fam) ?></strong>
        <span class="mono muted"><?= count($instNames) ?> nhạc cụ · <?= count($notes) ?> nốt</span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="grid-3">
  <div class="card">
    <h3>Nhận diện giai điệu AI</h3>
    <p class="muted">Tải tệp âm thanh ngắn lên để máy chủ PHP gọi Gemini AI xác định họ nhạc cụ và cao độ.</p>
    <a href="/?route=search">Mở Nhận diện AI →</a>
  </div>
  <div class="card">
    <h3>So sánh âm sắc A/B</h3>
    <p class="muted">Đẩy tệp âm thanh từ ngoài vào và chọn mẫu tham chiếu từ kho để nghe đối chiếu trực tiếp.</p>
    <a href="/?route=compare">Mở So sánh A/B →</a>
  </div>
  <div class="card">
    <h3><?= $user ? 'Đóng góp âm mẫu' : 'Tài khoản & Cộng đồng' ?></h3>
    <p class="muted">
      <?= $user ? 'Gửi bản thu mới vào kho để Admin kiểm duyệt và chia sẻ cùng cộng đồng.' : 'Đăng nhập hoặc đăng ký tài khoản bằng mật khẩu để chấm sao và bình luận.' ?>
    </p>
    <a href="/?route=<?= $user ? 'contribute' : 'register' ?>">
      <?= $user ? 'Đi tới Đóng góp →' : 'Đăng ký ngay →' ?>
    </a>
  </div>
</section>
