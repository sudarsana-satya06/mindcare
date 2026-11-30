# Catatan update: jadwal konselor dua hari

Jadwal pada kartu konselor (Beranda dan halaman Informasi Konselor) kini hanya dua hari, mis. **Senin & Selasa, 08.00 - 12.00**.

## Yang berubah
- `includes/helpers.php`
  - `CHAT_SCHEDULE_POOL`: daftar jadwal bervariasi, masing-masing dua hari.
  - `CHAT_DEFAULT_SCHEDULE`: jadwal bawaan konselor baru menjadi `Senin & Selasa, 09.00 - 15.00`.
  - Migrasi sekali jalan di `ensure_counselor_schema()` memakai penanda baru `storage/.jadwal_dua_hari`: setiap konselor (urut id) diberi jadwal dua hari. Jadwal yang diubah admin sesudahnya tidak ditimpa lagi.
- `admin/counselors.php`: contoh isian dan petunjuk jadwal memakai format dua hari.
- `database/mindcare.sql`: jadwal konselor demo disesuaikan.
- `database/update_jadwal_dua_hari.sql` (baru): versi manual lewat phpMyAdmin.
- `docs/CODE-GUIDE.md`: contoh format jadwal diperbarui.

## Catatan penting
- Format hari + jam tetap wajib (mis. `Senin & Selasa, 08.00 - 12.00`) agar lencana "Dalam jam layanan / Di luar jam layanan" dan balasan otomatis chat berfungsi. Tanda `&`, koma, atau `-` boleh dipakai untuk memisahkan hari.
- Saat pertama kali diunggah, jadwal SEMUA konselor akan diganti sekali. Bila jadwal lama ingin dipertahankan, buat berkas kosong `storage/.jadwal_dua_hari` sebelum membuka situs.
- Admin tetap bisa mengubah jadwal tiap konselor di Admin > Konselor.
