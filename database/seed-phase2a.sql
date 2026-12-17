-- Phase 2A sample seed: patterns + ready tests + syllabus groups for Class 9 Physics.
-- Import order: schema.sql -> seed-sample.sql -> seed-phase2a.sql
-- Idempotent-ish: patterns/ready tests are only inserted if a row with the same
-- subject + name/title does not already exist. Safe to import again.
-- Sample data only, labelled in titles where useful. Replace with your own tests.
SET NAMES utf8mb4;

-- Syllabus groups for Class 9 Physics (quarter = ch 1-2, half adds 3-5, full adds 6-9).
-- seed-sample.sql already sets these; this UPDATE also fixes older imports.
UPDATE chapters ch
JOIN subjects s ON s.id = ch.subject_id
JOIN classes c ON c.id = s.class_id
SET ch.syllabus_group = CASE
  WHEN ch.number IN (1,2) THEN 'quarter'
  WHEN ch.number IN (3,4,5) THEN 'half'
  ELSE 'full'
END
WHERE c.name = '9' AND s.slug = 'physics';

-- Patterns for Physics 9 categories.
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Chapter test 30 marks','chapter',10,5,5,2,2,30,40 FROM subjects s JOIN classes c ON c.id=s.class_id
WHERE c.name='9' AND s.slug='physics'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='Chapter test 30 marks');

INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Two-chapter test 40 marks','two_chapter',12,8,6,4,2,40,60 FROM subjects s JOIN classes c ON c.id=s.class_id
WHERE c.name='9' AND s.slug='physics'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='Two-chapter test 40 marks');

INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Quarter book test 60 marks','quarter',12,8,8,4,2,60,120 FROM subjects s JOIN classes c ON c.id=s.class_id
WHERE c.name='9' AND s.slug='physics'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='Quarter book test 60 marks');

INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Half book test 60 marks','half',15,10,8,5,3,60,150 FROM subjects s JOIN classes c ON c.id=s.class_id
WHERE c.name='9' AND s.slug='physics'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='Half book test 60 marks');

INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Full book test 60 marks','full',15,10,8,5,3,60,150 FROM subjects s JOIN classes c ON c.id=s.class_id
WHERE c.name='9' AND s.slug='physics'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='Full book test 60 marks');

INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'MCQ bank 15','mcq',15,0,0,0,0,15,20 FROM subjects s JOIN classes c ON c.id=s.class_id
WHERE c.name='9' AND s.slug='physics'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='MCQ bank 15');

-- Ready tests. chapter_ids_json is built from real chapter ids (no hard-coded ids).
-- Free: chapter 1, chapter 2, two-chapter, quarter (pricing table ke mutabiq).
-- Pro: chapter 3 test, half book aur full book test.

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id,
  (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.name='Chapter test 30 marks' LIMIT 1),
  'chapter',
  JSON_ARRAY((SELECT ch.id FROM chapters ch WHERE ch.subject_id=s.id AND ch.number=1)),
  'Physics Chapter 1 Test', 1, 1
FROM subjects s JOIN classes c ON c.id=s.class_id
WHERE c.name='9' AND s.slug='physics'
AND EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id AND ch.number=1)
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title='Physics Chapter 1 Test');

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id,
  (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.name='Chapter test 30 marks' LIMIT 1),
  'chapter',
  JSON_ARRAY((SELECT ch.id FROM chapters ch WHERE ch.subject_id=s.id AND ch.number=2)),
  'Physics Chapter 2 Test', 1, 2
FROM subjects s JOIN classes c ON c.id=s.class_id
WHERE c.name='9' AND s.slug='physics'
AND EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id AND ch.number=2)
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title='Physics Chapter 2 Test');

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id,
  (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.name='Chapter test 30 marks' LIMIT 1),
  'chapter',
  JSON_ARRAY((SELECT ch.id FROM chapters ch WHERE ch.subject_id=s.id AND ch.number=3)),
  'Physics Chapter 3 Test', 0, 3
FROM subjects s JOIN classes c ON c.id=s.class_id
WHERE c.name='9' AND s.slug='physics'
AND EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id AND ch.number=3)
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title='Physics Chapter 3 Test');

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id,
  (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.name='Two-chapter test 40 marks' LIMIT 1),
  'two_chapter',
  CONCAT('[', (SELECT GROUP_CONCAT(ch.id ORDER BY ch.number) FROM chapters ch WHERE ch.subject_id=s.id AND ch.number IN (1,2)), ']'),
  'Physics Two-Chapter Test (Ch 1-2)', 1, 4
FROM subjects s JOIN classes c ON c.id=s.class_id
WHERE c.name='9' AND s.slug='physics'
AND (SELECT COUNT(*) FROM chapters ch WHERE ch.subject_id=s.id AND ch.number IN (1,2)) = 2
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title='Physics Two-Chapter Test (Ch 1-2)');

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id,
  (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.name='Quarter book test 60 marks' LIMIT 1),
  'quarter',
  CONCAT('[', (SELECT GROUP_CONCAT(ch.id ORDER BY ch.number) FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group='quarter'), ']'),
  'Physics Quarter Book Test', 1, 5
FROM subjects s JOIN classes c ON c.id=s.class_id
WHERE c.name='9' AND s.slug='physics'
AND EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group='quarter')
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title='Physics Quarter Book Test');

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id,
  (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.name='Half book test 60 marks' LIMIT 1),
  'half',
  CONCAT('[', (SELECT GROUP_CONCAT(ch.id ORDER BY ch.number) FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group IN ('quarter','half')), ']'),
  'Physics Half Book Test', 0, 6
FROM subjects s JOIN classes c ON c.id=s.class_id
WHERE c.name='9' AND s.slug='physics'
AND EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group IN ('quarter','half'))
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title='Physics Half Book Test');

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id,
  (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.name='Full book test 60 marks' LIMIT 1),
  'full',
  CONCAT('[', (SELECT GROUP_CONCAT(ch.id ORDER BY ch.number) FROM chapters ch WHERE ch.subject_id=s.id), ']'),
  'Physics Full Book Test', 0, 7
FROM subjects s JOIN classes c ON c.id=s.class_id
WHERE c.name='9' AND s.slug='physics'
AND EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id)
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title='Physics Full Book Test');
