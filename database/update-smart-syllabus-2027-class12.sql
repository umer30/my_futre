-- Smart Syllabus (ALP) + official pairing schemes: 2nd Year (Class 12), BISE Exam 2027.
-- Source: PECTAA notification No. PECTAA/C&C Unit/2026/1258, 14.11.2026 (Annex-A),
-- Academic Session 2026-27.
-- Import AFTER schema.sql, seed data (12th chapters), update-pairing-schemes.sql aur
-- update-smart-syllabus-2027.sql.
-- Safe to re-import (idempotent):
--  * smart_syllabus: har subject ka data sirf tab dalta hai jab us subject +
--    session_year ka koi row pehle se na ho.
--  * pairing_schemes: INSERT IGNORE (UNIQUE class+subject+session_year) — admin ki
--    pehle se enter ki hui scheme overwrite nahi hoti; rows sirf tab jab scheme khali ho.
-- Nayi book mein Physics 13-21, Chemistry 17-33, Biology 13-25 chapters hain; site par
-- ye 1 se shuru hote hain (Physics/Biology: book - 12, Chemistry: book - 16). Is file
-- mein chapter numbers site ke hain; detail text mein book ka chapter likha hai.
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
JOIN classes c ON c.id = s.class_id AND c.name = '12'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification No. 1258, 14.11.2026 (Annex-A): Smart Syllabus / ALP Grade-12, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', '13 mein se 8 units exam mein: 1, 4, 5, 7, 9, 10, 11, 13 (Novel).', '10'
    UNION ALL SELECT '2', '1', 'Unit 2 The Last Lesson: poora unit exam mein nahi (p. 8-16).', '20'
    UNION ALL SELECT '3', '1', 'Unit 3 On His Blindness (Poem): poora unit exam mein nahi (p. 17-22).', '30'
    UNION ALL SELECT '6', '1', 'Unit 6 The Fun They Had: poora unit exam mein nahi (p. 39-44).', '40'
    UNION ALL SELECT '8', '1', 'Unit 8 The Devoted Friend: poora unit exam mein nahi (p. 50-61).', '50'
    UNION ALL SELECT '12', '1', 'Unit 12 A Visit to the Swat Valley: poora unit exam mein nahi (p. 90-98).', '60'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'english'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: urdu
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '12'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification No. 1258, 14.11.2026 (Annex-A): Smart Syllabus / ALP Grade-12, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', '22 mein se 16 asbaq exam mein. Board paper mein musannifeen aur shuara ke taaruf ka koi sawal nahi aayega.', '10'
    UNION ALL SELECT '7', '1', 'Hissa-e-nasr: Mahshar, poora sabaq exam mein nahi (p. 48-56).', '20'
    UNION ALL SELECT '9', '1', 'Hissa-e-nasr: Sair doosre darwesh ki (Mir Amman Dehlvi), poora sabaq exam mein nahi (p. 64-69).', '30'
    UNION ALL SELECT '10', '1', 'Hissa-e-nasr: Bahadur Khan ki sarguzasht (Prof. Anwar Roman), poora sabaq exam mein nahi (p. 71-77).', '40'
    UNION ALL SELECT '11', '1', 'Hissa-e-nasr: Hakeem Ahsanullah Khan (Shams-ur-Rehman Farooqi), poora sabaq exam mein nahi (p. 79-86).', '50'
    UNION ALL SELECT '16', '1', 'Hissa-e-nazm: Nai nasl ka noha (Amjad Islam Amjad), poori nazm exam mein nahi (p. 111-113).', '60'
    UNION ALL SELECT '22', '1', 'Hissa-e-ghazal: Wohi khwab aankhon mein (Mohsin Ehsan), poori ghazal exam mein nahi (p. 137-139).', '70'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'urdu'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: pakistan-studies
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '12'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification No. 1258, 14.11.2026 (Annex-A): Smart Syllabus / ALP Grade-12, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', '6 mein se 4 abwab exam mein: 1, 2, 5, 6.', '10'
    UNION ALL SELECT '3', '1', 'Baab 3 Pakistan ka intezami nizam: poora baab exam mein nahi (p. 34-48).', '20'
    UNION ALL SELECT '4', '1', 'Baab 4 Pakistan ke wasail aur maashi taraqqi: poora baab exam mein nahi (p. 49-67).', '30'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'pakistan-studies'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: physics
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '12'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification No. 1258, 14.11.2026 (Annex-A): Smart Syllabus / ALP Grade-12, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Excluded topics aur exercise sawalon se paper ke kisi hisse mein sawal nahi. Nayi book mein chapters 13-21 hain; site par 1-9 (book 13 = site 1). CRQ = constructed response question.', '10'
    UNION ALL SELECT '1', '0', 'Book ch 13: 13.6 Stellar evolution (p. 9-11); Examples 13.3, 13.4, 13.5 (p. 12). Exercise: MCQs 13.7, 13.8; Short 13.7, 13.8; CRQs 13.3, 13.4; Comprehensive 13.4, 13.6; Numericals 13.5, 13.6.', '20'
    UNION ALL SELECT '2', '0', 'Book ch 14: 14.4 SHM and uniform circular motion (p. 22-25); 14.6 Graphical representation of SHM (p. 28); 14.11 Sharpness of resonance (p. 35-38); Example 14.3 (p. 25). Exercise: MCQ 14.8; Short 14.5, 14.7; CRQs 14.4, 14.5; Comprehensive 14.2; Numericals 14.1, 14.3, 14.4.', '30'
    UNION ALL SELECT '3', '0', 'Book ch 15: 15.4 Interference of microwaves (p. 45-46); 15.7 Newton''s rings (p. 50-51); 15.8 Diffraction grating (p. 51-52). Exercise: MCQs 15.2, 15.3, 15.7, 15.8; Short 15.6, 15.7, 15.8, 15.9; CRQ 15.4; Numericals 15.5, 15.6, 15.7.', '40'
    UNION ALL SELECT '4', '0', 'Book ch 16: 16.6 Combined capacitance of capacitors (p. 68-70); 16.9 Exponential decay of discharging capacitor through resistor (p. 75-77); Examples 16.5, 16.6, 16.7, 16.10. Exercise: MCQs 16.4, 16.8, 16.10; Short 16.6, 16.7; CRQs 16.4, 16.5; Comprehensive 16.3, 16.5; Numericals 16.6, 16.8, 16.9.', '50'
    UNION ALL SELECT '5', '0', 'Book ch 17: 17.10 AC through RC-series circuit (p. 95-96); 17.11 AC through RL-series circuit (p. 96-98); 17.12 Rectification (p. 98-101); Examples 17.1, 17.5. Exercise: MCQs 17.1, 17.3, 17.7, 17.8; Short 17.4, 17.6; CRQ 17.6; Comprehensive 17.3, 17.4; Numericals 17.1, 17.6.', '60'
    UNION ALL SELECT '6', '0', 'Book ch 18: 18.5 Wave particle duality (p. 118-119); 18.6 Electron microscope (p. 119); 18.7 Atomic spectra (p. 119-122). Exercise: MCQs 18.2, 18.4, 18.6, 18.8, 18.9; Short 18.8, 18.9, 18.10; CRQs 18.1, 18.3, 18.5, 18.9, 18.10; Comprehensive 18.3, 18.4; Numericals 18.2, 18.7, 18.8.', '70'
    UNION ALL SELECT '7', '0', 'Book ch 19: 19.3 Nuclear reactor (p. 134-136); 19.6 Radioactive tracers (p. 141-142); 19.7 Annihilation reactions (p. 142); Example 19.4 (p. 143). Exercise: MCQs 19.3, 19.4, 19.5, 19.9; Short 19.4, 19.5, 19.6; CRQs 19.1, 19.2, 19.6; Comprehensive 19.3, 19.5; Numericals 19.5, 19.6.', '80'
    UNION ALL SELECT '8', '0', 'Book ch 20: 20.4 Computed tomography scanning (CT-Scan) (p. 152-153); 20.5 Positron emission tomography scanning (PET-Scan) (p. 153-154). Exercise: MCQs 20.1, 20.2, 20.6, 20.9; Short 20.1, 20.6; CRQs 20.1, 20.4, 20.5, 20.6; Comprehensive 20.4, 20.5.', '90'
    UNION ALL SELECT '9', '0', 'Book ch 21: 21.6 Emission and absorption spectra from different stars (p. 161-162); 21.7 Cosmic redshift (p. 162); 21.10 Ocean currents and wind patterns (p. 165-166); 21.15 Satellite remote sensing (p. 169-170). Exercise: MCQs 21.6, 21.9, 21.10; Short 21.5, 21.7; CRQs 21.1, 21.3, 21.5, 21.6; Comprehensive 21.5, 21.6; Numericals 21.6, 21.7.', '100'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'physics'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: biology
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '12'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification No. 1258, 14.11.2026 (Annex-A): Smart Syllabus / ALP Grade-12, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Excluded topics aur exercise sawalon se paper ke kisi hisse mein sawal nahi. Har chapter ke saare Inquisitive Questions bhi exam mein nahi. Nayi book mein chapters 13-25 hain; site par 1-13 (book 13 = site 1).', '10'
    UNION ALL SELECT '1', '0', 'Book ch 13: 13.1.1 Basic mechanism of homeostasis (p. 1-2); 13.2.3 Nature of excretory products in relation to habitat (p. 7-8). Exercise: MCQs 6, 7, 8; Short 4 (aakhri do bullets); Long 1, 4.', '20'
    UNION ALL SELECT '2', '0', 'Book ch 14: 14.3 Disorders of urinary tract (p. 19-24). Exercise: MCQs 9, 10; Short 6, 7, 8 (ii, iii); Long 5, 6, 7.', '30'
    UNION ALL SELECT '3', '0', 'Book ch 15: Table: twelve pairs of cranial nerves (p. 43); Table: effects of autonomic nervous system (p. 45); 15.6 Receptors in human body (p. 45-48); 15.7 Effects of drugs on nervous coordination (p. 48-51); 15.8 Disorders of nervous system (p. 51-53); 15.9 Diagnostic tests for nervous disorders (p. 53-55). Exercise: MCQs 12-17; Short 1, 2, 7-11, 12 (aakhri bullet); Long 12-18.', '40'
    UNION ALL SELECT '4', '0', 'Book ch 16: 16.1.1 Chemical nature of hormones (p. 59-61); Box: artificially synthesized steroids (p. 70); 16.2.8 Other endocrine glands / tissues (p. 70-71); 16.3 Feedback mechanism in endocrine system (p. 71-72). Exercise: MCQ 5; Short 1, 2, 9 (aakhri bullet); Long 2, 7.', '50'
    UNION ALL SELECT '5', '0', 'Book ch 17: Sirf Inquisitive Questions (p. 84) exam mein nahi; baqi poora chapter exam mein.', '60'
    UNION ALL SELECT '6', '0', 'Book ch 18: 18.2.1 Limitations to the law of independent assortment (p. 90-91); 18.2.2 Inheritance and mathematical probabilities, box ke saath (p. 91-92); 18.5 Polygenic inheritance and epistasis (p. 98-102); 18.8.3 Sex limited and sex influenced traits (p. 112-113). Exercise: MCQs 9, 13; Short 1, 2, 12, 15 (iv, v), 16 (bullets 6, 9, 10); Long 4, 5, 11.', '70'
    UNION ALL SELECT '7', '0', 'Book ch 19: Difference between DNA replication in prokaryotes and eukaryotes; Stability and variability in DNA (p. 131); 19.7 Regulating gene expression (p. 142-144); Box: minor mutations in humans (p. 146); Box: possible ways to treat genetic diseases (p. 148); Tidbit (p. 152). Exercise: Short 7, 8 (repressor and activated proteins); Long 11, 12.', '80'
    UNION ALL SELECT '8', '0', 'Book ch 20: 20.4 Genetically modified organisms (GMO) (p. 164-167). Exercise: MCQ 10; Short 5.', '90'
    UNION ALL SELECT '9', '0', 'Book ch 21: 21.3.2 Cell mediated and antibody mediated immunity (p. 179-184). Exercise: MCQ 10; Short 7 (aakhri bullet); Long 6, 7.', '100'
    UNION ALL SELECT '10', '1', 'Book ch 22: Biostatistics: poora chapter exam mein nahi (p. 188-209).', '110'
    UNION ALL SELECT '11', '0', 'Book ch 23: 23.4 Monoclonal antibodies (p. 214-215). Exercise: MCQ 6; Short 5; Long 3.', '120'
    UNION ALL SELECT '12', '0', 'Book ch 24: 24.3 Evidences of evolution (p. 221-223). Exercise: MCQs 2, 3, 8; Short 2, 3, 8 (doosra bullet); Long 3, 4, 5, 6.', '130'
    UNION ALL SELECT '13', '0', 'Book ch 25: 25.1 Levels of ecological organization (p. 230-232); 25.4 Characteristics of population (p. 237-240); 25.6 Important ecosystems of Pakistan (p. 243-246). Exercise: MCQs 1, 5; Short 5, 6, 9, 10, 11, 12 (bullets 1, 3, 4); Long 4, 6, 7.', '140'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'biology'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: mathematics
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '12'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification No. 1258, 14.11.2026 (Annex-A): Smart Syllabus / ALP Grade-12, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Koi poora unit nahi nikala; sirf neeche diye examples, sections aur exercise sawal exam mein nahi.', '10'
    UNION ALL SELECT '1', '0', 'Example 3 (p. 3); Ex 1.1: Q1 (v), Q2 (p. 4); 1.4 (iii) Exponential function strictly increasing / decreasing (p. 7); Horizontal asymptote of exponential function, Examples 6, 7 (p. 8); 1.5.2 Graphs of hyperbolic functions (p. 10-12); Ex 1.2: Q1, 2, 3, 4, 6 (p. 14-15); 1.6.1 Graphical behaviour of logarithmic functions; Ex 1.3: Q1, 3, 5, 7, 8, 9 (p. 23-24); Example 20 (1.10) (p. 27-28); Ex 1.4: Q1 (iii, v), Q2 (v, vi) (p. 28); 1.11 Applications of exponential and logarithmic functions, Examples 21-27 (p. 28-32); Ex 1.5: Q4, 7, 8, 11, 12 (p. 33).', '20'
    UNION ALL SELECT '2', '0', 'Ex 2.3: Q2, 6 (p. 47-48); Ex 2.4: Q1 (iv), Q2 (iv, v), Q3, 5 (p. 55-56); Ex 2.5: Q2 (b), Q3 (ii), Q4 (i) (p. 59); Ex 2.6: Q2 (ii), Q3 (i, iii), Q5 (p. 64); Ex 2.7: Q1, 4, 5, 7 (p. 70).', '30'
    UNION ALL SELECT '3', '0', 'Examples 11, 12 (p. 75-76); Ex 3.1: Q3 (viii, ix, x, xii); Ex 3.2: Q1 (iii, v, viii), Q2 (v, ix, xi, xiii, xiv) (p. 84); 3.4 Integration by parts, Examples 35, 38, 39 (p. 86-89); Ex 3.3: Q11, 15, 16, 20, 23 (p. 90); Ex 3.4: Q4, 5, 6, 9, 12-15 (p. 94); 3.6 Definite integral, Examples 49-56 (p. 98-101); Ex 3.5: Q1 (vi, vii, ix), Q3, Q6 (iii), Q7, 10, 12, 14, Q15 (i, iv), Q16 (iv) (p. 101-103); Ex 3.6: Q2, Q3 (iii, iv), Q11-15 (p. 114-115); Ex 3.7: Q1, 2, 7, 10, 11, 12 (p. 121-123).', '40'
    UNION ALL SELECT '4', '0', 'Ex 4.1: Q1 (v), Q2-6 (4.2.4 Flow of electricity in series circuits) (p. 128-129); 4.5 Applications of first-order differential equations, Examples 8-12 (p. 138-142); Ex 4.3: Q5-10 (p. 143).', '50'
    UNION ALL SELECT '5', '0', 'Ex 5.1: Q4, 5, 7 (vi), 8, 11 (p. 158); Ex 5.2: Q6, 7, 9 (p. 162); Ex 5.3: Q11, 12 (p. 166).', '60'
    UNION ALL SELECT '6', '0', '6.1 Circle, Examples 8, 9 (p. 175-176); Ex 6.1: Q4, 8, 10, 12 (p. 177); 6.2 Tangent and normal, Example 14 (p. 183-184); Ex 6.2: Q5, 6 (p. 187); Ex 6.3: Q5, 6, 7 (p. 192-193); Ex 6.4: Q5, 6, 7, 11, 12, 13 (p. 202-203); Ex 6.5: Q3, 6, 9, 11, 12, 14, 18, 19, 20 (p. 215-216); Ex 6.6: Q6-11 (p. 221-222).', '70'
    UNION ALL SELECT '7', '0', 'Exercise 7: Q1-5 (p. 235).', '80'
    UNION ALL SELECT '8', '0', 'Ex 8.2: Q1 (i, iii), Q2 (ii, iii), Q3 (iv, v) (p. 248-249); Ex 8.3: Q1, 2, 7, 8 (p. 253); Exercise 8.4 complete (p. 258).', '90'
    UNION ALL SELECT '9', '0', '9.1 Graphs of inverse trigonometric functions, Figures 9.1-9.15 (p. 259-269); Ex 9.2: Q11, 12, 13, 17, 18, 20, 21 (p. 277-278).', '100'
    UNION ALL SELECT '10', '0', 'Ex 10.1: Q14, 19-24 (p. 283); Ex 10.2: Q1-5 (p. 288).', '110'
    UNION ALL SELECT '11', '0', 'Exercise 11.3 complete (p. 297-298).', '120'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'mathematics'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: computer-science
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '12'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification No. 1258, 14.11.2026 (Annex-A): Smart Syllabus / ALP Grade-12, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Excluded topics se unit summary, content-based sawal, exercise, MCQ, short ya long kisi hisse mein sawal nahi.', '10'
    UNION ALL SELECT '1', '0', 'Home network setup and configuration, Wi-Fi security and router configuration, network diagnostic tools and commands (p. 11-13); Network load balancing (p. 14); Usability and security tradeoffs (p. 16).', '20'
    UNION ALL SELECT '2', '0', 'Applying predicate logic to real-world problems (p. 28-29); Logic-based reasoning and inference (p. 29). Exercise: Long Q8 (p. 32).', '30'
    UNION ALL SELECT '3', '0', 'Polymorphism (p. 39-41). Exercise: MCQs 5, 7 (p. 43); Short 9, 10; Long 5, 7 (p. 44).', '40'
    UNION ALL SELECT '4', '0', 'GUI development with Tkinter (p. 45-52). Exercise: MCQs 1-9 (p. 58); Short 1-8; Long 1-7 (p. 59).', '50'
    UNION ALL SELECT '5', '1', 'Code Testing and Debugging: poora unit exam mein nahi.', '60'
    UNION ALL SELECT '6', '0', 'Validation and model improvement (p. 82-83); Predictive modeling and causality (p. 83-84); Machine learning tools and platforms (p. 84-85). Exercise: MCQ 10 (p. 87); Short 9, 10; Long 7, 8 (p. 88).', '70'
    UNION ALL SELECT '7', '0', 'Data visualization for hypothesis testing (p. 96-99). Exercise: MCQs 8-10 (p. 101); Short 8-10; Long 5-8.', '80'
    UNION ALL SELECT '8', '0', 'Ethical and cultural implications of AI systems (p. 108-111). Exercise: MCQs 5, 6 (p. 116); Short 5, 6; Long 7 (p. 117).', '90'
    UNION ALL SELECT '9', '0', 'Digital collaboration and equity in computing (p. 124-127); Ethical, legal and environmental impacts of computing (p. 131-133). Exercise: MCQs 7-10 (p. 135); Short 8, 9; Long 7, 8 (p. 136).', '100'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'computer-science'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: chemistry
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '12'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification No. 1258, 14.11.2026 (Annex-A): Smart Syllabus / ALP Grade-12, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Excluded topics aur exercise sawalon se paper ke kisi hisse mein sawal nahi. Nayi book mein chapters 17-33 hain; site par 1-17 (book 17 = site 1). MCQs Roman numbers aur SAQs huroof book ke exercise ke mutabiq.', '10'
    UNION ALL SELECT '1', '0', 'Book ch 17: 17.5 Solubility of group 2 sulphates and hydroxides (p. 7-8); 17.6 Complex ion formation (p. 8-9); 17.8 Uses of group 2 compounds (p. 10-11); Quick Check 17.3, 17.4. Exercise: MCQs viii, ix, x; SAQs b, f, h; CRQ c; DQ 6.', '20'
    UNION ALL SELECT '2', '0', 'Book ch 18: 18.9 Stereoisomerism in transition metal complexes (p. 28-29); 18.10 Redox reaction of transition metals (p. 30-31); Quick Check 18.7, 18.8. Exercise: MCQ ix; SAQs g, j, k; CRQs a, b; DQs 7, 8.', '30'
    UNION ALL SELECT '3', '0', 'Book ch 19: 19.8 Mechanisms of chemical reactions (p. 46-47); 19.9 Isomerism (p. 47-51); 19.10 Stereochemistry in drug development (p. 52); Quick Check 19.6 (c), 19.7. Exercise: MCQs iii, v, vi, vii, viii, ix; SAQs a, f, g, h, i; CRQs b, c, d; DQs 5, 6, 7.', '40'
    UNION ALL SELECT '4', '0', 'Book ch 20: 20.3 Comparison of reactivity of benzene with alkanes and alkenes (p. 60); 20.6 Other reactions of benzene (p. 65-67); Quick Check 20.7. Exercise: CRQs a, b (MCQs, SAQs aur DQs mein se kuch nahi nikala).', '50'
    UNION ALL SELECT '5', '0', 'Book ch 21: 21.4 Examples of reactions of halogenoalkanes (p. 78-79); 21.5 Halogenoarenes (p. 80); Quick Check 21.3, 21.4. Exercise: MCQ ix; SAQs g, h, i; CRQ e; DQ 6.', '60'
    UNION ALL SELECT '6', '0', 'Book ch 22: 22.2 Acidity of alcohols and phenols (p. 86-87); 22.6.2 Reactions of aromatic ring in phenols (p. 92-93); Quick Check 22.2, 22.5. Exercise: MCQs vii, viii; SAQs b, c (ii), f; CRQs a, d; DQs 4, 7.', '70'
    UNION ALL SELECT '7', '0', 'Book ch 23: 23.3 Oxidation of aldehydes and ketones (p. 102-103); 23.8 Acyl chlorides (p. 110); 23.9 Hydrolysis of acyl, alkyl and aryl chlorides (p. 110-111); Quick Check 23.3 (b, c), 23.5. Exercise: MCQs ii, x; SAQs c, g; CRQ c; DQ 9.', '80'
    UNION ALL SELECT '8', '0', 'Book ch 24: 24.3.2 Distinction between primary and secondary amines (p. 119); 24.3.3 Reactions of phenylamines (p. 119-121); 24.4 Alkanenitriles (p. 122); 24.5 Amides (p. 122-124); Quick Check 24.4. Exercise: MCQs iv, v, vi, vii, viii; SAQs c, d, f, h, k; CRQs a, b, c; DQ 7.', '90'
    UNION ALL SELECT '9', '0', 'Book ch 25: 25.2 Retrosynthesis and synthesis of some compounds (p. 132-133); 25.3 Synthesis of pharmaceutical products (p. 134-136); 25.4 Use of AI in drug designing (p. 137); Quick Check 25.2, 25.3. Exercise: MCQ vii; SAQs h, j; CRQ b; DQs 4, 5, 6.', '100'
    UNION ALL SELECT '10', '0', 'Book ch 26: 26.2 Nylon (p. 145-146); 26.3 Identification of polymer type, repeat unit and monomers (p. 147-148); 26.5 Challenge of non-degradable polymers (p. 150-151); 26.6 Polymers in artificial organs (p. 151-152); Quick Check 26.1, 26.2. Exercise: MCQs iv, v, vi, ix, x; SAQs a, d, f, h, i, j; CRQ b; DQ 6.', '110'
    UNION ALL SELECT '11', '0', 'Book ch 27: 27.1.1 Nutritional importance of carbohydrates (p. 158); 27.2.2 Biological functions of proteins (p. 161-162); 27.3 Enzymes as biocatalysts (p. 162-164); 27.4.4 Nutritional and biological importance of lipids (p. 166); 27.5 Nucleic acids (p. 167-169); 27.6 Minerals (p. 169-170); Quick Check 27.1 (c), 27.2 (d, e), 27.3, 27.4 (b), 27.5. Exercise: MCQs iv, v, ix, x; SAQs g, h, i, j, k, l; CRQs d, e; DQ 7.', '120'
    UNION ALL SELECT '12', '0', 'Book ch 28: 28.4 Gas chromatography (p. 176-178); Quick Check 28.2. Exercise: MCQs vii, viii, ix, x; SAQs f, g, h; CRQ b; DQ 6.', '130'
    UNION ALL SELECT '13', '0', 'Book ch 29: 29.1 Index of hydrogen deficiency (p. 182-183); 29.2 Atomic spectrum (p. 184); 29.6 Mass spectrometry (p. 190-194); Quick Check 29.1, 29.4. Exercise: MCQs v, vi, vii, viii; SAQs a, d; CRQ a; DQs 5, 6.', '140'
    UNION ALL SELECT '14', '0', 'Book ch 30: 30.7 13C NMR spectroscopy (p. 209); Quick Check 30.6, 30.7. Exercise: MCQs vii, viii, ix, x; SAQs c, f; DQ 6.', '150'
    UNION ALL SELECT '15', '0', 'Book ch 31: 31.2 Toxicity and recycling in material science (p. 216-218); 31.7 Energy density and specific energy (p. 223-224); 31.8 Solar energy and photovoltaic cell (p. 224-225). Exercise: MCQs v, vi, viii; SAQs a, b, d, g, h; CRQ d; DQ 7.', '160'
    UNION ALL SELECT '16', '0', 'Book ch 32: 32.1 Therapeutic index and therapeutic windows (p. 228-229); 32.3.2 Opiates and opioid receptors (p. 230); 32.4 Challenges in treating viral infections (p. 231); 32.8 Effect of climate change on crops (p. 234-235); 32.9 Genetic engineering (p. 235); 32.13 Applications of industrial chemistry; 32.14 Safety measures and precautions (p. 238); Quick Check 32.1, 32.2 (c), 32.3. Exercise: MCQs i, iii, vi, x; SAQs a, c, d, f, j; CRQs a, c; DQs 5, 6, 8.', '170'
    UNION ALL SELECT '17', '0', 'Book ch 33: 33.4 Water pollution due to human activities (p. 249-250); 33.5 Effect of water pollution on the environment (p. 250-251); 33.7 Protection and conservation of water resources (p. 253-254); 33.8 Rules and regulations regarding water pollution (p. 254); Quick Check 33.4, 33.5. Exercise: SAQs g, i, j; CRQs c, d; DQ 7.', '180'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'chemistry'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Pairing scheme: english
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 100, '3 hours (Objective 30 min + Subjective 2:30)', 20, 80,
       20, 20, 24, 15, 2, 0, 0, 0, 'PECTAA notification No. 1258, 14.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Units 2, 3, 6, 8, 12 exam mein nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '12'
WHERE s.slug = 'english';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'english'
JOIN classes c ON c.id = s.class_id AND c.name = '12'
JOIN (
    SELECT 'Objective' AS section, 'Q-1 Synonyms' AS label, '1, 4, 5' AS chapters, '4 synonyms' AS attempt, '4' AS marks, '10' AS so
    UNION ALL SELECT 'Objective', 'Q-1 Synonyms', '7, 9, 10, 11', '3 synonyms', '3', '20'
    UNION ALL SELECT 'Objective', 'Q-1 Antonyms (Novel)', '13', '3 antonyms', '3', '30'
    UNION ALL SELECT 'Objective', 'Q-1 Prepositions', '1, 4, 5, 7, 9, 10, 11, 13', '5 MCQs', '5', '40'
    UNION ALL SELECT 'Objective', 'Q-1 Correct sentences', '1, 4, 5, 7, 9, 10, 11, 13', '5 MCQs (parts of speech)', '5', '50'
    UNION ALL SELECT 'Subjective', 'Q-2 Short answers', '1, 4, 5', '8 mein se 5 karo', '10', '60'
    UNION ALL SELECT 'Subjective', 'Q-3 Short answers', '7, 9, 10, 11', '8 mein se 5 karo', '10', '70'
    UNION ALL SELECT 'Subjective', 'Q-4 Short answers (Novel)', '13', '8 mein se 5 karo', '10', '80'
    UNION ALL SELECT 'Subjective', 'Q-5 Critical appreciation', '7, 10', 'Poem ki critical appreciation', '10', '90'
    UNION ALL SELECT 'Subjective', 'Q-6 Essay', 'English Grammar and Composition 11-12', '4 topics mein se 1 (3 kitaab se, 1 unseen)', '15', '100'
    UNION ALL SELECT 'Subjective', 'Q-7 Idioms / phrasal verbs', 'English Grammar and Composition 11-12', '8 mein se 5 sentences mein (6 idioms + 2 unseen phrasal verbs)', '10', '110'
    UNION ALL SELECT 'Subjective', 'Q-8 Translation into English', 'Unseen', 'Urdu paragraph ka English tarjuma · English medium / foreign: is ki jagah paragraph', '15', '120'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: urdu
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 100, '3 hours (Objective 20 min + Subjective 2:40)', 20, 80,
       20, 20, 0, 0, 0, 0, 0, 0, 'PECTAA notification No. 1258, 14.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Asbaq 7, 9, 10, 11, 16, 22 exam mein nahi. Musannifeen aur shuara ke taaruf ka sawal nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '12'
WHERE s.slug = 'urdu';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'urdu'
JOIN classes c ON c.id = s.class_id AND c.name = '12'
JOIN (
    SELECT 'Objective' AS section, 'Q-1 MCQs (nisabi kitaab)' AS label, '3, 4, 5, 6, 8, 12' AS chapters, 'Hissa-e-nasr se 5 · har sabaq se zyada se zyada 1' AS attempt, '5' AS marks, '10' AS so
    UNION ALL SELECT 'Objective', 'Q-1 MCQs (qawaid)', 'Urdu Qawaid-o-Insha (PECTAA)', 'Mutabiqat / huroof ka durust istemal 5 · Rumooz-e-auqaf 5 · Imdadi afaal 5', '15', '20'
    UNION ALL SELECT 'Subjective', 'Q-2 (a) Nazm ki tashreeh', '1, 2, 13, 14, 15, 17', '2 nazmon ke ajza mein se 1 · unwan 1, shair 1, tashreeh 8', '10', '30'
    UNION ALL SELECT 'Subjective', 'Q-2 (b) Ghazal ki tashreeh', '18, 19, 20, 21', '2 ghazlon ke ajza (3-3 ashaar) mein se 1 · shair 1, tashreeh 3+3+3', '10', '40'
    UNION ALL SELECT 'Subjective', 'Q-3 Paragraph ki tashreeh', '3, 4, 5, 6, 8, 12', '2 paragraphs mein se 1 · musannif 1, sabaq 1, siaq-o-sabaq 3, tashreeh 10', '15', '50'
    UNION ALL SELECT 'Subjective', 'Q-4 Nasri sabaq ka khulasa', '3, 4, 5, 6, 8, 12', '2 asbaq mein se 1 · musannif 1, khulasa 9', '10', '60'
    UNION ALL SELECT 'Subjective', 'Q-5 Nazm ka khulasa / markazi khayal', '1, 2, 13, 14, 15, 17', '2 nazmon mein se 1 · shair 1, khulasa 4', '5', '70'
    UNION ALL SELECT 'Subjective', 'Q-6 Mazmoon nawesi', 'Urdu Qawaid-o-Insha (PECTAA) p. 146-192', '3 unwanat mein se 1 par mazmoon', '20', '80'
    UNION ALL SELECT 'Subjective', 'Q-7 Khat / aap beeti', 'Urdu Qawaid-o-Insha (PECTAA)', 'Khat ya aap beeti mein se ek', '10', '90'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: pakistan-studies
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 50, '2 hours', 10, 40,
       10, 10, 18, 12, 2, 3, 2, 8, 'PECTAA notification No. 1258, 14.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Baab 3 aur 4 exam mein nahi. Mukhtasar sawal sirf mashqon se.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '12'
WHERE s.slug = 'pakistan-studies';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'pakistan-studies'
JOIN classes c ON c.id = s.class_id AND c.name = '12'
JOIN (
    SELECT 'Hissa-e-awwal' AS section, 'Q-1 MCQs' AS label, '1, 2, 5, 6' AS chapters, 'Baab 1, 2 se 2-2 · baab 5, 6 se 3-3' AS attempt, '10' AS marks, '10' AS so
    UNION ALL SELECT 'Hissa-e-awwal', 'Q-2 Mukhtasar sawal', '1, 2', '9 mein se 6 karo · baab 1: 4 · baab 2: 5', '12', '20'
    UNION ALL SELECT 'Hissa-e-awwal', 'Q-3 Mukhtasar sawal', '5, 6', '9 mein se 6 karo · baab 5: 6 · baab 6: 3', '12', '30'
    UNION ALL SELECT 'Hissa-e-doam', 'Q-4 to Q-6 Mufassal sawal', '1, 2, 5, 6', '3 mein se 2 karo, har sawal 8 · Q-4: baab 1 ya 5 · Q-5: baab 2 · Q-6: baab 6', '16', '40'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: physics
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 85, '3 hours (Objective 20 min + Subjective 2:40)', 17, 68,
       17, 17, 33, 22, 2, 5, 3, 8, 'PECTAA notification No. 1258, 14.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Book chapters 13-21 = site chapters 1-9.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '12'
WHERE s.slug = 'physics';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'physics'
JOIN classes c ON c.id = s.class_id AND c.name = '12'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 8, 9' AS chapters, 'Ch 1-8 (book 13-20) se 2-2 · Ch 9 (book 21) se 1' AS attempt, '17' AS marks, '10' AS so
    UNION ALL SELECT 'Part-II Short', 'Q-2 Short answers', '1, 2, 3', '12 mein se 8 karo · har chapter se 4', '16', '20'
    UNION ALL SELECT 'Part-II Short', 'Q-3 Short answers', '4, 5, 6', '12 mein se 8 karo · har chapter se 4', '16', '30'
    UNION ALL SELECT 'Part-II Short', 'Q-4 Short answers', '7, 8, 9', '9 mein se 6 karo · har chapter se 3', '12', '40'
    UNION ALL SELECT 'Part-III Detailed', 'Q-5 to Q-9 Detailed', '1, 2, 3, 4, 5, 6, 7, 8, 9', '5 mein se 3 karo, (a) long 5 + (b) numerical 3 · Q-5: 1, 2 · Q-6: 3, 4 · Q-7: 5 · Q-8: 6, 7 · Q-9: 8, 9', '24', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: biology
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 85, '3 hours (Objective 20 min + Subjective 2:40)', 17, 68,
       17, 17, 33, 22, 2, 5, 3, 8, 'PECTAA notification No. 1258, 14.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Book chapters 13-25 = site chapters 1-13. Chapter 10 (Biostatistics) exam mein nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '12'
WHERE s.slug = 'biology';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'biology'
JOIN classes c ON c.id = s.class_id AND c.name = '12'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 8, 9, 11, 12, 13' AS chapters, 'Ch 3, 6, 7, 8, 13 se 2-2 · Ch 1, 2, 4, 5, 9, 11, 12 se 1-1' AS attempt, '17' AS marks, '10' AS so
    UNION ALL SELECT 'Part-II Short', 'Q-2 Short answers', '1, 2, 7, 8', '12 mein se 8 karo · har chapter se 3', '16', '20'
    UNION ALL SELECT 'Part-II Short', 'Q-3 Short answers', '3, 4, 5, 6, 12', '12 mein se 8 karo · Ch 3, 4, 5, 12: 2-2 · Ch 6: 4', '16', '30'
    UNION ALL SELECT 'Part-II Short', 'Q-4 Short answers', '9, 11, 13', '9 mein se 6 karo · har chapter se 3', '12', '40'
    UNION ALL SELECT 'Part-III Detailed', 'Q-5 to Q-9 Detailed', '1, 2, 3, 4, 5, 7, 8, 9, 12, 13', '5 mein se 3 karo, (a) 4 + (b) 4 · Q-5: 1 / 13 · Q-6: 2 / 12 · Q-7: 3 / 9 · Q-8: 4 / 8 · Q-9: 5 / 7', '24', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: mathematics
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 100, '3 hours (Objective 30 min + Subjective 2:30)', 20, 80,
       20, 20, 37, 25, 2, 5, 3, 10, 'PECTAA notification No. 1258, 14.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '12'
WHERE s.slug = 'mathematics';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'mathematics'
JOIN classes c ON c.id = s.class_id AND c.name = '12'
JOIN (
    SELECT 'Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11' AS chapters, 'Unit 2, 3 se 3-3 · Unit 1, 5, 6, 7, 10 se 2-2 · Unit 4, 8, 9, 11 se 1-1' AS attempt, '20' AS marks, '10' AS so
    UNION ALL SELECT 'Part-I Short', 'Q-2 Short answers', '1, 2, 4, 7', '12 mein se 8 karo · Unit 1: 2 · 2: 5 · 4: 3 · 7: 2', '16', '20'
    UNION ALL SELECT 'Part-I Short', 'Q-3 Short answers', '3, 5, 6', '12 mein se 8 karo · Unit 3: 5 · 5: 3 · 6: 4', '16', '30'
    UNION ALL SELECT 'Part-I Short', 'Q-4 Short answers', '8, 9, 10, 11', '13 mein se 9 karo · Unit 8: 3 · 9: 3 · 10: 3 · 11: 4', '18', '40'
    UNION ALL SELECT 'Part-II Detailed', 'Q-5 to Q-9 Detailed', '1, 2, 3, 4, 5, 6, 7, 8, 9, 10', '5 mein se 3 karo, (a) 5 + (b) 5 · Q-5: 1 / 9 ya 10 · Q-6: 2 / 4 · Q-7: 2 / 5 · Q-8: 3 / 7 · Q-9: 6 / 8', '30', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: computer-science
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 75, '2:30 hours (Objective 20 min + Subjective 2:10)', 15, 60,
       15, 15, 27, 18, 2, 5, 3, 8, 'PECTAA notification No. 1258, 14.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Unit 5 exam mein nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '12'
WHERE s.slug = 'computer-science';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'computer-science'
JOIN classes c ON c.id = s.class_id AND c.name = '12'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 6, 7, 8, 9' AS chapters, 'Ch 2: 3 · Ch 1, 3, 4, 6, 7: 2-2 · Ch 8, 9: 1-1' AS attempt, '15' AS marks, '10' AS so
    UNION ALL SELECT 'Part-II Short', 'Q-2 Short answers', '1, 2, 6', '9 mein se 6 karo · Ch 1: 3 · Ch 2: 4 · Ch 6: 2', '12', '20'
    UNION ALL SELECT 'Part-II Short', 'Q-3 Short answers', '3, 4', '9 mein se 6 karo · Ch 3: 3 · Ch 4: 6', '12', '30'
    UNION ALL SELECT 'Part-II Short', 'Q-4 Short answers', '7, 8, 9', '9 mein se 6 karo · Ch 7: 4 · Ch 8: 2 · Ch 9: 3', '12', '40'
    UNION ALL SELECT 'Part-III Detailed', 'Q-5 to Q-9 Detailed', '1, 3, 6, 8, 9', '5 mein se 3 karo, har sawal 8 marks · Q-5 Ch 1 · Q-6 Ch 3 · Q-7 Ch 6 · Q-8 Ch 8 · Q-9 Ch 9', '24', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: chemistry
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 85, '3 hours (Objective 20 min + Subjective 2:40)', 17, 68,
       17, 17, 33, 22, 2, 5, 3, 8, 'PECTAA notification No. 1258, 14.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Book chapters 17-33 = site chapters 1-17.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '12'
WHERE s.slug = 'chemistry';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'chemistry'
JOIN classes c ON c.id = s.class_id AND c.name = '12'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17' AS chapters, 'Har chapter se 1 (book 17-33)' AS attempt, '17' AS marks, '10' AS so
    UNION ALL SELECT 'Part-II Short', 'Q-2 Short answers', '1, 2, 3, 4, 8, 9', '12 mein se 8 karo · Ch 1: 1 · 2: 1 · 3: 3 · 4: 2 · 8: 3 · 9: 2', '16', '20'
    UNION ALL SELECT 'Part-II Short', 'Q-3 Short answers', '5, 6, 7, 11, 12, 13', '12 mein se 8 karo · Ch 5: 1 · 6: 1 · 7: 2 · 11: 2 · 12: 3 · 13: 3', '16', '30'
    UNION ALL SELECT 'Part-II Short', 'Q-4 Short answers', '10, 14, 15, 16, 17', '9 mein se 6 karo · Ch 10: 1 · Ch 14, 15, 16, 17: 2-2', '12', '40'
    UNION ALL SELECT 'Part-III Detailed', 'Q-5 to Q-9 Detailed', '1, 2, 4, 5, 6, 7, 10, 15, 16, 17', '5 mein se 3 karo, (a) 4 + (b) 4 · Q-5: 1 / 5 · Q-6: 2 / 10 · Q-7: 4 / 15 · Q-8: 6 / 16 · Q-9: 7 / 17', '24', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);
