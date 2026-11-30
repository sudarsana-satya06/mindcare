<?php
$pageTitle = 'Jurnal Harian';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/feature_page.php';
require_user(); $uid = user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($act === 'delete') {
        db()->prepare('DELETE FROM journals WHERE id=? AND user_id=?')->execute([$id, $uid]);
        flash('success', 'Jurnal dihapus.'); redirect('journal.php');
    }
    $title = trim($_POST['title'] ?? ''); $content = trim($_POST['content'] ?? '');
    if ($title === '' || mb_strlen($title) > 150 || $content === '' || mb_strlen($content) > 20000) {
        flash('danger', 'Judul wajib diisi (maks. 150 karakter) dan isi jurnal tidak boleh kosong.'); redirect('journal.php?new=1');
    }
    if ($act === 'update') {
        db()->prepare('UPDATE journals SET title=?, content=? WHERE id=? AND user_id=?')->execute([$title, $content, $id, $uid]);
        flash('success', 'Jurnal diperbarui.'); redirect('journal.php?view=' . $id);
    }
    db()->prepare('INSERT INTO journals (user_id, title, content) VALUES (?,?,?)')->execute([$uid, $title, $content]);
    $newId = (int)db()->lastInsertId(); log_activity($uid, 'journal_create');
    flash('success', 'Jurnal tersimpan.'); redirect('journal.php?view=' . $newId);
}

$one = null;
foreach (['view', 'edit'] as $m) if (isset($_GET[$m])) {
    $s = db()->prepare('SELECT * FROM journals WHERE id=? AND user_id=?'); $s->execute([(int)$_GET[$m], $uid]); $one = $s->fetch();
    if (!$one) { flash('warning', 'Jurnal tidak ditemukan.'); redirect('journal.php'); }
}
$mode = isset($_GET['view']) ? 'view' : (isset($_GET['edit']) ? 'form' : (isset($_GET['new']) ? 'form' : 'list'));

$q = trim($_GET['q'] ?? ''); $page = max(1, (int)($_GET['page'] ?? 1)); $per = 10;
if ($mode === 'list') {
    $w = 'user_id=?'; $p = [$uid];
    if ($q !== '') { $w .= ' AND (title LIKE ? OR content LIKE ?)'; $p[] = "%$q%"; $p[] = "%$q%"; }
    $s = db()->prepare("SELECT COUNT(*) FROM journals WHERE $w"); $s->execute($p); $total = (int)$s->fetchColumn(); $pages = max(1, (int)ceil($total / $per));
    $s = db()->prepare("SELECT id, title, created_at, LEFT(content, 140) preview FROM journals WHERE $w ORDER BY created_at DESC LIMIT $per OFFSET " . (($page - 1) * $per));
    $s->execute($p); $rows = $s->fetchAll();
}
require __DIR__ . '/includes/header.php';
$listUrl = url('journal.php');
?>
<div class="feat-page feat-green">
<div class="container feat-narrow mt-4">
<?php
if ($mode === 'list')      feature_head('jurnal', 'Jurnal Harian', 'Tempat untuk menuangkan pikiran dan perasaanmu dengan bebas.');
elseif ($mode === 'view')  feature_head('jurnal', 'Jurnal Harian', 'Catatan pribadimu.', $listUrl, 'Semua jurnal');
else                       feature_head('jurnal', $one ? 'Edit Jurnal' : 'Jurnal Baru', 'Tulis apa pun yang sedang kamu rasakan, tanpa takut dihakimi.', $one ? url('journal.php?view=' . (int)$one['id']) : $listUrl, 'Kembali');
?>
<?php if ($mode === 'list'): ?>
  <div class="jr-toolbar">
    <form class="jr-search" method="get" role="search"><i class="bi bi-search" aria-hidden="true"></i>
      <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari jurnal..." aria-label="Cari jurnal"><button class="btn btn-outline-primary">Cari</button></form>
    <a class="btn btn-primary rounded-pill jr-new" href="?new=1"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tulis jurnal</a>
  </div>
  <?php if (!$rows): ?><div class="jr-empty"><span class="jr-empty-ic"><i class="bi bi-journal-text" aria-hidden="true"></i></span><p class="mb-3"><?= $q ? 'Tidak ada jurnal yang cocok.' : 'Belum ada jurnal. Mulai tulis perasaanmu hari ini.' ?></p>
    <?php if (!$q): ?><a class="btn btn-primary btn-sm rounded-pill" href="?new=1"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tulis jurnal pertamamu</a><?php endif; ?></div><?php endif; ?>
  <div class="jr-list"><?php foreach ($rows as $r): ?>
    <a class="jr-item" href="?view=<?= (int)$r['id'] ?>">
      <span class="jr-item-ic" aria-hidden="true"><i class="bi bi-journal-text"></i></span>
      <span class="jr-item-body"><span class="jr-item-top"><strong><?= e($r['title']) ?></strong><time class="jr-item-date"><?= e(fmt_date($r['created_at'])) ?></time></span>
        <span class="jr-item-prev"><?= e($r['preview']) ?>…</span></span>
      <i class="bi bi-chevron-right jr-item-go" aria-hidden="true"></i></a><?php endforeach; ?></div>
  <?php if ($pages > 1): ?><ul class="pagination justify-content-center mt-4"><?php for ($i = 1; $i <= $pages; $i++): ?>
    <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="?<?= e(http_build_query(['q' => $q ?: null, 'page' => $i])) ?>"><?= $i ?></a></li><?php endfor; ?></ul><?php endif; ?>

<?php elseif ($mode === 'view'): ?>
  <div class="card jr-read"><div class="card-body p-4 p-md-5">
    <time class="jr-read-date"><i class="bi bi-calendar3" aria-hidden="true"></i> <?= e(fmt_date($one['created_at'])) ?></time>
    <h2 class="jr-read-title"><?= e($one['title']) ?></h2>
    <div class="jr-read-body"><?= nl2br(e($one['content'])) ?></div>
    <div class="jr-read-actions"><a class="btn btn-outline-primary rounded-pill" href="?edit=<?= (int)$one['id'] ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
    <button class="btn btn-outline-danger rounded-pill" data-bs-toggle="modal" data-bs-target="#del"><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button></div></div></div>
  <div class="modal fade" id="del" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content"><?= csrf_field() ?>
    <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$one['id'] ?>">
    <div class="modal-body p-4"><h5>Hapus jurnal ini?</h5><p class="text-secondary mb-0">Tindakan ini tidak dapat dibatalkan.</p></div>
    <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Hapus</button></div></form></div></div>

<?php else: ?>
  <div class="card jr-form"><div class="card-body p-4 p-md-5"><form method="post"><?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $one ? 'update' : 'create' ?>"><?php if ($one): ?><input type="hidden" name="id" value="<?= (int)$one['id'] ?>"><?php endif; ?>
    <div class="mb-3"><label class="form-label" for="t">Judul</label><input class="form-control" id="t" name="title" maxlength="150" value="<?= e($one['title'] ?? '') ?>" placeholder="Beri judul untuk jurnalmu" required></div>
    <div class="mb-4"><label class="form-label" for="c">Isi jurnal</label><textarea class="form-control" id="c" name="content" rows="10" placeholder="Tulis apa pun yang kamu rasakan hari ini..." required><?= e($one['content'] ?? '') ?></textarea></div>
    <button class="btn btn-primary rounded-pill px-4"><i class="bi bi-check2" aria-hidden="true"></i> Simpan</button> <a class="btn btn-link" href="<?= $one ? url('journal.php?view=' . (int)$one['id']) : $listUrl ?>">Batal</a></form></div></div>
<?php endif; ?>
<div class="feat-note feat-note-info feat-note-bottom" role="note"><i class="bi bi-lock" aria-hidden="true"></i><span>Jurnal ini adalah catatan pribadimu. Hanya kamu yang dapat membacanya; admin tidak melihat isinya.</span></div>
<?php feature_switch('jurnal'); ?>
</div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
