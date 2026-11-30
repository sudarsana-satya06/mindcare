USE mindcare;
-- Artikel DEMO untuk menguji daftar, filter, pencarian, dan pagination.
-- Ganti dengan artikel asli melalui panel admin (Tahap 4).
INSERT INTO articles (category_id, title, slug, summary, content, status, published_at) VALUES
(1,'[DEMO] Mengenal Perubahan Emosi di Masa Remaja','demo-emosi-remaja','Contoh artikel tentang perubahan emosi.','Ini adalah konten contoh untuk pengujian tampilan. Ganti dengan artikel asli.','published',NOW()-INTERVAL 1 DAY),
(2,'[DEMO] Tarik Napas Dalam untuk Menenangkan Diri','demo-tarik-napas','Contoh artikel tentang relaksasi sederhana.','Konten contoh untuk pengujian.\n\nParagraf kedua untuk menguji tampilan baris baru.','published',NOW()-INTERVAL 2 DAY),
(3,'[DEMO] Menamai Perasaan Itu Penting','demo-menamai-perasaan','Contoh artikel tentang mengenali emosi.','Konten contoh untuk pengujian.','published',NOW()-INTERVAL 3 DAY),
(4,'[DEMO] Berhenti Membandingkan Diri dengan Orang Lain','demo-membandingkan-diri','Contoh artikel tentang kepercayaan diri.','Konten contoh untuk pengujian.','published',NOW()-INTERVAL 4 DAY),
(5,'[DEMO] Cara Bercerita kepada Teman yang Dipercaya','demo-bercerita-teman','Contoh artikel tentang hubungan sosial.','Konten contoh untuk pengujian.','published',NOW()-INTERVAL 5 DAY),
(6,'[DEMO] Rutinitas Tidur yang Sehat','demo-rutinitas-tidur','Contoh artikel tentang perawatan diri.','Konten contoh untuk pengujian.','published',NOW()-INTERVAL 6 DAY),
(6,'[DEMO] Artikel Draft (tidak tampil publik)','demo-draft','Hanya untuk menguji status draft.','Draft tidak boleh muncul di halaman publik.','draft',NULL);
