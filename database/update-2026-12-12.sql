-- Update 2026-12-12: chapters + patterns + ready tests for ALL classes/subjects.
-- Root cause fix: seed-sample.sql only seeded Class 9 Physics chapters, so every
-- other subject showed 0 chapters. This file seeds the full catalogue.
-- Chapter titles: current PECTAA/Punjab Board new books (Class 9 & 11 from
-- 2025-26, Class 10 & 12 from 2026-27), checked against published contents
-- listings on 2026-12-12. Numbering is 1..N inside each class-subject (Part-2
-- books continue Part-1 numbering in print; the site numbers per class).
-- 2nd Year Urdu (22: Hamd/Naat + 10 prose + 5 nazm + 5 ghazal) and 2nd Year
-- Tarjuma-tul-Quran (17 Surahs) titles cross-checked 2026-12-12 against two
-- published 2026-27 contents listings; spot-check against the printed book.
-- English 1st Year, Islamiyat 1st Year and Tarjuma-tul-Quran 1st Year lists
-- are best-available and should be spot-checked against the printed book.
-- Import AFTER schema.sql (seed-sample/phase2a/phase2b may or may not have run;
-- this file is self-contained for catalogue data). Safe to re-import:
-- INSERT IGNORE / NOT EXISTS guards everywhere, no duplicate rows, and existing
-- chapter titles edited in Admin are NOT overwritten (except Class 9 Physics,
-- whose old-book titles are updated to the new book below).
-- MariaDB 10.4+ / MySQL 8 compatible. No CAST AS JSON.
SET NAMES utf8mb4;

-- 1) Classes + subjects (in case a seed step was skipped)
INSERT IGNORE INTO classes (name,label,sort_order) VALUES
  ('9','Class 9',1),('10','Class 10',2),('11','1st Year',3),('12','2nd Year',4);

INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Physics','physics',1 FROM classes WHERE name='9';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Chemistry','chemistry',2 FROM classes WHERE name='9';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Biology','biology',3 FROM classes WHERE name='9';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Computer Science','computer-science',4 FROM classes WHERE name='9';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Mathematics','mathematics',5 FROM classes WHERE name='9';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'English','english',6 FROM classes WHERE name='9';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Urdu','urdu',7 FROM classes WHERE name='9';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Tarjuma-tul-Quran','tarjuma-tul-quran',8 FROM classes WHERE name='9';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Islamiyat','islamiyat',9 FROM classes WHERE name='9';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Physics','physics',1 FROM classes WHERE name='10';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Chemistry','chemistry',2 FROM classes WHERE name='10';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Biology','biology',3 FROM classes WHERE name='10';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Computer Science','computer-science',4 FROM classes WHERE name='10';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Mathematics','mathematics',5 FROM classes WHERE name='10';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'English','english',6 FROM classes WHERE name='10';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Urdu','urdu',7 FROM classes WHERE name='10';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Tarjuma-tul-Quran','tarjuma-tul-quran',8 FROM classes WHERE name='10';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Pakistan Studies','pakistan-studies',9 FROM classes WHERE name='10';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Physics','physics',1 FROM classes WHERE name='11';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Chemistry','chemistry',2 FROM classes WHERE name='11';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Biology','biology',3 FROM classes WHERE name='11';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Computer Science','computer-science',4 FROM classes WHERE name='11';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Mathematics','mathematics',5 FROM classes WHERE name='11';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'English','english',6 FROM classes WHERE name='11';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Urdu','urdu',7 FROM classes WHERE name='11';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Tarjuma-tul-Quran','tarjuma-tul-quran',8 FROM classes WHERE name='11';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Islamiyat','islamiyat',9 FROM classes WHERE name='11';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Physics','physics',1 FROM classes WHERE name='12';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Chemistry','chemistry',2 FROM classes WHERE name='12';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Biology','biology',3 FROM classes WHERE name='12';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Computer Science','computer-science',4 FROM classes WHERE name='12';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Mathematics','mathematics',5 FROM classes WHERE name='12';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'English','english',6 FROM classes WHERE name='12';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Urdu','urdu',7 FROM classes WHERE name='12';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Tarjuma-tul-Quran','tarjuma-tul-quran',8 FROM classes WHERE name='12';
INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) SELECT id,'Pakistan Studies','pakistan-studies',9 FROM classes WHERE name='12';

-- 2) Chapters for every subject (first 2 free; syllabus_group quarter/half/full by position)
-- Class 9 Physics: 9 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Physical Quantities and Measurements' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Kinematics', 1, 'quarter', 2 UNION ALL SELECT 3, 'Dynamics', 0, 'quarter', 3 UNION ALL SELECT 4, 'Turning Effects of Force', 0, 'half', 4 UNION ALL SELECT 5, 'Work, Energy and Power', 0, 'half', 5 UNION ALL SELECT 6, 'Mechanical Properties of Matter', 0, 'full', 6 UNION ALL SELECT 7, 'Thermal Properties of Matter', 0, 'full', 7 UNION ALL SELECT 8, 'Magnetism', 0, 'full', 8 UNION ALL SELECT 9, 'Nature of Science', 0, 'full', 9) v ON 1=1
WHERE c.name='9' AND s.slug='physics';
-- Class 9 Chemistry: 13 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'States of Matter and Phase Changes' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Atomic Structure', 1, 'quarter', 2 UNION ALL SELECT 3, 'Chemical Bonding', 0, 'quarter', 3 UNION ALL SELECT 4, 'Stoichiometry', 0, 'quarter', 4 UNION ALL SELECT 5, 'Energetics', 0, 'half', 5 UNION ALL SELECT 6, 'Equilibria', 0, 'half', 6 UNION ALL SELECT 7, 'Acid Base Chemistry', 0, 'half', 7 UNION ALL SELECT 8, 'Periodic Table and Periodicity', 0, 'full', 8 UNION ALL SELECT 9, 'Group Properties and Elements', 0, 'full', 9 UNION ALL SELECT 10, 'Environmental Chemistry', 0, 'full', 10 UNION ALL SELECT 11, 'Hydrocarbons', 0, 'full', 11 UNION ALL SELECT 12, 'Empirical Data Collection and Analysis', 0, 'full', 12 UNION ALL SELECT 13, 'Laboratory and Practical Skills', 0, 'full', 13) v ON 1=1
WHERE c.name='9' AND s.slug='chemistry';
-- Class 9 Biology: 11 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'The Science of Biology' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Biodiversity', 1, 'quarter', 2 UNION ALL SELECT 3, 'The Cell', 0, 'quarter', 3 UNION ALL SELECT 4, 'Cell Cycle', 0, 'half', 4 UNION ALL SELECT 5, 'Tissues, Organs, and Organ Systems', 0, 'half', 5 UNION ALL SELECT 6, 'Biomolecules', 0, 'half', 6 UNION ALL SELECT 7, 'Enzymes', 0, 'full', 7 UNION ALL SELECT 8, 'Bioenergetics', 0, 'full', 8 UNION ALL SELECT 9, 'Plant Physiology', 0, 'full', 9 UNION ALL SELECT 10, 'Reproduction in Plants', 0, 'full', 10 UNION ALL SELECT 11, 'Biostatistics', 0, 'full', 11) v ON 1=1
WHERE c.name='9' AND s.slug='biology';
-- Class 9 Computer Science: 12 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Introduction to Systems' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Number Systems', 1, 'quarter', 2 UNION ALL SELECT 3, 'Digital Systems and Logic Design', 0, 'quarter', 3 UNION ALL SELECT 4, 'System Troubleshooting', 0, 'half', 4 UNION ALL SELECT 5, 'Software System', 0, 'half', 5 UNION ALL SELECT 6, 'Introduction to Computer Networks', 0, 'half', 6 UNION ALL SELECT 7, 'Computational Thinking', 0, 'full', 7 UNION ALL SELECT 8, 'Web Development with HTML, CSS and JavaScript', 0, 'full', 8 UNION ALL SELECT 9, 'Data Science and Data Gathering', 0, 'full', 9 UNION ALL SELECT 10, 'Emerging Technologies in Computer Science', 0, 'full', 10 UNION ALL SELECT 11, 'Ethical, Social and Legal Concerns in Computer Usage', 0, 'full', 11 UNION ALL SELECT 12, 'Entrepreneurship in Digital Age', 0, 'full', 12) v ON 1=1
WHERE c.name='9' AND s.slug='computer-science';
-- Class 9 Mathematics: 13 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Real Numbers' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Logarithms', 1, 'quarter', 2 UNION ALL SELECT 3, 'Sets and Functions', 0, 'quarter', 3 UNION ALL SELECT 4, 'Factorization and Algebraic Manipulation', 0, 'quarter', 4 UNION ALL SELECT 5, 'Linear Equations and Inequalities', 0, 'half', 5 UNION ALL SELECT 6, 'Trigonometry', 0, 'half', 6 UNION ALL SELECT 7, 'Coordinate Geometry', 0, 'half', 7 UNION ALL SELECT 8, 'Logic', 0, 'full', 8 UNION ALL SELECT 9, 'Similar Figures', 0, 'full', 9 UNION ALL SELECT 10, 'Graphs of Functions', 0, 'full', 10 UNION ALL SELECT 11, 'Loci and Construction', 0, 'full', 11 UNION ALL SELECT 12, 'Information Handling', 0, 'full', 12 UNION ALL SELECT 13, 'Probability', 0, 'full', 13) v ON 1=1
WHERE c.name='9' AND s.slug='mathematics';
-- Class 9 English: 11 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'The Saviour of Mankind' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Patriotism', 1, 'quarter', 2 UNION ALL SELECT 3, 'Daffodils (Poem)', 0, 'quarter', 3 UNION ALL SELECT 4, 'Hazrat Asma (R.A)', 0, 'half', 4 UNION ALL SELECT 5, 'Women Empowerment through Entrepreneurship', 0, 'half', 5 UNION ALL SELECT 6, 'The Value of Time', 0, 'half', 6 UNION ALL SELECT 7, 'If (Poem)', 0, 'full', 7 UNION ALL SELECT 8, 'The Impact of Globalisation on Culture and Economy', 0, 'full', 8 UNION ALL SELECT 9, 'Quality Education: A Key to Success', 0, 'full', 9 UNION ALL SELECT 10, 'The Silent Predator and the Majestic Prey - Snow Leopard and Markhor', 0, 'full', 10 UNION ALL SELECT 11, 'The Dear Departed (One-Act Play)', 0, 'full', 11) v ON 1=1
WHERE c.name='9' AND s.slug='english';
-- Class 9 Urdu: 19 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'حمد' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'نعت', 1, 'quarter', 2 UNION ALL SELECT 3, 'اخلاق حسنہ', 0, 'quarter', 3 UNION ALL SELECT 4, 'اپنی مدد آپ', 0, 'quarter', 4 UNION ALL SELECT 5, 'کلیم اور مرزا ظاہر دار بیگ', 0, 'quarter', 5 UNION ALL SELECT 6, 'نام دیو مالی', 0, 'half', 6 UNION ALL SELECT 7, 'آرام و سکون', 0, 'half', 7 UNION ALL SELECT 8, 'کتبہ', 0, 'half', 8 UNION ALL SELECT 9, 'ابتدائی حساب', 0, 'half', 9 UNION ALL SELECT 10, 'لڑی میں پروئے ہوئے منظر', 0, 'half', 10 UNION ALL SELECT 11, 'بھیڑیا', 0, 'full', 11 UNION ALL SELECT 12, 'محنت کی برکات', 0, 'full', 12 UNION ALL SELECT 13, 'جاوید کے نام', 0, 'full', 13 UNION ALL SELECT 14, 'پیام لطیف', 0, 'full', 14 UNION ALL SELECT 15, 'کرکٹ اور مشاعرہ', 0, 'full', 15 UNION ALL SELECT 16, 'فقیرانہ آئے صدا کر چلے', 0, 'full', 16 UNION ALL SELECT 17, 'سن تو سہی جہاں میں ہے تیرا افسانہ کیا', 0, 'full', 17 UNION ALL SELECT 18, 'غم ہے یا خوشی ہے تو', 0, 'full', 18 UNION ALL SELECT 19, 'کاش طوفاں میں سفینے کو اتارا ہوتا', 0, 'full', 19) v ON 1=1
WHERE c.name='9' AND s.slug='urdu';
-- Class 9 Tarjuma-tul-Quran: 18 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Surah Maryam' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Surah Taha', 1, 'quarter', 2 UNION ALL SELECT 3, 'Surah Al-Anbiya', 0, 'quarter', 3 UNION ALL SELECT 4, 'Surah Al-Hajj', 0, 'quarter', 4 UNION ALL SELECT 5, 'Surah Al-Furqan', 0, 'quarter', 5 UNION ALL SELECT 6, 'Surah Ash-Shu''ara', 0, 'half', 6 UNION ALL SELECT 7, 'Surah An-Naml', 0, 'half', 7 UNION ALL SELECT 8, 'Surah Al-Qasas', 0, 'half', 8 UNION ALL SELECT 9, 'Surah Al-Ankabut', 0, 'half', 9 UNION ALL SELECT 10, 'Surah Ar-Rum', 0, 'full', 10 UNION ALL SELECT 11, 'Surah Luqman', 0, 'full', 11 UNION ALL SELECT 12, 'Surah As-Sajdah', 0, 'full', 12 UNION ALL SELECT 13, 'Surah Saba', 0, 'full', 13 UNION ALL SELECT 14, 'Surah Fatir', 0, 'full', 14 UNION ALL SELECT 15, 'Surah Ya-Sin', 0, 'full', 15 UNION ALL SELECT 16, 'Surah As-Saffat', 0, 'full', 16 UNION ALL SELECT 17, 'Surah Sad', 0, 'full', 17 UNION ALL SELECT 18, 'Surah Al-Ahqaf', 0, 'full', 18) v ON 1=1
WHERE c.name='9' AND s.slug='tarjuma-tul-quran';
-- Class 9 Islamiyat: 7 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'قرآن مجید و حدیث نبوی' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'ایمانیات و عبادات', 1, 'quarter', 2 UNION ALL SELECT 3, 'سیرتِ نبوی ﷺ', 0, 'half', 3 UNION ALL SELECT 4, 'اخلاق و آداب', 0, 'half', 4 UNION ALL SELECT 5, 'حسن معاملات و معاشرت', 0, 'full', 5 UNION ALL SELECT 6, 'ہدایت کے سرچشمے اور مشاہیر اسلام', 0, 'full', 6 UNION ALL SELECT 7, 'اسلامی تعلیمات اور عصر حاضر کے تقاضے', 0, 'full', 7) v ON 1=1
WHERE c.name='9' AND s.slug='islamiyat';
-- Class 10 Physics: 12 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Thermal Physics' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Transfer of Thermal Energy', 1, 'quarter', 2 UNION ALL SELECT 3, 'Waves', 0, 'quarter', 3 UNION ALL SELECT 4, 'Sound', 0, 'half', 4 UNION ALL SELECT 5, 'Light', 0, 'half', 5 UNION ALL SELECT 6, 'Electrostatics', 0, 'half', 6 UNION ALL SELECT 7, 'Electricity', 0, 'full', 7 UNION ALL SELECT 8, 'Electromagnetism', 0, 'full', 8 UNION ALL SELECT 9, 'Electromagnetic Induction and Electromagnetic Waves', 0, 'full', 9 UNION ALL SELECT 10, 'Electronics', 0, 'full', 10 UNION ALL SELECT 11, 'Atomic and Nuclear Physics', 0, 'full', 11 UNION ALL SELECT 12, 'Space and Environment', 0, 'full', 12) v ON 1=1
WHERE c.name='10' AND s.slug='physics';
-- Class 10 Chemistry: 13 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'States of Matter and Phase Changes' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Stoichiometry', 1, 'quarter', 2 UNION ALL SELECT 3, 'Electrochemistry', 0, 'quarter', 3 UNION ALL SELECT 4, 'Reaction Kinetics', 0, 'quarter', 4 UNION ALL SELECT 5, 'Salts', 0, 'half', 5 UNION ALL SELECT 6, 'Nitrogen and Sulphur', 0, 'half', 6 UNION ALL SELECT 7, 'Water', 0, 'half', 7 UNION ALL SELECT 8, 'Organic Chemistry', 0, 'full', 8 UNION ALL SELECT 9, 'Hydrocarbons', 0, 'full', 9 UNION ALL SELECT 10, 'Monohydroxy Alkanes or Alcohols', 0, 'full', 10 UNION ALL SELECT 11, 'Carboxylic Acids', 0, 'full', 11 UNION ALL SELECT 12, 'Biochemistry', 0, 'full', 12 UNION ALL SELECT 13, 'Polymers', 0, 'full', 13) v ON 1=1
WHERE c.name='10' AND s.slug='chemistry';
-- Class 10 Biology: 10 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Human Digestive System' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Human Respiratory System', 1, 'quarter', 2 UNION ALL SELECT 3, 'Human Blood Circulatory System', 0, 'quarter', 3 UNION ALL SELECT 4, 'Human Urinary System', 0, 'half', 4 UNION ALL SELECT 5, 'Coordination', 0, 'half', 5 UNION ALL SELECT 6, 'Reproduction', 0, 'full', 6 UNION ALL SELECT 7, 'Inheritance', 0, 'full', 7 UNION ALL SELECT 8, 'Biotechnology', 0, 'full', 8 UNION ALL SELECT 9, 'Diseases and Immunity', 0, 'full', 9 UNION ALL SELECT 10, 'Evolution', 0, 'full', 10) v ON 1=1
WHERE c.name='10' AND s.slug='biology';
-- Class 10 Computer Science: 8 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Operating Systems: Structure and Services' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'System Recovery and Advanced Maintenance', 1, 'quarter', 2 UNION ALL SELECT 3, 'Introduction to Python Programming', 0, 'half', 3 UNION ALL SELECT 4, 'Control Structures in Python', 0, 'half', 4 UNION ALL SELECT 5, 'Data Science', 0, 'full', 5 UNION ALL SELECT 6, 'Introduction to Artificial Intelligence (AI) and Machine Learning (ML)', 0, 'full', 6 UNION ALL SELECT 7, 'Applications of AI', 0, 'full', 7 UNION ALL SELECT 8, 'Digital Entrepreneurship', 0, 'full', 8) v ON 1=1
WHERE c.name='10' AND s.slug='computer-science';
-- Class 10 Mathematics: 12 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Complex Numbers' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Quadratic Equations and Inequalities', 1, 'quarter', 2 UNION ALL SELECT 3, 'Matrices and Determinants', 0, 'quarter', 3 UNION ALL SELECT 4, 'Functions and Graphs', 0, 'half', 4 UNION ALL SELECT 5, 'Algebraic Fractions', 0, 'half', 5 UNION ALL SELECT 6, 'Vectors in Plane', 0, 'half', 6 UNION ALL SELECT 7, 'Trigonometry', 0, 'full', 7 UNION ALL SELECT 8, 'Chords and Arcs of a Circle', 0, 'full', 8 UNION ALL SELECT 9, 'Tangent and Angles of a Circle', 0, 'full', 9 UNION ALL SELECT 10, 'Practical Geometry of Circles', 0, 'full', 10 UNION ALL SELECT 11, 'Information Handling', 0, 'full', 11 UNION ALL SELECT 12, 'Probability', 0, 'full', 12) v ON 1=1
WHERE c.name='10' AND s.slug='mathematics';
-- Class 10 English: 10 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Hazrat Muhammad (SAW) - Social Reforms for the Rights of Women, Orphans and Slaves' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'My Beloved Pakistan (Poem)', 1, 'quarter', 2 UNION ALL SELECT 3, 'Digital Globalisation: Transforming the English Language', 0, 'quarter', 3 UNION ALL SELECT 4, 'The Earth: Act Now for Tomorrow', 0, 'half', 4 UNION ALL SELECT 5, 'The Happy Prince', 0, 'half', 5 UNION ALL SELECT 6, 'Drug Abuse', 0, 'full', 6 UNION ALL SELECT 7, 'Time (Poem)', 0, 'full', 7 UNION ALL SELECT 8, 'Pollution-Free Pakistan with Greenery All Around', 0, 'full', 8 UNION ALL SELECT 9, 'The Road Not Taken (Poem)', 0, 'full', 9 UNION ALL SELECT 10, 'The Three Questions', 0, 'full', 10) v ON 1=1
WHERE c.name='10' AND s.slug='english';
-- Class 10 Urdu: 20 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'حمد' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'نعت', 1, 'quarter', 2 UNION ALL SELECT 3, 'اخلاقِ نبوی ﷺ', 0, 'quarter', 3 UNION ALL SELECT 4, 'سرسید کا بچپن', 0, 'quarter', 4 UNION ALL SELECT 5, 'محسن محلہ', 0, 'quarter', 5 UNION ALL SELECT 6, 'کفارہ', 0, 'half', 6 UNION ALL SELECT 7, 'سویرے جو کل آنکھ میری کھلی', 0, 'half', 7 UNION ALL SELECT 8, 'دوستی کا پھل', 0, 'half', 8 UNION ALL SELECT 9, 'میرا گاؤں', 0, 'half', 9 UNION ALL SELECT 10, 'بابل کے کھنڈر', 0, 'half', 10 UNION ALL SELECT 11, 'اولڈ ایج ہوم', 0, 'full', 11 UNION ALL SELECT 12, 'کچھ ذریعہ تعلیم کے بارے میں', 0, 'full', 12 UNION ALL SELECT 13, 'آدمی نامہ', 0, 'full', 13 UNION ALL SELECT 14, 'نمودِ صبح', 0, 'full', 14 UNION ALL SELECT 15, 'خطاب بہ جوانان اسلام', 0, 'full', 15 UNION ALL SELECT 16, 'وغیرہ', 0, 'full', 16 UNION ALL SELECT 17, 'بازیچۂ اطفال ہے دنیا میرے آگے', 0, 'full', 17 UNION ALL SELECT 18, 'اثر اس کو ذرا نہیں ہوتا', 0, 'full', 18 UNION ALL SELECT 19, 'ہے مشقِ سخن جاری چکی کی مشقت بھی', 0, 'full', 19 UNION ALL SELECT 20, 'یوں کہنے کو پیرایۂ اظہار بہت ہیں', 0, 'full', 20) v ON 1=1
WHERE c.name='10' AND s.slug='urdu';
-- Class 10 Tarjuma-tul-Quran: 15 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Surah Al-An''am' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Surah Al-A''raf', 1, 'quarter', 2 UNION ALL SELECT 3, 'Surah Yunus', 0, 'quarter', 3 UNION ALL SELECT 4, 'Surah Hud', 0, 'quarter', 4 UNION ALL SELECT 5, 'Surah Ar-Ra''d', 0, 'half', 5 UNION ALL SELECT 6, 'Surah Ibrahim', 0, 'half', 6 UNION ALL SELECT 7, 'Surah Al-Hijr', 0, 'half', 7 UNION ALL SELECT 8, 'Surah An-Nahl', 0, 'half', 8 UNION ALL SELECT 9, 'Surah Bani Israil', 0, 'full', 9 UNION ALL SELECT 10, 'Surah Al-Kahf', 0, 'full', 10 UNION ALL SELECT 11, 'Surah Al-Mu''minun', 0, 'full', 11 UNION ALL SELECT 12, 'Surah Az-Zumar', 0, 'full', 12 UNION ALL SELECT 13, 'Surah Al-Mu''min (Ghafir)', 0, 'full', 13 UNION ALL SELECT 14, 'Surah Ha-Mim As-Sajdah (Fussilat)', 0, 'full', 14 UNION ALL SELECT 15, 'Surah Ash-Shura', 0, 'full', 15) v ON 1=1
WHERE c.name='10' AND s.slug='tarjuma-tul-quran';
-- Class 10 Pakistan Studies: 8 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Ideological Basis of Pakistan' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Pakistan Movement', 1, 'quarter', 2 UNION ALL SELECT 3, 'History of Pakistan (1947-Uptill Now) and Constitutional Development in Pakistan', 0, 'half', 3 UNION ALL SELECT 4, 'Geography of Pakistan', 0, 'half', 4 UNION ALL SELECT 5, 'Pakistan and International Affairs', 0, 'full', 5 UNION ALL SELECT 6, 'Resources and Economic Development of Pakistan', 0, 'full', 6 UNION ALL SELECT 7, 'Population, Society and Cultural Diversity in Pakistan', 0, 'full', 7 UNION ALL SELECT 8, 'Women Empowerment in Pakistan', 0, 'full', 8) v ON 1=1
WHERE c.name='10' AND s.slug='pakistan-studies';
-- Class 11 Physics: 12 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Measurements' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Force and Motion', 1, 'quarter', 2 UNION ALL SELECT 3, 'Circular and Rotational Motion', 0, 'quarter', 3 UNION ALL SELECT 4, 'Work, Energy and Power', 0, 'half', 4 UNION ALL SELECT 5, 'Solids and Fluid Dynamics', 0, 'half', 5 UNION ALL SELECT 6, 'Heat and Thermodynamics', 0, 'half', 6 UNION ALL SELECT 7, 'Waves and Vibrations', 0, 'full', 7 UNION ALL SELECT 8, 'Physical Optics and Gravitational Waves', 0, 'full', 8 UNION ALL SELECT 9, 'Electrostatics and Current Electricity', 0, 'full', 9 UNION ALL SELECT 10, 'Electromagnetism', 0, 'full', 10 UNION ALL SELECT 11, 'Special Theory of Relativity', 0, 'full', 11 UNION ALL SELECT 12, 'Nuclear and Particle Physics', 0, 'full', 12) v ON 1=1
WHERE c.name='11' AND s.slug='physics';
-- Class 11 Chemistry: 16 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Periodic Table and Periodic Properties' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Atomic Structure', 1, 'quarter', 2 UNION ALL SELECT 3, 'Chemical Bonding', 0, 'quarter', 3 UNION ALL SELECT 4, 'Stoichiometry', 0, 'quarter', 4 UNION ALL SELECT 5, 'States and Phases of Matter', 0, 'half', 5 UNION ALL SELECT 6, 'Chemical Energetics', 0, 'half', 6 UNION ALL SELECT 7, 'Reaction Kinetics', 0, 'half', 7 UNION ALL SELECT 8, 'Chemical Equilibrium', 0, 'half', 8 UNION ALL SELECT 9, 'Acid-Base Chemistry', 0, 'full', 9 UNION ALL SELECT 10, 'Electrochemistry', 0, 'full', 10 UNION ALL SELECT 11, 'Hydrocarbons', 0, 'full', 11 UNION ALL SELECT 12, 'Nitrogen and Sulfur', 0, 'full', 12 UNION ALL SELECT 13, 'Halogens', 0, 'full', 13 UNION ALL SELECT 14, 'Atmosphere', 0, 'full', 14 UNION ALL SELECT 15, 'Basic Separation Techniques', 0, 'full', 15 UNION ALL SELECT 16, 'Lab Safety and Practical Skills', 0, 'full', 16) v ON 1=1
WHERE c.name='11' AND s.slug='chemistry';
-- Class 11 Biology: 12 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Biodiversity and Classification' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Bacteria and Viruses', 1, 'quarter', 2 UNION ALL SELECT 3, 'Cells and Subcellular Organelles', 0, 'quarter', 3 UNION ALL SELECT 4, 'Biomolecules', 0, 'half', 4 UNION ALL SELECT 5, 'Enzymes', 0, 'half', 5 UNION ALL SELECT 6, 'Bioenergetics', 0, 'half', 6 UNION ALL SELECT 7, 'Structural and Computational Biology', 0, 'full', 7 UNION ALL SELECT 8, 'Plant Physiology', 0, 'full', 8 UNION ALL SELECT 9, 'Human Digestive System', 0, 'full', 9 UNION ALL SELECT 10, 'Human Respiratory System', 0, 'full', 10 UNION ALL SELECT 11, 'Human Circulatory System', 0, 'full', 11 UNION ALL SELECT 12, 'Human Skeletal and Muscular System', 0, 'full', 12) v ON 1=1
WHERE c.name='11' AND s.slug='biology';
-- Class 11 Computer Science: 9 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Introduction to Software Development' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Python Programming', 1, 'quarter', 2 UNION ALL SELECT 3, 'Algorithms and Problem Solving', 0, 'quarter', 3 UNION ALL SELECT 4, 'Computational Structures', 0, 'half', 4 UNION ALL SELECT 5, 'Data Analytics', 0, 'half', 5 UNION ALL SELECT 6, 'Emerging Technologies', 0, 'full', 6 UNION ALL SELECT 7, 'Legal and Ethical Aspects of Computing System', 0, 'full', 7 UNION ALL SELECT 8, 'Online Research and Digital Literacy', 0, 'full', 8 UNION ALL SELECT 9, 'Entrepreneurship in Digital Age', 0, 'full', 9) v ON 1=1
WHERE c.name='11' AND s.slug='computer-science';
-- Class 11 Mathematics: 14 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Complex Numbers' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Functions and Graphs', 1, 'quarter', 2 UNION ALL SELECT 3, 'Theory of Quadratic Functions', 0, 'quarter', 3 UNION ALL SELECT 4, 'Matrices and Determinants', 0, 'quarter', 4 UNION ALL SELECT 5, 'Partial Fractions', 0, 'half', 5 UNION ALL SELECT 6, 'Sequences and Series', 0, 'half', 6 UNION ALL SELECT 7, 'Permutations and Combinations', 0, 'half', 7 UNION ALL SELECT 8, 'Mathematical Induction and Binomial Theorem', 0, 'full', 8 UNION ALL SELECT 9, 'Division of Polynomials', 0, 'full', 9 UNION ALL SELECT 10, 'Trigonometric Identities', 0, 'full', 10 UNION ALL SELECT 11, 'Trigonometric Functions and Their Graphs', 0, 'full', 11 UNION ALL SELECT 12, 'Limit and Continuity', 0, 'full', 12 UNION ALL SELECT 13, 'Differentiation', 0, 'full', 13 UNION ALL SELECT 14, 'Vectors in Space', 0, 'full', 14) v ON 1=1
WHERE c.name='11' AND s.slug='mathematics';
-- Class 11 English: 14 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Khatam-un-Nabiyeen Hazrat Muhammad (SAW)' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Responsibilities of Youth', 1, 'quarter', 2 UNION ALL SELECT 3, 'The Echoing Green (Poem)', 0, 'quarter', 3 UNION ALL SELECT 4, 'Team Moon', 0, 'quarter', 4 UNION ALL SELECT 5, 'Global Warming on Pakistan', 0, 'half', 5 UNION ALL SELECT 6, 'A Bird Came Down the Walk (Poem)', 0, 'half', 6 UNION ALL SELECT 7, 'What You Do is What You Are', 0, 'half', 7 UNION ALL SELECT 8, 'Clean Water', 0, 'full', 8 UNION ALL SELECT 9, 'To Peace (Poem)', 0, 'full', 9 UNION ALL SELECT 10, 'The Punishment of Shahpesh, the Persian, on Khipil, the Builder', 0, 'full', 10 UNION ALL SELECT 11, 'Those Winter Sundays (Poem)', 0, 'full', 11 UNION ALL SELECT 12, 'Artificial Intelligence', 0, 'full', 12 UNION ALL SELECT 13, 'The World is Too Much with Us (Poem)', 0, 'full', 13 UNION ALL SELECT 14, 'The End of the Beginning', 0, 'full', 14) v ON 1=1
WHERE c.name='11' AND s.slug='english';
-- Class 11 Urdu: 22 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'حمد' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'نعت', 1, 'quarter', 2 UNION ALL SELECT 3, 'اخلاقِ نبوی ﷺ', 0, 'quarter', 3 UNION ALL SELECT 4, 'فاقہ میں روزہ', 0, 'quarter', 4 UNION ALL SELECT 5, 'مکاتیبِ غالب', 0, 'quarter', 5 UNION ALL SELECT 6, 'ایک استاد عدالت کے کٹہرے میں', 0, 'quarter', 6 UNION ALL SELECT 7, 'چارپائی', 0, 'half', 7 UNION ALL SELECT 8, 'اور پاکستان بن گیا', 0, 'half', 8 UNION ALL SELECT 9, 'نیا قانون', 0, 'half', 9 UNION ALL SELECT 10, 'دہلیز', 0, 'half', 10 UNION ALL SELECT 11, 'تاریخ کا کفن', 0, 'half', 11 UNION ALL SELECT 12, 'پاکستانی زبانیں اور ان کا باہمی رشتہ', 0, 'full', 12 UNION ALL SELECT 13, 'اے وادیِ لولاب', 0, 'full', 13 UNION ALL SELECT 14, 'او دیس سے آنے والے بتا', 0, 'full', 14 UNION ALL SELECT 15, 'آزادی', 0, 'full', 15 UNION ALL SELECT 16, 'اخلاص', 0, 'full', 16 UNION ALL SELECT 17, 'کھرا ڈنر', 0, 'full', 17 UNION ALL SELECT 18, 'پتا پتا بوٹا بوٹا حال ہمارا جانے ہے', 0, 'full', 18 UNION ALL SELECT 19, 'سر میں سودا بھی نہیں دل میں تمنا بھی نہیں', 0, 'full', 19 UNION ALL SELECT 20, 'بے چین بہت پھرنا گھبرائے ہوئے رہنا', 0, 'full', 20 UNION ALL SELECT 21, 'سلسلے توڑ گیا وہ سبھی جاتے جاتے', 0, 'full', 21 UNION ALL SELECT 22, 'بادبان کھلنے سے پہلے کا اشارہ دیکھنا', 0, 'full', 22) v ON 1=1
WHERE c.name='11' AND s.slug='urdu';
-- Class 11 Tarjuma-tul-Quran: 4 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Surah Al-Baqarah' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Surah Aal-e-Imran', 1, 'half', 2 UNION ALL SELECT 3, 'Surah Al-Anfal', 0, 'full', 3 UNION ALL SELECT 4, 'Surah At-Tawbah', 0, 'full', 4) v ON 1=1
WHERE c.name='11' AND s.slug='tarjuma-tul-quran';
-- Class 11 Islamiyat: 27 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'علوم القرآن' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'علوم الحدیث', 1, 'quarter', 2 UNION ALL SELECT 3, 'توحید کے دلائل اور تقاضے', 0, 'quarter', 3 UNION ALL SELECT 4, 'رسالتِ محمدی ﷺ کی خصوصیات', 0, 'quarter', 4 UNION ALL SELECT 5, 'ملائکہ پر ایمان', 0, 'quarter', 5 UNION ALL SELECT 6, 'کتبِ سماویہ پر ایمان', 0, 'quarter', 6 UNION ALL SELECT 7, 'آخرت پر ایمان', 0, 'quarter', 7 UNION ALL SELECT 8, 'فلسفہ نماز', 0, 'half', 8 UNION ALL SELECT 9, 'فلسفہ زکوٰۃ و صدقات', 0, 'half', 9 UNION ALL SELECT 10, 'فلسفہ صوم', 0, 'half', 10 UNION ALL SELECT 11, 'فلسفہ حج و قربانی', 0, 'half', 11 UNION ALL SELECT 12, 'نبی کریم ﷺ بطور مثالی سربراہ خاندان', 0, 'half', 12 UNION ALL SELECT 13, 'نبی کریم ﷺ بطور مثالی سربراہِ ریاست', 0, 'half', 13 UNION ALL SELECT 14, 'نبی کریم ﷺ بطور مثالی سپہ سالار', 0, 'half', 14 UNION ALL SELECT 15, 'نبی کریم ﷺ کی معاشی تعلیمات', 0, 'full', 15 UNION ALL SELECT 16, 'اجتماعی خیر خواہی اور احترام انسانیت', 0, 'full', 16 UNION ALL SELECT 17, 'اخلاقی رذائل سے اجتناب', 0, 'full', 17 UNION ALL SELECT 18, 'معاشرتی تعلقات کے اخلاق و آداب', 0, 'full', 18 UNION ALL SELECT 19, 'حقوق العباد', 0, 'full', 19 UNION ALL SELECT 20, 'وراثت کی اسلامی تعلیمات', 0, 'full', 20 UNION ALL SELECT 21, 'نکاح و طلاق کی اسلامی تعلیمات', 0, 'full', 21 UNION ALL SELECT 22, 'خلافت راشدہ', 0, 'full', 22 UNION ALL SELECT 23, 'ائمہ اہلِ بیت', 0, 'full', 23 UNION ALL SELECT 24, 'صوفیہ کرام', 0, 'full', 24 UNION ALL SELECT 25, 'قانون کی پاسداری', 0, 'full', 25 UNION ALL SELECT 26, 'نظام اسلام کی نشاۃ ثانیہ اور مسلمانوں کی ذمہ داریاں', 0, 'full', 26 UNION ALL SELECT 27, 'اسلامو فوبیا اور ہماری ذمہ داریاں', 0, 'full', 27) v ON 1=1
WHERE c.name='11' AND s.slug='islamiyat';
-- Class 12 Physics: 9 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Thermal Physics' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Simple Harmonic Motion', 1, 'quarter', 2 UNION ALL SELECT 3, 'Physical Optics', 0, 'quarter', 3 UNION ALL SELECT 4, 'Electrostatics', 0, 'half', 4 UNION ALL SELECT 5, 'Alternating Current', 0, 'half', 5 UNION ALL SELECT 6, 'Quantum Physics', 0, 'full', 6 UNION ALL SELECT 7, 'Nuclear and Particle Physics', 0, 'full', 7 UNION ALL SELECT 8, 'Medical Physics', 0, 'full', 8 UNION ALL SELECT 9, 'Space and Environment', 0, 'full', 9) v ON 1=1
WHERE c.name='12' AND s.slug='physics';
-- Class 12 Chemistry: 17 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Group 2 Elements' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Transition Metals', 1, 'quarter', 2 UNION ALL SELECT 3, 'Basics of Organic Chemistry', 0, 'quarter', 3 UNION ALL SELECT 4, 'Aromatic Hydrocarbons', 0, 'quarter', 4 UNION ALL SELECT 5, 'Halogenoalkanes', 0, 'quarter', 5 UNION ALL SELECT 6, 'Hydroxy Compounds', 0, 'half', 6 UNION ALL SELECT 7, 'Carbonyl Compounds and Carboxylic Acids', 0, 'half', 7 UNION ALL SELECT 8, 'Organic Nitrogen Compounds', 0, 'half', 8 UNION ALL SELECT 9, 'Organic Synthesis', 0, 'half', 9 UNION ALL SELECT 10, 'Polymers', 0, 'full', 10 UNION ALL SELECT 11, 'Biochemistry', 0, 'full', 11 UNION ALL SELECT 12, 'Chromatography', 0, 'full', 12 UNION ALL SELECT 13, 'Spectroscopy-1', 0, 'full', 13 UNION ALL SELECT 14, 'Spectroscopy-2 NMR', 0, 'full', 14 UNION ALL SELECT 15, 'Materials and Energy', 0, 'full', 15 UNION ALL SELECT 16, 'Medicine, Agriculture and Industry', 0, 'full', 16 UNION ALL SELECT 17, 'Water', 0, 'full', 17) v ON 1=1
WHERE c.name='12' AND s.slug='chemistry';
-- Class 12 Biology: 13 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Thermoregulation and Osmoregulation' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Human Urinary System', 1, 'quarter', 2 UNION ALL SELECT 3, 'Human Nervous System', 0, 'quarter', 3 UNION ALL SELECT 4, 'Human Endocrine System', 0, 'quarter', 4 UNION ALL SELECT 5, 'Human Reproductive System', 0, 'half', 5 UNION ALL SELECT 6, 'Inheritance', 0, 'half', 6 UNION ALL SELECT 7, 'Chromosome and DNA', 0, 'half', 7 UNION ALL SELECT 8, 'Biotechnology', 0, 'full', 8 UNION ALL SELECT 9, 'Immunity', 0, 'full', 9 UNION ALL SELECT 10, 'Biostatistics', 0, 'full', 10 UNION ALL SELECT 11, 'Pharmacology', 0, 'full', 11 UNION ALL SELECT 12, 'Evolution', 0, 'full', 12 UNION ALL SELECT 13, 'Ecology', 0, 'full', 13) v ON 1=1
WHERE c.name='12' AND s.slug='biology';
-- Class 12 Computer Science: 9 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Computer Networks' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Computational Thinking and Algorithms', 1, 'quarter', 2 UNION ALL SELECT 3, 'Object Oriented Programming Using Python', 0, 'quarter', 3 UNION ALL SELECT 4, 'Development of Graphical User Interface (GUI)', 0, 'half', 4 UNION ALL SELECT 5, 'Code Testing and Debugging', 0, 'half', 5 UNION ALL SELECT 6, 'Data and Analysis', 0, 'full', 6 UNION ALL SELECT 7, 'Hypothesis Testing', 0, 'full', 7 UNION ALL SELECT 8, 'Applications of Computer Science', 0, 'full', 8 UNION ALL SELECT 9, 'Cybersecurity and Safe Digital Collaboration', 0, 'full', 9) v ON 1=1
WHERE c.name='12' AND s.slug='computer-science';
-- Class 12 Mathematics: 11 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Graphical Representation of Functions' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Further Differentiation', 1, 'quarter', 2 UNION ALL SELECT 3, 'Integration', 0, 'quarter', 3 UNION ALL SELECT 4, 'Differential Equations', 0, 'half', 4 UNION ALL SELECT 5, 'Analytical Geometry', 0, 'half', 5 UNION ALL SELECT 6, 'Conics', 0, 'half', 6 UNION ALL SELECT 7, 'Kinematics', 0, 'full', 7 UNION ALL SELECT 8, 'Numerical Solutions of Nonlinear Equations', 0, 'full', 8 UNION ALL SELECT 9, 'Inverse Trigonometric Functions and Their Graphs', 0, 'full', 9 UNION ALL SELECT 10, 'Solution of Trigonometric Equations', 0, 'full', 10 UNION ALL SELECT 11, 'Vector Valued Functions and Their Derivatives', 0, 'full', 11) v ON 1=1
WHERE c.name='12' AND s.slug='mathematics';
-- Class 12 English: 13 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Journey to Taif' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'The Last Lesson', 1, 'quarter', 2 UNION ALL SELECT 3, 'On His Blindness (Poem)', 0, 'quarter', 3 UNION ALL SELECT 4, 'The Power of Digital Learning', 0, 'quarter', 4 UNION ALL SELECT 5, 'The Giving Tree', 0, 'half', 5 UNION ALL SELECT 6, 'The Fun They Had', 0, 'half', 6 UNION ALL SELECT 7, 'Because I Could Not Stop for Death (Poem)', 0, 'half', 7 UNION ALL SELECT 8, 'The Devoted Friend', 0, 'full', 8 UNION ALL SELECT 9, 'The Doll''s House', 0, 'full', 9 UNION ALL SELECT 10, 'All the World''s a Stage (Poem)', 0, 'full', 10 UNION ALL SELECT 11, 'A Letter to God', 0, 'full', 11 UNION ALL SELECT 12, 'A Visit to the Swat Valley', 0, 'full', 12 UNION ALL SELECT 13, 'The Pearl (Novel)', 0, 'full', 13) v ON 1=1
WHERE c.name='12' AND s.slug='english';
-- Class 12 Urdu: 22 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'حمد' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'نعت', 1, 'quarter', 2 UNION ALL SELECT 3, 'ہجرتِ حبشہ', 0, 'quarter', 3 UNION ALL SELECT 4, 'ماں جی', 0, 'quarter', 4 UNION ALL SELECT 5, 'کافی', 0, 'quarter', 5 UNION ALL SELECT 6, 'رستم و سہراب', 0, 'quarter', 6 UNION ALL SELECT 7, 'محشر', 0, 'half', 7 UNION ALL SELECT 8, 'مینار', 0, 'half', 8 UNION ALL SELECT 9, 'سیر دوسرے درویش کی', 0, 'half', 9 UNION ALL SELECT 10, 'بہادر خان کی سرگزشت', 0, 'half', 10 UNION ALL SELECT 11, 'حکیم احسن اللہ خان', 0, 'half', 11 UNION ALL SELECT 12, 'نظریۂ پاکستان', 0, 'full', 12 UNION ALL SELECT 13, 'انسانِ کامل کی برکات', 0, 'full', 13 UNION ALL SELECT 14, 'داستان تیاری میں باغ کی', 0, 'full', 14 UNION ALL SELECT 15, 'نثار میں تیری گلیوں کے', 0, 'full', 15 UNION ALL SELECT 16, 'نئی نسل کا نوحہ', 0, 'full', 16 UNION ALL SELECT 17, 'میں روزے سے ہوں', 0, 'full', 17 UNION ALL SELECT 18, 'جگ میں آکر ادھر ادھر دیکھنا', 0, 'full', 18 UNION ALL SELECT 19, 'سب کہاں کچھ لالہ و گل میں نُمایاں ہوں گے', 0, 'full', 19 UNION ALL SELECT 20, 'ستاروں سے آگے جہاں اور بھی ہیں', 0, 'full', 20 UNION ALL SELECT 21, 'یہ فخر تو حاصل ہے بُرے ہیں کہ بھلے ہیں', 0, 'full', 21 UNION ALL SELECT 22, 'وہی خواب آنکھوں میں ڈال دے جو نشاطِ شامِ وصال دے', 0, 'full', 22) v ON 1=1
WHERE c.name='12' AND s.slug='urdu';
-- Class 12 Tarjuma-tul-Quran: 17 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Surah An-Nisa' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Surah Al-Maidah', 1, 'quarter', 2 UNION ALL SELECT 3, 'Surah An-Nur', 0, 'quarter', 3 UNION ALL SELECT 4, 'Surah Al-Ahzab', 0, 'quarter', 4 UNION ALL SELECT 5, 'Surah Muhammad', 0, 'quarter', 5 UNION ALL SELECT 6, 'Surah Al-Fath', 0, 'half', 6 UNION ALL SELECT 7, 'Surah Al-Hujurat', 0, 'half', 7 UNION ALL SELECT 8, 'Surah Al-Hadid', 0, 'half', 8 UNION ALL SELECT 9, 'Surah Al-Mujadalah', 0, 'half', 9 UNION ALL SELECT 10, 'Surah Al-Hashr', 0, 'full', 10 UNION ALL SELECT 11, 'Surah Al-Mumtahinah', 0, 'full', 11 UNION ALL SELECT 12, 'Surah As-Saff', 0, 'full', 12 UNION ALL SELECT 13, 'Surah Al-Jumuah', 0, 'full', 13 UNION ALL SELECT 14, 'Surah Al-Munafiqun', 0, 'full', 14 UNION ALL SELECT 15, 'Surah At-Taghabun', 0, 'full', 15 UNION ALL SELECT 16, 'Surah At-Talaq', 0, 'full', 16 UNION ALL SELECT 17, 'Surah At-Tahrim', 0, 'full', 17) v ON 1=1
WHERE c.name='12' AND s.slug='tarjuma-tul-quran';
-- Class 12 Pakistan Studies: 6 chapters
INSERT IGNORE INTO chapters (subject_id,number,title_en,is_free,syllabus_group,sort_order)
SELECT s.id, v.number, v.title_en, v.is_free, v.syllabus_group, v.sort_order
FROM subjects s JOIN classes c ON c.id=s.class_id
JOIN (SELECT 1 AS number, 'Islam and Pakistan' AS title_en, 1 AS is_free, 'quarter' AS syllabus_group, 1 AS sort_order UNION ALL SELECT 2, 'Constitutional and Political Development in Pakistan', 1, 'quarter', 2 UNION ALL SELECT 3, 'Pakistan''s Administrative System', 0, 'half', 3 UNION ALL SELECT 4, 'Resources and Economic Development of Pakistan', 0, 'full', 4 UNION ALL SELECT 5, 'Education, Sports and Tourism in Pakistan', 0, 'full', 5 UNION ALL SELECT 6, 'Pakistan and International Affairs', 0, 'full', 6) v ON 1=1
WHERE c.name='12' AND s.slug='pakistan-studies';

-- Total chapters seeded by section 2 (if none existed): 468

-- 3) Class 9 Physics: old-book titles -> new-book titles (same chapter numbers;
--    existing sample questions in chapters 1-2 stay valid).
UPDATE chapters ch JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id
SET ch.title_en = CASE ch.number
  WHEN 1 THEN 'Physical Quantities and Measurements'
  WHEN 2 THEN 'Kinematics'
  WHEN 3 THEN 'Dynamics'
  WHEN 4 THEN 'Turning Effects of Force'
  WHEN 5 THEN 'Work, Energy and Power'
  WHEN 6 THEN 'Mechanical Properties of Matter'
  WHEN 7 THEN 'Thermal Properties of Matter'
  WHEN 8 THEN 'Magnetism'
  WHEN 9 THEN 'Nature of Science'
  ELSE ch.title_en END
WHERE c.name='9' AND s.slug='physics';

-- 4) First 2 chapters free in every subject; fill any missing syllabus_group.
UPDATE chapters SET is_free=1 WHERE number<=2 AND is_free=0;
UPDATE chapters ch
JOIN (SELECT subject_id, COUNT(*) AS n FROM chapters GROUP BY subject_id) t ON t.subject_id=ch.subject_id
SET ch.syllabus_group = CASE
  WHEN ch.number <= GREATEST(1, CEIL(t.n/4)) THEN 'quarter'
  WHEN ch.number <= GREATEST(1, CEIL(t.n/2)) THEN 'half'
  ELSE 'full' END
WHERE ch.syllabus_group IS NULL;

-- 5) Patterns for every subject (English gets its 45/75-mark pattern names).

INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Chapter test 30 marks','chapter',10,5,5,2,2,30,40 FROM subjects s
WHERE s.slug<>'english'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='Chapter test 30 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Two-chapter test 40 marks','two_chapter',12,8,6,4,2,40,60 FROM subjects s
WHERE s.slug<>'english'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='Two-chapter test 40 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Quarter book test 60 marks','quarter',12,8,8,4,2,60,120 FROM subjects s
WHERE s.slug<>'english'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='Quarter book test 60 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Half book test 60 marks','half',15,10,8,5,3,60,150 FROM subjects s
WHERE s.slug<>'english'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='Half book test 60 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Full book test 60 marks','full',15,10,8,5,3,60,150 FROM subjects s
WHERE s.slug<>'english'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='Full book test 60 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'MCQ bank 15','mcq',15,0,0,0,0,15,20 FROM subjects s
WHERE s.slug<>'english'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='MCQ bank 15');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Chapter test 45 marks','chapter',10,5,5,2,2,45,60 FROM subjects s
WHERE s.slug='english'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='Chapter test 45 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Two-chapter test 60 marks','two_chapter',12,8,6,4,2,60,90 FROM subjects s
WHERE s.slug='english'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='Two-chapter test 60 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Quarter book test 75 marks','quarter',15,10,8,5,3,75,150 FROM subjects s
WHERE s.slug='english'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='Quarter book test 75 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Half book test 75 marks','half',15,10,8,5,3,75,180 FROM subjects s
WHERE s.slug='english'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='Half book test 75 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Full book test 75 marks','full',15,10,8,5,3,75,180 FROM subjects s
WHERE s.slug='english'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='Full book test 75 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'MCQ bank 15','mcq',15,0,0,0,0,15,20 FROM subjects s
WHERE s.slug='english'
AND NOT EXISTS (SELECT 1 FROM patterns p WHERE p.subject_id=s.id AND p.name='MCQ bank 15');

-- 6) Ready tests for every subject, generated from the chapters above.
--    Chapter-wise (free where the chapter is free), two-chapter pairs
--    (first pair free), quarter (free), half (free), full book (Pro).
--    Papers generate from the question bank by pattern until questions are
--    assigned in Admin > Ready Test Questions; empty chapters show a clear
--    "sawal nahi hain" message instead of a broken paper.
INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id,
  (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='chapter' ORDER BY p.id LIMIT 1),
  'chapter', JSON_ARRAY(ch.id),
  CONCAT(s.name,' Chapter ',ch.number,' Test'), ch.is_free, ch.number
FROM chapters ch JOIN subjects s ON s.id=ch.subject_id
WHERE NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id
                  AND rt.title=CONCAT(s.name,' Chapter ',ch.number,' Test'));

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id,
  (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='two_chapter' ORDER BY p.id LIMIT 1),
  'two_chapter', JSON_ARRAY(a.id,b.id),
  CONCAT(s.name,' Two-Chapter Test (Ch ',a.number,'-',b.number,')'),
  CASE WHEN a.number=1 THEN 1 ELSE 0 END, 100+a.number
FROM chapters a
JOIN chapters b ON b.subject_id=a.subject_id AND b.number=a.number+1
JOIN subjects s ON s.id=a.subject_id
WHERE MOD(a.number,2)=1
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id
                AND rt.title=CONCAT(s.name,' Two-Chapter Test (Ch ',a.number,'-',b.number,')'));

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id,
  (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='quarter' ORDER BY p.id LIMIT 1),
  'quarter',
  CONCAT('[',(SELECT GROUP_CONCAT(ch.id ORDER BY ch.number) FROM chapters ch
              WHERE ch.subject_id=s.id AND ch.syllabus_group='quarter'),']'),
  CONCAT(s.name,' Quarter Book Test'), 1, 900
FROM subjects s
WHERE EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group='quarter')
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id
                AND rt.title=CONCAT(s.name,' Quarter Book Test'));

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id,
  (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='half' ORDER BY p.id LIMIT 1),
  'half',
  CONCAT('[',(SELECT GROUP_CONCAT(ch.id ORDER BY ch.number) FROM chapters ch
              WHERE ch.subject_id=s.id AND ch.syllabus_group IN ('quarter','half')),']'),
  CONCAT(s.name,' Half Book Test'), 0, 901
FROM subjects s
WHERE EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group IN ('quarter','half'))
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id
                AND rt.title=CONCAT(s.name,' Half Book Test'));

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id,
  (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='full' ORDER BY p.id LIMIT 1),
  'full',
  CONCAT('[',(SELECT GROUP_CONCAT(ch.id ORDER BY ch.number) FROM chapters ch
              WHERE ch.subject_id=s.id),']'),
  CONCAT(s.name,' Full Book Test'), 0, 902
FROM subjects s
WHERE EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id)
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id
                AND rt.title=CONCAT(s.name,' Full Book Test'));

-- 7) Schedules table + Word limit (in case seed-phase2b.sql was never imported).
CREATE TABLE IF NOT EXISTS schedules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  class_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL DEFAULT 'Test Schedule',
  start_date DATE NOT NULL,
  category VARCHAR(30) NOT NULL DEFAULT 'chapter',
  skip_sundays TINYINT(1) NOT NULL DEFAULT 1,
  holidays_json TEXT NULL,
  subject_ids_json TEXT NULL,
  schedule_json TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_schedules_user (user_id, created_at),
  CONSTRAINT fk_schedules_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_schedules_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (setting_key,setting_value) VALUES ('word_daily_limit','5');


CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_attempts_email_ip_time (email, ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2nd Year placeholder titles fix: earlier import seeded 'Chapter N' titles
-- for Urdu/Tarjuma; INSERT IGNORE cannot rename them, so update only rows
-- still carrying a placeholder title (Admin-edited titles are untouched).
UPDATE chapters ch JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id
SET ch.title_en = CASE ch.number
  WHEN 1 THEN 'حمد'
  WHEN 2 THEN 'نعت'
  WHEN 3 THEN 'ہجرتِ حبشہ'
  WHEN 4 THEN 'ماں جی'
  WHEN 5 THEN 'کافی'
  WHEN 6 THEN 'رستم و سہراب'
  WHEN 7 THEN 'محشر'
  WHEN 8 THEN 'مینار'
  WHEN 9 THEN 'سیر دوسرے درویش کی'
  WHEN 10 THEN 'بہادر خان کی سرگزشت'
  WHEN 11 THEN 'حکیم احسن اللہ خان'
  WHEN 12 THEN 'نظریۂ پاکستان'
  WHEN 13 THEN 'انسانِ کامل کی برکات'
  WHEN 14 THEN 'داستان تیاری میں باغ کی'
  WHEN 15 THEN 'نثار میں تیری گلیوں کے'
  WHEN 16 THEN 'نئی نسل کا نوحہ'
  WHEN 17 THEN 'میں روزے سے ہوں'
  WHEN 18 THEN 'جگ میں آکر ادھر ادھر دیکھنا'
  WHEN 19 THEN 'سب کہاں کچھ لالہ و گل میں نُمایاں ہوں گے'
  WHEN 20 THEN 'ستاروں سے آگے جہاں اور بھی ہیں'
  WHEN 21 THEN 'یہ فخر تو حاصل ہے بُرے ہیں کہ بھلے ہیں'
  WHEN 22 THEN 'وہی خواب آنکھوں میں ڈال دے جو نشاطِ شامِ وصال دے'
  ELSE ch.title_en END
WHERE c.name='12' AND s.slug='urdu' AND ch.title_en LIKE 'Chapter %';
UPDATE chapters ch JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id
SET ch.title_en = CASE ch.number
  WHEN 1 THEN 'Surah An-Nisa'
  WHEN 2 THEN 'Surah Al-Maidah'
  WHEN 3 THEN 'Surah An-Nur'
  WHEN 4 THEN 'Surah Al-Ahzab'
  WHEN 5 THEN 'Surah Muhammad'
  WHEN 6 THEN 'Surah Al-Fath'
  WHEN 7 THEN 'Surah Al-Hujurat'
  WHEN 8 THEN 'Surah Al-Hadid'
  WHEN 9 THEN 'Surah Al-Mujadalah'
  WHEN 10 THEN 'Surah Al-Hashr'
  WHEN 11 THEN 'Surah Al-Mumtahinah'
  WHEN 12 THEN 'Surah As-Saff'
  WHEN 13 THEN 'Surah Al-Jumuah'
  WHEN 14 THEN 'Surah Al-Munafiqun'
  WHEN 15 THEN 'Surah At-Taghabun'
  WHEN 16 THEN 'Surah At-Talaq'
  WHEN 17 THEN 'Surah At-Tahrim'
  ELSE ch.title_en END
WHERE c.name='12' AND s.slug='tarjuma-tul-quran' AND ch.title_en LIKE 'Chapter %';

-- 2nd Year Urdu/Tarjuma chapter-count fix: if the earlier 459-chapter version
-- was imported first, its Quarter/Half/Full ready tests already exist, so the
-- NOT EXISTS guards in section 6 keep their old chapter lists and the newly
-- added chapters would be missing from those tests. Recompute the syllabus
-- groups for just these two subjects (same quarter/half rule as section 4),
-- then refresh those three ready tests' chapter lists. Idempotent: a fresh
-- import ends in the same state, and re-importing changes nothing further.
UPDATE chapters ch
JOIN subjects s ON s.id=ch.subject_id
JOIN classes c ON c.id=s.class_id
JOIN (SELECT subject_id, COUNT(*) AS n FROM chapters GROUP BY subject_id) t
  ON t.subject_id=ch.subject_id
SET ch.syllabus_group = CASE
  WHEN ch.number <= GREATEST(1, CEIL(t.n/4)) THEN 'quarter'
  WHEN ch.number <= GREATEST(1, CEIL(t.n/2)) THEN 'half'
  ELSE 'full' END
WHERE c.name='12' AND s.slug IN ('urdu','tarjuma-tul-quran');

UPDATE ready_tests rt
JOIN subjects s ON s.id=rt.subject_id
JOIN classes c ON c.id=s.class_id
SET rt.chapter_ids_json = CASE rt.category
  WHEN 'quarter' THEN CONCAT('[',(SELECT GROUP_CONCAT(ch.id ORDER BY ch.number)
    FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group='quarter'),']')
  WHEN 'half' THEN CONCAT('[',(SELECT GROUP_CONCAT(ch.id ORDER BY ch.number)
    FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group IN ('quarter','half')),']')
  ELSE CONCAT('[',(SELECT GROUP_CONCAT(ch.id ORDER BY ch.number)
    FROM chapters ch WHERE ch.subject_id=s.id),']') END
WHERE c.name='12' AND s.slug IN ('urdu','tarjuma-tul-quran')
  AND rt.category IN ('quarter','half','full');
