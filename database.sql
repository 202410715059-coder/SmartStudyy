-- SmartStudy database schema (MySQL 8+ / MariaDB 10.5+)
CREATE DATABASE IF NOT EXISTS smartstudy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smartstudy;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  remember_token CHAR(64) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS courses (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(160) NOT NULL,
  color VARCHAR(24) NOT NULL DEFAULT 'purple',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_courses_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_user_course (user_id, name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tasks (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  course_id BIGINT UNSIGNED NULL,
  title VARCHAR(220) NOT NULL,
  course_name VARCHAR(160) NOT NULL,
  due_date DATE NOT NULL,
  difficulty ENUM('Mudah','Sedang','Sulit') NOT NULL DEFAULT 'Sedang',
  priority ENUM('Rendah','Sedang','Tinggi') NOT NULL DEFAULT 'Sedang',
  status ENUM('open','done') NOT NULL DEFAULT 'open',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_tasks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_tasks_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL,
  INDEX idx_tasks_user_due (user_id, due_date),
  INDEX idx_tasks_user_status (user_id, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS study_sessions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  course_name VARCHAR(180) NOT NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL,
  focus_level TINYINT UNSIGNED NOT NULL,
  outcome TEXT NOT NULL,
  obstacle TEXT NULL,
  studied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_sessions_user_date (user_id, studied_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS study_plans (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(220) NOT NULL,
  course_name VARCHAR(160) NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  status ENUM('planned','completed','skipped') NOT NULL DEFAULT 'planned',
  source ENUM('manual','adaptive') NOT NULL DEFAULT 'manual',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_plans_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_plans_user_time (user_id, starts_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS quiz_results (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  quiz_title VARCHAR(180) NOT NULL DEFAULT 'Kuis formatif SmartStudy',
  score TINYINT UNSIGNED NOT NULL,
  total_questions TINYINT UNSIGNED NOT NULL,
  details JSON NULL,
  completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_quiz_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_quiz_user_date (user_id, completed_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_preferences (
  user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  preferred_study_time VARCHAR(80) NOT NULL DEFAULT '19.00–22.00',
  preferred_session_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 50,
  weekly_target_hours DECIMAL(4,1) NOT NULL DEFAULT 10.0,
  privacy_analytics TINYINT(1) NOT NULL DEFAULT 1,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_preferences_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(80) NULL,
  entity_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_audit_user_date (user_id, created_at)
) ENGINE=InnoDB;


-- Dataset Student Performance yang dibersihkan oleh modul Python.
CREATE TABLE IF NOT EXISTS student_performance_dataset (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  student_id VARCHAR(100) NOT NULL,
  gender VARCHAR(40) NULL,
  study_time_hours DECIMAL(8,2) NULL,
  attendance_percent DECIMAL(8,2) NULL,
  sleep_hours DECIMAL(8,2) NULL,
  parental_education VARCHAR(120) NULL,
  internet_access VARCHAR(40) NULL,
  extracurricular_activities VARCHAR(40) NULL,
  part_time_job VARCHAR(40) NULL,
  previous_grade DECIMAL(8,2) NULL,
  final_exam_score DECIMAL(8,2) NULL,
  final_grade VARCHAR(40) NULL,
  imported_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_student_performance_student (student_id),
  INDEX idx_student_final_score (final_exam_score)
) ENGINE=InnoDB;
