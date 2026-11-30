<?php
require_once __DIR__ . '/../includes/admin_layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $id = (int)($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') db()->prepare('DELETE FROM contact_messages WHERE id=?')->execute([$id]);
    else db()->prepare('UPDATE contact_messages SET is_read = 1 - is_read WHERE id=?')->execute([$id]);
    redirect('admin/messages.php');
}
$page = max(1, (int)($_GET['page'] ?? 1)); $per = 10;
$pages = max(1, (int)ceil((int)db()->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn() / $per));
$rows = db()->query('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per))->fetchAll();
admin_header('Pesan', 'messages');
?>
<div class="adm-head">
  <div class="adm-head-main"><span class="adm-head-ic" aria-hidden="true"><i class="bi bi-envelope"></i></span><h1 class="adm-title">Pesan dari Pengunjung</h1></div>
</div>
<?php if (!$rows): ?><div class="text-center text-secondary py-5"><i class="bi bi-envelope display-4"></i><p class="mt-2">Belum ada pesan.</p></div><?php endif; ?>
<?php foreach ($rows as $r): ?><div class="card mb-2 <?= $r['is_read'] ? '' : 'border-primary' ?>"><div class="card-body">
  <div class="d-flex justify-content-between flex-wrap"><strong><?= e($r['name']) ?> <small class="text-secondary">&lt;<?= e($r['email']) ?>&gt;</small></strong><small class="text-secondary"><?= e($r['created_at']) ?></small></div>
  <p class="my-2"><?= nl2br(e($r['message'])) ?></p>
  <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-primary"><?= $r['is_read'] ? 'Tandai belum dibaca' : 'Tandai dibaca' ?></button></form>
  <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#del" data-id="<?= (int)$r['id'] ?>">Hapus</button></div></div><?php endforeach; ?>
<?php pager($page, $pages); delete_modal(); admin_footer();
