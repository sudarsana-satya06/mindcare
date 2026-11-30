<?php
// Retensi data (minimisasi). Jalankan berkala:  php setup/cleanup.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Forbidden'); }
require_once __DIR__ . '/../includes/helpers.php';
$a = db()->exec('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
$b = db()->exec('DELETE FROM activity_logs WHERE created_at < NOW() - INTERVAL 12 MONTH');
$c = db()->exec('DELETE FROM contact_messages WHERE is_read=1 AND created_at < NOW() - INTERVAL 12 MONTH');
echo "login_attempts: $a | activity_logs: $b | pesan lama dibaca: $c baris dihapus.\n";
// Chat: buang pesan yang sudah dihapus kedua pihak & percakapan yang "dihapus untukku" lebih dari 90 hari lalu
[$cm, $cc] = chat_purge_expired();
echo "chat: $cm pesan & $cc percakapan dibuang permanen.\n";
