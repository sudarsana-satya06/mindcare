<?php
// Dashboard konselor: ringkasan percakapan (tata letak mengikuti dashboard admin)
require_once __DIR__ . '/../includes/counselor_layout.php';
ensure_counselor_schema();
require_counselor();
$me = current_counselor();
if (!$me) { unset($_SESSION['counselor_id']); flash('warning', 'Akun konselor tidak aktif.'); redirect('counselor/login.php'); }
$kid = (int)$me['id'];
$n = function (string $sql) use ($kid): int { $s = db()->prepare($sql); $s->execute([$kid]); return (int)$s->fetchColumn(); };
$convs  = $n("SELECT COUNT(*) FROM chat_conversations c WHERE c.counselor_id=? AND c.counselor_archived_at IS NULL AND EXISTS (SELECT 1 FROM chat_messages WHERE conversation_id=c.id AND deleted_by_counselor_at IS NULL)");
$unread = chat_unread_for_counselor($kid);
$in7    = $n("SELECT COUNT(*) FROM chat_messages m JOIN chat_conversations c ON c.id=m.conversation_id WHERE c.counselor_id=? AND m.sender='user' AND m.deleted_by_counselor_at IS NULL AND m.unsent_at IS NULL AND m.created_at >= CURDATE() - INTERVAL 6 DAY");
$out7   = $n("SELECT COUNT(*) FROM chat_messages m JOIN chat_conversations c ON c.id=m.conversation_id WHERE c.counselor_id=? AND m.sender='counselor' AND m.is_auto=0 AND m.unsent_at IS NULL AND m.created_at >= CURDATE() - INTERVAL 6 DAY");

$q = db()->prepare("SELECT DATE(m.created_at) d, m.sender, COUNT(*) c FROM chat_messages m JOIN chat_conversations c ON c.id=m.conversation_id WHERE c.counselor_id=? AND m.is_auto=0 AND m.unsent_at IS NULL AND m.deleted_by_counselor_at IS NULL AND m.created_at >= CURDATE() - INTERVAL 13 DAY GROUP BY d, m.sender");
$q->execute([$kid]); $raw = $q->fetchAll();
$days = []; for ($i = 13; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = ['in' => 0, 'out' => 0];
foreach ($raw as $r) if (isset($days[$r['d']])) $days[$r['d']][$r['sender'] === 'user' ? 'in' : 'out'] = (int)$r['c'];
$labels = array_map(fn($d) => substr($d, 5), array_keys($days));
$inV = array_column($days, 'in'); $outV = array_column($days, 'out');

$vis = 'deleted_by_counselor_at IS NULL';
$s = db()->prepare("SELECT c.id AS conv, u.username,
    (SELECT CASE WHEN unsent_at IS NOT NULL THEN 'Pesan dihapus' WHEN attachment IS NULL THEN body ELSE CONCAT('[Gambar] ', body) END FROM chat_messages WHERE conversation_id=c.id AND $vis AND is_auto=0 ORDER BY id DESC LIMIT 1) AS last_body,
    (SELECT sender FROM chat_messages WHERE conversation_id=c.id AND $vis AND is_auto=0 ORDER BY id DESC LIMIT 1) AS last_sender,
    (SELECT created_at FROM chat_messages WHERE conversation_id=c.id AND $vis AND is_auto=0 ORDER BY id DESC LIMIT 1) AS last_at,
    (SELECT COUNT(*) FROM chat_messages WHERE conversation_id=c.id AND sender='user' AND read_at IS NULL AND $vis AND unsent_at IS NULL) AS unread
    FROM chat_conversations c JOIN users u ON u.id=c.user_id
    WHERE c.counselor_id=? AND c.counselor_archived_at IS NULL AND EXISTS (SELECT 1 FROM chat_messages WHERE conversation_id=c.id AND $vis)
    ORDER BY COALESCE(c.last_message_at, c.created_at) DESC LIMIT 5");
$s->execute([$kid]); $recent = $s->fetchAll();
$photo = $me['photo'] ? url('uploads/counselors/' . rawurlencode($me['photo'])) : null;
$stats = [['chat-dots', 'Percakapan', $convs, 'dengan pengguna', 'blue'], ['envelope-exclamation', 'Belum dibaca', $unread, 'perlu dibalas', 'yellow'],
          ['box-arrow-in-down', 'Pesan masuk', $in7, '7 hari terakhir', 'purple'], ['send', 'Balasanmu', $out7, '7 hari terakhir', 'green']];
counselor_header('Dashboard', $me, 'dashboard');
?>
<div class="adm-hero">
  <?php if ($photo): ?><img class="adm-hero-photo" src="<?= e($photo) ?>" alt=""><?php else: ?><span class="adm-hero-photo adm-hero-ph"><i class="bi bi-person-fill"></i></span><?php endif; ?>
  <div class="adm-hero-body">
    <h1 class="adm-title">Halo, <?= e($me['name']) ?></h1>
  </div>
  <a class="btn btn-primary adm-hero-cta" href="<?= url('counselor/inbox.php') ?>"><i class="bi bi-chat-dots" aria-hidden="true"></i> Buka kotak masuk<?php if ($unread): ?><span class="adm-hero-badge"><?= (int)$unread ?></span><?php endif; ?></a>
</div>

<div class="row g-3 mb-3"><?php foreach ($stats as [$ic, $l, $v, $note, $th]): ?>
  <div class="col-6 col-xl-3"><div class="card adm-stat adm-hover adm-<?= $th ?> h-100"><div class="card-body">
    <span class="adm-stat-ic" aria-hidden="true"><i class="bi bi-<?= $ic ?>"></i></span>
    <div class="adm-stat-body"><small class="adm-stat-lab"><?= e($l) ?></small><div class="adm-stat-val"><?= (int)$v ?></div><small class="adm-stat-note"><?= e($note) ?></small></div>
  </div></div></div>
<?php endforeach; ?></div>

<div class="row g-3">
  <div class="col-xl-7"><div class="card adm-hover h-100"><div class="card-body">
    <h2 class="adm-card-title"><span class="adm-chip adm-blue" aria-hidden="true"><i class="bi bi-graph-up"></i></span> Aktivitas pesan <small>14 hari</small></h2><canvas id="act" height="130"></canvas></div></div></div>
  <div class="col-xl-5"><div class="card adm-hover h-100"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3 gap-2"><h2 class="adm-card-title mb-0"><span class="adm-chip adm-yellow" aria-hidden="true"><i class="bi bi-chat-left-text"></i></span> Percakapan terbaru</h2><a class="small fw-semibold text-decoration-none" href="<?= url('counselor/inbox.php') ?>">Lihat semua</a></div>
    <?php if (!$recent): ?><div class="adm-empty"><span class="adm-empty-ic" aria-hidden="true"><i class="bi bi-chat-dots"></i></span><p class="mb-0">Belum ada pesan masuk.</p></div>
    <?php else: ?><ul class="chat-list list-unstyled mb-0">
      <?php foreach ($recent as $r): $who = $r['username'] ?: 'Pengguna #' . (int)$r['conv']; ?>
      <li><a class="chat-item<?= (int)$r['unread'] > 0 ? ' is-unread' : '' ?>" href="<?= url('counselor/chat.php?id=' . (int)$r['conv']) ?>">
        <span class="chat-avatar chat-avatar-ph"><i class="bi bi-person-fill"></i></span>
        <span class="chat-item-main"><strong><?= e($who) ?></strong><span class="chat-item-last"><?= $r['last_body'] !== null ? (($r['last_sender'] === 'counselor' ? 'Kamu: ' : '') . e(mb_strimwidth($r['last_body'], 0, 50, '…'))) : '' ?></span></span>
        <span class="chat-item-meta"><?= $r['last_at'] ? e(date('d/m H:i', strtotime($r['last_at']))) : '' ?><?php if ((int)$r['unread'] > 0): ?><span class="admin-badge"><?= (int)$r['unread'] ?></span><?php endif; ?></span>
      </a></li><?php endforeach; ?></ul><?php endif; ?>
  </div></div></div>
</div>
<div class="feat-note feat-note-info adm-note mt-3 mb-0" role="note"><i class="bi bi-shield-heart" aria-hidden="true"></i><span>Jaga kerahasiaan percakapan. Jika pengguna tampak dalam bahaya, arahkan ia menghubungi 112 atau orang terdekat.</span></div>
<?= fade_script() ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('act'),{type:'line',data:{labels:<?= json_encode($labels) ?>,datasets:[
 {label:'Pesan masuk',data:<?= json_encode($inV) ?>,borderColor:'#249BFA',backgroundColor:'rgba(36,155,250,.12)',fill:true,tension:.35,borderWidth:2.5,pointRadius:3,pointBackgroundColor:'#fff',pointBorderColor:'#249BFA',pointBorderWidth:2},
 {label:'Balasanmu',data:<?= json_encode($outV) ?>,borderColor:'#E0A100',backgroundColor:'rgba(255,189,39,.14)',fill:true,tension:.35,borderWidth:2.5,pointRadius:3,pointBackgroundColor:'#fff',pointBorderColor:'#E0A100',pointBorderWidth:2}]},
 options:{plugins:{legend:{position:'bottom',labels:{usePointStyle:true,boxWidth:8}}},scales:{y:{beginAtZero:true,ticks:{precision:0},grid:{color:'#EEF3FA'},border:{display:false}},x:{grid:{display:false}}}}});
</script>
<?php counselor_footer($me);
