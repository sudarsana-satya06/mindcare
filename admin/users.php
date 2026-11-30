<?php
require_once __DIR__ . '/../includes/admin_layout.php';
ensure_user_age_column(); ensure_user_gender_column();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($act === 'toggle') { db()->prepare('UPDATE users SET is_active = 1 - is_active WHERE id=? AND role="user"')->execute([$id]); flash('success', 'Status akun diubah.'); }
    elseif ($act === 'delete') { chat_purge_user($id); db()->prepare('DELETE FROM users WHERE id=? AND role="user"')->execute([$id]); flash('success', 'Akun dihapus beserta seluruh datanya.'); }
    elseif ($act === 'update') {
        $name = trim($_POST['full_name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $age = parse_age($_POST['age'] ?? ''); $gender = parse_gender($_POST['gender'] ?? '');
        $dup = db()->prepare('SELECT 1 FROM users WHERE email=? AND id<>?'); $dup->execute([$email, $id]);
        if (mb_strlen($name) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL)) flash('danger', 'Nama atau email tidak valid.');
        elseif ($gender === null) flash('danger', 'Pilih gender pengguna.');
        elseif ($age === null) flash('danger', 'Usia harus berupa angka ' . USER_AGE_MIN . '–' . USER_AGE_MAX . ' tahun.');
        elseif ($dup->fetch()) flash('danger', 'Email sudah digunakan akun lain.');
        else { db()->prepare('UPDATE users SET full_name=?, email=?, age=?, gender=? WHERE id=? AND role="user"')->execute([$name, $email, $age, $gender, $id]); flash('success', 'Data akun diperbarui.'); }
    }
    redirect('admin/users.php');
}
$q = trim($_GET['q'] ?? ''); $page = max(1, (int)($_GET['page'] ?? 1)); $per = 10;
$w = 'role="user"'; $p = [];
if ($q !== '') { $w .= ' AND (full_name LIKE ? OR email LIKE ?)'; $p = ["%$q%", "%$q%"]; }
$s = db()->prepare("SELECT COUNT(*) FROM users WHERE $w"); $s->execute($p); $pages = max(1, (int)ceil($s->fetchColumn() / $per));
$s = db()->prepare("SELECT id, full_name, email, age, gender, is_active, created_at, last_login_at FROM users WHERE $w ORDER BY created_at DESC LIMIT $per OFFSET " . (($page - 1) * $per)); $s->execute($p); $rows = $s->fetchAll();
$edit = null; if (isset($_GET['edit'])) { $e2 = db()->prepare('SELECT id, full_name, email, age, gender FROM users WHERE id=? AND role="user"'); $e2->execute([(int)$_GET['edit']]); $edit = $e2->fetch() ?: null; }
admin_header('Pengguna', 'users');
?>
<div class="adm-head">
  <div class="adm-head-main"><span class="adm-head-ic" aria-hidden="true"><i class="bi bi-people"></i></span><h1 class="adm-title">Manajemen Pengguna</h1></div>
</div>
<form class="mb-3" method="get"><div class="input-group"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau email..."><button class="btn btn-primary">Cari</button></div></form>
<?php if ($edit): ?><div class="card mb-3"><div class="card-body"><h2 class="h6 fw-bold">Edit akun</h2><form method="post" class="row g-2"><?= csrf_field() ?>
  <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
  <div class="col-md-3"><input class="form-control" name="full_name" value="<?= e($edit['full_name']) ?>" required></div>
  <div class="col-md-3"><input class="form-control" type="email" name="email" value="<?= e($edit['email']) ?>" required></div>
  <div class="col-md-2"><input class="form-control" type="number" name="age" value="<?= e($edit['age'] ?? '') ?>" min="<?= USER_AGE_MIN ?>" max="<?= USER_AGE_MAX ?>" placeholder="Usia" aria-label="Usia" required></div>
  <div class="col-md-2"><select class="form-select" name="gender" aria-label="Gender" required><option value="">Gender</option><?php foreach (USER_GENDERS as $gk => $gv): ?><option value="<?= $gk ?>" <?= ($edit['gender'] ?? '') === $gk ? 'selected' : '' ?>><?= e($gv) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><button class="btn btn-primary w-100">Simpan</button></div></form></div></div><?php endif; ?>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Nama</th><th>Email</th><th>Usia</th><th>Gender</th><th>Status</th><th>Daftar</th><th>Login terakhir</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['full_name']) ?></td><td><?= e($r['email']) ?></td><td><?= $r['age'] !== null ? (int)$r['age'] . ' th' : '-' ?></td><td><?= e(gender_label($r['gender'] ?? null)) ?></td>
  <td><span class="badge bg-<?= $r['is_active'] ? 'success' : 'secondary' ?>"><?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
  <td><?= e(fmt_date($r['created_at'])) ?></td><td><?= e($r['last_login_at'] ? fmt_date($r['last_login_at']) : '-') ?></td>
  <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$r['id'] ?>" aria-label="Edit"><i class="bi bi-pencil"></i></a>
    <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-warning" onclick="return confirm('Ubah status akun ini?')"><i class="bi bi-power"></i></button></form>
    <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#del" data-id="<?= (int)$r['id'] ?>"><i class="bi bi-trash"></i></button></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="7" class="text-center text-secondary py-4">Tidak ada pengguna.</td></tr>'; ?></tbody></table></div></div>
<?php pager($page, $pages, ['q' => $q]); delete_modal(); admin_footer();
