-- Passing Tips 2027 (passing-tips.php): chapter-wise ginti ki 2 tables. Idempotent, MariaDB.
-- Data: database/update-passing-tips-seed.sql (is ke baad import karo).
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS passing_groups (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject_id BIGINT UNSIGNED NOT NULL,
  session_year SMALLINT NOT NULL,
  q_label VARCHAR(30) NOT NULL,
  kind ENUM('mcq','short','long') NOT NULL,
  total_q INT NOT NULL DEFAULT 0,
  attempt_q INT NOT NULL DEFAULT 0,
  marks_each DECIMAL(5,1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_pg (subject_id, session_year, q_label),
  CONSTRAINT fk_pg_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pehle VARCHAR(20) se bani table bhi 30 par (dobara chalana safe).
ALTER TABLE passing_groups MODIFY q_label VARCHAR(30) NOT NULL;

CREATE TABLE IF NOT EXISTS passing_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_id BIGINT UNSIGNED NOT NULL,
  chapter_number INT NULL,
  q_count INT NOT NULL DEFAULT 0,
  long_q VARCHAR(10) NULL,
  part CHAR(1) NOT NULL DEFAULT '',
  part_marks DECIMAL(5,1) NOT NULL DEFAULT 0,
  needs VARCHAR(60) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  KEY idx_pi_group (group_id),
  CONSTRAINT fk_pi_group FOREIGN KEY (group_id) REFERENCES passing_groups(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
