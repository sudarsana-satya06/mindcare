# Daftar Pengujian MindCare
Centang saat lulus. Uji dengan **2 akun user** (A dan B) + 1 admin.

## Autentikasi
- [ ] Daftar: email baru berhasil; email/username ganda ditolak; password <8 ditolak; email tidak valid ditolak.
- [ ] Login benar → dashboard; salah → pesan umum (tidak menyebut mana yang salah).
- [ ] 5x salah → terkunci 15 menit.
- [ ] Tombol mata menampilkan/menyembunyikan password.
- [ ] Logout → Back browser tidak membuka halaman privat.
- [ ] Buka halaman privat tanpa login → diarahkan ke login.
- [ ] Akun nonaktif tidak bisa login.

## Hak akses
- [ ] User biasa membuka `/admin/dashboard.php` → ke login admin.
- [ ] Akun user tidak bisa login di `/admin/login.php`, dan sebaliknya.
- [ ] A membuka `journal.php?view=<ID jurnal B>` → "tidak ditemukan".
- [ ] A membuka `mood-tracker.php?edit=<ID mood B>` → form kosong (tidak memuat data B).
- [ ] Dashboard A hanya menampilkan data A.

## Publik
- [ ] Beranda memuat artikel terbaru.
- [ ] Artikel: cari, filter kategori, pagination, detail, artikel terkait.
- [ ] Artikel draft tidak muncul; `article-detail.php?slug=<draft>` → 404.
- [ ] Konselor: label DEMO tampil; tombol kontak hanya jika data ada.
- [ ] Kontak: validasi; pesan masuk ke admin; batas 3 pesan/jam.
- [ ] Tentang: privasi & syarat terbuka.

## Fitur user
- [ ] Cek Kondisi: wajib jawab semua; progres; hasil empatik + peringatan bukan diagnosis; **tersimpan hanya jika dicentang**; hapus riwayat.
- [ ] Mood: tambah/edit/hapus (modal); tanggal masa depan ditolak; grafik 7/30/90 hari; empty state.
- [ ] Jurnal: tambah, cari, edit, hapus (modal), pemberitahuan privasi.
- [ ] Profil: ubah nama/username; ganti password (butuh password lama); hapus akun (password + "HAPUS").

## Admin
- [ ] Dashboard: statistik & grafik; tidak ada isi pribadi.
- [ ] Pengguna: cari, pagination, edit, nonaktifkan, hapus.
- [ ] Konselor: CRUD, unggah foto valid; `.txt`/`.php` atau >2 MB ditolak.
- [ ] Artikel: draft, pratinjau, publikasi, slug ganda ditolak, cover, hapus.
- [ ] Laporan: filter tanggal, harian/mingguan/bulanan, ekspor CSV.
- [ ] Pesan & Pengaturan berfungsi.
- [ ] Logout admin → Back tidak membuka halaman admin.

## Keamanan
- [ ] Judul artikel/pesan berisi `<script>alert(1)</script>` tampil sebagai teks.
- [ ] Mengirim form dengan token CSRF dihapus (via DevTools) → ditolak.
- [ ] Input `' OR 1=1 --` di login → tidak berpengaruh.
- [ ] Password di tabel `users` berupa hash `$2y$...`.
- [ ] Respons memuat header `X-Frame-Options`, `X-Content-Type-Options`.
- [ ] `/.env`, `/config/`, `/includes/`, `/database/*.sql` tidak bisa dibuka dari browser.
- [ ] Mode produksi: error tidak menampilkan detail.

## Responsif & aksesibilitas
- [ ] Tampilan baik di lebar ±360px (HP), ±768px (tablet), desktop.
- [ ] Menu admin berubah menjadi tombol ☰ di layar kecil.
- [ ] Seluruh form bisa dioperasikan dengan keyboard (Tab/Enter); label jelas.

## Chat tahap 3 (hapus, bersihkan, arsip, jam layanan)
1. **Hapus pesan sendiri**: kirim pesan → tombol "Hapus" muncul di bawah gelembung → pesan jadi "Pesan dihapus" (juga di sisi lawan setelah polling ±4 dtk). Setelah 10 menit tombol hilang; permintaan manual ke `chat-api.php?action=unsend` ditolak (422).
2. **Bersihkan chat (pengguna)**: menu ⋮ → riwayat kosong di sisi pengguna; login sebagai konselor → riwayat lama masih tampil.
3. **Hapus untukku**: percakapan hilang dari daftar pengguna; konselor masih melihatnya. Pesan baru dari konselor memunculkannya lagi (hanya pesan baru). Cek kolom `deleted_by_user_at` / `user_hidden_at` terisi dan baris `chat_messages` tidak berkurang.
4. **Retensi**: ubah `user_hidden_at` ke >90 hari lalu, jalankan `php setup/cleanup.php` → percakapan itu terhapus.
5. **Arsip (konselor)**: Arsipkan → pindah ke tab Arsip; pengguna kirim pesan → kembali ke tab Aktif. "Buka kembali" juga bisa manual.
6. **Jam layanan**: isi jadwal konselor `Senin - Jumat, 09.00 - 15.00`. Di luar jam: banner "Di luar jam layanan, balasan estimasi …" + 1 balasan otomatis berlabel "Balasan otomatis"; pesan kedua dalam 12 jam tidak memicu balasan otomatis lagi. Jadwal berisi teks bebas (mis. "Hubungi via email") → tidak ada banner/balasan.

## Laporan admin: Excel, PDF, CSV
1. Admin → Laporan → pilih periode → **Excel**: file `.xlsx` terunduh, tabel berwarna dengan filter, baris selang-seling, header beku, baris TOTAL. Bila muncul pesan ekstensi zip: Laragon → Menu → PHP → Extensions → centang `zip`, restart Apache.
2. **PDF**: tab baru berisi laporan siap cetak, dialog cetak terbuka otomatis → pilih "Simpan sebagai PDF" (orientasi landscape A4).
3. **CSV**: tetap tersedia sebagai data mentah.
