(function () {
  const audio = document.getElementById('embed-audio');
  const statusEl = document.getElementById('embed-status');
  const grid = document.getElementById('embed-groups');
  const stopBtn = document.getElementById('embed-stop');

  stopBtn.addEventListener('click', function () {
    audio.pause();
    audio.currentTime = 0;
    statusEl.textContent = 'Đã dừng phát âm thanh.';
  });

  fetch('/?route=api_samples')
    .then(function (r) { return r.json(); })
    .then(function (data) {
      (data.groups || []).forEach(function (g) {
        const card = document.createElement('div');
        card.className = 'inst-card';
        const title = document.createElement('strong');
        title.textContent = g.instrumentName + ' (' + g.family + ')';
        const pills = document.createElement('div');
        pills.className = 'note-pills';
        (g.notes || []).forEach(function (n) {
          const b = document.createElement('button');
          b.type = 'button';
          b.className = 'note-btn';
          b.textContent = n.pitch;
          b.addEventListener('click', function () {
            audio.src = n.audioUrl;
            statusEl.textContent = 'Đang phát: ' + n.title;
            audio.play().catch(function () {});
          });
          pills.appendChild(b);
        });
        card.appendChild(title);
        card.appendChild(pills);
        grid.appendChild(card);
      });
    })
    .catch(function () {
      statusEl.className = 'alert alert-error';
      statusEl.textContent = 'Không thể tải danh sách mẫu từ máy chủ PHP.';
    });
})();
