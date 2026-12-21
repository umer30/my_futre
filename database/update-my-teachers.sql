-- My Teachers (waqax #19) — 21 Dec 2026
-- Institute owner khud teacher account banata hai (username + password), har teacher ko sirf us ki classes/subjects.
-- MariaDB; idempotent (dobara import se koi error/duplicate nahi). Koi purana data nahi badalta.

-- Owner ka banaya teacher email ke baghair (sirf username) bhi ho sakta hai.
ALTER TABLE users MODIFY email VARCHAR(190) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS username VARCHAR(40) NULL AFTER email;
CREATE UNIQUE INDEX IF NOT EXISTS uq_users_username ON users (username);

-- Teacher ki hadd: class_ids_json = [1,3] (NULL = saari classes),
-- subject_ids_json = {"1":[1,2]} (sirf in classes mein ye subjects; jo class map mein nahi us ke saare subjects).
-- created_by_owner = 1: account owner ne banaya (owner password reset kar sakta hai).
ALTER TABLE institute_members ADD COLUMN IF NOT EXISTS class_ids_json TEXT NULL;
ALTER TABLE institute_members ADD COLUMN IF NOT EXISTS subject_ids_json TEXT NULL;
ALTER TABLE institute_members ADD COLUMN IF NOT EXISTS created_by_owner TINYINT(1) NOT NULL DEFAULT 0;
