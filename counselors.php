<?php
$pageTitle = 'Informasi Konselor';
require_once __DIR__ . '/includes/helpers.php';
ensure_counselor_schema();
$list = db()->query('SELECT * FROM counselors WHERE is_active=1 ORDER BY name')->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<div class="kon-page">
<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-2">
    <h1 class="h3 fw-bold mb-0">Informasi Konselor</h1>
    <a class="btn btn-outline-primary btn-sm" href="<?= url('index.php#konselor') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Beranda</a>
  </div>
  <p class="text-secondary mb-4">Kenali konselor MindCare beserta jabatan, jadwal tersedia, dan kontak yang bisa kamu hubungi, agar kamu lebih mudah menemukan pendamping yang sesuai dengan kebutuhanmu.</p>
  <?php if (!$list): ?><div class="text-center text-secondary py-5"><i class="bi bi-people display-4"></i><p class="mt-2">Belum ada data konselor.</p></div><?php endif; ?>
  <div class="row g-3 justify-content-center kon-grid kon-compact"><?php foreach ($list as $i => $c):
    $chatOn = !empty($c['login_username']) && !empty($c['password_hash']); ?>
    <div class="col-md-6 col-lg-4" id="konselor-<?= (int)$c['id'] ?>">
      <article class="card feature-card kon-card kon-v<?= $i % 4 ?> h-100">
        <div class="feature-media kon-media">
          <span class="kon-no" aria-hidden="true"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <?php if ($c['photo']): ?><img class="kon-photo" src="<?= url('uploads/counselors/' . rawurlencode($c['photo'])) ?>" alt="Foto <?= e($c['name']) ?>" loading="lazy">
          <?php else: ?><div class="feature-ph kon-ph" aria-hidden="true"><i class="bi bi-person"></i></div><?php endif; ?>
        </div>
        <div class="feature-body d-flex flex-column">
          <h2 class="feature-name"><?= e($c['name']) ?></h2>
          <?php if (!empty($c['job_title'])): ?><p class="small mb-2 kon-title"><i class="bi bi-person-badge-fill kon-ic"></i> <?= e($c['job_title']) ?></p><?php endif; ?>
          <p class="small text-secondary kon-desc"><?= e(konselor_blurb($c)) ?></p>
          <?php if ($c['contact_email'] || $c['contact_phone'] || $c['schedule']): ?>
          <div class="small kon-contact">
            <?php if ($c['contact_email']): ?><div><i class="bi bi-envelope kon-ic"></i> <?= e($c['contact_email']) ?></div><?php endif; ?>
            <?php if ($c['contact_phone']): ?><div><i class="bi bi-telephone kon-ic"></i> <?= e($c['contact_phone']) ?></div><?php endif; ?>
            <?php if ($c['schedule']): ?><div class="mb-1"><?= ltrim(kon_status_badge($c['schedule'])) ?></div>
            <div><i class="bi bi-clock kon-ic"></i> <?= e($c['schedule']) ?></div><?php endif; ?>
          </div>
          <?php endif; ?>
          <div class="mt-auto kon-actions d-flex flex-wrap align-items-center gap-2">
            <?php if ($chatOn): ?><a class="btn btn-sm btn-primary" href="<?= url('chat.php?c=' . (int)$c['id']) ?>"><i class="bi bi-chat-dots" aria-hidden="true"></i> Chat</a><?php endif; ?>
            <?php if (!$chatOn): ?><small class="text-secondary">Chat belum tersedia.</small><?php endif; ?>
          </div>
        </div>
      </article>
    </div>
  <?php endforeach; ?></div>
</div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
