<?php
$pageTitle = 'Kontak Admin';
require_once __DIR__ . '/includes/helpers.php';
$errors = []; $old = ['name' => '', 'email' => '', 'message' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old = ['name' => trim($_POST['name'] ?? ''), 'email' => strtolower(trim($_POST['email'] ?? '')), 'message' => trim($_POST['message'] ?? '')];
    $_SESSION['msg_times'] = array_filter($_SESSION['msg_times'] ?? [], fn($t) => $t > time() - 3600);
    if (count($_SESSION['msg_times']) >= 3) $errors[] = 'Terlalu banyak pesan. Coba lagi nanti.';
    if (mb_strlen($old['name']) < 2 || mb_strlen($old['name']) > 100) $errors[] = 'Nama harus 2–100 karakter.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if (mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 2000) $errors[] = 'Pesan harus 10–2000 karakter.';
    if (!$errors) {
        db()->prepare('INSERT INTO contact_messages (user_id, name, email, message) VALUES (?,?,?,?)')
            ->execute([user_id(), $old['name'], $old['email'], $old['message']]);
        $_SESSION['msg_times'][] = time();
        flash('success', 'Pesanmu sudah terkirim. Terima kasih!');
        redirect('contact.php');
    }
}
require __DIR__ . '/includes/header.php';
?>
<div class="container mt-4"><div class="row g-4">
  <div class="col-lg-5">
    <h1 class="h3 fw-bold">Hubungi Admin</h1>
    <p class="text-secondary">Punya pertanyaan atau masukan tentang MindCare? Kirim pesan di sini.</p>
    <p class="mb-1"><i class="bi bi-envelope text-primary"></i> <?= e(setting('admin_email', '-')) ?></p>
    <?php if (setting('admin_phone')): ?><p><i class="bi bi-telephone text-primary"></i> <?= e(setting('admin_phone')) ?></p><?php endif; ?>
    <div class="alert alert-warning small">Jangan kirim informasi pribadi yang sensitif lewat formulir ini. Untuk bantuan darurat, hubungi layanan darurat setempat.</div>
  </div>
  <div class="col-lg-7"><div class="card"><div class="card-body p-4">
    <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post"><?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="n">Nama</label><input class="form-control" id="n" name="name" value="<?= e($old['name']) ?>" required></div>
      <div class="mb-3"><label class="form-label" for="e">Email</label><input class="form-control" id="e" type="email" name="email" value="<?= e($old['email']) ?>" required></div>
      <div class="mb-3"><label class="form-label" for="m">Pesan</label><textarea class="form-control" id="m" name="message" rows="5" maxlength="2000" required><?= e($old['message']) ?></textarea></div>
      <button class="btn btn-primary rounded-pill px-4">Kirim Pesan</button>
    </form></div></div></div>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
