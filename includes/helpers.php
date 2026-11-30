<?php
require_once __DIR__ . '/db.php';

// ---- Header keamanan ----
if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; "
         . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
         . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; "
         . "font-src 'self' https://cdn.jsdelivr.net https://fonts.gstatic.com; frame-ancestors 'self'; form-action 'self'");
    if (!empty($_SERVER['HTTPS'])) header('Strict-Transport-Security: max-age=31536000');
}
// ---- Session ----
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']), 'samesite' => 'Lax',
    ]);
    session_start();
    // Kedaluwarsa otomatis setelah 2 jam tanpa aktivitas
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 7200) {
        $_SESSION = []; session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = time();
}

/** Deskripsi singkat (2 baris) untuk kartu konselor; stabil per konselor (berdasar id). */
function konselor_blurb(array $c): string {
    static $b = [
        'Siap mendengarkan ceritamu tanpa menghakimi, kapan pun kamu butuh teman bicara.',
        'Membantu remaja mengelola stres sekolah dan rasa cemas dengan cara yang nyaman.',
        'Ruang bercerita yang aman dan rahasia, supaya kamu tidak melewatinya sendirian.',
        'Mendampingi kamu memahami emosi dan membangun kebiasaan sehat setiap hari.',
        'Bersama mencari jalan keluar dari tekanan pertemanan dan masalah keluarga.',
        'Membantu menumbuhkan rasa percaya diri dan kekuatan dirimu, selangkah demi selangkah.',
    ];
    return $b[((int)($c['id'] ?? 0)) % count($b)];
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// Batas usia pengguna
const USER_AGE_MIN = 10, USER_AGE_MAX = 100;
// Tambahkan kolom usia pada database lama (aman dijalankan berulang)
function ensure_user_avatar_column(): void {
    if (!empty($_SESSION['_user_avatar_col2'])) return;
    try {
        $pdo = db();
        if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'avatar'")->fetch())
            $pdo->exec('ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL');
        if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'avatar_default'")->fetch())
            $pdo->exec('ALTER TABLE users ADD COLUMN avatar_default VARCHAR(60) NULL');
        // akun lama yang belum punya foto bawaan: bagikan sekarang (sekali jalan), tiap akun foto yang berbeda
        $ids = $pdo->query("SELECT id FROM users WHERE role='user' AND (avatar IS NULL OR avatar='') AND (avatar_default IS NULL OR avatar_default='') ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($ids as $id) assign_default_avatar((int)$id);
        $_SESSION['_user_avatar_col2'] = 1;
    } catch (Throwable $e) { error_log('ensure_user_avatar_column: ' . $e->getMessage()); }
}
// Kumpulan foto profil bawaan: semua gambar di assets/images/avatars (tambah gambar baru ke folder itu = otomatis ikut dibagikan)
function avatar_pool(): array {
    static $pool = null;
    if ($pool !== null) return $pool;
    $pool = [];
    foreach (@scandir(__DIR__ . '/../assets/images/avatars') ?: [] as $f)
        if (preg_match('/^[\w.-]+\.(svg|jpe?g|png|webp)$/i', $f)) $pool[] = $f;
    sort($pool);
    return $pool;
}
// Pilih foto bawaan yang paling jarang dipakai akun lain: yang belum terpakai didahulukan; bila semua sudah terpakai
// (akun lebih banyak dari foto), baru boleh ada yang sama, dibagi serata mungkin.
function pick_default_avatar(): ?string {
    $pool = avatar_pool(); if (!$pool) return null;
    $cnt = array_fill_keys($pool, 0);
    $rows = db()->query("SELECT avatar_default, COUNT(*) c FROM users WHERE avatar_default IS NOT NULL AND avatar_default<>'' AND (avatar IS NULL OR avatar='') GROUP BY avatar_default")->fetchAll();
    foreach ($rows as $r) if (isset($cnt[$r['avatar_default']])) $cnt[$r['avatar_default']] = (int)$r['c'];
    $min = min($cnt);
    $cands = array_keys(array_filter($cnt, fn($c) => $c === $min));
    return $cands[random_int(0, count($cands) - 1)];
}
function assign_default_avatar(int $uid): ?string {
    $pick = pick_default_avatar(); if (!$pick) return null;
    db()->prepare('UPDATE users SET avatar_default=? WHERE id=?')->execute([$pick, $uid]);
    return $pick;
}
// Pastikan akun tanpa foto unggahan punya foto bawaan sendiri (diisi langsung ke array $u)
function ensure_user_default_avatar(array &$u): void {
    if (!empty($u['avatar'])) return;
    $d = $u['avatar_default'] ?? null;
    if ($d && in_array($d, avatar_pool(), true)) return;
    $u['avatar_default'] = assign_default_avatar((int)$u['id']);
}
// URL foto profil: foto unggahan user, atau foto bawaan bila belum diatur.
function avatar_url(?string $name, ?string $default = null): string {
    if ($name && preg_match('/^[a-f0-9]+\.(jpg|png|webp)$/', $name) && is_file(__DIR__ . '/../uploads/avatars/' . $name))
        return url('uploads/avatars/' . $name);
    if ($default && in_array($default, avatar_pool(), true)) return url('assets/images/avatars/' . $default);
    return url('assets/images/default-avatar.jpg');
}
function avatar_delete(?string $name): void {
    if ($name && preg_match('/^[a-f0-9]+\.(jpg|png|webp)$/', $name)) @unlink(__DIR__ . '/../uploads/avatars/' . $name);
}
// Validasi, potong persegi, kecilkan ke 400x400, simpan. Return [namaFile|null, pesanError|null]
function avatar_store(string $field): array {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'Unggahan gagal. Coba lagi.'];
    if ($f['size'] > 2 * 1024 * 1024) return [null, 'Ukuran foto maksimal 2 MB.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || !@getimagesize($f['tmp_name'])) return [null, 'Format foto harus JPG, PNG, atau WebP.'];
    $dir = __DIR__ . '/../uploads/avatars'; if (!is_dir($dir)) mkdir($dir, 0755, true);
    $base = bin2hex(random_bytes(12));
    if (function_exists('imagecreatefromstring')) {
        $src = @imagecreatefromstring((string)file_get_contents($f['tmp_name']));
        if ($src) {
            if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
                $ex = @exif_read_data($f['tmp_name']); $o = (int)($ex['Orientation'] ?? 1);
                $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
                if ($rot && ($r = imagerotate($src, $rot, 0))) $src = $r;
            }
            $w = imagesx($src); $h = imagesy($src); $side = min($w, $h);
            $dst = imagecreatetruecolor(400, 400);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopyresampled($dst, $src, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), 400, 400, $side, $side);
            $ok = imagejpeg($dst, "$dir/$base.jpg", 88);
            imagedestroy($src); imagedestroy($dst);
            if ($ok) return ["$base.jpg", null];
        }
    }
    if (!move_uploaded_file($f['tmp_name'], "$dir/$base.$ext")) return [null, 'Gagal menyimpan foto.'];
    return ["$base.$ext", null];
}
function ensure_user_age_column(): void {
    if (!empty($_SESSION['_user_age_col'])) return;
    try {
        $pdo = db();
        if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'age'")->fetch())
            $pdo->exec('ALTER TABLE users ADD COLUMN age TINYINT UNSIGNED NULL AFTER username');
        $_SESSION['_user_age_col'] = 1;
    } catch (Throwable $e) { error_log('ensure_user_age_column: ' . $e->getMessage()); }
}
// Gender pengguna: disimpan sebagai 'L' (Laki-laki), 'P' (Perempuan), atau 'X' (Tidak ingin memberi tau)
const USER_GENDERS = ['L' => 'Laki-laki', 'P' => 'Perempuan', 'X' => 'Tidak ingin memberi tau'];
function ensure_user_gender_column(): void {
    if (!empty($_SESSION['_user_gender_col'])) return;
    try {
        $pdo = db();
        if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'gender'")->fetch())
            $pdo->exec("ALTER TABLE users ADD COLUMN gender CHAR(1) NULL AFTER age");
        $_SESSION['_user_gender_col'] = 1;
    } catch (Throwable $e) { error_log('ensure_user_gender_column: ' . $e->getMessage()); }
}
// Validasi gender: kembalikan 'L' / 'P' / 'X' bila valid, null bila tidak
function parse_gender($v): ?string {
    $v = strtoupper(trim((string)$v));
    return isset(USER_GENDERS[$v]) ? $v : null;
}
function gender_label(?string $g): string { return USER_GENDERS[$g ?? ''] ?? '-'; }
// Validasi usia: kembalikan angka bila valid, null bila tidak
function parse_age($v): ?int {
    $v = trim((string)$v);
    if (!ctype_digit($v)) return null;
    $n = (int)$v;
    return ($n >= USER_AGE_MIN && $n <= USER_AGE_MAX) ? $n : null;
}

// Jabatan konselor yang tersedia
const COUNSELOR_TITLES = ['Konselor', 'Konselor Sebaya', 'Guru BK', 'Lainnya'];
// Pastikan skema konselor & chat tersedia (database lama diperbarui otomatis satu kali; aman dijalankan berulang)
function ensure_counselor_schema(): void {
    if (!empty($_SESSION['_kon_schema_v4'])) return;
    try {
        $pdo = db();
        if (!$pdo->query("SHOW COLUMNS FROM counselors LIKE 'job_title'")->fetch())
            $pdo->exec("ALTER TABLE counselors ADD COLUMN job_title VARCHAR(30) NOT NULL DEFAULT 'Konselor' AFTER name");
        if (!$pdo->query("SHOW COLUMNS FROM counselors LIKE 'login_username'")->fetch()) {
            $pdo->exec("ALTER TABLE counselors ADD COLUMN login_username VARCHAR(40) NULL UNIQUE");
            $pdo->exec("ALTER TABLE counselors ADD COLUMN password_hash VARCHAR(255) NULL");
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS chat_conversations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            counselor_id INT UNSIGNED NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_message_at TIMESTAMP NULL DEFAULT NULL,
            UNIQUE KEY uq_user_counselor (user_id, counselor_id),
            KEY idx_counselor (counselor_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (counselor_id) REFERENCES counselors(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS chat_messages (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            conversation_id INT UNSIGNED NOT NULL,
            sender ENUM('user','counselor') NOT NULL,
            body TEXT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            read_at TIMESTAMP NULL DEFAULT NULL,
            KEY idx_conv (conversation_id, id),
            FOREIGN KEY (conversation_id) REFERENCES chat_conversations(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        // Tahap 2: lampiran gambar, penanda notifikasi email, preferensi notifikasi pengguna
        $has = fn(string $t, string $c): bool => (bool)$pdo->query("SHOW COLUMNS FROM $t LIKE '$c'")->fetch();
        if (!$has('chat_messages', 'attachment')) $pdo->exec("ALTER TABLE chat_messages ADD COLUMN attachment VARCHAR(64) NULL");
        if (!$has('chat_conversations', 'notified_user_at'))
            $pdo->exec("ALTER TABLE chat_conversations ADD COLUMN notified_user_at TIMESTAMP NULL DEFAULT NULL, ADD COLUMN notified_counselor_at TIMESTAMP NULL DEFAULT NULL");
        if (!$has('users', 'chat_notify')) $pdo->exec("ALTER TABLE users ADD COLUMN chat_notify TINYINT(1) NOT NULL DEFAULT 0");
        // Tahap 3: hapus pesan sendiri, "Hapus untukku" / "Bersihkan chat", arsip konselor, balasan otomatis.
        // Pesan TIDAK pernah dihapus barisnya saat pengguna/konselor menghapus; hanya diberi penanda waktu.
        if (!$has('chat_messages', 'deleted_by_user_at'))
            $pdo->exec("ALTER TABLE chat_messages ADD COLUMN deleted_by_user_at TIMESTAMP NULL DEFAULT NULL, ADD COLUMN deleted_by_counselor_at TIMESTAMP NULL DEFAULT NULL");
        if (!$has('chat_messages', 'unsent_at'))
            $pdo->exec("ALTER TABLE chat_messages ADD COLUMN unsent_at TIMESTAMP NULL DEFAULT NULL, ADD COLUMN is_auto TINYINT(1) NOT NULL DEFAULT 0");
        if (!$has('chat_conversations', 'user_hidden_at'))
            $pdo->exec("ALTER TABLE chat_conversations ADD COLUMN user_hidden_at TIMESTAMP NULL DEFAULT NULL, ADD COLUMN counselor_archived_at TIMESTAMP NULL DEFAULT NULL");
        // Sekali saja: konselor yang jadwalnya kosong / tidak terbaca diberi jadwal standar (jadwal valid buatan admin dibiarkan)
        $mark = __DIR__ . '/../storage/.jadwal_default';
        if (!is_file($mark)) {
            $up = $pdo->prepare('UPDATE counselors SET schedule=? WHERE id=?');
            foreach ($pdo->query('SELECT id, schedule FROM counselors')->fetchAll() as $r)
                if (!chat_schedule_parse($r['schedule'])) $up->execute([CHAT_DEFAULT_SCHEDULE, (int)$r['id']]);
            @file_put_contents($mark, date('c'));
        }
        // Sekali saja: setiap konselor diberi jadwal DUA HARI saja (mis. "Senin & Selasa, 08.00 - 12.00"), berbeda-beda, berurutan menurut id.
        // Jadwal yang diubah admin sesudah migrasi ini tidak akan ditimpa lagi. Hapus storage/.jadwal_dua_hari untuk menjalankannya ulang.
        $mark2 = __DIR__ . '/../storage/.jadwal_dua_hari';
        if (!is_file($mark2)) {
            $up = $pdo->prepare('UPDATE counselors SET schedule=? WHERE id=?');
            foreach ($pdo->query('SELECT id FROM counselors ORDER BY id')->fetchAll(PDO::FETCH_COLUMN) as $n => $cid)
                $up->execute([CHAT_SCHEDULE_POOL[$n % count(CHAT_SCHEDULE_POOL)], (int)$cid]);
            @file_put_contents($mark2, date('c'));
        }
        $_SESSION['_kon_schema_v4'] = true;
    } catch (Throwable $e) { error_log('ensure_counselor_schema: ' . $e->getMessage()); }
}
// Tag skrip efek fade. Dipanggil tepat setelah konten halaman (sebelum skrip CDN yang memblokir
// seperti Chart.js), agar efek langsung jalan saat halaman dibuka. Aman dipanggil dua kali.
function fade_script(): string {
    return '<script src="' . url('assets/js/fade.js') . '?v=' . (@filemtime(__DIR__ . '/../assets/js/fade.js') ?: time()) . '"></script>';
}
function url(string $p = ''): string { return BASE_URL . '/' . ltrim($p, '/'); }

// Sampul artikel: utamakan file uploads/articles/<slug>.webp (sampul resmi MindCare) bila ada,
// kecuali admin mengunggah sampul lain SETELAH file itu dipasang (file unggahan lebih baru dipakai).
// Mengembalikan URL dengan penanda versi (mtime) agar browser tidak menampilkan gambar lama dari cache.
function article_cover_url(array $a): ?string {
    $dir = __DIR__ . '/../uploads/articles/';
    $db = trim((string)($a['cover_image'] ?? ''));
    $cands = [];
    if (!empty($a['slug'])) $cands[] = (string)$a['slug'];
    if (!empty($a['title'])) $cands[] = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string)$a['title'])), '-');
    $file = null;
    foreach ($cands as $c) { if ($c !== '' && is_file($dir . $c . '.webp')) { $file = $c . '.webp'; break; } }
    if ($file !== null && $db !== '' && $db !== $file && is_file($dir . $db) && filemtime($dir . $db) > filemtime($dir . $file)) $file = $db;
    if ($file === null) $file = $db !== '' && is_file($dir . $db) ? $db : null;
    if ($file === null) return null;
    return url('uploads/articles/' . rawurlencode($file)) . '?v=' . (int)@filemtime($dir . $file);
}

function redirect(string $p): never { header('Location: ' . url($p)); exit; }

function flash(?string $type = null, ?string $msg = null): ?array {
    if ($type !== null) { $_SESSION['flash'] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

// Notifikasi flash tampil sebagai toast (sukses hilang sendiri; error/peringatan menetap sampai ditutup)
function flash_toast(?array $f): void {
    if (!$f) return;
    $icons = ['success' => 'check-circle-fill', 'danger' => 'exclamation-triangle-fill', 'warning' => 'exclamation-circle-fill', 'info' => 'info-circle-fill'];
    $type = isset($icons[$f[0]]) ? $f[0] : 'info';
    $sticky = in_array($type, ['danger', 'warning'], true);
    echo '<div class="mc-toast-wrap"><div class="toast show mc-toast mc-toast-' . $type . '" role="' . ($sticky ? 'alert' : 'status') . '" aria-live="' . ($sticky ? 'assertive' : 'polite') . '" aria-atomic="true" data-autohide="' . ($sticky ? '0' : '1') . '">'
       . '<span class="mc-toast-ic" aria-hidden="true"><i class="bi bi-' . $icons[$type] . '"></i></span>'
       . '<div class="mc-toast-body">' . e((string)$f[1]) . '</div>'
       . '<button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Tutup"></button></div></div>'
       . '<script>document.addEventListener("DOMContentLoaded",function(){if(!window.bootstrap)return;document.querySelectorAll(".mc-toast").forEach(function(el){bootstrap.Toast.getOrCreateInstance(el,{autohide:el.dataset.autohide==="1",delay:6000}).show();});});</script>';
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('Sesi tidak valid. Silakan muat ulang halaman.');
    }
}

function log_activity(?int $userId, string $action): void {
    db()->prepare('INSERT INTO activity_logs (user_id, action) VALUES (?, ?)')->execute([$userId, $action]);
}

// ---- Autentikasi (session user & admin dipisah) ----
function user_id(): ?int { return $_SESSION['user_id'] ?? null; }
function admin_id(): ?int { return $_SESSION['admin_id'] ?? null; }
function counselor_id(): ?int { return $_SESSION['counselor_id'] ?? null; }
function require_counselor(): void {
    if (!counselor_id()) redirect('counselor/login.php');
}

function require_user(): void {
    if (!user_id()) {
        // Ingat halaman fitur yang dituju (daftar putih) agar setelah login kembali ke sana
        $page = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '');
        if (in_array($page, ['mood-tracker.php', 'journal.php', 'condition-check.php', 'dashboard.php'], true)) $_SESSION['intended'] = $page;
        if ($page === 'dashboard.php' && (int)($_GET['c'] ?? 0) > 0) $_SESSION['intended'] = 'dashboard.php?c=' . (int)$_GET['c'] . '#chat';
        if ($page === 'chat.php' && (int)($_GET['c'] ?? 0) > 0) $_SESSION['intended'] = 'dashboard.php?c=' . (int)$_GET['c'] . '#chat';
        if ($page === 'chats.php') $_SESSION['intended'] = 'dashboard.php#chat';
        flash('warning', 'Silakan login terlebih dahulu.'); redirect('login.php');
    }
}
function require_admin(): void {
    if (!admin_id()) redirect('admin/login.php');
}
function current_user(): ?array {
    if (!user_id()) return null;
    ensure_user_avatar_column();
    $s = db()->prepare('SELECT id, full_name, email, username, avatar, avatar_default FROM users WHERE id=? AND is_active=1 AND role="user"');
    $s->execute([user_id()]);
    $u = $s->fetch() ?: null;
    if ($u) ensure_user_default_avatar($u);
    return $u;
}

function too_many_attempts(string $identifier): bool {
    $s = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip=? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)');
    $s->execute([$_SERVER['REMOTE_ADDR'] ?? '']);
    return (int)$s->fetchColumn() >= 5;
}
function record_attempt(string $identifier): void {
    db()->prepare('INSERT INTO login_attempts (ip, identifier) VALUES (?, ?)')
        ->execute([$_SERVER['REMOTE_ADDR'] ?? '', mb_substr($identifier, 0, 150)]);
}
function clear_attempts(): void {
    db()->prepare('DELETE FROM login_attempts WHERE ip=?')->execute([$_SERVER['REMOTE_ADDR'] ?? '']);
}

function destroy_session(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ---- Pengaturan situs (tabel site_settings) ----
function setting(string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) $cache = db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    return $cache[$key] ?? $default;
}
function fmt_date(?string $d): string {
    if (!$d) return '';
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $t = strtotime($d); return date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

// ---- Mood ----
function moods(): array {
    // [0] = nama ikon Bootstrap Icons (bi-<nama>), [1] = label, [2] = skor
    return [
        'senang' => ['emoji-laughing', 'Senang', 5], 'tenang' => ['emoji-smile', 'Tenang', 4], 'biasa' => ['emoji-neutral', 'Biasa Saja', 3],
        'lelah' => ['emoji-expressionless', 'Lelah', 2], 'cemas' => ['emoji-grimace', 'Cemas', 2], 'sedih' => ['emoji-frown', 'Sedih', 1],
    ];
}
// Data grafik deskriptif milik satu user (rata-rata skor per tanggal + jumlah per mood)
function mood_chart_data(int $uid, int $days): array {
    $s = db()->prepare('SELECT entry_date, mood FROM mood_entries WHERE user_id=? AND entry_date >= (CURDATE() - INTERVAL ? DAY) ORDER BY entry_date');
    $s->execute([$uid, $days - 1]);
    $byDate = []; $counts = array_fill_keys(array_keys(moods()), 0);
    foreach ($s->fetchAll() as $r) { $byDate[$r['entry_date']][] = moods()[$r['mood']][2]; $counts[$r['mood']]++; }
    $labels = []; $vals = [];
    foreach ($byDate as $d => $arr) { $labels[] = date('d/m', strtotime($d)); $vals[] = round(array_sum($arr) / count($arr), 1); }
    return ['labels' => $labels, 'values' => $vals, 'counts' => $counts];
}
// Jumlah hari berturut-turut user mencatat mood (hari ini atau kemarin sebagai titik awal)
function mood_streak(int $uid): int {
    $s = db()->prepare('SELECT DISTINCT entry_date FROM mood_entries WHERE user_id=? ORDER BY entry_date DESC LIMIT 400');
    $s->execute([$uid]); $dates = $s->fetchAll(PDO::FETCH_COLUMN);
    if (!$dates) return 0;
    $cur = new DateTime('today');
    if ($dates[0] !== $cur->format('Y-m-d')) $cur->modify('-1 day');
    $n = 0;
    foreach ($dates as $d) { if ($d === $cur->format('Y-m-d')) { $n++; $cur->modify('-1 day'); } else break; }
    return $n;
}
function valid_date(string $d): bool {
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d && $d <= date('Y-m-d');
}


// ---- Chat konselor ----
// Jumlah pesan konselor yang belum dibaca pengguna (0 bila tabel belum ada)
function chat_unread_for_user(int $uid): int {
    try {
        $s = db()->prepare("SELECT COUNT(*) FROM chat_messages m JOIN chat_conversations c ON c.id=m.conversation_id WHERE c.user_id=? AND c.user_hidden_at IS NULL AND m.sender='counselor' AND m.read_at IS NULL AND m.deleted_by_user_at IS NULL AND m.unsent_at IS NULL");
        $s->execute([$uid]); return (int)$s->fetchColumn();
    } catch (Throwable $e) { return 0; }
}
function chat_unread_for_counselor(int $kid): int {
    try {
        $s = db()->prepare("SELECT COUNT(*) FROM chat_messages m JOIN chat_conversations c ON c.id=m.conversation_id WHERE c.counselor_id=? AND m.sender='user' AND m.read_at IS NULL AND m.deleted_by_counselor_at IS NULL AND m.unsent_at IS NULL");
        $s->execute([$kid]); return (int)$s->fetchColumn();
    } catch (Throwable $e) { return 0; }
}
function chat_day_label(string $ymd): string {
    if ($ymd === date('Y-m-d')) return 'Hari ini';
    if ($ymd === date('Y-m-d', strtotime('-1 day'))) return 'Kemarin';
    return fmt_date($ymd);
}
// Batas waktu menghapus pesan sendiri (detik)
const CHAT_UNSEND_SECONDS = 600;
// Masa simpan data percakapan yang sudah dihapus oleh pengguna (hari)
const CHAT_RETENTION_DAYS = 90;
// Pesan percakapan setelah id tertentu, siap dikirim ke tampilan ($as = 'user' | 'counselor').
// Pesan yang disembunyikan untuk pihak ini ("Hapus untukku" / "Bersihkan chat") tidak ikut dikirim.
function chat_messages(int $conv, int $after, string $as): array {
    $hide = $as === 'user' ? 'deleted_by_user_at' : 'deleted_by_counselor_at';
    $s = db()->prepare("SELECT id, sender, body, attachment, created_at, unsent_at, is_auto,
            TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age
        FROM chat_messages WHERE conversation_id=? AND id>? AND $hide IS NULL ORDER BY id ASC LIMIT 200");
    $s->execute([$conv, $after]);
    $out = [];
    foreach ($s->fetchAll() as $r) {
        $t = strtotime($r['created_at']); $day = date('Y-m-d', $t);
        $gone = $r['unsent_at'] !== null;
        $mine = $r['sender'] === $as && !(int)$r['is_auto'];
        $age = max(0, (int)$r['age']);
        $out[] = ['id' => (int)$r['id'], 'mine' => $r['sender'] === $as, 'deleted' => $gone, 'auto' => (bool)(int)$r['is_auto'],
                  'body' => $gone ? '' : $r['body'],
                  'img' => (!$gone && $r['attachment']) ? url('chat-file.php?m=' . (int)$r['id'] . '&as=' . $as) : null,
                  // sisa detik untuk menghapus pesan sendiri (0 = sudah tidak bisa)
                  'canUnsend' => ($mine && !$gone) ? max(0, CHAT_UNSEND_SECONDS - $age) : 0,
                  'time' => date('H:i', $t), 'day' => $day, 'dayLabel' => chat_day_label($day)];
    }
    return $out;
}
// Id pesan yang baru-baru ini dihapus pengirimnya (agar tampilan pihak lawan ikut berubah saat polling)
function chat_recent_unsent(int $conv, string $as): array {
    $hide = $as === 'user' ? 'deleted_by_user_at' : 'deleted_by_counselor_at';
    $s = db()->prepare("SELECT id FROM chat_messages WHERE conversation_id=? AND unsent_at IS NOT NULL AND unsent_at > (NOW() - INTERVAL 1 DAY) AND $hide IS NULL ORDER BY id DESC LIMIT 50");
    $s->execute([$conv]);
    return array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
}
// Hapus pesan sendiri: hanya pengirimnya, dalam batas CHAT_UNSEND_SECONDS. Isi & lampiran dibuang; barisnya
// tetap ada dan tampil sebagai "Pesan dihapus". Return null bila berhasil, atau teks error.
function chat_unsend(int $conv, int $msgId, string $as): ?string {
    $s = db()->prepare('SELECT id, sender, attachment, unsent_at, is_auto, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age FROM chat_messages WHERE id=? AND conversation_id=?');
    $s->execute([$msgId, $conv]);
    $m = $s->fetch();
    if (!$m || $m['sender'] !== $as || (int)$m['is_auto']) return 'Pesan tidak ditemukan.';
    if ($m['unsent_at'] !== null) return null; // sudah dihapus
    if ((int)$m['age'] > CHAT_UNSEND_SECONDS) return 'Pesan hanya bisa dihapus dalam ' . (int)(CHAT_UNSEND_SECONDS / 60) . ' menit setelah dikirim.';
    db()->prepare("UPDATE chat_messages SET body='', attachment=NULL, unsent_at=NOW() WHERE id=? AND unsent_at IS NULL")->execute([$msgId]);
    if ($m['attachment']) chat_unlink_files([$m['attachment']]);
    return null;
}
// "Bersihkan chat" ($forget=false) atau "Hapus untukku" ($forget=true) oleh pengguna.
// Hanya memberi penanda waktu; baris pesan tidak dihapus dan konselor tetap melihat riwayatnya.
function chat_user_clear(int $conv, bool $forget): void {
    db()->prepare('UPDATE chat_messages SET deleted_by_user_at=NOW() WHERE conversation_id=? AND deleted_by_user_at IS NULL')->execute([$conv]);
    if ($forget) db()->prepare('UPDATE chat_conversations SET user_hidden_at=NOW() WHERE id=?')->execute([$conv]);
    chat_purge_expired();
}
// Buang data yang benar-benar sudah tidak diperlukan:
//  1) pesan yang sudah dihapus oleh kedua pihak;
//  2) percakapan yang "dihapus untukku" oleh pengguna lebih dari CHAT_RETENTION_DAYS hari lalu.
// Dipanggil otomatis (jarang) dan oleh setup/cleanup.php. Return jumlah [pesan, percakapan].
function chat_purge_expired(): array {
    $msgs = 0; $convs = 0;
    try {
        $s = db()->query('SELECT attachment FROM chat_messages WHERE attachment IS NOT NULL AND deleted_by_user_at IS NOT NULL AND deleted_by_counselor_at IS NOT NULL');
        chat_unlink_files($s->fetchAll(PDO::FETCH_COLUMN));
        $msgs = (int)db()->exec('DELETE FROM chat_messages WHERE deleted_by_user_at IS NOT NULL AND deleted_by_counselor_at IS NOT NULL');
        $q = db()->prepare('SELECT id FROM chat_conversations WHERE user_hidden_at IS NOT NULL AND user_hidden_at < (NOW() - INTERVAL ' . (int)CHAT_RETENTION_DAYS . ' DAY)');
        $q->execute();
        foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $id) {
            chat_purge_conversation((int)$id);
            db()->prepare('DELETE FROM chat_conversations WHERE id=?')->execute([(int)$id]);
            $convs++;
        }
    } catch (Throwable $e) { error_log('chat_purge_expired: ' . $e->getMessage()); }
    return [$msgs, $convs];
}

// ---- Jam layanan konselor ----
// Jadwal disimpan sebagai teks bebas (mis. "Senin - Jumat, 09.00 - 15.00"). Beberapa segmen boleh dipisah
// dengan ";", " / " atau baris baru: "Senin - Jumat, 09.00 - 15.00; Sabtu, 09.00 - 12.00".
// Hasil parse: daftar ['days' => [1..7 (Senin=1)], 'from' => menit, 'to' => menit]. Kosong = tidak terbaca.
// Kumpulan jadwal bervariasi untuk konselor: masing-masing hanya DUA hari, dipisah tanda "&" (contoh: "Senin & Selasa, 08.00 - 12.00").
// Format hari + jam tetap dibutuhkan agar status jam layanan & balasan otomatis aktif.
const CHAT_SCHEDULE_POOL = [
    'Rabu & Kamis, 08.00 - 12.00',
    'Selasa & Kamis, 10.00 - 15.00',
    'Senin & Rabu, 08.00 - 11.00',
    'Kamis & Jumat, 09.00 - 14.00',
    'Rabu & Jumat, 08.00 - 15.00',
    'Senin & Selasa, 08.00 - 12.00',
    'Senin & Kamis, 09.00 - 13.00',
    'Selasa & Jumat, 08.00 - 12.00',
];
// Jadwal standar konselor (dipakai saat jadwal kosong / tidak terbaca)
const CHAT_DEFAULT_SCHEDULE = 'Senin & Selasa, 09.00 - 15.00';
const CHAT_DAY_NAMES = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
function chat_schedule_parse(?string $text): array {
    $text = trim((string)$text); if ($text === '') return [];
    $alias = ['senin' => 1, 'sen' => 1, 'selasa' => 2, 'sel' => 2, 'rabu' => 3, 'rab' => 3, 'kamis' => 4, 'kam' => 4,
              'jumat' => 5, "jum'at" => 5, 'jum' => 5, 'sabtu' => 6, 'sab' => 6, 'minggu' => 7, 'ahad' => 7, 'min' => 7];
    $out = [];
    foreach (preg_split('/;|\n|\||\s\/\s/u', mb_strtolower($text)) as $seg) {
        $seg = trim($seg); if ($seg === '') continue;
        if (!preg_match('/(\d{1,2})[.:](\d{2})\s*(?:-|–|—|s\/d|sd|sampai|hingga)\s*(\d{1,2})[.:](\d{2})/u', $seg, $t)) continue;
        $from = (int)$t[1] * 60 + (int)$t[2]; $to = (int)$t[3] * 60 + (int)$t[4];
        if ($from > 24 * 60 || $to > 24 * 60 || $to <= $from) continue;
        $days = [];
        $dayPart = trim(substr($seg, 0, strpos($seg, $t[0])));
        if (preg_match('/setiap hari|tiap hari|every ?day|7 hari/u', $dayPart)) $days = [1, 2, 3, 4, 5, 6, 7];
        elseif (preg_match('/([a-z\']+)\s*(?:-|–|—|s\/d|sd|sampai|hingga)\s*([a-z\']+)/u', $dayPart, $r) && isset($alias[$r[1]], $alias[$r[2]])) {
            $a = $alias[$r[1]]; $b = $alias[$r[2]];
            for ($d = $a, $n = 0; $n < 7; $n++, $d = $d % 7 + 1) { $days[] = $d; if ($d === $b) break; }
        } else {
            foreach (preg_split('/[^a-z\']+/u', $dayPart) as $w) if ($w !== '' && isset($alias[$w])) $days[] = $alias[$w];
        }
        $days = array_values(array_unique($days));
        if ($days) $out[] = ['days' => $days, 'from' => $from, 'to' => $to];
    }
    return $out;
}
// Status layanan konselor saat ini. 'known' = false bila jadwal kosong/tidak terbaca (tidak ada status/balasan otomatis).
// Return: ['known','open','eta' (teks perkiraan balasan, mis. "besok"),'schedule']
function chat_service_status(?string $schedule, ?int $ts = null): array {
    $slots = chat_schedule_parse($schedule);
    $res = ['known' => false, 'open' => false, 'eta' => '', 'schedule' => trim((string)$schedule)];
    if (!$slots) return $res;
    $res['known'] = true;
    $ts = $ts ?? time();
    $dow = (int)date('N', $ts); $min = (int)date('G', $ts) * 60 + (int)date('i', $ts);
    foreach ($slots as $sl) if (in_array($dow, $sl['days'], true) && $min >= $sl['from'] && $min < $sl['to']) { $res['open'] = true; return $res; }
    // Cari pembukaan berikutnya (maks. 7 hari ke depan)
    for ($add = 0; $add <= 7; $add++) {
        $d = (int)date('N', strtotime("+$add day", $ts)); $best = null;
        foreach ($slots as $sl) {
            if (!in_array($d, $sl['days'], true)) continue;
            if ($add === 0 && $sl['from'] <= $min) continue;      // hari ini hanya jika jam buka belum lewat
            if ($best === null || $sl['from'] < $best) $best = $sl['from'];
        }
        if ($best === null) continue;
        $hhmm = sprintf('%02d.%02d', intdiv($best, 60), $best % 60);
        if ($add === 0) $res['eta'] = 'hari ini mulai pukul ' . $hhmm;
        elseif ($add === 1) $res['eta'] = 'besok';
        else $res['eta'] = 'hari ' . CHAT_DAY_NAMES[$d];
        if ($add >= 1) $res['eta'] .= ' (mulai pukul ' . $hhmm . ')';
        break;
    }
    return $res;
}
function chat_service_text(array $st): string {
    if (empty($st['known'])) return '';
    if ($st['open']) return 'Konselor sedang dalam jam layanan.';
    return 'Di luar jam layanan' . ($st['eta'] !== '' ? ', balasan estimasi ' . $st['eta'] : '') . '.';
}
// Lencana kecil status jam layanan (kosong bila jadwal tidak terbaca)
function kon_status_badge(?string $schedule): string {
    $st = chat_service_status($schedule);
    if (!$st['known']) return '';
    return $st['open']
        ? ' <span class="kon-status is-open"><i class="bi bi-circle-fill" aria-hidden="true"></i> Dalam jam layanan</span>'
        : ' <span class="kon-status is-closed"><i class="bi bi-moon-stars" aria-hidden="true"></i> Di luar jam layanan</span>';
}
// Balasan otomatis di luar jam layanan (maks. sekali per 12 jam per percakapan). Return true bila dikirim.
function chat_auto_reply(int $conv, ?string $schedule): bool {
    $st = chat_service_status($schedule);
    if (!$st['known'] || $st['open']) return false;
    $r = db()->prepare("SELECT COUNT(*) FROM chat_messages WHERE conversation_id=? AND is_auto=1 AND created_at > (NOW() - INTERVAL 12 HOUR)");
    $r->execute([$conv]);
    if ((int)$r->fetchColumn() > 0) return false;
    $text = "Terima kasih sudah menghubungi. Saat ini di luar jam layanan konselor (" . $st['schedule'] . ").\n"
          . "Pesanmu sudah tersimpan dan akan dibalas " . ($st['eta'] !== '' ? $st['eta'] : 'pada jam layanan berikutnya') . ".\n"
          . "Jika kamu dalam bahaya atau butuh bantuan segera, hubungi 112 atau orang terdekat.";
    db()->prepare("INSERT INTO chat_messages (conversation_id, sender, body, is_auto) VALUES (?, 'counselor', ?, 1)")->execute([$conv, $text]);
    return true;
}
// Tandai pesan dari pihak lawan sebagai sudah dibaca
function chat_mark_read(int $conv, string $as): void {
    $other = $as === 'user' ? 'counselor' : 'user';
    db()->prepare('UPDATE chat_messages SET read_at=NOW() WHERE conversation_id=? AND sender=? AND read_at IS NULL')->execute([$conv, $other]);
}
// Simpan gambar chat di storage/chat (folder tertutup, tidak bisa diakses langsung dari web).
// Gambar diproses ulang dengan GD agar metadata EXIF/lokasi terhapus. Return [namaFile|null, pesanError|null]
function chat_store_image(string $field): array {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'Gambar gagal diunggah (maks. 2 MB).'];
    if ($f['size'] > 2 * 1024 * 1024) return [null, 'Ukuran gambar maksimal 2 MB.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($map[$mime]) || !@getimagesize($f['tmp_name'])) return [null, 'Format gambar harus JPG, PNG, atau WebP.'];
    $dir = __DIR__ . '/../storage/chat';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return [null, 'Folder penyimpanan gambar tidak dapat dibuat.'];
    $base = bin2hex(random_bytes(12));
    if (!function_exists('imagecreatefromstring')) { // tanpa GD: simpan apa adanya
        $name = $base . '.' . $map[$mime];
        return move_uploaded_file($f['tmp_name'], "$dir/$name") ? [$name, null] : [null, 'Gagal menyimpan gambar.'];
    }
    $img = @imagecreatefromstring((string)file_get_contents($f['tmp_name']));
    if (!$img) return [null, 'Gambar tidak dapat diproses.'];
    $w = imagesx($img); $h = imagesy($img); $max = 1600;
    if (max($w, $h) > $max) {
        $r = $max / max($w, $h);
        $n = imagescale($img, (int)round($w * $r), (int)round($h * $r));
        if ($n) { imagedestroy($img); $img = $n; }
    }
    $ext = $mime === 'image/png' ? 'png' : (($mime === 'image/webp' && function_exists('imagewebp')) ? 'webp' : 'jpg');
    $name = "$base.$ext"; $path = "$dir/$name";
    if ($ext === 'png') { imagealphablending($img, false); imagesavealpha($img, true); $ok = imagepng($img, $path, 6); }
    elseif ($ext === 'webp') $ok = imagewebp($img, $path, 85);
    else $ok = imagejpeg($img, $path, 85);
    imagedestroy($img);
    return $ok ? [$name, null] : [null, 'Gagal menyimpan gambar.'];
}
function chat_unlink_files(array $names): void {
    foreach ($names as $n) {
        if (is_string($n) && preg_match('/^[a-f0-9]{24}\.(jpg|png|webp)$/', $n)) @unlink(__DIR__ . '/../storage/chat/' . $n);
    }
}
// Hapus file lampiran (panggil SEBELUM baris percakapan/akun dihapus dari database)
function chat_purge_files(string $whereSql, int $id): void {
    try {
        $s = db()->prepare("SELECT m.attachment FROM chat_messages m JOIN chat_conversations c ON c.id=m.conversation_id WHERE m.attachment IS NOT NULL AND $whereSql");
        $s->execute([$id]);
        chat_unlink_files($s->fetchAll(PDO::FETCH_COLUMN));
    } catch (Throwable $e) { error_log('chat_purge_files: ' . $e->getMessage()); }
}
function chat_purge_conversation(int $conv): void { chat_purge_files('c.id=?', $conv); }
function chat_purge_user(int $uid): void { chat_purge_files('c.user_id=?', $uid); }
function chat_purge_counselor(int $kid): void { chat_purge_files('c.counselor_id=?', $kid); }

function site_origin(): string {
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (!preg_match('/^[A-Za-z0-9.\-]+(:[0-9]{1,5})?$/', $host)) $host = 'localhost';
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    return ($https ? 'https' : 'http') . '://' . $host;
}
// Notifikasi email saat ada pesan baru. Tanpa isi pesan & tanpa nama (privasi); maks. sekali per 30 menit per percakapan.
function chat_notify(int $conv, string $senderRole): void {
    $col = $senderRole === 'user' ? 'notified_counselor_at' : 'notified_user_at';
    $s = db()->prepare("SELECT c.$col AS last_n, u.email, u.chat_notify, k.contact_email
        FROM chat_conversations c JOIN users u ON u.id=c.user_id JOIN counselors k ON k.id=c.counselor_id WHERE c.id=?");
    $s->execute([$conv]);
    $r = $s->fetch();
    if (!$r) return;
    if ($r['last_n'] && time() - strtotime($r['last_n']) < 1800) return;
    if ($senderRole === 'counselor') {            // penerima: pengguna (hanya bila mengaktifkan di Profil)
        if (!(int)$r['chat_notify']) return;
        $to = $r['email']; $link = site_origin() . url('dashboard.php') . '#chat';
        $text = "Halo,\n\nAda pesan baru untukmu di MindCare.\nBuka: $link\n\nKamu bisa mematikan notifikasi ini kapan saja di halaman Profil.\n";
    } else {                                      // penerima: konselor (email kontak)
        $to = (string)$r['contact_email']; $link = site_origin() . url('counselor/inbox.php');
        $text = "Halo,\n\nAda pesan baru dari pengguna MindCare.\nBuka kotak masuk: $link\n";
    }
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return;
    $host = preg_replace('/:\d+$/', '', parse_url(site_origin(), PHP_URL_HOST) ?: 'localhost');
    $headers = "From: MindCare <noreply@$host>\r\nContent-Type: text/plain; charset=UTF-8\r\nX-Mailer: MindCare";
    $subject = mb_encode_mimeheader('Ada pesan baru di MindCare', 'UTF-8');
    if (@mail($to, $subject, $text, $headers)) {
        db()->prepare("UPDATE chat_conversations SET $col=NOW() WHERE id=?")->execute([$conv]);
    } else {
        error_log('chat_notify: mail() gagal (server email belum dikonfigurasi?)');
    }
}
// HTML satu gelembung pesan (render awal di server; JS di bawah membuat struktur yang sama untuk pesan baru)
function chat_msg_html(array $m): string {
    $cls = 'chat-msg ' . ($m['mine'] ? 'mine' : 'theirs') . ($m['deleted'] ? ' deleted' : '');
    $h = '<div class="' . $cls . '" data-id="' . (int)$m['id'] . '">';
    if ($m['deleted']) {
        $h .= '<div class="chat-bubble is-deleted"><i class="bi bi-slash-circle" aria-hidden="true"></i> Pesan dihapus</div>';
    } else {
        $h .= '<div class="chat-bubble' . ($m['img'] ? ' has-img' : '') . ($m['auto'] ? ' is-auto' : '') . '">';
        if ($m['auto']) $h .= '<div class="chat-auto-label"><i class="bi bi-robot" aria-hidden="true"></i> Balasan otomatis</div>';
        if ($m['img']) $h .= '<a class="chat-img" href="' . e($m['img']) . '" target="_blank" rel="noopener"><img src="' . e($m['img']) . '" alt="Gambar terkirim" loading="lazy"></a>';
        if ($m['body'] !== '') $h .= '<div class="chat-text">' . nl2br(e($m['body'])) . '</div>';
        $h .= '</div>';
    }
    $h .= '<span class="chat-meta"><span class="chat-time">' . e($m['time']) . '</span>';
    if ($m['canUnsend'] > 0) $h .= '<button type="button" class="chat-unsend" data-left="' . (int)$m['canUnsend'] . '" title="Hapus pesan ini (salah kirim)">Hapus</button>';
    return $h . '</span></div>';
}
// Kotak percakapan (dipakai halaman chat pengguna & konselor)
// Opsi: conv, as, back, name, sub, photo, note, empty,
//       menu ('user' = Bersihkan chat / Hapus untukku; 'counselor' = Arsipkan / Buka kembali; null = tanpa menu),
//       archived (bool, untuk konselor), status (hasil chat_service_status(), hanya untuk tampilan pengguna)
function chat_render_ui(array $o): void {
    $msgs = chat_messages($o['conv'], 0, $o['as']);
    chat_mark_read($o['conv'], $o['as']);
    $lastId = $msgs ? end($msgs)['id'] : 0; $lastDay = $msgs ? end($msgs)['day'] : '';
    $menu = $o['menu'] ?? (!empty($o['deletable']) ? 'user' : null);
    $st = $o['status'] ?? null; $svcText = $st ? chat_service_text($st) : '';
    $cfg = ['conv' => $o['conv'], 'as' => $o['as'], 'api' => url('chat-api.php'), 'csrf' => csrf_token(), 'last' => $lastId, 'lastDay' => $lastDay];
    $ask = fn(string $t): string => 'return confirm(' . e(json_encode($t, JSON_UNESCAPED_UNICODE)) . ')';
?>
<section class="chat-wrap" aria-label="Ruang chat">
  <header class="chat-head">
    <a class="chat-back" href="<?= e($o['back']) ?>" aria-label="Kembali"><i class="bi bi-arrow-left"></i></a>
    <?php if (!empty($o['photo'])): ?><img class="chat-avatar" src="<?= e($o['photo']) ?>" alt=""><?php else: ?><span class="chat-avatar chat-avatar-ph"><i class="bi bi-person-fill"></i></span><?php endif; ?>
    <div class="chat-peer"><strong><?= e($o['name']) ?></strong><small><?= e($o['sub']) ?></small></div>
    <?php if ($menu === 'user'): ?>
    <details class="chat-menu ms-auto"><summary class="chat-menu-btn" title="Menu percakapan" aria-label="Menu percakapan"><i class="bi bi-three-dots-vertical"></i></summary>
      <div class="chat-menu-pop">
        <form method="post" onsubmit="<?= $ask('Bersihkan chat ini dari tampilanmu? Konselor tetap dapat melihat riwayatnya.') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="clear">
          <button class="chat-menu-item" type="submit"><i class="bi bi-eraser" aria-hidden="true"></i><span><strong>Bersihkan chat</strong><small>Sembunyikan riwayat dari tampilanmu. Konselor tetap bisa melihatnya. Berguna jika HP dipakai bersama.</small></span></button></form>
        <form method="post" onsubmit="<?= $ask('Hapus percakapan ini untukmu? Percakapan hilang dari daftarmu. Konselor masih dapat melihat riwayatnya, dan datanya dibuang permanen setelah ' . CHAT_RETENTION_DAYS . ' hari.') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete">
          <button class="chat-menu-item is-danger" type="submit"><i class="bi bi-trash3" aria-hidden="true"></i><span><strong>Hapus untukku</strong><small>Percakapan hilang dari daftarmu. Data dibuang permanen setelah <?= (int)CHAT_RETENTION_DAYS ?> hari.</small></span></button></form>
      </div></details>
    <?php elseif ($menu === 'counselor'): ?>
    <form method="post" class="ms-auto" onsubmit="<?= $ask(!empty($o['archived']) ? 'Buka kembali percakapan ini dari arsip?' : 'Arsipkan percakapan ini? Riwayat tidak dihapus dan percakapan akan terbuka lagi bila pengguna menghubungi kembali.') ?>"><?= csrf_field() ?>
      <input type="hidden" name="action" value="<?= !empty($o['archived']) ? 'unarchive' : 'archive' ?>">
      <button class="btn btn-outline-primary btn-sm" type="submit"><i class="bi bi-<?= !empty($o['archived']) ? 'box-arrow-up' : 'archive' ?>" aria-hidden="true"></i> <?= !empty($o['archived']) ? 'Buka kembali' : 'Arsipkan' ?></button></form>
    <?php endif; ?>
  </header>
  <div class="chat-note"><i class="bi bi-shield-heart" aria-hidden="true"></i> <?= e($o['note']) ?></div>
  <?php if ($st && !empty($st['known'])): ?>
  <div class="chat-svc <?= $st['open'] ? 'is-open' : 'is-closed' ?>" id="chat-svc" role="status"><i class="bi bi-clock-history" aria-hidden="true"></i> <span id="chat-svc-text"><?= e($svcText) ?></span><?php if ($st['schedule'] !== ''): ?> <small>Jadwal: <?= e($st['schedule']) ?></small><?php endif; ?></div>
  <?php endif; ?>
  <div class="chat-log" id="chat-log" role="log" aria-live="polite" tabindex="0">
    <?php if (!$msgs): ?><p class="chat-empty" id="chat-empty"><?= e($o['empty']) ?></p><?php endif; ?>
    <?php $d = ''; foreach ($msgs as $m): if ($m['day'] !== $d): $d = $m['day']; ?><div class="chat-day"><span><?= e($m['dayLabel']) ?></span></div><?php endif; ?>
    <?= chat_msg_html($m) ?>
    <?php endforeach; ?>
  </div>
  <p class="chat-error" id="chat-error" role="alert" hidden></p>
  <div class="chat-preview" id="chat-preview" hidden><i class="bi bi-image" aria-hidden="true"></i><span id="chat-preview-name"></span><button type="button" id="chat-preview-x" aria-label="Batalkan lampiran"><i class="bi bi-x-lg"></i></button></div>
  <form class="chat-form" id="chat-form" autocomplete="off">
    <label class="chat-attach" for="chat-file" title="Kirim gambar (JPG/PNG/WebP, maks. 2 MB)"><i class="bi bi-image"></i><span class="visually-hidden">Lampirkan gambar</span></label>
    <input type="file" id="chat-file" accept="image/jpeg,image/png,image/webp" hidden>
    <textarea id="chat-input" rows="1" maxlength="1000" placeholder="Tulis pesan…" aria-label="Tulis pesan"></textarea>
    <button class="chat-send" id="chat-send" type="submit" aria-label="Kirim"><i class="bi bi-send-fill"></i></button>
  </form>
  <noscript><p class="chat-error">Aktifkan JavaScript untuk mengirim dan menerima pesan.</p></noscript>
</section>
<script>
(function(){
  const cfg = <?= json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const log = document.getElementById('chat-log'), form = document.getElementById('chat-form'),
        ta = document.getElementById('chat-input'), btn = document.getElementById('chat-send'), err = document.getElementById('chat-error');
  const fileIn = document.getElementById('chat-file'), prev = document.getElementById('chat-preview'), prevName = document.getElementById('chat-preview-name');
  let picked = null;
  let last = cfg.last, lastDay = cfg.lastDay, sending = false;
  const toEnd = () => { log.scrollTop = log.scrollHeight; };
  const showErr = t => { err.textContent = t; err.hidden = !t; };

  // Menu "⋮": tutup saat klik di luar
  document.addEventListener('click', e => document.querySelectorAll('details.chat-menu[open]').forEach(d => { if (!d.contains(e.target)) d.removeAttribute('open'); }));

  // Hapus pesan sendiri: tombol hanya muncul selama batas waktu
  function armUnsend(btnEl, left){
    btnEl.dataset.until = String(Date.now() + left * 1000);
    btnEl.addEventListener('click', () => unsend(btnEl));
  }
  function expireUnsend(){
    const now = Date.now();
    log.querySelectorAll('.chat-unsend').forEach(b => { if (now > Number(b.dataset.until || 0)) b.remove(); });
  }
  function markDeleted(w){
    w.classList.add('deleted');
    const b = w.querySelector('.chat-bubble'); if (b) { b.className = 'chat-bubble is-deleted'; b.textContent = ''; const i = document.createElement('i'); i.className = 'bi bi-slash-circle'; i.setAttribute('aria-hidden', 'true'); b.appendChild(i); b.appendChild(document.createTextNode(' Pesan dihapus')); }
    const u = w.querySelector('.chat-unsend'); if (u) u.remove();
  }
  async function unsend(b){
    const w = b.closest('.chat-msg'); if (!w || !confirm('Hapus pesan ini? Pesan akan diganti teks "Pesan dihapus" untuk kedua pihak.')) return;
    b.disabled = true; showErr('');
    const fd = new FormData(); fd.append('action', 'unsend'); fd.append('as', cfg.as); fd.append('conv', cfg.conv); fd.append('csrf', cfg.csrf); fd.append('msg', w.dataset.id);
    try {
      const r = await fetch(cfg.api, {method: 'POST', body: fd, credentials: 'same-origin', headers: {'Accept': 'application/json'}});
      const j = await r.json().catch(() => ({}));
      if (r.ok) markDeleted(w); else { showErr(j.error || 'Pesan belum bisa dihapus.'); b.disabled = false; if (r.status === 422) b.remove(); }
    } catch (x) { showErr('Koneksi bermasalah. Coba lagi.'); b.disabled = false; }
  }
  log.querySelectorAll('.chat-unsend').forEach(b => armUnsend(b, Number(b.dataset.left || 0)));

  function add(m){
    if (log.querySelector('[data-id="' + m.id + '"]')) return;
    const near = log.scrollHeight - log.scrollTop - log.clientHeight < 120;
    const empty = document.getElementById('chat-empty'); if (empty) empty.remove();
    if (m.day !== lastDay) { lastDay = m.day; const d = document.createElement('div'); d.className = 'chat-day'; const sp = document.createElement('span'); sp.textContent = m.dayLabel; d.appendChild(sp); log.appendChild(d); }
    const w = document.createElement('div'); w.className = 'chat-msg ' + (m.mine ? 'mine' : 'theirs') + (m.deleted ? ' deleted' : ''); w.dataset.id = m.id;
    const b = document.createElement('div');
    if (m.deleted) {
      b.className = 'chat-bubble is-deleted'; const i = document.createElement('i'); i.className = 'bi bi-slash-circle'; i.setAttribute('aria-hidden', 'true'); b.appendChild(i); b.appendChild(document.createTextNode(' Pesan dihapus'));
    } else {
      b.className = 'chat-bubble' + (m.img ? ' has-img' : '') + (m.auto ? ' is-auto' : '');
      if (m.auto) { const al = document.createElement('div'); al.className = 'chat-auto-label'; const ai = document.createElement('i'); ai.className = 'bi bi-robot'; ai.setAttribute('aria-hidden', 'true'); al.appendChild(ai); al.appendChild(document.createTextNode(' Balasan otomatis')); b.appendChild(al); }
      if (m.img) { const a = document.createElement('a'); a.className = 'chat-img'; a.href = m.img; a.target = '_blank'; a.rel = 'noopener';
        const im = document.createElement('img'); im.src = m.img; im.alt = 'Gambar terkirim'; im.addEventListener('load', () => { if (near || m.mine) toEnd(); }); a.appendChild(im); b.appendChild(a); }
      if (m.body) { const tx = document.createElement('div'); tx.className = 'chat-text'; tx.textContent = m.body; b.appendChild(tx); }
    }
    const meta = document.createElement('span'); meta.className = 'chat-meta';
    const t = document.createElement('span'); t.className = 'chat-time'; t.textContent = m.time; meta.appendChild(t);
    if (m.canUnsend > 0) { const u = document.createElement('button'); u.type = 'button'; u.className = 'chat-unsend'; u.textContent = 'Hapus'; u.title = 'Hapus pesan ini (salah kirim)'; armUnsend(u, m.canUnsend); meta.appendChild(u); }
    w.appendChild(b); w.appendChild(meta); log.appendChild(w);
    if (m.id > last) last = m.id;
    if (near || m.mine) toEnd();
  }
  function applySvc(s){
    const el = document.getElementById('chat-svc'), tx = document.getElementById('chat-svc-text');
    if (!el || !tx || !s || !s.known) return;
    tx.textContent = s.text; el.classList.toggle('is-open', !!s.open); el.classList.toggle('is-closed', !s.open);
  }
  async function poll(){
    if (document.hidden || sending) return;
    try {
      const r = await fetch(cfg.api + '?action=poll&as=' + cfg.as + '&conv=' + cfg.conv + '&after=' + last, {credentials: 'same-origin', headers: {'Accept': 'application/json'}});
      if (r.status === 401) { location.reload(); return; }
      if (!r.ok) return;
      const j = await r.json(); (j.messages || []).forEach(add);
      (j.unsent || []).forEach(id => { const w = log.querySelector('[data-id="' + id + '"]'); if (w && !w.classList.contains('deleted')) markDeleted(w); });
      applySvc(j.svc); expireUnsend();
    } catch (e) {}
  }
  const grow = () => { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 130) + 'px'; };
  function clearPick(){ picked = null; fileIn.value = ''; prev.hidden = true; }
  fileIn.addEventListener('change', () => {
    const f = fileIn.files[0]; if (!f) return;
    if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { showErr('Format gambar harus JPG, PNG, atau WebP.'); clearPick(); return; }
    if (f.size > 2 * 1024 * 1024) { showErr('Ukuran gambar maksimal 2 MB.'); clearPick(); return; }
    showErr(''); picked = f; prevName.textContent = f.name; prev.hidden = false;
  });
  document.getElementById('chat-preview-x').addEventListener('click', clearPick);
  ta.addEventListener('input', grow);
  ta.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); } });
  form.addEventListener('submit', async e => {
    e.preventDefault();
    const text = ta.value.trim(); if ((!text && !picked) || sending) return;
    sending = true; btn.disabled = true; showErr('');
    const fd = new FormData(); fd.append('action', 'send'); fd.append('as', cfg.as); fd.append('conv', cfg.conv); fd.append('csrf', cfg.csrf); fd.append('body', text);
    if (picked) fd.append('image', picked);
    try {
      const r = await fetch(cfg.api, {method: 'POST', body: fd, credentials: 'same-origin', headers: {'Accept': 'application/json'}});
      const j = await r.json().catch(() => ({}));
      if (r.ok && (j.messages || j.message)) { (j.messages || [j.message]).forEach(add); ta.value = ''; grow(); clearPick(); applySvc(j.svc); }
      else showErr(j.error || 'Pesan belum terkirim. Coba lagi.');
    } catch (x) { showErr('Koneksi bermasalah. Coba lagi.'); }
    sending = false; btn.disabled = false; ta.focus();
  });
  document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
  setInterval(poll, 4000);
  setInterval(expireUnsend, 15000);
  toEnd();
})();
</script>
<?php }


// Halaman login/daftar: tombol kembali di atas container
function auth_back(string $max = '1000px', string $href = 'index.php', string $label = 'Kembali ke Beranda'): string {
    return '<div class="auth-top" style="max-width:' . e($max) . '"><a class="btn btn-outline-primary btn-sm auth-back-btn" href="' . e(url($href)) . '"><i class="bi bi-arrow-left" aria-hidden="true"></i> ' . e($label) . '</a></div>';
}

// Halaman login/daftar pengguna: pilihan masuk sebagai admin / konselor (di bawah container)
function auth_roles(): string {
    return '<nav class="auth-roles" aria-label="Pilihan login lainnya"><span class="auth-roles-label">Masuk sebagai</span>'
        . '<a class="auth-role" href="' . e(url('admin/login.php')) . '"><span class="auth-role-ic" aria-hidden="true"><i class="bi bi-shield-lock"></i></span>Admin</a>'
        . '<a class="auth-role" href="' . e(url('counselor/login.php')) . '"><span class="auth-role-ic" aria-hidden="true"><i class="bi bi-person-heart"></i></span>Konselor</a></nav>';
}
