<?php
require_once __DIR__ . '/helpers.php';
require_admin();
$st = db()->prepare('SELECT id, full_name FROM users WHERE id=? AND role="admin" AND is_active=1');
$st->execute([admin_id()]); $adm = $st->fetch();
if (!$adm) { destroy_session(); session_start(); redirect('admin/login.php'); }

function slugify(string $s): string {
    $s = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $s), '-'));
    return $s !== '' ? $s : 'artikel';
}
// Validasi & simpan gambar. Return [namaFile|null, pesanError|null]
function upload_image(string $field, string $subdir): array {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'Unggahan gagal. Coba lagi.'];
    if ($f['size'] > 2 * 1024 * 1024) return [null, 'Ukuran gambar maksimal 2 MB.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || !@getimagesize($f['tmp_name'])) return [null, 'Format gambar harus JPG, PNG, atau WebP.'];
    $dir = __DIR__ . '/../uploads/' . $subdir; if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) return [null, 'Gagal menyimpan gambar.'];
    return [$name, null];
}
function delete_upload(?string $name, string $subdir): void {
    if ($name && preg_match('/^[a-f0-9]+\.(jpg|png|webp)$/', $name)) @unlink(__DIR__ . "/../uploads/$subdir/$name");
}
function pager(int $page, int $pages, array $params = []): void {
    if ($pages < 2) return;
    echo '<ul class="pagination justify-content-center mt-3">';
    for ($i = 1; $i <= $pages; $i++)
        echo '<li class="page-item ' . ($i === $page ? 'active' : '') . '"><a class="page-link" href="?' . e(http_build_query(array_filter($params + ['page' => $i]))) . '">' . $i . '</a></li>';
    echo '</ul>';
}
function delete_modal(): void { ?>
<div class="modal fade" id="del" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content"><?= csrf_field() ?>
  <input type="hidden" name="action" value="delete"><input type="hidden" name="id" id="del-id">
  <div class="modal-body p-4"><h5>Hapus data ini?</h5><p class="text-secondary mb-0">Tindakan ini tidak dapat dibatalkan.</p></div>
  <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Hapus</button></div></form></div></div>
<script>document.getElementById('del').addEventListener('show.bs.modal',ev=>document.getElementById('del-id').value=ev.relatedTarget.dataset.id);</script>
<?php }

function admin_header(string $title, string $active = ''): void {
    global $adm; $f = flash();
    $unread = (int)db()->query('SELECT COUNT(*) FROM contact_messages WHERE is_read=0')->fetchColumn();
    $items = ['dashboard' => ['speedometer2', 'Dashboard'], 'users' => ['people', 'Pengguna'], 'counselors' => ['person-heart', 'Konselor'],
        'articles' => ['journal-richtext', 'Artikel'], 'reports' => ['bar-chart', 'Laporan'], 'messages' => ['envelope', 'Pesan'], 'settings' => ['gear', 'Info Website']];
    $nav = '<nav class="admin-menu" aria-label="Menu admin"><span class="admin-menu-label">Menu</span>';
    foreach ($items as $k => [$ic, $lb]) {
        $nav .= '<a class="admin-link' . ($active === $k ? ' active' : '') . '"' . ($active === $k ? ' aria-current="page"' : '') . ' href="' . url("admin/$k.php") . '">'
              . '<span class="admin-link-ic"><i class="bi bi-' . $ic . '"></i></span><span class="admin-link-text">' . e($lb) . '</span>'
              . ($k === 'messages' && $unread ? '<span class="admin-badge">' . $unread . '</span>' : '') . '</a>';
    }
    $nav .= '</nav>';
    $logo = '<img src="' . url('assets/images/logo.png') . '" alt="MindCare" style="height:40px;width:auto">';
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Admin MindCare</title>
<link rel="icon" type="image/png" href="<?= url('assets/images/favicon.png') ?>">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Manrope:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: time() ?>" rel="stylesheet">
<script>if('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) document.documentElement.classList.add('js-fade');</script>
</head><body class="admin-body">
<header class="admin-topbar">
  <div class="admin-topbar-in">
    <div class="d-flex align-items-center gap-1">
      <button class="btn admin-burger d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#side" aria-controls="side" aria-label="Buka menu"><i class="bi bi-list fs-4"></i></button>
      <a class="brand admin-brand" href="<?= url('admin/dashboard.php') ?>" aria-label="MindCare Admin"><?= $logo ?><span class="admin-role">ADMIN</span></a>
    </div>
    <div class="d-flex align-items-center gap-2">
      <span class="admin-user d-none d-sm-inline-flex"><i class="bi bi-person-circle"></i><?= e($adm['full_name']) ?></span>
      <a class="btn btn-danger admin-logout" href="<?= url('admin/logout.php') ?>"><i class="bi bi-box-arrow-right"></i><span class="d-none d-sm-inline ms-1">Logout</span></a>
    </div>
  </div>
</header>
<div class="offcanvas offcanvas-start admin-offcanvas" tabindex="-1" id="side" aria-label="Menu admin">
  <div class="offcanvas-header"><a class="brand admin-brand" href="<?= url('admin/dashboard.php') ?>"><?= $logo ?><span class="admin-role">ADMIN</span></a><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button></div>
  <div class="offcanvas-body pt-0"><?= $nav ?></div>
</div>
<div class="admin-shell">
  <aside class="admin-side d-none d-lg-block"><?= $nav ?></aside>
  <main class="admin-main">
  <?php flash_toast($f); ?>
<?php }
function admin_footer(): void { ?>
  </main>
</div>
<?= fade_script() ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
<?php }
