/* Samakan warna Chart.js (teks, grid, legenda) dengan tema aktif. Muat SETELAH chart.umd.js dan SEBELUM skrip pembuat grafik. */
(function () {
  function v(n) { return getComputedStyle(document.documentElement).getPropertyValue(n).trim(); }
  function defaults() {
    if (!window.Chart) return;
    Chart.defaults.color = v('--muted') || '#6B778C';
    Chart.defaults.borderColor = v('--border') || '#E2E8F0';
    Chart.defaults.plugins.legend.labels.color = v('--text') || '#253247';
  }
  defaults();
  document.addEventListener('mindcare:themechange', function () {
    defaults(); if (!window.Chart) return;
    var tick = v('--muted'), grid = v('--border'), txt = v('--text');
    Object.keys(Chart.instances).forEach(function (k) {
      var c = Chart.instances[k], o = c.config.options = c.config.options || {};
      o.color = tick; o.plugins = o.plugins || {}; o.plugins.legend = o.plugins.legend || {};
      o.plugins.legend.labels = Object.assign({}, o.plugins.legend.labels, { color: txt });
      o.scales = o.scales || {};
      Object.keys(c.scales || {}).forEach(function (id) {
        var s = o.scales[id] = o.scales[id] || {};
        s.ticks = Object.assign({}, s.ticks, { color: tick }); s.grid = Object.assign({}, s.grid, { color: grid });
      });
      c.update();
    });
  });
})();
