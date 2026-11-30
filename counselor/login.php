<?php
require_once __DIR__ . '/../includes/counselor_layout.php';
ensure_counselor_schema();
if (counselor_id()) redirect('counselor/dashboard.php');
$error = ''; $id = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = trim($_POST['identifier'] ?? ''); $pw = $_POST['password'] ?? '';
    if (too_many_attempts($id)) { $error = 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.'; }
    else {
        $s = db()->prepare('SELECT id, password_hash FROM counselors WHERE login_username=? AND is_active=1 AND password_hash IS NOT NULL');
        $s->execute([$id]); $k = $s->fetch();
        if ($k && password_verify($pw, $k['password_hash'])) {
            clear_attempts(); session_regenerate_id(true);
            $_SESSION['counselor_id'] = (int)$k['id'];
            redirect('counselor/dashboard.php');
        }
        record_attempt($id); $error = 'Username atau password salah, atau akun tidak aktif.';
    }
}
counselor_header('Login Konselor');
?>
<div class="container"><?= auth_back('980px', 'login.php', 'Kembali ke Login') ?>
<div class="auth-wrap row g-0 counselor-login">
  <div class="col-lg-5 auth-side counselor-side d-none d-lg-flex">
    <span class="counselor-side-badge"><i class="bi bi-shield-heart" aria-hidden="true"></i> Portal Konselor</span>
    <div class="auth-art counselor-art"><img src="<?= url('assets/images/auth-counselor.svg') ?>" alt="" width="480" height="400"></div>
    <h2 class="h4">Terima kasih sudah mendampingi</h2>
    <p class="text-secondary mb-0">Balas pesan pengguna dengan hangat. Identitas pengguna hanya ditampilkan sebagai username demi menjaga privasi.</p>
  </div>
  <div class="col-lg-7 auth-form">
    <h1 class="h3 mb-1">Login Konselor</h1>
    <p class="text-secondary">Masuk untuk membalas pesan dari pengguna MindCare.</p>
    <?php if ($error): ?><div class="alert alert-danger py-2" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="id">Username</label>
        <div class="input-group"><span class="input-group-text"><i class="bi bi-person" aria-hidden="true"></i></span><input class="form-control" id="id" name="identifier" value="<?= e($id) ?>" required autofocus autocomplete="username"></div></div>
      <div class="mb-4"><label class="form-label" for="pw">Password</label>
        <div class="input-group"><span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span><input class="form-control" id="pw" type="password" name="password" required autocomplete="current-password">
        <button class="btn btn-outline-secondary" type="button" data-toggle-pw="#pw" aria-label="Tampilkan atau sembunyikan password"><i class="bi bi-eye"></i></button></div></div>
      <button class="btn btn-primary w-100">Masuk</button>
    </form>
    <p class="text-center text-secondary small mt-3 mb-0">Belum punya akun konselor? Hubungi admin MindCare.</p>
  </div>
</div></div>
<?php counselor_footer();
