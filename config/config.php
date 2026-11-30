<?php
// Membaca .env sederhana (jangan commit .env ke repository publik)
$envFile = __DIR__ . '/../.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if ($line[0] === '#' || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $_ENV[trim($k)] = trim($v);
    }
}
function env(string $key, $default = null) { return $_ENV[$key] ?? $default; }

define('APP_ENV', env('APP_ENV', 'production'));
define('BASE_URL', rtrim(env('BASE_URL', ''), '/'));

if (APP_ENV === 'development') { ini_set('display_errors', '1'); }
else { ini_set('display_errors', '0'); ini_set('log_errors', '1'); }
error_reporting(E_ALL);
date_default_timezone_set('Asia/Jakarta');

// Produksi: jangan tampilkan detail error ke pengunjung
if (APP_ENV !== 'development') {
    set_exception_handler(function (Throwable $ex) {
        error_log($ex);
        if (!headers_sent()) http_response_code(500);
        $f = __DIR__ . '/../500.html';
        echo is_file($f) ? file_get_contents($f) : 'Terjadi kesalahan pada server.';
    });
}
