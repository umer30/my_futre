-- Punjab ke 9 BISE boards: boards table + users.board_id + past_papers board naam saaf.
-- MariaDB ke liye, dobara import safe (idempotent). Purana data delete nahi hota:
-- past_papers.board ki purani likhai ('DG Khan', 'BISE Lahore', 'Lahore Board')
-- asal naam par aa jati hai, unknown naam jaisa hai waisa rehta hai.

CREATE TABLE IF NOT EXISTS boards (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  slug VARCHAR(80) NOT NULL,
  code VARCHAR(20) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_boards_name (name),
  UNIQUE KEY uq_boards_slug (slug),
  KEY idx_boards_active_sort (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO boards (name, slug, code, sort_order, is_active) VALUES
  ('Bahawalpur', 'bahawalpur', 'BISE BWP', 1, 1),
  ('D.G. Khan',  'dg-khan',    'BISE DGK', 2, 1),
  ('Faisalabad', 'faisalabad', 'BISE FSD', 3, 1),
  ('Gujranwala', 'gujranwala', 'BISE GRW', 4, 1),
  ('Lahore',     'lahore',     'BISE LHR', 5, 1),
  ('Multan',     'multan',     'BISE MUL', 6, 1),
  ('Rawalpindi', 'rawalpindi', 'BISE RWP', 7, 1),
  ('Sahiwal',    'sahiwal',    'BISE SWL', 8, 1),
  ('Sargodha',   'sargodha',   'BISE SGD', 9, 1)
ON DUPLICATE KEY UPDATE slug = VALUES(slug), code = VALUES(code), sort_order = VALUES(sort_order);

-- User ka apna board (profile / register se select hota hai, optional)
ALTER TABLE users ADD COLUMN IF NOT EXISTS board_id BIGINT UNSIGNED NULL AFTER class_id;
ALTER TABLE users ADD INDEX IF NOT EXISTS idx_users_board (board_id);

-- Past papers: purani board likhai asal naam par (sirf maloom variants, baaqi mehfooz)
UPDATE past_papers SET board = TRIM(REPLACE(board, ' Board', '')) WHERE board LIKE '% Board';
UPDATE past_papers SET board = TRIM(SUBSTRING(board, 6)) WHERE board LIKE 'BISE %';
UPDATE past_papers SET board = 'D.G. Khan'
 WHERE LOWER(board) IN ('dg khan', 'd.g.khan', 'dera ghazi khan');
