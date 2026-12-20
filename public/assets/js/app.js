/**
 * Shared client helper for standalone public pages & embed widget (public/assets/js/app.js).
 */
window.AmSacApp = {
  setStatus: function (el, message, isError) {
    if (!el) return;
    el.textContent = message;
    el.className = isError ? 'status error' : 'status';
  },

  formatSampleSummary: function (sample) {
    return sample.title + ' (' + sample.instrumentName + ' · ' + sample.pitch + ')';
  },
};
