<?php
$pageTitle = 'Daftar';
require_once __DIR__ . '/includes/helpers.php';
if (user_id()) redirect('dashboard.php');
ensure_user_age_column(); ensure_user_gender_column();

$errors = []; $old = ['full_name' => '', 'email' => '', 'username' => '', 'age' => '', 'gender' => '']; $consent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old = ['full_name' => trim($_POST['full_name'] ?? ''), 'email' => strtolower(trim($_POST['email'] ?? '')), 'username' => trim($_POST['username'] ?? ''), 'age' => trim($_POST['age'] ?? ''), 'gender' => strtoupper(trim($_POST['gender'] ?? ''))];
    $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password2'] ?? ''; $consent = !empty($_POST['consent']);

    if (mb_strlen($old['full_name']) < 3 || mb_strlen($old['full_name']) > 100) $errors[] = 'Nama lengkap harus 3–100 karakter.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if ($old['username'] !== '' && !preg_match('/^[a-zA-Z0-9_]{3,30}$/', $old['username'])) $errors[] = 'Username 3–30 karakter (huruf, angka, garis bawah).';
    $age = parse_age($old['age']);
    if ($age === null) $errors[] = 'Usia harus berupa angka ' . USER_AGE_MIN . '–' . USER_AGE_MAX . ' tahun.';
    $gender = parse_gender($old['gender']);
    if ($gender === null) $errors[] = 'Pilih salah satu pilihan gender.';
    if (strlen($pw) < 8) $errors[] = 'Password minimal 8 karakter.';
    if ($pw !== $pw2) $errors[] = 'Konfirmasi password tidak sama.';
    if (!$consent) $errors[] = 'Kamu perlu menyetujui Kebijakan Privasi untuk mendaftar.';

    if (!$errors) {
        $s = db()->prepare('SELECT 1 FROM users WHERE email=? OR (username IS NOT NULL AND username=?)');
        $s->execute([$old['email'], $old['username'] ?: null]);
        if ($s->fetch()) $errors[] = 'Email atau username sudah digunakan.';
    }
    if (!$errors) {
        try {
            ensure_user_avatar_column(); // sebelum transaksi (ALTER TABLE otomatis meng-commit)
            $pdo = db(); $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO users (full_name, email, username, age, gender, password_hash) VALUES (?,?,?,?,?,?)')
                ->execute([$old['full_name'], $old['email'], $old['username'] ?: null, $age, $gender, password_hash($pw, PASSWORD_DEFAULT)]);
            $newId = (int)$pdo->lastInsertId();
            assign_default_avatar($newId); // foto bawaan berbeda dari akun lain
            log_activity($newId, 'register');
            $pdo->commit();
            flash('success', 'Pendaftaran berhasil. Silakan login.');
            redirect('login.php');
        } catch (PDOException $ex) {
            if (db()->inTransaction()) db()->rollBack();
            error_log($ex->getMessage()); $errors[] = 'Pendaftaran gagal. Silakan coba lagi.';
        }
    }
}
require __DIR__ . '/includes/header.php';
?>
<div class="auth-page">
<div class="container"><?= auth_back() ?>
<div class="auth-wrap row g-0">
  <div class="col-lg-5 auth-side d-none d-lg-flex">
    <div class="auth-art"><img src="<?= url('assets/images/auth-register.svg') ?>" alt="" width="520" height="440"></div>
    <h2 class="h4">Ruang aman untuk memahami dirimu</h2>
    <p class="mb-3">Buat akun untuk mencatat mood, menulis jurnal, dan membaca artikel yang menenangkan.</p>
    <ul class="auth-points">
      <li><i class="bi bi-shield-check" aria-hidden="true"></i> Ruang aman &amp; privasimu terjaga</li>
    </ul>
  </div>
  <div class="col-lg-7 auth-form">
    <span class="auth-kicker"><i class="bi bi-stars" aria-hidden="true"></i> Daftar</span>
    <h1 class="h3">Buat Akun MindCare</h1>
    <p class="auth-sub">Mulai langkah kecilmu hari ini.</p>
    <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2" role="alert"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" novalidate><?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="fn">Nama lengkap</label><div class="has-ic"><i class="bi bi-person" aria-hidden="true"></i><input class="form-control" id="fn" name="full_name" value="<?= e($old['full_name']) ?>" required autocomplete="name"></div></div>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label" for="em">Email</label><div class="has-ic"><i class="bi bi-envelope" aria-hidden="true"></i><input class="form-control" id="em" type="email" name="email" value="<?= e($old['email']) ?>" required autocomplete="email"></div></div>
        <div class="col-md-6"><label class="form-label" for="un">Username <small class="text-secondary">(opsional)</small></label><div class="has-ic"><i class="bi bi-at" aria-hidden="true"></i><input class="form-control" id="un" name="username" value="<?= e($old['username']) ?>" autocomplete="username"></div></div>
      </div>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label" for="ag">Usia <small class="text-secondary">(tahun)</small></label><div class="has-ic"><i class="bi bi-calendar3" aria-hidden="true"></i><input class="form-control" id="ag" type="number" name="age" value="<?= e($old['age']) ?>" min="<?= USER_AGE_MIN ?>" max="<?= USER_AGE_MAX ?>" inputmode="numeric" required></div></div>
        <div class="col-md-6"><label class="form-label" for="gd">Gender</label>
          <div class="has-ic"><i class="bi bi-gender-ambiguous" aria-hidden="true"></i>
            <select class="form-select" id="gd" name="gender" required>
              <option value="" disabled <?= $old['gender'] === '' ? 'selected' : '' ?>>Pilih gender</option>
              <?php foreach (USER_GENDERS as $gk => $gv): ?><option value="<?= $gk ?>" <?= $old['gender'] === $gk ? 'selected' : '' ?>><?= e($gv) ?></option><?php endforeach; ?>
            </select></div></div>
      </div>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label" for="pw">Password</label>
          <div class="has-ic has-toggle"><i class="bi bi-lock" aria-hidden="true"></i><input class="form-control" id="pw" type="password" name="password" minlength="8" required autocomplete="new-password">
          <button class="pw-toggle" type="button" data-toggle-pw="#pw" aria-label="Tampilkan atau sembunyikan password"><i class="bi bi-eye"></i><i class="bi bi-eye-slash"></i></button></div></div>
        <div class="col-md-6"><label class="form-label" for="pw2">Ulangi password</label><div class="has-ic"><i class="bi bi-lock-fill" aria-hidden="true"></i><input class="form-control" id="pw2" type="password" name="password2" required autocomplete="new-password"></div></div>
      </div>
      <div class="form-check mb-4"><input class="form-check-input" type="checkbox" id="cs" name="consent" value="1" <?= $consent ? 'checked' : '' ?> required>
        <label class="form-check-label small" for="cs">Saya menyetujui <a href="<?= url('about.php#priv') ?>" target="_blank" rel="noopener">Kebijakan Privasi</a> dan <a href="<?= url('about.php#terms') ?>" target="_blank" rel="noopener">Syarat Penggunaan</a> MindCare.</label></div>
      <button class="btn btn-primary w-100 auth-submit">Daftar <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    </form>
    <p class="text-center mt-4 mb-0 auth-switch">Sudah punya akun? <a href="<?= url('login.php') ?>">Login</a></p>
  </div>
</div>
<?= auth_roles() ?>
</div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
