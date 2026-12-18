-- Security hardening (18 Dec 2026): rate_limits table + helpful indexes + Turnstile settings.
-- MariaDB (XAMPP). Idempotent: dobara import safe hai, existing data nahi chhedta.
-- Import: phpMyAdmin > apna database > Import > ye file.

CREATE TABLE IF NOT EXISTS rate_limits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  action VARCHAR(40) NOT NULL,            -- login_ip_fail / register_ok / coupon_check / join_code_fail / ...
  subject_key VARCHAR(120) NOT NULL,      -- 'ip:1.2.3.4' ya 'user:5'
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_rate_limits_lookup (action, subject_key, created_at),
  KEY idx_rate_limits_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Turnstile (Cloudflare) — khaali = band (offline XAMPP default). Admin > Settings se lagao.
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
  ('turnstile_site_key', ''),
  ('turnstile_secret_key', '');

-- Indexes sirf tab banti hain jab table maujood ho aur index pehle se na ho.
DROP PROCEDURE IF EXISTS ts_add_index_if_missing;

DELIMITER //
CREATE PROCEDURE ts_add_index_if_missing(
  IN p_table VARCHAR(64),
  IN p_index VARCHAR(64),
  IN p_columns VARCHAR(255)
)
BEGIN
  IF EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table
  ) AND NOT EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND INDEX_NAME = p_index
  ) THEN
    SET @ts_sql = CONCAT(
      'ALTER TABLE `', REPLACE(p_table, '`', '``'),
      '` ADD INDEX `', REPLACE(p_index, '`', '``'),
      '` (', p_columns, ')'
    );
    PREPARE ts_stmt FROM @ts_sql;
    EXECUTE ts_stmt;
    DEALLOCATE PREPARE ts_stmt;
  END IF;
END//
DELIMITER ;

-- Login: IP-only limit (credential stuffing) is index ke baghair full scan karta.
CALL ts_add_index_if_missing('login_attempts', 'idx_login_attempts_ip_time', '`ip`, `attempted_at`');
-- Dashboard "recent papers" + guest paper cleanup.
CALL ts_add_index_if_missing('generated_papers', 'idx_papers_user_created', '`user_id`, `created_at`');
-- Ready test page: assigned questions sort_order se.
CALL ts_add_index_if_missing('ready_test_questions', 'idx_rtq_test_order', '`ready_test_id`, `sort_order`');
-- Checkout: user ki pending payments check.
CALL ts_add_index_if_missing('payments', 'idx_payments_user_status', '`user_id`, `status`');
-- Entitlement check har Pro page par.
CALL ts_add_index_if_missing('subscriptions', 'idx_subs_user_status_expiry', '`user_id`, `status`, `expires_at`');

DROP PROCEDURE ts_add_index_if_missing;
