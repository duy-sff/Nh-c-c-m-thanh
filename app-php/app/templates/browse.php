<?php
/** @var array $groups */
/** @var array $pitches */
/** @var string $q */
/** @var string $famFilter */
/** @var string $pitchFilter */
/** @var CommentModel $commentsModel */
/** @var array|null $user */
/** @var bool $isRegisteredUser */
/** @var string $csrf */
$isRegisteredUser = $isRegisteredUser ?? false;
?>
<section class="sec">
  <div class="sec-h">
    <div>
      <h1>Kho âm thanh nhạc cụ</h1>
      <p class="muted small" style="margin:4px 0 0">Mỗi khung là 1 loại nhạc cụ chính kèm ảnh chụp đúng nhạc cụ; chọn từng nốt bên trong để nghe thử, tải WAV và đánh giá.</p>
    </div>
  </div>

  <form method="get" action="" class="filters card">
    <input type="hidden" name="route" value="library">
    <label class="fld">
      <span>Từ khóa tìm kiếm</span>
      <input type="search" name="q" value="<?= AppHelper::e($q) ?>" placeholder="Violin, Guitar, Sáo Trúc, C4...">
    </label>
    <label class="fld">
      <span>Lọc theo họ nhạc cụ</span>
      <select name="family">
        <?php foreach (array_merge(['Tất cả'], AppConfig::FAMILIES) as $fam): ?>
          <option value="<?= AppHelper::e($fam) ?>" <?= $famFilter === $fam ? 'selected' : '' ?>><?= AppHelper::e($fam) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="fld">
      <span>Lọc theo cao độ (Pitch)</span>
      <select name="pitch">
        <?php foreach ($pitches as $p): ?>
          <option value="<?= AppHelper::e($p) ?>" <?= $pitchFilter === $p ? 'selected' : '' ?>><?= AppHelper::e($p) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="row">
      <button type="submit" class="btn btn-dark btn-sm">Lọc kho mẫu</button>
      <a href="<?= AppHelper::e(AppHelper::url('library')) ?>" class="btn btn-out btn-sm">Đặt lại</a>
    </div>
  </form>

  <?php if (empty($groups)): ?>
    <div class="card alert">Chưa có mẫu âm thanh nào khớp với bộ lọc hiện tại.</div>
  <?php else: ?>
    <div class="ig">
      <?php foreach ($groups as $g):
        $first = $g['notes'][0];
        $st = $commentsModel->ratingStats((string) $first['id']);
        $cmts = $commentsModel->approvedForSample((string) $first['id']); ?>
        <article class="inst">
          <div class="inst-media">
            <img src="<?= AppHelper::e($g['imageUrl']) ?>" alt="<?= AppHelper::e($g['instrumentName']) ?>" loading="lazy">
            <span class="inst-badge">Họ <?= AppHelper::e($g['family']) ?></span>
          </div>

          <div class="inst-h">
            <div>
              <h2><?= AppHelper::e($g['instrumentName']) ?></h2>
              <p class="tiny" style="margin:2px 0 0"><?= count($g['notes']) ?> nốt · <?= AppHelper::e($g['license']) ?></p>
            </div>
            <span class="mono tiny"><?= (int) $g['totalPlays'] ?> nghe · <?= (int) $g['totalDownloads'] ?> tải</span>
          </div>

          <div class="notes" role="group" aria-label="Chọn nốt nhạc <?= AppHelper::e($g['instrumentName']) ?>">
            <?php foreach ($g['notes'] as $idx => $n): ?>
              <button type="button" class="nbtn play-note <?= $idx === 0 ? 'on' : '' ?>"
                      data-id="<?= AppHelper::e($n['id']) ?>"
                      data-url="<?= AppHelper::e($n['audioUrl']) ?>"
                      data-title="<?= AppHelper::e($n['title']) ?>">
                <strong><?= AppHelper::e($n['pitch']) ?></strong>
                <span class="mono tiny"><?= AppHelper::e($n['frequencyHz']) ?>Hz</span>
              </button>
            <?php endforeach; ?>
          </div>

          <details>
            <summary>Thông tin nguồn &amp; giấy phép</summary>
            <p class="small muted" style="margin:6px 0 0">
              Nguồn thu: <strong><?= AppHelper::e($g['source']) ?></strong><br>
              Giấy phép: <strong><?= AppHelper::e($g['license']) ?></strong> · Người tải: <?= AppHelper::e($first['uploaderName'] ?? 'Ban biên tập') ?>
            </p>
          </details>

          <div class="meta">
            <button type="button" class="btn btn-dark btn-sm js-play main-play-btn"
                    data-url="<?= AppHelper::e($first['audioUrl']) ?>"
                    data-title="<?= AppHelper::e($first['title']) ?>">
              ▶ Phát: <?= AppHelper::e($first['title']) ?>
            </button>
            <a href="<?= AppHelper::e($first['audioUrl'] . '&download=1') ?>" class="btn btn-out btn-sm sample-dl-btn">Tải WAV</a>
          </div>

          <div class="meta tiny">
            <span>Đánh giá: <strong><?= $st['count'] > 0 ? AppHelper::e($st['label']) . '/5 sao' : 'Chưa có đánh giá' ?></strong> (<?= $st['count'] ?>)</span>
            <span><?= (int) ($first['playCount'] ?? 0) ?> lượt nghe nốt đầu</span>
          </div>

          <details>
            <summary>Đánh giá &amp; Bình luận (<?= count($cmts) ?>)</summary>
            <div class="stack" style="margin-top:10px">
              <?php if ($isRegisteredUser): ?>
                <form method="post" action="<?= AppHelper::e(AppHelper::url('library')) ?>" class="stack">
                  <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
                  <input type="hidden" name="action" value="submit_comment">
                  <input type="hidden" name="sample_id" class="cmt-sample-id" value="<?= AppHelper::e($first['id']) ?>">
                  <div class="g2">
                    <label class="fld">
                      <span>Số sao</span>
                      <select name="rating">
                        <option value="5">5 sao</option>
                        <option value="4">4 sao</option>
                        <option value="3">3 sao</option>
                        <option value="2">2 sao</option>
                        <option value="1">1 sao</option>
                      </select>
                    </label>
                    <label class="fld">
                      <span>Chất lượng âm thanh</span>
                      <select name="quality_tag">
                        <?php foreach (AppConfig::QUALITY_TAGS as $tg): ?>
                          <option value="<?= AppHelper::e($tg) ?>"><?= AppHelper::e($tg) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </label>
                  </div>
                  <label class="fld">
                    <span>Nhận xét của bạn</span>
                    <textarea name="content" rows="2" maxlength="500" required placeholder="Chia sẻ cảm nhận về độ rõ, tạp âm, âm sắc..."></textarea>
                  </label>
                  <button type="submit" class="btn btn-amber btn-sm">Gửi đánh giá</button>
                </form>
              <?php else: ?>
                <p class="small muted" style="margin:0">Chế độ Khách chỉ xem và nghe. Vui lòng <a href="<?= AppHelper::e(AppHelper::url('login')) ?>" style="color:#b45309;font-weight:600">đăng nhập tài khoản</a> để gửi đánh giá và bình luận.</p>
              <?php endif; ?>
              <?php if (empty($cmts)): ?>
                <p class="small muted" style="margin:0">Chưa có bình luận nào cho mẫu này.</p>
              <?php endif; ?>
              <?php foreach ($cmts as $c): ?>
                <div class="cmt">
                  <strong><?= AppHelper::e($c['authorName']) ?></strong> · <?= (int) $c['rating'] ?>/5 sao · <span class="badge"><?= AppHelper::e($c['qualityTag']) ?></span>
                  <p><?= AppHelper::e($c['content']) ?></p>
                </div>
              <?php endforeach; ?>
            </div>
          </details>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
