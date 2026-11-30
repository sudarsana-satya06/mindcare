<?php
require_once __DIR__ . '/../includes/admin_layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($act === 'delete') {
        $o = db()->prepare('SELECT cover_image FROM articles WHERE id=?'); $o->execute([$id]); delete_upload($o->fetchColumn() ?: null, 'articles');
        db()->prepare('DELETE FROM articles WHERE id=?')->execute([$id]); flash('success', 'Artikel dihapus.'); redirect('admin/articles.php');
    }
    $title = trim($_POST['title'] ?? ''); $summary = trim($_POST['summary'] ?? ''); $content = trim($_POST['content'] ?? '');
    $cat = (int)($_POST['category_id'] ?? 0) ?: null; $status = ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft';
    $slug = slugify(trim($_POST['slug'] ?? '') ?: $title); $err = [];
    // Project sekolah: isian bebas. Judul wajib; ringkasan dibuat otomatis jika kosong; slug dibuat unik otomatis.
    $title = mb_substr($title, 0, 200);
    if ($title === '') $err[] = 'Judul wajib diisi.';
    if ($summary === '') $summary = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($content))), 0, 297);
    if ($summary === '') $summary = $title;
    $summary = mb_substr($summary, 0, 300);
    $slug = $slug !== '' ? $slug : 'artikel';
    $base = $slug; $n = 2; $dup = db()->prepare('SELECT 1 FROM articles WHERE slug=? AND id<>?');
    while (true) { $dup->execute([$slug, $id]); if (!$dup->fetch()) break; $slug = $base . '-' . $n++; }
    [$cover, $cerr] = upload_image('cover', 'articles'); if ($cerr) $err[] = $cerr;
    if ($err) { flash('danger', implode(' ', $err)); redirect('admin/articles.php?' . ($id ? "edit=$id" : 'new=1')); }
    if ($act === 'update') {
        if ($cover) { $o = db()->prepare('SELECT cover_image FROM articles WHERE id=?'); $o->execute([$id]); delete_upload($o->fetchColumn() ?: null, 'articles'); db()->prepare('UPDATE articles SET cover_image=? WHERE id=?')->execute([$cover, $id]); }
        db()->prepare('UPDATE articles SET title=?, slug=?, summary=?, content=?, category_id=?, status=?, published_at = IF(?="published", COALESCE(published_at, NOW()), published_at) WHERE id=?')
            ->execute([$title, $slug, $summary, $content, $cat, $status, $status, $id]);
        flash('success', $status === 'published' ? 'Artikel dipublikasikan.' : 'Artikel disimpan sebagai draft.');
    } else {
        db()->prepare('INSERT INTO articles (title, slug, summary, content, category_id, author_id, cover_image, status, published_at) VALUES (?,?,?,?,?,?,?,?, IF(?="published", NOW(), NULL))')
            ->execute([$title, $slug, $summary, $content, $cat, admin_id(), $cover, $status, $status]);
        flash('success', $status === 'published' ? 'Artikel dipublikasikan.' : 'Artikel disimpan sebagai draft.');
    }
    redirect('admin/articles.php');
}
$cats = db()->query('SELECT id, name FROM article_categories ORDER BY name')->fetchAll();
$one = null; $mode = 'list';
foreach (['edit', 'preview'] as $m) if (isset($_GET[$m])) { $s = db()->prepare('SELECT * FROM articles WHERE id=?'); $s->execute([(int)$_GET[$m]]); $one = $s->fetch() ?: null; $mode = $one ? $m : 'list'; }
if (isset($_GET['new'])) $mode = 'edit';
admin_header('Artikel', 'articles');

if ($mode === 'preview'): ?>
  <a href="<?= url('admin/articles.php') ?>" class="small text-decoration-none">← Kembali</a> <span class="badge bg-<?= $one['status'] === 'published' ? 'success' : 'secondary' ?>"><?= e($one['status']) ?></span>
  <div class="card mt-2" style="max-width:820px"><div class="card-body p-4"><h1 class="h3 fw-bold"><?= e($one['title']) ?></h1>
    <?php if ($one['cover_image']): ?><img class="img-fluid rounded-4 mb-3" src="<?= url('uploads/articles/' . rawurlencode($one['cover_image'])) ?>" alt=""><?php endif; ?>
    <div style="line-height:1.8"><?= nl2br(e($one['content'])) ?></div></div></div>
<?php elseif ($mode === 'edit'): $v = fn($k) => e($one[$k] ?? ''); ?>
  <div class="adm-head">
  <div class="adm-head-main"><span class="adm-head-ic" aria-hidden="true"><i class="bi bi-<?= $one ? 'pencil-square' : 'plus-circle' ?>"></i></span><h1 class="adm-title"><?= $one ? 'Edit' : 'Tambah' ?> Artikel</h1></div>
</div>
  <div class="card"><div class="card-body"><form method="post" enctype="multipart/form-data" class="row g-3"><?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $one ? 'update' : 'create' ?>"><?php if ($one): ?><input type="hidden" name="id" value="<?= (int)$one['id'] ?>"><?php endif; ?>
    <div class="col-md-8"><label class="form-label">Judul *</label><input class="form-control" name="title" value="<?= $v('title') ?>" required></div>
    <div class="col-md-4"><label class="form-label">Kategori</label><select class="form-select" name="category_id"><option value="0">—</option>
      <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= ($one['category_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-6"><label class="form-label">Slug <small class="text-secondary">(kosongkan = otomatis dari judul)</small></label><input class="form-control" name="slug" value="<?= $v('slug') ?>"></div>
    <div class="col-md-6"><label class="form-label">Gambar sampul (JPG/PNG/WebP, maks. 2 MB)</label><input class="form-control" type="file" name="cover" accept="image/jpeg,image/png,image/webp"></div>
    <div class="col-12"><label class="form-label">Ringkasan <small class="text-secondary">(opsional, maks. 300; kosong = dibuat otomatis)</small></label><textarea class="form-control" name="summary" rows="2" maxlength="300"><?= $v('summary') ?></textarea></div>
    <div class="col-12"><label class="form-label">Isi artikel</label><textarea class="form-control" name="content" rows="12"><?= $v('content') ?></textarea></div>
    <div class="col-12 d-flex gap-2 flex-wrap"><button class="btn btn-outline-primary rounded-pill px-4" name="status" value="draft">Simpan draft</button>
      <button class="btn btn-primary rounded-pill px-4" name="status" value="published">Publikasikan</button><a class="btn btn-link" href="<?= url('admin/articles.php') ?>">Batal</a></div>
  </form></div></div>
<?php else:
  $q = trim($_GET['q'] ?? ''); $cat = (int)($_GET['cat'] ?? 0); $page = max(1, (int)($_GET['page'] ?? 1)); $per = 10; $w = '1=1'; $p = [];
  if ($q !== '') { $w .= ' AND a.title LIKE ?'; $p[] = "%$q%"; } if ($cat) { $w .= ' AND a.category_id=?'; $p[] = $cat; }
  $s = db()->prepare("SELECT COUNT(*) FROM articles a WHERE $w"); $s->execute($p); $pages = max(1, (int)ceil($s->fetchColumn() / $per));
  $s = db()->prepare("SELECT a.id, a.title, a.status, a.published_at, a.view_count, c.name cat FROM articles a LEFT JOIN article_categories c ON c.id=a.category_id WHERE $w ORDER BY a.created_at DESC LIMIT $per OFFSET " . (($page - 1) * $per)); $s->execute($p); $rows = $s->fetchAll(); ?>
  <div class="adm-head">
  <div class="adm-head-main"><span class="adm-head-ic" aria-hidden="true"><i class="bi bi-journal-richtext"></i></span><h1 class="adm-title">Manajemen Artikel</h1></div>
  <a class="btn btn-primary rounded-pill" href="?new=1"><i class="bi bi-plus-lg"></i> Tambah</a>
</div>
  <form class="row g-2 mb-3" method="get"><div class="col-md-6"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari judul..."></div>
    <div class="col-md-4"><select class="form-select" name="cat"><option value="0">Semua kategori</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div></form>
  <div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Judul</th><th>Kategori</th><th>Status</th><th>Dibaca</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= e($r['cat'] ?? '-') ?></td>
    <td><span class="badge bg-<?= $r['status'] === 'published' ? 'success' : 'secondary' ?>"><?= $r['status'] === 'published' ? 'Terbit' : 'Draft' ?></span></td><td><?= (int)$r['view_count'] ?></td>
    <td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="?preview=<?= (int)$r['id'] ?>" title="Pratinjau"><i class="bi bi-eye"></i></a>
      <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$r['id'] ?>"><i class="bi bi-pencil"></i></a>
      <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#del" data-id="<?= (int)$r['id'] ?>"><i class="bi bi-trash"></i></button></td></tr>
  <?php endforeach; if (!$rows) echo '<tr><td colspan="5" class="text-center text-secondary py-4">Belum ada artikel.</td></tr>'; ?></tbody></table></div></div>
  <?php pager($page, $pages, ['q' => $q, 'cat' => $cat ?: null]); delete_modal();
endif; admin_footer();
