<?php
require_once __DIR__ . '/../includes/admin_layout.php';
ensure_counselor_schema();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($act === 'delete') {
        $o = db()->prepare('SELECT photo FROM counselors WHERE id=?'); $o->execute([$id]); delete_upload($o->fetchColumn() ?: null, 'counselors');
        chat_purge_counselor($id); db()->prepare('DELETE FROM counselors WHERE id=?')->execute([$id]); flash('success', 'Konselor dihapus.'); redirect('admin/counselors.php');
    }
    if ($act === 'toggle') { db()->prepare('UPDATE counselors SET is_active = 1 - is_active WHERE id=?')->execute([$id]); redirect('admin/counselors.php'); }
    $d = []; foreach (['name', 'job_title', 'description', 'contact_email', 'contact_phone', 'schedule'] as $k) $d[$k] = trim($_POST[$k] ?? '');
    // Project sekolah: isian bebas (data contoh/fiktif boleh), tanpa verifikasi format. Hanya dipotong sesuai panjang kolom database.
    $max = ['name' => 120, 'job_title' => 30, 'description' => 5000, 'contact_email' => 150, 'contact_phone' => 30, 'schedule' => 200];
    foreach ($max as $k => $m) $d[$k] = mb_substr($d[$k], 0, $m);
    if (!in_array($d['job_title'], COUNSELOR_TITLES, true)) $d['job_title'] = 'Konselor';
    $err = [];
    if ($d['name'] === '') $err[] = 'Nama wajib diisi.';
    // Akun chat konselor (opsional): username kosong = chat dinonaktifkan
    $cu = trim($_POST['chat_username'] ?? ''); $cp = (string)($_POST['chat_password'] ?? ''); $hasHash = false;
    if ($cu !== '') {
        if (!preg_match('/^[A-Za-z0-9_]{4,30}$/', $cu)) $err[] = 'Username chat 4–30 karakter: huruf, angka, atau garis bawah.';
        else {
            $dup = db()->prepare('SELECT id FROM counselors WHERE login_username=? AND id<>?'); $dup->execute([$cu, $id]);
            if ($dup->fetch()) $err[] = 'Username chat sudah dipakai konselor lain.';
        }
        if ($id) { $hh = db()->prepare('SELECT password_hash FROM counselors WHERE id=?'); $hh->execute([$id]); $hasHash = (bool)$hh->fetchColumn(); }
        if ($cp === '' && !$hasHash) $err[] = 'Isi password untuk akun chat yang baru.';
        if ($cp !== '' && mb_strlen($cp) < 8) $err[] = 'Password chat minimal 8 karakter.';
    }
    $chatHash = ($cu !== '' && $cp !== '') ? password_hash($cp, PASSWORD_DEFAULT) : null;
    [$photo, $perr] = upload_image('photo', 'counselors'); if ($perr) $err[] = $perr;
    if ($err) { flash('danger', implode(' ', $err)); redirect('admin/counselors.php?' . ($id ? "edit=$id" : 'new=1')); }
    $demo = isset($_POST['is_demo']) ? 1 : 0; $nul = fn($v) => $v === '' ? null : $v;
    if ($act === 'update') {
        if ($photo) { $o = db()->prepare('SELECT photo FROM counselors WHERE id=?'); $o->execute([$id]); delete_upload($o->fetchColumn() ?: null, 'counselors'); db()->prepare('UPDATE counselors SET photo=? WHERE id=?')->execute([$photo, $id]); }
        db()->prepare('UPDATE counselors SET name=?, job_title=?, description=?, contact_email=?, contact_phone=?, schedule=?, is_demo=? WHERE id=?')
            ->execute([$d['name'], $d['job_title'], $nul($d['description']), $nul($d['contact_email']), $nul($d['contact_phone']), $nul($d['schedule']), $demo, $id]);
        if ($cu === '') db()->prepare('UPDATE counselors SET login_username=NULL, password_hash=NULL WHERE id=?')->execute([$id]);
        else db()->prepare('UPDATE counselors SET login_username=?, password_hash=COALESCE(?, password_hash) WHERE id=?')->execute([$cu, $chatHash, $id]);
        flash('success', 'Konselor diperbarui.');
    } else {
        db()->prepare('INSERT INTO counselors (name, job_title, description, contact_email, contact_phone, schedule, is_demo, photo) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([$d['name'], $d['job_title'], $nul($d['description']), $nul($d['contact_email']), $nul($d['contact_phone']), $nul($d['schedule']), $demo, $photo]);
        if ($cu !== '') { $newId = (int)db()->lastInsertId(); db()->prepare('UPDATE counselors SET login_username=?, password_hash=? WHERE id=?')->execute([$cu, $chatHash, $newId]); }
        flash('success', 'Konselor ditambahkan.');
    }
    redirect('admin/counselors.php');
}
$one = null; if (isset($_GET['edit'])) { $s = db()->prepare('SELECT * FROM counselors WHERE id=?'); $s->execute([(int)$_GET['edit']]); $one = $s->fetch() ?: null; }
$form = $one || isset($_GET['new']);
admin_header('Konselor', 'counselors');
if ($form): $v = fn($k) => e($one[$k] ?? ''); ?>
<div class="adm-head">
  <div class="adm-head-main"><span class="adm-head-ic" aria-hidden="true"><i class="bi bi-<?= $one ? 'pencil-square' : 'plus-circle' ?>"></i></span><h1 class="adm-title"><?= $one ? 'Edit' : 'Tambah' ?> Konselor</h1></div>
</div>
<div class="card"><div class="card-body"><form method="post" enctype="multipart/form-data" class="row g-3"><?= csrf_field() ?>
  <input type="hidden" name="action" value="<?= $one ? 'update' : 'create' ?>"><?php if ($one): ?><input type="hidden" name="id" value="<?= (int)$one['id'] ?>"><?php endif; ?>
  <div class="col-md-6"><label class="form-label">Nama *</label><input class="form-control" name="name" maxlength="120" value="<?= $v('name') ?>" required></div>
  <div class="col-md-6"><label class="form-label">Jabatan *</label><select class="form-select" name="job_title" required><?php $cur = $one['job_title'] ?? 'Konselor'; foreach (COUNSELOR_TITLES as $t): ?><option value="<?= e($t) ?>" <?= $cur === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-6"><label class="form-label">Jadwal</label><input class="form-control" name="schedule" maxlength="200" placeholder="Senin &amp; Selasa, 09.00 - 15.00" value="<?= $v('schedule') ?>"><div class="form-text">Pakai format hari + jam agar status jam layanan &amp; balasan otomatis aktif. Disarankan dua hari saja, contoh: Senin &amp; Selasa, 09.00 - 15.00.</div></div>
  <div class="col-12"><label class="form-label">Deskripsi / pesan singkat</label><textarea class="form-control" name="description" rows="3"><?= $v('description') ?></textarea></div>
  <div class="col-md-6"><label class="form-label">Email kontak</label><input class="form-control" type="text" name="contact_email" maxlength="150" placeholder="Bebas diisi, contoh: konselor@contoh.id" value="<?= $v('contact_email') ?>"></div>
  <div class="col-md-6"><label class="form-label">Telepon kontak</label><input class="form-control" name="contact_phone" maxlength="30" placeholder="Bebas diisi" value="<?= $v('contact_phone') ?>"></div>
  <div class="col-md-6"><label class="form-label">Foto (JPG/PNG/WebP, maks. 2 MB)</label><input class="form-control" type="file" name="photo" accept="image/jpeg,image/png,image/webp"></div>
  <div class="col-12"><hr class="my-1"><h2 class="h6 fw-bold mt-3 mb-1"><i class="bi bi-chat-dots text-primary"></i> Akun Chat Konselor</h2>
    <p class="small text-secondary mb-0">Isi untuk mengaktifkan chat: tombol "Hubungi" di kartu konselor akan membuka ruang chat. Konselor login di <code>counselor/login.php</code>. Kosongkan username untuk menonaktifkan chat.</p></div>
  <div class="col-md-6"><label class="form-label">Username chat</label><input class="form-control" name="chat_username" maxlength="30" autocomplete="off" placeholder="mis. konselor_ani" value="<?= $v('login_username') ?>"></div>
  <div class="col-md-6"><label class="form-label">Password chat <?= !empty($one['password_hash']) ? '<span class="text-secondary fw-normal">(kosongkan jika tidak diubah)</span>' : '' ?></label><input class="form-control" type="password" name="chat_password" minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter"></div>
  <div class="col-12"><button class="btn btn-primary rounded-pill px-4">Simpan</button> <a class="btn btn-link" href="<?= url('admin/counselors.php') ?>">Batal</a></div>
</form></div></div>
<?php else: $rows = db()->query('SELECT * FROM counselors ORDER BY created_at DESC')->fetchAll(); ?>
<div class="adm-head">
  <div class="adm-head-main"><span class="adm-head-ic" aria-hidden="true"><i class="bi bi-person-heart"></i></span><h1 class="adm-title">Manajemen Konselor</h1></div>
  <a class="btn btn-primary rounded-pill" href="?new=1"><i class="bi bi-plus-lg"></i> Tambah</a>
</div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Nama</th><th>Jabatan</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['name']) ?> <?= $r['is_demo'] ? '<span class="badge bg-secondary">CONTOH</span>' : '' ?> <?= (!empty($r['login_username']) && !empty($r['password_hash'])) ? '<span class="badge bg-primary"><i class="bi bi-chat-dots"></i> Chat</span>' : '' ?></td><td><?= e($r['job_title'] ?? 'Konselor') ?></td>
  <td><span class="badge bg-<?= $r['is_active'] ? 'success' : 'secondary' ?>"><?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
  <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$r['id'] ?>"><i class="bi bi-pencil"></i></a>
  <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-warning"><i class="bi bi-power"></i></button></form>
  <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#del" data-id="<?= (int)$r['id'] ?>"><i class="bi bi-trash"></i></button></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="4" class="text-center text-secondary py-4">Belum ada konselor.</td></tr>'; ?></tbody></table></div></div>
<?php delete_modal(); endif; admin_footer();
