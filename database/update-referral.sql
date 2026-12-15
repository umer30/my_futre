-- Monetization Phase 2: Teacher Referral System (20% commission + payouts).
-- Import AFTER schema.sql (users + payments tables lazmi hain).
-- Safe to re-import: CREATE TABLE IF NOT EXISTS + ADD COLUMN/INDEX IF NOT EXISTS
-- + backfill sirf wahan jahan referral_code NULL hai.
-- MariaDB compatible: DATETIME columns, koi CAST AS JSON nahi.
--
-- Rules:
-- * Har user ka ek referral_code hai; link: register.php?ref=CODE
-- * Reward sirf referred user ki PEHLI approved payment par milta hai.
-- * Available balance = rewarded commission - (requested + paid payouts).
--   Payout request balance reserve kar leti hai; admin reject kare to release.

SET NAMES utf8mb4;

-- Users par referral columns. referred_by par FK nahi lagaya (re-import par
-- constraint error se bachne ke liye) — sirf index hai, integrity PHP mein hai.
ALTER TABLE users ADD COLUMN IF NOT EXISTS referral_code VARCHAR(16) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS referred_by BIGINT UNSIGNED NULL;
ALTER TABLE users ADD UNIQUE INDEX IF NOT EXISTS uq_users_referral_code (referral_code);
ALTER TABLE users ADD INDEX IF NOT EXISTS idx_users_referred_by (referred_by);

-- Existing users ko code do: R + id padded (unique, kyunke id unique hai).
-- Naye users ko PHP random code deta hai (includes/referral.php).
UPDATE users SET referral_code = CONCAT('R', LPAD(id, 7, '0'))
WHERE referral_code IS NULL;

CREATE TABLE IF NOT EXISTS referrals (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  referrer_id BIGINT UNSIGNED NOT NULL,
  referred_user_id BIGINT UNSIGNED NOT NULL,
  status ENUM('pending','paid','rewarded','cancelled') NOT NULL DEFAULT 'pending',
  payment_id BIGINT UNSIGNED NULL,
  reward_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  rewarded_at DATETIME NULL,
  UNIQUE KEY uq_referrals_referred_user (referred_user_id),
  KEY idx_referrals_referrer (referrer_id, status),
  KEY idx_referrals_payment (payment_id),
  CONSTRAINT fk_referrals_referrer FOREIGN KEY (referrer_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_referrals_referred FOREIGN KEY (referred_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_referrals_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS referral_payouts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  method ENUM('jazzcash','easypaisa') NOT NULL,
  account_number VARCHAR(30) NOT NULL,
  account_title VARCHAR(160) NULL,
  status ENUM('requested','paid','rejected') NOT NULL DEFAULT 'requested',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_at DATETIME NULL,
  KEY idx_referral_payouts_user (user_id, status),
  KEY idx_referral_payouts_status (status, created_at),
  CONSTRAINT fk_referral_payouts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default settings (Admin > Settings se change hoti hain; existing values overwrite nahi hongi).
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
  ('referral_commission_percent', '20'),
  ('referral_min_withdraw', '500');
