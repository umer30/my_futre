-- Smart Syllabus (ALP) + official pairing schemes: Class 9 (7 subjects), BISE Exam 2027.
-- Source: PECTAA notification No. PECTAA/C&C Unit/2026/1238, 06.11.2026 (Annex-A),
-- Academic Session 2026-27.
-- Import AFTER schema.sql, seed data (9th chapters), update-pairing-schemes.sql aur
-- update-smart-syllabus-2027.sql.
-- Safe to re-import (idempotent):
--  * smart_syllabus: har subject ka data sirf tab dalta hai jab us subject +
--    session_year ka koi row pehle se na ho.
--  * pairing_schemes: INSERT IGNORE (UNIQUE class+subject+session_year) — admin ki
--    pehle se enter ki hui scheme overwrite nahi hoti; rows sirf tab jab scheme khali ho.
-- Computer Science 9 is file mein nahi (update-cs9-new-book-2027.sql mein hai).
-- Tarjuma-tul-Quran: PECTAA ne koi smart syllabus nahi diya (poori book).
-- MariaDB compatible: DATETIME, koi CAST AS JSON nahi.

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

-- Smart syllabus: english
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification No. 1238, 06.11.2026 (Annex-A): Smart Syllabus / ALP Grade-9, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', '11 mein se 8 units exam mein. In 3 units (aur Review-I / Review-II mein in ke sawal) se paper ke kisi hisse mein sawal nahi.', '10'
    UNION ALL SELECT '5', '1', 'Unit 5 Women Empowerment through Entrepreneurship: poora unit exam mein nahi (p. 58-71).', '20'
    UNION ALL SELECT '8', '1', 'Unit 8 The Impact of Globalisation on Culture and Economy: poora unit exam mein nahi (p. 93-105).', '30'
    UNION ALL SELECT '10', '1', 'Unit 10 The Silent Predator and the Majestic Prey (Snow Leopard and Markhor): poora unit exam mein nahi (p. 120-131).', '40'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'english'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: urdu
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification No. 1238, 06.11.2026 (Annex-A): Smart Syllabus / ALP Grade-9, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', '19 mein se 15 asbaq exam mein. Board paper mein musannifeen aur shuara ke taaruf ka koi sawal nahi aayega.', '10'
    UNION ALL SELECT '9', '1', 'Hissa-e-nasr: Ibtidai hisab (Ibn-e-Insha), poora sabaq exam mein nahi (p. 69-76).', '20'
    UNION ALL SELECT '11', '1', 'Hissa-e-nasr: Bheriya (Farooq Sarwar), poora sabaq exam mein nahi (p. 86-93).', '30'
    UNION ALL SELECT '15', '1', 'Hissa-e-nazm: Cricket aur mushaira (Dilawar Figar), poori nazm exam mein nahi (p. 111-117).', '40'
    UNION ALL SELECT '17', '1', 'Hissa-e-ghazal: Sun to sahi jahan mein hai tera afsana kya (Khwaja Haider Ali Aatish), poori ghazal exam mein nahi (p. 122-126).', '50'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'urdu'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: islamiyat
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification No. 1238, 06.11.2026 (Annex-A): Smart Syllabus / ALP Grade-9, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Neeche diye gaye ahadith aur asbaq se paper ke kisi hisse (MCQ, mukhtasar, tafseeli) mein sawal nahi. Baab 7 poora exam mein nahi.', '10'
    UNION ALL SELECT '1', '0', 'Ahadith-e-mubaraka number 3, 6, 7, 12 aur 14 exam mein nahi.', '20'
    UNION ALL SELECT '4', '0', 'Ye asbaq exam mein nahi: Ikhlas o taqwa, parda poshi, jhoot, gheebat o buhtan, jadu, faal aur tawahum parasti.', '30'
    UNION ALL SELECT '5', '0', 'Ye asbaq exam mein nahi: Qasam ke ahkam o masail, Islami riyasat.', '40'
    UNION ALL SELECT '6', '0', 'Ye shakhsiyat exam mein nahi. Sahaba: Hazrat Amr bin Umayya, Hazrat Abdullah bin Amr bin al-Aas, Hazrat Jabir bin Abdullah (RA). Sahabiyat: Hazrat Shifa, Hazrat Umm-e-Sulaim, Hazrat Umm-e-Atiyya (RA). Sufiya: Hazrat Abul Qasim Qushairi, Shaikh Fariduddin Attar, Maulana Abdur Rahman Jami. Ulama o mufakkireen: Imam Shatibi, Imam Jalaluddin Suyuti, Ibn-e-Rushd.', '50'
    UNION ALL SELECT '7', '1', 'Baab 7 poora exam mein nahi (khud-aitmadi o khud-inhisari, jismani o zehni sehat aur jismani riyazat, Islam mein mustaqbil ki mansooba bandi, Islami tahzeeb ke imtiyazat).', '60'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'islamiyat'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: mathematics
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification No. 1238, 06.11.2026 (Annex-A): Smart Syllabus / ALP Grade-9, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Unit 8 (Logic) poora exam mein nahi; baqi units mein sirf neeche diye sections, examples aur exercise sawal nahi.', '10'
    UNION ALL SELECT '1', '0', '1.1 Introduction to real numbers (p. 1-3); 1.3 Applications of real numbers in daily life (p. 14-15); 1.3.1 Temperature conversion, Example 10 (p. 15-16); 1.3.2 Profit and loss, Examples 11-14 (p. 16-18); Exercise 1.3 complete (p. 18-19); Review Ex 1: Q3, 8-10 (p. 20).', '20'
    UNION ALL SELECT '2', '0', '2.4 Laws of logarithm, Examples 12-15 (p. 30-34); Exercise 2.4 complete (p. 34-35); Review Ex 2: Q1 (iv, ix, x), Q6 (ii, iii), Q7-10 (p. 35-36).', '30'
    UNION ALL SELECT '3', '0', 'Introduction (p. 37); 3.1 Mathematics as the study of patterns, structures and relationships (p. 37-39, set ki definition se pehle); Example 5 (p. 51); Ex 3.2: Q9, Q11-13 (p. 54-55); 3.3 Binary relations, Examples 7, 8 (p. 55-56); 3.3.1 Relation as table, ordered pair and graphs (p. 56-57); 3.3.2 Functions and its domain and range, Example 9 (p. 57-59); 3.3.3 Notation of function (p. 59); 3.3.4 Linear and quadratic functions, Examples 10, 11 (p. 59-60); Exercise 3.3 complete (p. 61); Review Ex 3: Q1 (vii-x), Q10-16 (p. 62-64).', '40'
    UNION ALL SELECT '4', '0', '4.4 Square root of an algebraic expression, Examples 26, 27 (p. 77-78); 4.4.1 Real world problems of factorization, Examples 28-30 (p. 78-79); Exercise 4.4 complete (p. 79-80); Review Ex 4: Q1 (vi), Q4, 5 (p. 81).', '50'
    UNION ALL SELECT '5', '0', '5.3 Feasible solution, Example 6 (p. 91-92); 5.3.2 Maximum and minimum values of a function in the feasible solution, Example 7 (p. 93-94); Exercise 5.2 complete (p. 94-95); Review Ex 5: Q1 (vii, ix, x), Q3-5 (p. 95-96).', '60'
    UNION ALL SELECT '6', '0', 'Example 12 (p. 109); Ex 6.3: Q10-12 (p. 111); Ex 6.4: Q2 (vii, viii), Q3 (iii) (p. 113); Ex 6.5: Q5, 6, 9 (p. 117-118); 6.6 Angle of elevation and angle of depression, Examples 19, 20 (p. 118-119); Exercise 6.6 complete (p. 120); Review Ex 6: Q1 (iii), Q3 (iii-vi), Q5, 6 (p. 121-122).', '70'
    UNION ALL SELECT '7', '0', 'Ex 7.1: Q6, 9, 10 (p. 128); Ex 7.2: Q2 (iii, iv), Q12, 13 (p. 140-141); 7.3 Applications of coordinate geometry in real life, Examples 14-20 (p. 141-144); Exercise 7.3 complete (p. 144-145); Review Ex 7: Q4-10 (p. 146).', '80'
    UNION ALL SELECT '8', '1', 'Logic: poora unit exam mein nahi.', '90'
    UNION ALL SELECT '9', '0', 'Ex 9.1: Q8, 9 (p. 166); Ex 9.2: Q5, 8 (p. 172); 9.4 Geometrical properties of polygon and their applications (p. 177); 9.4.1 Regular polygon (p. 177-178); 9.4.2 Triangle (p. 178); 9.4.3 Parallelogram, Example 13 (p. 178); 9.4.4 Applications of polygon, Examples 14-18 (p. 179-181); Exercise 9.4 complete (p. 182); Review Ex 9: Q1 (iv, vi-x), Q2, 4, 7-9 (p. 183-184).', '100'
    UNION ALL SELECT '10', '0', '10.2 Exponential growth / decay of a practical phenomenon through its graph, Example 12 (p. 193-194); 10.2.1 Gradients of curves by drawing tangents, Example 13 (p. 194); 10.2.2 Applications of graph in real life, Examples 14, 15 (p. 195-196); Exercise 10.2 complete (p. 197); Review Ex 10: Q3, 5-7 (p. 199).', '110'
    UNION ALL SELECT '11', '0', '11.5.2 Intersection of loci, Examples 10-12 (p. 209-211); 11.6 Real life application of loci (p. 211); Exercise 11.2 complete (p. 212-213); Review Ex 11: Q1 (x), Q2-8 (p. 214).', '120'
    UNION ALL SELECT '12', '0', 'Ex 12.1: Q8 (p. 224); 12.2.4 Weighted mean, Examples 19, 20 (p. 234-235); Ex 12.2: Q11 (ii), Q13-20 (p. 238-239); Review Ex 12: Q7, 12 (p. 241-242).', '130'
    UNION ALL SELECT '13', '0', '13.6 Expected frequency, Example 11 (p. 255); 13.7 Real life application on expected frequency, Examples 12, 13 (p. 255-256); Ex 13.2: Q5-8 (p. 257); Review Ex 13: Q1 (v), Q2 (ii), Q3-7 (p. 258-259).', '140'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'mathematics'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: physics
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification No. 1238, 06.11.2026 (Annex-A): Smart Syllabus / ALP Grade-9, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Excluded topics aur exercise sawalon se paper ke kisi hisse mein sawal nahi. CRQ = constructed response question. (Revised) wale exercise sawal PECTAA ne baad mein badle.', '10'
    UNION ALL SELECT '1', '0', '1.6 Mass measuring instruments (p. 16); 1.7 Time measuring instruments (p. 17); 1.8 Errors in measurements (p. 18-19); 1.10 Uncertainty in a measurement (p. 20); 1.12 Precision and accuracy (p. 21-22). Exercise: MCQs 1.3, 1.6, 1.8, 1.11; Short 1.5, 1.8, 1.9, 1.10, 1.11; CRQs 1.1, 1.2, 1.4, 1.8, 1.10; Comprehensive 1.3, 1.4, 1.5; Numericals 1.2, 1.5, 1.7, 1.9.', '20'
    UNION ALL SELECT '2', '0', '2.3 Types of motion (p. 33); 2.8 Gradient of a distance-time graph (p. 41); 2.10 Gradient of a speed-time graph (p. 43). Exercise: MCQs 2.5, 2.6, 2.8, 2.9, 2.10; Short 2.6, 2.7, 2.8; CRQs 2.1, 2.3, 2.4, 2.5; Comprehensive 2.3, 2.5, 2.7; Numericals 2.5, 2.8, 2.10.', '30'
    UNION ALL SELECT '3', '0', '3.2 Fundamental forces (p. 55-56); 3.3 Forces in a free body diagram (p. 57); 3.5 Limitation of Newton''s laws of motion (p. 61); 3.7 Mechanical and electronic balances (p. 64-65). Exercise: MCQs 3.4, 3.7, 3.8; Short 3.7, 3.8, 3.10; CRQ 3.3; Comprehensive 3.6; Numericals 3.5, 3.6, 3.8, 3.9.', '40'
    UNION ALL SELECT '4', '0', '4.7 Centre of gravity and centre of mass (p. 88-90); 4.11 Improvement of stability (p. 95); 4.12 Application of stability in real life (p. 96); Rotational motion versus translational motion (p. 97). Exercise: MCQs 4.4, 4.5, 4.6, 4.8; Short 4.5, 4.6, 4.8, 4.9, 4.10; CRQs 4.3, 4.5; Comprehensive 4.2, 4.4; Numericals 4.2, 4.5, 4.6, 4.9, 4.10.', '50'
    UNION ALL SELECT '5', '0', '5.4 Sources of energy (p. 113-117); 5.6 Advantages and disadvantages of methods of energy production (p. 118). Exercise: MCQs 5.2, 5.4, 5.7; Short 5.3, 5.6, 5.10; CRQs 5.2, 5.5, 5.8, 5.9; Comprehensive 5.3, 5.5; Numericals 5.2, 5.5, 5.7, 5.8, 5.9, 5.12, 5.13.', '60'
    UNION ALL SELECT '6', '0', 'Applications of Hooke''s law (p. 130); 6.7 Measurement of atmospheric pressure (p. 137-138); 6.8 Measurement of pressure by manometer (p. 138); Activities 6.1 aur 6.6 (p. 129, 142). Exercise: MCQs 6.2, 6.4, 6.5; Short 6.2, 6.6, 6.9; CRQs 6.1, 6.3, 6.4, 6.6, 6.7, 6.8, 6.9, 6.10; Comprehensive 6.1 (sirf applications of Hooke''s law), 6.2, 6.5; Numericals 6.3, 6.8, 6.10, 6.11, 6.12.', '70'
    UNION ALL SELECT '7', '0', '7.1 Kinetic molecular theory of matter (p. 149-150); 7.4 Sensitivity, range and linearity of thermometers (p. 155-156); 7.5 Structure of a liquid-in-glass thermometer (p. 156). Exercise: MCQs 7.1, 7.2, 7.7, 7.10, 7.11; Short 7.1, 7.2, 7.3, 7.6, 7.9, 7.10, 7.11, 7.14, 7.15; CRQs 7.1, 7.4, 7.5, 7.7, 7.8, 7.10, 7.11, 7.12; Comprehensive 7.1, 7.4, 7.5; Numericals 7.5, 7.6.', '80'
    UNION ALL SELECT '8', '0', 'Applications of permanent magnets (p. 168); Magnetic relay (p. 170); Telephone receiver (p. 171); 8.8 Domain theory of magnetism, alignment of domains (p. 172-173); 8.10 Application of magnets in recording technology (p. 175-176); 8.11 Soft iron as magnetic shield (p. 176-177). Exercise: MCQs 8.3, 8.4, 8.6, 8.7, 8.8; Short 8.5, 8.6, 8.7; CRQs 8.3, 8.5; Comprehensive 8.5, 8.6.', '90'
    UNION ALL SELECT '9', '0', '9.4 Interdisciplinary research (p. 186-187); 9.6 Scientific base of technology and engineering (p. 190-191). Exercise: MCQs 9.4, 9.5, 9.7, 9.11; Short 9.3, 9.7, 9.8; CRQs 9.5, 9.6, 9.8, 9.9, 9.10; Comprehensive 9.2, 9.4.', '100'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'physics'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: chemistry
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification No. 1238, 06.11.2026 (Annex-A): Smart Syllabus / ALP Grade-9, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Excluded topics aur exercise sawalon se paper ke kisi hisse mein sawal nahi. MCQs, SAQs, CRQs, DQs aur IQs ke Roman numbers book ke exercise ke mutabiq.', '10'
    UNION ALL SELECT '1', '0', '1.2 States of matter (p. 4-6); 1.4 Allotropic forms of substances (p. 8); 1.8 Effect of temperature on the solubility of solutes (p. 11-13). Exercise: MCQs i, iv, vii, ix, x; SAQs iii, iv, v, vii; CRQs i, ii, iv, v, vi, vii, viii; DQs ii, iii, iv, v; IQ ii.', '20'
    UNION ALL SELECT '2', '0', '2.3 Isotopes and their masses: radioactive isotopes, applications of radioactive isotopes, ionization of atoms by radioactive sources (p. 24-26). Exercise: MCQs iii, iv, vii, x; SAQs iv, v; CRQs iv, v; DQs i, ii, iii, iv; IQ i.', '30'
    UNION ALL SELECT '3', '0', '3.6 Compare the properties of ionic and covalent compounds (p. 44); 3.8 Nature of bonding and properties (p. 46-48). Exercise: MCQs v, ix; SAQs ii, iv; CRQs v, vi; DQs ii, iv, v; IQs i, ii.', '40'
    UNION ALL SELECT '4', '0', 'Koi topic nahi nikala. Exercise: MCQs viii, ix, x; SAQ ii; CRQs iv, v; DQ iii; IQs i, ii.', '50'
    UNION ALL SELECT '5', '0', '5.3 Exothermic and endothermic reactions ka aakhri hissa (p. 71 ke last para se p. 74 tak). Exercise: MCQs vi, vii, ix, x; SAQ iv; CRQs i, iii; DQs i, iv; IQ ii.', '60'
    UNION ALL SELECT '6', '0', '6.3 Changing the physical conditions of a chemical reaction (p. 86-89). Exercise: MCQs iii, iv, vii, x; SAQs ii, v; CRQs iv, v; DQs iii, v; IQs i, ii.', '70'
    UNION ALL SELECT '7', '0', '7.5 Acid rain and its effects (p. 102). Exercise: MCQs vii, x; SAQ v; CRQ ii; DQs iv, v; IQ i.', '80'
    UNION ALL SELECT '8', '0', '8.5 Metallic character and reactivity (p. 114-115). Exercise: MCQs viii, ix; SAQs ix, x; CRQ v; DQs iv, vi; IQ ii.', '90'
    UNION ALL SELECT '9', '0', '9.5 Physical properties of metals and non-metals (p. 124-125). Exercise: MCQs viii, ix; SAQ v; CRQs iii, vi, vii; DQs iii, vi; IQ iii.', '100'
    UNION ALL SELECT '10', '0', '10.4 Global warming (greenhouse effect) (p. 136-139); 10.5 Strategies to reduce environmental issues (p. 139-141). Exercise: MCQs i, iv, viii, ix; SAQs ii, iii, vi, vii; CRQs iii, iv, v; DQs ii, iii, iv, v; IQs i, ii, iii.', '110'
    UNION ALL SELECT '11', '0', '11.4 Important reactions (p. 151-153). Exercise: MCQs iii, vi, ix, x; SAQs iii, viii, ix; CRQs iv, v, vi; DQs iii, v; IQ i.', '120'
    UNION ALL SELECT '12', '1', 'Empirical Data Collection and Analysis: poora chapter exam mein nahi.', '130'
    UNION ALL SELECT '13', '1', 'Laboratory and Practical Skills: poora chapter exam mein nahi.', '140'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'chemistry'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: biology
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification No. 1238, 06.11.2026 (Annex-A): Smart Syllabus / ALP Grade-9, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Excluded topics aur exercise sawalon se paper ke kisi hisse mein sawal nahi. Har chapter ke Key Points aur saare Inquisitive Questions bhi exam mein nahi. Glossary (p. 176-180) bhi nahi.', '10'
    UNION ALL SELECT '1', '0', '1.2 Relation of biology with other sciences (p. 8-10); 1.3 Careers in biology (p. 10-12); 1.5 Science as a collaborative field (p. 13-14); 1.8 Malaria, an example of biological method (p. 17-20); Key points (p. 21-22). Exercise: MCQs 9, 10; Short 3, 5; Long 1-3, 6-7.', '20'
    UNION ALL SELECT '2', '0', 'Advantages of classification (p. 27); Table (p. 28); History of classification (p. 29); Tables (p. 31, 35); Box (p. 36); Key points (p. 38). Exercise: MCQs 8-10; Short 1, 2, 4; Long 1, 2.', '30'
    UNION ALL SELECT '3', '0', 'Side box and table (p. 52); Table (p. 53); 3.3 Structural advantages of plant and animal cells (p. 53-54); Division of labour within and across cells (p. 56-57); Key points (p. 59). Exercise: MCQs 4, 11, 14; Short 4, 10, 14; Long 8, 9.', '40'
    UNION ALL SELECT '4', '0', 'Box (p. 65); 4.4 Comparison between meiosis and mitosis (p. 73-75); Key points (p. 76). Exercise: MCQs 3, 8; Short 8, 10; Long 2.', '50'
    UNION ALL SELECT '5', '0', 'Emergent properties (p. 81-82); Role of organ system in homeostasis (p. 89); Key points (p. 90). Exercise: MCQs 1, 3, 7; Short 5, 7; Long 6, 9, 10.', '60'
    UNION ALL SELECT '6', '0', 'Key points (p. 105-106). Exercise: MCQs 1, 8; Short 1, 4; Long 6.', '70'
    UNION ALL SELECT '7', '0', 'Key points (p. 116). Exercise: MCQs 1, 4; Short 2, 5; Long 4.', '80'
    UNION ALL SELECT '8', '0', 'Use of respiratory energy in body (p. 128); Tables (p. 128, 129); Figure 8.8 (p. 129); Key points (p. 130). Exercise: MCQs 3, 9; Short 3, 7, 8, 9, 13; Long 3, 6.', '90'
    UNION ALL SELECT '9', '0', 'Roles of nitrogen and magnesium (p. 135); Key points (p. 148). Exercise: MCQs 4, 7; Short 1, 3; Long 3, 8.', '100'
    UNION ALL SELECT '10', '0', 'Key points (p. 163). Exercise: MCQs 4, 10; Short 3, 10.', '110'
    UNION ALL SELECT '11', '1', 'Biostatistics: poora chapter exam mein nahi (p. 167-175).', '120'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'biology'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Pairing scheme: english
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 75, '2:30 hours (Objective 20 min + Subjective 2:10)', 19, 56,
       19, 19, 5, 3, 2, 0, 0, 0, 'PECTAA notification No. 1238, 06.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Units 5, 8, 10 exam mein nahi. Grammar wale sawal English Grammar and Composition 9-10 se.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9'
WHERE s.slug = 'english';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'english'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'Objective' AS section, 'Q-1 (a) Correct form of verb' AS label, 'English Grammar and Composition 9-10' AS chapters, '5 MCQs' AS attempt, '5' AS marks, '10' AS so
    UNION ALL SELECT 'Objective', 'Q-1 (b) Correct spellings', '1, 2, 3, 4, 6, 7, 9, 11', 'Units 1-4, 6 + Review-I: 2 · units 7, 9, 11 + Review-II: 2', '4', '20'
    UNION ALL SELECT 'Objective', 'Q-1 (c) Meanings of underlined word', '1, 2, 3, 4, 6, 7, 9, 11', 'Units 1-4, 6 + Review-I: 2 · units 7, 9, 11 + Review-II: 3', '5', '30'
    UNION ALL SELECT 'Objective', 'Q-1 (d) Correct option (grammar)', '1, 2, 3, 4, 6, 7, 9, 11', 'Textbook (units 5, 8, 10 ke ilawa) + Grammar 9-10 se 5', '5', '40'
    UNION ALL SELECT 'Subjective', 'Q-2 Part A Short answers', '1, 2, 3, 4, 6, 7, 9', '5 mein se 3 karo · units 1-4, 6 + Review-I: 3 · units 7, 9 + Review-II (play ke ilawa): 2', '6', '50'
    UNION ALL SELECT 'Subjective', 'Q-2 Part B Play question', '11', '2 mein se 1 · The Dear Departed + Review-II play portion', '4', '60'
    UNION ALL SELECT 'Subjective', 'Q-3 Translate / rewrite paragraph', '1, 2, 4, 6, 9', '3 mein se 2 · units 1, 2, 4, 6: 2 paragraphs · unit 9: 1 paragraph', '8', '70'
    UNION ALL SELECT 'Subjective', 'Q-4 Poem summary / stanza', '3, 7', 'Ek poem ka summary YA doosri ka stanza explain', '5', '80'
    UNION ALL SELECT 'Subjective', 'Q-5 Words / phrases / idioms', '1, 2, 3, 4, 6, 7, 9, 11', '8 mein se 5 · units 1-4, 6 + Review-I: 3 · units 7, 9, 11 + Review-II: 5', '5', '90'
    UNION ALL SELECT 'Subjective', 'Q-6 Letter / story / dialogue', 'English Grammar and Composition 9-10', 'Letter ya story ya dialogue', '8', '100'
    UNION ALL SELECT 'Subjective', 'Q-7 Comprehension', 'English Grammar and Composition 9-10', 'Passage parh kar 5 sawal, har 2', '10', '110'
    UNION ALL SELECT 'Subjective', 'Q-8 Translation into English', 'English Grammar and Composition 9-10', '5 sentences · English medium: 10 sentences ka paragraph', '5', '120'
    UNION ALL SELECT 'Subjective', 'Q-9 Change the voice', 'English Grammar and Composition 9-10', '5 sentences', '5', '130'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: urdu
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 75, '2:30 hours (Objective 20 min + Subjective 2:10)', 15, 60,
       15, 15, 8, 5, 2, 0, 0, 0, 'PECTAA notification No. 1238, 06.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Asbaq 9, 11, 15, 17 exam mein nahi. Musannifeen aur shuara ke taaruf ka sawal nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9'
WHERE s.slug = 'urdu';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'urdu'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'Objective' AS section, 'Q-1 MCQs (nisabi kitaab)' AS label, '3, 4, 5, 6, 7, 8, 10, 1, 2, 12, 13, 14, 16, 18, 19' AS chapters, 'Nasr se 7 (har sabaq se zyada se zyada 1) · nazm se 2 · ghazal se 1' AS attempt, '10' AS marks, '10' AS so
    UNION ALL SELECT 'Objective', 'Q-1 MCQs (qawaid)', 'Urdu Qawaid-o-Insha (PECTAA)', 'Muzakkar-muannas, wahid-jama, mutradif, mutazad, muhawarat: 1-1', '5', '20'
    UNION ALL SELECT 'Subjective', 'Q-2 Ashaar ki tashreeh (nazm + ghazal)', '1, 2, 12, 13, 14, 16, 18, 19', 'Nazm: 4 ashaar mein se 3 · ghazal: 3 ashaar mein se 2 · har sher 2', '10', '30'
    UNION ALL SELECT 'Subjective', 'Q-3 Paragraph ki tashreeh', '3, 4, 5, 6, 7, 8, 10', '2 paragraphs mein se 1 (sabaq 3-6 se 1, sabaq 7, 8, 10 se 1) · musannif 1, sabaq 1, alfaz 3, tashreeh 5', '10', '40'
    UNION ALL SELECT 'Subjective', 'Q-4 Mukhtasar sawalat', '3, 4, 5, 6, 7, 8, 10, 1, 2, 12, 13, 14, 16, 18, 19', '8 mein se 5 karo · nasr 4, nazm 2, ghazal 2', '10', '50'
    UNION ALL SELECT 'Subjective', 'Q-5 Nasri sabaq ka khulasa', '3, 4, 5, 6, 7, 8, 10', '2 asbaq mein se 1 (sabaq 3-6 se 1, sabaq 7, 8, 10 se 1)', '5', '60'
    UNION ALL SELECT 'Subjective', 'Q-6 Nazm ka khulasa / markazi khayal', '1, 2, 12, 13, 14', 'Ek nazm ka khulasa ya markazi khayal', '5', '70'
    UNION ALL SELECT 'Subjective', 'Q-7 Darkhwast / khat', 'Urdu Qawaid-o-Insha (PECTAA) p. 73-82', 'Ek darkhwast ya ek khat', '10', '80'
    UNION ALL SELECT 'Subjective', 'Q-8 Kahani / mukalma', 'Urdu Qawaid-o-Insha (PECTAA) p. 86-103', 'Ek kahani ya ek mukalma', '5', '90'
    UNION ALL SELECT 'Subjective', 'Q-9 Durusti / takmeel', 'Urdu Qawaid-o-Insha (PECTAA) p. 43-61', '7 ajza mein se 5 · qawaid 4 + zarb-ul-amsal 3', '5', '100'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: islamiyat
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 100, '3 hours', 20, 80,
       20, 20, 30, 20, 2, 4, 2, 10, 'PECTAA notification No. 1238, 06.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Baab 7 exam mein nahi. Mukhtasar aur tafseeli sawal sirf mashqon se. Ahadith ka tarjuma sirf baab 1 ki 15 muntakhab ahadith se.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9'
WHERE s.slug = 'islamiyat';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'islamiyat'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'Hissa-e-awwal' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6' AS chapters, 'Baab 1, 4, 5, 6 se 3-3 · baab 2, 3 se 4-4' AS attempt, '20' AS marks, '10' AS so
    UNION ALL SELECT 'Hissa-e-doam', 'Q-2 Mukhtasar sawalat', '1, 2', '9 mein se 6 karo · har baab se 4 + asma-ul-husna se 1', '12', '20'
    UNION ALL SELECT 'Hissa-e-doam', 'Q-3 Mukhtasar sawalat', '3, 4', '9 mein se 6 karo · ek baab se 4, doosre se 5', '12', '30'
    UNION ALL SELECT 'Hissa-e-doam', 'Q-4 Mukhtasar sawalat', '5, 6', '12 mein se 8 karo · har baab se 6', '16', '40'
    UNION ALL SELECT 'Hissa-e-soam', 'Q-5 Ahadith ka tarjuma', '1', '4 ahadith mein se 2 · har ek 5', '10', '50'
    UNION ALL SELECT 'Hissa-e-soam', 'Q-6 Shakhsiyat par mukhtasar note', '6', '4 mein se 2 · har ek 5 · ahl-e-bait/sahaba, sahabiyat, ulama, sufiya se 1-1', '10', '60'
    UNION ALL SELECT 'Hissa-e-soam', 'Q-7 Tafseeli sawalat', '1, 2, 3, 4, 5', '4 mein se 2 · har ek 10 · (i) baab 1 ya 4 · (ii) baab 2 · (iii) baab 3 · (iv) baab 5', '20', '70'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: mathematics
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 75, '2:30 hours (Objective 20 min + Subjective 2:10)', 15, 60,
       15, 15, 27, 18, 2, 5, 3, 8, 'PECTAA notification No. 1238, 06.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Unit 8 (Logic) exam mein nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9'
WHERE s.slug = 'mathematics';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'mathematics'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 9, 10, 11, 12, 13' AS chapters, 'Unit 3, 4, 6 se 2-2 · Unit 1, 2, 5, 7, 9, 10, 11, 12, 13 se 1-1' AS attempt, '15' AS marks, '10' AS so
    UNION ALL SELECT 'Part-I Short', 'Q-2 Short answers', '1, 2, 3, 4, 5', '9 mein se 6 karo · Unit 1, 2, 3, 4: 2-2 · Unit 5: 1', '12', '20'
    UNION ALL SELECT 'Part-I Short', 'Q-3 Short answers', '6, 7, 9', '9 mein se 6 karo · har unit se 3', '12', '30'
    UNION ALL SELECT 'Part-I Short', 'Q-4 Short answers', '10, 11, 12, 13', '9 mein se 6 karo · Unit 10, 11, 13: 2-2 · Unit 12: 3', '12', '40'
    UNION ALL SELECT 'Part-II Long', 'Q-5 to Q-7 Long', '1, 2, 3, 4, 5, 6', '3 mein se 2 karo, (a) 4 + (b) 4 · Q-5: 1 / 2 · Q-6: 3 / 4 · Q-7: 5 / 6', '16', '50'
    UNION ALL SELECT 'Part-III Long', 'Q-8, Q-9 Long', '7, 9, 10, 11, 12, 13', '2 mein se 1 karo, (a) 4 + (b) 4 · Q-8: 7 ya 10 / 9 · Q-9: 12 / 11 ya 13', '8', '60'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: physics
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 60, '2 hours (Objective 15 min + Subjective 1:45)', 12, 48,
       12, 12, 24, 15, 2, 3, 2, 9, 'PECTAA notification No. 1238, 06.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9'
WHERE s.slug = 'physics';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'physics'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 8, 9' AS chapters, 'Ch 3, 4, 6 se 2-2 · Ch 1, 2, 5, 7, 8, 9 se 1-1' AS attempt, '12' AS marks, '10' AS so
    UNION ALL SELECT 'Part-II Short', 'Q-2 Short answers', '1, 2, 3', '8 mein se 5 karo · Ch 1: 3 · Ch 2: 2 · Ch 3: 3', '10', '20'
    UNION ALL SELECT 'Part-II Short', 'Q-3 Short answers', '4, 5, 6', '8 mein se 5 karo · Ch 4: 3 · Ch 5: 3 · Ch 6: 2', '10', '30'
    UNION ALL SELECT 'Part-II Short', 'Q-4 Short answers', '7, 8, 9', '8 mein se 5 karo · Ch 7: 3 · Ch 8: 3 · Ch 9: 2', '10', '40'
    UNION ALL SELECT 'Part-III Detailed', 'Q-5 to Q-7 Detailed', '1, 2, 3, 4, 5, 6, 7, 8, 9', '3 mein se 2 karo, (a) 4 + (b) 5 alag chapters se · Q-5: 1-3 · Q-6: 4-6 · Q-7: 7-9', '18', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: chemistry
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 60, '2 hours (Objective 15 min + Subjective 1:45)', 12, 48,
       12, 12, 24, 15, 2, 3, 2, 9, 'PECTAA notification No. 1238, 06.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Chapter 12 aur 13 exam mein nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9'
WHERE s.slug = 'chemistry';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'chemistry'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11' AS chapters, 'Ch 1-10 se 1-1 · Ch 11 se 2' AS attempt, '12' AS marks, '10' AS so
    UNION ALL SELECT 'Part-II Short', 'Q-2 Short answers', '1, 2, 3, 4', '8 mein se 5 karo · Ch 1: 1 · 2: 2 · 3: 2 · 4: 3', '10', '20'
    UNION ALL SELECT 'Part-II Short', 'Q-3 Short answers', '5, 6, 7, 8', '8 mein se 5 karo · Ch 5: 3 · 6: 2 · 7: 1 · 8: 2', '10', '30'
    UNION ALL SELECT 'Part-II Short', 'Q-4 Short answers', '9, 10, 11', '8 mein se 5 karo · Ch 9: 3 · 10: 2 · 11: 3', '10', '40'
    UNION ALL SELECT 'Part-III Detailed', 'Q-5 to Q-7 Detailed', '1, 2, 3, 7, 8, 10', '3 mein se 2 karo, (a) 5 + (b) 4 · Q-5: 1 / 2 · Q-6: 3 / 7 · Q-7: 8 / 10', '18', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: biology
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 60, '2 hours (Objective 15 min + Subjective 1:45)', 12, 48,
       12, 12, 24, 15, 2, 3, 2, 9, 'PECTAA notification No. 1238, 06.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Chapter 11 (Biostatistics) exam mein nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9'
WHERE s.slug = 'biology';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'biology'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 8, 9, 10' AS chapters, 'Ch 1-8 se 1-1 · Ch 9, 10 se 2-2' AS attempt, '12' AS marks, '10' AS so
    UNION ALL SELECT 'Part-II Short', 'Q-2 Short answers', '1, 2, 3', '8 mein se 5 karo · Ch 1: 4 · Ch 2: 2 · Ch 3: 2', '10', '20'
    UNION ALL SELECT 'Part-II Short', 'Q-3 Short answers', '4, 5, 6, 10', '8 mein se 5 karo · har chapter se 2', '10', '30'
    UNION ALL SELECT 'Part-II Short', 'Q-4 Short answers', '7, 8, 9', '8 mein se 5 karo · Ch 7: 2 · Ch 8: 3 · Ch 9: 3', '10', '40'
    UNION ALL SELECT 'Part-III Long', 'Q-5 to Q-7 Detailed', '2, 3, 6, 7, 9, 10', '3 mein se 2 karo, (a) 5 + (b) 4 · Q-5: 2 / 3 · Q-6: 6 / 7 · Q-7: 9 / 10', '18', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);
