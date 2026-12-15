-- Coupon Code system (discount codes for class bundle + institute plans).
-- Import AFTER schema.sql (payments table lazmi hai).
-- Safe to re-import: CREATE TABLE IF NOT EXISTS + ADD COLUMN IF NOT EXISTS
-- + example coupon INSERT IGNORE (admin use deactivate/delete kar sakta hai,
-- dobara import par woh wapas active nahi hoga kyunke row pehle se hogi).
-- MariaDB compatible: DATETIME columns, koi CAST AS JSON nahi.
--
-- Rules:
-- * Code hamesha UPPERCASE save hota hai; checkout par case-insensitive hai.
-- * used_count sirf admin APPROVAL (verified payment) par barhta hai;
--   refund par kam ho jata hai. Pending payment global limit nahi khaati,
--   lekin per_user_limit mein count hoti hai (abuse rokne ke liye).
-- * Discount kabhi price se zyada nahi: payable kam se kam Rs 1 rehta hai
--   (100% coupon par bhi Rs 1 payment screenshot lazmi hai).
-- * Referral commission asal paid (discounted) amount par banta hai.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS coupons (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL,
  discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  discount_value DECIMAL(10,2) NOT NULL DEFAULT 0,
  applies_to ENUM('all','class','institute') NOT NULL DEFAULT 'all',
  max_uses INT NULL,
  used_count INT NOT NULL DEFAULT 0,
  per_user_limit INT NOT NULL DEFAULT 1,
  starts_at DATETIME NULL,
  expires_at DATETIME NULL,
  is_active TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_coupons_code (code),
  KEY idx_coupons_active (is_active, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payment par coupon ki tafseel (amount = asal paid / discounted amount).
ALTER TABLE payments ADD COLUMN IF NOT EXISTS coupon_code VARCHAR(40) NULL;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS original_amount DECIMAL(10,2) NULL;
ALTER TABLE payments ADD INDEX IF NOT EXISTS idx_payments_coupon (coupon_code, status);
ALTER TABLE payments ADD INDEX IF NOT EXISTS idx_payments_user_coupon (user_id, coupon_code, status);

-- Example coupon (admin Admin > Coupons se deactivate/delete kar sakta hai).
INSERT IGNORE INTO coupons (code, discount_type, discount_value, applies_to, max_uses, per_user_limit, is_active)
VALUES ('DEMO20', 'percent', 20, 'all', 100, 1, 1);
