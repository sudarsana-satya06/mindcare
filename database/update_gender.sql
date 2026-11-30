-- Menambahkan kolom gender pada tabel users: 'L' = Laki-laki, 'P' = Perempuan, 'X' = Tidak ingin memberi tau (aplikasi juga menambahkannya otomatis)
ALTER TABLE users ADD COLUMN gender CHAR(1) NULL AFTER age;
