-- Google Sign-In (Google Identity Services ID-token flow).
-- Import AFTER schema.sql (users + settings tables lazmi hain).
-- Safe to re-import: ADD COLUMN/INDEX IF NOT EXISTS + INSERT IGNORE setting.
-- MariaDB compatible: koi CAST AS JSON nahi.
--
-- Client ID public hota hai (browser ko jata hai), client SECRET ki zaroorat
-- nahi hai aur woh kahin save bhi nahi hota. Admin > Settings mein
-- google_client_id lagao; khaali ho to Google button dikhta hi nahi.

SET NAMES utf8mb4;

ALTER TABLE users ADD COLUMN IF NOT EXISTS google_id VARCHAR(64) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar_url VARCHAR(500) NULL;
ALTER TABLE users ADD UNIQUE INDEX IF NOT EXISTS uq_users_google_id (google_id);

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
  ('google_client_id', '');
