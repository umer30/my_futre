-- 1st Year (Class 11) Islamiyat: official pairing scheme 2027 (50 marks, 2 hours).
-- Source: PECTAA notification No. PECTAA/C&C Unit/2026/1239, 06.11.2026 (Annex-A), session 2026-27.
-- PDF scheme book ke 7 abwab ke hisaab se hai; site par 27 asbaq hain. Mapping (model paper ke MCQs
-- aur excluded asbaq se mila kar): baab 1 = 1-2, baab 2 = 3-11, baab 3 = 12-15, baab 4 = 16-18,
-- baab 5 = 19-21, baab 6 = 22-24, baab 7 = 25-27. Chapter chips mein poore nikale asbaq (18, 20, 26) nahi.
-- Import AFTER update-pairing-schemes.sql aur update-smart-syllabus-2027-class11.sql.
-- Safe to re-import (idempotent): scheme INSERT IGNORE (admin ki pehle se dali scheme nahi chhedti),
-- rows sirf tab jab scheme khali ho; smart note ka UPDATE sirf purane text par chalta hai.
-- MariaDB compatible: koi CAST AS JSON nahi.

SET NAMES utf8mb4;

UPDATE smart_syllabus x
JOIN subjects s ON s.id = x.subject_id AND s.slug = 'islamiyat'
JOIN classes c ON c.id = s.class_id AND c.name = '11'
SET x.detail = 'Book ke 7 abwab = site ke asbaq: baab 1 = 1-2, baab 2 = 3-11, baab 3 = 12-15, baab 4 = 16-18, baab 5 = 19-21, baab 6 = 22-24, baab 7 = 25-27. Baab 1: muntakhab ahadith No. 3, 5, 8 aur 12 exam mein nahi. Pairing scheme 2027 (50 marks, 2 ghante) abwab ke hisaab se.'
WHERE x.session_year = 2027 AND x.chapter_id IS NULL AND x.detail = 'Book ke 7 abwab hain, site par asbaq alag chapters hain. Baab 1: muntakhab ahadith No. 3, 5, 8 aur 12 exam mein nahi. Islamiyat ki pairing scheme (50 marks, 2 ghante) abwab ke hisaab se hai; site par abhi estimated.';

INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 50, '2 hours', 10, 40,
       10, 10, 16, 10, 2, 4, 2, 8, 'PECTAA notification No. 1239, 06.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Book ke 7 abwab = site ke asbaq: baab 1 = 1-2, baab 2 = 3-11, baab 3 = 12-15, baab 4 = 16-18, baab 5 = 19-21, baab 6 = 22-24, baab 7 = 25-27. Asbaq 18, 20, 26 aur sabaq 24 ka hissa exam mein nahi. Sawal sirf mashqon se; ahadith ka tarjuma sirf baab 1 ki 11 muntakhab ahadith se.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '11'
WHERE s.slug = 'islamiyat';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'islamiyat'
JOIN classes c ON c.id = s.class_id AND c.name = '11'
JOIN (
    SELECT 'Hissa-e-awwal' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 19, 21, 22, 23, 24, 25, 27' AS chapters, 'Baab 1, 4, 5, 6, 7 se 1-1 · baab 2 se 3 · baab 3 se 2' AS attempt, '10' AS marks, '10' AS so
    UNION ALL SELECT 'Hissa-e-doam', 'Q-2 Mukhtasar sawalat (baab 1-3)', '1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15', '8 mein se 5 karo · har baab se kam az kam 2', '10', '20'
    UNION ALL SELECT 'Hissa-e-doam', 'Q-3 Mukhtasar sawalat (baab 4-7)', '16, 17, 19, 21, 22, 23, 24, 25, 27', '8 mein se 5 karo · chaaron abwab se 2-2', '10', '30'
    UNION ALL SELECT 'Hissa-e-soam', 'Q-4 Ahadith ka tarjuma', '1, 2', '4 ahadith mein se 2 · har ek 2 · sirf baab 1 ki 11 muntakhab ahadith', '4', '40'
    UNION ALL SELECT 'Hissa-e-soam', 'Q-5 Tafseeli sawalat', '1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 19, 21, 22, 23, 24, 25, 27', '4 mein se 2 · har ek 8 · (i) baab 1 ya 3 · (ii) baab 2 · (iii) baab 4 ya 5 · (iv) baab 6 ya 7', '16', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);
