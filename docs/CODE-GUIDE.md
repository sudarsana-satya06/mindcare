# Panduan Kode Penting

## Struktur
```
config/config.php      baca .env, mode development/production, handler error
includes/db.php        koneksi PDO (prepared statements asli)
includes/helpers.php   session, header keamanan, e(), CSRF, flash, login throttle, helper mood
includes/header.php / footer.php         layout halaman publik & user
includes/admin_layout.php                layout + gerbang akses admin + upload gambar
admin/*.php            halaman admin;  setup/*.php  skrip CLI (admin, backup, cleanup)
database/*.sql         skema (lokal) & skema hosting
```

## Alur autentikasi
`login.php` → ambil user dari DB (prepared statement) → `password_verify()` → `session_regenerate_id(true)` (cegah session fixation) → simpan `$_SESSION['user_id']`.
Admin memakai kunci terpisah `$_SESSION['admin_id']` dan query `role="admin"`. Halaman privat memanggil `require_user()`; halaman admin memuat `admin_layout.php` yang memanggil `require_admin()` dan **memeriksa ulang ke database** bahwa admin masih aktif.

## Keamanan inti
- **SQL injection:** semua query memakai `prepare()` + `execute([...])`. `ATTR_EMULATE_PREPARES=false` memakai prepared statement asli.
- **XSS:** setiap output lewat `e()` (`htmlspecialchars`). Teks panjang memakai `nl2br(e($x))` — escape dulu, baru baris baru.
- **CSRF:** `csrf_field()` menanam token di form; `csrf_check()` membandingkan dengan `hash_equals()` di setiap POST.
- **Kepemilikan data:** setiap query data pribadi memakai `WHERE ... AND user_id = ?` dari session, bukan dari input. Contoh: `DELETE FROM journals WHERE id=? AND user_id=?` — ID milik orang lain tidak berpengaruh.
- **Privasi:** admin hanya menjalankan `COUNT(...)` pada tabel mood/jurnal/penilaian; tidak ada query yang membaca isinya. Hasil Cek Kondisi hanya menyimpan skor+tingkat jika dicentang.
- **Unggahan:** `upload_image()` memeriksa ukuran, MIME asli (`finfo`), `getimagesize`, lalu menyimpan dengan nama acak; folder `uploads/` menolak eksekusi PHP.
- **Brute force:** tabel `login_attempts`, maks. 5 percobaan/15 menit per IP.
- **Session:** cookie `HttpOnly`, `SameSite=Lax`, `Secure` di HTTPS, mode strict, kedaluwarsa 2 jam idle.
- **Header:** `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, CSP, HSTS (HTTPS).

## Pola yang dipakai ulang
- **PRG (Post/Redirect/Get):** setelah POST berhasil → `flash()` lalu `redirect()` agar refresh tidak mengirim ulang.
- **Satu file, banyak mode:** `journal.php` & admin memakai `?new`, `?edit=ID`, `?view=ID`.
- **`mood_chart_data()`:** satu fungsi dipakai dashboard & mood tracker; rata-rata skor per tanggal untuk Chart.js (deskriptif, bukan diagnosis).
- **`delete_modal()`:** modal konfirmasi hapus yang dipakai semua halaman admin.

## Cara menambah fitur
1. Tambah tabel di SQL (beri `user_id` + `ON DELETE CASCADE` bila data pribadi).
2. Buat halaman: `require_user()` → proses POST (`csrf_check()`, validasi, prepared statement) → tampilkan dengan `e()`.
3. Jika ingin masuk laporan, tambahkan satu entri query agregat di `admin/reports.php`.

## Batasan yang perlu diketahui
- Sesi user dan admin berbagi satu session PHP di browser yang sama; logout salah satu mengakhiri keduanya.
- CSP memakai `'unsafe-inline'` karena ada skrip/gaya inline; untuk keamanan lebih ketat, pindahkan ke file terpisah + nonce.
- Pertanyaan Cek Kondisi adalah refleksi umum, **bukan instrumen klinis tervalidasi**. Konsultasikan dengan psikolog sebelum dipakai luas.
- Belum ada fitur "lupa password" (memerlukan layanan email/SMTP).

## Chat: hapus, bersihkan, arsip, jam layanan (tahap 3)
- **Hapus pesan sendiri** (`chat_unsend()`): pengirim saja, maks. `CHAT_UNSEND_SECONDS` (10 menit, dihitung oleh waktu database). Isi & lampiran dikosongkan, baris tetap ada (`unsent_at`) dan tampil "Pesan dihapus" di kedua sisi.
- **Bersihkan chat / Hapus untukku** (`chat_user_clear()`): hanya mengisi `chat_messages.deleted_by_user_at`; konselor tetap melihat riwayat (`deleted_by_counselor_at` untuk sisi konselor). "Hapus untukku" juga mengisi `chat_conversations.user_hidden_at` sehingga percakapan hilang dari daftar pengguna.
- **Pembuangan permanen** (`chat_purge_expired()`, juga dipanggil `setup/cleanup.php`): pesan yang disembunyikan kedua pihak, dan percakapan yang `user_hidden_at`-nya lebih tua dari `CHAT_RETENTION_DAYS` (90 hari).
- **Arsip konselor**: `chat_conversations.counselor_archived_at`. Terbuka otomatis saat pengguna mengirim pesan baru, atau manual lewat "Buka kembali". Inbox punya tab Aktif/Arsip.
- **Jam layanan**: `chat_schedule_parse()` membaca kolom `counselors.schedule` (mis. `Senin & Selasa, 09.00 - 15.00`, atau beberapa slot dipisah `;` seperti `Senin & Selasa, 09.00 - 12.00; Kamis, 13.00 - 15.00`); `chat_service_status()` menghitung buka/tutup & perkiraan balasan; `chat_auto_reply()` mengirim balasan otomatis (ditandai `is_auto`, maks. 1x/12 jam per percakapan). Jadwal yang tidak terbaca = tidak ada status/balasan otomatis, chat tetap berjalan.
- Skema ditambah otomatis (`ensure_counselor_schema()`, versi sesi `_kon_schema_v4`); versi manual: `database/update_chat_tahap3.sql`.
