<?php
/** @var array $totals */
/** @var array $daily */
/** @var array $allSamples */
/** @var array $allComments */
/** @var array $allFeedback */
/** @var array $allUsers */
/** @var string $csrf */

$pendingCount = count(array_filter($allSamples, static fn(array $s): bool => ($s['status'] ?? '') === 'pending'));
$openFbCount = count(array_filter($allFeedback, static fn(array $f): bool => ($f['status'] ?? '') === 'open'));
krsort($daily);
$recentDays = array_slice($daily, 0, 7, true);
?>
<section class="sec">
  <div class="sec-h">
    <div>
      <h1>Quản trị hệ thống (Admin)</h1>
      <p class="muted small" style="margin:4px 0 0">Chỉ hiển thị cho tài khoản Admin: thống kê, thêm/sửa nhãn/công bố mẫu, đồng bộ chỉ mục, phản hồi AI, bình luận và phân quyền.</p>
    </div>
    <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="inl">
      <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
      <input type="hidden" name="action" value="rebuild_index">
      <button type="submit" class="btn btn-amber btn-sm">Cập nhật danh sách tìm kiếm</button>
    </form>
  </div>

  <div class="g4">
    <div class="card stat"><span class="tiny">Lượt truy cập</span><strong><?= (int) ($totals['visits'] ?? 0) ?></strong></div>
    <div class="card stat"><span class="tiny">Lượt nghe</span><strong><?= (int) ($totals['plays'] ?? 0) ?></strong></div>
    <div class="card stat"><span class="tiny">Lượt tải file</span><strong><?= (int) ($totals['downloads'] ?? 0) ?></strong></div>
    <div class="card stat"><span class="tiny">Nhận diện AI</span><strong><?= (int) ($totals['aiSearches'] ?? 0) ?></strong></div>
    <div class="card stat"><span class="tiny">Mẫu chờ duyệt</span><strong><?= $pendingCount ?></strong></div>
    <div class="card stat"><span class="tiny">Phản hồi AI mới</span><strong><?= $openFbCount ?></strong></div>
  </div>

  <?php if (!empty($recentDays)): ?>
    <div class="card stack">
      <h2 style="margin:0">Thống kê theo ngày (7 ngày gần nhất)</h2>
      <div class="twrap">
        <table>
          <thead><tr><th>Ngày (UTC)</th><th>Truy cập</th><th>Lượt nghe</th><th>Lượt tải</th><th>Nhận diện AI</th></tr></thead>
          <tbody>
            <?php foreach ($recentDays as $day => $row): ?>
              <tr>
                <td class="mono"><?= AppHelper::e($day) ?></td>
                <td class="mono"><?= (int) ($row['visits'] ?? 0) ?></td>
                <td class="mono"><?= (int) ($row['plays'] ?? 0) ?></td>
                <td class="mono"><?= (int) ($row['downloads'] ?? 0) ?></td>
                <td class="mono"><?= (int) ($row['aiSearches'] ?? 0) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>

  <details class="card">
    <summary>+ Thêm mẫu âm thanh mới trực tiếp (công bố ngay)</summary>
    <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" enctype="multipart/form-data" class="stack" style="margin-top:12px">
      <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
      <input type="hidden" name="action" value="create_sample">
      <div class="g2">
        <label class="fld"><span>Tên mẫu *</span><input type="text" name="title" required maxlength="100" placeholder="Đàn Nguyệt G4"></label>
        <label class="fld"><span>Tên nhạc cụ chính *</span><input type="text" name="instrument_name" required maxlength="80" placeholder="Đàn Nguyệt"></label>
      </div>
      <div class="g3">
        <label class="fld"><span>Họ nhạc cụ</span><select name="family"><?php foreach (AppConfig::FAMILIES as $fam): ?><option value="<?= AppHelper::e($fam) ?>"><?= AppHelper::e($fam) ?></option><?php endforeach; ?></select></label>
        <label class="fld"><span>Nốt (Pitch)</span><input type="text" name="pitch" required maxlength="16" value="G4"></label>
        <label class="fld"><span>Tần số (Hz)</span><input type="number" step="0.01" min="20" max="8000" name="frequency_hz" required value="392.00"></label>
      </div>
      <div class="g3">
        <label class="fld"><span>Nguồn thu</span><input type="text" name="source" maxlength="150" value="Phòng thu Âm Sắc"></label>
        <label class="fld"><span>Giấy phép</span><select name="license"><option value="CC BY 4.0">CC BY 4.0</option><option value="CC0 1.0">CC0 1.0</option></select></label>
        <label class="fld"><span>Tệp âm thanh (&le; 6 MB)</span><input type="file" name="audio_file" accept="audio/*"></label>
      </div>
      <div><button type="submit" class="btn btn-dark btn-sm">Thêm và công bố</button></div>
    </form>
  </details>

  <div class="card stack">
    <h2 style="margin:0">Quản lý kho nhạc cụ (<?= count($allSamples) ?> mẫu)</h2>
    <div class="twrap">
      <table>
        <thead>
          <tr><th>Mẫu &amp; Sửa nhãn</th><th>Nhạc cụ</th><th>Nốt</th><th>Nghe / tải</th><th>Trạng thái</th><th>Thao tác</th></tr>
        </thead>
        <tbody>
          <?php foreach ($allSamples as $s):
            $stClass = match ($s['status'] ?? '') {
                'published' => 'pub',
                'pending' => 'pen',
                default => 'unp',
            }; ?>
            <tr>
              <td>
                <div class="thumb-row">
                  <img src="<?= AppHelper::e((string) ($s['imageUrl'] ?? SampleRepository::imageForInstrument((string) ($s['instrumentSlug'] ?? $s['instrumentName'] ?? ''), (string) ($s['family'] ?? 'Dây')))) ?>" alt="<?= AppHelper::e($s['instrumentName']) ?>" class="thumb-sm" loading="lazy">
                  <div>
                    <strong><?= AppHelper::e($s['title']) ?></strong>
                    <details style="margin-top:4px">
                  <summary class="tiny">Sửa nhãn</summary>
                  <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="stack" style="margin-top:6px;min-width:220px">
                    <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
                    <input type="hidden" name="action" value="update_sample">
                    <input type="hidden" name="sample_id" value="<?= AppHelper::e($s['id']) ?>">
                    <input type="text" name="title" value="<?= AppHelper::e($s['title']) ?>" required>
                    <input type="text" name="instrument_name" value="<?= AppHelper::e($s['instrumentName']) ?>" required>
                    <div class="g2">
                      <select name="family"><?php foreach (AppConfig::FAMILIES as $fam): ?><option value="<?= AppHelper::e($fam) ?>" <?= ($s['family'] ?? '') === $fam ? 'selected' : '' ?>><?= AppHelper::e($fam) ?></option><?php endforeach; ?></select>
                      <input type="text" name="pitch" value="<?= AppHelper::e($s['pitch']) ?>" required>
                    </div>
                    <input type="text" name="license" value="<?= AppHelper::e($s['license'] ?? 'CC BY 4.0') ?>">
                    <button type="submit" class="btn btn-dark btn-sm">Lưu nhãn</button>
                  </form>
                </details>
                  </div>
                </div>
              </td>
              <td><?= AppHelper::e($s['instrumentName']) ?><div class="tiny">Họ <?= AppHelper::e($s['family']) ?></div></td>
              <td class="mono"><?= AppHelper::e($s['pitch']) ?></td>
              <td class="mono tiny"><?= (int) ($s['playCount'] ?? 0) ?> / <?= (int) ($s['downloadCount'] ?? 0) ?></td>
              <td><span class="badge <?= $stClass ?>"><?= AppHelper::e($s['status']) ?></span></td>
              <td>
                <div class="row">
                  <button type="button" class="btn btn-out btn-sm js-play" data-url="<?= AppHelper::e($s['audioUrl']) ?>" data-title="<?= AppHelper::e($s['title']) ?>">Nghe thử</button>
                  <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="inl">
                    <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
                    <input type="hidden" name="action" value="sample_status">
                    <input type="hidden" name="sample_id" value="<?= AppHelper::e($s['id']) ?>">
                    <input type="hidden" name="status" value="<?= ($s['status'] ?? '') === 'published' ? 'unpublished' : 'published' ?>">
                    <button type="submit" class="btn btn-out btn-sm"><?= ($s['status'] ?? '') === 'published' ? 'Gỡ xuống' : 'Công bố' ?></button>
                  </form>
                  <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="inl">
                    <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
                    <input type="hidden" name="action" value="delete_sample">
                    <input type="hidden" name="sample_id" value="<?= AppHelper::e($s['id']) ?>">
                    <button type="submit" class="btn btn-del btn-sm">Xóa</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card stack">
    <h2 style="margin:0">Phản hồi kết quả AI không phù hợp (<?= count($allFeedback) ?>)</h2>
    <?php if (empty($allFeedback)): ?>
      <p class="small muted" style="margin:0">Chưa có phản hồi nào từ người dùng.</p>
    <?php else: ?>
      <div class="twrap">
        <table>
          <thead><tr><th>query_id</th><th>sample_id</th><th>Lý do &amp; ghi chú</th><th>Trạng thái</th><th>Hành động</th></tr></thead>
          <tbody>
            <?php foreach ($allFeedback as $f): ?>
              <tr>
                <td class="mono tiny"><?= AppHelper::e($f['queryId']) ?></td>
                <td class="mono tiny"><?= AppHelper::e($f['sampleId']) ?></td>
                <td><strong><?= AppHelper::e($f['reason']) ?></strong><?php if (!empty($f['note'])): ?><div class="tiny"><?= AppHelper::e($f['note']) ?></div><?php endif; ?></td>
                <td><span class="badge <?= ($f['status'] ?? '') === 'resolved' ? 'pub' : 'pen' ?>"><?= AppHelper::e($f['status']) ?></span></td>
                <td class="row">
                  <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="inl">
                    <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
                    <input type="hidden" name="action" value="feedback_status">
                    <input type="hidden" name="feedback_id" value="<?= AppHelper::e($f['id']) ?>">
                    <input type="hidden" name="status" value="<?= ($f['status'] ?? '') === 'resolved' ? 'open' : 'resolved' ?>">
                    <button type="submit" class="btn btn-out btn-sm"><?= ($f['status'] ?? '') === 'resolved' ? 'Mở lại' : 'Đã xử lý' ?></button>
                  </form>
                  <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="inl">
                    <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
                    <input type="hidden" name="action" value="delete_feedback">
                    <input type="hidden" name="feedback_id" value="<?= AppHelper::e($f['id']) ?>">
                    <button type="submit" class="btn btn-del btn-sm">Xóa</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="g2">
    <div class="card stack">
      <h2 style="margin:0">Kiểm duyệt bình luận (<?= count($allComments) ?>)</h2>
      <?php if (empty($allComments)): ?><p class="small muted" style="margin:0">Chưa có bình luận nào.</p><?php endif; ?>
      <?php foreach ($allComments as $c): ?>
        <div class="cmt">
          <strong><?= AppHelper::e($c['authorName']) ?></strong> · <?= (int) $c['rating'] ?>/5 · <span class="badge"><?= AppHelper::e($c['status']) ?></span>
          <p><?= AppHelper::e($c['content']) ?></p>
          <div class="row" style="margin-top:6px">
            <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="inl">
              <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
              <input type="hidden" name="action" value="comment_status">
              <input type="hidden" name="comment_id" value="<?= AppHelper::e($c['id']) ?>">
              <input type="hidden" name="status" value="<?= ($c['status'] ?? '') === 'approved' ? 'hidden' : 'approved' ?>">
              <button type="submit" class="btn btn-out btn-sm"><?= ($c['status'] ?? '') === 'approved' ? 'Ẩn' : 'Duyệt' ?></button>
            </form>
            <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="inl">
              <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
              <input type="hidden" name="action" value="delete_comment">
              <input type="hidden" name="comment_id" value="<?= AppHelper::e($c['id']) ?>">
              <button type="submit" class="btn btn-del btn-sm">Xóa</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card stack">
      <h2 style="margin:0">Phân quyền người dùng (<?= count($allUsers) ?>)</h2>
      <?php if (empty($allUsers)): ?><p class="small muted" style="margin:0">Chưa có tài khoản đăng ký.</p><?php endif; ?>
      <?php foreach ($allUsers as $usr): ?>
        <div class="cmt meta">
          <div>
            <strong><?= AppHelper::e($usr['displayName']) ?></strong>
            <div class="tiny"><?= AppHelper::e($usr['email']) ?> · <?= AppHelper::e($usr['role']) ?></div>
          </div>
          <form method="post" action="<?= AppHelper::e(AppHelper::url('admin')) ?>" class="inl">
            <input type="hidden" name="csrf_token" value="<?= AppHelper::e($csrf) ?>">
            <input type="hidden" name="action" value="user_role">
            <input type="hidden" name="user_id" value="<?= AppHelper::e($usr['id']) ?>">
            <input type="hidden" name="role" value="<?= ($usr['role'] ?? '') === 'admin' ? 'user' : 'admin' ?>">
            <button type="submit" class="btn btn-out btn-sm">Đổi sang <?= ($usr['role'] ?? '') === 'admin' ? 'User' : 'Admin' ?></button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
