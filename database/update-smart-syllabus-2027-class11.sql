-- Smart Syllabus (ALP) + official pairing schemes: 1st Year (Class 11), BISE Exam 2027.
-- Source: PECTAA notification No. PECTAA/C&C Unit/2026/1239, 06.11.2026 (Annex-A),
-- Academic Session 2026-27.
-- Import AFTER schema.sql, seed data (11th chapters), update-pairing-schemes.sql aur
-- update-smart-syllabus-2027.sql.
-- Safe to re-import (idempotent):
--  * smart_syllabus: har subject ka data sirf tab dalta hai jab us subject +
--    session_year ka koi row pehle se na ho.
--  * pairing_schemes: INSERT IGNORE (UNIQUE class+subject+session_year) — admin ki
--    pehle se enter ki hui scheme overwrite nahi hoti; rows sirf tab jab scheme khali ho.
--  * English Unit 9 aur 12 ke titles naye book ke mutabiq (dobara chalne par wahi).
-- Chapter numbers site ke DB aur book dono mein same hain. Islamiyat: smart syllabus
-- (site ke asbaq par map); pairing scheme abwab-wise hai, is liye yahan nahi.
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

-- English-11: naye book ke unit titles
UPDATE chapters ch
JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'english'
JOIN classes c ON c.id = s.class_id AND c.name = '11'
SET ch.title_en = 'Freedom (Poem)'
WHERE ch.number = 9 AND ch.title_en = 'To Peace (Poem)';
UPDATE chapters ch
JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'english'
JOIN classes c ON c.id = s.class_id AND c.name = '11'
SET ch.title_en = 'The Impact of AI on Society, Human Relationships, and Ethics'
WHERE ch.number = 12 AND ch.title_en = 'Artificial Intelligence';

-- Smart syllabus: urdu
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '11'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 06.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Board paper mein musannifeen aur shuara ke taaruf ka koi sawal nahi aayega. 22 mein se 18 asbaq exam mein.', '10'
    UNION ALL SELECT '7', '1', 'Hissa-e-nasr: Charpai (Rasheed Ahmad Siddiqui), poora sabaq exam mein nahi (p. 44-49).', '20'
    UNION ALL SELECT '12', '1', 'Hissa-e-nasr: Pakistani zabanein aur un ka baahmi rishta (Dr. Mumtaz Mangloori), poora sabaq exam mein nahi (p. 90-96).', '30'
    UNION ALL SELECT '17', '1', 'Hissa-e-nazm: Syed Muhammad Jafri ki nazm, poori exam mein nahi (p. 116-119).', '40'
    UNION ALL SELECT '18', '1', 'Hissa-e-ghazal: Mir Taqi Mir ki ghazal, poori exam mein nahi (p. 121-125).', '50'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'urdu'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: english
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '11'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 06.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '4', '1', 'Unit 4 Team Moon: poora unit exam mein nahi (p. 42-55).', '10'
    UNION ALL SELECT '7', '1', 'Unit 7 What You Do is What You Are: poora unit exam mein nahi (p. 82-94).', '20'
    UNION ALL SELECT '9', '1', 'Unit 9 Freedom (Poem): poora unit exam mein nahi (p. 105-113).', '30'
    UNION ALL SELECT '12', '1', 'Unit 12 The Impact of AI on Society, Human Relationships, and Ethics: poora unit exam mein nahi (p. 131-138).', '40'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'english'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: mathematics
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '11'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 06.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Unit 5 (Partial Fractions) aur Unit 9 (Division of Polynomials) poore exam mein hain: kuch nahi nikala.', '10'
    UNION ALL SELECT '1', '0', '1.4.1 Polar form of a complex number, operations in polar form, Examples 12-16 (p. 15-18); 1.5 Complex numbers in the real world, Examples 17-18 (p. 19-20). Exercise 1.5: Q2-22 (p. 20-21).', '20'
    UNION ALL SELECT '2', '0', '2.5 Real life applications, Examples 12-13 (p. 31-32). Exercise 2.2: Q4, 5 (p. 33).', '30'
    UNION ALL SELECT '3', '0', '3.5 Real world problems of quadratic equations and inequalities, Examples 9-10 (p. 41-42). Exercise 3.2: Q2-7 (p. 43).', '40'
    UNION ALL SELECT '4', '0', '4.6 Elementary row operations (p. 61); 4.7 Echelon and reduced echelon form, Examples 8-10 (p. 62-64); 4.8 Non-homogeneous linear equations, Example 11 (p. 64-67); 4.9 Homogeneous linear equations, Examples 14-15 (p. 71-74); 4.10 Applications of matrices in real world, Examples 16-17 (p. 74-76). Exercise 4.3: Q1, 2, 5-11 (p. 76-77).', '50'
    UNION ALL SELECT '6', '0', 'Exercise 6.2: Q20-23 (p. 94); 6.3: Q6 (p. 95); 6.4: Q17-19 (p. 99); 6.5: Q7-10, 14 (p. 102); 6.6: Q7, 8 (p. 104); 6.7: Q6 (p. 105); 6.8 Arithmetico-geometric progression, Examples 19-21 (p. 106-109) aur Exercise 6.8 complete; Exercise 6.9: Q13-18 (p. 114); 6.11 Real life problems involving sequences and series, Examples 27-31 (p. 117-120) aur Exercise 6.11 complete.', '60'
    UNION ALL SELECT '7', '0', 'Exercise 7.2: Q6, 9, 11 (p. 129); Exercise 7.3: Q9-11 (p. 132); Exercise 7.4: Q4, 5, 6, 17, 18 (p. 138-139).', '70'
    UNION ALL SELECT '8', '1', 'Poora unit exam mein nahi.', '80'
    UNION ALL SELECT '10', '0', '10.6 Triple angle identities (p. 192-193). Exercise 10.3: Q2 (viii, ix, x, xii), Q5 (p. 194-195); Exercise 10.4: Q6-10 (p. 199).', '90'
    UNION ALL SELECT '11', '0', '11.4.1 Graph of trigonometric functions; 11.4.2-11.4.4 Graphs of y = sin x, cos x, tan x (p. 205-210). Exercise 11.2 complete (p. 211).', '100'
    UNION ALL SELECT '12', '0', '12.4 Application of transcendental functions to limits and continuity on real world problems, Examples 14-17 (p. 234-235). Exercise 12.3 complete (p. 235-236).', '110'
    UNION ALL SELECT '13', '0', '13.7 Applications of differentiation, Examples 12-15 (p. 255-256). Exercise 13.3 complete (p. 256-257).', '120'
    UNION ALL SELECT '14', '0', 'Exercise 14.1: Q9, 10 (p. 266); Exercise 14.2: Q7, 8, 12 (p. 274); 14.4 Scalar triple product, Examples 23-31 (p. 283-288); Exercise 14.4 complete (p. 289-290).', '130'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'mathematics'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: physics
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '11'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 06.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Excluded topics aur exercise sawalon se paper ke kisi hisse mein sawal nahi. CRQ = constructed response question.', '10'
    UNION ALL SELECT '1', '0', '1.1 Physical quantities and their units; 1.2 International system of units (p. 2-5). Exercise: MCQs 1.2, 1.3, 1.4, 1.14, 1.16; Short 1.1, 1.3, 1.4, 1.5; CRQs 1.1, 1.3, 1.5-1.9, 1.11; Comprehensive 1.3 (part b); Numericals 1.1, 1.2, 1.8.', '20'
    UNION ALL SELECT '2', '0', '2.1 Scalars, 2.2 Vectors (p. 20-21); sirf graphical method se equations of motion ki derivation (p. 25-28); 2.10 Elastic collision in two dimensions, 2.11 Inelastic collision in two dimensions, 2.12 Rocket propulsion (p. 41-44); Examples 2.1, 2.4. Exercise: MCQ 2.8; Short 2.7; CRQs 2.3, 2.4; Comprehensive 2.3, 2.7, 2.8 (sirf inelastic collision in 2D); Numericals 2.4, 2.10, 2.11, 2.12.', '30'
    UNION ALL SELECT '3', '0', 'Applications of centripetal force (p. 55-56); Flywheel; The Gyroscope (p. 64-65); Example 3.2 (p. 54). Exercise: MCQs 3.6, 3.8, 3.9; Short 3.3, 3.6, 3.8; CRQs 3.2, 3.5, 3.6, 3.8; Numericals 3.3, 3.5, 3.10.', '40'
    UNION ALL SELECT '4', '0', '4.1 Work done by a constant force (p. 69-70); 4.5 Energy (K.E.) (p. 74-75); Examples 4.3, 4.5. Exercise: MCQs 4.2, 4.4, 4.8, 4.9; Short 4.2, 4.5, 4.8, 4.9; CRQs 4.2, 4.3, 4.5, 4.7; Comprehensive 4.1, 4.2 (part i); Numericals 4.2, 4.7, 4.8, 4.10.', '50'
    UNION ALL SELECT '5', '0', '5.1 Classification of solids (p. 88-89); 5.4 Determination of Young''s modulus of a wire (p. 91-92); 5.10 Increase in flow velocity (p. 101); 5.15 Real fluids are viscous fluids; 5.16 Superfluids (p. 107-108). Exercise: MCQs 5.3, 5.9, 5.12; Short 5.5, 5.6, 5.10; CRQs 5.2, 5.5, 5.6; Comprehensive 5.1, 5.4; Numericals 5.3, 5.5, 5.6.', '60'
    UNION ALL SELECT '6', '0', '6.1 Assumptions of the kinetic theory of gases (p. 113-117); 6.6 Heat engine (p. 122); Example 6.1. Exercise: MCQs 6.3, 6.4, 6.7, 6.8, 6.10; Short 6.1, 6.2, 6.9, 6.10, 6.11; CRQs 6.4, 6.5; Comprehensive 6.1, 6.2; Numericals 6.1, 6.2, 6.7, 6.8.', '70'
    UNION ALL SELECT '7', '0', '7.1 Waves (p. 132-134); 7.4 Stationary waves and their formation (p. 139-140); Tuning musical instruments (p. 153); Examples 7.6, 7.9. Exercise: MCQs 7.1, 7.3, 7.4, 7.9; Short 7.4, 7.5; CRQs 7.1, 7.3; Numericals 7.1, 7.2, 7.4, 7.5.', '80'
    UNION ALL SELECT '8', '0', '8.2 Types of polarization (p. 169); Optical activity (p. 173-174); Space-time distortion / tidal forces (p. 179); Examples 8.5, 8.6. Exercise: MCQs 8.5, 8.8, 8.9, 8.10; Short 8.4, 8.5; CRQs 8.4, 8.6; Comprehensive 8.1 (sirf polarization classify karna), 8.8; Numericals 8.1, 8.5, 8.9.', '90'
    UNION ALL SELECT '9', '0', 'Electric field lines (p. 189-191); Applications of Gauss''s law (p. 194); 9.7 Motion of charged particles in a uniform electric field; 9.8 Path of a charged particle; 9.9 Shielding from external electric field (p. 198-201); 9.19 Use of a galvanometer (p. 214-215); Examples 9.9, 9.11. Exercise: MCQs 9.3, 9.6, 9.10; Short 9.3, 9.8, 9.9; CRQs 9.1, 9.2, 9.3; Numericals 9.3, 9.4, 9.7, 9.9.', '100'
    UNION ALL SELECT '10', '0', '10.3 Magnetic flux linkage (p. 227); 10.5 Velocity selector (p. 229-230); 10.7 Lenz''s law (p. 233-235); Examples 10.2, 10.4, 10.5, 10.7. Exercise: MCQs 10.2, 10.3, 10.10; Short 10.1, 10.4-10.7; CRQs 10.2, 10.3, 10.8; Comprehensive 10.3 (sirf Lenz''s law), 10.5; Numericals 10.7, 10.8, 10.9, 10.11, 10.12.', '110'
    UNION ALL SELECT '11', '0', '11.5 Space-time in relativity (p. 249-251). Exercise: MCQ 11.1; Short 11.1, 11.4, 11.8; CRQs 11.1, 11.2; Comprehensive 11.3; Numericals 11.7, 11.8.', '120'
    UNION ALL SELECT '12', '0', '12.8 Conservation laws; 12.10 Most of the matter in the observable universe is plasma; 12.11 Theories about the forces between the masses of particles; 12.12 The standard model (p. 267-269). Exercise: MCQs 12.2, 12.4, 12.5, 12.9, 12.15, 12.16, 12.17; Short 12.2, 12.3, 12.7, 12.11, 12.13, 12.14; CRQs 12.2, 12.4; Numerical 12.6.', '130'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'physics'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: computer-science
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '11'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 06.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Excluded topics aur exercise sawalon se paper ke kisi hisse mein sawal nahi. Unit 4 (Computational Structures) aur Unit 8 (Online Research and Digital Literacy) poore exam mein hain.', '10'
    UNION ALL SELECT '1', '0', '1.5 Graphical representation of software systems (p. 9-13). Exercise: MCQ 7 (p. 18); Short 5, 6; Long 1, 3, 4 (p. 19).', '20'
    UNION ALL SELECT '2', '0', '2.8 Object-oriented programming in Python; 2.9 Advanced Python concepts; 2.10 Testing and debugging in Python (p. 35-38). Exercise: MCQ 6 (p. 39); Short 5, 8; Long 1 (a, c) (p. 40).', '30'
    UNION ALL SELECT '3', '0', '3.3.3 Complexity classes (P, NP, NP-hard, NP-complete) (p. 45-46). Exercise: MCQs 2-4 (p. 54); Long 1 (p. 55).', '40'
    UNION ALL SELECT '5', '0', '5.3 Building statistical models (p. 74-79); 5.4.1.5 Boxplots (p. 82). Exercise: MCQs 1, 4, 5, 7, 8 (p. 84-85); Short 1, 2; Long 1, 2 (p. 85).', '50'
    UNION ALL SELECT '6', '0', '6.4 Introduction to blockchain technology; 6.5 Applications and implications of blockchain (p. 92-97). Exercise: MCQs 3, 5, 8 (p. 99); Short 1, 2; Long 4 (p. 100).', '60'
    UNION ALL SELECT '7', '0', '7.3 The digital divide and its impacts (p. 106-108). Exercise: MCQ 5 (p. 113); Short 3; Long 2 (p. 114).', '70'
    UNION ALL SELECT '9', '0', '9.5 Financial concepts for business (p. 133-135). Exercise: MCQ 8; Short 7 (p. 140).', '80'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'computer-science'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: biology
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '11'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 06.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Excluded topics aur exercise sawalon se paper ke kisi hisse mein sawal nahi. Har chapter ke saare Inquisitive Questions bhi exam mein nahi.', '10'
    UNION ALL SELECT '1', '0', 'How are Archaea unique? (p. 2-3); 1.2 Taxonomic hierarchy (p. 5-7); 1.5 Classification of vertebrates (p. 19-25); 1.6 Classification of viruses (p. 25-26); 1.7 Biodiversity (p. 27-29); 1.8 Species and speciation (p. 29-30). Exercise: MCQs 1-2, 5-10; Long 1-2, 6-11.', '20'
    UNION ALL SELECT '2', '0', '2.3 Motility in bacteria (p. 37); 2.5 Bacteria: ecology and diversity (p. 39-41); 2.6 Importance of bacteria (p. 41-42). Exercise: MCQs 4, 6, 8; Short 11-14; Long 2, 5, 6.', '30'
    UNION ALL SELECT '3', '0', '3.1 Cells, the basic unit of life; 3.2 Cell theory; 3.3 Microscopy (p. 48-54); Techniques to study the structure of plasma membrane (p. 58-59); Difference between eukaryotic and prokaryotic cells (p. 76-77). Exercise: Short 1, 2.', '40'
    UNION ALL SELECT '4', '0', '4.1 Biological molecules; 4.2 Types of bonds in biology; 4.3 Condensation and hydrolysis (p. 92-95); Figure 4.38 aur side box (p. 118); Figure 4.43 sirf NAD ka structure (p. 121). Exercise: Short 1; Long 1, 2.', '50'
    UNION ALL SELECT '5', '0', '5.4 Factors affecting the rate of enzyme action (p. 131-133). Exercise: MCQ 6; Short 7; Long 5-8.', '60'
    UNION ALL SELECT '6', '0', 'ATP, the energy currency of cells (p. 141); Role of photosynthetic pigments, chlorophylls, accessory pigments (p. 144-145); Other organic molecules as fuel for cellular respiration (p. 161); 6.3 Photorespiration (p. 161-164). Exercise: Short 7, 10; Long 1, 13-16.', '70'
    UNION ALL SELECT '7', '1', 'Poora unit (saare MCQs, short, long aur inquisitive sawal) exam mein nahi (p. 167-176).', '80'
    UNION ALL SELECT '8', '0', '8.1 Nutrition in plants (p. 177-180); 8.3 Support in plants; 8.4 Water potential (p. 182-184); Plant growth regulators (p. 192-194). Exercise: MCQ 10; Short 1-3.', '90'
    UNION ALL SELECT '9', '0', 'Storage and metabolic role of the liver (p. 212). Exercise: MCQ 10.', '100'
    UNION ALL SELECT '10', '0', 'Properties of the respiratory surface (p. 216); 10.2 Transport of gases (p. 221-223); Otitis media (p. 226). Exercise: MCQs 6, 7; Short 1, 6; Long 2, 3.', '110'
    UNION ALL SELECT '11', '0', '11.2 Blood vessels (p. 238-242); 11.4 Cardiovascular disorders (p. 246-249). Exercise: MCQ 1; Short 1, 5, 7, 8, 10; Long 4, 5, 9-13.', '120'
    UNION ALL SELECT '12', '0', 'Bone development (p. 257-258); boxes (p. 264-265); 12.2 Disorders of skeletal system (p. 266-270); Difference between tetany and tetanus aur boxes (p. 277). Exercise: Short 8, 9 aur Q15 ke do hisse (rheumatoid arthritis / osteoarthritis, tetany / tetanus); Long 3, 4, 11, 12.', '130'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'biology'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: chemistry
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '11'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 06.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Excluded topics aur exercise sawalon se paper ke kisi hisse mein sawal nahi. MCQs Roman numbers (I, II...) aur SAQs huroof (a, b...) book ke exercise ke mutabiq.', '10'
    UNION ALL SELECT '1', '0', '1.1 Historical background; 1.2 Modern periodic table, main features (p. 2-3); 1.4 Blocks aur 1.5 Families in periodic table (p. 4-5). Exercise: MCQs I, II; SAQs c, g.', '20'
    UNION ALL SELECT '2', '0', '2.3.1 Atomic spectra (p. 24); 2.7 Electronic configuration and the periodic table; 2.8 Electronic configuration of ions and free radicals; 2.9 Electronic configuration and formation of semiconductors (p. 35-39). Exercise: SAQs f, g, i; DQ 5.', '30'
    UNION ALL SELECT '3', '0', '3.1 Types of bonding; 3.2 Electronegativity and type of bond; 3.3 Intermolecular forces; 3.4 Bond energy and bond length; 3.5 Comparison among ionic, covalent, metallic bonds and intermolecular forces (p. 44-51). Exercise: MCQs I, II, III, VII, XII; SAQs a, b, i, k, l, m, n, o, p.', '40'
    UNION ALL SELECT '4', '0', '4.7 Limiting and excess reactant (p. 81-85); 4.9 Importance of stoichiometry in production and dosage of medicine (p. 87). Exercise: SAQ g (p. 89); DQ 3; Numerical 6.', '50'
    UNION ALL SELECT '5', '0', '5.10 Energetics of phase changes; 5.11 Solids (p. 104-105). Exercise: MCQ IV; SAQs d, j; Numericals 8, 9.', '60'
    UNION ALL SELECT '6', '0', '6.11 Entropy; 6.12 The free energy change (p. 129-136). Exercise: MCQs IV, XI, XII; SAQs c, j; Numericals 9, 10.', '70'
    UNION ALL SELECT '7', '0', '7.5 Determination of rate constant; 7.6 Reaction mechanism (p. 154-158). Exercise: MCQs VII, VIII, IX, XIII; SAQs c, f, g, h, k, l, m, n, o; DQs 4, 6; Numericals 7, 8.', '80'
    UNION ALL SELECT '8', '0', '8.3 Macroscopic and microscopic events; 8.4 Dynamic equilibrium between two physical states; 8.5 Conditions for equilibrium (p. 166-167); 8.9 Relationships between equilibrium constants (p. 172-175); 8.16 Industrial applications of chemical equilibrium (p. 179-181). Exercise: MCQs II, IV, VII; SAQs e, h, i; DQs 8-9.', '90'
    UNION ALL SELECT '9', '0', '9.1 Bronsted-Lowry concept; 9.2 Lewis concept of acids and bases (p. 186-188); 9.9 Salt hydrolysis; 9.10 Acid-base indicators (p. 200-204). Exercise: MCQs I, IV, V, VI, VII, IX; SAQs c, d, e, f, k; DQs 3-4, 7.', '100'
    UNION ALL SELECT '10', '0', '10.8-10.10 Electrolysis: mass deposited, amount produced, Avogadro''s constant (p. 216-219); 10.16-10.20 Applications of E values, variation with ion concentration, Nernst equation, activity series, feasibility of redox reactions (p. 224-230); 10.22 Winkler method, BOD and DO (p. 231-232). Exercise: MCQs I, II, VIII-XI; SAQs g, h, i, j; DQs 3-4; Numericals 7-9.', '110'
    UNION ALL SELECT '11', '0', '11.9 Conjugated dienes; 11.10 Isomerism; 11.11 Organic redox reactions (p. 257-261). Exercise: MCQs I, X; SAQs a, f, h, j, l; DQ 6.', '120'
    UNION ALL SELECT '12', '0', '12.12 Role of sulfur in organic synthesis; 12.13 Sulfuric acid (p. 275-280). Exercise: MCQs IX-XII; SAQs i, l, m, n, o, p; DQs 5-6.', '130'
    UNION ALL SELECT '13', '0', '13.6-13.10 Thermal stability of hydrogen halides, halide ions as reducing agents, halides with silver ion and ammonia, halides with conc. sulfuric acid, chlorine with cold and hot NaOH (p. 288-293). Exercise: MCQs III, IV, V, VII, IX, X; SAQs k, m, n, o; DQs 3, 5.', '140'
    UNION ALL SELECT '14', '0', '14.8-14.16 Air quality, health risks, monitoring, data, strategies to reduce air pollution, laws, economic/social/political issues (p. 306-311). Exercise: MCQs III, IV, VIII, XI; SAQs d, e, h, i, k, l, m; DQ 6.', '150'
    UNION ALL SELECT '15', '1', 'Poora chapter exam mein nahi.', '160'
    UNION ALL SELECT '16', '1', 'Poora chapter exam mein nahi.', '170'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'chemistry'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Smart syllabus: islamiyat
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '11'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 06.11.2026 (Annex-A): Smart Syllabus / ALP, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Book ke 7 abwab hain, site par asbaq alag chapters hain. Baab 1: muntakhab ahadith No. 3, 5, 8 aur 12 exam mein nahi. Islamiyat ki pairing scheme (50 marks, 2 ghante) abwab ke hisaab se hai; site par abhi estimated.', '10'
    UNION ALL SELECT '18', '1', 'Baab 4: poora sabaq exam mein nahi.', '20'
    UNION ALL SELECT '20', '1', 'Baab 5: poora sabaq exam mein nahi.', '30'
    UNION ALL SELECT '24', '0', 'Baab 6: Peer Syed Mehr Ali Shah aur Mian Sher Muhammad Sharaqpuri wala hissa exam mein nahi.', '40'
    UNION ALL SELECT '26', '1', 'Baab 7: poora sabaq exam mein nahi.', '50'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'islamiyat'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- Pairing scheme: urdu
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 100, '3 hours (Objective 20 min + Subjective 2:40)', 20, 80,
       20, 20, 0, 0, 0, 0, 0, 0, 'PECTAA notification 06.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Asbaq 7, 12, 17, 18 exam mein nahi. Musannifeen aur shuara ke taaruf ka sawal nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '11'
WHERE s.slug = 'urdu';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'urdu'
JOIN classes c ON c.id = s.class_id AND c.name = '11'
JOIN (
    SELECT 'Objective' AS section, 'Q-1 MCQs (nisabi kitaab)' AS label, '3, 4, 5, 6, 8, 9, 10, 11' AS chapters, 'Hissa-e-nasr se 5 · har sabaq se zyada se zyada 1' AS attempt, '5' AS marks, '10' AS so
    UNION ALL SELECT 'Objective', 'Q-1 MCQs (qawaid)', 'Urdu Qawaid-o-Insha (PECTAA)', 'Tazkeer-o-tanees / muhawarat 5 · Ilm-e-bayan, ilm-e-badee 5 · Sheri istilahat 5', '15', '20'
    UNION ALL SELECT 'Subjective', 'Q-2 (a) Nazm ki tashreeh', '1, 2, 13, 14, 15, 16', '2 nazmon ke ajza mein se 1 · unwan 1, shair 1, tashreeh 8', '10', '30'
    UNION ALL SELECT 'Subjective', 'Q-2 (b) Ghazal ki tashreeh', '19, 20, 21, 22', '2 ghazlon ke ajza (3-3 ashaar) mein se 1 · shair 1, tashreeh 9', '10', '40'
    UNION ALL SELECT 'Subjective', 'Q-3 Paragraph ki tashreeh', '3, 4, 5, 6, 8, 9, 10, 11', '2 paragraphs mein se 1 · musannif 1, sabaq 1, siaq-o-sabaq 3, tashreeh 10', '15', '50'
    UNION ALL SELECT 'Subjective', 'Q-4 Nasri sabaq ka khulasa', '3, 4, 5, 6, 8, 9, 10, 11', '2 asbaq mein se 1 · musannif 1, khulasa 9', '10', '60'
    UNION ALL SELECT 'Subjective', 'Q-5 Nazm ka khulasa / markazi khayal', '1, 2, 13, 14, 15, 16', '2 nazmon mein se 1 · shair 1, khulasa 4', '5', '70'
    UNION ALL SELECT 'Subjective', 'Q-6 Mukalma / roodad / roznamcha', 'Urdu Qawaid-o-Insha (PECTAA)', 'Ek likhna', '10', '80'
    UNION ALL SELECT 'Subjective', 'Q-7 Darkhwast / raseed', 'Urdu Qawaid-o-Insha (PECTAA)', 'Darkhwast ya raseed mein se ek', '10', '90'
    UNION ALL SELECT 'Subjective', 'Q-8 Talkhees nigari', 'Urdu Qawaid-o-Insha (PECTAA)', 'Ibarat ki talkhees 8 + unwan 2', '10', '100'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: english
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 100, '3 hours (Objective 30 min + Subjective 2:30)', 20, 80,
       20, 20, 23, 15, 2, 0, 0, 0, 'PECTAA notification 06.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Units 4, 7, 9, 12 exam mein nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '11'
WHERE s.slug = 'english';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'english'
JOIN classes c ON c.id = s.class_id AND c.name = '11'
JOIN (
    SELECT 'Objective' AS section, 'Q-1 Synonyms + MCQs (prose)' AS label, '1, 2, 5, 8, 10' AS chapters, '5 synonyms + 3 MCQs' AS attempt, '8' AS marks, '10' AS so
    UNION ALL SELECT 'Objective', 'Q-1 Synonyms + MCQs (poems)', '3, 6, 11, 13', '3 synonyms + 2 MCQs', '5', '20'
    UNION ALL SELECT 'Objective', 'Q-1 Synonyms (Unit 14)', '14', '2 synonyms', '2', '30'
    UNION ALL SELECT 'Objective', 'Q-1 Correct form of verb', '1, 2, 3, 5, 6, 8, 10, 11, 13, 14', '5 MCQs', '5', '40'
    UNION ALL SELECT 'Subjective', 'Q-2 Short answers', '1, 2, 5, 8, 10', '10 mein se 7 karo', '14', '50'
    UNION ALL SELECT 'Subjective', 'Q-3 Short answers', '3, 6, 11, 13', '8 mein se 5 karo', '10', '60'
    UNION ALL SELECT 'Subjective', 'Q-4 Short answers', '14', '5 mein se 3 karo', '6', '70'
    UNION ALL SELECT 'Subjective', 'Q-5 Letter or application', 'English Grammar and Composition 11-12', 'Letter ya application mein se ek', '10', '80'
    UNION ALL SELECT 'Subjective', 'Q-6 Story', 'English Grammar and Composition 11-12', '2 topics mein se 1', '10', '90'
    UNION ALL SELECT 'Subjective', 'Q-7 (a) Stanza explanation', '3, 6, 11, 13', 'Reference to the context ke saath', '5', '100'
    UNION ALL SELECT 'Subjective', 'Q-7 (b) Punctuation', '1, 2, 5, 8, 10', 'Chhota paragraph punctuate karo', '5', '110'
    UNION ALL SELECT 'Subjective', 'Q-7 (c) Pair of words', 'English Grammar and Composition 11-12', '8 mein se 5 sentences mein', '5', '120'
    UNION ALL SELECT 'Subjective', 'Q-8 Translation into Urdu', '1, 2, 5, 8, 10', 'English medium / foreign: is ki jagah essay', '15', '130'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: mathematics
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 100, '3 hours (Objective 30 min + Subjective 2:30)', 20, 80,
       20, 20, 37, 25, 2, 5, 3, 10, 'PECTAA notification 06.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Unit 8 exam mein nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '11'
WHERE s.slug = 'mathematics';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'mathematics'
JOIN classes c ON c.id = s.class_id AND c.name = '11'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 9, 10, 11, 12, 13, 14' AS chapters, 'Units 1, 4, 6, 7, 10, 13, 14 se 2-2 · baqi se 1-1' AS attempt, '20' AS marks, '10' AS so
    UNION ALL SELECT 'Part-I Short', 'Q-2 Short answers', '1, 2, 3, 4, 5', '12 mein se 8 karo · Unit 1: 4 · 2: 2 · 3: 2 · 4: 3 · 5: 1', '16', '20'
    UNION ALL SELECT 'Part-I Short', 'Q-3 Short answers', '6, 7, 9, 10', '12 mein se 8 karo · Unit 6: 4 · 7: 3 · 9: 2 · 10: 3', '16', '30'
    UNION ALL SELECT 'Part-I Short', 'Q-4 Short answers', '11, 12, 13, 14', '13 mein se 9 karo · Unit 11: 2 · 12: 3 · 13: 4 · 14: 4', '18', '40'
    UNION ALL SELECT 'Part-II Detailed', 'Q-5 to Q-9 Detailed', '1, 2, 3, 4, 5, 6, 7, 9, 10, 12, 13, 14', '5 mein se 3 karo, har sawal (a) 5 + (b) 5 · Q-5: 1 / 2 ya 3 · Q-6: 4 / 5 ya 9 · Q-7: 6 / 7 · Q-8: 10 / 12 · Q-9: 13 / 14', '30', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: physics
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 85, '3 hours (Objective 20 min + Subjective 2:40)', 17, 68,
       17, 17, 33, 22, 2, 5, 3, 8, 'PECTAA notification 06.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '11'
WHERE s.slug = 'physics';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'physics'
JOIN classes c ON c.id = s.class_id AND c.name = '11'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12' AS chapters, 'Ch 1, 2, 3, 4, 6, 8, 11 se 1-1 · Ch 5, 7, 9, 10, 12 se 2-2' AS attempt, '17' AS marks, '10' AS so
    UNION ALL SELECT 'Part-II Short', 'Q-2 Short answers', '1, 2, 3, 4', '12 mein se 8 karo · Ch 1, 2: 2-2 · Ch 3, 4: 4-4', '16', '20'
    UNION ALL SELECT 'Part-II Short', 'Q-3 Short answers', '5, 6, 7, 8', '12 mein se 8 karo · Ch 6, 8: 2-2 · Ch 5, 7: 4-4', '16', '30'
    UNION ALL SELECT 'Part-II Short', 'Q-4 Short answers', '9, 10, 11, 12', '9 mein se 6 karo · Ch 9, 10: 3-3 · Ch 11: 1 · Ch 12: 2', '12', '40'
    UNION ALL SELECT 'Part-III Detailed', 'Q-5 to Q-9 Detailed', '1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12', '5 mein se 3 karo, (a) 5 + (b) 3 alag chapters se · Q-5: 1-3 · Q-6: 4-6 · Q-7: 7, 8 · Q-8: 9, 10 · Q-9: 11, 12', '24', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: computer-science
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 75, '2:30 hours (Objective 20 min + Subjective 2:10)', 15, 60,
       15, 15, 27, 18, 2, 5, 3, 8, 'PECTAA notification 06.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '11'
WHERE s.slug = 'computer-science';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'computer-science'
JOIN classes c ON c.id = s.class_id AND c.name = '11'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 8, 9' AS chapters, 'Ch 1: 3 · Ch 5, 7, 8, 9: 2-2 · Ch 2, 3, 4, 6: 1-1' AS attempt, '15' AS marks, '10' AS so
    UNION ALL SELECT 'Part-II Short', 'Q-2 Short answers', '1, 2, 8', '9 mein se 6 karo · Ch 1: 4 · Ch 2: 3 · Ch 8: 2', '12', '20'
    UNION ALL SELECT 'Part-II Short', 'Q-3 Short answers', '3, 6, 7', '9 mein se 6 karo · Ch 3: 3 · Ch 6: 4 · Ch 7: 2', '12', '30'
    UNION ALL SELECT 'Part-II Short', 'Q-4 Short answers', '4, 5, 9', '9 mein se 6 karo · har chapter se 3', '12', '40'
    UNION ALL SELECT 'Part-III Detailed', 'Q-5 to Q-9 Detailed', '2, 3, 4, 5, 7', '5 mein se 3 karo, har sawal 8 marks · Q-5 Ch 2 · Q-6 Ch 3 · Q-7 Ch 4 · Q-8 Ch 5 · Q-9 Ch 7', '24', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: biology
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 85, '3 hours (Objective 20 min + Subjective 2:40)', 17, 68,
       17, 17, 33, 22, 2, 5, 3, 8, 'PECTAA notification 06.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Chapter 7 exam mein nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '11'
WHERE s.slug = 'biology';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'biology'
JOIN classes c ON c.id = s.class_id AND c.name = '11'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 8, 9, 10, 11, 12' AS chapters, 'Ch 1, 4, 6, 8, 11, 12 se 2-2 · Ch 2, 3, 5, 9, 10 se 1-1' AS attempt, '17' AS marks, '10' AS so
    UNION ALL SELECT 'Part-II Short', 'Q-2 Short answers', '1, 3, 8, 11', '12 mein se 8 karo · Ch 1: 2 · Ch 3: 3 · Ch 8: 4 · Ch 11: 3', '16', '20'
    UNION ALL SELECT 'Part-II Short', 'Q-3 Short answers', '2, 5, 9, 12', '12 mein se 8 karo · Ch 2: 2 · Ch 5: 3 · Ch 9: 3 · Ch 12: 4', '16', '30'
    UNION ALL SELECT 'Part-II Short', 'Q-4 Short answers', '4, 6, 10', '9 mein se 6 karo · har chapter se 3', '12', '40'
    UNION ALL SELECT 'Part-III Detailed', 'Q-5 to Q-9 Detailed', '1, 2, 3, 4, 6, 8, 9, 10, 11, 12', '5 mein se 3 karo, (a) 4 + (b) 4 · Q-5: 1 / 11 · Q-6: 3 / 9 · Q-7: 6 / 10 · Q-8: 2 / 12 · Q-9: 4 / 8', '24', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);

-- Pairing scheme: chemistry
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 85, '3 hours (Objective 20 min + Subjective 2:40)', 17, 68,
       17, 17, 33, 22, 2, 5, 3, 8, 'PECTAA notification 06.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Chapter 15 aur 16 exam mein nahi.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '11'
WHERE s.slug = 'chemistry';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'chemistry'
JOIN classes c ON c.id = s.class_id AND c.name = '11'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14' AS chapters, 'Har chapter se 1 · Ch 1, 6, 10 se 2-2' AS attempt, '17' AS marks, '10' AS so
    UNION ALL SELECT 'Part-II Short', 'Q-2 Short answers', '1, 2, 7, 8, 13', '12 mein se 8 karo · Ch 1: 3 · Ch 2: 2 · Ch 7: 2 · Ch 8: 2 · Ch 13: 3', '16', '20'
    UNION ALL SELECT 'Part-II Short', 'Q-3 Short answers', '3, 5, 6, 9, 11', '12 mein se 8 karo · Ch 3: 3 · Ch 5: 2 · Ch 6: 3 · Ch 9: 2 · Ch 11: 2', '16', '30'
    UNION ALL SELECT 'Part-II Short', 'Q-4 Short answers', '4, 10, 12, 14', '9 mein se 6 karo · Ch 4: 2 · Ch 10: 3 · Ch 12: 2 · Ch 14: 2', '12', '40'
    UNION ALL SELECT 'Part-III Detailed', 'Q-5 to Q-9 Detailed', '2, 3, 5, 7, 8, 9, 11, 12, 13, 14', '5 mein se 3 karo, (a) 4 + (b) 4 · Q-5: 2 / 5 · Q-6: 3 / 7 · Q-7: 8 / 9 · Q-8: 11 / 14 · Q-9: 12 / 13', '24', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);
