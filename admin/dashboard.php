<?php
require_once __DIR__ . '/../includes/admin_layout.php';
$n = fn($sql) => (int)db()->query($sql)->fetchColumn();
$stats = [['people', 'Pengguna', $n('SELECT COUNT(*) FROM users WHERE role="user"')], ['person-heart', 'Konselor', $n('SELECT COUNT(*) FROM counselors')],
  ['journal-richtext', 'Artikel terbit', $n('SELECT COUNT(*) FROM articles WHERE status="published"')], ['journal', 'Artikel draft', $n('SELECT COUNT(*) FROM articles WHERE status="draft"')]];
$reg = db()->query('SELECT DATE(created_at) d, COUNT(*) c FROM users WHERE role="user" AND created_at >= CURDATE() - INTERVAL 29 DAY GROUP BY d ORDER BY d')->fetchAll();
$act = db()->query('SELECT DATE(created_at) d, COUNT(*) c FROM activity_logs WHERE created_at >= CURDATE() - INTERVAL 13 DAY GROUP BY d ORDER BY d')->fetchAll();
$last = db()->query('SELECT MAX(created_at) FROM activity_logs')->fetchColumn();
$top = db()->query('SELECT action, COUNT(*) c FROM activity_logs WHERE created_at >= CURDATE() - INTERVAL 6 DAY GROUP BY action ORDER BY c DESC LIMIT 6')->fetchAll();
$unreadMsg = $n('SELECT COUNT(*) FROM contact_messages WHERE is_read=0');
$stats = [
  ['people',           'Pengguna',       $stats[0][2], 'akun pengguna terdaftar',  'blue'],
  ['person-heart',     'Konselor',       $stats[1][2], 'konselor di direktori',    'purple'],
  ['journal-richtext', 'Artikel terbit', $stats[2][2], 'tayang di website',        'green'],
  ['journal',          'Artikel draft',  $stats[3][2], 'belum dipublikasikan',     'yellow'],
];
$actLabel = ['login' => 'Login pengguna', 'admin_login' => 'Login admin', 'register' => 'Pendaftaran akun', 'mood_create' => 'Catatan mood dibuat',
  'journal_create' => 'Jurnal dibuat', 'assessment_save' => 'Hasil cek kondisi disimpan', 'article_view' => 'Artikel dibaca'];
$topMax = $top ? max(array_map(fn($t) => (int)$t['c'], $top)) : 1;
$quick = [['journal-richtext', 'Kelola artikel', 'admin/articles.php', 'green'], ['person-heart', 'Kelola konselor', 'admin/counselors.php', 'purple'],
  ['envelope', 'Pesan masuk' . ($unreadMsg ? " ($unreadMsg baru)" : ''), 'admin/messages.php', 'yellow'], ['bar-chart', 'Laporan', 'admin/reports.php', 'blue']];
admin_header('Dashboard', 'dashboard');
?>
<div class="adm-head">
  <div class="adm-head-main">
    <span class="adm-head-ic" aria-hidden="true"><i class="bi bi-speedometer2"></i></span>
    <h1 class="adm-title">Dashboard</h1>
  </div>
  <span class="adm-date"><i class="bi bi-calendar3" aria-hidden="true"></i> <?= e(fmt_date(date('Y-m-d'))) ?></span>
</div>

<div class="row g-3 mb-3"><?php foreach ($stats as [$ic, $l, $v, $note, $th]): ?>
  <div class="col-6 col-xl-3"><div class="card adm-stat adm-hover adm-<?= $th ?> h-100"><div class="card-body">
    <span class="adm-stat-ic" aria-hidden="true"><i class="bi bi-<?= $ic ?>"></i></span>
    <div class="adm-stat-body"><small class="adm-stat-lab"><?= e($l) ?></small><div class="adm-stat-val"><?= (int)$v ?></div><small class="adm-stat-note"><?= e($note) ?></small></div>
  </div></div></div>
<?php endforeach; ?></div>

<div class="adm-quick">
  <?php foreach ($quick as [$ic, $lb, $href, $th]): ?>
  <a class="adm-quick-btn adm-<?= $th ?>" href="<?= url($href) ?>"><span class="adm-quick-ic" aria-hidden="true"><i class="bi bi-<?= $ic ?>"></i></span><span><?= e($lb) ?></span><i class="bi bi-arrow-right adm-quick-go" aria-hidden="true"></i></a>
  <?php endforeach; ?>
</div>

<div class="row g-3 mt-0">
  <div class="col-xl-6"><div class="card adm-hover h-100"><div class="card-body">
    <h2 class="adm-card-title"><span class="adm-chip adm-blue" aria-hidden="true"><i class="bi bi-person-plus"></i></span> Pendaftaran pengguna <small>30 hari</small></h2><canvas id="reg" data-chart="bar" height="130"></canvas></div></div></div>
  <div class="col-xl-6"><div class="card adm-hover h-100"><div class="card-body">
    <h2 class="adm-card-title"><span class="adm-chip adm-yellow" aria-hidden="true"><i class="bi bi-activity"></i></span> Aktivitas website <small>14 hari</small></h2><canvas id="act" height="130"></canvas></div></div></div>
</div>

<div class="card adm-hover mt-3"><div class="card-body">
  <h2 class="adm-card-title"><span class="adm-chip adm-green" aria-hidden="true"><i class="bi bi-list-stars"></i></span> Aktivitas 7 hari terakhir</h2>
  <?php if (!$top): ?><p class="text-secondary mb-2">Belum ada aktivitas.</p>
  <?php else: ?><ul class="adm-rank"><?php foreach ($top as $t): $c = (int)$t['c']; ?>
    <li><span class="adm-rank-name"><?= e($actLabel[$t['action']] ?? $t['action']) ?></span>
      <span class="adm-rank-bar" aria-hidden="true"><span style="width:<?= max(4, (int)round($c / $topMax * 100)) ?>%"></span></span>
      <strong class="adm-rank-val"><?= $c ?></strong></li><?php endforeach; ?></ul><?php endif; ?>
  <small class="text-secondary d-block mt-2">Aktivitas terakhir: <?= $last ? e($last) : '-' ?>. Statistik hanya agregat; isi jurnal dan jawaban refleksi tidak ditampilkan.</small>
</div></div>

<?= fade_script() ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const grid={color:'#EEF3FA'}, opt={maintainAspectRatio:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0},grid:grid,border:{display:false}},x:{grid:{display:false}}}};
const mkc=(id,type,cfg)=>type==='bar'&&window.mcBar?mcBar(id,cfg):new Chart(document.getElementById(id),cfg);
const mk=(id,rows,label,color,fill,type)=>mkc(id,type,{type,data:{labels:rows.map(r=>r.d.slice(5)),datasets:[{label,data:rows.map(r=>+r.c),borderColor:color,backgroundColor:fill,fill:type==='line',tension:.35,borderWidth:type==='line'?2.5:0,borderRadius:8,maxBarThickness:22,pointRadius:type==='line'?4:0,pointBackgroundColor:'#fff',pointBorderColor:color,pointBorderWidth:2}]},options:opt});
mk('reg',<?= json_encode($reg) ?>,'Pengguna baru','#249BFA','#249BFA','bar'); mk('act',<?= json_encode($act) ?>,'Jumlah aktivitas','#E0A100','rgba(255,189,39,.18)','line');
</script>
<?php admin_footer();
