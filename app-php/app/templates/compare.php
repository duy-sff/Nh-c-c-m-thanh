<?php
/** @var array $allGroups */
?>
<section class="sec">
  <div class="sec-h">
    <div>
      <h1>So sánh âm sắc A/B</h1>
      <p class="muted small" style="margin:4px 0 0">Đẩy tệp âm thanh từ ngoài thiết bị hoặc lấy mẫu từ kho cho cả Mẫu A và Mẫu B để đối chiếu trực tiếp.</p>
    </div>
    <button type="button" id="ab-seq" class="btn btn-amber btn-sm">Phát nối tiếp A → B</button>
  </div>

  <div class="g2">
    <?php foreach ([['A', 'upload'], ['B', 'library']] as [$slot, $defaultMode]):
      $defaultImg = !empty($allGroups[0]['imageUrl'])
        ? (string) $allGroups[0]['imageUrl']
        : AppHelper::asset('images/hero_acoustic_studio_1797564713508.jpg'); ?>
      <article class="card stack">
        <div class="sec-h">
          <h2 style="margin:0">Mẫu <?= AppHelper::e($slot) ?></h2>
          <div class="seg" role="tablist" aria-label="Nguồn Mẫu <?= AppHelper::e($slot) ?>">
            <button type="button" class="sb <?= $defaultMode === 'upload' ? 'on' : '' ?>" data-ab="<?= AppHelper::e($slot) ?>:upload">Tải tệp ngoài</button>
            <button type="button" class="sb <?= $defaultMode === 'library' ? 'on' : '' ?>" data-ab="<?= AppHelper::e($slot) ?>:library">Từ kho mẫu</button>
          </div>
        </div>
        <img id="ab-img-<?= AppHelper::e($slot) ?>" src="<?= AppHelper::e($defaultImg) ?>" alt="Minh họa Mẫu <?= AppHelper::e($slot) ?>" class="ab-preview" loading="lazy">
        <label id="ab-up-<?= AppHelper::e($slot) ?>" class="fld" style="display:<?= $defaultMode === 'upload' ? 'flex' : 'none' ?>">
          <span>Đẩy tệp âm thanh từ thiết bị</span>
          <input id="ab-f-<?= AppHelper::e($slot) ?>" type="file" accept="audio/*">
        </label>
        <label id="ab-lb-<?= AppHelper::e($slot) ?>" class="fld" style="display:<?= $defaultMode === 'library' ? 'flex' : 'none' ?>">
          <span>Chọn mẫu tham chiếu từ kho</span>
          <select id="ab-sel-<?= AppHelper::e($slot) ?>">
            <?php foreach ($allGroups as $g): ?>
              <optgroup label="<?= AppHelper::e($g['instrumentName']) ?> (<?= AppHelper::e($g['family']) ?>)">
                <?php foreach ($g['notes'] as $n): ?>
                  <option value="<?= AppHelper::e($n['audioUrl']) ?>" data-img="<?= AppHelper::e($g['imageUrl']) ?>"><?= AppHelper::e($n['title'] . ' · ' . $n['frequencyHz'] . 'Hz') ?></option>
                <?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
        </label>
        <button type="button" id="ab-p-<?= AppHelper::e($slot) ?>" class="btn btn-dark btn-sm">▶ Phát Mẫu <?= AppHelper::e($slot) ?></button>
      </article>
    <?php endforeach; ?>
  </div>
</section>
