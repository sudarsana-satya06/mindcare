-- Pembaruan data konselor: Nama, Jabatan, Jadwal, Deskripsi, Email, Telepon, Foto
-- Jalankan sekali di database yang sudah ada (phpMyAdmin > SQL).
-- Catatan: situs juga menambahkan kolom ini otomatis saat halaman konselor dibuka,
-- jadi file ini hanya perlu dijalankan jika Anda ingin melakukannya secara manual.

ALTER TABLE counselors
  ADD COLUMN job_title VARCHAR(30) NOT NULL DEFAULT 'Konselor' AFTER name;
-- Pilihan jabatan: Konselor | Konselor Sebaya | Guru BK | Lainnya

-- OPSIONAL: hapus kolom lama yang tidak dipakai lagi (data di dalamnya akan hilang; backup dulu).
-- ALTER TABLE counselors DROP COLUMN qualification, DROP COLUMN specialization;
