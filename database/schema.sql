-- Phase 1 MVP schema for a WAQAX-like Punjab Board test-series site
-- Target: MySQL 8 / MariaDB 10.4+ (XAMPP phpMyAdmin import)
-- Source: waqax-functional-requirements.md, sections 11 and 16
-- Import into a database you create first, e.g. `test_series`. Safe to re-import: existing tables/seed rows are kept.
-- No passwords or secrets are stored in this file.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS classes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(20) NOT NULL,              -- 9 / 10 / 11 / 12
  label VARCHAR(60) NOT NULL,             -- Class 9, 1st Year, ...
  sort_order INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_classes_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subjects (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  class_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(140) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_subjects_class_slug (class_id, slug),
  CONSTRAINT fk_subjects_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chapters (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject_id BIGINT UNSIGNED NOT NULL,
  number INT NOT NULL,
  title_en VARCHAR(255) NOT NULL,
  title_ur VARCHAR(255) NULL,
  is_free TINYINT(1) NOT NULL DEFAULT 0,  -- first 2 chapters per subject = 1
  syllabus_group ENUM('quarter','half','full') NULL,
  sort_order INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_chapters_subject_number (subject_id, number),
  CONSTRAINT fk_chapters_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role ENUM('institute','teacher','student','admin') NOT NULL DEFAULT 'student',
  name VARCHAR(160) NOT NULL,
  institute_name VARCHAR(200) NULL,
  contact_person VARCHAR(160) NULL,
  subject_taught VARCHAR(120) NULL,
  class_id BIGINT UNSIGNED NULL,
  board_id BIGINT UNSIGNED NULL,
  city VARCHAR(100) NULL,
  email VARCHAR(190) NOT NULL,
  mobile VARCHAR(30) NULL,
  password_hash VARCHAR(255) NOT NULL,
  email_verified_at TIMESTAMP NULL,
  logo_path VARCHAR(255) NULL,
  address VARCHAR(255) NULL,
  phone VARCHAR(30) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  CONSTRAINT fk_users_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS questions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  chapter_id BIGINT UNSIGNED NOT NULL,
  type ENUM('mcq','short','long','composition','grammar','translation') NOT NULL,
  marks DECIMAL(5,2) NOT NULL DEFAULT 1,
  text_en TEXT NULL,
  text_ur TEXT NULL,
  options_json JSON NULL,                 -- MCQ: {"A":{"en":"","ur":""},...}
  correct_option CHAR(1) NULL,            -- A / B / C / D for MCQ
  is_exercise TINYINT(1) NOT NULL DEFAULT 0,
  source_board VARCHAR(120) NULL,
  source_year SMALLINT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_questions_chapter_type (chapter_id, type, is_active),
  CONSTRAINT fk_questions_chapter FOREIGN KEY (chapter_id) REFERENCES chapters(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS patterns (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(160) NOT NULL,
  category ENUM('chapter','two_chapter','quarter','half','full','mcq') NOT NULL,
  mcq_count INT NOT NULL DEFAULT 0,
  short_total INT NOT NULL DEFAULT 0,
  short_attempt INT NOT NULL DEFAULT 0,
  long_total INT NOT NULL DEFAULT 0,
  long_attempt INT NOT NULL DEFAULT 0,
  total_marks INT NOT NULL DEFAULT 0,
  time_minutes INT NOT NULL DEFAULT 0,
  sections_json JSON NULL,
  CONSTRAINT fk_patterns_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ready_tests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject_id BIGINT UNSIGNED NOT NULL,
  pattern_id BIGINT UNSIGNED NULL,
  category ENUM('chapter','two_chapter','quarter','half','full','mcq') NOT NULL,
  chapter_ids_json JSON NOT NULL,
  title VARCHAR(200) NOT NULL,
  is_free TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_ready_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
  CONSTRAINT fk_ready_pattern FOREIGN KEY (pattern_id) REFERENCES patterns(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ready_test_questions (
  ready_test_id BIGINT UNSIGNED NOT NULL,
  question_id BIGINT UNSIGNED NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (ready_test_id, question_id),
  CONSTRAINT fk_rtq_test FOREIGN KEY (ready_test_id) REFERENCES ready_tests(id) ON DELETE CASCADE,
  CONSTRAINT fk_rtq_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  classes_json JSON NOT NULL,             -- class ids being bought
  method ENUM('jazzcash','easypaisa','other') NOT NULL,
  transaction_id VARCHAR(120) NULL,
  screenshot_path VARCHAR(255) NULL,      -- private storage, never a public URL
  status ENUM('pending','verified','rejected','refunded') NOT NULL DEFAULT 'pending',
  admin_note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  verified_at TIMESTAMP NULL,
  KEY idx_payments_status (status, created_at),
  UNIQUE KEY uq_payments_method_txn (method, transaction_id),
  CONSTRAINT fk_payments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subscriptions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  class_id BIGINT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  status ENUM('active','expired','cancelled') NOT NULL DEFAULT 'active',
  payment_id BIGINT UNSIGNED NULL,
  KEY idx_subs_user_class (user_id, class_id, status),
  CONSTRAINT fk_subs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_subs_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
  CONSTRAINT fk_subs_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS generated_papers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,           -- NULL = guest free demo
  subject_id BIGINT UNSIGNED NOT NULL,
  chapter_ids_json JSON NOT NULL,
  pattern_json JSON NULL,
  question_ids_json JSON NOT NULL,
  medium ENUM('dual','english','urdu') NOT NULL DEFAULT 'dual',
  layout ENUM('normal','fit_one_a4') NOT NULL DEFAULT 'normal',
  answer_key TINYINT(1) NOT NULL DEFAULT 0,
  paper_code VARCHAR(40) NOT NULL,
  is_watermarked TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_papers_code (paper_code),
  CONSTRAINT fk_papers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_papers_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS downloads (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  paper_id BIGINT UNSIGNED NULL,
  format ENUM('pdf','docx','zip') NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_downloads_user_day (user_id, format, created_at),
  CONSTRAINT fk_downloads_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_downloads_paper FOREIGN KEY (paper_id) REFERENCES generated_papers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS schedules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  class_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL DEFAULT 'Test Schedule',
  start_date DATE NOT NULL,
  category VARCHAR(30) NOT NULL DEFAULT 'chapter',
  skip_sundays TINYINT(1) NOT NULL DEFAULT 1,
  holidays_json TEXT NULL,
  subject_ids_json TEXT NULL,
  schedule_json TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_schedules_user (user_id, created_at),
  CONSTRAINT fk_schedules_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_schedules_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(120) PRIMARY KEY,
  setting_value TEXT NULL                 -- prices, offer end, wallet number, validity, support contacts
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed: the 4 classes from the requirements doc
INSERT IGNORE INTO classes (name, label, sort_order) VALUES
  ('9',  'Class 9',   1),
  ('10', 'Class 10',  2),
  ('11', '1st Year',  3),
  ('12', '2nd Year',  4);

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_attempts_email_ip_time (email, ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Punjab ke 9 BISE boards (Admin > Boards se manage hote hain)
CREATE TABLE IF NOT EXISTS boards (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  slug VARCHAR(80) NOT NULL,
  code VARCHAR(20) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_boards_name (name),
  UNIQUE KEY uq_boards_slug (slug),
  KEY idx_boards_active_sort (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO boards (name, slug, code, sort_order, is_active) VALUES
  ('Bahawalpur', 'bahawalpur', 'BISE BWP', 1, 1),
  ('D.G. Khan',  'dg-khan',    'BISE DGK', 2, 1),
  ('Faisalabad', 'faisalabad', 'BISE FSD', 3, 1),
  ('Gujranwala', 'gujranwala', 'BISE GRW', 4, 1),
  ('Lahore',     'lahore',     'BISE LHR', 5, 1),
  ('Multan',     'multan',     'BISE MUL', 6, 1),
  ('Rawalpindi', 'rawalpindi', 'BISE RWP', 7, 1),
  ('Sahiwal',    'sahiwal',    'BISE SWL', 8, 1),
  ('Sargodha',   'sargodha',   'BISE SGD', 9, 1);
