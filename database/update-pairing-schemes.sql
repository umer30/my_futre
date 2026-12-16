-- Admin Pairing Scheme Editor: har class/subject ki asal scheme data.
-- Import AFTER schema.sql (classes + subjects tables lazmi hain).
-- Safe to re-import: sirf CREATE TABLE IF NOT EXISTS hai.
-- MariaDB compatible: DATETIME columns, koi CAST AS JSON nahi.
--
-- Rules:
-- * Koi seed/copied scheme nahi — data admin Admin > Pairing Schemes se
--   khud enter karta hai (official scheme dekh kar). Tables khali hon ya
--   kisi subject ki scheme enter na ho to public page par purani
--   estimated/tajweez scheme dikhti hai, saaf label ke saath.
-- * Ek class+subject+session_year ki ek hi scheme (UNIQUE).
-- * Scheme delete ho to uski rows FK CASCADE se saath delete ho jati hain.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS pairing_schemes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  class_id BIGINT UNSIGNED NOT NULL,
  subject_id BIGINT UNSIGNED NOT NULL,
  session_year SMALLINT NOT NULL,
  total_marks INT NOT NULL DEFAULT 0,
  duration VARCHAR(60) NOT NULL DEFAULT '',
  objective_marks INT NOT NULL DEFAULT 0,
  subjective_marks INT NOT NULL DEFAULT 0,
  mcq_count INT NOT NULL DEFAULT 0,
  mcq_marks INT NOT NULL DEFAULT 0,
  short_total INT NOT NULL DEFAULT 0,
  short_attempt INT NOT NULL DEFAULT 0,
  short_marks_each DECIMAL(6,1) NOT NULL DEFAULT 0,
  long_total INT NOT NULL DEFAULT 0,
  long_attempt INT NOT NULL DEFAULT 0,
  long_marks_each DECIMAL(6,1) NOT NULL DEFAULT 0,
  note VARCHAR(500) NOT NULL DEFAULT '',
  is_active TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pairing_scheme (class_id, subject_id, session_year),
  KEY idx_pairing_schemes_subject (subject_id, is_active),
  CONSTRAINT fk_pairing_schemes_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
  CONSTRAINT fk_pairing_schemes_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pairing_scheme_rows (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  scheme_id BIGINT UNSIGNED NOT NULL,
  section VARCHAR(80) NOT NULL DEFAULT '',
  question_label VARCHAR(80) NOT NULL DEFAULT '',
  chapters_text VARCHAR(255) NOT NULL DEFAULT '',
  attempt_rule VARCHAR(160) NOT NULL DEFAULT '',
  marks DECIMAL(6,1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  KEY idx_pairing_rows_scheme (scheme_id, sort_order),
  CONSTRAINT fk_pairing_rows_scheme FOREIGN KEY (scheme_id) REFERENCES pairing_schemes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
