<?php
$pageTitle = 'Artikel';
require_once __DIR__ . '/includes/helpers.php';

$q = trim($_GET['q'] ?? ''); $cat = (int)($_GET['cat'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1)); $per = 6; $off = ($page - 1) * $per;

// Pencarian judul: tiap kata kunci dicocokkan sebagian (huruf besar/kecil & tanda baca diabaikan).
// Semua kata harus ada di judul; bila tidak ada hasil, tampilkan artikel yang memuat salah satu kata.
$words = [];
if ($q !== '') {
    $clean = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $q);
    $words = array_slice(array_values(array_unique(array_filter(preg_split('/\s+/u', trim($clean)), fn($w) => $w !== ''))), 0, 8);
}
$like = fn($w) => '%' . $w . '%'; // kata sudah dibersihkan: hanya huruf & angka
$catSql = ''; $catP = [];
if ($cat > 0) { $catSql = ' AND a.category_id = ?'; $catP[] = $cat; }
$build = function (string $glue) use ($words, $like, $catSql, $catP) {
    $w = 'a.status="published"' . $catSql; $p = $catP;
    if ($words) { $w .= ' AND (' . implode($glue, array_fill(0, count($words), 'a.title LIKE ?')) . ')'; foreach ($words as $x) $p[] = $like($x); }
    return [$w, $p];
};
[$where, $p] = $build(' AND ');
if ($words && count($words) > 1) {
    $chk = db()->prepare("SELECT COUNT(*) FROM articles a WHERE $where"); $chk->execute($p);
    if ((int)$chk->fetchColumn() === 0) [$where, $p] = $build(' OR ');
}

$s = db()->prepare("SELECT COUNT(*) FROM articles a WHERE $where"); $s->execute($p);
$total = (int)$s->fetchColumn(); $pages = max(1, (int)ceil($total / $per));

$s = db()->prepare("SELECT a.title, a.slug, a.summary, a.cover_image, a.published_at, c.name cat, u.full_name author
  FROM articles a LEFT JOIN article_categories c ON c.id=a.category_id LEFT JOIN users u ON u.id=a.author_id
  WHERE $where ORDER BY a.published_at DESC LIMIT $per OFFSET $off");
$s->execute($p); $articles = $s->fetchAll();
$cats = db()->query('SELECT id, name FROM article_categories ORDER BY name')->fetchAll();
$qs = fn($extra) => '?' . http_build_query(array_filter(array_merge(['q' => $q, 'cat' => $cat ?: null], $extra)));

require __DIR__ . '/includes/header.php';
?>
<div class="art-page">
<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-2">
    <h1 class="h3 fw-bold mb-0">Artikel Kesehatan Mental</h1>
    <a class="btn btn-outline-primary btn-sm" href="<?= url('index.php#artikel-terbaru') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Beranda</a>
  </div>
  <p class="text-secondary">Bacaan edukatif yang mudah dipahami dan tidak menghakimi.</p>
  <form class="row g-2 mb-4" method="get">
    <div class="col-md-6"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari berdasarkan judul..." aria-label="Cari artikel"></div>
    <div class="col-md-4"><select class="form-select rounded-3" name="cat" aria-label="Kategori">
      <option value="0">Semua kategori</option>
      <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-2"><button class="btn btn-primary rounded-pill cari-btn">Cari</button></div>
  </form>

  <?php if (!$articles): ?>
    <div class="text-center text-secondary py-5"><i class="bi bi-journal-x display-4"></i><p class="mt-2">Belum ada artikel yang cocok.</p></div>
  <?php endif; ?>
  <div class="row g-4">
    <?php foreach ($articles as $a): ?>
    <div class="col-md-6 col-lg-4"><article class="card feature-card article-card h-100">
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

  <?php if ($pages > 1): ?>
  <nav class="mt-4" aria-label="Halaman"><ul class="pagination justify-content-center">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
      <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="<?= e($qs(['page' => $i])) ?>"><?= $i ?></a></li>
    <?php endfor; ?></ul></nav>
  <?php endif; ?>
</div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
