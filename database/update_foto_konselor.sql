-- Pasang foto profil konselor (uploads/counselors/konselor-1.jpg ... konselor-6.jpg)
-- Jalankan sekali di database yang sudah ada (phpMyAdmin > SQL), setelah folder uploads/ ikut diunggah ke hosting.
-- Foto dipasangkan sesuai URUTAN KARTU KONSELOR di Beranda (konselor aktif, urut: data asli dulu, lalu nama A-Z):
--   kartu 1 = konselor-1.jpg, kartu 2 = konselor-2.jpg, ... kartu 6 = konselor-6.jpg.
-- Kartu ke-7 dan seterusnya dikosongkan fotonya (NULL) agar satu file tidak dipakai bersama.
-- Ingin menukar pasangan foto-konselor? Gunakan Admin > Konselor > Edit > unggah foto.
UPDATE counselors c
SET c.photo = ELT(
  1 + (SELECT COUNT(*) FROM (SELECT id, name, is_demo FROM counselors WHERE is_active = 1) t
       WHERE t.is_demo < c.is_demo OR (t.is_demo = c.is_demo AND (t.name < c.name OR (t.name = c.name AND t.id < c.id)))),
  'konselor-1.jpg','konselor-2.jpg','konselor-3.jpg','konselor-4.jpg','konselor-5.jpg','konselor-6.jpg'
)
WHERE c.is_active = 1;
