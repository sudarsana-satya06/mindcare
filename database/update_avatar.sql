-- Foto profil pengguna (juga dibuat otomatis oleh aplikasi saat halaman Profil dibuka)
ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL;

-- Foto profil bawaan yang berbeda untuk tiap akun (dibagikan otomatis dari folder assets/images/avatars)
ALTER TABLE users ADD COLUMN avatar_default VARCHAR(60) NULL;
