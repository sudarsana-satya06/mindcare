<?php
require_once __DIR__ . '/../includes/helpers.php';
if (admin_id()) redirect('admin/dashboard.php');
$error = ''; $id = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = trim($_POST['identifier'] ?? ''); $pw = $_POST['password'] ?? '';
    if (too_many_attempts($id)) { $error = 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.'; }
    else {
        $s = db()->prepare('SELECT id, password_hash FROM users WHERE (email=? OR username=?) AND role="admin" AND is_active=1');
        $s->execute([strtolower($id), $id]); $a = $s->fetch();
        if ($a && password_verify($pw, $a['password_hash'])) {
            clear_attempts(); session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$a['id'];
            log_activity((int)$a['id'], 'admin_login');
            redirect('admin/dashboard.php');
        }
        record_attempt($id); $error = 'Kredensial admin salah.';
    }
}
$pageTitle = 'Login Admin'; require __DIR__ . '/../includes/header.php';
?>
<div class="auth-page">
<div class="container"><?= auth_back('440px', 'login.php', 'Kembali ke Login') ?>
<div class="card auth-card"><div class="auth-card-body">
  <span class="auth-kicker"><i class="bi bi-shield-lock" aria-hidden="true"></i> Admin</span>
  <h1 class="h3">Login Admin</h1>
  <p class="auth-sub">Masuk untuk mengelola konten dan data MindCare.</p>
  <?php if ($error): ?><div class="alert alert-danger py-2" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label" for="id">Email / username</label>
      <div class="has-ic"><i class="bi bi-person" aria-hidden="true"></i><input class="form-control" id="id" name="identifier" value="<?= e($id) ?>" required autofocus autocomplete="username"></div></div>
    <div class="mb-4"><label class="form-label" for="pw">Password</label>
      <div class="has-ic has-toggle"><i class="bi bi-lock" aria-hidden="true"></i><input class="form-control" id="pw" type="password" name="password" required autocomplete="current-password">
      <button class="pw-toggle" type="button" data-toggle-pw="#pw" aria-label="Tampilkan atau sembunyikan password"><i class="bi bi-eye"></i><i class="bi bi-eye-slash"></i></button></div></div>
    <button class="btn btn-primary w-100 auth-submit">Masuk <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
  </form>
</div></div></div>
</div>
<?php $hideFooter = true; // halaman login admin tanpa footer
require __DIR__ . '/../includes/footer.php'; ?>
