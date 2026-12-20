<?php $aiBanner = AppHelper::asset('images/instrument_wind_1797564712568.jpg'); ?>
<section class="card stack">
  <div class="page-banner" style="background-image:linear-gradient(105deg,rgba(15,23,42,.92),rgba(15,23,42,.55)),url('<?= AppHelper::e($aiBanner) ?>')">
    <span class="eyebrow" style="color:#fbbf24">Phân tích âm sắc &amp; cao độ</span>
    <h1>Tìm và nhận diện giai điệu / nhạc cụ từ một nốt</h1>
    <p>Tải tệp âm thanh nốt đơn ngắn (&le; 5 giây; WAV, MP3, OGG, M4A, WEBM, FLAC). Cấu hình <code>GEMINI_API_KEY</code> trong file <code>.env</code> để kích hoạt AI.</p>
  </div>

  <label class="fld">
    <span>Chọn tệp âm thanh nốt đơn (giới hạn thời lượng &le; 5 giây, tối đa 6 MB)</span>
    <input id="ai-f" type="file" accept="audio/*">
  </label>

  <div class="terms">
    Điều kiện sử dụng: Tệp âm thanh tải lên chỉ dùng để phân tích đặc trưng âm học và đối chiếu mẫu trong kho; không công bố công khai nếu bạn không gửi đóng góp ở mục Đóng góp.
  </div>

  <div class="row">
    <button id="ai-go" type="button" class="btn btn-amber" data-api="<?= AppHelper::e(AppHelper::url('api_ai_recognize')) ?>">Phân tích &amp; Nhận diện AI</button>
    <a href="<?= AppHelper::e(AppHelper::url('library')) ?>" class="btn btn-out">Chuyển sang lọc kho mẫu thủ công</a>
  </div>

  <div id="ai-st" class="alert" role="status" aria-live="polite">Chưa có kết quả. Hãy chọn một tệp âm thanh và bấm "Phân tích &amp; Nhận diện AI".</div>

  <div id="ai-err-actions" class="row" style="display:none">
    <button id="ai-retry" type="button" class="btn btn-dark btn-sm" data-api="<?= AppHelper::e(AppHelper::url('api_ai_retry')) ?>">↻ Thử lại (dùng lại query_id đã lưu)</button>
    <a href="<?= AppHelper::e(AppHelper::url('library')) ?>" class="btn btn-out btn-sm">Lọc kho mẫu thủ công</a>
  </div>

  <div id="ai-result" class="stack" style="display:none">
    <div id="ai-summary" class="card" style="background:#f8fafc"></div>

    <div class="sec-h">
      <h2 style="margin:0;font-size:18px">Các mẫu âm sắc gần nhất</h2>
      <label class="fld" style="min-width:180px">
        <span class="tiny">Lọc kết quả theo họ nhạc cụ</span>
        <select id="ai-fam-filter">
          <option value="Tất cả">Tất cả họ</option>
          <?php foreach (AppConfig::FAMILIES as $fam): ?>
            <option value="<?= AppHelper::e($fam) ?>"><?= AppHelper::e($fam) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>

    <div id="ai-matches" class="stack"></div>

    <form id="fb-form" class="card stack" data-api="<?= AppHelper::e(AppHelper::url('api_feedback')) ?>" style="background:#fffbeb;border-color:#fde68a">
      <strong>Phản hồi kết quả không phù hợp</strong>
      <input type="hidden" id="fb-query" value="">
      <div class="g2">
        <label class="fld">
          <span>Chọn mẫu chưa phù hợp</span>
          <select id="fb-sample" required></select>
        </label>
        <label class="fld">
          <span>Lý do</span>
          <select id="fb-reason">
            <?php foreach (AppConfig::FEEDBACK_REASONS as $reason): ?>
              <option value="<?= AppHelper::e($reason) ?>"><?= AppHelper::e($reason) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <label class="fld">
        <span>Ghi chú thêm (tùy chọn)</span>
        <input type="text" id="fb-note" maxlength="300" placeholder="Ví dụ: Đây là tiếng Sáo Trúc chứ không phải Violin...">
      </label>
      <div class="row">
        <button type="submit" class="btn btn-dark btn-sm">Gửi phản hồi kèm query_id</button>
      </div>
      <div id="fb-msg" class="alert" role="status" style="display:none"></div>
    </form>
  </div>
</section>
