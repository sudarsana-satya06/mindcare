<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/feature_page.php';
require_user(); $uid = user_id();
$u = current_user(); if (!$u) { destroy_session(); session_start(); redirect('login.php'); }
$M = moods();

function qrun(string $sql, int $uid): PDOStatement { $s = db()->prepare($sql); $s->execute([$uid]); return $s; }
$jCount = (int)qrun('SELECT COUNT(*) FROM journals WHERE user_id=?', $uid)->fetchColumn();
$mCount = (int)qrun('SELECT COUNT(*) FROM mood_entries WHERE user_id=?', $uid)->fetchColumn();
$last = qrun('SELECT mood, entry_date FROM mood_entries WHERE user_id=? ORDER BY entry_date DESC, id DESC LIMIT 1', $uid)->fetch();
$chart = mood_chart_data($uid, 7);
$articles = db()->query('SELECT title, slug, summary FROM articles WHERE status="published" ORDER BY published_at DESC LIMIT 3')->fetchAll();
$counselor = db()->query('SELECT COUNT(*) FROM counselors WHERE is_active=1')->fetchColumn();

// ---- Chat dengan Konselor (digabung ke dashboard) ----
ensure_counselor_schema();
$kid = (int)($_GET['c'] ?? 0); $room = null;
if ($kid > 0) {
    $s = db()->prepare('SELECT id, name, job_title, photo, schedule FROM counselors WHERE id=? AND is_active=1 AND login_username IS NOT NULL AND password_hash IS NOT NULL');
    $s->execute([$kid]); $k = $s->fetch();
    if (!$k) { flash('warning', 'Konselor ini belum membuka layanan chat.'); redirect('index.php#konselor'); }
    // Buka percakapan (dibuat otomatis saat pertama kali)
    db()->prepare('INSERT IGNORE INTO chat_conversations (user_id, counselor_id) VALUES (?, ?)')->execute([$uid, $kid]);
    $q = db()->prepare('SELECT id FROM chat_conversations WHERE user_id=? AND counselor_id=?');
    $q->execute([$uid, $kid]); $conv = (int)$q->fetchColumn();
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['delete', 'clear'], true)) {
        csrf_check();
        // Hanya penanda waktu; baris pesan tidak dihapus dan konselor tetap bisa melihat riwayatnya.
        // "Hapus untukku" juga menyembunyikan percakapan dari daftar; datanya dibuang permanen setelah masa simpan (CHAT_RETENTION_DAYS).
        if ($_POST['action'] === 'delete') {
            chat_user_clear($conv, true);
            flash('success', 'Percakapan dihapus untukmu. Konselor masih dapat melihat riwayatnya, dan datanya dibuang permanen setelah ' . CHAT_RETENTION_DAYS . ' hari.');
            redirect('dashboard.php#chat');
        }
        chat_user_clear($conv, false);
        flash('success', 'Chat dibersihkan dari tampilanmu. Konselor tetap dapat melihat riwayatnya.');
        redirect('dashboard.php?c=' . $kid . '#chat');
    }
    // Membuka kembali percakapan yang pernah "dihapus untukku": mulai dari kosong, riwayat lama tetap tersembunyi
    db()->prepare('UPDATE chat_conversations SET user_hidden_at=NULL WHERE id=? AND user_id=?')->execute([$conv, $uid]);
    chat_mark_read($conv, 'user'); // agar penanda pesan baru di navbar langsung hilang
    $room = ['conv' => $conv, 'k' => $k];
}
if (random_int(1, 25) === 1) chat_purge_expired(); // pembersihan berkala data yang sudah melewati masa simpan
$s = db()->prepare("SELECT c.id AS conv, k.id AS kid, k.name, k.job_title, k.photo, k.schedule,
    (SELECT CASE WHEN unsent_at IS NOT NULL THEN 'Pesan dihapus' WHEN attachment IS NULL THEN body ELSE CONCAT('[Gambar] ', body) END FROM chat_messages WHERE conversation_id=c.id AND deleted_by_user_at IS NULL ORDER BY id DESC LIMIT 1) AS last_body,
    (SELECT sender FROM chat_messages WHERE conversation_id=c.id AND deleted_by_user_at IS NULL ORDER BY id DESC LIMIT 1) AS last_sender,
    (SELECT created_at FROM chat_messages WHERE conversation_id=c.id AND deleted_by_user_at IS NULL ORDER BY id DESC LIMIT 1) AS last_at,
    (SELECT COUNT(*) FROM chat_messages WHERE conversation_id=c.id AND sender='counselor' AND read_at IS NULL AND deleted_by_user_at IS NULL AND unsent_at IS NULL) AS unread
    FROM chat_conversations c JOIN counselors k ON k.id=c.counselor_id
    WHERE c.user_id=? AND c.user_hidden_at IS NULL ORDER BY COALESCE(c.last_message_at, c.created_at) DESC");
$s->execute([$uid]); $chatRows = $s->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<div class="feat-page feat-blue dash-page">
<div class="container dash-narrow mt-4">
  <div class="dash-hello">
    <div class="dash-hello-main">
      <a class="dash-avatar-link" href="<?= url('profile.php') ?>" title="Atur foto profil" aria-label="Buka profil dan atur foto profil">
        <img class="dash-avatar" src="<?= e(avatar_url($u['avatar'] ?? null, $u['avatar_default'] ?? null)) ?>" alt="" width="56" height="56">
      </a>
      <div>
        <h1 class="dash-hello-title">Halo, <?= e(explode(' ', $u['full_name'])[0]) ?></h1>
        <p class="dash-hello-sub">Bagaimana perasaanmu hari ini?</p>
      </div>
    </div>
    <a class="btn btn-outline-primary btn-sm feat-back" href="<?= url('index.php') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Beranda</a>
  </div>

  <div class="row g-3">
    <div class="col-lg-8">
      <div class="dash-stack">
        <div class="row g-3">
          <div class="col-4"><div class="card dash-stat feat-yellow"><div class="card-body">
            <span class="dash-stat-ic" aria-hidden="true"><i class="bi bi-<?= $last ? e($M[$last['mood']][0]) : 'emoji-smile' ?>"></i></span>
            <small class="dash-stat-lab">Mood terakhir</small>
            <div class="dash-stat-val dash-stat-val-sm"><?= $last ? e($M[$last['mood']][1]) : '—' ?></div>
            <small class="dash-stat-note"><?= $last ? e(fmt_date($last['entry_date'])) : 'Belum ada catatan' ?></small></div></div></div>
          <div class="col-4"><div class="card dash-stat feat-blue"><div class="card-body">
            <span class="dash-stat-ic" aria-hidden="true"><i class="bi bi-journal-check"></i></span>
            <small class="dash-stat-lab">Catatan mood</small>
            <div class="dash-stat-val"><?= $mCount ?></div></div></div></div>
          <div class="col-4"><div class="card dash-stat feat-green"><div class="card-body">
            <span class="dash-stat-ic" aria-hidden="true"><i class="bi bi-journal-text"></i></span>
            <small class="dash-stat-lab">Jurnal dibuat</small>
            <div class="dash-stat-val"><?= $jCount ?></div></div></div></div>
        </div>

        <div class="card"><div class="card-body p-3 p-md-4">
          <h2 class="feat-card-title"><span class="feat-chip"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></span> Suasana hati 7 hari terakhir</h2>
          <?php if (!$chart['labels']): ?><div class="text-center text-secondary py-4"><i class="bi bi-emoji-smile fs-1" aria-hidden="true"></i><p class="mt-2 mb-0 small">Belum ada data. <a href="<?= url('mood-tracker.php') ?>">Catat mood pertamamu</a>.</p></div>
          <?php else: ?><canvas id="c" height="110"></canvas><small class="text-secondary d-block mt-2">Grafik deskriptif, bukan diagnosis.</small><?php endif; ?>
        </div></div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card dash-quick h-100"><div class="card-body p-3 p-md-4">
        <h2 class="feat-card-title"><span class="feat-chip"><i class="bi bi-lightning-charge" aria-hidden="true"></i></span> Akses cepat</h2>
        <div class="dash-quick-list">
          <?php foreach (['cek', 'mood', 'jurnal'] as $fk): $d = feature_defs()[$fk]; ?>
          <a class="dash-quick-btn feat-<?= e($d['theme']) ?>" href="<?= url($d['file']) ?>">
            <span class="dash-quick-ic" aria-hidden="true"><i class="bi bi-<?= e($d['icon']) ?>"></i></span>
            <span class="dash-quick-name"><?= e($d['name']) ?></span>
            <i class="bi bi-arrow-right dash-quick-go" aria-hidden="true"></i>
          </a>
          <?php endforeach; ?>
        </div>
      </div></div>
    </div>

    <div class="col-12">
      <div class="card"><div class="card-body p-3 p-md-4">
        <h2 class="feat-card-title"><span class="feat-chip"><i class="bi bi-newspaper" aria-hidden="true"></i></span> Artikel untukmu</h2>
        <ul class="dash-articles">
          <?php foreach ($articles as $a): ?><li><a href="<?= url('article-detail.php?slug=' . urlencode($a['slug'])) ?>"><i class="bi bi-chevron-right" aria-hidden="true"></i><?= e($a['title']) ?></a></li><?php endforeach; ?>
        </ul>
        <p class="dash-counselor-note"><i class="bi bi-people" aria-hidden="true"></i> Butuh bicara dengan profesional? <a href="<?= url('counselors.php') ?>">Lihat informasi konselor</a> (<?= (int)$counselor ?> tersedia).</p>
      </div></div>
    </div>
  </div>
  <section class="dash-chat mt-4" id="chat" aria-labelledby="chat-title">
    <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-2">
      <h2 class="h4 fw-bold mb-0" id="chat-title">Chat dengan Konselor</h2>
      <a class="btn btn-outline-primary btn-sm" href="<?= url('index.php#konselor') ?>"><i class="bi bi-people" aria-hidden="true"></i> Pilih konselor</a>
    </div>
    <?php if ($room): $k = $room['k']; ?>
      <?php chat_render_ui([
          'conv' => $room['conv'], 'as' => 'user', 'back' => url('dashboard.php#chat'),
          'name' => $k['name'], 'sub' => $k['job_title'], 'photo' => $k['photo'] ? url('uploads/counselors/' . rawurlencode($k['photo'])) : null, 'menu' => 'user',
          'status' => chat_service_status($k['schedule'] ?? null),
          'note' => 'MindCare bukan layanan darurat. Jika kamu dalam bahaya atau butuh bantuan segera, hubungi 112 atau orang terdekat. Isi chat hanya bisa dibaca olehmu dan konselor ini.',
          'empty' => 'Belum ada pesan. Sapa ' . $k['name'] . ' dan ceritakan apa yang ingin kamu bicarakan.',
      ]); ?>
    <?php else: ?>
      <p class="text-secondary mb-3">Percakapanmu bersifat pribadi: hanya kamu dan konselor yang bisa membacanya.</p>
      <?php if (!$chatRows): ?>
        <div class="text-center text-secondary py-4"><i class="bi bi-chat-dots display-4"></i><p class="mt-2 mb-3">Belum ada percakapan.</p>
          <a class="btn btn-primary rounded-pill" href="<?= url('index.php#konselor') ?>">Temukan konselor</a></div>
      <?php else: ?>
      <ul class="chat-list list-unstyled mb-0">
        <?php foreach ($chatRows as $r): ?>
        <li><a class="chat-item" href="<?= url('dashboard.php?c=' . (int)$r['kid'] . '#chat') ?>">
          <?php if ($r['photo']): ?><img class="chat-avatar" src="<?= e(url('uploads/counselors/' . rawurlencode($r['photo']))) ?>" alt=""><?php else: ?><span class="chat-avatar chat-avatar-ph"><i class="bi bi-person-fill"></i></span><?php endif; ?>
          <span class="chat-item-main"><strong><?= e($r['name']) ?></strong> <small class="text-secondary"><?= e($r['job_title']) ?></small><?= kon_status_badge($r['schedule'] ?? null) ?>
            <span class="chat-item-last"><?= $r['last_body'] !== null ? (($r['last_sender'] === 'user' ? 'Kamu: ' : '') . e(mb_strimwidth($r['last_body'], 0, 90, '…'))) : 'Belum ada pesan' ?></span></span>
          <span class="chat-item-meta"><?= $r['last_at'] ? e(date('d/m H:i', strtotime($r['last_at']))) : '' ?><?php if ((int)$r['unread'] > 0): ?><span class="admin-badge"><?= (int)$r['unread'] ?></span><?php endif; ?></span>
        </a></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</div>
</div>
<?php if ($chart['labels']): ?>
<?= fade_script() ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>new Chart(document.getElementById('c'),{type:'line',data:{labels:<?= json_encode($chart['labels']) ?>,datasets:[{label:'Skor suasana hati (1=sedih … 5=senang)',data:<?= json_encode($chart['values']) ?>,borderColor:'#249BFA',backgroundColor:'#EAF5FF',fill:true,tension:.3}]},options:{scales:{y:{min:1,max:5,ticks:{stepSize:1}},x:{grid:{display:false}}},plugins:{legend:{display:false}}}});</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
