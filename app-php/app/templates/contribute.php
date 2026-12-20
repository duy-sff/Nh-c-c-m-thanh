<?php
/** @var array|null $user */
/** @var bool $isAdmin */
/** @var string $csrf */
?>
<section class="card stack">
  <div>
    <h1 style="margin:0">Đóng góp âm mẫu mới</h1>
    <p class="muted small" style="margin:4px 0 0"><?= $isAdmin ? 'Mẫu do Admin thêm sẽ được công bố ngay trên kho.' : 'Mẫu đóng góp sẽ ở trạng thái chờ duyệt cho đến khi Admin kiểm duyệt.' ?></p>
  </div>
  <?php if ($user === null): ?>
    <div class="alert">Vui lòng <a href="<?= AppHelper::e(AppHelper::url('login')) ?>" style="color:#b45309;font-weight:600">đăng nhập</a> hoặc <a href="<?= AppHelper::e(AppHelper::url('register')) ?>" style="color:#b45309;font-weight:600">đăng ký</a> trước khi đóng góp mẫu.</div>
  <?php else: ?>
    <form method="post" action="<?= AppHelper::e(AppHelper::url('contribute')) ?>" enctype="multipart/form-data" class="stack">
      <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
      <input type="hidden" name="action" value="create_sample">
      <div class="g2">
        <label class="fld"><span>Tên mẫu *</span><input type="text" name="title" required maxlength="100" placeholder="Đàn Bầu C4 phòng thu"></label>
        <label class="fld"><span>Tên nhạc cụ chính *</span><input type="text" name="instrument_name" required maxlength="80" placeholder="Đàn Bầu"></label>
      </div>
      <div class="g3">
        <label class="fld"><span>Họ nhạc cụ</span><select name="family"><?php foreach (AppConfig::FAMILIES as $fam): ?><option value="<?= AppHelper::e($fam) ?>"><?= AppHelper::e($fam) ?></option><?php endforeach; ?></select></label>
        <label class="fld"><span>Nốt (Pitch)</span><input type="text" name="pitch" required maxlength="16" value="C4"></label>
        <label class="fld"><span>Tần số (Hz)</span><input type="number" step="0.01" min="20" max="8000" name="frequency_hz" required value="261.63"></label>
      </div>
      <div class="g2">
        <label class="fld"><span>Nguồn thu</span><input type="text" name="source" maxlength="150" placeholder="Phòng thu cá nhân"></label>
        <label class="fld"><span>Giấy phép</span><select name="license"><option value="CC BY 4.0">CC BY 4.0</option><option value="CC0 1.0">CC0 1.0</option></select></label>
      </div>
      <label class="fld"><span>Tệp âm thanh (WAV/MP3/OGG/M4A/WEBM/FLAC, &le; 6 MB)</span><input type="file" name="audio_file" accept="audio/*"></label>
      <div><button type="submit" class="btn btn-amber">Gửi mẫu đóng góp</button></div>
    </form>
  <?php endif; ?>
</section>
