(function () {
  const listEl = document.getElementById('embed-list');
  const statusEl = document.getElementById('embed-status');
  const audioEl = document.getElementById('embed-audio');
  const stopBtn = document.getElementById('embed-stop');

  const escapeHtml = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[c]));

  const setStatus = (msg, isErr) => {
    if (!statusEl) return;
    statusEl.textContent = msg;
    statusEl.className = isErr ? 'alert err' : 'alert';
  };

  if (audioEl) {
    audioEl.addEventListener('error', () => {
      setStatus('Lỗi phát tệp âm thanh (audio.onerror).', true);
    });
    audioEl.addEventListener('ended', () => {
      setStatus('Đã phát xong âm mẫu.');
    });
  }

  if (stopBtn && audioEl) {
    stopBtn.addEventListener('click', () => {
      audioEl.pause();
      audioEl.currentTime = 0;
      setStatus('Đã dừng phát âm thanh.');
    });
  }

  if (listEl) {
    fetch('../index.php?route=api_samples')
      .then((r) => {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      })
      .then((data) => {
        const groups = Array.isArray(data.groups) ? data.groups : [];
        if (!groups.length) {
          setStatus('Chưa có mẫu nào được công bố.');
          return;
        }
        setStatus('Chọn một nốt nhạc để nghe trực tiếp.');
        listEl.innerHTML = groups.map((g) => (
          '<article class="inst">' +
            '<div class="inst-media">' +
              '<img src="' + escapeHtml(g.imageUrl) + '" alt="' + escapeHtml(g.instrumentName) + '" loading="lazy">' +
              '<span class="inst-badge">Họ ' + escapeHtml(g.family) + '</span>' +
            '</div>' +
            '<strong>' + escapeHtml(g.instrumentName) + '</strong>' +
            '<div class="notes">' +
              (g.notes || []).map((n) => (
                '<button type="button" class="nbtn" data-url="' + escapeHtml(n.audioUrl) + '" data-title="' + escapeHtml(n.title) + '">' +
                  '<strong>' + escapeHtml(n.pitch) + '</strong>' +
                  '<span class="mono tiny">' + escapeHtml(n.frequencyHz) + 'Hz</span>' +
                '</button>'
              )).join('') +
            '</div>' +
          '</article>'
        )).join('');

        listEl.querySelectorAll('.nbtn').forEach((btn) => {
          btn.addEventListener('click', () => {
            if (!audioEl) return;
            const title = btn.dataset.title || 'âm mẫu';
            setStatus('Đang phát: ' + title);
            audioEl.src = btn.dataset.url || '';
            audioEl.play().catch(() => {});
          });
        });
      })
      .catch((err) => {
        setStatus('Không thể tải kho âm mẫu: ' + err.message, true);
      });
  } else {
    // Cho phép nhúng vào website ngoài qua <div id="amsac-embed"></div><script src=".../embed/embed.js"></script>
    const scriptSrc = (document.currentScript && document.currentScript.src) || '';
    const embedSrc = scriptSrc ? scriptSrc.replace(/embed\.js.*$/, 'index.html') : './index.html';
    const target = document.getElementById('amsac-embed') || document.body;
    const iframe = document.createElement('iframe');
    iframe.src = embedSrc;
    iframe.title = 'Trình nhúng Âm Sắc Studio';
    iframe.style.width = '100%';
    iframe.style.minHeight = '480px';
    iframe.style.border = '1px solid #e2e8f0';
    iframe.style.borderRadius = '12px';
    iframe.setAttribute('allow', 'autoplay');
    target.appendChild(iframe);
  }
})();
