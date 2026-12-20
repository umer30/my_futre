-- Smart Syllabus (ALP) + official pairing schemes: 10th class, BISE Exam 2027.
-- Source: PECTAA notification 20.11.2026 (Annex-A), Academic Session 2026-27.
-- Import AFTER schema.sql, seed data (10th chapters) aur update-pairing-schemes.sql.
-- Safe to re-import (idempotent):
--  * smart_syllabus: CREATE TABLE IF NOT EXISTS; har subject ka data sirf tab
--    dalta hai jab us subject + session_year ka koi row pehle se na ho.
--  * pairing_schemes: INSERT IGNORE (UNIQUE class+subject+session_year) — admin
--    ki pehle se enter ki hui scheme overwrite nahi hoti; rows sirf tab dalti
--    hain jab us scheme ki koi row na ho.
-- MariaDB compatible: DATETIME, koi CAST AS JSON nahi.
-- Chapter numbers site ke DB ke mutabiq hain (Physics book 10-21 = yahan 1-12,
-- Chemistry book 14-26 = yahan 1-13); baqi subjects mein book jaise.
-- Tarjama-tul-Quran: kuch nahi nikala (note row); pairing scheme notification mein nahi.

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
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 20.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '4', '1', 'Poora unit exam mein nahi (p. 38-47).', '10'
    UNION ALL SELECT '7', '1', 'Poora unit (poem) exam mein nahi (p. 72-79).', '20'
    UNION ALL SELECT '10', '1', 'Poora unit exam mein nahi (p. 103-113).', '30'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'english'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: urdu
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 20.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Board paper mein musannifeen aur shuara ke taaruf ka koi sawal nahi aayega.', '10'
    UNION ALL SELECT '5', '1', 'Hissa-e-nasr: poora sabaq exam mein nahi (p. 28-33).', '20'
    UNION ALL SELECT '10', '1', 'Hissa-e-nasr: poora sabaq exam mein nahi (p. 74-81).', '30'
    UNION ALL SELECT '11', '1', 'Hissa-e-nasr: poora sabaq exam mein nahi (p. 83-99).', '40'
    UNION ALL SELECT '12', '1', 'Hissa-e-nasr: poora sabaq exam mein nahi (p. 101-106).', '50'
    UNION ALL SELECT '16', '1', 'Hissa-e-nazm: poori nazm exam mein nahi (p. 126-129).', '60'
    UNION ALL SELECT '20', '1', 'Hissa-e-ghazal: poori ghazal exam mein nahi (p. 146-149).', '70'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'urdu'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: pakistan-studies
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 20.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '4', '1', 'Poora bab exam mein nahi (p. 62-83).', '10'
    UNION ALL SELECT '7', '1', 'Poora bab exam mein nahi (p. 108-133).', '20'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'pakistan-studies'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: tarjuma-tul-quran
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 20.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Is subject mein kuch nahi nikala gaya: poori kitaab exam mein hai.', '10'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'tarjuma-tul-quran'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: computer-science
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 20.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Excluded topics se kisi section mein sawal nahi: unit summary, exercises, MCQs, short aur long questions.', '10'
    UNION ALL SELECT '1', '0', 'Process Scheduling Concepts (p. 7-9). Exercise: MCQ Q6 (p. 17); Short Q6, Long Q5 (p. 18).', '20'
    UNION ALL SELECT '2', '1', 'Poora unit exam mein nahi.', '30'
    UNION ALL SELECT '5', '0', 'Tools for Data Visualization (p. 81-82). Exercise: MCQs Q4, 6, 8; Short Q5, 8 (p. 86-87); Long Q2 (p. 87).', '40'
    UNION ALL SELECT '6', '0', 'Linear Regression (p. 95-96). Exercise: Short Q8 (p. 100).', '50'
    UNION ALL SELECT '8', '0', 'Ethical Business Practices & Digital Ethics (p. 118-121); Legal Framework & Compliance (p. 121-124). Exercise: MCQs Q2, 6, 7, 9 (p. 131); Short Q3, 4, 5 and Long Q2 (p. 132).', '60'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'computer-science'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: mathematics
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 20.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '1', '0', '1.3.3 Properties of complex conjugate (properties 1-4 with proofs), Examples 11-14 (p. 11-13); 1.4.1 Properties of modulus (properties 1-3 with proofs), Examples 15-16 (p. 14-16); 1.6 Simultaneous linear equations with complex coefficients, Example 21 (p. 19). Exercise 1.3: Q2, 3, 4; Exercise 1.4: Q2; Review Exercise 1: Q5, 8.', '10'
    UNION ALL SELECT '2', '0', '2.1.1(d) Solution of quadratic equation by graphs, Example 5 (p. 27-28); 2.2.3 Points of intersection of a linear and a quadratic function graphically, Example 8 (p. 31); Examples 12-13 (p. 35-36); 2.5 Quadratic inequalities in one unknown, Examples 16-17 (p. 39-41); 2.7 Applications of quadratic equation, Examples 19-21 (p. 43-45). Exercise 2.1: Q5; Exercise 2.2: Q3; Exercise 2.3: Q4, 8, 9; Exercise 2.5 and 2.7 complete.', '20'
    UNION ALL SELECT '3', '0', '3.4.2 Associative law and 3.4.3 Distributive laws of matrix multiplication (p. 62-64); Challenge (AB)^-1 = B^-1 A^-1 (p. 67); 3.7 Applications of matrices, Examples 12-13 (p. 75-77); 3.8 Role of mathematics in scientific theories (p. 77). Exercise 3.4: Q2 (ii, iii, v); Exercise 3.5: Q8; Exercise 3.6: Q3-9; Review Exercise 3: Q3 (iii, iv, v, viii), Q6, 7, 8.', '30'
    UNION ALL SELECT '4', '0', '4.5 Real life problems involving functions, Examples 15-16 (p. 92-93); 4.6 Real life problems involving absolute valued function, Examples 17-18 (p. 93). Exercise 4.3 complete; Review Exercise 4: Q9-11.', '40'
    UNION ALL SELECT '5', '0', '5.3 Type (ii) exponential, Type (iii) reciprocal and Type (iv) (x+a)(x+b)(x+c)(x+d) = k equations, Examples 11-13 (p. 103-106); 5.4 Real world problems, Examples 14-15 (p. 107-108). Exercise 5.4: Q1 (iv-xii); Exercise 5.5 complete; Review Exercise 5: Q1 (vii, viii), Q4 (iii-vii), Q5, 6, 7.', '50'
    UNION ALL SELECT '6', '0', '6.6 Translation by vector, Example 9 (p. 119-120); 6.7 Geometric problems involving vectors, Examples 10-13 (p. 120-122). Exercise 6.3 complete; Review Exercise 6: Q1 (vii), Q6-10.', '60'
    UNION ALL SELECT '7', '0', '7.3 Trigonometric problems in three dimensions, Examples 8-9 (p. 134-135); 7.5 Three figure bearing, Examples 12-14 (p. 138-139). Exercise 7.3: Q1-5; Exercise 7.4 complete; Review Exercise 7: Q1 (ix, x), Q4-7.', '70'
    UNION ALL SELECT '8', '0', '8.1.6 to 8.1.9 Theorems on congruent arcs, chords and central angles, Examples 8-11 (p. 151-152). Exercise 8.2 complete; Review Exercise 8: Q4-8.', '80'
    UNION ALL SELECT '9', '0', 'Exercise 9.1: Q4, 5, 9, 10 (p. 160); Exercise 9.2: Q4-7 (p. 165); Review Exercise 9: Q4-7 (p. 166-167).', '90'
    UNION ALL SELECT '10', '0', '10.1.4 Complete a circle without finding its centre when an arc is given (p. 170-171). Exercise 10.1: Q4, 7; Exercise 10.2: Q1-4; Review Exercise 10: Q5, 6.', '100'
    UNION ALL SELECT '11', '0', '11.1.1 Cumulative frequency polygon (ogive) and 11.1.2 Steps for construction of ogive (p. 178), Examples 2-3 (p. 179-181); Variance and standard deviation for grouped data, Example 11 (p. 191). Exercise 11.1: Q1, 2, 3, 5, 8, 9; Exercise 11.2: Q6, 7, 10, Q13 (ii, iii); Review Exercise 11: Q2, 4, 6, 9.', '110'
    UNION ALL SELECT '12', '0', '12.2(i) Addition law for non-mutually exclusive events, Examples 8, 10 (p. 205-207); 12.3 Multiplication law (independent, dependent events, conditional probability), Examples 11-13 (p. 208-209). Exercise 12.2: Q1, 2, 7, 9, 13, 14; Exercise 12.3 complete; Review Exercise 12: Q3-6.', '120'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'mathematics'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: physics
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 20.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Book mein chapter numbers 10-21 hain; yahan 1-12 (book chapter = yahan ka chapter + 9).', '10'
    UNION ALL SELECT '1', '0', 'Book ch 10. Topics: 10.2 Specific heat capacity (p. 7-9), 10.4 Evaporation (p. 10-12), 10.6 Superconductivity (p. 15-16). Exercise: MCQs 10.3, 10.4, 10.5; Short 10.4; CRQs 10.2, 10.3; Comprehensive 10.5; Numericals 10.5, 10.6.', '20'
    UNION ALL SELECT '2', '0', 'Book ch 11. Topics: 11.3 Heat transfer through radiation (p. 25-28). Exercise: MCQs 11.4, 11.5, 11.7; Short 11.1 (radiation part), 11.6, 11.7; CRQs 11.1, 11.2, 11.5; Comprehensive 11.2, 11.4.', '30'
    UNION ALL SELECT '3', '0', 'Book ch 12. Topics: 12.4 Properties of waves (p. 39-41), 12.5 Seismic and tsunami waves (p. 41-43). Exercise: MCQs 12.6, 12.7, 12.8; Short 12.7; CRQs 12.1, 12.4, 12.5; Comprehensive 12.4, 12.5; Numericals 12.5, 12.6.', '40'
    UNION ALL SELECT '4', '0', 'Book ch 13. Topics: 13.4 Reflection of sound (echo) (p. 53-54), Example 13.2 (p. 55), 13.5 Refraction and diffraction of sound (p. 55-56), 13.7 Acoustic protection of buildings (p. 59). Exercise: MCQs 13.2, 13.6; Short 13.2, 13.4; CRQs 13.3, 13.5, 13.6; Comprehensive 13.4, 13.5; Numericals 13.5, 13.6.', '50'
    UNION ALL SELECT '5', '0', 'Book ch 14. Topics: Refraction through prism (p. 69), Total internal reflection (p. 69-72), Example 14.3 (p. 72-73), 14.3 Optical fiber (p. 73-74), 14.5 Optical devices (p. 80-81), 14.7 Gravitational lens and acoustic lens (p. 83-84), 14.8 Dispersion of light by prism (p. 84-85). Exercise: MCQs 14.2, 14.3, 14.5, 14.6; Short 14.3; CRQs 14.2, 14.3, 14.4, 14.5; Comprehensive 14.2, 14.3, 14.4; Numericals 14.2, 14.5, 14.6.', '60'
    UNION ALL SELECT '6', '0', 'Book ch 15. Topics: 15.3 Applications of electrostatics (p. 93-95), 15.6 Conduction of electric charges (p. 98-99), 15.7 Accumulation of charges (p. 99-101). Exercise: MCQs 15.1, 15.2, 15.5; Short 15.3, 15.4, 15.6, 15.7; CRQs 15.3, 15.5; Comprehensive 15.4, 15.5; Numericals 15.5, 15.7.', '70'
    UNION ALL SELECT '7', '0', 'Book ch 16. Topics: 16.4 Combination of resistances (p. 113-114), Example 16.2 (p. 114-115), 16.7 Resistor colour codes (p. 117-119), 16.8 Common use of electricity (p. 119), 16.10 Household circuits and safety measures (p. 121-123). Exercise: MCQ 16.6; Short 16.5; CRQs 16.3, 16.4, 16.5; Comprehensive 16.4; Numericals 16.2, 16.3.', '80'
    UNION ALL SELECT '8', '0', 'Book ch 17. Topics: 17.4 Electric motor (p. 132-133), 17.5 Use of magnetic effects of current (p. 133-135). Exercise: MCQs 17.2, 17.3; Short 17.3, 17.5; CRQs 17.2, 17.3.', '90'
    UNION ALL SELECT '9', '0', 'Book ch 18. Topics: 18.2 A.C. generator (p. 143-144), 18.4 Deflection of electron beam in electric and magnetic fields (p. 146-147), 18.5 Waveform on oscilloscope (p. 147-148), 18.6 Scattering of light in the atmosphere (p. 149). Exercise: MCQs 18.2, 18.3; Short 18.2, 18.3, 18.4; CRQs 18.3; Comprehensive 18.3, 18.4, 18.5; Numericals 18.2, 18.5.', '100'
    UNION ALL SELECT '10', '0', 'Book ch 19. Topics: 19.2 Analog and digital electronics (p. 158-159), 19.3 Boolean logic (p. 159-160), 19.5 Applications of logic gates (p. 163-164). Exercise: MCQ 19.5; Short 19.5, 19.6, 19.7, 19.8, 19.9; CRQs 19.3, 19.4, 19.5; Comprehensive 19.3, 19.6.', '110'
    UNION ALL SELECT '11', '0', 'Book ch 20. Topics: 20.1 Atomic structure (p. 168-169), 20.2 Atomic nucleus (p. 169-170), Example 20.1 (p. 170), 20.3 Isotopes (p. 170-171), 20.5 Radioactive decay (p. 173-174), Example 20.2 (p. 174-175), 20.9 Effects and uses of nuclear radiation (p. 181-183). Exercise: MCQs 20.1, 20.2, 20.7, 20.8; Short 20.1, 20.2, 20.8; CRQs 20.1, 20.3, 20.4; Comprehensive 20.1, 20.3, 20.4; Numericals 20.1, 20.3, 20.4, 20.7.', '120'
    UNION ALL SELECT '12', '0', 'Book ch 21. Topics: 21.1 Sun and planetary data (p. 187-190). Exercise: MCQs 21.1, 21.2, 21.3, 21.5; Short 21.1, 21.2, 21.6, 21.7; CRQs 21.1, 21.2, 21.3; Comprehensive 21.1, 21.2, 21.3.', '130'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'physics'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: chemistry
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 20.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Book mein chapter numbers 14-26 hain; yahan 1-13 (book chapter = yahan ka chapter + 13).', '10'
    UNION ALL SELECT '1', '0', 'Book ch 14. Topics: 14.3 Heating and cooling curves (p. 4-6); 14.9 Importance of rates of diffusion of medicine in the human body (p. 12-13). Exercise: MCQ 2; SAQ 14.4; CRQ 14.4; DQ 14.3.', '20'
    UNION ALL SELECT '2', '0', 'Book ch 15. Topics: 15.6 Limiting reactant (p. 25-27); 15.7 Yield (p. 27-28); Examples 15.16, 15.17, 15.18. Exercise: MCQs 7, 8; SAQ 15.5; CRQs 15.1, 15.3; Quick Check 15.8, 15.9; Numericals 15.6, 15.7, 15.8.', '30'
    UNION ALL SELECT '3', '0', 'Book ch 16. Topics: 16.5 Oxidation-reduction reaction (p. 38-39); 16.8, 16.9 Electrolysis of aqueous metal halide solutions; 16.10 Electrolysis of molten lead (II) chloride; 16.11 Electrolysis of dilute sulphuric acid using inert electrodes; 16.12 Electrolysis of dilute copper sulphate solution (p. 41-45); 16.14 Corrosion (p. 47-48); 16.17 Order of reactivity of metals using voltage data (p. 52). Exercise: MCQs 2, 3, 4, 7, 9; CRQs 16.4, 16.8; DQs 16.5, 16.7; Quick Check 16.3, 16.6.', '40'
    UNION ALL SELECT '4', '0', 'Book ch 17. Topics: 17.2 Change in mass during a chemical reaction; 17.3 Change in temperature during a chemical reaction; 17.4 Factors affecting the rates of reaction; 17.5 Importance of chemical kinetics in food industries (p. 57-64). Exercise: MCQs 3, 5; SAQs 17.2, 17.4, 17.5, 17.7, 17.9, 17.10; CRQs 17.2, 17.4, 17.6, 17.7; DQs 17.1, 17.3, 17.4, 17.5; Quick Check 17.2, 17.3.', '50'
    UNION ALL SELECT '5', '0', 'Book ch 18. Topics: 18.5(b) Reactions of acids with insoluble base (p. 71-72); Activity 18.2 (p. 72). Exercise: MCQ 5; SAQs 18.2, 18.3, 18.4; DQ 18.4; Quick Check 18.2 (2).', '60'
    UNION ALL SELECT '6', '0', 'Book ch 19. Topics: 19.2 Sulphuric acid (p. 76-78); 19.5 Reactivity series of metals (p. 82); 19.6 Role of oxides of nitrogen in spreading air pollutants (p. 82-84). Exercise: MCQs 2, 6, 8; SAQs 19.3, 19.5, 19.6, 19.7; CRQs 19.2, 19.3, 19.4, 19.5; DQs 19.2, 19.5; Quick Check 19.2, 19.5, 19.6.', '70'
    UNION ALL SELECT '7', '0', 'Book ch 20. Topics: 20.5 Treatment of domestic water (p. 91-92); 20.7 Water scarcity in Pakistan (p. 94); 20.8 Elements essential in plant growth (p. 94-95). Exercise: MCQ 2; SAQs 20.5, 20.6; CRQs 20.2, 20.4; DQ 20.1; Quick Check 20.4.', '80'
    UNION ALL SELECT '8', '0', 'Book ch 21. Topics: 21.4 Isomerism (p. 105); 21.5 Functional groups (p. 106-107); 21.6 (4) Alcohol, (5) Carboxylic acid, (6) Esters (p. 111-112). Exercise: MCQs 4, 6, 7, 8; SAQs 21.4, 21.5, 21.7; CRQs 21.3, 21.4, 21.5; DQs 21.4, 21.5; Quick Check 21.4, 21.6.', '90'
    UNION ALL SELECT '9', '0', 'Book ch 22. Topics: 22.4 Sources of organic compounds (p. 120-121); 22.5 Refining of petroleum (p. 121-123). Exercise: MCQs 2, 6, 8; SAQ 22.2; DQs 22.2, 22.3.', '100'
    UNION ALL SELECT '10', '0', 'Book ch 23. Topics: 23.3 Applications of alcohols as fuels (p. 129-130); 23.4 Role of ethanol in industries (p. 130-131); 23.5 Impact of alcohols on daily life (p. 131). Exercise: MCQs 4, 5, 7, 8; SAQs 23.1, 23.2, 23.3; DQ 23.3; Quick Check 23.4.', '110'
    UNION ALL SELECT '11', '0', 'Book ch 24. Topics: 24.4 Industrial applications of carboxylic acid and esters (p. 137-138); 24.5 Carboxylic acid and esters in daily life (p. 138-139). Exercise: MCQs 4, 5, 8, 9; SAQs 24.4, 24.5, 24.6, 24.7; CRQs 24.2, 24.3, 24.4; DQs 24.2, 24.3, 24.5.', '120'
    UNION ALL SELECT '12', '0', 'Book ch 25. Topics: 25.5 Vitamins (p. 148-149); 25.7 Applications of biochemistry (p. 149-151). Exercise: MCQs 5, 6; SAQs 25.3, 25.6; CRQ 25.4; Quick Check 25.6.', '130'
    UNION ALL SELECT '13', '0', 'Book ch 26. Topics: 26.3 Plastics (p. 158); 26.4 Importance of polymers in the textile industry (p. 158-159); 26.5 Adverse effects of plastics (p. 159-160). Exercise: MCQs 5, 6; SAQs 26.3, 26.4; CRQs 26.1, 26.2; DQs 26.4, 26.5.', '140'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'chemistry'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: biology
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 20.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Deleted topics ke andar ke side boxes bhi deleted hain. Har chapter ke saare inquisitive questions bhi exam mein nahi.', '10'
    UNION ALL SELECT '1', '0', '1.1 Nutrition and its importance (p. 2); 1.3 Disorders of digestive system (p. 9-10). Exercise: Short 6; all inquisitive questions.', '20'
    UNION ALL SELECT '2', '0', 'Respiratory disorders and effect of smoking (p. 17-21). Exercise: MCQs 8-10; Short 6, 7, 8; Long 4; all inquisitive questions.', '30'
    UNION ALL SELECT '3', '0', 'Cardiovascular disorders (p. 33-36). Exercise: MCQ 9; Short 4; Long 4; all inquisitive questions.', '40'
    UNION ALL SELECT '4', '0', '4.3 Disorders of kidney (p. 43-45). Exercise: MCQs 8, 9, 10; Short 4, 5, 6, 7(v); Long 5, 6, 7; all inquisitive questions.', '50'
    UNION ALL SELECT '5', '0', 'Background information (p. 49); Table 5 (p. 61). Exercise: Short 1; all inquisitive questions.', '60'
    UNION ALL SELECT '6', '0', '6.2 Role of hormones in sexual development (p. 67-68). Exercise: MCQs 3, 4, 7; Short 7(i); Long 1, 2; all inquisitive questions.', '70'
    UNION ALL SELECT '7', '0', '7.1 Structure of chromosomes (p. 74-75). Exercise: MCQ 1; Short 8; Long 1; all inquisitive questions.', '80'
    UNION ALL SELECT '8', '0', '8.1 Introduction to biotechnology (p. 87-88); 8.4 Potential risks of biotechnology (p. 93). Exercise: MCQ 1; Short 1; Long 3, 6; all inquisitive questions.', '90'
    UNION ALL SELECT '9', '0', '9.2 Pathogens along with Table 9.1 (p. 100-101). Exercise: all inquisitive questions.', '100'
    UNION ALL SELECT '10', '0', '10.1 Darwin''s observation (p. 107-108); 10.3 Species and speciation (p. 110-111). Exercise: MCQs 2, 5; Short 2; Long 2; all inquisitive questions.', '110'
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
       19, 19, 8, 5, 2, 0, 0, 0, 'PECTAA notification 20.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Units 4, 7, 10 exam mein nahi. Review-I = Unit 4 ka, Review-II = Units 7 aur 10 ka review portion.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10'
WHERE s.slug = 'english';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'english'
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT 'Objective' AS section, 'Q-1 (a) Verb forms' AS label, 'Grammar & Composition 9-10' AS chapters, 'Sahi verb form chuno, bubble sheet' AS attempt, '5' AS marks, '10' AS so
    UNION ALL SELECT 'Objective', 'Q-1 (b) Correct spellings', '1, 2, 3, 5, 6, 8, 9', 'Units 1, 2, 3, 5 + Review-I: 2 · Units 6, 8, 9 + Review-II: 2', '4', '20'
    UNION ALL SELECT 'Objective', 'Q-1 (c) Word meanings', '1, 2, 3, 5, 6, 8, 9', 'Units 1, 2, 3, 5 + Review-I: 2 · Units 6, 8, 9 + Review-II: 3', '5', '30'
    UNION ALL SELECT 'Objective', 'Q-1 (d) Grammar', '1, 2, 3, 5, 6, 8, 9', 'Units + Grammar & Composition 9-10', '5', '40'
    UNION ALL SELECT 'Subjective', 'Q-2 Short answers', '1, 2, 3, 5, 6, 8, 9', '8 mein se 5 karo · Units 1, 2, 3, 5 + Review-I: 4 · Units 6, 8, 9 + Review-II: 4', '10', '50'
    UNION ALL SELECT 'Subjective', 'Q-3 Translation into Urdu / simple English', '1, 2, 3, 5, 6, 8, 9', '2 paragraphs mein se 1 · har group se 1', '8', '60'
    UNION ALL SELECT 'Subjective', 'Q-4 Poem summary OR stanza', '2, 9', 'Ek poem ka summary, doosri ka stanza · Unit 7 (Time) shamil nahi', '5', '70'
    UNION ALL SELECT 'Subjective', 'Q-5 Essay OR paragraph', 'Grammar & Composition 9-10', '3 topics mein se 1 · essay 150-200 ya paragraph 100-150 words', '15', '80'
    UNION ALL SELECT 'Subjective', 'Q-6 Indirect narration', 'Grammar & Composition 9-10', '8 mein se 5 sentences', '5', '90'
    UNION ALL SELECT 'Subjective', 'Q-7 Pairs of words', 'Grammar & Composition 9-10', '8 mein se 5 pairs apne sentences mein', '5', '100'
    UNION ALL SELECT 'Subjective', 'Q-8 Urdu to English translation', 'Grammar & Composition 9-10', 'English medium: is ki jagah 10 sentences ka paragraph', '8', '110'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: urdu
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 75, '2:30 hours (Objective 20 min + Subjective 2:10)', 15, 60,
       15, 15, 8, 5, 2, 0, 0, 0, 'PECTAA notification 20.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Asbaq 5, 10, 11, 12, 16, 20 exam mein nahi. Musannifeen aur shuara ke taaruf ka sawal nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10'
WHERE s.slug = 'urdu';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'urdu'
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT 'Objective' AS section, 'Q-1 MCQs (nisabi kitaab)' AS label, '3, 4, 6, 7, 8, 9, 1, 2, 13, 14, 15, 17, 18, 19' AS chapters, 'Nasr ke 6 asbaq: 5 se 1-1, kisi 1 se 2 · Nazm se 2 · Ghazal se 1' AS attempt, '10' AS marks, '10' AS so
    UNION ALL SELECT 'Objective', 'Q-1 MCQs (qawaid)', 'Urdu Qawaid-o-Insha', 'Zu-maani/mumasil alfaaz 1 · Talaffuz/aeraab 1 · Tashbeeh/isteara 1 · Sarf-o-nahw 2', '5', '20'
    UNION ALL SELECT 'Subjective', 'Q-2 Ashaar ki tashreeh', '1, 2, 13, 14, 15, 17, 18, 19', 'Nazm: 4 nazmon se 1-1 sher, 3 ki tashreeh · Ghazal: 3 ghazlon se 1-1 sher, 2 ki tashreeh', '10', '30'
    UNION ALL SELECT 'Subjective', 'Q-3 Paragraph ki tashreeh', '3, 4, 6, 7, 8, 9', 'Pehle 3 aur aakhri 3 asbaq se 1-1 paragraph, 1 ki tashreeh (musannif 1, sabaq 1, alfaaz 3, tashreeh 5)', '10', '40'
    UNION ALL SELECT 'Subjective', 'Q-4 Mukhtasar sawalat', '3, 4, 6, 7, 8, 9, 1, 2, 13, 14, 15, 17, 18, 19', '8 mein se 5 karo · Nasr 4 · Nazm 2 · Ghazal 2', '10', '50'
    UNION ALL SELECT 'Subjective', 'Q-5 Nasri sabaq ka khulasa', '3, 4, 6, 7, 8, 9', 'Pehle 3 aur aakhri 3 asbaq se 1-1, kisi 1 ka khulasa', '5', '60'
    UNION ALL SELECT 'Subjective', 'Q-6 Mazmoon naveesi', 'Urdu Qawaid-o-Insha', '3 unwanaat mein se 1 (p. 105-145)', '15', '70'
    UNION ALL SELECT 'Subjective', 'Q-7 Tafheem-e-ibarat', 'Urdu Qawaid-o-Insha', '1 ibarat, aakhir mein 5 sawalat (p. 147-156)', '10', '80'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: pakistan-studies
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 100, '3 hours', 20, 80,
       20, 20, 37, 25, 2, 5, 3, 10, 'PECTAA notification 20.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Bab 4 aur Bab 7 exam mein nahi. Short aur detailed sawal sirf kitaab ki mashqon se.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10'
WHERE s.slug = 'pakistan-studies';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'pakistan-studies'
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 5, 6, 8' AS chapters, 'Ch 1: 3 · Ch 2: 3 · Ch 3: 5 · Ch 5: 3 · Ch 6: 3 · Ch 8: 3' AS attempt, '20' AS marks, '10' AS so
    UNION ALL SELECT 'Part-II Short', 'Q-2 Short answers', '2, 6', '12 mein se 8 karo · Ch 2: 7 · Ch 6: 5', '16', '20'
    UNION ALL SELECT 'Part-II Short', 'Q-3 Short answers', '5, 8', '12 mein se 8 karo · Ch 5: 7 · Ch 8: 5', '16', '30'
    UNION ALL SELECT 'Part-II Short', 'Q-4 Short answers', '1, 3', '13 mein se 9 karo · Ch 1: 6 · Ch 3: 7', '18', '40'
    UNION ALL SELECT 'Part-III Detailed', 'Q-5 Detailed answers', '1, 2, 3, 5, 6, 8', '5 mein se 3 karo, har sawal 10 marks · (i) Ch 1 (ii) Ch 2 (iii) Ch 3 (iv) Ch 5 (v) Ch 6 ya Ch 8', '30', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: mathematics
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 75, '2:30 hours (Objective 20 min + Subjective 2:10)', 15, 60,
       15, 15, 27, 18, 2, 5, 3, 8, 'PECTAA notification 20.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10'
WHERE s.slug = 'mathematics';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'mathematics'
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT 'Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12' AS chapters, 'Ch 1-8 aur 10 se 1-1 · Ch 9, 11, 12 se 2-2' AS attempt, '15' AS marks, '10' AS so
    UNION ALL SELECT 'Part-I Short', 'Q-2 Short answers', '1, 2, 3, 4', '9 mein se 6 karo · Ch 1: 2 · Ch 2: 3 · Ch 3: 2 · Ch 4: 2', '12', '20'
    UNION ALL SELECT 'Part-I Short', 'Q-3 Short answers', '5, 6, 7, 8', '9 mein se 6 karo · Ch 5: 2 · Ch 6: 3 · Ch 7: 2 · Ch 8: 2', '12', '30'
    UNION ALL SELECT 'Part-I Short', 'Q-4 Short answers', '9, 10, 11, 12', '9 mein se 6 karo · Ch 9: 2 · Ch 10: 2 · Ch 11: 3 · Ch 12: 2', '12', '40'
    UNION ALL SELECT 'Part-II Long', 'Q-5 to Q-7 Long', '1, 2, 3, 4, 5, 7', '3 mein se 2 karo, har sawal (a) 4 + (b) 4 · Q-5: (a) Ch 1 (b) Ch 2 · Q-6: (a) Ch 3 (b) Ch 4 · Q-7: (a) Ch 5 (b) Ch 7', '16', '50'
    UNION ALL SELECT 'Part-III Long', 'Q-8 / Q-9 Long', '6, 8, 9, 10, 11, 12', '2 mein se 1 karo · Q-8: (a) Ch 6 (b) Ch 8 ya 11 · Q-9: (a) Ch 10 (b) Ch 9 ya 12', '8', '60'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: physics
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 60, '2 hours (Objective 15 min + Subjective 1:45)', 12, 48,
       12, 12, 24, 15, 2, 3, 2, 9, 'PECTAA notification 20.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Chapter numbers site ke mutabiq (1-12); book mein 10-21.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10'
WHERE s.slug = 'physics';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'physics'
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT 'Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12' AS chapters, 'Har chapter se 1 MCQ' AS attempt, '12' AS marks, '10' AS so
    UNION ALL SELECT 'Part-I Short', 'Q-2 Short answers', '1, 2, 3, 4', '8 mein se 5 karo · har chapter se 2 (book ch 10-13)', '10', '20'
    UNION ALL SELECT 'Part-I Short', 'Q-3 Short answers', '5, 6, 7, 8', '8 mein se 5 karo · har chapter se 2 (book ch 14-17)', '10', '30'
    UNION ALL SELECT 'Part-I Short', 'Q-4 Short answers', '9, 10, 11, 12', '8 mein se 5 karo · har chapter se 2 (book ch 18-21)', '10', '40'
    UNION ALL SELECT 'Part-II Detailed', 'Q-5 to Q-7 Detailed', '1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12', '3 mein se 2 karo · Q-5 Ch 1-4 · Q-6 Ch 5-8 · Q-7 Ch 9-12 · (a) 4 + (b) 5 marks, (a) aur (b) alag chapters se', '18', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: chemistry
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 60, '2 hours', 12, 48,
       12, 12, 24, 15, 2, 3, 2, 9, 'PECTAA notification 20.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Chapter numbers site ke mutabiq (1-13); book mein 14-26.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10'
WHERE s.slug = 'chemistry';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'chemistry'
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT 'Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 13' AS chapters, 'Ch 1-11 aur 13 se 1-1 MCQ (book ch 14-24 aur 26)' AS attempt, '12' AS marks, '10' AS so
    UNION ALL SELECT 'Part-I Short', 'Q-2 Short answers', '1, 2, 3, 4, 5', '8 mein se 5 karo · Ch 1: 2 · Ch 2: 1 · Ch 3: 1 · Ch 4: 2 · Ch 5: 2', '10', '20'
    UNION ALL SELECT 'Part-I Short', 'Q-3 Short answers', '6, 7, 8, 9', '8 mein se 5 karo · har chapter se 2', '10', '30'
    UNION ALL SELECT 'Part-I Short', 'Q-4 Short answers', '10, 11, 12, 13', '8 mein se 5 karo · har chapter se 2', '10', '40'
    UNION ALL SELECT 'Part-II Detailed', 'Q-5 to Q-7 Detailed', '1, 2, 7, 9, 10, 12', '3 mein se 2 karo · Q-5: (a) Ch 1 (b) Ch 2 · Q-6: (a) Ch 7 (b) Ch 9 · Q-7: (a) Ch 10 (b) Ch 12 · (a) 5 + (b) 4 marks', '18', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: biology
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 60, '2 hours', 12, 48,
       12, 12, 24, 15, 2, 3, 2, 9, 'PECTAA notification 20.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10'
WHERE s.slug = 'biology';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'biology'
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 8, 9, 10' AS chapters, 'Ch 4 aur Ch 10 se 2-2, baqi har chapter se 1' AS attempt, '12' AS marks, '10' AS so
    UNION ALL SELECT 'Part-II Short', 'Q-2 Short answers', '1, 2, 5', '8 mein se 5 karo · Ch 1: 2 · Ch 2: 4 · Ch 5: 2', '10', '20'
    UNION ALL SELECT 'Part-II Short', 'Q-3 Short answers', '3, 4, 6, 7', '8 mein se 5 karo · Ch 3: 2 · Ch 4: 3 · Ch 6: 1 · Ch 7: 2', '10', '30'
    UNION ALL SELECT 'Part-II Short', 'Q-4 Short answers', '8, 9, 10', '8 mein se 5 karo · Ch 8: 2 · Ch 9: 2 · Ch 10: 4', '10', '40'
    UNION ALL SELECT 'Part-III Detailed', 'Q-5 to Q-7 Detailed', '1, 3, 5, 6, 8, 9', '3 mein se 2 karo · Q-5: (a) Ch 1 (b) Ch 3 · Q-6: (a) Ch 6 (b) Ch 5 · Q-7: (a) Ch 9 (b) Ch 8 · (a) 5 + (b) 4 marks', '18', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: computer-science
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 50, '2 hours (MCQs 15 min + Subjective 1:45)', 10, 40,
       10, 10, 18, 12, 2, 3, 2, 8, 'PECTAA notification 20.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Unit 2 exam mein nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10'
WHERE s.slug = 'computer-science';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'computer-science'
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 3, 4, 5, 6, 7, 8' AS chapters, 'Ch 1, 4, 6, 8 se 1-1 · Ch 3, 5, 7 se 2-2' AS attempt, '10' AS marks, '10' AS so
    UNION ALL SELECT 'Part-II Short', 'Q-2 Short answers', '1, 3', '6 mein se 4 karo · Ch 1: 2 · Ch 3: 4', '8', '20'
    UNION ALL SELECT 'Part-II Short', 'Q-3 Short answers', '4, 5', '6 mein se 4 karo · Ch 4: 2 · Ch 5: 4', '8', '30'
    UNION ALL SELECT 'Part-II Short', 'Q-4 Short answers', '6, 7, 8', '6 mein se 4 karo · har chapter se 2', '8', '40'
    UNION ALL SELECT 'Part-III Detailed', 'Q-5 to Q-7 Detailed', '1, 4, 6, 8', '3 mein se 2 karo, har sawal 8 marks · Q-5 Ch 1 · Q-6 Ch 4 · Q-7 Ch 6 ya Ch 8', '16', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);
