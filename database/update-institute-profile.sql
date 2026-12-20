-- Institute profile (20 Dec 2026, waqax #17 jaisa): paper ke neeche apni line + Pro par branding change ginti.
-- Import AFTER schema.sql (users table lazmi hai).
-- Safe to re-import: sirf ADD COLUMN IF NOT EXISTS; purana data waisa hi rehta hai.
-- MariaDB compatible: koi CAST AS JSON nahi.
--
-- paper_footer : har paper (aur Word) ke aakhir mein chhapne wali user ki apni line (max 150 characters).
-- brand_changes: Pro account ne institute naam / logo kitni dafa BADLA (pehli dafa bharna count nahi hota).
--                Had Admin > Settings > brand_change_limit (default 3; 0 = koi had nahi). Free par ginti nahi hoti.
--                Admin > Users se reset ho sakti hai.

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS paper_footer VARCHAR(150) NULL DEFAULT NULL AFTER phone,
  ADD COLUMN IF NOT EXISTS brand_changes INT UNSIGNED NOT NULL DEFAULT 0 AFTER paper_footer;
