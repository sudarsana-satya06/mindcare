<?php
$pageTitle = 'Login';
require_once __DIR__ . '/includes/helpers.php';
if (user_id()) redirect('dashboard.php');

$error = ''; $id = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = trim($_POST['identifier'] ?? ''); $pw = $_POST['password'] ?? '';
    if (too_many_attempts($id)) {
        $error = 'Terlalu banyak percobaan login. Coba lagi dalam 15 menit.';
    } else {
        $s = db()->prepare('SELECT id, password_hash, is_active FROM users WHERE (email=? OR username=?) AND role="user"');
        $s->execute([strtolower($id), $id]);
        $u = $s->fetch();
        if ($u && $u['is_active'] && password_verify($pw, $u['password_hash'])) {
            clear_attempts();
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$u['id'];
            db()->prepare('UPDATE users SET last_login_at=NOW() WHERE id=?')->execute([$u['id']]);
            log_activity((int)$u['id'], 'login');
            $to = $_SESSION['intended'] ?? 'dashboard.php'; unset($_SESSION['intended']);
            redirect($to);
        }
        record_attempt($id);
        $error = 'Email/username atau password salah, atau akun tidak aktif.';
    }
}
require __DIR__ . '/includes/header.php';
?>
<div class="auth-page">
<div class="container"><?= auth_back() ?>
<div class="auth-wrap row g-0">
  <div class="col-lg-5 auth-side d-none d-lg-flex">
    <div class="auth-art"><img src="<?= url('assets/images/auth-login.svg') ?>" alt="" width="480" height="400"></div>
    <h2 class="h4">Selamat datang kembali</h2>
    <p class="mb-3">Lanjutkan perjalananmu mengenal diri, kapan pun kamu siap.</p>
    <ul class="auth-points">
      <li><i class="bi bi-shield-check" aria-hidden="true"></i> Ruang aman &amp; privasimu terjaga</li>
    </ul>
  </div>
  <div class="col-lg-7 auth-form">
    <span class="auth-kicker"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Login</span>
    <h1 class="h3">Masuk ke MindCare</h1>
    <p class="auth-sub">Masukkan akunmu untuk melanjutkan.</p>
    <?php if ($error): ?><div class="alert alert-danger py-2" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="id">Email atau username</label>
        <div class="has-ic"><i class="bi bi-person" aria-hidden="true"></i>
        <input class="form-control" id="id" name="identifier" value="<?= e($id) ?>" required autofocus autocomplete="username" placeholder="nama@email.com"></div></div>
      <div class="mb-4"><label class="form-label" for="pw">Password</label>
        <div class="has-ic has-toggle"><i class="bi bi-lock" aria-hidden="true"></i>
        <input class="form-control" id="pw" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan password">
        <button class="pw-toggle" type="button" data-toggle-pw="#pw" aria-label="Tampilkan atau sembunyikan password"><i class="bi bi-eye"></i><i class="bi bi-eye-slash"></i></button></div></div>
      <button class="btn btn-primary w-100 auth-submit">Login <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    </form>
    <p class="text-center mt-4 mb-0 auth-switch">Belum punya akun? <a href="<?= url('register.php') ?>">Daftar</a></p>
  </div>
</div>
<?= auth_roles() ?>
</div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
