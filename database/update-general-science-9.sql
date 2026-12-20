-- New subject: General Science (Class 9) — 6 chapters, question bank, patterns, ready tests,
-- Smart Syllabus 2027 + official pairing scheme 2027.
-- Chapters (Punjab book): 1 Introduction and Role of Science, 2 Our Life and Chemistry,
-- 3 Biochemistry and Biotechnology, 4 Human Health, 5 Diseases – Causes and Prevention,
-- 6 Environment and Natural Resources. Chapter 1-2 free, baqi Pro.
-- Sawal PaperSetter.pk ke apne likhe hue hain (har chapter 10 MCQ + 5 short + 3 long, English + Urdu);
-- PECTAA model paper se koi sawal copy nahi. Smart Syllabus 2027 ke nikale topics par sawal nahi banaye.
-- Source (smart syllabus + pairing): PECTAA notification No. PECTAA/C&C Unit/2026/1255, 14.11.2026 (Annex-A).
-- Import AFTER schema.sql, seed data aur update-smart-syllabus-2027.sql (smart_syllabus table).
-- Safe to re-import (idempotent): har INSERT NOT EXISTS / INSERT IGNORE guard ke saath.
-- MariaDB compatible: koi CAST AS JSON nahi.

SET NAMES utf8mb4;

-- 1) Subject
INSERT INTO subjects (class_id, name, slug, sort_order)
SELECT c.id, 'General Science', 'general-science', 10 FROM classes c
WHERE c.name = '9' AND NOT EXISTS (SELECT 1 FROM subjects s WHERE s.class_id = c.id AND s.slug = 'general-science');

-- 2) Chapters (1-2 free; quarter = 1-2, half = 3, full = 4-6)

INSERT INTO chapters (subject_id, number, title_en, title_ur, is_free, syllabus_group, sort_order)
SELECT s.id, CAST(d.num AS UNSIGNED), d.te, d.tu, CAST(d.free AS UNSIGNED), d.grp, CAST(d.num AS UNSIGNED)
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT '1' AS num, 'Introduction and Role of Science' AS te, 'تعارف اور سائنس کا کردار' AS tu, '1' AS free, 'quarter' AS grp
    UNION ALL SELECT '2', 'Our Life and Chemistry', 'ہماری زندگی اور کیمیا', '1', 'quarter'
    UNION ALL SELECT '3', 'Biochemistry and Biotechnology', 'حیاتیاتی کیمیا اور بائیوٹیکنالوجی', '0', 'half'
    UNION ALL SELECT '4', 'Human Health', 'انسانی صحت', '0', 'full'
    UNION ALL SELECT '5', 'Diseases – Causes and Prevention', 'بیماریاں: وجوہات اور بچاؤ', '0', 'full'
    UNION ALL SELECT '6', 'Environment and Natural Resources', 'ماحول اور قدرتی وسائل', '0', 'full'
) d
WHERE s.slug = 'general-science'
  AND NOT EXISTS (SELECT 1 FROM chapters x WHERE x.subject_id = s.id AND x.number = CAST(d.num AS UNSIGNED));

-- 3) Questions (guard: chapter + text_en)
INSERT INTO questions (chapter_id, type, marks, text_en, text_ur, options_json, correct_option, is_exercise, is_active)
SELECT ch.id, d.qtype, CAST(d.marks AS DECIMAL(5,2)), d.en, d.ur, NULLIF(d.opts, ''), NULLIF(d.ans, ''), 0, 1
FROM chapters ch JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'general-science'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'mcq' AS qtype, '1.00' AS marks, 'The word "science" comes from the Latin word "scientia", which means:' AS en, 'لفظ "سائنس" لاطینی لفظ "سائنشیا" سے نکلا ہے، جس کا مطلب ہے:' AS ur, '{"A": {"en": "Knowledge", "ur": "علم"}, "B": {"en": "Experiment", "ur": "تجربہ"}, "C": {"en": "Nature", "ur": "فطرت"}, "D": {"en": "Power", "ur": "طاقت"}}' AS opts, 'A' AS ans
    UNION ALL SELECT 'mcq', '1.00', 'Which branch of science deals with the study of living things?', 'سائنس کی کون سی شاخ جانداروں کا مطالعہ کرتی ہے؟', '{"A": {"en": "Physics", "ur": "طبیعیات"}, "B": {"en": "Chemistry", "ur": "کیمیا"}, "C": {"en": "Biology", "ur": "حیاتیات"}, "D": {"en": "Astronomy", "ur": "فلکیات"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'Ibn-ul-Haitham is famous for his work in:', 'ابن الہیثم کس شعبے میں اپنے کام کی وجہ سے مشہور ہیں؟', '{"A": {"en": "Medicine", "ur": "طب"}, "B": {"en": "Algebra", "ur": "الجبرا"}, "C": {"en": "Optics", "ur": "بصریات"}, "D": {"en": "Chemistry", "ur": "کیمیا"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'Jabir bin Hayyan is known as the father of:', 'جابر بن حیان کو کس علم کا بانی کہا جاتا ہے؟', '{"A": {"en": "Physics", "ur": "طبیعیات"}, "B": {"en": "Chemistry", "ur": "کیمیا"}, "C": {"en": "Algebra", "ur": "الجبرا"}, "D": {"en": "Medicine", "ur": "طب"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'The famous medical book "Al-Qanoon fil Tib" was written by:', 'طب کی مشہور کتاب "القانون فی الطب" کس نے لکھی؟', '{"A": {"en": "Al-Razi", "ur": "الرازی"}, "B": {"en": "Ibn-e-Sina", "ur": "ابن سینا"}, "C": {"en": "Al-Khwarizmi", "ur": "الخوارزمی"}, "D": {"en": "Jabir bin Hayyan", "ur": "جابر بن حیان"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Al-Khwarizmi is famous for his work in:', 'الخوارزمی کس شعبے میں اپنے کام کی وجہ سے مشہور ہیں؟', '{"A": {"en": "Botany", "ur": "نباتیات"}, "B": {"en": "Chemistry", "ur": "کیمیا"}, "C": {"en": "Optics", "ur": "بصریات"}, "D": {"en": "Mathematics", "ur": "ریاضی"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'The first step of the scientific method is:', 'سائنسی طریقۂ کار کا پہلا مرحلہ ہے:', '{"A": {"en": "Observation", "ur": "مشاہدہ"}, "B": {"en": "Experiment", "ur": "تجربہ"}, "C": {"en": "Theory", "ur": "نظریہ"}, "D": {"en": "Law", "ur": "قانون"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'A tentative explanation of an observation is called a:', 'کسی مشاہدے کی عارضی وضاحت کو کہتے ہیں:', '{"A": {"en": "Law", "ur": "قانون"}, "B": {"en": "Hypothesis", "ur": "مفروضہ"}, "C": {"en": "Theory", "ur": "نظریہ"}, "D": {"en": "Fact", "ur": "حقیقت"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'A hypothesis that is supported by many experiments becomes a:', 'جو مفروضہ بہت سے تجربات سے درست ثابت ہو جائے وہ بن جاتا ہے:', '{"A": {"en": "Observation", "ur": "مشاہدہ"}, "B": {"en": "Question", "ur": "سوال"}, "C": {"en": "Theory", "ur": "نظریہ"}, "D": {"en": "Guess", "ur": "اندازہ"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'Abu Bakr Al-Razi was a famous:', 'ابوبکر الرازی ایک مشہور ___ تھے:', '{"A": {"en": "Astronomer", "ur": "ماہرِ فلکیات"}, "B": {"en": "Geographer", "ur": "جغرافیہ دان"}, "C": {"en": "Mathematician", "ur": "ریاضی دان"}, "D": {"en": "Physician", "ur": "طبیب"}}', 'D'
    UNION ALL SELECT 'short', '2.00', 'Define science and name its two main branches.', 'سائنس کی تعریف کریں اور اس کی دو بڑی شاخوں کے نام لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write any two contributions of Jabir bin Hayyan.', 'جابر بن حیان کے کوئی دو کارنامے لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is a hypothesis? Give an example.', 'مفروضہ کیا ہے؟ ایک مثال دیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Differentiate between a theory and a scientific law.', 'نظریہ اور سائنسی قانون میں فرق بیان کریں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Why is Ibn-ul-Haitham called the father of optics?', 'ابن الہیثم کو بابائے بصریات کیوں کہا جاتا ہے؟', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the steps of the scientific method with the help of an example.', 'سائنسی طریقۂ کار کے مراحل ایک مثال کی مدد سے بیان کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Write a note on the contributions of Muslim scientists in medicine and chemistry.', 'طب اور کیمیا میں مسلمان سائنس دانوں کی خدمات پر نوٹ لکھیں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Explain the main branches of science and the subject matter of each.', 'سائنس کی بڑی شاخوں اور ہر ایک کے موضوع کی وضاحت کریں۔', '', ''
) d
WHERE ch.number = 1
  AND NOT EXISTS (SELECT 1 FROM questions x WHERE x.chapter_id = ch.id AND x.text_en = d.en);

INSERT INTO questions (chapter_id, type, marks, text_en, text_ur, options_json, correct_option, is_exercise, is_active)
SELECT ch.id, d.qtype, CAST(d.marks AS DECIMAL(5,2)), d.en, d.ur, NULLIF(d.opts, ''), NULLIF(d.ans, ''), 0, 1
FROM chapters ch JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'general-science'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'mcq' AS qtype, '1.00' AS marks, 'The percentage of nitrogen in air by volume is about:' AS en, 'حجم کے لحاظ سے ہوا میں نائٹروجن کی مقدار تقریباً ہے:' AS ur, '{"A": {"en": "21%", "ur": "21%"}, "B": {"en": "78%", "ur": "78%"}, "C": {"en": "1%", "ur": "1%"}, "D": {"en": "50%", "ur": "50%"}}' AS opts, 'B' AS ans
    UNION ALL SELECT 'mcq', '1.00', 'The percentage of oxygen in air by volume is about:', 'حجم کے لحاظ سے ہوا میں آکسیجن کی مقدار تقریباً ہے:', '{"A": {"en": "78%", "ur": "78%"}, "B": {"en": "0.03%", "ur": "0.03%"}, "C": {"en": "21%", "ur": "21%"}, "D": {"en": "9%", "ur": "9%"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'The ozone layer protects us from:', 'اوزون کی تہ ہمیں کس سے بچاتی ہے؟', '{"A": {"en": "Infrared rays", "ur": "انفراریڈ شعاعیں"}, "B": {"en": "Ultraviolet rays", "ur": "بالائے بنفشی شعاعیں"}, "C": {"en": "Radio waves", "ur": "ریڈیائی لہریں"}, "D": {"en": "Visible light", "ur": "نظر آنے والی روشنی"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'The chemical formula of water is:', 'پانی کا کیمیائی فارمولا ہے:', '{"A": {"en": "H2O", "ur": "H2O"}, "B": {"en": "H2O2", "ur": "H2O2"}, "C": {"en": "HO", "ur": "HO"}, "D": {"en": "H3O", "ur": "H3O"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'Hardness of water is caused by the salts of:', 'پانی کی سختی کن کے نمکیات کی وجہ سے ہوتی ہے؟', '{"A": {"en": "Sodium and potassium", "ur": "سوڈیم اور پوٹاشیم"}, "B": {"en": "Calcium and magnesium", "ur": "کیلشیم اور میگنیشیم"}, "C": {"en": "Iron and copper", "ur": "لوہا اور تانبا"}, "D": {"en": "Silver and gold", "ur": "چاندی اور سونا"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Most compounds of carbon (except a few like CO2) are called:', 'کاربن کے زیادہ تر مرکبات (CO2 جیسے چند کے سوا) کہلاتے ہیں:', '{"A": {"en": "Inorganic compounds", "ur": "غیر نامیاتی مرکبات"}, "B": {"en": "Organic compounds", "ur": "نامیاتی مرکبات"}, "C": {"en": "Ionic salts", "ur": "آئنی نمکیات"}, "D": {"en": "Metallic compounds", "ur": "دھاتی مرکبات"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Urea is mainly used as a:', 'یوریا زیادہ تر کس طور پر استعمال ہوتی ہے؟', '{"A": {"en": "Fuel", "ur": "ایندھن"}, "B": {"en": "Medicine", "ur": "دوا"}, "C": {"en": "Paint", "ur": "رنگ"}, "D": {"en": "Fertilizer", "ur": "کھاد"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'Soap is made by the reaction of oil or fat with:', 'صابن تیل یا چکنائی کے کس کے ساتھ تعامل سے بنتا ہے؟', '{"A": {"en": "Hydrochloric acid", "ur": "ہائیڈروکلورک ایسڈ"}, "B": {"en": "Sodium hydroxide", "ur": "سوڈیم ہائیڈرو آکسائیڈ"}, "C": {"en": "Carbon dioxide", "ur": "کاربن ڈائی آکسائیڈ"}, "D": {"en": "Common salt", "ur": "عام نمک"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'The main raw material of glass is:', 'شیشے کا بنیادی خام مال ہے:', '{"A": {"en": "Clay", "ur": "مٹی"}, "B": {"en": "Coal", "ur": "کوئلہ"}, "C": {"en": "Sand (silica)", "ur": "ریت (سلیکا)"}, "D": {"en": "Sugar", "ur": "چینی"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'Cement is made by heating limestone with:', 'سیمنٹ چونے کے پتھر کو کس کے ساتھ گرم کر کے بنایا جاتا ہے؟', '{"A": {"en": "Clay", "ur": "مٹی"}, "B": {"en": "Salt", "ur": "نمک"}, "C": {"en": "Sugar", "ur": "چینی"}, "D": {"en": "Wood", "ur": "لکڑی"}}', 'A'
    UNION ALL SELECT 'short', '2.00', 'Name the main gases of air with their approximate percentages.', 'ہوا کی اہم گیسوں کے نام ان کی تقریبی فیصد مقدار کے ساتھ لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is the importance of the ozone layer?', 'اوزون کی تہ کی کیا اہمیت ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Differentiate between hard water and soft water.', 'سخت پانی اور نرم پانی میں فرق بیان کریں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write two uses of fertilizers and one harmful effect of their excessive use.', 'کھادوں کے دو استعمال اور ان کے زیادہ استعمال کا ایک نقصان لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What are organic compounds? Give two examples.', 'نامیاتی مرکبات کیا ہیں؟ دو مثالیں دیں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the composition of air and the importance of oxygen and nitrogen for life.', 'ہوا کی ترکیب اور زندگی کے لیے آکسیجن اور نائٹروجن کی اہمیت بیان کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'What is hard water? Explain its causes and the methods to remove hardness.', 'سخت پانی کیا ہے؟ اس کی وجوہات اور سختی دور کرنے کے طریقے بیان کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Explain the role of chemistry in our daily life with reference to soap, fertilizers, glass and cement.', 'صابن، کھاد، شیشہ اور سیمنٹ کے حوالے سے ہماری روزمرہ زندگی میں کیمیا کے کردار کی وضاحت کریں۔', '', ''
) d
WHERE ch.number = 2
  AND NOT EXISTS (SELECT 1 FROM questions x WHERE x.chapter_id = ch.id AND x.text_en = d.en);

INSERT INTO questions (chapter_id, type, marks, text_en, text_ur, options_json, correct_option, is_exercise, is_active)
SELECT ch.id, d.qtype, CAST(d.marks AS DECIMAL(5,2)), d.en, d.ur, NULLIF(d.opts, ''), NULLIF(d.ans, ''), 0, 1
FROM chapters ch JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'general-science'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'mcq' AS qtype, '1.00' AS marks, 'The study of chemical reactions taking place in living organisms is called:' AS en, 'جانداروں میں ہونے والے کیمیائی تعاملات کے مطالعے کو کہتے ہیں:' AS ur, '{"A": {"en": "Biochemistry", "ur": "حیاتیاتی کیمیا"}, "B": {"en": "Biophysics", "ur": "حیاتیاتی طبیعیات"}, "C": {"en": "Ecology", "ur": "ماحولیات"}, "D": {"en": "Geology", "ur": "ارضیات"}}' AS opts, 'A' AS ans
    UNION ALL SELECT 'mcq', '1.00', 'Carbohydrates are made up of carbon, hydrogen and:', 'کاربوہائیڈریٹس کاربن، ہائیڈروجن اور کس سے مل کر بنتے ہیں؟', '{"A": {"en": "Nitrogen", "ur": "نائٹروجن"}, "B": {"en": "Oxygen", "ur": "آکسیجن"}, "C": {"en": "Sulphur", "ur": "سلفر"}, "D": {"en": "Phosphorus", "ur": "فاسفورس"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Glucose is an example of a:', 'گلوکوز کس کی مثال ہے؟', '{"A": {"en": "Protein", "ur": "پروٹین"}, "B": {"en": "Lipid", "ur": "لپڈ"}, "C": {"en": "Monosaccharide", "ur": "مونوسیکرائیڈ"}, "D": {"en": "Nucleic acid", "ur": "نیوکلیک ایسڈ"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'Proteins are made up of:', 'پروٹینز کس سے مل کر بنتی ہیں؟', '{"A": {"en": "Fatty acids", "ur": "فیٹی ایسڈز"}, "B": {"en": "Glucose units", "ur": "گلوکوز کی اکائیاں"}, "C": {"en": "Nucleotides", "ur": "نیوکلیوٹائیڈز"}, "D": {"en": "Amino acids", "ur": "امائنو ایسڈز"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'The hereditary material in most living organisms is:', 'زیادہ تر جانداروں میں موروثی مادہ ہے:', '{"A": {"en": "DNA", "ur": "ڈی این اے"}, "B": {"en": "Starch", "ur": "نشاستہ"}, "C": {"en": "Fat", "ur": "چکنائی"}, "D": {"en": "Glycogen", "ur": "گلائکوجن"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'Which blood cells fight against germs?', 'خون کے کون سے خلیے جراثیم کا مقابلہ کرتے ہیں؟', '{"A": {"en": "Red blood cells", "ur": "سرخ خونی خلیے"}, "B": {"en": "White blood cells", "ur": "سفید خونی خلیے"}, "C": {"en": "Platelets", "ur": "پلیٹ لیٹس"}, "D": {"en": "Plasma", "ur": "پلازما"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Blood clotting is helped by:', 'خون جمنے میں کون مدد دیتے ہیں؟', '{"A": {"en": "Red blood cells", "ur": "سرخ خونی خلیے"}, "B": {"en": "White blood cells", "ur": "سفید خونی خلیے"}, "C": {"en": "Platelets", "ur": "پلیٹ لیٹس"}, "D": {"en": "Water", "ur": "پانی"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'The liquid part of blood is called:', 'خون کا مائع حصہ کہلاتا ہے:', '{"A": {"en": "Lymph", "ur": "لمف"}, "B": {"en": "Haemoglobin", "ur": "ہیموگلوبن"}, "C": {"en": "Platelets", "ur": "پلیٹ لیٹس"}, "D": {"en": "Plasma", "ur": "پلازما"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'Insulin for diabetic patients is now produced by:', 'شوگر کے مریضوں کے لیے انسولین اب کس کے ذریعے بنائی جاتی ہے؟', '{"A": {"en": "Plants only", "ur": "صرف پودے"}, "B": {"en": "Genetically engineered bacteria", "ur": "جینیاتی طور پر تبدیل شدہ بیکٹیریا"}, "C": {"en": "Volcanoes", "ur": "آتش فشاں"}, "D": {"en": "Sea water", "ur": "سمندری پانی"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Yogurt is made from milk with the help of:', 'دہی دودھ سے کس کی مدد سے بنتا ہے؟', '{"A": {"en": "Viruses", "ur": "وائرس"}, "B": {"en": "Algae", "ur": "الجی"}, "C": {"en": "Bacteria", "ur": "بیکٹیریا"}, "D": {"en": "Mosses", "ur": "موسز"}}', 'C'
    UNION ALL SELECT 'short', '2.00', 'Define biochemistry.', 'حیاتیاتی کیمیا (بائیو کیمسٹری) کی تعریف کریں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write two functions of proteins in our body.', 'ہمارے جسم میں پروٹینز کے دو افعال لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What are the components of blood?', 'خون کے اجزا کون سے ہیں؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is meant by the ABO blood group system?', 'اے بی او بلڈ گروپ نظام سے کیا مراد ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Define biotechnology and give two of its uses.', 'بائیوٹیکنالوجی کی تعریف کریں اور اس کے دو استعمال لکھیں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe carbohydrates, proteins and lipids with their functions in the body.', 'کاربوہائیڈریٹس، پروٹینز اور لپڈز کو جسم میں ان کے افعال کے ساتھ بیان کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Write a detailed note on blood groups and the importance of blood transfusion.', 'بلڈ گروپس اور انتقالِ خون کی اہمیت پر تفصیلی نوٹ لکھیں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Explain the uses of biotechnology in medicine, agriculture and industry.', 'طب، زراعت اور صنعت میں بائیوٹیکنالوجی کے استعمالات کی وضاحت کریں۔', '', ''
) d
WHERE ch.number = 3
  AND NOT EXISTS (SELECT 1 FROM questions x WHERE x.chapter_id = ch.id AND x.text_en = d.en);

INSERT INTO questions (chapter_id, type, marks, text_en, text_ur, options_json, correct_option, is_exercise, is_active)
SELECT ch.id, d.qtype, CAST(d.marks AS DECIMAL(5,2)), d.en, d.ur, NULLIF(d.opts, ''), NULLIF(d.ans, ''), 0, 1
FROM chapters ch JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'general-science'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'mcq' AS qtype, '1.00' AS marks, 'Deficiency of vitamin C causes:' AS en, 'وٹامن سی کی کمی سے ہوتا ہے:' AS ur, '{"A": {"en": "Rickets", "ur": "رکٹس"}, "B": {"en": "Night blindness", "ur": "رتوندی"}, "C": {"en": "Scurvy", "ur": "اسکروی"}, "D": {"en": "Beriberi", "ur": "بیری بیری"}}' AS opts, 'C' AS ans
    UNION ALL SELECT 'mcq', '1.00', 'Night blindness is caused by the deficiency of vitamin:', 'رتوندی کس وٹامن کی کمی سے ہوتی ہے؟', '{"A": {"en": "A", "ur": "اے"}, "B": {"en": "B1", "ur": "بی ون"}, "C": {"en": "C", "ur": "سی"}, "D": {"en": "K", "ur": "کے"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'Deficiency of iron in the diet causes:', 'خوراک میں آئرن کی کمی سے ہوتا ہے:', '{"A": {"en": "Goitre", "ur": "گلہڑ"}, "B": {"en": "Anaemia", "ur": "خون کی کمی (انیمیا)"}, "C": {"en": "Scurvy", "ur": "اسکروی"}, "D": {"en": "Rickets", "ur": "رکٹس"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Goitre is caused by the deficiency of:', 'گلہڑ کس کی کمی سے ہوتا ہے؟', '{"A": {"en": "Calcium", "ur": "کیلشیم"}, "B": {"en": "Iron", "ur": "آئرن"}, "C": {"en": "Sodium", "ur": "سوڈیم"}, "D": {"en": "Iodine", "ur": "آیوڈین"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'Which nutrient is the main source of energy for the body?', 'جسم کے لیے توانائی کا بڑا ذریعہ کون سا غذائی جز ہے؟', '{"A": {"en": "Carbohydrates", "ur": "کاربوہائیڈریٹس"}, "B": {"en": "Vitamins", "ur": "وٹامنز"}, "C": {"en": "Minerals", "ur": "نمکیات"}, "D": {"en": "Water", "ur": "پانی"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'Which vitamin helps in blood clotting?', 'کون سا وٹامن خون جمنے میں مدد دیتا ہے؟', '{"A": {"en": "Vitamin A", "ur": "وٹامن اے"}, "B": {"en": "Vitamin C", "ur": "وٹامن سی"}, "C": {"en": "Vitamin K", "ur": "وٹامن کے"}, "D": {"en": "Vitamin D", "ur": "وٹامن ڈی"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'Calcium is important for strong:', 'کیلشیم کس کی مضبوطی کے لیے ضروری ہے؟', '{"A": {"en": "Hair", "ur": "بال"}, "B": {"en": "Bones and teeth", "ur": "ہڈیاں اور دانت"}, "C": {"en": "Eyes", "ur": "آنکھیں"}, "D": {"en": "Skin colour", "ur": "جلد کی رنگت"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Proteins are needed in the body mainly for:', 'جسم کو پروٹینز زیادہ تر کس لیے درکار ہوتی ہیں؟', '{"A": {"en": "Producing heat only", "ur": "صرف حرارت پیدا کرنے کے لیے"}, "B": {"en": "Vision", "ur": "بینائی کے لیے"}, "C": {"en": "Storing water", "ur": "پانی ذخیرہ کرنے کے لیے"}, "D": {"en": "Growth and repair", "ur": "نشوونما اور مرمت کے لیے"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'Beriberi is caused by the deficiency of vitamin:', 'بیری بیری کس وٹامن کی کمی سے ہوتی ہے؟', '{"A": {"en": "C", "ur": "سی"}, "B": {"en": "B1", "ur": "بی ون"}, "C": {"en": "A", "ur": "اے"}, "D": {"en": "D", "ur": "ڈی"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Smoking mainly damages the:', 'تمباکو نوشی زیادہ تر کس کو نقصان پہنچاتی ہے؟', '{"A": {"en": "Lungs", "ur": "پھیپھڑوں"}, "B": {"en": "Ears", "ur": "کانوں"}, "C": {"en": "Nails", "ur": "ناخنوں"}, "D": {"en": "Hair", "ur": "بالوں"}}', 'A'
    UNION ALL SELECT 'short', '2.00', 'What is meant by good health?', 'اچھی صحت سے کیا مراد ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Name two water-soluble and two fat-soluble vitamins.', 'پانی میں حل ہونے والے دو اور چکنائی میں حل ہونے والے دو وٹامنز کے نام لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write the deficiency diseases of vitamin A and vitamin D.', 'وٹامن اے اور وٹامن ڈی کی کمی سے ہونے والی بیماریاں لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Why are minerals important for our body? Give two examples.', 'ہمارے جسم کے لیے نمکیات کیوں ضروری ہیں؟ دو مثالیں دیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write two harmful effects of smoking.', 'تمباکو نوشی کے دو نقصانات لکھیں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the major vitamins, their sources and deficiency diseases.', 'اہم وٹامنز، ان کے ذرائع اور کمی سے ہونے والی بیماریاں بیان کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Explain the importance of calcium, iron and iodine for human health.', 'انسانی صحت کے لیے کیلشیم، آئرن اور آیوڈین کی اہمیت بیان کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the harmful effects of smoking and drug addiction on human health.', 'انسانی صحت پر تمباکو نوشی اور منشیات کے نقصان دہ اثرات بیان کریں۔', '', ''
) d
WHERE ch.number = 4
  AND NOT EXISTS (SELECT 1 FROM questions x WHERE x.chapter_id = ch.id AND x.text_en = d.en);

INSERT INTO questions (chapter_id, type, marks, text_en, text_ur, options_json, correct_option, is_exercise, is_active)
SELECT ch.id, d.qtype, CAST(d.marks AS DECIMAL(5,2)), d.en, d.ur, NULLIF(d.opts, ''), NULLIF(d.ans, ''), 0, 1
FROM chapters ch JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'general-science'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'mcq' AS qtype, '1.00' AS marks, 'Diseases that spread from one person to another are called:' AS en, 'جو بیماریاں ایک شخص سے دوسرے کو لگتی ہیں انہیں کہتے ہیں:' AS ur, '{"A": {"en": "Communicable diseases", "ur": "متعدی بیماریاں"}, "B": {"en": "Non-communicable diseases", "ur": "غیر متعدی بیماریاں"}, "C": {"en": "Hereditary diseases", "ur": "موروثی بیماریاں"}, "D": {"en": "Deficiency diseases", "ur": "کمی کی بیماریاں"}}' AS opts, 'A' AS ans
    UNION ALL SELECT 'mcq', '1.00', 'Malaria is caused by:', 'ملیریا کس سے ہوتا ہے؟', '{"A": {"en": "Bacteria", "ur": "بیکٹیریا"}, "B": {"en": "Virus", "ur": "وائرس"}, "C": {"en": "Plasmodium", "ur": "پلازموڈیم"}, "D": {"en": "Fungus", "ur": "پھپھوندی"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'Malaria spreads through the bite of the female:', 'ملیریا کس کی مادہ کے کاٹنے سے پھیلتا ہے؟', '{"A": {"en": "Housefly", "ur": "گھریلو مکھی"}, "B": {"en": "Anopheles mosquito", "ur": "اینوفلیز مچھر"}, "C": {"en": "Sand fly", "ur": "ریت کی مکھی"}, "D": {"en": "Bed bug", "ur": "کھٹمل"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Dengue fever is spread by the:', 'ڈینگی بخار کس کے ذریعے پھیلتا ہے؟', '{"A": {"en": "Rats", "ur": "چوہوں"}, "B": {"en": "Contaminated water", "ur": "آلودہ پانی"}, "C": {"en": "Housefly", "ur": "گھریلو مکھی"}, "D": {"en": "Aedes mosquito", "ur": "ایڈیز مچھر"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'Tuberculosis is caused by:', 'تپ دق کس سے ہوتی ہے؟', '{"A": {"en": "Bacteria", "ur": "بیکٹیریا"}, "B": {"en": "Virus", "ur": "وائرس"}, "C": {"en": "Protozoa", "ur": "پروٹوزوآ"}, "D": {"en": "Worms", "ur": "کیڑے"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'Which disease mainly affects the liver?', 'کون سی بیماری زیادہ تر جگر کو متاثر کرتی ہے؟', '{"A": {"en": "Polio", "ur": "پولیو"}, "B": {"en": "Tuberculosis", "ur": "تپ دق"}, "C": {"en": "Hepatitis", "ur": "ہیپاٹائٹس"}, "D": {"en": "Malaria", "ur": "ملیریا"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'Polio is caused by a:', 'پولیو کس سے ہوتا ہے؟', '{"A": {"en": "Bacterium", "ur": "بیکٹیریم"}, "B": {"en": "Virus", "ur": "وائرس"}, "C": {"en": "Fungus", "ur": "پھپھوندی"}, "D": {"en": "Protozoan", "ur": "پروٹوزوآن"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Typhoid usually spreads through:', 'ٹائیفائیڈ عموماً کس کے ذریعے پھیلتا ہے؟', '{"A": {"en": "Mosquito bite", "ur": "مچھر کے کاٹنے سے"}, "B": {"en": "Shaking hands", "ur": "ہاتھ ملانے سے"}, "C": {"en": "Sunlight", "ur": "دھوپ سے"}, "D": {"en": "Contaminated food and water", "ur": "آلودہ خوراک اور پانی سے"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'Hepatitis B mainly spreads through:', 'ہیپاٹائٹس بی زیادہ تر کس ذریعے سے پھیلتا ہے؟', '{"A": {"en": "Infected blood and used syringes", "ur": "متاثرہ خون اور استعمال شدہ سرنجیں"}, "B": {"en": "Mosquito bite", "ur": "مچھر کا کاٹنا"}, "C": {"en": "Eating vegetables", "ur": "سبزیاں کھانا"}, "D": {"en": "Sunlight", "ur": "دھوپ"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'Vaccination protects the body by producing:', 'ویکسینیشن جسم میں کیا پیدا کر کے حفاظت کرتی ہے؟', '{"A": {"en": "Hormones", "ur": "ہارمونز"}, "B": {"en": "Enzymes", "ur": "خامرے"}, "C": {"en": "Antibodies", "ur": "اینٹی باڈیز"}, "D": {"en": "Vitamins", "ur": "وٹامنز"}}', 'C'
    UNION ALL SELECT 'short', '2.00', 'Differentiate between communicable and non-communicable diseases.', 'متعدی اور غیر متعدی بیماریوں میں فرق بیان کریں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write the cause and two symptoms of malaria.', 'ملیریا کی وجہ اور دو علامات لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'How can we prevent dengue fever?', 'ڈینگی بخار سے کیسے بچا جا سکتا ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is vaccination? Why is it important for children?', 'ویکسینیشن کیا ہے؟ یہ بچوں کے لیے کیوں ضروری ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Name two diseases caused by viruses and two caused by bacteria.', 'وائرس سے ہونے والی دو اور بیکٹیریا سے ہونے والی دو بیماریوں کے نام لکھیں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the cause, symptoms and prevention of tuberculosis.', 'تپ دق کی وجہ، علامات اور بچاؤ بیان کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Write a note on hepatitis: its types, modes of spread and prevention.', 'ہیپاٹائٹس پر نوٹ لکھیں: اس کی اقسام، پھیلنے کے طریقے اور بچاؤ۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Explain the role of vaccination and cleanliness in the prevention of diseases.', 'بیماریوں سے بچاؤ میں ویکسینیشن اور صفائی کے کردار کی وضاحت کریں۔', '', ''
) d
WHERE ch.number = 5
  AND NOT EXISTS (SELECT 1 FROM questions x WHERE x.chapter_id = ch.id AND x.text_en = d.en);

INSERT INTO questions (chapter_id, type, marks, text_en, text_ur, options_json, correct_option, is_exercise, is_active)
SELECT ch.id, d.qtype, CAST(d.marks AS DECIMAL(5,2)), d.en, d.ur, NULLIF(d.opts, ''), NULLIF(d.ans, ''), 0, 1
FROM chapters ch JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'general-science'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'mcq' AS qtype, '1.00' AS marks, 'Which gas is mainly responsible for the greenhouse effect?' AS en, 'گرین ہاؤس اثر کی بڑی ذمہ دار کون سی گیس ہے؟' AS ur, '{"A": {"en": "Carbon dioxide", "ur": "کاربن ڈائی آکسائیڈ"}, "B": {"en": "Oxygen", "ur": "آکسیجن"}, "C": {"en": "Nitrogen", "ur": "نائٹروجن"}, "D": {"en": "Helium", "ur": "ہیلیم"}}' AS opts, 'A' AS ans
    UNION ALL SELECT 'mcq', '1.00', 'The ozone layer is being damaged mainly by:', 'اوزون کی تہ کو زیادہ تر کس سے نقصان پہنچ رہا ہے؟', '{"A": {"en": "Oxygen", "ur": "آکسیجن"}, "B": {"en": "Chlorofluorocarbons (CFCs)", "ur": "کلوروفلورو کاربنز (سی ایف سی)"}, "C": {"en": "Water vapour", "ur": "آبی بخارات"}, "D": {"en": "Nitrogen", "ur": "نائٹروجن"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Sunlight and wind are examples of:', 'دھوپ اور ہوا کس کی مثالیں ہیں؟', '{"A": {"en": "Pollutants", "ur": "آلودگی پھیلانے والے مادے"}, "B": {"en": "Minerals", "ur": "معدنیات"}, "C": {"en": "Non-renewable resources", "ur": "ناقابلِ تجدید وسائل"}, "D": {"en": "Renewable resources", "ur": "قابلِ تجدید وسائل"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'Rain that contains acids due to air pollution is called:', 'فضائی آلودگی کی وجہ سے تیزاب والی بارش کو کہتے ہیں:', '{"A": {"en": "Fresh rain", "ur": "تازہ بارش"}, "B": {"en": "Hail", "ur": "اولے"}, "C": {"en": "Acid rain", "ur": "تیزابی بارش"}, "D": {"en": "Snow", "ur": "برف"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'The increase in the average temperature of the Earth is called:', 'زمین کے اوسط درجۂ حرارت میں اضافے کو کہتے ہیں:', '{"A": {"en": "Ozone depletion", "ur": "اوزون کی کمی"}, "B": {"en": "Global warming", "ur": "گلوبل وارمنگ"}, "C": {"en": "Soil erosion", "ur": "زمین کا کٹاؤ"}, "D": {"en": "Deforestation", "ur": "جنگلات کی کٹائی"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Cutting down forests on a large scale is called:', 'بڑے پیمانے پر جنگلات کاٹنے کو کہتے ہیں:', '{"A": {"en": "Deforestation", "ur": "جنگلات کی کٹائی"}, "B": {"en": "Afforestation", "ur": "شجرکاری"}, "C": {"en": "Irrigation", "ur": "آب پاشی"}, "D": {"en": "Reclamation", "ur": "زمین کی بحالی"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'The loudness of noise is measured in:', 'شور کی شدت کس اکائی میں ناپی جاتی ہے؟', '{"A": {"en": "Kelvin", "ur": "کیلون"}, "B": {"en": "Newton", "ur": "نیوٹن"}, "C": {"en": "Decibel", "ur": "ڈیسی بل"}, "D": {"en": "Joule", "ur": "جول"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'All living organisms and their physical surroundings together form an:', 'تمام جاندار اور ان کا طبعی ماحول مل کر کیا بناتے ہیں؟', '{"A": {"en": "Organ", "ur": "عضو"}, "B": {"en": "Tissue", "ur": "بافت"}, "C": {"en": "Cell", "ur": "خلیہ"}, "D": {"en": "Ecosystem", "ur": "ماحولیاتی نظام"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'Which of these is a major source of water pollution?', 'ان میں سے آبی آلودگی کا بڑا ذریعہ کون سا ہے؟', '{"A": {"en": "Planting trees", "ur": "درخت لگانا"}, "B": {"en": "Industrial waste", "ur": "صنعتی فضلہ"}, "C": {"en": "Solar panels", "ur": "سولر پینل"}, "D": {"en": "Rainwater harvesting", "ur": "بارش کا پانی جمع کرنا"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Planting new trees in an area is called:', 'کسی علاقے میں نئے درخت لگانے کو کہتے ہیں:', '{"A": {"en": "Afforestation", "ur": "شجرکاری"}, "B": {"en": "Deforestation", "ur": "جنگلات کی کٹائی"}, "C": {"en": "Pollution", "ur": "آلودگی"}, "D": {"en": "Erosion", "ur": "کٹاؤ"}}', 'A'
    UNION ALL SELECT 'short', '2.00', 'What is meant by environment?', 'ماحول سے کیا مراد ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is the greenhouse effect?', 'گرین ہاؤس اثر کیا ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write two causes of air pollution.', 'فضائی آلودگی کی دو وجوہات لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is acid rain? Write one of its harmful effects.', 'تیزابی بارش کیا ہے؟ اس کا ایک نقصان لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Why are forests important for us?', 'جنگلات ہمارے لیے کیوں اہم ہیں؟', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the causes and effects of air pollution and suggest ways to control it.', 'فضائی آلودگی کی وجوہات اور اثرات بیان کریں اور اس پر قابو پانے کے طریقے تجویز کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Explain global warming and ozone depletion with their effects on life.', 'زندگی پر اثرات کے ساتھ گلوبل وارمنگ اور اوزون کی تہ میں کمی کی وضاحت کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'What is water pollution? Describe its sources and methods of prevention.', 'آبی آلودگی کیا ہے؟ اس کے ذرائع اور روک تھام کے طریقے بیان کریں۔', '', ''
) d
WHERE ch.number = 6
  AND NOT EXISTS (SELECT 1 FROM questions x WHERE x.chapter_id = ch.id AND x.text_en = d.en);

-- 4) Patterns (same as other subjects)
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Chapter test 30 marks','chapter',10,5,5,2,2,30,40 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'general-science'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='Chapter test 30 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Two-chapter test 40 marks','two_chapter',12,8,6,4,2,40,60 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'general-science'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='Two-chapter test 40 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Quarter book test 60 marks','quarter',12,8,8,4,2,60,120 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'general-science'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='Quarter book test 60 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Half book test 60 marks','half',15,10,8,5,3,60,150 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'general-science'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='Half book test 60 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Full book test 60 marks','full',15,10,8,5,3,60,150 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'general-science'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='Full book test 60 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'MCQ bank 15','mcq',15,0,0,0,0,15,20 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'general-science'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='MCQ bank 15');

-- 5) Ready tests: chapter-wise (1-2 free), two-chapter pairs (first free), quarter (free), half + full (Pro)
INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id, (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='chapter' ORDER BY p.id LIMIT 1),
  'chapter', CONCAT('[', ch.id, ']'), CONCAT(s.name,' Chapter ',ch.number,' Test'), ch.is_free, ch.number
FROM chapters ch JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id AND c.name='9'
WHERE s.slug='general-science'
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title=CONCAT(s.name,' Chapter ',ch.number,' Test'));

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id, (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='two_chapter' ORDER BY p.id LIMIT 1),
  'two_chapter', CONCAT('[', a.id, ', ', b.id, ']'),
  CONCAT(s.name,' Two-Chapter Test (Ch ',a.number,'-',b.number,')'), CASE WHEN a.number=1 THEN 1 ELSE 0 END, 100+a.number
FROM chapters a JOIN chapters b ON b.subject_id=a.subject_id AND b.number=a.number+1
JOIN subjects s ON s.id=a.subject_id JOIN classes c ON c.id=s.class_id AND c.name='9'
WHERE s.slug='general-science' AND MOD(a.number,2)=1
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title=CONCAT(s.name,' Two-Chapter Test (Ch ',a.number,'-',b.number,')'));

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id, (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='quarter' ORDER BY p.id LIMIT 1),
  'quarter', CONCAT('[',(SELECT GROUP_CONCAT(ch.id ORDER BY ch.number) FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group IN ('quarter')),']'),
  CONCAT(s.name,' Quarter Book Test'), 1, 900
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'general-science'
AND EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id)
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title=CONCAT(s.name,' Quarter Book Test'));

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id, (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='half' ORDER BY p.id LIMIT 1),
  'half', CONCAT('[',(SELECT GROUP_CONCAT(ch.id ORDER BY ch.number) FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group IN ('quarter','half')),']'),
  CONCAT(s.name,' Half Book Test'), 0, 901
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'general-science'
AND EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id)
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title=CONCAT(s.name,' Half Book Test'));

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id, (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='full' ORDER BY p.id LIMIT 1),
  'full', CONCAT('[',(SELECT GROUP_CONCAT(ch.id ORDER BY ch.number) FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group IN ('quarter','half','full')),']'),
  CONCAT(s.name,' Full Book Test'), 0, 902
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'general-science'
AND EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id)
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title=CONCAT(s.name,' Full Book Test'));

-- 6) Smart Syllabus 2027
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification No. 1255, 14.11.2026 (Annex-A): Smart Syllabus / ALP General Science Grade-9, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Neeche diye topics aur exercise sawalon se paper ke kisi hisse mein sawal nahi. Koi chapter poora nahi nikala.', '10'
    UNION ALL SELECT '1', '0', '1.5 Role of Science and Technology in our life (p. 9). Exercise: Q# 9.', '20'
    UNION ALL SELECT '3', '0', '3.2 Enzyme (p. 30-31). Exercise: Q# 7.', '30'
    UNION ALL SELECT '4', '0', '4.2 Balanced Diet (p. 44-45). Exercise: Q# 8.', '40'
    UNION ALL SELECT '5', '0', 'Whooping Cough aur Diphtheria (p. 57-58); 5.4 Mental Diseases (p. 66-68). Exercise: Q# 8.', '50'
    UNION ALL SELECT '6', '0', '6.3 Minerals and Fossil Fuels (p. 80-81), Exercise: Q# 9, Q# 3 (iv); 6.7 Effects of Rising Population on Environment (p. 85-87), Exercise: Q# 12.', '60'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'general-science'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- 7) Official pairing scheme 2027
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 50, '2 hours (Objective 20 min + Subjective 1:40)', 12, 38,
       12, 12, 12, 8, 3, 3, 2, 7, 'PECTAA notification No. 1255, 14.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. Board paper mein har short sawal 3 marks ka hai.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'general-science';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'general-science'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'Part-I Objective' AS section, 'Q-1 MCQs' AS label, '1, 2, 3, 4, 5, 6' AS chapters, 'Har chapter se 2' AS attempt, '12' AS marks, '10' AS so
    UNION ALL SELECT 'Part-II Short', 'Q-2 Short answers', '1, 2, 3', '6 mein se 4 karo · har chapter se 2 · har sawal 3', '12', '20'
    UNION ALL SELECT 'Part-II Short', 'Q-3 Short answers', '4, 5, 6', '6 mein se 4 karo · har chapter se 2 · har sawal 3', '12', '30'
    UNION ALL SELECT 'Part-III Detailed', 'Q-4 to Q-6 Detailed', '1, 2, 3, 4, 5, 6', '3 mein se 2 karo, (a) 4 + (b) 3 · Q-4: ch 1 / 2 · Q-5: ch 3 / 4 · Q-6: ch 5 / 6', '14', '40'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);
