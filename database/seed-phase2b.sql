-- Phase 2B migration for a WAQAX-like Punjab Board test-series site
-- Target: MariaDB 10.4+ / MySQL 8 (XAMPP phpMyAdmin import)
-- Import into your existing `test_series` database AFTER schema.sql,
-- seed-sample.sql and seed-phase2a.sql. Safe to re-import.
-- MariaDB notes: no CAST(... AS JSON); expiry-type columns use DATETIME.

SET NAMES utf8mb4;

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

-- Word download daily limit (Pro). Admin can change value in settings table.
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
  ('word_daily_limit', '5');
