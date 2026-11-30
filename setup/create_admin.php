<?php
// Jalankan HANYA via terminal:  php setup/create_admin.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Forbidden'); }
require_once __DIR__ . '/../includes/db.php';

echo "Nama admin: ";   $name  = trim(fgets(STDIN));
echo "Email admin: ";  $email = strtolower(trim(fgets(STDIN)));
echo "Password (min 12 karakter): "; $pw = trim(fgets(STDIN));

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 12 || $name === '') exit("Input tidak valid.\n");
db()->prepare('INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,"admin")')
    ->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
echo "Admin dibuat. Login di /admin/login.php\n";
