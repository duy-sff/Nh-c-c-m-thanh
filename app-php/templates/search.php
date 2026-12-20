<?php
/**
 * AI Recognition Search template (app-php/templates/search.php)
 */
?>
<section class="card stack-gap">
  <div>
    <h1>Nhận diện giai điệu &amp; nhạc cụ bằng AI</h1>
    <p class="muted">Tải lên 1 tệp âm thanh ngắn (WAV, MP3, OGG, M4A, tối đa 5 giây khuyến nghị). Máy chủ PHP sẽ gọi Gemini AI để dự đoán họ nhạc cụ, cao độ và gợi ý mẫu gần nhất.</p>
  </div>

  <div class="stack-form">
    <label class="field">
      <span>Chọn tệp âm thanh mẫu</span>
      <input id="ai-file-input" type="file" accept="audio/*" />
    </label>
    <div class="btn-row">
      <button id="ai-analyze-btn" type="button" class="btn btn-amber">Phân tích bằng AI</button>
      <a href="/?route=library" class="btn btn-outline">Lọc kho mẫu thủ công</a>
    </div>
  </div>

  <div id="ai-status" role="status" aria-live="polite" class="alert" style="display:none;"></div>
  <div id="ai-output" class="card" style="display:none;"></div>
</section>
