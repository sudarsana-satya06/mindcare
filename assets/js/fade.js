// Efek fade in saat elemen masuk layar / fade out saat keluar layar, untuk semua halaman
// (pengguna, admin, konselor). Dimuat di akhir <body>; menghormati prefers-reduced-motion.
// Pembantu grafik (tersedia di semua halaman, dipakai skrip grafik masing-masing halaman)
(function () {
  if (window.mcWhenVisible) return;
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  // jalankan fn begitu elemen (pembungkusnya) masuk layar; langsung jalan bila efek dimatikan
  window.mcWhenVisible = function (el, fn) {
    var root = document.documentElement;
    if (!root.classList.contains('js-fade') || !('IntersectionObserver' in window)) { fn(); return; }
    var host = el.parentElement || el, done = false, io, poll;
    function go() { if (done) return; done = true; io.disconnect(); clearInterval(poll); fn(); }
    io = new IntersectionObserver(function (es) { if (es[0].isIntersecting) go(); }, { threshold: 0.15 });
    io.observe(host);
    poll = setInterval(function () { // cadangan bila pengamat tidak terpicu
      var r = host.getBoundingClientRect();
      if (r.bottom > 0 && r.top < window.innerHeight * 0.92) go();
    }, 300);
  };
  // diagram batang vertikal: batang tumbuh dari bawah, berurutan dari kiri ke kanan
  window.mcBar = function (id, cfg) {
    var el = document.getElementById(id); if (!el) return;
    cfg.options = Object.assign({}, cfg.options, { animation: reduce ? false : {
      duration: 700, easing: 'easeOutCubic',
      delay: function (c) { return c.type === 'data' && c.mode === 'default' ? c.dataIndex * 160 + c.datasetIndex * 50 : 0; }
    } });
    window.mcWhenVisible(el, function () { new Chart(el, cfg); });
  };
})();

(function () {
  var root = document.documentElement;
  if (!root.classList.contains('js-fade') || window.__mcFade) return;
  window.__mcFade = true;

  // Grafik (batang & garis): terungkap dari kiri ke kanan saat masuk layar.
  // Yang diamati adalah pembungkusnya (bukan canvas yang sedang terpotong), dan ada cadangan waktu
  // agar grafik pasti tampil walau pengamat tidak terpicu.
  var canvases = document.querySelectorAll('canvas');
  Array.prototype.forEach.call(canvases, function (c) {
    if (c.getAttribute('data-chart') === 'bar') return; // diagram batang vertikal punya animasi sendiri (mcBar)
    var done = false, host = c.parentElement || c;
    function reveal() {
      if (done) return; done = true; gio.unobserve(host);
      setTimeout(function () { c.classList.add('is-drawn'); }, 120);
      setTimeout(function () { c.classList.remove('chart-reveal', 'is-drawn'); }, 2900);
    }
    var gio = new IntersectionObserver(function (es) { if (es[0].isIntersecting) reveal(); }, { threshold: 0.15 });
    c.classList.add('chart-reveal');
    gio.observe(host);
    var poll = setInterval(function () { // cadangan: cek posisi langsung bila pengamat tidak terpicu
      if (done) { clearInterval(poll); return; }
      var r = host.getBoundingClientRect();
      if (r.bottom > 0 && r.top < window.innerHeight * 0.92) { clearInterval(poll); reveal(); }
    }, 300);
  });

  // Diagram batang horizontal (.adm-rank): bilah memanjang dari kiri ke kanan, berurutan dari atas
  Array.prototype.forEach.call(document.querySelectorAll('.adm-rank'), function (r) {
    var done = false, rio, poll;
    function go() { if (done) return; done = true; rio.disconnect(); clearInterval(poll); r.classList.add('is-drawn'); }
    rio = new IntersectionObserver(function (es) { if (es[0].isIntersecting) go(); }, { threshold: 0.2 });
    rio.observe(r);
    poll = setInterval(function () { var b = r.getBoundingClientRect(); if (b.bottom > 0 && b.top < window.innerHeight * 0.92) go(); }, 300);
  });

  var main = document.querySelector('main');
  if (!main) return;

  // pembungkus: yang dipecah ke anak-anaknya agar tiap blok memudar sendiri
  var wrappers = '.art-page,.kon-page,.container,.container-fluid,.feat-page,.auth-page,.dash-page,.profile-page,.counselor-auth,.admin-main,.admin-shell,.feat-narrow,.dash-narrow,.profile-narrow';
  // tidak ikut memudar
  var skip = '.alert,.modal,.toast,.toast-container,.offcanvas,script,style,noscript,.hero-home,[data-nofade]';
  // bagian berlatar penuh: yang memudar isinya saja, bukan latarnya
  var bgSections = '.about-section,.fitur-section,.kon-band,.cta-band';
  // kartu yang muncul satu per satu dari kiri ke kanan
  var cardSel = '.article-card,.kon-card';
  var cardTargets = [];
  function hasCards(el) { return !!el.querySelector(cardSel); }

  var targets = [];
  (function walk(el) {
    Array.prototype.forEach.call(el.children, function (c) {
      if (c.matches(skip)) return;
      if (c.matches(bgSections)) {
        var inner = c.querySelector(':scope > .container');
        if (inner) { if (hasCards(inner)) walk(inner); else targets.push(inner); }
        return;
      }
      if (c.matches(cardSel)) { cardTargets.push(c); return; }
      if (c.matches(wrappers) || (c.tagName === 'SECTION' && hasCards(c))) { walk(c); return; }
      if (hasCards(c)) { // baris/daftar berisi kartu: tiap kartu memudar sendiri
        Array.prototype.forEach.call(c.querySelectorAll(cardSel), function (k) { cardTargets.push(k); });
        return;
      }
      targets.push(c);
    });
  })(main);

  // hindari target bersarang
  var set = new Set(targets);
  targets = targets.filter(function (el) {
    for (var p = el.parentElement; p && p !== main; p = p.parentElement) if (set.has(p)) return false;
    return true;
  });

  var io = new IntersectionObserver(function (es) {
    es.forEach(function (e) { e.target.classList.toggle('is-visible', e.isIntersecting); });
  }, { threshold: 0.08 });
  targets.forEach(function (el, i) {
    el.classList.add('fade-el');
    el.style.setProperty('--fd', Math.min(i, 4) * 70 + 'ms'); // jeda kecil agar muncul berurutan saat halaman dibuka
    io.observe(el);
  });

  setTimeout(function () { targets.forEach(function (el) { el.style.removeProperty('--fd'); }); }, 1600);

  // Kartu Artikel & Konselor: berurutan kiri -> kanan, masing-masing fade in dari atas ke bawah
  if (cardTargets.length) {
    var cio = new IntersectionObserver(function (es) {
      var vis = es.filter(function (e) { return e.isIntersecting; }).sort(function (a, b) {
        var ra = a.boundingClientRect, rb = b.boundingClientRect;
        return (Math.round(ra.top / 60) - Math.round(rb.top / 60)) || (ra.left - rb.left);
      });
      vis.forEach(function (e, k) {
        var el = e.target; cio.unobserve(el);
        var d = k * 200; // jeda antarkartu 0,2 detik = durasi tiap kartu (200ms), jadi muncul bergantian
        el.style.setProperty('--fd', d + 'ms');
        el.classList.add('is-visible');
        setTimeout(function () { // selesai: lepas kelas fade agar efek hover kartu normal kembali
          el.classList.remove('fade-el', 'fade-x', 'is-visible'); el.style.removeProperty('--fd');
        }, d + 400);
      });
    }, { threshold: 0.12 });
    cardTargets.forEach(function (el) { el.classList.add('fade-el', 'fade-x'); cio.observe(el); });
  }

  // fade out saat berpindah halaman
  document.addEventListener('click', function (ev) {
    if (ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
    var a = ev.target.closest && ev.target.closest('a[href]');
    if (!a || a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-bs-toggle') || a.hasAttribute('data-no-leave')) return;
    var u; try { u = new URL(a.href, location.href); } catch (e) { return; }
    if (u.origin !== location.origin || !/^https?:$/.test(u.protocol)) return;
    if (u.pathname === location.pathname && u.search === location.search && u.hash) return; // tautan #anchor di halaman yang sama
    ev.preventDefault();
    root.classList.add('is-leaving');
    setTimeout(function () { location.href = a.href; }, 220);
  });
  window.addEventListener('pageshow', function (e) { if (e.persisted) root.classList.remove('is-leaving'); });
})();
