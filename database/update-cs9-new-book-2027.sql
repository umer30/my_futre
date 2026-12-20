-- Class 9 Computer Science: naye book (Computer Science & Entrepreneurship, 9 units)
-- ke mutabiq chapters + Smart Syllabus 2027 + official pairing scheme 2027.
-- Source: PECTAA notification No. PECTAA/C&C Unit/2026/1255, 14.11.2026 (Annex-A),
-- Academic Session 2026-27, BISE Annual Exam 2027.
-- Import AFTER update-2026-12-12.sql, seed files aur update-smart-syllabus-2027.sql.
--
-- Purane 12 chapters -> naye 9 units (koi sawal delete nahi hota, sirf unit badalta hai):
--   Unit 1 Introduction to Computational Systems  <- ch1 Introduction to Systems,
--                                                    ch2 Number Systems, ch5 Software System
--   Unit 2 System Design and Troubleshooting      <- ch3 Digital Systems and Logic Design,
--                                                    ch4 System Troubleshooting
--   Unit 3-9                                      <- ch6-12 (same titles)
-- Chapter ids (keeper) wahi rehte hain; khali bache chapters delete. Ready tests
-- naye units par set; Chapter 10-12 aur two-chapter (9-10, 11-12) tests delete.
-- Safe to re-import (idempotent); purani seed file dobara chal jaye to ye file
-- dobara chalao, ch10-12 phir saaf ho jayenge.
-- MariaDB compatible: koi CAST AS JSON nahi.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS smart_syllabus (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject_id BIGINT UNSIGNED NOT NULL,
  session_year SMALLINT NOT NULL,
  chapter_id BIGINT UNSIGNED NULL,
  whole_chapter TINYINT NOT NULL DEFAULT 0,
  detail TEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_smart_subject_year (subject_id, session_year, sort_order),
  KEY idx_smart_chapter (chapter_id),
  CONSTRAINT fk_smart_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
  CONSTRAINT fk_smart_chapter FOREIGN KEY (chapter_id) REFERENCES chapters(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1) Mapping tables (sirf is import ke liye)
DROP TEMPORARY TABLE IF EXISTS tmp_cs9_units;
CREATE TEMPORARY TABLE tmp_cs9_units (
  unit INT NOT NULL PRIMARY KEY,
  title_en VARCHAR(255) NOT NULL,
  old_title VARCHAR(255) NOT NULL,
  is_free TINYINT NOT NULL,
  grp VARCHAR(10) NOT NULL,
  keep_id BIGINT UNSIGNED NULL
) ENGINE=MEMORY DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO tmp_cs9_units (unit, title_en, old_title, is_free, grp) VALUES
  (1, 'Introduction to Computational Systems', 'Introduction to Systems', 1, 'quarter'),
  (2, 'System Design and Troubleshooting', 'System Troubleshooting', 1, 'quarter'),
  (3, 'Introduction to Computer Networks', 'Introduction to Computer Networks', 0, 'half'),
  (4, 'Computational Thinking', 'Computational Thinking', 0, 'half'),
  (5, 'Web Development with HTML, CSS and JavaScript', 'Web Development with HTML, CSS and JavaScript', 0, 'half'),
  (6, 'Data Science and Data Gathering', 'Data Science and Data Gathering', 0, 'full'),
  (7, 'Emerging Technologies in Computer Science', 'Emerging Technologies in Computer Science', 0, 'full'),
  (8, 'Ethical, Social and Legal Concerns in Computer Usage', 'Ethical, Social and Legal Concerns in Computer Usage', 0, 'full'),
  (9, 'Entrepreneurship in Digital Age', 'Entrepreneurship in Digital Age', 0, 'full');

DROP TEMPORARY TABLE IF EXISTS tmp_cs9_map;
CREATE TEMPORARY TABLE tmp_cs9_map (
  title_en VARCHAR(255) NOT NULL PRIMARY KEY,
  unit INT NOT NULL
) ENGINE=MEMORY DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO tmp_cs9_map (title_en, unit) VALUES
  ('Introduction to Systems', 1), ('Number Systems', 1), ('Software System', 1),
  ('Introduction to Computational Systems', 1),
  ('Digital Systems and Logic Design', 2), ('System Troubleshooting', 2),
  ('System Design and Troubleshooting', 2),
  ('Introduction to Computer Networks', 3), ('Computational Thinking', 4),
  ('Web Development with HTML, CSS and JavaScript', 5), ('Data Science and Data Gathering', 6),
  ('Emerging Technologies in Computer Science', 7),
  ('Ethical, Social and Legal Concerns in Computer Usage', 8),
  ('Entrepreneurship in Digital Age', 9);

-- 2) Har unit ka keeper chapter: purane ya naye title wala sab se chhota id
UPDATE tmp_cs9_units u SET u.keep_id = (
  SELECT MIN(ch.id) FROM chapters ch
  JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'computer-science'
  JOIN classes c ON c.id = s.class_id AND c.name = '9'
  WHERE ch.title_en IN (u.old_title, u.title_en)
);

-- 3) Sawal keeper chapter mein shift (delete nahi)
UPDATE questions q
JOIN chapters ch ON ch.id = q.chapter_id
JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'computer-science'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN tmp_cs9_map m ON m.title_en = ch.title_en
JOIN tmp_cs9_units u ON u.unit = m.unit
SET q.chapter_id = u.keep_id
WHERE u.keep_id IS NOT NULL AND q.chapter_id <> u.keep_id;

-- 4) Khali bache purane chapters delete (sirf mapping wale titles, keeper nahi)
DELETE ch FROM chapters ch
JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'computer-science'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN tmp_cs9_map m ON m.title_en = ch.title_en
LEFT JOIN tmp_cs9_units u ON u.keep_id = ch.id
WHERE u.unit IS NULL
  AND NOT EXISTS (SELECT 1 FROM questions q WHERE q.chapter_id = ch.id);

-- 5) Keepers ko naye number/title (pehle +100 taa ke UNIQUE number na takraye)
UPDATE chapters ch JOIN tmp_cs9_units u ON u.keep_id = ch.id
SET ch.number = u.unit + 100;
UPDATE chapters ch JOIN tmp_cs9_units u ON u.keep_id = ch.id
SET ch.number = u.unit, ch.title_en = u.title_en, ch.is_free = u.is_free,
    ch.syllabus_group = u.grp, ch.sort_order = u.unit;

-- 6) Ready tests naye units par
DELETE rt FROM ready_tests rt
JOIN subjects s ON s.id = rt.subject_id AND s.slug = 'computer-science'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
WHERE (rt.category = 'chapter' AND rt.title IN ('Computer Science Chapter 10 Test', 'Computer Science Chapter 11 Test', 'Computer Science Chapter 12 Test'))
   OR (rt.category = 'two_chapter' AND rt.title IN ('Computer Science Two-Chapter Test (Ch 9-10)', 'Computer Science Two-Chapter Test (Ch 11-12)'));

UPDATE ready_tests rt
JOIN subjects s ON s.id = rt.subject_id AND s.slug = 'computer-science'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN chapters ch ON ch.subject_id = s.id
SET rt.chapter_ids_json = CONCAT('[', ch.id, ']')
WHERE rt.category = 'chapter'
  AND rt.title = CONCAT('Computer Science Chapter ', ch.number, ' Test');

UPDATE ready_tests rt
JOIN subjects s ON s.id = rt.subject_id AND s.slug = 'computer-science'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN chapters a ON a.subject_id = s.id
JOIN chapters b ON b.subject_id = s.id AND b.number = a.number + 1
SET rt.chapter_ids_json = CONCAT('[', a.id, ', ', b.id, ']')
WHERE rt.category = 'two_chapter'
  AND rt.title = CONCAT('Computer Science Two-Chapter Test (Ch ', a.number, '-', b.number, ')');

UPDATE ready_tests rt
SET rt.chapter_ids_json = (
  SELECT CONCAT('[', GROUP_CONCAT(ch.id ORDER BY ch.number SEPARATOR ','), ']')
  FROM chapters ch
  WHERE ch.subject_id = rt.subject_id
    AND ch.number <= CASE rt.category WHEN 'quarter' THEN 2 WHEN 'half' THEN 5 ELSE 99 END
)
WHERE rt.category IN ('quarter', 'half', 'full')
  AND rt.subject_id = (SELECT s.id FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'computer-science');

DROP TEMPORARY TABLE IF EXISTS tmp_cs9_map;
DROP TEMPORARY TABLE IF EXISTS tmp_cs9_units;

-- 7) Smart syllabus 2027: Class 9 computer-science
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 14.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027. Book: Computer Science & Entrepreneurship (9 units).' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Excluded topics se kisi section mein sawal nahi: unit summary, exercises, MCQs, short aur long questions.', '10'
    UNION ALL SELECT '', '0', 'Site ke Unit 1 mein purane Number Systems chapter ke sample sawal bhi hain; ye topic exam mein nahi, paper mein aaye to Paper edit se badal do.', '15'
    UNION ALL SELECT '1', '0', 'Number Systems and Conversions, Data Representation in Computer Systems, Binary Arithmetic Operations (p. 8-16). Exercise: MCQ Q8 (p. 23); Short Q7, 10, 11; Long Q5-6 (p. 24).', '20'
    UNION ALL SELECT '2', '1', 'Poora unit exam mein nahi.', '30'
    UNION ALL SELECT '4', '0', 'Introduction to LARP (p. 83-85); Error identification and debugging (p. 85-86). Exercise: Long Q5 (p. 90).', '40'
    UNION ALL SELECT '5', '0', 'Styling with CSS (p. 101-107); Introduction to JavaScript (p. 107-110). Exercise: MCQs Q2, 4, 5; Short Q4, 5, 7, 9; Long Q4, 5 (p. 112-113).', '50'
    UNION ALL SELECT '8', '0', 'Intellectual Property Rights (p. 142-144). Exercise: Short Q7, 8 (p. 146); Long Q3 (p. 147).', '60'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'computer-science'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- 8) Pairing scheme 2027: Class 9 computer-science
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 50, '2 hours (MCQs 15 min + Subjective 1:45)', 10, 40,
       10, 10, 18, 12, 2, 3, 2, 8, 'PECTAA notification 14.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Unit 2 exam mein nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9'
WHERE s.slug = 'computer-science';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'computer-science'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 3, 4, 5, 6, 7, 8, 9' AS chapters, 'Ch 1, 3, 4, 6, 7, 9 se 1-1 · Ch 5, 8 se 2-2' AS attempt, '10' AS marks, '10' AS so
    UNION ALL SELECT 'Part-II Short', 'Q-2 Short answers', '1, 4', '6 mein se 4 karo · Ch 1: 2 · Ch 4: 4', '8', '20'
    UNION ALL SELECT 'Part-II Short', 'Q-3 Short answers', '3, 5, 7', '6 mein se 4 karo · Ch 3: 1 · Ch 5: 2 · Ch 7: 3', '8', '30'
    UNION ALL SELECT 'Part-II Short', 'Q-4 Short answers', '6, 8, 9', '6 mein se 4 karo · Ch 6: 2 · Ch 8: 3 · Ch 9: 1', '8', '40'
    UNION ALL SELECT 'Part-III Detailed', 'Q-5 to Q-7 Detailed', '1, 3, 6, 9', '3 mein se 2 karo, har sawal 8 marks · Q-5 Ch 1 · Q-6 Ch 3 · Q-7 Ch 6 ya Ch 9', '16', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);
