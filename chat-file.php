<?php
// Menyajikan gambar chat: hanya untuk dua pihak dalam percakapan (file disimpan di storage/chat yang tertutup)
require_once __DIR__ . '/includes/helpers.php';
ensure_counselor_schema();
$as = (($_GET['as'] ?? 'user') === 'counselor') ? 'counselor' : 'user';
$actor = $as === 'counselor' ? counselor_id() : user_id();
if (!$actor) { http_response_code(401); exit; }
$s = db()->prepare('SELECT m.attachment, c.user_id, c.counselor_id FROM chat_messages m JOIN chat_conversations c ON c.id=m.conversation_id WHERE m.id=? AND m.attachment IS NOT NULL AND m.unsent_at IS NULL AND ' . ($as === 'counselor' ? 'm.deleted_by_counselor_at' : 'm.deleted_by_user_at') . ' IS NULL');
$s->execute([(int)($_GET['m'] ?? 0)]);
$r = $s->fetch();
if (!$r) { http_response_code(404); exit; }
$owner = $as === 'counselor' ? (int)$r['counselor_id'] : (int)$r['user_id'];
if ($owner !== (int)$actor) { http_response_code(403); exit; }
if (!preg_match('/^[a-f0-9]{24}\.(jpg|png|webp)$/', $r['attachment'], $mm)) { http_response_code(404); exit; }
$path = __DIR__ . '/storage/chat/' . $r['attachment'];
if (!is_file($path)) { http_response_code(404); exit; }
$types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
header('Content-Type: ' . $types[$mm[1]]);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=86400');
header('Content-Disposition: inline; filename="gambar.' . $mm[1] . '"');
readfile($path);
