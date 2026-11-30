<?php
// Backup database. Jalankan via terminal / cron:  php setup/backup.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Forbidden'); }
require_once __DIR__ . '/../config/config.php';

$dir = __DIR__ . '/../storage/backups'; if (!is_dir($dir)) mkdir($dir, 0750, true);
$file = $dir . '/mindcare-' . date('Ymd-His') . '.sql';
putenv('MYSQL_PWD=' . env('DB_PASS', ''));   // password tidak muncul di daftar proses
$cmd = sprintf('mysqldump -h %s -u %s --single-transaction %s > %s',
    escapeshellarg(env('DB_HOST', 'localhost')), escapeshellarg(env('DB_USER', 'root')),
    escapeshellarg(env('DB_NAME', 'mindcare')), escapeshellarg($file));
exec($cmd, $out, $code);
if ($code !== 0 || !filesize($file)) { @unlink($file); exit("Backup gagal. Pastikan mysqldump tersedia.\n"); }
echo "Backup tersimpan: $file\n";

// Simpan hanya 14 backup terbaru
$all = glob($dir . '/mindcare-*.sql'); rsort($all);
foreach (array_slice($all, 14) as $old) unlink($old);
echo "Ingat: salin juga folder uploads/ dan backup ke tempat lain (bukan hanya di server yang sama).\n";
