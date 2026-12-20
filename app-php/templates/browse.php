<?php
/**
 * Browse Library template (app-php/templates/browse.php)
 * Each main instrument has its own frame containing selectable pitch note buttons.
 * All stats (plays, downloads, stars) reflect real recorded activity starting from 0.
 *
 * @var array<int, array<string, mixed>> $instrumentGroups
 * @var array<int, string> $availablePitches
 * @var string $searchTerm
 * @var string $familyFilter
 * @var string $pitchFilter
 * @var \App\Models\CommentModel $commentsModel
 * @var array<string, mixed>|null $user
 * @var string $csrfToken
 */
$esc = static fn(mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$families = ['Tất cả', 'Dây', 'Phím', 'Hơi', 'Gõ', 'Dân tộc'];
$tags = \App\Models\CommentModel::QUALITY_TAGS;
?>
<section class="section-block">
  <div class="section-head">
    <div>
      <h1>Kho âm thanh nhạc cụ</h1>
      <p class="muted">Chọn một loại nhạc cụ chính rồi bấm từng nốt nhạc để nghe thử, tải xuống và đánh giá.</p>
    </div>
  </div>

  <form method="get" action="/" class="filter-bar">
    <input type="hidden" name="route" value="library" />
    <input type="search" name="q" value="<?= $esc($searchTerm) ?>" placeholder="Tìm nhạc cụ hoặc nốt (Violin, C4...)" />
    <select name="family">
      <?php foreach ($families as $fam): ?>
        <option value="<?= $esc($fam) ?>" <?= $familyFilter === $fam ? 'selected' : '' ?>>Họ: <?= $esc($fam) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="pitch">
      <?php foreach ($availablePitches as $p): ?>
        <option value="<?= $esc($p) ?>" <?= $pitchFilter === $p ? 'selected' : '' ?>>Cao độ: <?= $esc($p) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-dark btn-sm">Lọc</button>
    <a href="/?route=library" class="btn btn-outline btn-sm">Đặt lại</a>
  </form>

  <?php if (empty($instrumentGroups)): ?>
    <div class="card empty-state">Không tìm thấy mẫu âm thanh phù hợp với bộ lọc hiện tại.</div>
  <?php else: ?>
    <div class="instrument-grid">
      <?php foreach ($instrumentGroups as $group): ?>
        <?php
          $firstNote = $group['notes'][0];
          $stats = $commentsModel->computeStatsForSample((string) $firstNote['id']);
          $approvedComments = $commentsModel->getApprovedForSample((string) $firstNote['id']);
        ?>
        <article class="inst-card" data-group-key="<?= $esc($group['key']) ?>">
          <div class="inst-card-head">
            <div>
              <h2><?= $esc($group['instrumentName']) ?></h2>
              <p class="muted small">Họ <?= $esc($group['family']) ?> · <?= count($group['notes']) ?> nốt mẫu · <?= $esc($group['license']) ?></p>
            </div>
            <span class="mono small muted">
              <?= (int) $group['totalPlays'] ?> nghe · <?= (int) $group['totalDownloads'] ?> tải
            </span>
          </div>

          <div class="note-pills" role="group" aria-label="Chọn nốt nhạc cho <?= $esc($group['instrumentName']) ?>">
            <?php foreach ($group['notes'] as $note): ?>
              <?php $noteStats = $commentsModel->computeStatsForSample((string) $note['id']); ?>
              <button
                type="button"
                class="note-btn play-sample-btn"
                data-audio-url="<?= $esc($note['audioUrl']) ?>"
                data-sample-title="<?= $esc($note['title']) ?>"
                data-sample-id="<?= $esc($note['id']) ?>"
                data-sample-stats="<?= $esc($noteStats['label'] . ' sao (' . $noteStats['count'] . ' đánh giá) · ' . (int) $note['playCount'] . ' nghe · ' . (int) $note['downloadCount'] . ' tải') ?>"
              >
                <strong><?= $esc($note['pitch']) ?></strong>
                <span class="mono tiny"><?= $esc($note['frequencyHz']) ?>Hz</span>
              </button>
            <?php endforeach; ?>
          </div>

          <div class="inst-meta-row">
            <span class="small">
              Đánh giá: <strong class="rating-display"><?= $stats['count'] > 0 ? $esc($stats['label']) . '/5' : 'Chưa có' ?></strong>
              (<?= $stats['count'] ?>)
            </span>
            <a href="<?= $esc($firstNote['audioUrl'] . '&download=1') ?>" class="btn btn-outline btn-sm">Tải WAV</a>
          </div>

          <details class="review-details">
            <summary>Đánh giá &amp; Bình luận (<?= count($approvedComments) ?>)</summary>
            <div class="review-body">
              <?php if ($user): ?>
                <form method="post" action="/?route=library" class="stack-form">
                  <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>" />
                  <input type="hidden" name="action" value="submit_comment" />
                  <input type="hidden" name="sample_id" value="<?= $esc($firstNote['id']) ?>" />
                  <div class="grid-2">
                    <select name="rating" required>
                      <option value="5">5 sao</option>
                      <option value="4">4 sao</option>
                      <option value="3">3 sao</option>
                      <option value="2">2 sao</option>
                      <option value="1">1 sao</option>
                    </select>
                    <select name="quality_tag">
                      <?php foreach ($tags as $tag): ?>
                        <option value="<?= $esc($tag) ?>"><?= $esc($tag) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <textarea name="content" rows="2" maxlength="500" required placeholder="Nhận xét về độ trong, ấm và độ chuẩn nốt..."></textarea>
                  <button type="submit" class="btn btn-dark btn-sm">Gửi đánh giá</button>
                </form>
              <?php else: ?>
                <p class="small muted">Vui lòng <a href="/?route=login">đăng nhập</a> để gửi đánh giá chất lượng âm thanh.</p>
              <?php endif; ?>

              <?php foreach ($approvedComments as $cmt): ?>
                <div class="comment-item">
                  <strong><?= $esc($cmt['authorName']) ?></strong> · <?= (int) $cmt['rating'] ?>/5 · <span class="muted"><?= $esc($cmt['qualityTag']) ?></span>
                  <p><?= $esc($cmt['content']) ?></p>
                </div>
              <?php endforeach; ?>
            </div>
          </details>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
