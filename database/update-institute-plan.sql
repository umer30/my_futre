-- Monetization Phase 1: Institute Plan (academy bulk plan + join code).
-- Import AFTER schema.sql (users + payments tables lazmi hain).
-- Safe to re-import: CREATE TABLE IF NOT EXISTS + ADD COLUMN IF NOT EXISTS.
-- MariaDB compatible: DATETIME columns, koi CAST AS JSON nahi.
-- Rule: teacher_limit sirf teachers ke liye hai, owner count nahi hota.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS institutes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  owner_user_id BIGINT UNSIGNED NOT NULL,
  city VARCHAR(100) NULL,
  phone VARCHAR(30) NULL,
  plan ENUM('institute','institute_plus') NOT NULL DEFAULT 'institute',
  teacher_limit INT UNSIGNED NOT NULL DEFAULT 5,
  join_code VARCHAR(16) NOT NULL,
  status ENUM('pending','active','expired') NOT NULL DEFAULT 'pending',
  starts_at DATETIME NULL,
  expires_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_institutes_join_code (join_code),
  KEY idx_institutes_owner (owner_user_id),
  KEY idx_institutes_status (status, expires_at),
  CONSTRAINT fk_institutes_owner FOREIGN KEY (owner_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS institute_members (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  institute_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  role ENUM('owner','teacher') NOT NULL DEFAULT 'teacher',
  joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_institute_members_pair (institute_id, user_id),
  KEY idx_institute_members_user (user_id),
  CONSTRAINT fk_institute_members_institute FOREIGN KEY (institute_id) REFERENCES institutes(id) ON DELETE CASCADE,
  CONSTRAINT fk_institute_members_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS institute_leads (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  academy_name VARCHAR(200) NOT NULL,
  owner_name VARCHAR(160) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  city VARCHAR(100) NULL,
  teacher_count INT UNSIGNED NULL,
  classes_wanted VARCHAR(120) NULL,
  message TEXT NULL,
  status ENUM('new','contacted','converted','rejected') NOT NULL DEFAULT 'new',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_institute_leads_status (status, created_at),
  KEY idx_institute_leads_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Existing manual payment system ko institute plans ke liye extend karo.
-- plan_type: 'classes' (purana bundle) | 'institute' | 'institute_plus'.
-- Institute payment par classes_json = '[]' hota hai.
ALTER TABLE payments ADD COLUMN IF NOT EXISTS plan_type VARCHAR(30) NOT NULL DEFAULT 'classes';
ALTER TABLE payments ADD COLUMN IF NOT EXISTS plan_label VARCHAR(120) NULL;

-- Default settings (Admin > Settings se change hoti hain; existing values overwrite nahi hongi).
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
  ('institute_price_early', '7500'),
  ('institute_price', '12000'),
  ('institute_plus_price_early', '15000'),
  ('institute_plus_price', '25000'),
  ('institute_teacher_limit', '5'),
  ('institute_plus_teacher_limit', '15');
