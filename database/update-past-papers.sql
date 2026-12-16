-- Past Papers (board / year / group wise puranay papers).
-- Import AFTER schema.sql (classes + subjects tables lazmi hain).
-- Safe to re-import: sirf CREATE TABLE IF NOT EXISTS hai.
-- MariaDB compatible: DATETIME column, koi CAST AS JSON nahi.
--
-- Rules:
-- * Koi seed/fake paper nahi — content admin Admin > Past Papers se add karta hai
--   (PDF upload ya external link). Table khali ho to page par saaf empty state
--   ("jald aa rahe hain") dikhta hai.
-- * Uploaded PDF uploads/past-papers/ mein random naam se rehti hai, direct
--   web access .htaccess se band hai; download sirf past-paper-download.php
--   se milta hai jo pehle entitlement check karta hai.
-- * is_pro = 1 wala paper sirf us class ki active subscription (ya institute
--   Pro / admin) par khulta hai; is_pro = 0 sab ke liye free hai.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS past_papers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  class_id BIGINT UNSIGNED NOT NULL,
  subject_id BIGINT UNSIGNED NOT NULL,
  board VARCHAR(80) NOT NULL DEFAULT '',
  year SMALLINT NOT NULL,
  group_name VARCHAR(40) NOT NULL DEFAULT '',
  title VARCHAR(255) NOT NULL,
  file_path VARCHAR(255) NULL,
  external_url VARCHAR(500) NULL,
  is_pro TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_past_papers_browse (class_id, subject_id, year),
  KEY idx_past_papers_board (board, year),
  CONSTRAINT fk_past_papers_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
  CONSTRAINT fk_past_papers_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
