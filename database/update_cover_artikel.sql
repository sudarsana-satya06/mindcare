-- Arahkan sampul SEMUA artikel ke file gambar baru di uploads/articles/
-- Jalankan sekali di phpMyAdmin (database mindcare) > tab SQL.
-- Perlu dijalankan bila di database sampul artikel masih memakai nama file lama / hasil unggahan lewat Admin.
UPDATE articles SET cover_image = 'mengenal-stres-dan-cara-menghadapinya.webp' WHERE slug = 'mengenal-stres-dan-cara-menghadapinya';
UPDATE articles SET cover_image = 'mengenal-perubahan-emosi-di-masa-remaja.webp' WHERE slug = 'mengenal-perubahan-emosi-di-masa-remaja';
UPDATE articles SET cover_image = 'tarik-napas-dalam-untuk-menenangkan-diri.webp' WHERE slug = 'tarik-napas-dalam-untuk-menenangkan-diri';
UPDATE articles SET cover_image = 'menamai-perasaan-itu-penting.webp' WHERE slug = 'menamai-perasaan-itu-penting';
UPDATE articles SET cover_image = 'berhenti-membandingkan-diri-dengan-orang-lain.webp' WHERE slug = 'berhenti-membandingkan-diri-dengan-orang-lain';
UPDATE articles SET cover_image = 'cara-bercerita-kepada-teman-yang-dipercaya.webp' WHERE slug = 'cara-bercerita-kepada-teman-yang-dipercaya';
UPDATE articles SET cover_image = 'rutinitas-tidur-yang-sehat.webp' WHERE slug = 'rutinitas-tidur-yang-sehat';
UPDATE articles SET cover_image = 'cara-mengatasi-overthinking-pada-remaja.webp' WHERE slug = 'cara-mengatasi-overthinking-pada-remaja';
UPDATE articles SET cover_image = 'pentingnya-mencintai-dan-menghargai-diri-sendiri.webp' WHERE slug = 'pentingnya-mencintai-dan-menghargai-diri-sendiri';
UPDATE articles SET cover_image = 'mengenal-bullying-dan-dampaknya-terhadap-kesehatan-mental-remaja.webp' WHERE slug = 'mengenal-bullying-dan-dampaknya-terhadap-kesehatan-mental-remaja';
UPDATE articles SET cover_image = 'mengatasi-rasa-cemas-terhadap-masa-depan.webp' WHERE slug = 'mengatasi-rasa-cemas-terhadap-masa-depan';
UPDATE articles SET cover_image = 'pentingnya-menjaga-kesehatan-mental-di-era-digital.webp' WHERE slug = 'pentingnya-menjaga-kesehatan-mental-di-era-digital';

-- Cek hasil (kolom cover_image harus berakhiran .webp sesuai slug):
-- SELECT slug, cover_image FROM articles ORDER BY id;
