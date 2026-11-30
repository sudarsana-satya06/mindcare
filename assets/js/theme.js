/* MindCare — pergantian tema terang/gelap. Hanya menyimpan preferensi tema di localStorage. */
(function () {
  var KEY = 'mindcare-theme', root = document.documentElement;
  function stored() { try { return localStorage.getItem(KEY); } catch (e) { return null; } }
  function current() { return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light'; }
  function sync() {
    var dark = current() === 'dark', label = dark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap';
    document.querySelectorAll('[data-theme-toggle]').forEach(function (b) { b.setAttribute('aria-label', label); b.title = label; });
  }
  function apply(t, persist) {
    root.setAttribute('data-theme', t); root.setAttribute('data-bs-theme', t);
    if (persist) { try { localStorage.setItem(KEY, t); } catch (e) { /* abaikan jika storage diblokir */ } }
    sync();
    document.dispatchEvent(new CustomEvent('mindcare:themechange', { detail: { theme: t } }));
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-theme-toggle]'); if (!b) return;
    root.classList.add('theme-anim');                       // transisi halus hanya saat berganti tema
    apply(current() === 'dark' ? 'light' : 'dark', true);
    setTimeout(function () { root.classList.remove('theme-anim'); }, 400);
  });
  if (window.matchMedia) {                                  // ikuti sistem selama pengguna belum memilih manual
    var mq = matchMedia('(prefers-color-scheme: dark)');
    var h = function (e) { if (!stored()) apply(e.matches ? 'dark' : 'light', false); };
    if (mq.addEventListener) mq.addEventListener('change', h); else if (mq.addListener) mq.addListener(h);
  }
  window.addEventListener('storage', function (e) { if (e.key === KEY && (e.newValue === 'dark' || e.newValue === 'light')) apply(e.newValue, false); });
  sync(); document.addEventListener('DOMContentLoaded', sync);
})();
