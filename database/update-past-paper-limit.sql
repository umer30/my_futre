-- Past Papers free-account limit: download log table + setting.
-- MariaDB, idempotent (dobara import safe). Pehle update-past-papers.sql import ho.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS past_paper_downloads (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  past_paper_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ppdl_user (user_id, past_paper_id),
  CONSTRAINT fk_ppdl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ppdl_paper FOREIGN KEY (past_paper_id) REFERENCES past_papers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('past_paper_free_limit', '5');
