<?php
$pageTitle = 'Mood Tracker';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/feature_page.php';
require_user(); $uid = user_id(); $M = moods();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? '';
    if ($act === 'delete') {
        db()->prepare('DELETE FROM mood_entries WHERE id=? AND user_id=?')->execute([(int)$_POST['id'], $uid]);
        flash('success', 'Catatan dihapus.'); redirect('mood-tracker.php');
    }
    $mood = $_POST['mood'] ?? ''; $date = $_POST['entry_date'] ?? ''; $note = trim($_POST['note'] ?? '');
    if (!isset($M[$mood]) || !valid_date($date) || mb_strlen($note) > 1000) {
        flash('danger', 'Data tidak valid. Pilih mood, tanggal (tidak boleh di masa depan), dan catatan maks. 1000 karakter.');
        redirect('mood-tracker.php');
    }
    if ($act === 'update') {
        db()->prepare('UPDATE mood_entries SET mood=?, entry_date=?, note=? WHERE id=? AND user_id=?')
            ->execute([$mood, $date, $note ?: null, (int)$_POST['id'], $uid]);
        flash('success', 'Catatan diperbarui.');
    } else {
        db()->prepare('INSERT INTO mood_entries (user_id, mood, entry_date, note) VALUES (?,?,?,?)')->execute([$uid, $mood, $date, $note ?: null]);
        log_activity($uid, 'mood_create'); flash('success', 'Mood tercatat. Terima kasih sudah meluangkan waktu untuk dirimu');
    }
    redirect('mood-tracker.php');
}

$edit = null;
if (isset($_GET['edit'])) { $s = db()->prepare('SELECT * FROM mood_entries WHERE id=? AND user_id=?'); $s->execute([(int)$_GET['edit'], $uid]); $edit = $s->fetch() ?: null; }

$range = (int)($_GET['range'] ?? 7);
$days = in_array($range, [7, 30, 90], true) ? $range : 7;
$chart = mood_chart_data($uid, $days);
$top = array_search(max($chart['counts']), $chart['counts']); $totalEntries = array_sum($chart['counts']); $streak = mood_streak($uid);

$s = db()->prepare('SELECT * FROM mood_entries WHERE user_id=? ORDER BY entry_date DESC, id DESC LIMIT 30'); $s->execute([$uid]); $history = $s->fetchAll();
$loggedToday = $history && $history[0]['entry_date'] === date('Y-m-d');
require __DIR__ . '/includes/header.php';
?>
<div class="feat-page feat-yellow">
<div class="container feat-narrow mt-4">
  <?php feature_head('mood', 'Mood Tracker', $loggedToday ? 'Mood hari ini sudah tercatat. Kamu bisa menambah catatan lain atau melihat polanya di bawah.' : 'Luangkan sebentar untuk mengenali perasaanmu hari ini. Tidak ada jawaban yang salah.'); ?>
  <div class="mood-stack">
    <div class="card mood-form-card" id="mood-form"><div class="card-body p-3 p-md-4">
      <h2 class="feat-card-title"><span class="feat-chip"><i class="bi bi-<?= $edit ? 'pencil-square' : 'heart-pulse' ?>" aria-hidden="true"></i></span> <?= $edit ? 'Edit catatan' : 'Bagaimana perasaanmu?' ?></h2>
      <form method="post"><?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
        <div class="row g-2 mb-3">
          <?php foreach ($M as $k => [$ico, $lab]): ?>
          <div class="col-4 col-sm-2"><input type="radio" class="btn-check" name="mood" id="m-<?= $k ?>" value="<?= $k ?>" <?= ($edit['mood'] ?? '') === $k ? 'checked' : '' ?> required>
            <label class="mood-opt mood-<?= e($k) ?>" for="m-<?= $k ?>"><i class="bi bi-<?= e($ico) ?> mood-emo" aria-hidden="true"></i><small><?= e($lab) ?></small></label></div>
          <?php endforeach; ?>
        </div>
        <div class="mb-3"><label class="form-label" for="d">Tanggal</label>
          <input class="form-control" type="date" id="d" name="entry_date" max="<?= date('Y-m-d') ?>" value="<?= e($edit['entry_date'] ?? date('Y-m-d')) ?>" required></div>
        <div class="mb-3"><label class="form-label" for="n">Catatan <small class="text-secondary">(opsional)</small></label>
          <textarea class="form-control" id="n" name="note" rows="3" maxlength="1000"><?= e($edit['note'] ?? '') ?></textarea></div>
        <button class="btn btn-primary rounded-pill px-4"><?= $edit ? 'Simpan perubahan' : 'Simpan' ?></button>
        <?php if ($edit): ?><a class="btn btn-link" href="<?= url('mood-tracker.php') ?>">Batal</a><?php endif; ?>
      </form></div></div>

    <div class="card"><div class="card-body p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h2 class="feat-card-title mb-0"><span class="feat-chip"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></span> Grafik suasana hati</h2>
          <div class="btn-group btn-group-sm"><?php foreach ([7 => 'Minggu', 30 => 'Bulan', 90 => '3 Bulan'] as $d => $l): ?>
            <a class="btn btn-outline-primary <?= $days === $d ? 'active' : '' ?>" href="?range=<?= $d ?>"><?= $l ?></a><?php endforeach; ?></div>
        </div>
        <?php if ($totalEntries === 0): ?>
          <div class="text-center text-secondary py-4"><i class="bi bi-emoji-smile fs-1"></i>
            <?php if ($history): ?>
              <p class="mt-2 mb-1">Belum ada catatan pada periode ini.</p>
              <p class="small mb-3">Coba pilih rentang yang lebih panjang, atau catat perasaanmu hari ini.</p>
            <?php else: ?>
              <p class="mt-2 mb-1 fw-semibold text-body">Mulai dengan satu catatan kecil</p>
              <p class="small mb-3">Pilih mood hari ini, dan polanya akan mulai terlihat di sini.</p>
            <?php endif; ?>
            <a class="btn btn-primary btn-sm" href="#mood-form" onclick="document.getElementById('m-senang').focus({preventScroll:true})"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Catat mood<?= $history ? '' : ' pertamamu' ?></a>
          </div>
        <?php else: ?>
          <canvas id="line" height="110"></canvas>
          <p class="small text-secondary mt-3 mb-0">Grafik bersifat deskriptif (skala 1 = sedih … 5 = senang) dan bukan alat diagnosis.</p>
        <?php endif; ?>
    </div></div>

    <div class="card"><div class="card-body p-3 p-md-4">
        <h2 class="feat-card-title mb-3"><span class="feat-chip"><i class="bi bi-bar-chart-line" aria-hidden="true"></i></span> Ringkasan</h2>
        <div class="row g-2 text-center">
          <div class="col-4"><div class="mood-stat"><i class="bi bi-journal-check mood-stat-ic" aria-hidden="true"></i><div class="mood-stat-val"><?= $totalEntries ?></div><div class="mood-stat-lab">catatan dalam <?= $days ?> hari</div></div></div>
          <div class="col-4"><div class="mood-stat"><i class="bi bi-star mood-stat-ic" aria-hidden="true"></i><div class="mood-stat-val"><?= $totalEntries ? '<i class="bi bi-' . e($M[$top][0]) . '" aria-hidden="true"></i>' : '–' ?></div><div class="mood-stat-lab"><?= $totalEntries ? 'paling sering: ' . e($M[$top][1]) : 'belum ada data' ?></div></div></div>
          <div class="col-4"><div class="mood-stat"><i class="bi bi-fire mood-stat-ic" aria-hidden="true"></i><div class="mood-stat-val"><?= $streak ?></div><div class="mood-stat-lab">hari beruntun</div></div></div>
        </div>
    </div></div>
  </div>

  <div class="d-flex justify-content-between align-items-baseline mt-4">
    <h2 class="feat-section-title mb-0"><i class="bi bi-clock-history" aria-hidden="true"></i> Riwayat</h2><?php if ($history): ?><small class="text-secondary"><?= count($history) ?> catatan terakhir</small><?php endif; ?></div>
  <?php if (!$history): ?><div class="text-secondary mt-2">Belum ada riwayat.</div><?php else: ?>
  <ol class="mood-timeline"><?php foreach ($history as $h): $k = $h['mood']; ?>
    <li class="mood-tl-item mood-<?= e($k) ?><?= ($edit && (int)$edit['id'] === (int)$h['id']) ? ' is-editing' : '' ?>">
      <span class="mood-tl-badge" aria-hidden="true"><i class="bi bi-<?= e($M[$k][0]) ?>"></i></span>
      <div class="mood-tl-card">
        <div class="mood-tl-top">
          <div><strong class="mood-tl-label"><?= e($M[$k][1]) ?></strong><time class="mood-tl-date" datetime="<?= e($h['entry_date']) ?>"><?= e(fmt_date($h['entry_date'])) ?></time></div>
          <div class="mood-tl-actions">
            <a class="btn" href="?edit=<?= (int)$h['id'] ?>#mood-form" aria-label="Edit catatan <?= e(fmt_date($h['entry_date'])) ?>" title="Edit"><i class="bi bi-pencil"></i></a>
            <button type="button" class="btn btn-del" data-bs-toggle="modal" data-bs-target="#del" data-id="<?= (int)$h['id'] ?>" aria-label="Hapus catatan <?= e(fmt_date($h['entry_date'])) ?>" title="Hapus"><i class="bi bi-trash"></i></button>
          </div>
        </div>
        <?php if ($h['note']): ?><p class="mood-tl-note"><?= nl2br(e($h['note'])) ?></p><?php endif; ?>
      </div>
    </li><?php endforeach; ?>
  </ol><?php endif; ?>
  <?php feature_switch('mood'); ?>
</div>
</div>

<div class="modal fade" id="del" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content"><?= csrf_field() ?>
  <input type="hidden" name="action" value="delete"><input type="hidden" name="id" id="del-id">
  <div class="modal-body p-4"><h5>Hapus catatan ini?</h5><p class="text-secondary mb-0">Tindakan ini tidak dapat dibatalkan.</p></div>
  <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Hapus</button></div></form></div></div>

<?= fade_script() ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.getElementById('del').addEventListener('show.bs.modal',ev=>document.getElementById('del-id').value=ev.relatedTarget.dataset.id);
const L=<?= json_encode($chart['labels']) ?>, V=<?= json_encode($chart['values']) ?>;
const SC={1:'#4F86C6',2:'#8D6FD6',3:'#8794A8',4:'#3DBE84',5:'#F5B301'}, EMO={1:'Sedih',2:'Lelah/Cemas',3:'Biasa',4:'Tenang',5:'Senang'};
if(L.length) new Chart(document.getElementById('line'),{type:'line',data:{labels:L,datasets:[{label:'Skor suasana hati (rata-rata harian)',data:V,borderColor:'#1672C4',backgroundColor:'rgba(36,155,250,.12)',fill:true,tension:.35,borderWidth:2.5,pointRadius:6,pointHoverRadius:8,pointBorderColor:'#fff',pointBorderWidth:2,pointBackgroundColor:V.map(v=>SC[Math.round(v)])}]},
 options:{scales:{y:{min:1,max:5,ticks:{stepSize:1,callback:v=>EMO[v]||v}},x:{grid:{display:false}}},plugins:{legend:{display:false}}}});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
