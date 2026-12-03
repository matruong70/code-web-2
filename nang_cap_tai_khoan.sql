-- Chạy 1 LẦN trên CSDL `nongsan` đã có. (Cài mới: schema.sql đã gồm sẵn phần này)
USE nongsan;
CREATE TABLE users (
  id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(15) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  status TINYINT NOT NULL DEFAULT 1,            -- 1 hoạt động, 0 bị khóa
  failed_logins TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_role_status (role, status)
) ENGINE=InnoDB;
-- posts.status: 0 chờ duyệt, 1 hiển thị, 2 bị từ chối (tin cũ status=1 giữ nguyên)
ALTER TABLE posts
  ADD user_id INT UNSIGNED NULL AFTER id,
  ADD reject_reason VARCHAR(255) NULL,
  ADD KEY idx_user (user_id),
  ADD CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE categories ADD is_active TINYINT NOT NULL DEFAULT 1;
UPDATE categories SET is_active = 0 WHERE slug IN ('thuy-hai-san','gia-cam');
CREATE TABLE admin_logs (
  id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  user_id INT UNSIGNED NULL,
  action VARCHAR(60) NOT NULL,
  detail VARCHAR(255) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_created (created_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
