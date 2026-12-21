-- Smart Syllabus module: official PECTAA PDFs (class ki poori file ya ek subject ki).
-- Excluded topics pehle se `smart_syllabus` table mein hain (update-smart-syllabus-2027*.sql).
-- Files admin panel (Admin > Smart Syllabus) se upload hoti hain; koi seed file nahi.
-- MariaDB, idempotent: dobara import safe.
CREATE TABLE IF NOT EXISTS smart_syllabus_files (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  class_id BIGINT UNSIGNED NOT NULL,
  subject_id BIGINT UNSIGNED NULL,
  session_year SMALLINT NOT NULL,
  title VARCHAR(200) NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  page_from SMALLINT UNSIGNED NULL,
  page_to SMALLINT UNSIGNED NULL,
  page_count SMALLINT UNSIGNED NULL,
  source_note VARCHAR(255) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ssf_class (class_id, subject_id, session_year, is_active, sort_order),
  CONSTRAINT fk_ssf_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
  CONSTRAINT fk_ssf_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
