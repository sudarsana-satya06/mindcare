-- Menambahkan kolom usia pada tabel users (opsional: aplikasi juga menambahkannya otomatis)
ALTER TABLE users ADD COLUMN age TINYINT UNSIGNED NULL AFTER username;
