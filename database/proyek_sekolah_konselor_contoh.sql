-- Jalankan di database yang sudah ada (phpMyAdmin > Import / SQL). Jalankan dulu update_konselor_jabatan.sql jika kolom job_title belum ada.

-- Konselor contoh untuk project sekolah (fiktif, tanpa sertifikasi/kontak asli)
INSERT INTO counselors (name, job_title, description, schedule, is_demo) VALUES
('[CONTOH] Konselor A','Konselor','Data contoh untuk project sekolah. Bukan konselor sungguhan.','Senin - Jumat, 09.00 - 15.00',1),
('[CONTOH] Konselor B','Konselor Sebaya','Data contoh untuk project sekolah. Bukan konselor sungguhan.','Senin - Jumat, 09.00 - 15.00',1),
('[CONTOH] Konselor C','Guru BK','Data contoh untuk project sekolah. Bukan konselor sungguhan.','Senin - Jumat, 09.00 - 15.00',1);
