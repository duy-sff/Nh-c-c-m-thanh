<?php
/**
 * Admin console template (app-php/templates/admin.php)
 * Strictly accessible only when WebController confirms admin role.
 *
 * @var array<int, array<string, mixed>> $allSamples
 * @var array<int, array<string, mixed>> $allComments
 * @var array<int, array<string, mixed>> $allUsers
 * @var array<string, mixed> $analyticsSummary
 * @var string $csrfToken
 */
$esc = static fn(mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$totals = $analyticsSummary['totals'] ?? ['visits' => 0, 'plays' => 0, 'downloads' => 0, 'aiSearches' => 0];
?>
<section class="section-block">
  <div class="section-head">
    <div>
      <h1>Bảng điều khiển Quản trị (Admin)</h1>
      <p class="muted">Thống kê lượt truy cập, kiểm duyệt mẫu &amp; bình luận, đồng bộ chỉ mục và phân quyền người dùng.</p>
    </div>
    <form method="post" action="/?route=admin">
      <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>" />
      <input type="hidden" name="action" value="rebuild_index" />
      <button type="submit" class="btn btn-amber btn-sm">Cập nhật chỉ mục tìm kiếm</button>
    </form>
  </div>

  <div class="grid-4">
    <div class="card stat-card"><span class="muted small">Lượt truy cập</span><strong><?= (int) ($totals['visits'] ?? 0) ?></strong></div>
    <div class="card stat-card"><span class="muted small">Lượt nghe</span><strong><?= (int) ($totals['plays'] ?? 0) ?></strong></div>
    <div class="card stat-card"><span class="muted small">Lượt tải file</span><strong><?= (int) ($totals['downloads'] ?? 0) ?></strong></div>
    <div class="card stat-card"><span class="muted small">Lượt nhận diện AI</span><strong><?= (int) ($totals['aiSearches'] ?? 0) ?></strong></div>
  </div>

  <div class="card stack-gap">
    <h2>Quản lý kho nhạc cụ (<?= count($allSamples) ?>)</h2>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Tên mẫu</th><th>Nhạc cụ</th><th>Cao độ</th><th>Trạng thái</th><th>Hành động</th></tr>
        </thead>
        <tbody>
          <?php foreach ($allSamples as $s): ?>
            <tr>
              <td><?= $esc($s['title']) ?></td>
              <td><?= $esc($s['instrumentName']) ?></td>
              <td class="mono"><?= $esc($s['pitch']) ?></td>
              <td><?= $esc($s['status']) ?></td>
              <td class="actions-cell">
                <form method="post" action="/?route=admin" class="inline-form">
                  <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>" />
                  <input type="hidden" name="action" value="sample_status" />
                  <input type="hidden" name="sample_id" value="<?= $esc($s['id']) ?>" />
                  <input type="hidden" name="status" value="<?= $s['status'] === 'published' ? 'unpublished' : 'published' ?>" />
                  <button type="submit" class="btn btn-outline btn-sm"><?= $s['status'] === 'published' ? 'Gỡ xuống' : 'Công bố' ?></button>
                </form>
                <form method="post" action="/?route=admin" class="inline-form">
                  <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>" />
                  <input type="hidden" name="action" value="delete_sample" />
                  <input type="hidden" name="sample_id" value="<?= $esc($s['id']) ?>" />
                  <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="grid-2">
    <div class="card stack-gap">
      <h2>Kiểm duyệt bình luận (<?= count($allComments) ?>)</h2>
      <?php if (empty($allComments)): ?>
        <p class="small muted">Chưa có bình luận nào từ người dùng.</p>
      <?php else: ?>
        <?php foreach ($allComments as $c): ?>
          <div class="comment-item">
            <div>
              <strong><?= $esc($c['authorName']) ?></strong> · <?= (int) $c['rating'] ?>/5 · <span class="muted"><?= $esc($c['status']) ?></span>
              <p><?= $esc($c['content']) ?></p>
            </div>
            <div class="btn-row">
              <form method="post" action="/?route=admin" class="inline-form">
                <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>" />
                <input type="hidden" name="action" value="comment_status" />
                <input type="hidden" name="comment_id" value="<?= $esc($c['id']) ?>" />
                <input type="hidden" name="status" value="<?= $c['status'] === 'approved' ? 'hidden' : 'approved' ?>" />
                <button type="submit" class="btn btn-outline btn-sm"><?= $c['status'] === 'approved' ? 'Ẩn' : 'Duyệt' ?></button>
              </form>
              <form method="post" action="/?route=admin" class="inline-form">
                <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>" />
                <input type="hidden" name="action" value="delete_comment" />
                <input type="hidden" name="comment_id" value="<?= $esc($c['id']) ?>" />
                <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="card stack-gap">
      <h2>Phân quyền người dùng (<?= count($allUsers) ?>)</h2>
      <?php if (empty($allUsers)): ?>
        <p class="small muted">Chưa có tài khoản đã đăng ký.</p>
      <?php else: ?>
        <?php foreach ($allUsers as $u): ?>
          <div class="comment-item">
            <div>
              <strong><?= $esc($u['displayName']) ?></strong> · <span class="muted"><?= $esc($u['email']) ?></span>
              <div class="small muted">Quyền hiện tại: <?= $esc($u['role']) ?></div>
            </div>
            <form method="post" action="/?route=admin" class="inline-form">
              <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>" />
              <input type="hidden" name="action" value="user_role" />
              <input type="hidden" name="user_id" value="<?= $esc($u['id']) ?>" />
              <input type="hidden" name="role" value="<?= $u['role'] === 'admin' ? 'user' : 'admin' ?>" />
              <button type="submit" class="btn btn-outline btn-sm">
                Đổi sang <?= $u['role'] === 'admin' ? 'User' : 'Admin' ?>
              </button>
            </form>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>
