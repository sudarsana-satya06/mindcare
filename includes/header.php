<?php
require_once __DIR__ . '/helpers.php';
$pageTitle = $pageTitle ?? 'MindCare'; $f = flash();
$cur = basename($_SERVER['SCRIPT_NAME']);
$menu = [['Beranda', 'index.php', ['index.php']], ['Tentang', 'index.php#tentang', ['about.php']],
         ['Artikel', 'index.php#artikel-terbaru', ['articles.php', 'article-detail.php']],
         ['Konselor', 'index.php#konselor', ['counselors.php']],
         ['Cek Kondisi', 'index.php#fitur-utama', ['condition-check.php']]];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#ffffff">
<title><?= e($pageTitle) ?> | MindCare</title>
<link rel="icon" type="image/png" href="<?= url('assets/images/favicon.png') ?>">
<script>if('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) document.documentElement.classList.add('js-fade');</script>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=DM+Serif+Display&family=Manrope:wght@400;500;600;700;800&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: time() ?>" rel="stylesheet">
</head>
<body>
<a class="skip-link" href="#konten">Lewati ke konten</a>
<header class="nav-float">
<nav class="navbar navbar-expand-lg nav-pill" aria-label="Navigasi utama">
  <div class="container">
    <a class="navbar-brand brand" href="<?= url('index.php') ?>">
      <img src="<?= url('assets/images/logo.png') ?>" alt="MindCare" height="40" style="height:40px;width:auto" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span hidden>MindCare</span>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Buka menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav mx-auto">
        <?php foreach ($menu as [$label, $file, $group]): $on = in_array($cur, $group, true); ?>
        <?php $cta = ($label === 'Cek Kondisi'); ?>
        <li class="nav-item"><a class="nav-link <?= $cta ? 'nav-cta' : '' ?> <?= $on ? 'active' : '' ?>" <?= $on ? 'aria-current="page"' : '' ?> href="<?= url($file) ?>"><?= e($label) ?><?php if ($cta): ?> <i class="bi bi-arrow-right" aria-hidden="true"></i><?php endif; ?></a></li>
        <?php endforeach; ?>
      </ul>
      <div class="d-lg-flex gap-2">
        <?php if (user_id()): ?>
          <?php $dashOn = in_array($cur, ['dashboard.php', 'mood-tracker.php', 'journal.php'], true); $profOn = ($cur === 'profile.php'); ?>
          <?php $chatUn = chat_unread_for_user((int)user_id()); $hu = current_user(); $ini = $hu ? mb_strtoupper(mb_substr(trim($hu['full_name']), 0, 1)) : ''; $av = $hu ? avatar_url($hu['avatar'] ?? null, $hu['avatar_default'] ?? null) : null; ?>
          <a class="btn btn-primary nav-dash" <?= $dashOn ? 'aria-current="page"' : '' ?> href="<?= url('dashboard.php') ?>"<?= $chatUn ? ' aria-label="Dashboard, ' . $chatUn . ' pesan baru dari konselor"' : '' ?>>Dashboard<?php if ($chatUn): ?><span class="nav-chat-dot"><?= $chatUn > 9 ? '9+' : $chatUn ?></span><?php endif; ?></a>
          <div class="dropdown nav-user-dd">
            <button type="button" class="nav-avatar-link<?= $profOn ? ' active' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun" title="Akun">
              <span class="nav-avatar" aria-hidden="true"><?php if ($av): ?><img src="<?= e($av) ?>" alt=""><?php elseif ($ini !== ''): ?><?= e($ini) ?><?php else: ?><i class="bi bi-person-fill"></i><?php endif; ?></span><span class="d-lg-none ms-2 fw-semibold">Akun saya</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end nav-user-menu">
              <?php if ($hu): ?><li class="nav-user-head"><span class="nav-avatar nav-avatar-lg" aria-hidden="true"><?= $av ? '<img src="' . e($av) . '" alt="">' : ($ini !== '' ? e($ini) : '<i class="bi bi-person-fill"></i>') ?></span>
                <span class="nav-user-meta"><strong><?= e($hu['full_name']) ?></strong><small><i class="bi bi-heart-fill" aria-hidden="true"></i> Akun MindCare</small></span></li>
              <li><hr class="dropdown-divider"></li><?php endif; ?>
              <li><a class="dropdown-item<?= $profOn ? ' active' : '' ?>" <?= $profOn ? 'aria-current="page"' : '' ?> href="<?= url('profile.php') ?>"><span class="dd-ic" aria-hidden="true"><i class="bi bi-person"></i></span>Profil saya</a></li>
              <li><a class="dropdown-item item-logout" href="<?= url('logout.php') ?>"><span class="dd-ic" aria-hidden="true"><i class="bi bi-box-arrow-right"></i></span>Logout</a></li>
            </ul>
          </div>
        <?php else: ?>
          <a class="btn btn-outline-primary" href="<?= url('login.php') ?>">Login</a>
          <a class="btn btn-primary" href="<?= url('register.php') ?>">Daftar</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
</header>
<main id="konten">
<?php flash_toast($f); ?>
