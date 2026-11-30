<?php
$pageTitle = 'Cek Kondisi';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/feature_page.php';
require_user(); $uid = user_id();

// Pertanyaan REFLEKSI umum (bukan instrumen klinis, tidak untuk diagnosis)
$questions = [
 'Dalam 2 minggu terakhir, seberapa sering kamu merasa sulit rileks?',
 'Seberapa sering pikiranmu terasa penuh atau sulit berhenti memikirkan sesuatu?',
 'Seberapa sering kamu merasa mudah lelah tanpa alasan yang jelas?',
 'Seberapa sering tidurmu terganggu (sulit tidur atau sering terbangun)?',
 'Seberapa sering kamu kehilangan minat pada hal yang biasanya kamu sukai?',
 'Seberapa sering kamu merasa sulit berkonsentrasi?',
 'Seberapa sering kamu merasa sendirian meski berada di dekat orang lain?',
 'Seberapa sering kamu merasa kewalahan dengan tuntutan sehari-hari?',
];
$options = [0 => 'Tidak pernah', 1 => 'Kadang-kadang', 2 => 'Sering', 3 => 'Hampir selalu'];
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'clear') {
        db()->prepare('DELETE FROM condition_assessments WHERE user_id=?')->execute([$uid]);
        flash('success', 'Riwayat refleksi dihapus.'); redirect('condition-check.php');
    }
    $total = 0; $ok = true;
    foreach ($questions as $i => $_) {
        $v = $_POST['q'][$i] ?? null;
        if (!isset($options[(int)$v]) || $v === null) { $ok = false; break; }
        $total += (int)$v;
    }
    if (!$ok) { flash('danger', 'Mohon jawab semua pertanyaan.'); redirect('condition-check.php'); }
    $max = count($questions) * 3;
    $level = $total <= $max * 0.33 ? 'rendah' : ($total <= $max * 0.66 ? 'sedang' : 'tinggi');
    $result = ['total' => $total, 'max' => $max, 'level' => $level];
    // Hanya skor + tingkat yang disimpan (bukan jawaban per pertanyaan), dan hanya jika disetujui
    if (!empty($_POST['consent'])) {
        db()->prepare('INSERT INTO condition_assessments (user_id, total_score, reflection_level) VALUES (?,?,?)')->execute([$uid, $total, $level]);
        log_activity($uid, 'assessment_save');
    }
}
$msg = [
 'rendah' => ['Hari-harimu tampaknya cukup terkendali', 'Dari jawabanmu, beban yang kamu rasakan belakangan ini tampak ringan. Tetap rawat dirimu dengan istirahat, aktivitas yang kamu suka, dan bercerita pada orang yang kamu percaya.'],
 'sedang' => ['Ada beberapa hal yang terasa berat', 'Jawabanmu menunjukkan ada beberapa hal yang cukup menguras tenagamu. Itu wajar dan banyak orang mengalaminya. Cobalah beri jeda untuk dirimu, dan pertimbangkan bercerita pada orang terdekat.'],
 'tinggi' => ['Banyak hal terasa berat belakangan ini', 'Terima kasih sudah jujur pada dirimu. Dari jawabanmu, kamu tampak sedang memikul cukup banyak beban. Kamu tidak harus menghadapinya sendirian; berbicara dengan konselor atau tenaga profesional bisa sangat membantu.'],
];
$lvMeta = ['rendah' => ['Ringan', 'emoji-smile', 'low'], 'sedang' => ['Sedang', 'cloud-sun', 'mid'], 'tinggi' => ['Berat', 'chat-heart', 'high']];
$s = db()->prepare('SELECT total_score, reflection_level, created_at FROM condition_assessments WHERE user_id=? ORDER BY created_at DESC LIMIT 10'); $s->execute([$uid]); $hist = $s->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<div class="feat-page feat-blue">
<div class="container feat-narrow mt-4">
<?php if ($result): [$ttl, $txt] = $msg[$result['level']]; [$lvLab, $lvIc, $lvCl] = $lvMeta[$result['level']]; $pct = (int)round($result['total'] / $result['max'] * 100); ?>
  <?php feature_head('cek', 'Cek Kondisi', 'Hasil refleksimu hari ini.'); ?>
  <div class="card cr cr-<?= $lvCl ?>"><div class="card-body p-4 p-md-5">
    <div class="cr-top">
      <span class="cr-ic" aria-hidden="true"><i class="bi bi-<?= $lvIc ?>"></i></span>
      <div><span class="cr-kicker">Hasil refleksimu</span><h2 class="cr-title"><?= e($ttl) ?></h2></div>
    </div>
    <p class="cr-text"><?= e($txt) ?></p>
    <div class="cr-meter" role="img" aria-label="Skor refleksi <?= $result['total'] ?> dari <?= $result['max'] ?>">
      <div class="cr-meter-top"><span>Skor refleksi</span><strong><?= $result['total'] ?> <small>/ <?= $result['max'] ?></small></strong></div>
      <div class="cr-bar"><span style="width:<?= max(4, $pct) ?>%"></span></div>
      <div class="cr-meter-scale"><span>Ringan</span><span>Sedang</span><span>Berat</span></div>
    </div>
    <p class="small text-secondary mb-3"><i class="bi bi-<?= !empty($_POST['consent']) ? 'check-circle' : 'info-circle' ?> me-1" aria-hidden="true"></i><?= !empty($_POST['consent']) ? 'Hasil ini disimpan ke riwayat pribadimu.' : 'Hasil ini tidak disimpan.' ?></p>
    <div class="feat-note" role="note"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span>Ini adalah alat refleksi dan edukasi, <strong>bukan diagnosis</strong> medis atau psikologis. Jika kamu merasa membutuhkan bantuan, silakan berkonsultasi dengan tenaga profesional.</span></div>
    <h3 class="cr-sub">Yang bisa kamu coba</h3>
    <div class="cr-actions">
      <a class="btn btn-outline-primary rounded-pill" href="<?= url('articles.php') ?>"><i class="bi bi-newspaper" aria-hidden="true"></i> Baca artikel</a>
      <a class="btn btn-outline-primary rounded-pill" href="<?= url('counselors.php') ?>"><i class="bi bi-chat-dots" aria-hidden="true"></i> Hubungi konselor</a>
    </div>
    <?php if ($result['level'] === 'tinggi'): ?><p class="cr-urgent"><i class="bi bi-telephone-outbound" aria-hidden="true"></i> Jika kamu berpikir untuk menyakiti dirimu atau dalam keadaan darurat, segera hubungi layanan darurat setempat atau orang terdekat.</p><?php endif; ?>
    <a class="cr-again" href="<?= url('condition-check.php') ?>"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Isi ulang</a>
  </div></div>
<?php else: ?>
  <?php feature_head('cek', 'Cek Kondisi', 'Jawab dengan jujur sesuai yang kamu rasakan. Tidak ada jawaban benar atau salah.'); ?>
  <form method="post" id="f"><?= csrf_field() ?>
    <div class="cq-progress" aria-live="polite">
      <div class="cq-progress-top"><span><strong id="cnt">0</strong> dari <?= count($questions) ?> pertanyaan dijawab</span><span id="pct">0%</span></div>
      <div class="progress" role="progressbar" aria-label="Progres pengisian" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="pg"><div class="progress-bar" id="bar" style="width:0"></div></div>
    </div>
    <?php foreach ($questions as $i => $qt): ?>
    <fieldset class="cq" id="cq<?= $i ?>">
      <span class="cq-no" aria-hidden="true"><span><?= $i + 1 ?></span><i class="bi bi-check-lg"></i></span>
      <div class="cq-body">
        <legend class="cq-text"><?= e($qt) ?></legend>
        <div class="cq-opts"><?php foreach ($options as $v => $lab): ?>
          <input type="radio" class="btn-check" name="q[<?= $i ?>]" id="q<?= $i . '_' . $v ?>" value="<?= $v ?>" required>
          <label class="cq-opt" for="q<?= $i . '_' . $v ?>"><?= e($lab) ?></label><?php endforeach; ?></div>
      </div>
    </fieldset>
    <?php endforeach; ?>
    <div class="cq-consent"><div class="form-check mb-0"><input class="form-check-input" type="checkbox" name="consent" value="1" id="cs">
      <label class="form-check-label small" for="cs">Saya setuju menyimpan <strong>skor dan tingkat hasil</strong> ini ke riwayat pribadi saya (jawaban per pertanyaan tidak disimpan). Boleh dikosongkan.</label></div></div>
    <button class="btn btn-primary rounded-pill px-4 cq-submit">Lihat hasil <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
  </form>
  <script>const f=document.getElementById('f'),bar=document.getElementById('bar'),pg=document.getElementById('pg'),cnt=document.getElementById('cnt'),pct=document.getElementById('pct'),n=<?= count($questions) ?>;
  f.addEventListener('change',()=>{const a=new Set([...f.querySelectorAll('input[type=radio]:checked')].map(i=>i.name));const v=Math.round(a.size/n*100);
    bar.style.width=v+'%';pct.textContent=v+'%';cnt.textContent=a.size;pg.setAttribute('aria-valuenow',v);
    f.querySelectorAll('.cq').forEach(q=>q.classList.toggle('is-done',!!q.querySelector('input:checked')));});</script>
  <?php if ($hist): ?>
  <div class="card cq-hist"><div class="card-body p-4">
    <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
      <h2 class="feat-card-title mb-0"><span class="feat-chip"><i class="bi bi-clock-history" aria-hidden="true"></i></span> Riwayat refleksi pribadi</h2>
      <form method="post" onsubmit="return confirm('Hapus seluruh riwayat refleksi?')"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash" aria-hidden="true"></i> Hapus riwayat</button></form>
    </div>
    <ul class="cq-hist-list"><?php foreach ($hist as $h): $m = $lvMeta[$h['reflection_level']] ?? $lvMeta['sedang']; ?>
      <li><span class="cq-hist-date"><?= e(fmt_date($h['created_at'])) ?></span><span class="cq-lv cq-lv-<?= $m[2] ?>"><?= e($m[0]) ?></span><span class="cq-hist-score">Skor <strong><?= (int)$h['total_score'] ?></strong>/<?= count($questions) * 3 ?></span></li><?php endforeach; ?></ul>
  </div></div>
  <?php endif; ?>
  <div class="feat-note feat-note-bottom" role="note"><i class="bi bi-info-circle" aria-hidden="true"></i><span>Fitur ini adalah <strong>alat refleksi dan edukasi</strong>, bukan diagnosis medis atau psikologis, dan tidak memberikan label gangguan apa pun.</span></div>
<?php endif; ?>
<?php feature_switch('cek'); ?>
</div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
