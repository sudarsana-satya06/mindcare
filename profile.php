<?php
$pageTitle = 'Profil Saya';
require_once __DIR__ . '/includes/helpers.php';
ensure_counselor_schema(); ensure_user_age_column(); ensure_user_gender_column(); ensure_user_avatar_column();
require_user(); $uid = user_id();
$s = db()->prepare('SELECT * FROM users WHERE id=?'); $s->execute([$uid]); $u = $s->fetch();
if (!$u) { destroy_session(); session_start(); redirect('login.php'); }
ensure_user_default_avatar($u);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? '';
    if ($act === 'profile') {
        $name = trim($_POST['full_name'] ?? ''); $un = trim($_POST['username'] ?? ''); $age = parse_age($_POST['age'] ?? ''); $gender = parse_gender($_POST['gender'] ?? '');
        if ($gender === null) $errors[] = 'Pilih salah satu pilihan gender.';
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) $errors[] = 'Nama harus 3–100 karakter.';
        if ($age === null) $errors[] = 'Usia harus berupa angka ' . USER_AGE_MIN . '–' . USER_AGE_MAX . ' tahun.';
        if ($un !== '' && !preg_match('/^[a-zA-Z0-9_]{3,30}$/', $un)) $errors[] = 'Username 3–30 karakter (huruf, angka, garis bawah).';
        if (!$errors && $un !== '') { $c = db()->prepare('SELECT 1 FROM users WHERE username=? AND id<>?'); $c->execute([$un, $uid]); if ($c->fetch()) $errors[] = 'Username sudah digunakan.'; }
        if (!$errors) { db()->prepare('UPDATE users SET full_name=?, username=?, age=?, gender=? WHERE id=?')->execute([$name, $un ?: null, $age, $gender, $uid]); flash('success', 'Profil diperbarui.'); redirect('profile.php'); }
    } elseif ($act === 'avatar') {
        [$photo, $perr] = avatar_store('avatar');
        if ($perr) $errors[] = $perr;
        elseif (!$photo) $errors[] = 'Pilih foto terlebih dahulu.';
        else { avatar_delete($u['avatar'] ?? null); db()->prepare('UPDATE users SET avatar=?, avatar_default=NULL WHERE id=?')->execute([$photo, $uid]); flash('success', 'Foto profil diperbarui.'); redirect('profile.php'); }
    } elseif ($act === 'avatar_reset') {
        avatar_delete($u['avatar'] ?? null); db()->prepare('UPDATE users SET avatar=NULL, avatar_default=NULL WHERE id=?')->execute([$uid]); // foto bawaan baru dibagikan otomatis saat halaman dibuka lagi
        flash('success', 'Foto profil dikembalikan ke foto awal.'); redirect('profile.php');
    } elseif ($act === 'notify') {
        db()->prepare('UPDATE users SET chat_notify=? WHERE id=?')->execute([isset($_POST['chat_notify']) ? 1 : 0, $uid]);
        flash('success', 'Pengaturan notifikasi disimpan.'); redirect('profile.php');
    } elseif ($act === 'password') {
        $new = $_POST['new'] ?? '';
        if (!password_verify($_POST['current'] ?? '', $u['password_hash'])) $errors[] = 'Password saat ini salah.';
        elseif (strlen($new) < 8) $errors[] = 'Password baru minimal 8 karakter.';
        elseif ($new !== ($_POST['new2'] ?? '')) $errors[] = 'Konfirmasi password baru tidak sama.';
        else { db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]); session_regenerate_id(true); flash('success', 'Password diganti.'); redirect('profile.php'); }
    } elseif ($act === 'delete') {
        if (!password_verify($_POST['current'] ?? '', $u['password_hash']) || ($_POST['confirm'] ?? '') !== 'HAPUS') $errors[] = 'Password salah atau kata konfirmasi tidak sesuai.';
        else { avatar_delete($u['avatar'] ?? null); chat_purge_user((int)$uid); db()->prepare('DELETE FROM users WHERE id=? AND role="user"')->execute([$uid]); destroy_session(); session_start(); flash('success', 'Akun dan seluruh datamu telah dihapus.'); redirect('index.php'); }
    }
}
require __DIR__ . '/includes/header.php';
?>
<?php $hasAv = !empty($u['avatar']); $avUrl = avatar_url($u['avatar'] ?? null, $u['avatar_default'] ?? null); ?>
<div class="feat-page feat-blue profile-page">
<div class="container profile-narrow mt-4">
  <div class="feat-head feat-blue">
    <div class="feat-head-main">
      <span class="feat-ic" aria-hidden="true"><i class="bi bi-person-gear"></i></span>
      <div class="feat-head-text">
        <h1 class="feat-title">Profil Saya</h1>
        <p class="feat-sub">Atur foto, data akun, dan keamananmu di sini.</p>
      </div>
    </div>
    <a class="btn btn-outline-primary btn-sm feat-back" href="<?= url('dashboard.php') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Dashboard</a>
  </div>
  <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>

  <div class="row g-3 profile-grid">
    <div class="col-lg-5">
    <div class="card h-100 profile-hero"><div class="card-body p-3 p-md-4">
      <div class="profile-hero-in">
        <div class="profile-avatar-wrap">
          <img class="profile-avatar" id="av-preview" src="<?= e($avUrl) ?>" alt="Foto profil <?= e($u['full_name']) ?>" width="112" height="112">
          <label class="profile-avatar-edit" for="av-file" title="Ganti foto"><i class="bi bi-camera-fill" aria-hidden="true"></i><span class="visually-hidden">Ganti foto profil</span></label>
        </div>
        <div class="profile-hero-body">
          <h2 class="profile-name"><?= e($u['full_name']) ?></h2>
          <p class="profile-mail"><i class="bi bi-envelope" aria-hidden="true"></i> <?= e($u['email']) ?></p>
          <form method="post" enctype="multipart/form-data" class="profile-avatar-form" id="av-form"><?= csrf_field() ?>
            <input type="hidden" name="action" value="avatar">
            <input class="visually-hidden" type="file" id="av-file" name="avatar" accept="image/jpeg,image/png,image/webp">
            <label class="btn btn-outline-primary btn-sm rounded-pill" for="av-file"><i class="bi bi-image" aria-hidden="true"></i> Pilih foto</label>
            <button class="btn btn-primary btn-sm rounded-pill" id="av-save" hidden><i class="bi bi-check2" aria-hidden="true"></i> Simpan foto</button>
            <span class="profile-avatar-name small text-secondary" id="av-name"></span>
          </form>
          <?php if ($hasAv): ?>
          <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="avatar_reset">
            <button class="btn btn-link btn-sm p-0 profile-reset"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Pakai foto awal</button></form>
          <?php endif; ?>
          <p class="profile-hint">JPG, PNG, atau WebP, maksimal 2 MB. Foto akan dipotong persegi otomatis.</p>
        </div>
      </div>
    </div></div>
    </div>

    <div class="col-lg-7">
    <div class="card h-100"><div class="card-body p-3 p-md-4">
      <h2 class="feat-card-title"><span class="feat-chip"><i class="bi bi-person-vcard" aria-hidden="true"></i></span> Data akun</h2>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
        <div class="mb-3"><label class="form-label">Email</label><input class="form-control" value="<?= e($u['email']) ?>" disabled></div>
        <div class="mb-3"><label class="form-label" for="n">Nama lengkap</label><input class="form-control" id="n" name="full_name" value="<?= e($u['full_name']) ?>" required></div>
        <div class="row g-3 mb-3">
          <div class="col-sm-7"><label class="form-label" for="u">Username</label><input class="form-control" id="u" name="username" value="<?= e($u['username'] ?? '') ?>"></div>
          <div class="col-sm-5"><label class="form-label" for="ag">Usia <small class="text-secondary">(tahun)</small></label><input class="form-control" id="ag" type="number" name="age" value="<?= e($u['age'] ?? '') ?>" min="<?= USER_AGE_MIN ?>" max="<?= USER_AGE_MAX ?>" inputmode="numeric" required></div>
        </div>
        <div class="mb-3"><label class="form-label" for="gd">Gender</label>
          <?php $curG = $_SERVER['REQUEST_METHOD'] === 'POST' ? parse_gender($_POST['gender'] ?? '') : ($u['gender'] ?? null); ?>
          <select class="form-select" id="gd" name="gender" required>
            <option value="" disabled <?= $curG === null ? 'selected' : '' ?>>Pilih gender</option>
            <?php foreach (USER_GENDERS as $gk => $gv): ?><option value="<?= $gk ?>" <?= $curG === $gk ? 'selected' : '' ?>><?= e($gv) ?></option><?php endforeach; ?>
          </select></div>
        <button class="btn btn-primary rounded-pill px-4">Simpan</button></form>
    </div></div>
    </div>

    <div class="col-md-6">
    <div class="card h-100"><div class="card-body p-3 p-md-4">
      <h2 class="feat-card-title"><span class="feat-chip"><i class="bi bi-bell" aria-hidden="true"></i></span> Notifikasi chat</h2>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="notify">
        <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="chat_notify" id="cn" <?= !empty($u['chat_notify']) ? 'checked' : '' ?>><label class="form-check-label" for="cn">Kirim email saat ada pesan baru dari konselor</label></div>
        <p class="small text-secondary">Email hanya berisi pemberitahuan umum dan tautan, tanpa nama konselor atau isi pesan, dikirim paling sering sekali per 30 menit. Nonaktif secara bawaan agar kotak emailmu tetap pribadi.</p>
        <button class="btn btn-outline-primary rounded-pill px-4">Simpan</button></form>
    </div></div>
    </div>

    <div class="col-md-6">
    <div class="card h-100"><div class="card-body p-3 p-md-4">
      <h2 class="feat-card-title"><span class="feat-chip"><i class="bi bi-shield-lock" aria-hidden="true"></i></span> Ganti password</h2>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password">
        <div class="mb-3"><input class="form-control" type="password" name="current" placeholder="Password saat ini" required></div>
        <div class="row g-3 mb-3">
          <div class="col-12"><input class="form-control" type="password" name="new" placeholder="Password baru (min. 8)" required></div>
          <div class="col-12"><input class="form-control" type="password" name="new2" placeholder="Ulangi password baru" required></div>
        </div>
        <button class="btn btn-outline-primary rounded-pill px-4">Ganti password</button></form>
    </div></div>
    </div>

    <div class="col-12">
    <div class="card h-100 profile-danger"><div class="card-body p-3 p-md-4">
      <h2 class="feat-card-title text-danger"><span class="feat-chip"><i class="bi bi-trash3" aria-hidden="true"></i></span> Hapus akun</h2>
      <p class="small text-secondary">Seluruh data milikmu (mood, jurnal, riwayat refleksi, foto profil) akan dihapus permanen dan tidak bisa dikembalikan.</p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete">
        <div class="mb-2"><input class="form-control" type="password" name="current" placeholder="Password" required></div>
        <div class="mb-3"><input class="form-control" name="confirm" placeholder='Ketik "HAPUS" untuk konfirmasi' required></div>
        <button class="btn btn-danger rounded-pill px-4">Hapus akun saya</button></form>
    </div></div>
    </div>
  </div>
</div>
</div>
<script>
(function(){
  var f=document.getElementById('av-file'), pv=document.getElementById('av-preview'), sv=document.getElementById('av-save'), nm=document.getElementById('av-name'), orig=pv.src;
  f.addEventListener('change',function(){
    var x=f.files[0];
    if(!x){pv.src=orig;sv.hidden=true;nm.textContent='';return;}
    if(x.size>2*1024*1024){alert('Ukuran foto maksimal 2 MB.');f.value='';pv.src=orig;sv.hidden=true;nm.textContent='';return;}
    pv.src=URL.createObjectURL(x);sv.hidden=false;nm.textContent=x.name;
  });
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
