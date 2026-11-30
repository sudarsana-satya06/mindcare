<?php
// Tata letak area konselor (bar atas biasa seperti admin, tanpa sidebar)
require_once __DIR__ . '/helpers.php';

function counselor_header(string $title, ?array $me = null, string $active = ''): void {
    $f = flash();
    $logo = '<img src="' . url('assets/images/logo.png') . '" alt="MindCare" style="height:40px;width:auto">';
    $unread = $me ? chat_unread_for_counselor((int)$me['id']) : 0;
    $items = ['dashboard' => ['speedometer2', 'Dashboard', 'counselor/dashboard.php'], 'inbox' => ['chat-dots', 'Kotak Masuk', 'counselor/inbox.php']];
    $nav = '<nav class="admin-menu" aria-label="Menu konselor"><span class="admin-menu-label">Menu</span>';
    foreach ($items as $k => [$ic, $lb, $href]) {
        $nav .= '<a class="admin-link' . ($active === $k ? ' active' : '') . '"' . ($active === $k ? ' aria-current="page"' : '') . ' href="' . url($href) . '">'
              . '<span class="admin-link-ic"><i class="bi bi-' . $ic . '"></i></span><span class="admin-link-text">' . e($lb) . '</span>'
              . ($k === 'inbox' && $unread ? '<span class="admin-badge">' . $unread . '</span>' : '') . '</a>';
    }
    $nav .= '</nav>';
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Konselor MindCare</title>
<link rel="icon" type="image/png" href="<?= url('assets/images/favicon.png') ?>">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Manrope:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: time() ?>" rel="stylesheet">
<script>if('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) document.documentElement.classList.add('js-fade');</script>
</head><body class="admin-body">
<header class="admin-topbar">
  <div class="admin-topbar-in">
    <div class="d-flex align-items-center gap-1">
      <?php if ($me): ?><button class="btn admin-burger d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#side" aria-controls="side" aria-label="Buka menu"><i class="bi bi-list fs-4"></i></button><?php endif; ?>
      <a class="brand admin-brand" href="<?= url($me ? 'counselor/dashboard.php' : 'index.php') ?>" aria-label="MindCare Konselor"><?= $logo ?><span class="admin-role">KONSELOR</span></a>
    </div>
    <?php if ($me): ?>
    <div class="d-flex align-items-center gap-2">
      <span class="admin-user d-none d-sm-inline-flex"><i class="bi bi-person-circle"></i><?= e($me['name']) ?></span>
      <a class="btn btn-danger admin-logout" href="<?= url('counselor/logout.php') ?>"><i class="bi bi-box-arrow-right"></i><span class="d-none d-sm-inline ms-1">Logout</span></a>
    </div>
    <?php else: ?>
    <a class="btn btn-outline-primary admin-logout" href="<?= url('index.php') ?>"><i class="bi bi-arrow-left"></i><span class="ms-1">Ke beranda</span></a>
    <?php endif; ?>
  </div>
</header>
<?php if ($me): ?>
<div class="offcanvas offcanvas-start admin-offcanvas" tabindex="-1" id="side" aria-label="Menu konselor">
  <div class="offcanvas-header"><a class="brand admin-brand" href="<?= url('counselor/dashboard.php') ?>"><?= $logo ?><span class="admin-role">KONSELOR</span></a><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button></div>
  <div class="offcanvas-body pt-0"><?= $nav ?></div>
</div>
<div class="admin-shell">
  <aside class="admin-side d-none d-lg-block"><?= $nav ?></aside>
  <main class="admin-main">
  <?php flash_toast($f); ?>
<?php else: ?>
<main class="counselor-auth">
  <?php if ($f): ?><div class="alert alert-<?= e($f[0]) ?> counselor-auth-alert"><?= e($f[1]) ?></div><?php endif; ?>
<?php endif; ?>
<?php }

function counselor_footer(?array $me = null): void { ?>
  </main>
<?= fade_script() ?>
<?php if ($me): ?></div><?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>document.querySelectorAll('[data-toggle-pw]').forEach(b=>b.addEventListener('click',()=>{const i=document.querySelector(b.dataset.togglePw);i.type=i.type==='password'?'text':'password';}));</script>
</body></html>
<?php }

// Data konselor yang sedang login (null bila sesi tidak valid)
function current_counselor(): ?array {
    if (!counselor_id()) return null;
    $s = db()->prepare('SELECT id, name, job_title, photo FROM counselors WHERE id=? AND is_active=1 AND login_username IS NOT NULL AND password_hash IS NOT NULL');
    $s->execute([counselor_id()]);
    return $s->fetch() ?: null;
}
