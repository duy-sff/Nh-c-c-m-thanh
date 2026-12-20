(function () {
  const audioEl = document.getElementById('embed-audio');
  const statusBox = document.getElementById('status-box');
  const stopBtn = document.getElementById('stop-btn');
  const fileInput = document.getElementById('embed-file');
  const analyzeBtn = document.getElementById('analyze-btn');
  const aiResultEl = document.getElementById('ai-result');
  const gridEl = document.getElementById('instrument-grid');

  let catalog = [];
  let activeSampleTitle = '';

  function setStatus(message, isError) {
    if (window.AmSacApp && typeof window.AmSacApp.setStatus === 'function') {
      window.AmSacApp.setStatus(statusBox, message, isError);
      return;
    }
    statusBox.textContent = message;
    statusBox.className = isError ? 'status error' : 'status';
  }

  function playSample(sample) {
    activeSampleTitle = sample.title;
    var summary = window.AmSacApp
      ? window.AmSacApp.formatSampleSummary(sample)
      : sample.title + ' (' + sample.instrumentName + ' · ' + sample.pitch + ')';
    setStatus('Đang phát: ' + summary, false);
    audioEl.src = sample.audioUrl;
    audioEl.play().catch(function () {
      // onerror handler reports actual load/decode errors
    });
  }

  audioEl.addEventListener('ended', function () {
    setStatus('Đã phát xong: ' + activeSampleTitle, false);
  });

  audioEl.addEventListener('error', function () {
    setStatus('Lỗi phát tệp âm thanh (audio.onerror) cho "' + (activeSampleTitle || 'mẫu') + '".', true);
  });

  stopBtn.addEventListener('click', function () {
    audioEl.pause();
    audioEl.currentTime = 0;
    setStatus('Đã dừng phát âm thanh.', false);
  });

  function renderGroups(groups) {
    gridEl.innerHTML = '';
    groups.forEach(function (group) {
      const card = document.createElement('div');
      card.className = 'inst-card';

      const name = document.createElement('p');
      name.className = 'inst-name';
      name.textContent = group.instrumentName;

      const fam = document.createElement('p');
      fam.className = 'inst-fam';
      fam.textContent = 'Họ ' + group.family + ' · ' + group.notes.length + ' nốt';

      const notesWrap = document.createElement('div');
      notesWrap.className = 'notes';

      group.notes.forEach(function (note) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'note-btn';
        btn.textContent = note.pitch;
        btn.title = 'Phát: ' + note.title;
        btn.addEventListener('click', function () {
          document.querySelectorAll('.note-btn.active').forEach(function (el) {
            el.classList.remove('active');
          });
          btn.classList.add('active');
          playSample(note);
        });
        notesWrap.appendChild(btn);
      });

      card.appendChild(name);
      card.appendChild(fam);
      card.appendChild(notesWrap);
      gridEl.appendChild(card);
    });
  }

  fetch('/api/samples')
    .then(function (r) { return r.json(); })
    .then(function (data) {
      catalog = data.samples || [];
      renderGroups(data.groups || []);
    })
    .catch(function () {
      setStatus('Không thể tải danh sách nhạc cụ từ máy chủ.', true);
    });

  analyzeBtn.addEventListener('click', function () {
    const file = fileInput.files && fileInput.files[0];
    if (!file) {
      setStatus('Vui lòng chọn một tệp âm thanh trước khi nhấn Phân tích AI.', true);
      return;
    }
    setStatus('Đang xử lý nhận diện AI cho ' + file.name + '...', false);
    aiResultEl.style.display = 'none';

    const reader = new FileReader();
    reader.onload = function () {
      fetch('/api/ai/recognize', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          audioBase64: reader.result,
          mimeType: file.type || 'audio/wav',
          fileName: file.name,
          durationSec: 4,
          catalog: catalog.map(function (s) {
            return {
              id: s.id,
              title: s.title,
              instrumentName: s.instrumentName,
              family: s.family,
              pitch: s.pitch,
              frequencyHz: s.frequencyHz,
            };
          }),
        }),
      })
        .then(function (r) { return r.json().then(function (body) { return { ok: r.ok, body: body }; }); })
        .then(function (res) {
          if (!res.ok) throw new Error(res.body.error || 'Lỗi nhận diện AI.');
          const d = res.body;
          aiResultEl.style.display = 'block';
          aiResultEl.textContent =
            'Dự đoán: ' + d.predictedInstrument + ' (Họ ' + d.predictedFamily + ') · Cao độ: ' + d.detectedPitch + ' · Độ tin cậy: ' + d.confidence + '%';
          setStatus('Hoàn tất nhận diện AI.', false);
        })
        .catch(function (err) {
          setStatus('Có lỗi: ' + err.message, true);
        });
    };
    reader.readAsDataURL(file);
  });
})();
