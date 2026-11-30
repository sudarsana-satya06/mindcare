# MindCare — Versi Lengkap (Tahap 1–5)

## Jalankan di XAMPP
1. Salin folder `mindcare` ke `C:\xampp\htdocs\`.
2. Start Apache dan MySQL di XAMPP Control Panel.
3. Buka phpMyAdmin → tab Import → pilih `database/mindcare.sql`.
4. Salin `.env.example` menjadi `.env`, sesuaikan DB_* dan `BASE_URL=/mindcare`.
5. Buat admin (terminal, di folder proyek): `php setup/create_admin.php`
6. Buka http://localhost/mindcare/ — admin: http://localhost/mindcare/admin/login.php
7. Letakkan logo di `assets/images/logo.png`.

## Sudah ada (Tahap 1)
Skema 10 tabel + login_attempts, registrasi, login/logout user, login/logout admin (session terpisah),
CSRF, prepared statements, pembatasan login, regenerasi session, beranda, dashboard dasar.

## Daftar uji Tahap 1
- Daftar email baru → berhasil; email sama → ditolak; password <8 → ditolak.
- Login salah 5x → terkunci 15 menit.
- Buka dashboard.php tanpa login → diarahkan ke login.
- Akun user tidak bisa login di admin/login.php, dan sebaliknya.
- Setelah logout, tombol Back tidak membuka halaman privat.

## Tahap berikutnya
2) halaman publik (artikel, tentang, kontak, konselor) · 3) cek kondisi, mood, jurnal, profil, dashboard lengkap ·
4) admin CRUD & laporan · 5) hardening & deployment.

## Tahap 2 (halaman publik)
Import tambahan (opsional, data demo): `mysql -u root < database/tahap2_demo_articles.sql`

Import 12 artikel asli (menggantikan artikel demo): `mysql -u root mindcare < database/artikel_mindcare.sql`

Gambar sampul 12 artikel sudah ada di `uploads/articles/` (nama file = slug artikel) dan terhubung otomatis lewat file SQL yang sama. Ulangi impor jika sebelumnya sudah mengimpor versi tanpa gambar.

Halaman baru: articles.php (cari, filter, pagination), article-detail.php (artikel terkait), counselors.php,
about.php (visi, misi, privasi, syarat), contact.php (tersimpan ke tabel contact_messages).

### Daftar uji Tahap 2
- Cari "napas" di Artikel → hanya artikel cocok tampil; filter kategori bekerja; pagination muncul bila >6 artikel.
- Artikel draft tidak tampil di daftar, dan `article-detail.php?slug=demo-draft` menghasilkan 404.
- Detail artikel menampilkan artikel terkait sekategori.
- Konselor demo berlabel DATA DEMO; tombol kontak hanya muncul jika datanya ada.
- Formulir kontak: input kosong ditolak; kirim valid → pesan sukses & masuk tabel; kirim >3x per jam ditolak.
- Teks dengan `<script>` di judul/pesan tampil sebagai teks biasa (aman dari XSS).

## Tahap 3 (fitur user)
Tidak ada perubahan database. Halaman baru: condition-check.php, mood-tracker.php, journal.php, profile.php; dashboard.php dilengkapi grafik.

### Daftar uji Tahap 3
- Cek Kondisi: kirim tanpa jawab lengkap → ditolak; progres bar bertambah; hasil berbahasa empatik + peringatan "bukan diagnosis"; hasil HANYA tersimpan jika checkbox persetujuan dicentang; tombol hapus riwayat bekerja.
- Mood: tambah, edit, hapus (modal konfirmasi); tanggal masa depan ditolak; grafik berubah untuk Minggu/Bulan/3 Bulan; empty state muncul saat kosong.
- Jurnal: tambah, cari, edit, hapus (modal); buka `journal.php?view=ID` milik akun lain → ditolak ("tidak ditemukan").
- Profil: ubah nama/username; ganti password (password lama wajib benar); hapus akun (password + ketik HAPUS) → semua data user hilang.
- Dashboard: angka & grafik hanya milik akun yang login (uji dengan dua akun).

## Tahap 4 (panel admin)
Tidak ada perubahan database. Login: /admin/login.php. Menu: Dashboard, Pengguna, Konselor, Artikel, Laporan, Pesan, Pengaturan.
Folder `uploads/articles` dan `uploads/counselors` harus bisa ditulis server (di Laragon/XAMPP sudah otomatis).

### Daftar uji Tahap 4
- Dashboard: kartu angka & 2 grafik tampil; tidak ada isi jurnal/refleksi.
- Pengguna: cari, pagination, edit nama/email (email ganda ditolak), aktif/nonaktif (akun nonaktif tidak bisa login), hapus (modal) — akun admin tidak muncul.
- Konselor: tambah/edit/hapus; unggah foto .jpg ok, file .php/.txt atau >2 MB ditolak; nonaktif → hilang dari halaman publik.
- Artikel: simpan draft (tidak tampil publik), pratinjau draft, publikasikan (muncul publik), slug ganda ditolak, filter & cari, hapus.
- Laporan: ubah tanggal & kelompok (harian/mingguan/bulanan); unduh CSV dan buka di Excel.
- Pesan: kirim dari contact.php → muncul di admin; tandai dibaca; hapus.
- Akses: buka /admin/dashboard.php sebagai user biasa atau tanpa login → dialihkan ke login admin.

## Tahap 5 (pengamanan & deployment)
- Header keamanan, CSP, session ketat + kedaluwarsa 2 jam, penanganan error produksi (`500.html`, `404.html`).
- Folder sensitif (`includes`, `config`, `database`, `setup`, `docs`, `storage`) diblokir dari akses web.
- `database/mindcare_hosting.sql` (tanpa data demo) untuk hosting.
- `setup/backup.php` (backup DB, simpan 14 terakhir) dan `setup/cleanup.php` (retensi data).
- Dokumen: `docs/DEPLOY.md` (hosting), `docs/TESTING.md` (checklist uji), `docs/CODE-GUIDE.md` (penjelasan kode).
- Perbaikan: query di dashboard disederhanakan agar lebih kompatibel.

## Tahap 6 (desain ulang sesuai panduan desain)
File berubah: assets/css/style.css, includes/header.php, includes/footer.php, index.php, login.php, register.php (+ persetujuan Kebijakan Privasi), assets/images/hero.svg & support.svg (ilustrasi orisinal).
Halaman lain (artikel, mood, jurnal, cek kondisi, konselor, admin) otomatis memakai warna, font, tombol, dan kartu baru dari style.css.
Warna & ukuran diatur lewat variabel di bagian atas style.css (mis. --btn-bg untuk warna tombol).

## Tahap 7 (pembaruan Beranda & akses fitur)
Beranda: hero → 3 kartu fitur (`#fitur-utama`) → Informasi Konselor (scroll horizontal, data dari database) → artikel → tentang → CTA.
Menu "Cek Kondisi" di navbar/footer kini menuju `index.php#fitur-utama`. Mood Tracker dan Jurnal Harian tidak bergantung pada Cek Kondisi.
Tamu yang menekan kartu fitur diarahkan ke login lalu dikembalikan ke fitur tersebut.

## Catatan project sekolah
MindCare dikembangkan sebagai project sekolah. Data konselor tidak memerlukan sertifikasi resmi dan boleh berupa data contoh (ditandai DATA CONTOH di halaman publik). Untuk menambah contoh di database yang sudah ada, import `database/proyek_sekolah_konselor_contoh.sql`.

## Fitur Chat Konselor
- Tombol **Hubungi** di kartu konselor membuka ruang chat (`dashboard.php?c=ID#chat`) bila konselor punya akun chat; jika belum, tombol memakai email/telepon seperti sebelumnya.
- **Admin** mengaktifkan chat per konselor di *Admin → Konselor → Edit → Akun Chat Konselor* (username + password minimal 8 karakter). Kosongkan username untuk menonaktifkan.
- **Konselor** login di `counselor/login.php`, membalas lewat kotak masuk (`counselor/inbox.php`).
- **Pengguna** melihat semua percakapan di bagian **Chat dengan Konselor** pada Dashboard dan dapat menghapus percakapan.
- Pesan diperbarui otomatis tiap 4 detik (polling), tanpa server tambahan. Tabel dibuat otomatis saat pertama kali dibuka; versi manualnya ada di `database/update_chat.sql`.


## Area konselor
- Login konselor memakai tampilan dua kolom seperti login pengguna (`counselor/login.php`).
- Dashboard konselor (`counselor/dashboard.php`) mengikuti tata letak admin: sidebar (Dashboard, Kotak Masuk), kartu statistik, grafik aktivitas pesan 14 hari, dan percakapan terbaru.

## Usia pengguna
- Pendaftaran dan Profil kini memuat kolom **Usia** (wajib, 10–100 tahun); admin dapat melihat dan mengubahnya di Manajemen Pengguna.
- Kolom `age` ditambahkan otomatis ke database lama; bisa juga dijalankan manual lewat `database/update_usia.sql`. Pengguna lama diminta mengisi usia saat menyimpan Profil.
