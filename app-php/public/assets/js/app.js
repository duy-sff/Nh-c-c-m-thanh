(function () {
  const audio = document.getElementById('global-audio');
  const statusEl = document.getElementById('audio-status');
  const stopBtn = document.getElementById('global-stop-btn');
  const brokenBtn = document.getElementById('broken-test-btn');
  let activeTitle = '';
  let sequenceQueue = [];

  function setStatus(text, isError) {
    if (!statusEl) return;
    statusEl.textContent = text;
    statusEl.className = isError ? 'player-status error' : 'player-status';
  }

  function playUrl(url, title) {
    if (!audio) return;
    activeTitle = title || 'âm mẫu';
    setStatus('Đang phát: ' + activeTitle, false);
    audio.src = url;
    audio.play().catch(function () {
      // onerror handler reports load failures
    });
  }

  if (audio) {
    audio.addEventListener('ended', function () {
      if (sequenceQueue.length > 0) {
        const next = sequenceQueue.shift();
        setTimeout(function () {
          playUrl(next.url, next.title);
        }, 300);
        return;
      }
      setStatus('Đã phát xong: ' + activeTitle, false);
    });
    audio.addEventListener('error', function () {
      sequenceQueue = [];
      setStatus('Lỗi phát tệp âm thanh (audio.onerror): không thể tải "' + activeTitle + '".', true);
    });
  }

  if (stopBtn && audio) {
    stopBtn.addEventListener('click', function () {
      sequenceQueue = [];
      audio.pause();
      audio.currentTime = 0;
      setStatus('Đã dừng phát âm thanh.', false);
    });
  }

  if (brokenBtn) {
    brokenBtn.addEventListener('click', function () {
      playUrl('/?route=audio&id=broken-test-sample', 'Mẫu kiểm tra lỗi #00');
    });
  }

  // Library multi-note buttons
  document.querySelectorAll('.play-sample-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const card = btn.closest('.inst-card');
      if (card) {
        card.querySelectorAll('.note-btn.active').forEach(function (b) {
          b.classList.remove('active');
        });
      }
      btn.classList.add('active');
      playUrl(btn.getAttribute('data-audio-url') || '', btn.getAttribute('data-sample-title') || '');
    });
  });

  // Password show/hide toggles on standalone Auth page
  document.querySelectorAll('.toggle-pw-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const input = btn.parentElement ? btn.parentElement.querySelector('input') : null;
      if (!input) return;
      const isPw = input.type === 'password';
      input.type = isPw ? 'text' : 'password';
      btn.textContent = isPw ? 'Ẩn' : 'Hiện';
    });
  });

  // Dual-source A/B Compare controls
  const externalUrls = { A: null, B: null };
  const abModes = { A: 'upload', B: 'library' };

  document.querySelectorAll('[data-ab-mode]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const parts = (btn.getAttribute('data-ab-mode') || '').split(':');
      const slot = parts[0];
      const mode = parts[1];
      abModes[slot] = mode;

      btn.parentElement.querySelectorAll('.seg-btn').forEach(function (b) {
        b.classList.remove('active');
      });
      btn.classList.add('active');

      const uploadBox = document.getElementById('ab-upload-' + slot);
      const libBox = document.getElementById('ab-library-' + slot);
      if (uploadBox) uploadBox.style.display = mode === 'upload' ? 'flex' : 'none';
      if (libBox) libBox.style.display = mode === 'library' ? 'flex' : 'none';
    });
  });

  ['A', 'B'].forEach(function (slot) {
    const fileInput = document.getElementById('ab-file-' + slot);
    if (fileInput) {
      fileInput.addEventListener('change', function () {
        const f = fileInput.files && fileInput.files[0];
        if (!f) return;
        if (externalUrls[slot]) URL.revokeObjectURL(externalUrls[slot]);
        externalUrls[slot] = URL.createObjectURL(f);
      });
    }
    const playBtn = document.getElementById('ab-play-' + slot);
    if (playBtn) {
      playBtn.addEventListener('click', function () {
        const resolved = resolveCompareSlot(slot);
        if (!resolved) {
          setStatus('Vui lòng chọn tệp ngoài hoặc mẫu trong kho cho Mẫu ' + slot + '.', true);
          return;
        }
        playUrl(resolved.url, resolved.title);
      });
    }
  });

  function resolveCompareSlot(slot) {
    if (abModes[slot] === 'upload') {
      return externalUrls[slot] ? { url: externalUrls[slot], title: 'Tệp ngoài (Mẫu ' + slot + ')' } : null;
    }
    const sel = document.getElementById('ab-select-' + slot);
    if (!sel || !sel.value) return null;
    return { url: sel.value, title: sel.options[sel.selectedIndex].text || 'Mẫu ' + slot };
  }

  const seqBtn = document.getElementById('ab-sequence-btn');
  if (seqBtn) {
    seqBtn.addEventListener('click', function () {
      const a = resolveCompareSlot('A');
      const b = resolveCompareSlot('B');
      if (!a || !b) {
        setStatus('Cần chọn đầy đủ cả Mẫu A và Mẫu B trước khi phát nối tiếp.', true);
        return;
      }
      sequenceQueue = [b];
      playUrl(a.url, a.title);
    });
  }

  // AI Recognition handler
  const aiBtn = document.getElementById('ai-analyze-btn');
  const aiFile = document.getElementById('ai-file-input');
  const aiStatus = document.getElementById('ai-status');
  const aiOutput = document.getElementById('ai-output');

  if (aiBtn && aiFile) {
    aiBtn.addEventListener('click', function () {
      const file = aiFile.files && aiFile.files[0];
      if (!file) {
        aiStatus.style.display = 'block';
        aiStatus.className = 'alert alert-error';
        aiStatus.textContent = 'Vui lòng chọn một tệp âm thanh trước khi nhấn Phân tích bằng AI.';
        return;
      }
      aiStatus.style.display = 'block';
      aiStatus.className = 'alert';
      aiStatus.textContent = 'Đang xử lý nhận diện AI cho ' + file.name + '...';
      aiOutput.style.display = 'none';

      const reader = new FileReader();
      reader.onload = function () {
        fetch('/?route=api_ai_recognize', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            audioBase64: reader.result,
            mimeType: file.type || 'audio/wav',
            fileName: file.name,
          }),
        })
          .then(function (r) { return r.json().then(function (body) { return { ok: r.ok, body: body }; }); })
          .then(function (res) {
            if (!res.ok) throw new Error(res.body.error || 'Lỗi nhận diện AI.');
            const d = res.body;
            aiStatus.className = 'alert alert-success';
            aiStatus.textContent = 'Hoàn tất phân tích âm thanh.';
            aiOutput.style.display = 'block';
            aiOutput.textContent =
              'Dự đoán: ' + (d.predictedInstrument || '') +
              ' (Họ ' + (d.predictedFamily || '') + ') · Cao độ: ' + (d.detectedPitch || '') +
              ' · Độ tin cậy: ' + (d.confidence || 0) + '% · Nhận xét: ' + (d.timbreSummary || '');
          })
          .catch(function (err) {
            aiStatus.className = 'alert alert-error';
            aiStatus.textContent = 'Có lỗi: ' + err.message;
          });
      };
      reader.readAsDataURL(file);
    });
  }
})();
