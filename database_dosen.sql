-- Dashboard dosen: peran + kelas + keanggotaan. Aditif, tidak menyentuh tabel lama.
ALTER TABLE users ADD COLUMN role ENUM('mahasiswa','dosen') NOT NULL DEFAULT 'mahasiswa' AFTER password_hash;

CREATE TABLE IF NOT EXISTS classes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dosen_id BIGINT(20) UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  term VARCHAR(40) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_classes_dosen FOREIGN KEY (dosen_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS enrollments (
  class_id INT UNSIGNED NOT NULL,
  user_id BIGINT(20) UNSIGNED NOT NULL,
  joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (class_id, user_id),
  CONSTRAINT fk_enr_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
  CONSTRAINT fk_enr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE INDEX idx_study_sessions_user_date ON study_sessions (user_id, studied_at);
CREATE INDEX idx_quiz_results_user ON quiz_results (user_id);
