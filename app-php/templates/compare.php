<?php
/**
 * Dual-source A/B Compare template (app-php/templates/compare.php)
 * Both Slot A and Slot B independently support external file upload OR picking from library.
 *
 * @var array<int, array<string, mixed>> $instrumentGroups
 */
$esc = static fn(mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<section class="section-block">
  <div class="section-head">
    <div>
      <h1>So sánh âm sắc A/B</h1>
      <p class="muted">Đẩy tệp âm thanh từ ngoài vào hoặc chọn trực tiếp từ kho mẫu để nghe đối chiếu từng mẫu hoặc phát nối tiếp.</p>
    </div>
    <button type="button" id="ab-sequence-btn" class="btn btn-amber btn-sm">Phát nối tiếp A → B</button>
  </div>

  <div class="grid-2">
    <article class="card stack-gap">
      <h2>Mẫu A</h2>
      <div class="segmented">
        <button type="button" class="seg-btn active" data-ab-mode="A:upload">Tải tệp ngoài</button>
        <button type="button" class="seg-btn" data-ab-mode="A:library">Từ kho mẫu</button>
      </div>
      <div id="ab-upload-A" class="field">
        <span>Chọn tệp từ thiết bị (&lt;= 15 MB)</span>
        <input id="ab-file-A" type="file" accept="audio/*" />
      </div>
      <div id="ab-library-A" class="field" style="display:none;">
        <span>Chọn mẫu trong kho</span>
        <select id="ab-select-A">
          <?php foreach ($instrumentGroups as $g): ?>
            <optgroup label="<?= $esc($g['instrumentName'] . ' (' . $g['family'] . ')') ?>">
              <?php foreach ($g['notes'] as $n): ?>
                <option value="<?= $esc($n['audioUrl']) ?>"><?= $esc($n['title'] . ' · ' . $n['frequencyHz'] . 'Hz') ?></option>
              <?php endforeach; ?>
            </optgroup>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="button" id="ab-play-A" class="btn btn-dark btn-sm">Phát Mẫu A</button>
    </article>

    <article class="card stack-gap">
      <h2>Mẫu B</h2>
      <div class="segmented">
        <button type="button" class="seg-btn" data-ab-mode="B:upload">Tải tệp ngoài</button>
        <button type="button" class="seg-btn active" data-ab-mode="B:library">Từ kho mẫu</button>
      </div>
      <div id="ab-upload-B" class="field" style="display:none;">
        <span>Chọn tệp từ thiết bị (&lt;= 15 MB)</span>
        <input id="ab-file-B" type="file" accept="audio/*" />
      </div>
      <div id="ab-library-B" class="field">
        <span>Chọn mẫu trong kho</span>
        <select id="ab-select-B">
          <?php foreach ($instrumentGroups as $g): ?>
            <optgroup label="<?= $esc($g['instrumentName'] . ' (' . $g['family'] . ')') ?>">
              <?php foreach ($g['notes'] as $n): ?>
                <option value="<?= $esc($n['audioUrl']) ?>"><?= $esc($n['title'] . ' · ' . $n['frequencyHz'] . 'Hz') ?></option>
              <?php endforeach; ?>
            </optgroup>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="button" id="ab-play-B" class="btn btn-dark btn-sm">Phát Mẫu B</button>
    </article>
  </div>
</section>
