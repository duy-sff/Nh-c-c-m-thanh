<?php
/**
 * Contribute sample template (app-php/templates/contribute.php)
 *
 * @var array<string, mixed>|null $user
 * @var bool $isAdmin
 * @var string $csrfToken
 */
$esc = static fn(mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$families = ['Dây', 'Phím', 'Hơi', 'Gõ', 'Dân tộc'];
?>
<section class="card stack-gap">
  <div>
    <h1>Đóng góp âm mẫu mới</h1>
    <p class="muted">
      <?= $isAdmin
          ? 'Với quyền Quản trị viên, mẫu âm thanh mới sẽ được công bố ngay lên kho.'
          : 'Mẫu đóng góp sẽ ở trạng thái Chờ duyệt cho tới khi Admin kiểm duyệt.' ?>
    </p>
  </div>

  <?php if (!$user): ?>
    <div class="alert">
      Vui lòng <a href="/?route=login"><strong>đăng nhập</strong></a> hoặc <a href="/?route=register"><strong>đăng ký tài khoản</strong></a> trước khi tải lên âm mẫu.
    </div>
  <?php else: ?>
    <form method="post" action="/?route=contribute" enctype="multipart/form-data" class="stack-form">
      <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>" />
      <input type="hidden" name="action" value="create_sample" />

      <div class="grid-2">
        <label class="field">
          <span>Tên mẫu âm thanh *</span>
          <input type="text" name="title" required maxlength="100" placeholder="Ví dụ: Đàn Bầu C4 phòng thu" />
        </label>
        <label class="field">
          <span>Tên nhạc cụ chính *</span>
          <input type="text" name="instrument_name" required maxlength="80" placeholder="Ví dụ: Đàn Bầu" />
        </label>
      </div>

      <div class="grid-3">
        <label class="field">
          <span>Họ nhạc cụ</span>
          <select name="family">
            <?php foreach ($families as $fam): ?>
              <option value="<?= $esc($fam) ?>"><?= $esc($fam) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">
          <span>Nốt nhạc (Pitch)</span>
          <input type="text" name="pitch" required maxlength="16" value="C4" />
        </label>
        <label class="field">
          <span>Tần số (Hz)</span>
          <input type="number" step="0.01" name="frequency_hz" required value="261.63" />
        </label>
      </div>

      <div class="grid-2">
        <label class="field">
          <span>Nguồn thu âm</span>
          <input type="text" name="source" maxlength="150" placeholder="Phòng thu cá nhân / Trường âm nhạc" />
        </label>
        <label class="field">
          <span>Giấy phép</span>
          <select name="license">
            <option value="CC BY 4.0">CC BY 4.0</option>
            <option value="CC0 1.0">CC0 1.0</option>
          </select>
        </label>
      </div>

      <label class="field">
        <span>Tệp âm thanh (WAV/MP3/OGG/M4A, tối đa 6 MB)</span>
        <input type="file" name="audio_file" accept="audio/*" />
      </label>

      <button type="submit" class="btn btn-amber">Gửi mẫu đóng góp</button>
    </form>
  <?php endif; ?>
</section>
