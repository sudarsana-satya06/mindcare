-- Chat tahap 2 (opsional manual; situs menjalankannya otomatis saat halaman terkait dibuka)
ALTER TABLE chat_messages ADD COLUMN attachment VARCHAR(64) NULL;
ALTER TABLE chat_conversations
  ADD COLUMN notified_user_at TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN notified_counselor_at TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE users ADD COLUMN chat_notify TINYINT(1) NOT NULL DEFAULT 0;
