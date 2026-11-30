<?php
// Komponen bersama halaman fitur (Cek Kondisi, Mood Tracker, Jurnal Harian):
// kepala halaman + tombol kembali, dan pilihan dua fitur lain di bagian bawah.
require_once __DIR__ . '/helpers.php';

function feature_defs(): array {
    return [
        'cek'    => ['theme' => 'blue',   'icon' => 'clipboard2-heart', 'name' => 'Cek Kondisi',  'file' => 'condition-check.php', 'cta' => 'Mulai Cek Kondisi',
                     'desc' => 'Kenali perasaan dan kondisi emosionalmu lewat pertanyaan reflektif.'],
        'mood'   => ['theme' => 'yellow', 'icon' => 'emoji-smile',      'name' => 'Mood Tracker', 'file' => 'mood-tracker.php',    'cta' => 'Catat Mood',
                     'desc' => 'Catat suasana hatimu setiap hari dan lihat polanya dari waktu ke waktu.'],
        'jurnal' => ['theme' => 'green',  'icon' => 'journal-text',     'name' => 'Jurnal Harian','file' => 'journal.php',         'cta' => 'Tulis Jurnal',
                     'desc' => 'Tuangkan pikiran dan perasaanmu di ruang pribadi yang aman.'],
    ];
}

// Kepala halaman: judul di kiri, tombol Kembali di pojok kanan (sejajar dengan judul).
function feature_head(string $key, string $title, string $sub, ?string $backHref = null, string $backLabel = 'Kembali ke Beranda'): void {
    $d = feature_defs()[$key]; $backHref = $backHref ?? url('index.php#fitur-utama'); ?>
<div class="feat-head feat-<?= e($d['theme']) ?>">
  <div class="feat-head-main">
    <span class="feat-ic" aria-hidden="true"><i class="bi bi-<?= e($d['icon']) ?>"></i></span>
    <div class="feat-head-text">
      <h1 class="feat-title"><?= e($title) ?></h1>
      <p class="feat-sub"><?= e($sub) ?></p>
    </div>
  </div>
  <a class="btn btn-outline-primary btn-sm feat-back" href="<?= e($backHref) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> <?= e($backLabel) ?></a>
</div>
<?php }

// Pilihan dua fitur lain, diletakkan di bagian bawah halaman sebelum footer.
function feature_switch(string $current): void {
    $defs = feature_defs(); ?>
<section class="feat-more" aria-labelledby="feat-more-title">
  <div class="feat-more-head">
    <h2 class="feat-more-title" id="feat-more-title">Coba fitur lainnya</h2>
    <p class="feat-more-sub">Lanjutkan merawat dirimu dengan fitur MindCare yang lain.</p>
  </div>
  <div class="row g-3">
    <?php foreach ($defs as $k => $d): if ($k === $current) continue; ?>
    <div class="col-md-6">
      <a class="feat-opt feat-<?= e($d['theme']) ?>" href="<?= url($d['file']) ?>">
        <span class="feat-opt-ic" aria-hidden="true"><i class="bi bi-<?= e($d['icon']) ?>"></i></span>
        <span class="feat-opt-body"><strong><?= e($d['name']) ?></strong><small><?= e($d['desc']) ?></small></span>
        <span class="feat-opt-go"><?= e($d['cta']) ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
      </a>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php }
