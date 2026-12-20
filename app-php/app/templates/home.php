<?php
/** @var array $published */
/** @var array|null $user */
/** @var bool $isRegisteredUser */
$isRegisteredUser = $isRegisteredUser ?? false;
$heroImg = AppHelper::asset('images/hero_acoustic_studio_1797564713508.jpg');
?>
<section class="hero hero-photo" style="background-image:linear-gradient(105deg,rgba(15,23,42,.90),rgba(15,23,42,.60)),url('<?= AppHelper::e($heroImg) ?>')">
  <p class="eyebrow" style="color:#fbbf24">Kho âm mẫu nhạc cụ chuẩn phòng thu</p>
  <h1 style="color:#fff">Tìm nhạc cụ qua âm mẫu và nhận diện giai điệu tức thì</h1>
  <p style="max-width:680px;color:#e2e8f0">
    Duyệt kho âm mẫu gom theo từng loại nhạc cụ chính (Guitar, Violin, Cello, Grand Piano, Đàn Tranh, Sáo Trúc, Sáo Bạc, Kèn Trumpet, Trống Snare),
    chọn từng nốt nhạc để nghe thử, so sánh A/B từ tệp ngoài hoặc từ kho mẫu, đánh giá cộng đồng và nhận diện bằng AI.
  </p>
  <div class="row" style="margin-top:16px">
    <a href="<?= AppHelper::e(AppHelper::url('library')) ?>" class="btn btn-amber">Mở kho âm thanh (<?= count($published) ?> nốt)</a>
    <?php if ($isRegisteredUser): ?>
      <a href="<?= AppHelper::e(AppHelper::url('search')) ?>" class="btn btn-out">Tải âm mẫu &amp; Nhận diện AI</a>
    <?php else: ?>
      <a href="<?= AppHelper::e(AppHelper::url('register')) ?>" class="btn btn-out">Đăng ký để dùng AI &amp; So sánh A/B</a>
    <?php endif; ?>
  </div>
</section>

<section class="sec">
  <div class="sec-h">
    <h2>Khám phá theo họ nhạc cụ</h2>
    <a href="<?= AppHelper::e(AppHelper::url('library')) ?>" class="small" style="color:#b45309;font-weight:600">Xem tất cả</a>
  </div>
  <div class="fg">
    <?php foreach (AppConfig::FAMILIES as $fam):
      $fn = array_filter($published, static fn(array $s): bool => ($s['family'] ?? '') === $fam);
      $ic = count(array_unique(array_map(static fn(array $s): string => mb_strtolower((string) ($s['instrumentName'] ?? '')), $fn))); ?>
      <a href="<?= AppHelper::e(AppHelper::url('library', ['family' => $fam])) ?>" class="fcard fcard-img">
        <img src="<?= AppHelper::e(SampleRepository::imageForFamily($fam)) ?>" alt="Họ nhạc cụ <?= AppHelper::e($fam) ?>" loading="lazy">
        <div class="fcard-body">
          <strong>Họ <?= AppHelper::e($fam) ?></strong>
          <span class="mono tiny"><?= $ic ?> nhạc cụ · <?= count($fn) ?> nốt</span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="g3">
  <div class="card">
    <h3>Nhận diện giai điệu AI <?= $isRegisteredUser ? '' : '🔒' ?></h3>
    <p class="muted small">Tải tệp nốt đơn (&le; 5 giây), hiển thị rõ 3 trạng thái, hỗ trợ Thử lại giữ nguyên <code>query_id</code> và gửi phản hồi kết quả chưa phù hợp.</p>
    <?php if ($isRegisteredUser): ?>
      <a href="<?= AppHelper::e(AppHelper::url('search')) ?>" class="small" style="color:#b45309;font-weight:600">Mở Nhận diện AI →</a>
    <?php else: ?>
      <a href="<?= AppHelper::e(AppHelper::url('login')) ?>" class="small" style="color:#b45309;font-weight:600">Đăng nhập tài khoản để mở →</a>
    <?php endif; ?>
  </div>
  <div class="card">
    <h3>So sánh âm sắc A/B <?= $isRegisteredUser ? '' : '🔒' ?></h3>
    <p class="muted small">Đẩy tệp âm thanh từ ngoài thiết bị hoặc chọn mẫu từ kho cho cả Mẫu A và Mẫu B, phát nối tiếp A → B.</p>
    <?php if ($isRegisteredUser): ?>
      <a href="<?= AppHelper::e(AppHelper::url('compare')) ?>" class="small" style="color:#b45309;font-weight:600">Mở So sánh A/B →</a>
    <?php else: ?>
      <a href="<?= AppHelper::e(AppHelper::url('login')) ?>" class="small" style="color:#b45309;font-weight:600">Đăng nhập tài khoản để mở →</a>
    <?php endif; ?>
  </div>
  <div class="card">
    <h3>Đóng góp âm mẫu <?= $isRegisteredUser ? '' : '🔒' ?></h3>
    <p class="muted small">Gửi mẫu nhạc cụ mới lên kho để Quản trị viên kiểm duyệt, đồng thời đánh giá sao và bình luận từng mẫu.</p>
    <?php if ($isRegisteredUser): ?>
      <a href="<?= AppHelper::e(AppHelper::url('contribute')) ?>" class="small" style="color:#b45309;font-weight:600">Đi tới Đóng góp →</a>
    <?php else: ?>
      <a href="<?= AppHelper::e(AppHelper::url('register')) ?>" class="small" style="color:#b45309;font-weight:600">Đăng nhập / Đăng ký để mở →</a>
    <?php endif; ?>
  </div>
</section>
