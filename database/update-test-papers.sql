-- Test Papers (waqax §22): PECTAA-style test series (chapter / combined / half / full / term).
-- Har paper ka poora matan `body` mein ek saada markup (DSL) mein hai; page usi se paper banata hai.
-- Source files: database/test-papers/<class>/<subject>/*.txt  ->  build-sql.php  ->  update-test-papers-<class>-<subject>.sql
-- Free (login ke baghair bhi). Question bank / chapters table ko nahi chhota.
-- MariaDB, idempotent (dobara import safe). Pehle ye file, phir data files.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS test_papers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  class_id BIGINT UNSIGNED NOT NULL,
  subject_id BIGINT UNSIGNED NOT NULL,
  slug VARCHAR(60) NOT NULL,
  series VARCHAR(20) NOT NULL DEFAULT 'chapter',
  sort_order INT NOT NULL DEFAULT 0,
  title VARCHAR(255) NOT NULL,
  syllabus TEXT NULL,
  total_marks INT NOT NULL DEFAULT 0,
  marks_note VARCHAR(120) NOT NULL DEFAULT '',
  time_text VARCHAR(120) NOT NULL DEFAULT '',
  direction VARCHAR(3) NOT NULL DEFAULT 'ltr',
  body MEDIUMTEXT NOT NULL,
  is_active TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_test_papers_slug (subject_id, slug),
  KEY idx_test_papers_browse (class_id, subject_id, series, sort_order),
  CONSTRAINT fk_test_papers_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
  CONSTRAINT fk_test_papers_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
