<?php
// Ruang chat konselor dengan satu pengguna
require_once __DIR__ . '/../includes/counselor_layout.php';
ensure_counselor_schema();
require_counselor();
$me = current_counselor();
if (!$me) { unset($_SESSION['counselor_id']); redirect('counselor/login.php'); }
$s = db()->prepare('SELECT c.id, c.counselor_archived_at, u.username FROM chat_conversations c JOIN users u ON u.id=c.user_id WHERE c.id=? AND c.counselor_id=?');
$s->execute([(int)($_GET['id'] ?? 0), (int)$me['id']]);
$c = $s->fetch();
if (!$c) { flash('warning', 'Percakapan tidak ditemukan.'); redirect('counselor/inbox.php'); }
// Arsipkan / buka kembali (riwayat tidak pernah dihapus; percakapan juga terbuka otomatis saat pengguna menulis lagi)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['archive', 'unarchive'], true)) {
    csrf_check();
    if ($_POST['action'] === 'archive') {
        db()->prepare('UPDATE chat_conversations SET counselor_archived_at=NOW() WHERE id=? AND counselor_id=?')->execute([(int)$c['id'], (int)$me['id']]);
        flash('success', 'Percakapan dipindah ke arsip. Akan terbuka lagi bila pengguna menghubungi kembali.');
        redirect('counselor/inbox.php');
    }
    db()->prepare('UPDATE chat_conversations SET counselor_archived_at=NULL WHERE id=? AND counselor_id=?')->execute([(int)$c['id'], (int)$me['id']]);
    flash('success', 'Percakapan dibuka kembali dari arsip.');
    redirect('counselor/chat.php?id=' . (int)$c['id']);
}
$who = $c['username'] ?: 'Pengguna';
counselor_header('Chat dengan ' . $who, $me, 'inbox');
?>
<div>
  <?php chat_render_ui([
      'conv' => (int)$c['id'], 'as' => 'counselor', 'back' => url('counselor/inbox.php'),
      'name' => $who, 'sub' => 'Pengguna MindCare' . ($c['counselor_archived_at'] ? ' · Diarsipkan' : ''), 'photo' => null, 'menu' => 'counselor', 'archived' => (bool)$c['counselor_archived_at'],
      'note' => 'Jaga kerahasiaan percakapan. Jika pengguna tampak dalam bahaya, arahkan ia menghubungi 112 atau orang terdekat.',
      'empty' => 'Belum ada pesan.',
  ]); ?>
</div>
<?php counselor_footer($me);
