# Panduan Deployment MindCare ke Hosting

## 0. Persiapan
- Hosting dengan **PHP 8.1+**, **MySQL/MariaDB**, dan ekstensi `pdo_mysql`, `fileinfo` (biasanya cPanel sudah ada).
- Domain dengan **SSL/HTTPS** (Let's Encrypt gratis di kebanyakan hosting).

## 1. Buat database
1. cPanel → **MySQL Databases** → buat database (mis. `akunku_mindcare`), buat user + password kuat, lalu **Add User to Database** dengan *All Privileges*.
2. cPanel → **phpMyAdmin** → pilih database tadi → tab **Import** → pilih `database/mindcare_hosting.sql`.
   - File ini sudah tanpa `CREATE DATABASE`/`USE` dan **tanpa data demo**.
   - Jangan import `mindcare.sql` di hosting (nama database di hosting berawalan akun dan tidak boleh dibuat lewat SQL).

## 2. Unggah file
1. Zip folder proyek (tanpa `.env` lokal Anda), unggah lewat **File Manager** ke `public_html` (atau subfolder), lalu **Extract**.
2. Pastikan `index.php` berada langsung di folder web (bukan `public_html/mindcare/mindcare/`).

## 3. Konfigurasi `.env`
Buat file `.env` di folder proyek (File Manager → New File):
```
DB_HOST=localhost
DB_NAME=akunku_mindcare
DB_USER=akunku_user
DB_PASS=PASSWORD_DATABASE_ANDA
APP_ENV=production
BASE_URL=
```
`BASE_URL` kosong jika di domain utama; isi `/subfolder` jika di subfolder. **Wajib `APP_ENV=production`** agar detail error tidak tampil ke pengunjung.

## 4. Buat akun admin (aman)
**Jika hosting punya SSH/Terminal:** `php setup/create_admin.php`.

**Jika tidak ada SSH (shared hosting biasa):**
1. Di komputer lokal (Terminal Laragon): `php -r "echo password_hash('PASSWORD_PANJANG_ANDA', PASSWORD_DEFAULT);"` → salin hasilnya (diawali `$2y$`).
2. phpMyAdmin → tab **SQL** → jalankan:
```sql
INSERT INTO users (full_name, email, password_hash, role)
VALUES ('Nama Admin', 'email@anda.com', 'HASH_DARI_LANGKAH_1', 'admin');
```
Jangan menyimpan password asli di mana pun di server.

## 5. HTTPS
Setelah SSL aktif, buka `.htaccess` dan hapus tanda `#` pada 3 baris `RewriteEngine/RewriteCond/RewriteRule` agar semua akses dialihkan ke HTTPS. Cookie sesi otomatis ber-flag `Secure` saat HTTPS.

## 6. Permission file
- Folder: `755`, file: `644`.
- Folder `uploads/articles` dan `uploads/counselors` harus **bisa ditulis** oleh server (biasanya `755` sudah cukup; jika unggah gagal coba `775`). Jangan `777`.
- `.env` sebaiknya `600`/`640`.

## 7. Cek keamanan setelah online
- Buka `https://domain-anda/.env`, `/config/config.php`, `/database/mindcare.sql` → harus **403/404**.
- Buka `/uploads/` → tidak boleh menampilkan daftar file.
- Sengaja buka halaman error (mis. URL ngawur) → tidak boleh muncul path/kode.
- Login admin berhasil; login user biasa ke `/admin/dashboard.php` ditolak.

## 8. Backup berkala
- **Database:** `php setup/backup.php` (menyimpan ke `storage/backups`, menyimpan 14 terakhir). Di cPanel → **Cron Jobs** (mis. tiap hari 02:00):
  `php /home/akunku/public_html/setup/backup.php`
  Tanpa SSH, gunakan fitur **Backup** cPanel atau ekspor manual via phpMyAdmin.
- **File:** unduh folder `uploads/` secara berkala.
- Simpan salinan **di luar server** (komputer/cloud). Uji pemulihan sesekali.

## 9. Retensi data
Jadwalkan mingguan: `php setup/cleanup.php` (hapus percobaan login lama, log aktivitas > 12 bulan, pesan terbaca > 12 bulan).

## 10. Sebelum dipublikasikan
- Jika MindCare dipakai hanya sebagai project sekolah, data konselor boleh berupa data contoh (tanpa sertifikasi) dan tetap berlabel DATA CONTOH. Jika kelak dipublikasikan sungguhan, ganti dengan data asli yang terverifikasi.
- Tinjau **Kebijakan Privasi & Syarat Penggunaan** di `about.php` (masih draf) bersama pihak yang berwenang/ahli hukum, sesuai UU PDP No. 27/2022.
- Perbarui email/telepon admin di **Admin → Pengaturan**.
- Jangan unggah `.env` atau `storage/backups` ke repository publik (sudah ada di `.gitignore`).
