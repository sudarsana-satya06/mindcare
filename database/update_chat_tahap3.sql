-- Chat tahap 3 (opsional manual; situs menjalankannya otomatis saat halaman terkait dibuka)
-- Hapus pesan sendiri, "Hapus untukku" / "Bersihkan chat", arsip konselor, balasan otomatis jam layanan.
-- Baris pesan TIDAK dihapus saat pengguna/konselor menghapus: hanya diberi penanda waktu.

-- Dua kolom penanda: kapan pesan disembunyikan oleh pengguna / oleh konselor
ALTER TABLE chat_messages
  ADD COLUMN deleted_by_user_at TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN deleted_by_counselor_at TIMESTAMP NULL DEFAULT NULL;

-- Pesan yang dihapus pengirimnya (isi dikosongkan, tampil "Pesan dihapus") & penanda balasan otomatis
ALTER TABLE chat_messages
  ADD COLUMN unsent_at TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN is_auto TINYINT(1) NOT NULL DEFAULT 0;

-- Percakapan: disembunyikan dari daftar pengguna ("Hapus untukku") & diarsipkan konselor
ALTER TABLE chat_conversations
  ADD COLUMN user_hidden_at TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN counselor_archived_at TIMESTAMP NULL DEFAULT NULL;
