<?php
require_once __DIR__ . '/includes/helpers.php';
$slug = $_GET['slug'] ?? '';
$s = db()->prepare('SELECT a.*, c.name cat, u.full_name author FROM articles a
  LEFT JOIN article_categories c ON c.id=a.category_id LEFT JOIN users u ON u.id=a.author_id
  WHERE a.slug=? AND a.status="published"');
$s->execute([$slug]); $a = $s->fetch();
if (!$a) { http_response_code(404); $pageTitle = 'Tidak ditemukan'; require __DIR__ . '/includes/header.php';
  echo '<div class="container text-center py-5"><h1 class="h4">Artikel tidak ditemukan</h1><a class="btn btn-primary rounded-pill mt-2" href="' . url('articles.php') . '">Kembali ke artikel</a></div>';
  require __DIR__ . '/includes/footer.php'; exit; }

// hitung pembaca (hanya sekali per sesi per artikel) tanpa menyimpan identitas
if (empty($_SESSION['read'][$a['id']])) {
    $_SESSION['read'][$a['id']] = true;
    db()->prepare('UPDATE articles SET view_count = view_count + 1 WHERE id=?')->execute([$a['id']]);
    log_activity(user_id(), 'article_view');
}
$rel = db()->prepare('SELECT title, slug, summary FROM articles WHERE status="published" AND category_id <=> ? AND id<>? ORDER BY published_at DESC LIMIT 3');
$rel->execute([$a['category_id'], $a['id']]); $related = $rel->fetchAll();

// Pecah konten menjadi paragraf; blok terakhir berawalan "Sumber:" ditampilkan sebagai kotak sumber
$blocks = preg_split('/\R{2,}/', trim((string)$a['content'])) ?: [];
$source = null;
if ($blocks && preg_match('/^Sumber[^:]*:\s*(.+)$/is', end($blocks), $m)) {
    array_pop($blocks);
    $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $m[1]))));
    $srcUrl = ''; $srcName = [];
    foreach ($lines as $l) { if (preg_match('#^https?://\S+$#i', $l)) $srcUrl = $l; else $srcName[] = $l; }
    $source = ['name' => implode(' ', $srcName), 'url' => $srcUrl];
}
$readMin = max(1, (int)ceil(str_word_count(strip_tags((string)$a['content'])) / 200));

$pageTitle = $a['title']; require __DIR__ . '/includes/header.php';
?>
<div class="container mt-4" style="max-width:820px">
  <a href="<?= url('articles.php') ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Artikel</a>
  <span class="badge bg-warning-subtle text-dark ms-2"><?= e($a['cat'] ?? 'Umum') ?></span>
  <h1 class="fw-bold mt-2"><?= e($a['title']) ?></h1>
  <p class="text-secondary small"><?= e($a['author'] ?? 'Tim MindCare') ?> · <?= e(fmt_date($a['published_at'])) ?> · <?= $readMin ?> menit baca</p>
  <?php if (!empty($a['summary'])): ?><p class="lead fs-6 text-secondary"><?= e($a['summary']) ?></p><?php endif; ?>
  <?php if ($cv = article_cover_url($a)): ?><img src="<?= e($cv) ?>" class="img-fluid rounded-4 mb-3 w-100" alt="<?= e($a['title']) ?>"><?php endif; ?>
  <article class="card"><div class="card-body p-4" style="line-height:1.8">
    <?php foreach ($blocks as $b): ?><p class="mb-3"><?= nl2br(e(trim($b))) ?></p><?php endforeach; ?>
    <?php if ($source): ?>
    <div class="border-top pt-3 mt-4 small text-secondary">
      <i class="bi bi-book" aria-hidden="true"></i> <strong>Sumber:</strong> <?= e($source['name']) ?>
      <?php if ($source['url']): ?><br><a href="<?= e($source['url']) ?>" target="_blank" rel="noopener noreferrer" class="text-break">Baca artikel sumber <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a><?php endif; ?>
    </div>
    <?php endif; ?>
  </div></article>
  <div class="alert alert-warning small mt-3">Artikel ini bersifat edukasi dan bukan pengganti saran profesional. Jika kamu merasa membutuhkan bantuan, hubungi <a href="<?= url('counselors.php') ?>">konselor</a> atau tenaga kesehatan.</div>

  <?php if ($related): ?>
  <h2 class="h5 fw-bold mt-4">Artikel Terkait</h2>
  <div class="row g-3"><?php foreach ($related as $r): ?>
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
      <h3 class="h6 fw-bold"><a class="text-decoration-none text-reset" href="<?= url('article-detail.php?slug=' . urlencode($r['slug'])) ?>"><?= e($r['title']) ?></a></h3>
      <p class="small text-secondary mb-0"><?= e($r['summary']) ?></p></div></div></div>
  <?php endforeach; ?></div><?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
