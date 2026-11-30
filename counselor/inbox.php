<?php
// Kotak masuk konselor: daftar percakapan dengan pengguna
require_once __DIR__ . '/../includes/counselor_layout.php';
ensure_counselor_schema();
require_counselor();
$me = current_counselor();
if (!$me) { unset($_SESSION['counselor_id']); flash('warning', 'Akun konselor tidak aktif.'); redirect('counselor/login.php'); }
$tab = (($_GET['tab'] ?? '') === 'arsip') ? 'arsip' : 'aktif';
// Hanya pesan yang belum disembunyikan konselor; balasan otomatis tidak dihitung sebagai balasan terakhir
$vis = 'deleted_by_counselor_at IS NULL';
$s = db()->prepare("SELECT c.id AS conv, u.username, u.full_name, c.counselor_archived_at,
    (SELECT CASE WHEN unsent_at IS NOT NULL THEN 'Pesan dihapus' WHEN attachment IS NULL THEN body ELSE CONCAT('[Gambar] ', body) END FROM chat_messages WHERE conversation_id=c.id AND $vis AND is_auto=0 ORDER BY id DESC LIMIT 1) AS last_body,
    (SELECT sender FROM chat_messages WHERE conversation_id=c.id AND $vis AND is_auto=0 ORDER BY id DESC LIMIT 1) AS last_sender,
    (SELECT created_at FROM chat_messages WHERE conversation_id=c.id AND $vis AND is_auto=0 ORDER BY id DESC LIMIT 1) AS last_at,
    (SELECT COUNT(*) FROM chat_messages WHERE conversation_id=c.id AND sender='user' AND read_at IS NULL AND $vis AND unsent_at IS NULL) AS unread
    FROM chat_conversations c JOIN users u ON u.id=c.user_id
    WHERE c.counselor_id=? AND EXISTS (SELECT 1 FROM chat_messages WHERE conversation_id=c.id AND $vis)
    ORDER BY COALESCE(c.last_message_at, c.created_at) DESC");
$s->execute([(int)$me['id']]);
$all = $s->fetchAll();
$nAktif = count(array_filter($all, fn($r) => $r['counselor_archived_at'] === null));
$nArsip = count($all) - $nAktif;
$rows = array_values(array_filter($all, fn($r) => ($r['counselor_archived_at'] !== null) === ($tab === 'arsip')));
$totalUnread = array_sum(array_map(fn($r) => (int)$r['unread'], $rows));
counselor_header('Kotak Masuk', $me, 'inbox');
?>
<div class="adm-head">
  <div class="adm-head-main">
    <span class="adm-head-ic" aria-hidden="true"><i class="bi bi-chat-dots"></i></span>
    <h1 class="adm-title">Kotak Masuk</h1>
  </div>
  <div class="adm-pills">
    <span class="adm-pill"><i class="bi bi-people" aria-hidden="true"></i> <?= count($rows) ?> percakapan <?= $tab === 'arsip' ? 'diarsipkan' : 'aktif' ?></span>
    <?php if ($totalUnread): ?><span class="adm-pill adm-pill-warn"><i class="bi bi-envelope-exclamation" aria-hidden="true"></i> <?= $totalUnread ?> belum dibaca</span><?php endif; ?>
  </div>
</div>
<ul class="chat-tabs list-unstyled" role="tablist" aria-label="Filter percakapan">
  <li><a class="chat-tab<?= $tab === 'aktif' ? ' active' : '' ?>" href="<?= url('counselor/inbox.php') ?>"<?= $tab === 'aktif' ? ' aria-current="page"' : '' ?>><i class="bi bi-chat-dots" aria-hidden="true"></i> Aktif <span class="chat-tab-n"><?= $nAktif ?></span></a></li>
  <li><a class="chat-tab<?= $tab === 'arsip' ? ' active' : '' ?>" href="<?= url('counselor/inbox.php?tab=arsip') ?>"<?= $tab === 'arsip' ? ' aria-current="page"' : '' ?>><i class="bi bi-archive" aria-hidden="true"></i> Arsip <span class="chat-tab-n"><?= $nArsip ?></span></a></li>
</ul>
<?php if (!$rows): ?>
  <div class="card"><div class="card-body"><div class="adm-empty adm-empty-lg"><span class="adm-empty-ic" aria-hidden="true"><i class="bi bi-<?= $tab === 'arsip' ? 'archive' : 'chat-dots' ?>"></i></span>
    <?php if ($tab === 'arsip'): ?><p class="fw-semibold mb-1">Arsip kosong</p><p class="small mb-0">Percakapan yang sudah selesai bisa diarsipkan dari ruang chat. Riwayatnya tidak dihapus.</p>
    <?php else: ?><p class="fw-semibold mb-1">Belum ada pesan masuk</p><p class="small mb-0">Saat pengguna mengirim pesan, percakapannya akan muncul di sini.</p><?php endif; ?></div></div></div>
<?php else: ?>
  <div class="card"><div class="card-body p-3">
    <ul class="chat-list list-unstyled mb-0">
    <?php foreach ($rows as $r): $who = $r['username'] ?: 'Pengguna #' . (int)$r['conv']; ?>
    <li><a class="chat-item<?= (int)$r['unread'] > 0 ? ' is-unread' : '' ?>" href="<?= url('counselor/chat.php?id=' . (int)$r['conv']) ?>">
      <span class="chat-avatar chat-avatar-ph"><i class="bi bi-person-fill"></i></span>
      <span class="chat-item-main"><strong><?= e($who) ?></strong>
        <span class="chat-item-last"><?= $r['last_body'] !== null ? (($r['last_sender'] === 'counselor' ? 'Kamu: ' : '') . e(mb_strimwidth($r['last_body'], 0, 90, '…'))) : '' ?></span></span>
      <span class="chat-item-meta"><?= $r['last_at'] ? e(date('d/m H:i', strtotime($r['last_at']))) : '' ?><?php if ((int)$r['unread'] > 0): ?><span class="admin-badge"><?= (int)$r['unread'] ?></span><?php endif; ?></span>
      <i class="bi bi-chevron-right chat-item-go" aria-hidden="true"></i>
    </a></li>
    <?php endforeach; ?>
    </ul>
  </div></div>
<?php endif; ?>
<?php counselor_footer($me);
