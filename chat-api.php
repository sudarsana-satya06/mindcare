<?php
// API chat (JSON): poll pesan baru & kirim pesan. Dipakai oleh pengguna dan konselor.
require_once __DIR__ . '/includes/helpers.php';
ensure_counselor_schema();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function chat_json(array $data, int $code = 200): never {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE); exit;
}

$as = (($_REQUEST['as'] ?? 'user') === 'counselor') ? 'counselor' : 'user';
$actor = $as === 'counselor' ? counselor_id() : user_id();
if (!$actor) chat_json(['error' => 'Sesi berakhir. Silakan login kembali.'], 401);

$conv = (int)($_REQUEST['conv'] ?? 0);
$s = db()->prepare('SELECT c.id, c.user_id, c.counselor_id, k.schedule FROM chat_conversations c JOIN counselors k ON k.id=c.counselor_id WHERE c.id=?');
$s->execute([$conv]);
$c = $s->fetch();
if (!$c) chat_json(['error' => 'Percakapan tidak ditemukan.'], 404);
$owner = $as === 'counselor' ? (int)$c['counselor_id'] : (int)$c['user_id'];
if ($owner !== (int)$actor) chat_json(['error' => 'Tidak diizinkan.'], 403);

$action = $_REQUEST['action'] ?? 'poll';
$schedule = (string)($c['schedule'] ?? '');
// Status jam layanan untuk tampilan pengguna
function chat_svc_json(string $schedule): array {
    $st = chat_service_status($schedule);
    return ['known' => $st['known'], 'open' => $st['open'], 'text' => chat_service_text($st)];
}

if ($action === 'send') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') chat_json(['error' => 'Metode tidak valid.'], 405);
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) chat_json(['error' => 'Sesi tidak valid. Muat ulang halaman.'], 419);
    $body = trim((string)($_POST['body'] ?? ''));
    $body = mb_substr($body, 0, 1000);
    $hasImg = !empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE;
    if ($body === '' && !$hasImg) chat_json(['error' => 'Pesan tidak boleh kosong.'], 422);

    // Konselor yang dinonaktifkan tidak dapat menerima pesan baru
    $k = db()->prepare('SELECT is_active FROM counselors WHERE id=?'); $k->execute([(int)$c['counselor_id']]);
    if (!(int)$k->fetchColumn()) chat_json(['error' => 'Konselor ini sedang tidak aktif.'], 403);

    // Batas kirim: maks. 20 pesan per menit per pengirim
    $r = db()->prepare('SELECT COUNT(*) FROM chat_messages WHERE conversation_id=? AND sender=? AND created_at > (NOW() - INTERVAL 1 MINUTE)');
    $r->execute([$conv, $as]);
    if ((int)$r->fetchColumn() >= 20) chat_json(['error' => 'Terlalu cepat. Tunggu sebentar sebelum mengirim lagi.'], 429);

    [$att, $imgErr] = chat_store_image('image');
    if ($imgErr) chat_json(['error' => $imgErr], 422);
    db()->prepare('INSERT INTO chat_messages (conversation_id, sender, body, attachment) VALUES (?,?,?,?)')->execute([$conv, $as, $body, $att]);
    $newId = (int)db()->lastInsertId();
    // Pesan baru membuka kembali percakapan yang diarsipkan konselor dan memunculkan lagi percakapan yang "dihapus untukku" oleh pengguna
    db()->prepare('UPDATE chat_conversations SET last_message_at=NOW(), counselor_archived_at=NULL, user_hidden_at=NULL WHERE id=?')->execute([$conv]);
    try { chat_notify($conv, $as); } catch (Throwable $e) { error_log('chat_notify: ' . $e->getMessage()); }
    // Di luar jam layanan konselor: kirim balasan otomatis (maks. sekali per 12 jam)
    if ($as === 'user') {
        try { chat_auto_reply($conv, $schedule); } catch (Throwable $e) { error_log('chat_auto_reply: ' . $e->getMessage()); }
    }
    $m = chat_messages($conv, $newId - 1, $as);
    $out = ['messages' => $m, 'message' => $m ? $m[0] : null];
    if ($as === 'user') $out['svc'] = chat_svc_json($schedule);
    chat_json($out);
}

// Hapus pesan sendiri (salah kirim / typo), dibatasi CHAT_UNSEND_SECONDS
if ($action === 'unsend') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') chat_json(['error' => 'Metode tidak valid.'], 405);
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) chat_json(['error' => 'Sesi tidak valid. Muat ulang halaman.'], 419);
    $errMsg = chat_unsend($conv, (int)($_POST['msg'] ?? 0), $as);
    if ($errMsg !== null) chat_json(['error' => $errMsg], 422);
    chat_json(['ok' => true]);
}

// poll
$after = max(0, (int)($_GET['after'] ?? 0));
$msgs = chat_messages($conv, $after, $as);
if ($msgs) chat_mark_read($conv, $as);
$out = ['messages' => $msgs, 'unsent' => chat_recent_unsent($conv, $as)];
if ($as === 'user') $out['svc'] = chat_svc_json($schedule);
chat_json($out);
