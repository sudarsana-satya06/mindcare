-- Tambah konselor baru (foto: uploads/counselors/konselor-1.jpg)
-- Jalankan di database yang sudah ada (phpMyAdmin > Import / SQL). Jalankan dulu update_konselor_jabatan.sql jika kolom job_title belum ada.
-- Nama, kualifikasi, dan kontak di bawah adalah isian sementara: ubah lewat Admin > Konselor.
INSERT INTO counselors (name, job_title, photo, description, schedule, is_demo, is_active) VALUES
('Konselor Baru','Konselor','konselor-1.jpg','Mendampingi remaja mengenali perasaan, mengelola stres, dan membangun kebiasaan yang lebih sehat.','Senin - Jumat, 09.00 - 15.00',0,1);
