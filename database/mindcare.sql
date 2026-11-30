CREATE DATABASE IF NOT EXISTS mindcare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mindcare;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  username VARCHAR(50) NULL UNIQUE,
  age TINYINT UNSIGNED NULL,
  gender CHAR(1) NULL,
  avatar VARCHAR(255) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  save_assessments TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at DATETIME NULL,
  INDEX idx_role (role), INDEX idx_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE article_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  slug VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE articles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NULL,
  author_id INT UNSIGNED NULL,
  title VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  summary VARCHAR(300) NOT NULL,
  content MEDIUMTEXT NOT NULL,
  cover_image VARCHAR(255) NULL,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  view_count INT UNSIGNED NOT NULL DEFAULT 0,
  published_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES article_categories(id) ON DELETE SET NULL,
  FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_status_pub (status, published_at)
) ENGINE=InnoDB;

CREATE TABLE counselors (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  job_title VARCHAR(30) NOT NULL DEFAULT 'Konselor', -- Konselor | Konselor Sebaya | Guru BK | Lainnya
  photo VARCHAR(255) NULL,
  description TEXT NULL,
  contact_email VARCHAR(150) NULL,
  contact_phone VARCHAR(30) NULL,
  schedule VARCHAR(200) NULL,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE mood_entries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  mood ENUM('senang','tenang','biasa','sedih','cemas','lelah') NOT NULL,
  note TEXT NULL,
  entry_date DATE NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user_date (user_id, entry_date)
) ENGINE=InnoDB;

CREATE TABLE journals (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  content MEDIUMTEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user_created (user_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE condition_assessments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  total_score SMALLINT UNSIGNED NOT NULL,
  reflection_level ENUM('rendah','sedang','tinggi') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user (user_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  action VARCHAR(50) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_action_date (action, created_at)
) ENGINE=InnoDB;

CREATE TABLE site_settings (
  setting_key VARCHAR(60) PRIMARY KEY,
  setting_value TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  identifier VARCHAR(150) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ip_time (ip, attempted_at)
) ENGINE=InnoDB;

INSERT INTO article_categories (name, slug) VALUES
('Kesehatan Mental Remaja','kesehatan-mental-remaja'),('Stres dan Kecemasan','stres-dan-kecemasan'),
('Pengelolaan Emosi','pengelolaan-emosi'),('Kepercayaan Diri','kepercayaan-diri'),
('Hubungan Sosial','hubungan-sosial'),('Perawatan Diri','perawatan-diri');

INSERT INTO site_settings VALUES
('admin_email','admin@example.com'),('admin_phone','');

INSERT INTO counselors (name, job_title, description, schedule, is_demo) VALUES
('[DEMO] Konselor Contoh','Konselor','Data contoh untuk pengujian. Bukan konselor sungguhan.','Senin & Selasa, 09.00 - 15.00',1);

INSERT INTO articles (category_id, title, slug, summary, content, status, published_at) VALUES
(2,'[DEMO] Mengenal Stres dan Cara Menghadapinya','demo-mengenal-stres','Artikel contoh tentang stres.','Konten contoh untuk pengujian. Ganti dengan artikel edukatif asli melalui panel admin.','published',NOW());

-- Konselor contoh untuk project sekolah (fiktif, tanpa sertifikasi/kontak asli)
INSERT INTO counselors (name, job_title, description, is_demo) VALUES
('[CONTOH] Konselor A','Konselor','Data contoh untuk project sekolah. Bukan konselor sungguhan.',1),
('[CONTOH] Konselor B','Konselor Sebaya','Data contoh untuk project sekolah. Bukan konselor sungguhan.',1),
('[CONTOH] Konselor C','Guru BK','Data contoh untuk project sekolah. Bukan konselor sungguhan.',1);
