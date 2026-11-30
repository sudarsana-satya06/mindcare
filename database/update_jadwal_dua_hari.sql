-- MindCare: ubah jadwal semua konselor menjadi DUA HARI saja (contoh: "Senin & Selasa, 08.00 - 12.00").
-- Pakai file ini bila ingin menerapkan lewat phpMyAdmin (tab SQL). Versi otomatisnya sudah ada di
-- includes/helpers.php (ensure_counselor_schema, penanda storage/.jadwal_dua_hari) dan berjalan sekali
-- saat salah satu halaman dibuka. Jalankan SALAH SATU saja; keduanya menghasilkan jadwal yang sama.
-- Konselor diurutkan menurut id, lalu diberi jadwal bergiliran dari daftar di bawah.
SET @n := -1;
UPDATE counselors c
JOIN (SELECT id, (@n := @n + 1) AS n FROM (SELECT id FROM counselors ORDER BY id) o) t ON t.id = c.id
SET c.schedule = ELT(MOD(t.n, 8) + 1,
  'Rabu & Kamis, 08.00 - 12.00',
  'Selasa & Kamis, 10.00 - 15.00',
  'Senin & Rabu, 08.00 - 11.00',
  'Kamis & Jumat, 09.00 - 14.00',
  'Rabu & Jumat, 08.00 - 15.00',
  'Senin & Selasa, 08.00 - 12.00',
  'Senin & Kamis, 09.00 - 13.00',
  'Selasa & Jumat, 08.00 - 12.00');
-- Untuk mengatur satu konselor secara manual:
-- UPDATE counselors SET schedule = 'Senin & Selasa, 09.00 - 15.00' WHERE id = 1;
