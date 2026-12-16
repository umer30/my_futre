-- Past Paper structured questions (paper ka data admin khud add karta hai).
-- Import AFTER update-past-papers.sql. MariaDB, idempotent (dobara import safe).
--
-- Is data se paper view page par medium (Dual/English/Urdu), answer key,
-- bubble sheet, layout, institute header, Print/PDF aur Word (.docx) chalta hai.
-- Jis paper ka structured data nahi, wahan sirf uploaded PDF preview/download
-- milta hai aur Word par saaf note aata hai ke data add karne par milega.
-- Koi seed/copied sawal nahi — data Admin > Past Papers > Edit se add hota hai.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS past_paper_questions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  past_paper_id BIGINT UNSIGNED NOT NULL,
  type ENUM('mcq','short','long') NOT NULL DEFAULT 'mcq',
  question_en TEXT NULL,
  question_ur TEXT NULL,
  options_json TEXT NULL,
  correct_option CHAR(1) NULL,
  marks DECIMAL(6,2) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ppq_paper (past_paper_id, sort_order),
  KEY idx_ppq_type (past_paper_id, type),
  CONSTRAINT fk_ppq_paper FOREIGN KEY (past_paper_id) REFERENCES past_papers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
