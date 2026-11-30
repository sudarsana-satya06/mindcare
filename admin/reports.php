<?php
require_once __DIR__ . '/../includes/admin_layout.php';
require_once __DIR__ . '/../includes/xlsx.php';
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-29 days')); $to = $_GET['to'] ?? date('Y-m-d');
if (!DateTime::createFromFormat('Y-m-d', $from)) $from = date('Y-m-d', strtotime('-29 days'));
if (!DateTime::createFromFormat('Y-m-d', $to)) $to = date('Y-m-d');
$g = ['day' => ['%Y-%m-%d', 'Harian'], 'week' => ['%x-W%v', 'Mingguan'], 'month' => ['%Y-%m', 'Bulanan']];
$gran = isset($g[$_GET['g'] ?? '']) ? $_GET['g'] : 'day'; $fmt = $g[$gran][0];

// Semua data AGREGAT (jumlah). Tidak ada isi jurnal / jawaban pribadi.
$sources = [
 'Pengguna baru' => 'SELECT DATE_FORMAT(created_at,"' . $fmt . '") p, COUNT(*) c FROM users WHERE role="user" AND DATE(created_at) BETWEEN ? AND ? GROUP BY p',
 'Entri mood'    => 'SELECT DATE_FORMAT(created_at,"' . $fmt . '") p, COUNT(*) c FROM mood_entries WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY p',
 'Jurnal dibuat' => 'SELECT DATE_FORMAT(created_at,"' . $fmt . '") p, COUNT(*) c FROM journals WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY p',
 'Artikel dibaca'=> 'SELECT DATE_FORMAT(created_at,"' . $fmt . '") p, COUNT(*) c FROM activity_logs WHERE action="article_view" AND DATE(created_at) BETWEEN ? AND ? GROUP BY p',
 'Login user'    => 'SELECT DATE_FORMAT(created_at,"' . $fmt . '") p, COUNT(*) c FROM activity_logs WHERE action="login" AND DATE(created_at) BETWEEN ? AND ? GROUP BY p',
];
$table = []; $totals = [];
foreach ($sources as $label => $sql) {
    $s = db()->prepare($sql); $s->execute([$from, $to]); $totals[$label] = 0;
    foreach ($s->fetchAll() as $r) { $table[$r['p']][$label] = (int)$r['c']; $totals[$label] += (int)$r['c']; }
}
ksort($table); $labels = array_keys($sources);

$exp = (string)($_GET['export'] ?? '');
$periodTxt = date('d-m-Y', strtotime($from)) . ' s/d ' . date('d-m-Y', strtotime($to)) . ' · ' . $g[$gran][1];
$noteTxt = 'Seluruh angka bersifat agregat. Laporan tidak menampilkan isi jurnal, catatan mood, maupun jawaban refleksi pengguna.';

if ($exp === 'xlsx') {            // Excel (.xlsx) dengan tabel berformat
    $rows = [];
    foreach ($table as $per => $row) $rows[] = array_merge([(string)$per], array_map(fn($l) => (int)($row[$l] ?? 0), $labels));
    $tmp = xlsx_available() ? xlsx_report([
        'title' => 'Laporan Penggunaan MindCare', 'subtitle' => 'Periode: ' . $periodTxt . ' · Dibuat: ' . date('d-m-Y H:i'),
        'note' => $noteTxt, 'headers' => array_merge(['Periode'], $labels), 'rows' => $rows,
        'totals' => array_merge(['TOTAL'], array_map('intval', array_values($totals))),
    ]) : null;
    if (!$tmp) {
        flash('warning', 'File Excel belum bisa dibuat. Pastikan ekstensi PHP "zip" aktif (Laragon: Menu → PHP → Extensions → zip), lalu coba lagi.');
        redirect('admin/reports.php?' . http_build_query(['from' => $from, 'to' => $to, 'g' => $gran]));
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="laporan-mindcare-' . $from . '_' . $to . '.xlsx"');
    header('Content-Length: ' . filesize($tmp)); header('Cache-Control: no-store');
    readfile($tmp); @unlink($tmp); exit;
}
if ($exp !== '') {                // CSV (data mentah)
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="laporan-mindcare-' . $from . '_' . $to . '.csv"');
    echo "\xEF\xBB\xBF"; $o = fopen('php://output', 'w'); fputcsv($o, array_merge(['Periode'], $labels));
    foreach ($table as $per => $row) fputcsv($o, array_merge([$per], array_map(fn($l) => $row[$l] ?? 0, $labels)));
    fputcsv($o, array_merge(['TOTAL'], array_values($totals))); exit;
}
if (isset($_GET['print'])) {      // Halaman siap cetak: pilih "Simpan sebagai PDF" di dialog cetak browser
?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laporan MindCare <?= e($from) ?> – <?= e($to) ?></title>
<style>
  @page { size: A4 portrait; margin: 14mm; }
  *{box-sizing:border-box} body{font-family:"Segoe UI",Arial,sans-serif;color:#253247;margin:0;padding:24px;background:#fff}
  .bar{display:flex;gap:.5rem;align-items:center;margin-bottom:18px;padding:10px 14px;background:#EAF3FC;border-radius:10px;font-size:14px}
  .bar .acts{margin-left:auto;display:flex;gap:8px;align-items:center}
  .bar button,.bar a.back{border:0;background:#1768AC;color:#fff;padding:8px 16px;border-radius:8px;font-size:14px;cursor:pointer;font-family:inherit;line-height:1.2}
  .bar a.back{display:inline-block;text-decoration:none;background:#fff;color:#1768AC;border:1px solid #1768AC;padding:7px 16px}
  .bar a.back:hover{background:#EAF3FC}
  h1{margin:0 0 4px;font-size:22px;color:#1768AC} .meta{margin:0 0 16px;color:#5A6B82;font-size:13px}
  .sum{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px}
  .sum div{flex:1 1 110px;border:1px solid #C9D6E6;border-radius:10px;padding:10px 12px} .sum small{display:block;color:#5A6B82;font-size:12px} .sum strong{font-size:18px}
  table{width:100%;border-collapse:collapse;font-size:12px} th,td{border:1px solid #C9D6E6;padding:5px 6px} th{background:#1768AC;color:#fff;text-align:center} th:first-child,td:first-child{text-align:left}
  td{text-align:right} tbody tr:nth-child(even){background:#EAF3FC} tfoot td{font-weight:700;background:#D6E8F8}
  thead{display:table-header-group} tr{break-inside:avoid}
  .note{margin-top:14px;font-size:12px;color:#5A6B82;font-style:italic}
  @media print{ .bar{display:none} body{padding:0} th,tfoot td,tbody tr:nth-child(even){-webkit-print-color-adjust:exact;print-color-adjust:exact} }
</style></head><body>
<div class="bar"><span>Pilih <strong>Simpan sebagai PDF</strong> pada kolom "Printer" di dialog cetak.</span><div class="acts"><a class="back" href="?<?= e(http_build_query(['from' => $from, 'to' => $to, 'g' => $gran])) ?>">&larr; Kembali</a><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div></div>
<h1>Laporan Penggunaan MindCare</h1>
<p class="meta">Periode: <?= e($periodTxt) ?> · Dibuat: <?= e(date('d-m-Y H:i')) ?></p>
<div class="sum"><?php foreach ($totals as $l => $t): ?><div><small><?= e($l) ?></small><strong><?= (int)$t ?></strong></div><?php endforeach; ?></div>
<?php if (!$table): ?><p>Tidak ada data pada periode ini.</p><?php else: ?>
<table><thead><tr><th>Periode</th><?php foreach ($labels as $l) echo '<th>' . e($l) . '</th>'; ?></tr></thead><tbody>
<?php foreach ($table as $per => $row): ?><tr><td><?= e($per) ?></td><?php foreach ($labels as $l) echo '<td>' . (int)($row[$l] ?? 0) . '</td>'; ?></tr><?php endforeach; ?>
</tbody><tfoot><tr><td>TOTAL</td><?php foreach ($totals as $t) echo '<td>' . (int)$t . '</td>'; ?></tr></tfoot></table>
<?php endif; ?>
<p class="note"><?= e($noteTxt) ?></p>
<script>window.addEventListener('load', function(){ setTimeout(function(){ window.print(); }, 400); });</script>
</body></html>
<?php exit; }
admin_header('Laporan', 'reports');
?>
<?php
$qs = fn(array $x): string => '?' . e(http_build_query(array_merge(['from' => $from, 'to' => $to, 'g' => $gran], $x)));
$themes = ['blue', 'yellow', 'green', 'purple', 'red'];
$icons  = ['person-plus', 'emoji-smile', 'journal-text', 'book', 'box-arrow-in-right'];
$ranges = ['7 hari' => 6, '30 hari' => 29, '90 hari' => 89];
$off = $table ? '' : ' is-disabled" aria-disabled="true" tabindex="-1';
?>
<div class="adm-head">
  <div class="adm-head-main">
    <span class="adm-head-ic" aria-hidden="true"><i class="bi bi-bar-chart-line"></i></span>
    <h1 class="adm-title">Laporan Penggunaan</h1>
  </div>
  <div class="rep-export" role="group" aria-label="Unduh rekap">
    <span class="rep-export-lab"><i class="bi bi-download" aria-hidden="true"></i> Unduh rekap</span>
    <a class="rep-dl adm-green<?= $off ?>" href="<?= $qs(['export' => 'xlsx']) ?>" data-no-leave><span class="rep-dl-ic" aria-hidden="true"><i class="bi bi-file-earmark-excel"></i></span><span class="rep-dl-tx"><strong>Excel</strong><small>.xlsx, tabel rapi</small></span></a>
    <a class="rep-dl adm-red<?= $off ?>" href="<?= $qs(['print' => 1]) ?>" target="_blank" rel="noopener"><span class="rep-dl-ic" aria-hidden="true"><i class="bi bi-file-earmark-pdf"></i></span><span class="rep-dl-tx"><strong>PDF</strong><small>Siap cetak</small></span></a>
    <a class="rep-dl adm-gray<?= $off ?>" href="<?= $qs(['export' => 'csv']) ?>" data-no-leave><span class="rep-dl-ic" aria-hidden="true"><i class="bi bi-filetype-csv"></i></span><span class="rep-dl-tx"><strong>CSV</strong><small>Data mentah</small></span></a>
  </div>
</div>

<form class="card rep-filter mb-3" method="get"><div class="card-body">
  <div class="rep-filter-row">
    <div><label class="form-label small mb-1" for="rf-from">Dari</label><input id="rf-from" class="form-control" type="date" name="from" value="<?= e($from) ?>"></div>
    <div><label class="form-label small mb-1" for="rf-to">Sampai</label><input id="rf-to" class="form-control" type="date" name="to" value="<?= e($to) ?>"></div>
    <div><label class="form-label small mb-1" for="rf-g">Kelompokkan</label><select id="rf-g" class="form-select" name="g"><?php foreach ($g as $k => [, $l]): ?><option value="<?= $k ?>" <?= $gran === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-primary rep-apply" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Terapkan</button>
  </div>
  <div class="rep-ranges"><span class="small text-secondary">Pintasan:</span>
    <?php foreach ($ranges as $lb => $n): $rf = date('Y-m-d', strtotime("-$n days")); $rt = date('Y-m-d'); ?>
    <a class="rep-range<?= ($from === $rf && $to === $rt) ? ' active' : '' ?>" href="?<?= e(http_build_query(['from' => $rf, 'to' => $rt, 'g' => $gran])) ?>"><?= e($lb) ?></a>
    <?php endforeach; $ms = date('Y-m-01'); $mt = date('Y-m-d'); ?>
    <a class="rep-range<?= ($from === $ms && $to === $mt) ? ' active' : '' ?>" href="?<?= e(http_build_query(['from' => $ms, 'to' => $mt, 'g' => $gran])) ?>">Bulan ini</a>
  </div>
</div></form>

<div class="row row-cols-2 row-cols-lg-3 row-cols-xl-5 g-3 mb-3"><?php $n = 0; foreach ($totals as $l => $t): $th = $themes[$n % 5]; $ic = $icons[$n % 5]; $n++; ?>
  <div class="col"><div class="card adm-stat adm-hover adm-<?= $th ?> h-100"><div class="card-body">
    <span class="adm-stat-ic" aria-hidden="true"><i class="bi bi-<?= $ic ?>"></i></span>
    <div class="adm-stat-body"><small class="adm-stat-lab"><?= e($l) ?></small><div class="adm-stat-val"><?= (int)$t ?></div></div>
  </div></div></div>
<?php endforeach; ?></div>

<div class="card mb-3"><div class="card-body">
  <div class="adm-card-title"><span class="adm-chip adm-blue" aria-hidden="true"><i class="bi bi-graph-up"></i></span> Grafik aktivitas <small><?= e($periodTxt) ?></small></div>
  <?php if (!$table): ?>
    <div class="adm-empty adm-empty-lg"><span class="adm-empty-ic" aria-hidden="true"><i class="bi bi-bar-chart"></i></span><p class="fw-semibold mb-1">Tidak ada data pada periode ini</p><p class="small mb-0">Coba perluas rentang tanggal atau pilih pintasan di atas.</p></div>
  <?php else: ?><canvas id="ch" data-chart="bar" height="110"></canvas><?php endif; ?>
</div></div>

<?php if ($table): ?>
<div class="card"><div class="card-body pb-2">
  <div class="adm-card-title"><span class="adm-chip adm-purple" aria-hidden="true"><i class="bi bi-table"></i></span> Rincian per periode <small><?= count($table) ?> baris</small></div>
</div>
<div class="table-responsive rep-table-wrap"><table class="table table-sm mb-0 rep-table"><thead><tr><th>Periode</th><?php foreach ($labels as $l) echo '<th class="text-end">' . e($l) . '</th>'; ?></tr></thead><tbody>
<?php foreach ($table as $per => $row): ?><tr><td><?= e($per) ?></td><?php foreach ($labels as $l) echo '<td class="text-end">' . (int)($row[$l] ?? 0) . '</td>'; ?></tr><?php endforeach; ?></tbody>
<tfoot><tr><td>TOTAL</td><?php foreach ($totals as $t) echo '<td class="text-end">' . (int)$t . '</td>'; ?></tr></tfoot></table></div></div>
<?php endif; ?>
<p class="small text-secondary mt-3"><i class="bi bi-shield-check" aria-hidden="true"></i> <?= e($noteTxt) ?></p>
<?php if ($table): ?><?= fade_script() ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>const T=<?= json_encode($table) ?>,L=<?= json_encode($labels) ?>,C=['#249BFA','#FFBD27','#2dc58a','#e5637c','#8b7cf6'],P=Object.keys(T);
(window.mcBar||((i,c)=>new Chart(document.getElementById(i),c)))('ch',{type:'bar',data:{labels:P,datasets:L.map((l,i)=>({label:l,data:P.map(p=>T[p][l]||0),backgroundColor:C[i]}))},options:{scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});</script><?php endif;
admin_footer();
