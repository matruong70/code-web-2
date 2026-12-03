-- Chạy 1 LẦN trên CSDL `nongsan` (cần đã chạy nang_cap_tai_khoan.sql). Cài mới: schema.sql đã gồm sẵn.
USE nongsan;
CREATE TABLE questions (
  id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  category_id TINYINT UNSIGNED NULL,
  title VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  answers_count INT UNSIGNED NOT NULL DEFAULT 0,   -- đếm sẵn, tránh COUNT mỗi lần hiển thị danh sách
  best_answer_id INT UNSIGNED NULL,
  status TINYINT NOT NULL DEFAULT 1,               -- 1 hiển thị, 0 bị ẩn
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_status_id (status, id),
  KEY idx_cat (category_id, status, id),
  FULLTEXT KEY ft_q (title, body),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE answers (
  id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  question_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  status TINYINT NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_q (question_id, status, id),
  FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE contacts (
  id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  is_read TINYINT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_read_id (is_read, id)
) ENGINE=InnoDB;
