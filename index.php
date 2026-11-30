<?php
$pageTitle = 'Beranda';
require __DIR__ . '/includes/header.php';
$articles = db()->query('SELECT a.title, a.slug, a.summary, a.cover_image, a.published_at, c.name cat FROM articles a LEFT JOIN article_categories c ON c.id=a.category_id WHERE a.status="published" ORDER BY a.published_at DESC LIMIT 4')->fetchAll();
// Hanya konselor aktif; data dikelola admin (Admin > Konselor)
ensure_counselor_schema();
$counselors = db()->query('SELECT id, name, job_title, photo, description, (login_username IS NOT NULL AND password_hash IS NOT NULL) AS chat_ready, contact_email, contact_phone, schedule FROM counselors WHERE is_active=1 ORDER BY name ASC')->fetchAll();
?>
<!-- 2. HERO (selebar halaman; isi tetap di dalam container) -->
  <section class="hero-home">
    <div class="container container-inner">
    <div class="row align-items-center g-4">
      <div class="col-lg-7">
        <span class="eyebrow mb-3">Ruang Aman untuk Memahami Dirimu</span>
        <h1 class="mt-2"><span class="hero-line">Keep Mental Healthy,</span><span class="hero-line">mulai dari</span><span class="hero-line"><span class="hl-serif-yellow">Memahami diri.</span></span></h1>
        <p class="hero-sub text-secondary mt-3">Temukan ruang untuk mengenali perasaan, memahami dirimu, dan membangun kebiasaan yang lebih baik untuk kesehatan mentalmu.</p>
        <div class="d-flex flex-wrap gap-2 mt-4">
          <a class="btn btn-primary d-inline-flex align-items-center gap-2" href="<?= url(user_id() ? 'dashboard.php' : 'register.php') ?>">Mulai Sekarang <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
          <a class="btn btn-outline-primary d-inline-flex align-items-center gap-2" href="#fitur-utama"><i class="bi bi-grid-1x2" aria-hidden="true"></i> Jelajahi Layanan</a>
        </div>
        <a class="hero-trust" href="#konselor" aria-label="Konselor Terpercaya: lihat informasi konselor">
          <div class="hero-avatars" aria-hidden="true"><span class="av av-blue"><i class="bi bi-person-fill"></i></span><span class="av av-yellow"><i class="bi bi-person-fill"></i></span><span class="av av-dark"><i class="bi bi-person-fill"></i></span></div>
          <div class="hero-trust-text"><strong>Konselor Terpercaya</strong><span>Dukungan yang aman &amp; personal</span></div>
        </a>
      </div>
      <div class="col-lg-5">
        <div class="hero-visual">
          <span class="hero-spark hs1" aria-hidden="true"></span><span class="hero-spark hs2" aria-hidden="true"></span><span class="hero-spark hs3" aria-hidden="true"></span><span class="hero-spark hs4" aria-hidden="true"></span>
          <div class="hero-frame">
            <img class="hero-visual-img" src="<?= url('assets/images/hero.png') ?>" alt="Ilustrasi sesi konseling: seorang konselor mencatat sambil mendengarkan dua orang yang sedang bercerita">
          </div>
          <div class="hero-float hero-float-right"><i class="bi bi-shield-check" aria-hidden="true"></i><span>Ceritamu aman di sini</span></div>
          <div class="hero-float hero-float-left"><span class="hf-ic"><i class="bi bi-heart-fill" aria-hidden="true"></i></span><div class="hf-text"><strong>Kamu tidak sendirian</strong><small>Kami siap mendengarkan</small></div></div>
        </div>
      </div>
    </div>
    </div>
  </section>

  <!-- 3. TENTANG MINDCARE (tepat di bawah Hero): blok Pengertian + blok Tujuan, masing-masing dua kolom -->
  <section class="section anchor about-section" id="tentang" aria-labelledby="tentang-judul">
  <div class="container">

    <h2 class="about-kicker" id="tentang-judul">Tentang MindCare</h2>

    <!-- Pengertian: kutipan (kiri) + teks pengertian (kanan) -->
    <div class="row g-4 g-lg-5 align-items-stretch about-block">
      <div class="col-lg-6 d-flex align-items-center">
        <blockquote class="about-quote mb-0" aria-label="Perasaanmu valid, bahkan ketika sulit dijelaskan.">
          <span class="about-q-line">Perasaanmu valid,</span>
          <span class="about-q-line">bahkan ketika</span>
          <span class="about-q-line"><span class="hl-serif-yellow">sulit dijelaskan.</span></span>
        </blockquote>
      </div>
      <div class="col-lg-6 d-flex">
        <div class="about-body align-self-end">
          <p class="about-lead mb-3"><strong class="hl-blue">MindCare</strong> adalah website layanan <span class="hl-blue fw-semibold">kesehatan mental</span> yang ditujukan untuk <span class="hl-blue fw-semibold">remaja</span>. Website ini bertujuan membantu <span class="hl-blue fw-semibold">remaja</span> memahami dan menjaga <span class="hl-blue fw-semibold">kesehatan mental</span> melalui informasi seputar kesehatan mental remaja serta layanan yang menghubungkan pengguna dengan <span class="hl-blue fw-semibold">konselor-konselor terpercaya</span>.</p>
          <p class="small text-secondary mb-3">MindCare bukan pengganti psikolog, psikiater, atau tenaga kesehatan profesional.</p>
        </div>
      </div>
    </div>

    <!-- Tujuan: kutipan (kiri) + tujuh tujuan (kanan) -->
    <div class="row g-4 g-lg-5 align-items-stretch about-block" id="tujuan">
      <div class="col-md-5">
        <figure class="quote-card h-100 mb-0">
          <i class="bi bi-quote quote-mark" aria-hidden="true"></i>
          <blockquote class="quote-text mb-0">Setiap remaja berhak didengar, dipahami, dan mendapatkan dukungan.</blockquote>
        </figure>
      </div>
      <div class="col-md-7">
        <ol class="goal-list list-unstyled mb-0">
          <li class="goal-item"><span class="goal-no">01</span><span class="goal-title">Meningkatkan <span class="hl-blue">kesadaran kesehatan mental</span></span></li>
          <li class="goal-item"><span class="goal-no">02</span><span class="goal-title">Menyediakan <span class="hl-blue">ruang untuk bercerita</span></span></li>
          <li class="goal-item"><span class="goal-no">03</span><span class="goal-title">Membantu mengenali <span class="hl-blue">kondisi emosional</span></span></li>
          <li class="goal-item"><span class="goal-no">04</span><span class="goal-title">Memberikan <span class="hl-blue">edukasi kesehatan mental</span></span></li>
          <li class="goal-item"><span class="goal-no">05</span><span class="goal-title"><span class="hl-blue">Mengurangi stigma</span> terhadap kesehatan mental</span></li>
          <li class="goal-item"><span class="goal-no">06</span><span class="goal-title">Mempermudah <span class="hl-blue">akses terhadap dukungan</span></span></li>
        </ol>
      </div>
    </div>

    <div class="text-center about-cta">
      <a class="btn btn-outline-primary px-4" href="<?= url('about.php') ?>">Kenali MindCare</a>
    </div>
  </div>
  </section>

<div class="container">
  <!-- 4. ARTIKEL TERBARU -->
  <section class="section anchor" id="artikel-terbaru">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
      <div><h2 class="section-title fitur-title mb-0"><span class="d-block">Kenali dirimu melalui</span><span class="d-block hl-georgia hl-title-blue">Informasi yang tepat</span></h2></div>
      <a class="btn-pill" href="<?= url('articles.php') ?>">Lihat semua artikel <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
    <?php if (!$articles): ?><p class="text-secondary">Belum ada artikel.</p><?php endif; ?>
    <div class="row g-4">
      <?php foreach ($articles as $a): ?>
      <div class="col-md-6 col-lg-3"><article class="card feature-card article-card h-100">
        <div class="feature-media"><?php if ($cv = article_cover_url($a)): ?><img class="feature-img" src="<?= e($cv) ?>" alt="<?= e($a['title']) ?>" loading="lazy"><?php else: ?><div class="feature-ph"><i class="bi bi-journal-richtext" aria-hidden="true"></i></div><?php endif; ?></div>
        <div class="feature-body">
          <span class="feature-tag"><?= e($a['cat'] ?? 'Umum') ?></span>
          <h3 class="feature-name"><?= e($a['title']) ?></h3>
          <p class="feature-desc"><?= e($a['summary']) ?></p>
          <div class="mt-auto">
            <div class="feature-meta"><?= e(fmt_date($a['published_at'])) ?></div>
            <a class="feature-link stretched-link" href="<?= url('article-detail.php?slug=' . urlencode($a['slug'])) ?>">Baca Artikel <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
          </div>
        </div></article></div>
      <?php endforeach; ?>
    </div>
  </section>

</div>

  <!-- 5. LAYANAN UTAMA: TIGA FITUR MANDIRI (target menu "Cek Kondisi" di navbar) -->
  <section class="section anchor fitur-section" id="fitur-utama" aria-labelledby="fitur-judul">
  <div class="container">
    <div class="text-center mx-auto mb-5">
      <h2 class="section-title fitur-title mb-2" id="fitur-judul">Cek <span class="hl-georgia">kondisimu</span> sekarang!</h2>
      <p class="fitur-sub mb-0">Pahami perasaan, catat suasana hati, hingga tulis jurnal harian.</p>
    </div>
    <div class="row g-4 justify-content-center">
      <div class="col-md-6 col-lg-4"><article class="card feature-card cek-card ci-blue h-100">
        <div class="cek-symbol" aria-hidden="true"><span class="cek-ring"></span><i class="bi bi-clipboard2-heart"></i></div>
        <div class="feature-body">
          <span class="feature-no" aria-hidden="true">01</span>
          <h3 class="feature-name">Cek Kondisi</h3>
          <p class="feature-desc">Luangkan waktu untuk mengenali perasaan dan memahami kondisi emosionalmu melalui pertanyaan reflektif.</p>
          <div class="cek-foot"><a class="feature-link stretched-link" href="<?= url('condition-check.php') ?>">Mulai Cek Kondisi <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
        </div></article></div>
      <div class="col-md-6 col-lg-4"><article class="card feature-card cek-card ci-yellow h-100">
        <div class="cek-symbol" aria-hidden="true"><span class="cek-ring"></span><i class="bi bi-emoji-smile"></i></div>
        <div class="feature-body">
          <span class="feature-no" aria-hidden="true">02</span>
          <h3 class="feature-name">Mood Tracker</h3>
          <p class="feature-desc">Catat suasana hatimu setiap hari dan lihat kembali perjalanan emosimu dari waktu ke waktu.</p>
          <div class="cek-foot"><a class="feature-link stretched-link" href="<?= url('mood-tracker.php') ?>">Catat Mood <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
        </div></article></div>
      <div class="col-md-6 col-lg-4"><article class="card feature-card cek-card ci-green h-100">
        <div class="cek-symbol" aria-hidden="true"><span class="cek-ring"></span><i class="bi bi-journal-text"></i></div>
        <div class="feature-body">
          <span class="feature-no" aria-hidden="true">03</span>
          <h3 class="feature-name">Jurnal Harian</h3>
          <p class="feature-desc">Tuliskan pengalaman, pikiran, dan perasaanmu dalam ruang pribadi yang dapat kamu kelola sendiri.</p>
          <div class="cek-foot"><a class="feature-link stretched-link" href="<?= url('journal.php') ?>">Tulis Jurnal <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
        </div></article></div>
    </div>
  </div>
  </section>

<div class="kon-band">
<div class="container">

  <!-- 6. INFO KONSELOR (carousel horizontal; ukuran kartu = kartu artikel) -->
  <section class="section anchor" id="konselor" aria-labelledby="konselor-judul">
    <div class="kon-head-wrap">
      <div class="text-center mx-auto kon-head">
        <h2 class="section-title fitur-title mb-2" id="konselor-judul"><span class="d-block">Temukan dukungan dari</span><span class="d-block hl-georgia hl-title-yellow">Konselor terpercaya!</span></h2>
        <p class="section-sub mx-auto mb-0">Kenali Konselor untuk mendapatkan dukungan yang sesuai dengan kebutuhanmu.</p>
      </div>
    </div>

    <?php if (!$counselors): ?>
      <div class="card"><div class="card-body text-center text-secondary py-5"><i class="bi bi-people display-5"></i><p class="mt-2 mb-0">Informasi konselor akan segera tersedia.</p></div></div>
    <?php else: ?>
    <div class="kon-scroll-wrap">
    <button type="button" class="kon-nav kon-nav-l" id="kon-prev" aria-label="Geser ke kiri" hidden><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
    <button type="button" class="kon-nav kon-nav-r" id="kon-next" aria-label="Geser ke kanan" hidden><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
    <div class="scroller" id="konselor-scroll" tabindex="0" role="region" aria-label="Daftar konselor, geser ke samping untuk melihat lainnya">
      <?php foreach ($counselors as $ci => $c):
        $kv = $ci % 4;
        $chatOn = !empty($c['chat_ready']);
        $contactHref = $chatOn ? url('dashboard.php?c=' . (int)$c['id'] . '#chat') : ($c['contact_email'] ? 'mailto:' . $c['contact_email'] : ($c['contact_phone'] ? 'tel:' . preg_replace('/[^0-9+]/', '', $c['contact_phone']) : null)); ?>
      <article class="card feature-card kon-card kon-v<?= $kv ?>">
        <div class="feature-media kon-media">
          <span class="kon-no" aria-hidden="true"><?= str_pad((string)($ci+1), 2, '0', STR_PAD_LEFT) ?></span>
          <?php if ($c['photo']): ?><img class="kon-photo" src="<?= url('uploads/counselors/' . rawurlencode($c['photo'])) ?>" alt="Foto <?= e($c['name']) ?>" loading="lazy">
          <?php else: ?><div class="feature-ph kon-ph" aria-hidden="true"><i class="bi bi-person"></i></div><?php endif; ?>
        </div>
        <div class="feature-body d-flex flex-column">
          <h3 class="feature-name"><?= e($c['name']) ?></h3>
          <?php if (!empty($c['job_title'])): ?><p class="small mb-2 kon-title"><i class="bi bi-person-badge-fill kon-ic"></i> <?= e($c['job_title']) ?></p><?php endif; ?>
          <p class="small text-secondary kon-desc"><?= e(konselor_blurb($c)) ?></p>
          <?php if ($c['schedule']): ?><div class="small kon-contact">
            <div class="mb-1"><?= ltrim(kon_status_badge($c['schedule'])) ?></div>
            <div><i class="bi bi-clock kon-ic"></i> <?= e($c['schedule']) ?></div>
          </div><?php endif; ?>
          <div class="mt-auto kon-actions d-flex flex-wrap align-items-center gap-2">
            <?php if ($contactHref): ?><a class="btn btn-primary btn-sm" href="<?= e($contactHref) ?>">Hubungi</a>
              <a class="link-more small" href="<?= url('counselors.php#konselor-' . (int)$c['id']) ?>">Lihat Profil</a>
            <?php else: ?><a class="btn btn-primary btn-sm btn-profil" href="<?= url('counselors.php#konselor-' . (int)$c['id']) ?>">Lihat Profil</a><?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    </div>
    <p class="small text-secondary d-md-none mt-1 mb-1"><i class="bi bi-arrow-left-right"></i> Geser ke samping untuk melihat konselor lainnya.</p>
    <div class="kon-foot d-flex justify-content-end">
      <a class="btn-pill" href="<?= url('counselors.php') ?>">Lihat semua Konselor <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
    <?php endif; ?>
  </section>

</div>
</div>

<!-- 7. CTA: pita latar selebar halaman + kartu CTA biru tua di dalamnya -->
<div class="cta-band">
<div class="container">
  <section class="cta">
    <div class="cta-body">
      <span class="cta-kicker">Bersama MindCare, Ayo</span>
      <h2 class="mb-2"><span class="d-block">Mulai Langkah untuk</span><span class="d-block hl-georgia">Memahami Dirimu</span></h2>
      <p>Luangkan waktu untuk mengenali perasaanmu dan temukan kebiasaan sederhana yang mendukung kesejahteraan emosionalmu.</p>
      <div class="d-flex flex-wrap gap-2 mt-4 cta-actions">
        <a class="btn btn-primary btn-lg d-inline-flex align-items-center justify-content-center gap-2" href="<?= url(user_id() ? 'dashboard.php' : 'register.php') ?>">Mulai Sekarang <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        <a class="btn btn-outline-primary btn-lg d-inline-flex align-items-center justify-content-center gap-2" href="#fitur-utama"><i class="bi bi-grid-1x2" aria-hidden="true"></i> Jelajahi Layanan</a>
      </div>
    </div>
  </section>
</div>
</div>

<script>
(function(){
  const s=document.getElementById('konselor-scroll'); if(!s) return;
  const prev=document.getElementById('kon-prev'), next=document.getElementById('kon-next');
  const smooth=()=>matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth';
  const step=()=>{const c=s.querySelector('.kon-card'); return c? c.getBoundingClientRect().width+(parseFloat(getComputedStyle(s).columnGap)||16) : 300;};
  const upd=()=>{const can=s.scrollWidth>s.clientWidth+4;
    prev.hidden=!(can && s.scrollLeft>2);                                   // tampil hanya bila masih bisa digeser ke kiri
    next.hidden=!(can && s.scrollLeft+s.clientWidth<s.scrollWidth-2);};     // tampil hanya bila masih bisa digeser ke kanan
  prev.addEventListener('click',()=>s.scrollBy({left:-step(),behavior:smooth()}));
  next.addEventListener('click',()=>s.scrollBy({left:step(),behavior:smooth()}));
  s.addEventListener('scroll',upd,{passive:true}); window.addEventListener('resize',upd); upd();
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
