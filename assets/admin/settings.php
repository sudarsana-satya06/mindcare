<?php
require_once __DIR__ . '/../includes/admin_layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $email = trim($_POST['admin_email'] ?? ''); $phone = trim($_POST['admin_phone'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || ($phone !== '' && !preg_match('/^[0-9+\-\s()]{6,30}$/', $phone))) flash('danger', 'Data tidak valid. Periksa email dan nomor telepon.');
    else {
        $st = db()->prepare('REPLACE INTO site_settings (setting_key, setting_value) VALUES (?,?)');
        foreach (['admin_email' => $email, 'admin_phone' => $phone] as $k => $v) $st->execute([$k, $v]);
        flash('success', 'Info website disimpan.');
    }
    redirect('admin/settings.php');
}
admin_header('Info Website', 'settings');
?>
<div class="adm-head">
  <div class="adm-head-main">
    <span class="adm-head-ic" aria-hidden="true"><i class="bi bi-gear"></i></span>
    <h1 class="adm-title">Info Website</h1>
  </div>
</div>
<div class="card" style="max-width:640px"><div class="card-body"><form method="post"><?= csrf_field() ?>
  <div class="mb-3"><label class="form-label">Email admin</label><input class="form-control" type="email" name="admin_email" value="<?= e(setting('admin_email')) ?>" required></div>
  <div class="mb-3"><label class="form-label">Nomor kontak resmi (opsional)</label><input class="form-control" name="admin_phone" value="<?= e(setting('admin_phone')) ?>"></div>
  <button class="btn btn-primary rounded-pill px-4">Simpan</button></form></div></div>
<?php admin_footer();
