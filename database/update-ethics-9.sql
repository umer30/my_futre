-- New subject: Ethics / Akhlaqiat (Class 9) — non-Muslim talaba ke liye Islamiyat ki jagah.
-- 5 abwab (PCTB "Akhlaqiat 9"): 1 Mazahib ka Taaruf, 2 Jain Mat, 3 Akhlaq o Iqdar, 4 Aadab, 5 Mashaheer.
-- Chapter 1-2 free, baqi Pro. Question bank, patterns, ready tests, Smart Syllabus 2027 note.
-- Sawal PaperSetter.pk ke apne likhe hue hain (har baab 10 MCQ + 5 short + 3 long, English + Urdu), kitab ke
-- mazameen ke mutabiq; kitab ki mashq ya kisi model paper se copy nahi.
-- PECTAA ne Ethics ka Smart Syllabus ya pairing scheme notify nahi kiya (notification 20.11.2026, Important Note:
-- "Tarjama-tul-Quran aur Ethics, Grades 9 to 12") — is liye official pairing nahi; pairing page estimated dikhata hai.
-- Import AFTER schema.sql, seed data aur update-smart-syllabus-2027.sql (smart_syllabus table).
-- Safe to re-import (idempotent): har INSERT NOT EXISTS guard ke saath. MariaDB compatible: koi CAST AS JSON nahi.

SET NAMES utf8mb4;

-- 1) Subject
INSERT INTO subjects (class_id, name, slug, sort_order)
SELECT c.id, 'Ethics', 'ethics', 11 FROM classes c
WHERE c.name = '9' AND NOT EXISTS (SELECT 1 FROM subjects s WHERE s.class_id = c.id AND s.slug = 'ethics');

-- 2) Chapters (1-2 free; quarter = 1-2, half = 3, full = 4-5)

INSERT INTO chapters (subject_id, number, title_en, title_ur, is_free, syllabus_group, sort_order)
SELECT s.id, CAST(d.num AS UNSIGNED), d.te, d.tu, CAST(d.free AS UNSIGNED), d.grp, CAST(d.num AS UNSIGNED)
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT '1' AS num, 'Introduction to Religions' AS te, 'مذاہب کا تعارف' AS tu, '1' AS free, 'quarter' AS grp
    UNION ALL SELECT '2', 'Jainism', 'جین مت', '1', 'quarter'
    UNION ALL SELECT '3', 'Morals and Values', 'اخلاق و اقدار', '0', 'half'
    UNION ALL SELECT '4', 'Manners', 'آداب', '0', 'full'
    UNION ALL SELECT '5', 'Famous Personalities', 'مشاہیر', '0', 'full'
) d
WHERE s.slug = 'ethics'
  AND NOT EXISTS (SELECT 1 FROM chapters x WHERE x.subject_id = s.id AND x.number = CAST(d.num AS UNSIGNED));

-- 3) Questions (guard: chapter + text_en)
INSERT INTO questions (chapter_id, type, marks, text_en, text_ur, options_json, correct_option, is_exercise, is_active)
SELECT ch.id, d.qtype, CAST(d.marks AS DECIMAL(5,2)), d.en, d.ur, NULLIF(d.opts, ''), NULLIF(d.ans, ''), 0, 1
FROM chapters ch JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'ethics'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'mcq' AS qtype, '1.00' AS marks, 'Religion gives a person:' AS en, 'مذہب انسان کو عطا کرتا ہے:' AS ur, '{"A": {"en": "Inner peace and satisfaction", "ur": "اندرونی سکون اور اطمینان"}, "B": {"en": "Fame", "ur": "شہرت"}, "C": {"en": "Wealth", "ur": "دولت"}, "D": {"en": "Power", "ur": "طاقت"}}' AS opts, 'A' AS ans
    UNION ALL SELECT 'mcq', '1.00', 'The inner voice of a person that warns against evil is called:', 'انسان کی وہ اندرونی آواز جو برائی سے خبردار کرتی ہے، کہلاتی ہے:', '{"A": {"en": "Habit", "ur": "عادت"}, "B": {"en": "Conscience", "ur": "ضمیر"}, "C": {"en": "Custom", "ur": "رسم"}, "D": {"en": "Desire", "ur": "خواہش"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Which of the following is a good moral quality?', 'درج ذیل میں سے کون سی اچھی اخلاقی خوبی ہے؟', '{"A": {"en": "Lying", "ur": "جھوٹ"}, "B": {"en": "Envy", "ur": "حسد"}, "C": {"en": "Truthfulness", "ur": "سچائی"}, "D": {"en": "Backbiting", "ur": "غیبت"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'Which of the following is a bad moral quality?', 'درج ذیل میں سے کون سی بری اخلاقی عادت ہے؟', '{"A": {"en": "Patience", "ur": "صبر"}, "B": {"en": "Honesty", "ur": "دیانت داری"}, "C": {"en": "Kindness", "ur": "رحم دلی"}, "D": {"en": "Arrogance", "ur": "تکبر"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'The basic unit of society is the:', 'معاشرے کی بنیادی اکائی ہے:', '{"A": {"en": "Family", "ur": "خاندان"}, "B": {"en": "Market", "ur": "بازار"}, "C": {"en": "Government", "ur": "حکومت"}, "D": {"en": "School", "ur": "اسکول"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'The purpose of the moral teachings of all religions is:', 'تمام مذاہب کی اخلاقی تعلیمات کا مقصد ہے:', '{"A": {"en": "Earning wealth", "ur": "دولت کمانا"}, "B": {"en": "Welfare of humanity", "ur": "انسانیت کی بھلائی"}, "C": {"en": "Gaining power", "ur": "طاقت حاصل کرنا"}, "D": {"en": "Entertainment", "ur": "تفریح"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Religions teach us to treat our neighbours with:', 'مذاہب ہمیں پڑوسیوں کے ساتھ ___ کی تعلیم دیتے ہیں۔', '{"A": {"en": "Indifference", "ur": "بے رخی"}, "B": {"en": "Strictness", "ur": "سختی"}, "C": {"en": "Kindness and good behaviour", "ur": "حسنِ سلوک"}, "D": {"en": "Suspicion", "ur": "شک"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'Ethics is the study of:', 'اخلاقیات کس چیز کا مطالعہ ہے؟', '{"A": {"en": "Stars and planets", "ur": "ستاروں اور سیاروں کا"}, "B": {"en": "Plants", "ur": "پودوں کا"}, "C": {"en": "Numbers", "ur": "اعداد کا"}, "D": {"en": "Good and bad human conduct", "ur": "انسان کے اچھے اور برے رویوں کا"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'Keeping one''s promise is called:', 'وعدہ پورا کرنے کو کہتے ہیں:', '{"A": {"en": "Fulfilment of promise", "ur": "ایفائے عہد"}, "B": {"en": "Dishonesty", "ur": "خیانت"}, "C": {"en": "Backbiting", "ur": "غیبت"}, "D": {"en": "Envy", "ur": "حسد"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'A society in which people respect each other''s rights becomes:', 'جس معاشرے میں لوگ ایک دوسرے کے حقوق کا احترام کریں، وہ بن جاتا ہے:', '{"A": {"en": "Weak", "ur": "کمزور"}, "B": {"en": "Peaceful", "ur": "پُرامن"}, "C": {"en": "Poor", "ur": "غریب"}, "D": {"en": "Divided", "ur": "منتشر"}}', 'B'
    UNION ALL SELECT 'short', '2.00', 'What is meant by religion?', 'مذہب سے کیا مراد ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write two psychological benefits of religion for a person.', 'مذہب کے فرد کے لیے دو نفسیاتی فوائد لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is the relationship between religion and morality?', 'مذہب اور اخلاق کا آپس میں کیا تعلق ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Name any three good and three bad moral qualities.', 'کوئی سی تین اچھی اور تین بری اخلاقی عادات کے نام لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Why are good morals necessary for a society?', 'معاشرے کے لیے اچھے اخلاق کیوں ضروری ہیں؟', '', ''
    UNION ALL SELECT 'long', '5.00', 'Explain the personal and psychological importance of religion in human life.', 'انسانی زندگی میں مذہب کی ذاتی اور نفسیاتی اہمیت واضح کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the role of religion in building society and moral values.', 'معاشرے اور اخلاقی اقدار کی تعمیر میں مذہب کا کردار بیان کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Write a note on good morals (truthfulness, honesty, patience and tolerance) and their effects on society.', 'اچھے اخلاق (سچائی، دیانت داری، صبر اور برداشت) اور معاشرے پر ان کے اثرات پر نوٹ لکھیں۔', '', ''
) d
WHERE ch.number = 1
  AND NOT EXISTS (SELECT 1 FROM questions x WHERE x.chapter_id = ch.id AND x.text_en = d.en);

INSERT INTO questions (chapter_id, type, marks, text_en, text_ur, options_json, correct_option, is_exercise, is_active)
SELECT ch.id, d.qtype, CAST(d.marks AS DECIMAL(5,2)), d.en, d.ur, NULLIF(d.opts, ''), NULLIF(d.ans, ''), 0, 1
FROM chapters ch JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'ethics'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'mcq' AS qtype, '1.00' AS marks, 'The total number of Tirthankaras in Jainism is:' AS en, 'جین مت میں تیرتھنکروں کی کل تعداد ہے:' AS ur, '{"A": {"en": "Twelve", "ur": "بارہ"}, "B": {"en": "Twenty", "ur": "بیس"}, "C": {"en": "Twenty-four", "ur": "چوبیس"}, "D": {"en": "Thirty", "ur": "تیس"}}' AS opts, 'C' AS ans
    UNION ALL SELECT 'mcq', '1.00', 'The last (24th) Tirthankara of Jainism was:', 'جین مت کے آخری (چوبیسویں) تیرتھنکر تھے:', '{"A": {"en": "Mahavira", "ur": "مہاویر"}, "B": {"en": "Parshvanatha", "ur": "شری پارش ناتھ"}, "C": {"en": "Rishabhadeva", "ur": "شری رشبھ دیو"}, "D": {"en": "Neminatha", "ur": "نیمی ناتھ"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'The first Tirthankara of Jainism was:', 'جین مت کے پہلے تیرتھنکر تھے:', '{"A": {"en": "Mahavira", "ur": "مہاویر"}, "B": {"en": "Rishabhadeva", "ur": "شری رشبھ دیو"}, "C": {"en": "Parshvanatha", "ur": "شری پارش ناتھ"}, "D": {"en": "Gautama", "ur": "گوتم"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'The 23rd Tirthankara of Jainism was:', 'جین مت کے تئیسویں تیرتھنکر تھے:', '{"A": {"en": "Rishabhadeva", "ur": "شری رشبھ دیو"}, "B": {"en": "Mahavira", "ur": "مہاویر"}, "C": {"en": "Neminatha", "ur": "نیمی ناتھ"}, "D": {"en": "Parshvanatha", "ur": "شری پارش ناتھ"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'The two main sects of Jainism are:', 'جین مت کے دو بڑے فرقے ہیں:', '{"A": {"en": "Theravada and Mahayana", "ur": "تھیرواد اور مہایان"}, "B": {"en": "Shia and Sunni", "ur": "شیعہ اور سنی"}, "C": {"en": "Digambara and Svetambara", "ur": "دگمبر اور سویتامبر"}, "D": {"en": "Catholic and Protestant", "ur": "کیتھولک اور پروٹسٹنٹ"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'The most important principle of Jainism is:', 'جین مت کا سب سے اہم اصول ہے:', '{"A": {"en": "Ahimsa (non-violence)", "ur": "اہنسا (عدم تشدد)"}, "B": {"en": "Wealth", "ur": "دولت"}, "C": {"en": "War", "ur": "جنگ"}, "D": {"en": "Pilgrimage only", "ur": "صرف یاترا"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'The childhood name of Mahavira was:', 'مہاویر کا بچپن کا نام تھا:', '{"A": {"en": "Siddhartha", "ur": "سدھارتھ"}, "B": {"en": "Vardhamana", "ur": "وردھمان"}, "C": {"en": "Nanak", "ur": "نانک"}, "D": {"en": "Ashoka", "ur": "اشوک"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Most of the followers of Jainism live in:', 'جین مت کے زیادہ تر پیروکار کہاں رہتے ہیں؟', '{"A": {"en": "Africa", "ur": "افریقہ"}, "B": {"en": "Europe", "ur": "یورپ"}, "C": {"en": "China", "ur": "چین"}, "D": {"en": "India", "ur": "بھارت"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'The monks of the Svetambara sect wear:', 'سویتامبر فرقے کے سادھو پہنتے ہیں:', '{"A": {"en": "Black clothes", "ur": "کالا لباس"}, "B": {"en": "No clothes", "ur": "کوئی لباس نہیں"}, "C": {"en": "White clothes", "ur": "سفید لباس"}, "D": {"en": "Red clothes", "ur": "سرخ لباس"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'The famous Jain temples at Mount Abu are known as:', 'ماؤنٹ آبو کے مشہور جین مندر کہلاتے ہیں:', '{"A": {"en": "Dilwara temples", "ur": "دلواڑہ مندر"}, "B": {"en": "Golden Temple", "ur": "گولڈن ٹیمپل"}, "C": {"en": "Katas Raj", "ur": "کٹاس راج"}, "D": {"en": "Sun Temple", "ur": "سورج مندر"}}', 'A'
    UNION ALL SELECT 'short', '2.00', 'Who was Mahavira? Write two lines about him.', 'مہاویر کون تھے؟ ان کے بارے میں دو سطریں لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Name the two sects of Jainism and write one difference between them.', 'جین مت کے دو فرقوں کے نام لکھیں اور ان میں ایک فرق بیان کریں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is meant by Ahimsa in Jainism?', 'جین مت میں اہنسا سے کیا مراد ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'What are the three jewels (Tri-ratna) of Jainism?', 'جین مت کے تین رتن (تری رتن) کون سے ہیں؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Name the first and the last Tirthankaras of Jainism.', 'جین مت کے پہلے اور آخری تیرتھنکر کے نام لکھیں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Write the introduction and a short history of Jainism.', 'جین مت کا تعارف اور مختصر تاریخ لکھیں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the basic teachings of Jainism, including its five vows.', 'جین مت کی بنیادی تعلیمات، بشمول پانچ عہد (ورت)، بیان کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Write a note on the literature and architecture of Jainism.', 'جین مت کے ادب اور فنِ تعمیر پر نوٹ لکھیں۔', '', ''
) d
WHERE ch.number = 2
  AND NOT EXISTS (SELECT 1 FROM questions x WHERE x.chapter_id = ch.id AND x.text_en = d.en);

INSERT INTO questions (chapter_id, type, marks, text_en, text_ur, options_json, correct_option, is_exercise, is_active)
SELECT ch.id, d.qtype, CAST(d.marks AS DECIMAL(5,2)), d.en, d.ur, NULLIF(d.opts, ''), NULLIF(d.ans, ''), 0, 1
FROM chapters ch JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'ethics'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'mcq' AS qtype, '1.00' AS marks, 'The place of worship of Hindus is called:' AS en, 'ہندوؤں کی عبادت گاہ کہلاتی ہے:' AS ur, '{"A": {"en": "Gurdwara", "ur": "گوردوارہ"}, "B": {"en": "Mandir", "ur": "مندر"}, "C": {"en": "Vihara", "ur": "وہارا"}, "D": {"en": "Church", "ur": "گرجا گھر"}}' AS opts, 'B' AS ans
    UNION ALL SELECT 'mcq', '1.00', 'The holy book of the Sikhs is:', 'سکھوں کی مقدس کتاب ہے:', '{"A": {"en": "Avesta", "ur": "اوستا"}, "B": {"en": "Vedas", "ur": "وید"}, "C": {"en": "Guru Granth Sahib", "ur": "گرو گرنتھ صاحب"}, "D": {"en": "Tripitaka", "ur": "تری پٹک"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'The fire temple of the Zoroastrians is called:', 'زرتشتیوں کی عبادت گاہ (جہاں آگ روشن رہتی ہے) کہلاتی ہے:', '{"A": {"en": "Atash Kadah", "ur": "آتش کدہ"}, "B": {"en": "Mandir", "ur": "مندر"}, "C": {"en": "Synagogue", "ur": "سیناگاگ"}, "D": {"en": "Gurdwara", "ur": "گوردوارہ"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'The place of worship of Buddhists is called:', 'بدھ مت کے ماننے والوں کی عبادت گاہ کہلاتی ہے:', '{"A": {"en": "Mosque", "ur": "مسجد"}, "B": {"en": "Gurdwara", "ur": "گوردوارہ"}, "C": {"en": "Atash Kadah", "ur": "آتش کدہ"}, "D": {"en": "Vihara", "ur": "وہارا"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'The founder of Sikhism was:', 'سکھ مذہب کے بانی تھے:', '{"A": {"en": "Guru Gobind Singh", "ur": "گرو گوبند سنگھ"}, "B": {"en": "Guru Nanak Dev Ji", "ur": "گرو نانک دیو جی"}, "C": {"en": "Mahavira", "ur": "مہاویر"}, "D": {"en": "Gautama Buddha", "ur": "گوتم بدھ"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'The holy book of the Zoroastrians is:', 'زرتشتیوں کی مقدس کتاب ہے:', '{"A": {"en": "Vedas", "ur": "وید"}, "B": {"en": "Bible", "ur": "بائبل"}, "C": {"en": "Avesta", "ur": "اوستا"}, "D": {"en": "Guru Granth Sahib", "ur": "گرو گرنتھ صاحب"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'In Christianity, a person joins the faith through:', 'مسیحیت میں داخل ہونے کے لیے کیا رسم ادا کی جاتی ہے؟', '{"A": {"en": "Baptism", "ur": "بپتسمہ"}, "B": {"en": "Langar", "ur": "لنگر"}, "C": {"en": "Yatra", "ur": "یاترا"}, "D": {"en": "Fasting", "ur": "روزہ"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'The Kumbh Mela of Hindus is held after every:', 'ہندوؤں کا کنبھ کا میلہ ہر ___ بعد ہوتا ہے۔', '{"A": {"en": "2 years", "ur": "2 سال"}, "B": {"en": "5 years", "ur": "5 سال"}, "C": {"en": "7 years", "ur": "7 سال"}, "D": {"en": "12 years", "ur": "12 سال"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'The free community kitchen in a gurdwara is called:', 'گوردوارے میں سب کے لیے مفت کھانے کا انتظام کہلاتا ہے:', '{"A": {"en": "Prasad", "ur": "پرشاد"}, "B": {"en": "Langar", "ur": "لنگر"}, "C": {"en": "Puja", "ur": "پوجا"}, "D": {"en": "Mela", "ur": "میلہ"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Gurdwara Darbar Sahib Kartarpur is located in which district of Pakistan?', 'گوردوارہ دربار صاحب کرتارپور پاکستان کے کس ضلع میں واقع ہے؟', '{"A": {"en": "Lahore", "ur": "لاہور"}, "B": {"en": "Kasur", "ur": "قصور"}, "C": {"en": "Narowal", "ur": "نارووال"}, "D": {"en": "Multan", "ur": "ملتان"}}', 'C'
    UNION ALL SELECT 'short', '2.00', 'What is meant by worship?', 'عبادت سے کیا مراد ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write two effects of worship on human behaviour.', 'انسانی رویوں پر عبادت کے دو اثرات لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Why is Kartarpur important for the Sikhs?', 'سکھوں کے لیے کرتارپور کیوں اہم ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Name the places of worship of Hindus, Buddhists and Zoroastrians.', 'ہندوؤں، بدھ مت کے ماننے والوں اور زرتشتیوں کی عبادت گاہوں کے نام لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is baptism in Christianity?', 'مسیحیت میں بپتسمہ کیا ہے؟', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the concept and methods of worship in Hinduism and Buddhism.', 'ہندو دھرم اور بدھ مت میں عبادت کا تصور اور طریقے بیان کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Explain the methods of worship in Christianity and Sikhism.', 'مسیحیت اور سکھ مذہب میں عبادت کے طریقوں کی وضاحت کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the effects of places of worship and acts of worship on human behaviour.', 'عبادت گاہوں اور عبادات کے انسانی رویوں پر اثرات بیان کریں۔', '', ''
) d
WHERE ch.number = 3
  AND NOT EXISTS (SELECT 1 FROM questions x WHERE x.chapter_id = ch.id AND x.text_en = d.en);

INSERT INTO questions (chapter_id, type, marks, text_en, text_ur, options_json, correct_option, is_exercise, is_active)
SELECT ch.id, d.qtype, CAST(d.marks AS DECIMAL(5,2)), d.en, d.ur, NULLIF(d.opts, ''), NULLIF(d.ans, ''), 0, 1
FROM chapters ch JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'ethics'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'mcq' AS qtype, '1.00' AS marks, 'Before entering a mosque, a mandir or a gurdwara, one should:' AS en, 'مسجد، مندر یا گوردوارے میں داخل ہونے سے پہلے چاہیے کہ:' AS ur, '{"A": {"en": "Take off one''s shoes", "ur": "جوتے اتار دیں"}, "B": {"en": "Talk loudly", "ur": "اونچی آواز میں بات کریں"}, "C": {"en": "Run inside", "ur": "دوڑ کر اندر جائیں"}, "D": {"en": "Play music", "ur": "موسیقی چلائیں"}}' AS opts, 'A' AS ans
    UNION ALL SELECT 'mcq', '1.00', 'In a gurdwara, visitors should:', 'گوردوارے میں آنے والوں کو چاہیے کہ:', '{"A": {"en": "Wear sunglasses", "ur": "دھوپ کا چشمہ پہنیں"}, "B": {"en": "Cover their heads", "ur": "سر ڈھانپیں"}, "C": {"en": "Keep shoes on", "ur": "جوتے پہنے رکھیں"}, "D": {"en": "Eat inside the prayer hall", "ur": "عبادت کے ہال میں کھائیں"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'The place of worship of the Jews is called:', 'یہودیوں کی عبادت گاہ کہلاتی ہے:', '{"A": {"en": "Vihara", "ur": "وہارا"}, "B": {"en": "Mandir", "ur": "مندر"}, "C": {"en": "Synagogue", "ur": "سیناگاگ"}, "D": {"en": "Atash Kadah", "ur": "آتش کدہ"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'While visiting a patient in hospital, we should keep our voice:', 'ہسپتال میں مریض کی عیادت کرتے وقت ہماری آواز ہونی چاہیے:', '{"A": {"en": "Very loud", "ur": "بہت اونچی"}, "B": {"en": "Angry", "ur": "غصے والی"}, "C": {"en": "Harsh", "ur": "سخت"}, "D": {"en": "Low and soft", "ur": "دھیمی اور نرم"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'Money received from a bank should be counted:', 'بینک سے ملنے والی رقم کہاں گننی چاہیے؟', '{"A": {"en": "At the counter", "ur": "کاؤنٹر پر ہی"}, "B": {"en": "At home only", "ur": "صرف گھر جا کر"}, "C": {"en": "On the road", "ur": "سڑک پر"}, "D": {"en": "Never", "ur": "کبھی نہیں"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'In a park, we should not:', 'پارک میں ہمیں نہیں کرنا چاہیے:', '{"A": {"en": "Walk on the path", "ur": "راستے پر چلنا"}, "B": {"en": "Pluck flowers", "ur": "پھول توڑنا"}, "C": {"en": "Sit on a bench", "ur": "بینچ پر بیٹھنا"}, "D": {"en": "Exercise", "ur": "ورزش کرنا"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'In an office, a visitor should:', 'دفتر میں آنے والے کو چاہیے کہ:', '{"A": {"en": "Push others", "ur": "دوسروں کو دھکا دے"}, "B": {"en": "Shout at the staff", "ur": "عملے پر چلائے"}, "C": {"en": "Wait for his or her turn", "ur": "اپنی باری کا انتظار کرے"}, "D": {"en": "Enter without permission", "ur": "اجازت کے بغیر اندر جائے"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'A visit to a patient in hospital should be:', 'ہسپتال میں مریض کی عیادت ہونی چاہیے:', '{"A": {"en": "Very long", "ur": "بہت لمبی"}, "B": {"en": "At midnight", "ur": "آدھی رات کو"}, "C": {"en": "With a large crowd", "ur": "بڑے ہجوم کے ساتھ"}, "D": {"en": "Short", "ur": "مختصر"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'Talking loudly on a mobile phone in public places is:', 'عوامی مقامات پر موبائل فون پر اونچی آواز میں بات کرنا ہے:', '{"A": {"en": "Bad manners", "ur": "بدتہذیبی"}, "B": {"en": "Good manners", "ur": "اچھے آداب"}, "C": {"en": "A duty", "ur": "فرض"}, "D": {"en": "Necessary", "ur": "ضروری"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'Good manners make a person:', 'اچھے آداب انسان کو بناتے ہیں:', '{"A": {"en": "Proud", "ur": "مغرور"}, "B": {"en": "Civilized and respected", "ur": "مہذب اور باعزت"}, "C": {"en": "Lazy", "ur": "سست"}, "D": {"en": "Lonely", "ur": "تنہا"}}', 'B'
    UNION ALL SELECT 'short', '2.00', 'What is meant by manners?', 'آداب سے کیا مراد ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write any three manners of visiting a place of worship.', 'عبادت گاہ جانے کے کوئی سے تین آداب لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write three manners of visiting a hospital.', 'ہسپتال جانے کے تین آداب لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What should we keep in mind while going to a bank?', 'بینک جاتے وقت ہمیں کن باتوں کا خیال رکھنا چاہیے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write two manners of using a mobile phone in public places.', 'عوامی مقامات پر موبائل فون استعمال کرنے کے دو آداب لکھیں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the manners of places of worship (mandir, church, mosque and gurdwara).', 'عبادت گاہوں (مندر، گرجا گھر، مسجد اور گوردوارہ) کے آداب بیان کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Write a note on the manners of public places: office, bank and park.', 'عوامی مقامات کے آداب پر نوٹ لکھیں: دفتر، بینک اور پارک۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Explain the benefits of good manners for an individual and for society.', 'فرد اور معاشرے کے لیے اچھے آداب کے فوائد کی وضاحت کریں۔', '', ''
) d
WHERE ch.number = 4
  AND NOT EXISTS (SELECT 1 FROM questions x WHERE x.chapter_id = ch.id AND x.text_en = d.en);

INSERT INTO questions (chapter_id, type, marks, text_en, text_ur, options_json, correct_option, is_exercise, is_active)
SELECT ch.id, d.qtype, CAST(d.marks AS DECIMAL(5,2)), d.en, d.ur, NULLIF(d.opts, ''), NULLIF(d.ans, ''), 0, 1
FROM chapters ch JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'ethics'
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT 'mcq' AS qtype, '1.00' AS marks, 'Imam Ghazali was born in:' AS en, 'امام غزالیؒ کہاں پیدا ہوئے؟' AS ur, '{"A": {"en": "Baghdad", "ur": "بغداد"}, "B": {"en": "Tus", "ur": "طوس"}, "C": {"en": "Damascus", "ur": "دمشق"}, "D": {"en": "Cairo", "ur": "قاہرہ"}}' AS opts, 'B' AS ans
    UNION ALL SELECT 'mcq', '1.00', 'A famous book of Imam Ghazali is:', 'امام غزالیؒ کی ایک مشہور کتاب ہے:', '{"A": {"en": "Ihya-ul-Uloom", "ur": "احیاء العلوم"}, "B": {"en": "Al-Qanoon", "ur": "القانون"}, "C": {"en": "Shahnama", "ur": "شاہنامہ"}, "D": {"en": "Gulistan", "ur": "گلستان"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'Imam Ghazali taught at the Madrasa Nizamiyya of:', 'امام غزالیؒ نے کس شہر کے مدرسہ نظامیہ میں درس دیا؟', '{"A": {"en": "Lahore", "ur": "لاہور"}, "B": {"en": "Delhi", "ur": "دہلی"}, "C": {"en": "Baghdad", "ur": "بغداد"}, "D": {"en": "Makkah", "ur": "مکہ"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'Imam Ghazali is known by the title:', 'امام غزالیؒ کس لقب سے مشہور ہیں؟', '{"A": {"en": "Shams-ul-Ulama", "ur": "شمس العلماء"}, "B": {"en": "Baba-e-Qaum", "ur": "بابائے قوم"}, "C": {"en": "Shair-e-Mashriq", "ur": "شاعرِ مشرق"}, "D": {"en": "Hujjat-ul-Islam", "ur": "حجۃ الاسلام"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'The book of Imam Ghazali written in Persian is:', 'امام غزالیؒ کی فارسی زبان میں لکھی گئی کتاب ہے:', '{"A": {"en": "Kimiya-e-Saadat", "ur": "کیمیائے سعادت"}, "B": {"en": "Al-Qanoon", "ur": "القانون"}, "C": {"en": "Bang-e-Dra", "ur": "بانگِ درا"}, "D": {"en": "Diwan-e-Ghalib", "ur": "دیوانِ غالب"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'Florence Nightingale was born in:', 'فلورنس نائٹ انگیل کس سال پیدا ہوئیں؟', '{"A": {"en": "1720", "ur": "1720ء"}, "B": {"en": "1820", "ur": "1820ء"}, "C": {"en": "1880", "ur": "1880ء"}, "D": {"en": "1910", "ur": "1910ء"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Florence Nightingale was born in the city of Florence in:', 'فلورنس نائٹ انگیل فلورنس شہر میں پیدا ہوئیں، جو واقع ہے:', '{"A": {"en": "France", "ur": "فرانس میں"}, "B": {"en": "England", "ur": "انگلستان میں"}, "C": {"en": "Italy", "ur": "اٹلی میں"}, "D": {"en": "Russia", "ur": "روس میں"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'Florence Nightingale served wounded soldiers during the:', 'فلورنس نائٹ انگیل نے کس جنگ میں زخمی سپاہیوں کی خدمت کی؟', '{"A": {"en": "First World War", "ur": "پہلی جنگِ عظیم"}, "B": {"en": "Second World War", "ur": "دوسری جنگِ عظیم"}, "C": {"en": "War of 1857", "ur": "جنگِ آزادی 1857ء"}, "D": {"en": "Crimean War", "ur": "جنگِ کریمیا"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'Florence Nightingale is remembered as:', 'فلورنس نائٹ انگیل کو کس نام سے یاد کیا جاتا ہے؟', '{"A": {"en": "The Lady with the Lamp", "ur": "چراغ والی خاتون"}, "B": {"en": "The Iron Lady", "ur": "آہنی خاتون"}, "C": {"en": "The Queen of Hearts", "ur": "دلوں کی ملکہ"}, "D": {"en": "Mother of the Nation", "ur": "مادرِ ملت"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'Florence Nightingale made which profession respectable?', 'فلورنس نائٹ انگیل نے کس پیشے کو باعزت بنایا؟', '{"A": {"en": "Teaching", "ur": "تدریس"}, "B": {"en": "Nursing", "ur": "نرسنگ"}, "C": {"en": "Banking", "ur": "بینکاری"}, "D": {"en": "Farming", "ur": "کاشت کاری"}}', 'B'
    UNION ALL SELECT 'short', '2.00', 'Write the names of two books of Imam Ghazali.', 'امام غزالیؒ کی دو کتابوں کے نام لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Where did Imam Ghazali teach, and in which subjects did he write?', 'امام غزالیؒ نے کہاں درس دیا اور کن موضوعات پر لکھا؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Why is Imam Ghazali called Hujjat-ul-Islam?', 'امام غزالیؒ کو حجۃ الاسلام کیوں کہا جاتا ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Why is Florence Nightingale called "The Lady with the Lamp"?', 'فلورنس نائٹ انگیل کو "چراغ والی خاتون" کیوں کہا جاتا ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Why is nursing called a noble profession?', 'نرسنگ کو مقدس پیشہ کیوں کہا جاتا ہے؟', '', ''
    UNION ALL SELECT 'long', '5.00', 'Write a note on the life and services of Imam Ghazali.', 'امام غزالیؒ کی زندگی اور خدمات پر نوٹ لکھیں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the services of Florence Nightingale during the Crimean War.', 'جنگِ کریمیا کے دوران فلورنس نائٹ انگیل کی خدمات بیان کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'What lessons do we learn from the life of Florence Nightingale?', 'فلورنس نائٹ انگیل کی زندگی سے ہمیں کیا سبق ملتا ہے؟', '', ''
) d
WHERE ch.number = 5
  AND NOT EXISTS (SELECT 1 FROM questions x WHERE x.chapter_id = ch.id AND x.text_en = d.en);

-- 4) Patterns (same as other subjects)
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Chapter test 30 marks','chapter',10,5,5,2,2,30,40 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'ethics'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='Chapter test 30 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Two-chapter test 40 marks','two_chapter',12,8,6,4,2,40,60 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'ethics'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='Two-chapter test 40 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Quarter book test 60 marks','quarter',12,8,8,4,2,60,120 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'ethics'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='Quarter book test 60 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Half book test 60 marks','half',15,10,8,5,3,60,150 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'ethics'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='Half book test 60 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Full book test 60 marks','full',15,10,8,5,3,60,150 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'ethics'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='Full book test 60 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'MCQ bank 15','mcq',15,0,0,0,0,15,20 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'ethics'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='MCQ bank 15');

-- 5) Ready tests: chapter-wise (1-2 free), two-chapter pairs 1-2 (free) + 3-4, quarter (free), half + full (Pro)
INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id, (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='chapter' ORDER BY p.id LIMIT 1),
  'chapter', CONCAT('[', ch.id, ']'), CONCAT(s.name,' Chapter ',ch.number,' Test'), ch.is_free, ch.number
FROM chapters ch JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id AND c.name='9'
WHERE s.slug='ethics'
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title=CONCAT(s.name,' Chapter ',ch.number,' Test'));

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id, (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='two_chapter' ORDER BY p.id LIMIT 1),
  'two_chapter', CONCAT('[', a.id, ', ', b.id, ']'),
  CONCAT(s.name,' Two-Chapter Test (Ch ',a.number,'-',b.number,')'), CASE WHEN a.number=1 THEN 1 ELSE 0 END, 100+a.number
FROM chapters a JOIN chapters b ON b.subject_id=a.subject_id AND b.number=a.number+1
JOIN subjects s ON s.id=a.subject_id JOIN classes c ON c.id=s.class_id AND c.name='9'
WHERE s.slug='ethics' AND MOD(a.number,2)=1
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title=CONCAT(s.name,' Two-Chapter Test (Ch ',a.number,'-',b.number,')'));

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id, (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='quarter' ORDER BY p.id LIMIT 1),
  'quarter', CONCAT('[',(SELECT GROUP_CONCAT(ch.id ORDER BY ch.number) FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group IN ('quarter')),']'),
  CONCAT(s.name,' Quarter Book Test'), 1, 900
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'ethics'
AND EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id)
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title=CONCAT(s.name,' Quarter Book Test'));

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id, (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='half' ORDER BY p.id LIMIT 1),
  'half', CONCAT('[',(SELECT GROUP_CONCAT(ch.id ORDER BY ch.number) FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group IN ('quarter','half')),']'),
  CONCAT(s.name,' Half Book Test'), 0, 901
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'ethics'
AND EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id)
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title=CONCAT(s.name,' Half Book Test'));

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id, (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='full' ORDER BY p.id LIMIT 1),
  'full', CONCAT('[',(SELECT GROUP_CONCAT(ch.id ORDER BY ch.number) FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group IN ('quarter','half','full')),']'),
  CONCAT(s.name,' Full Book Test'), 0, 902
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '9' WHERE s.slug = 'ethics'
AND EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id)
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title=CONCAT(s.name,' Full Book Test'));

-- 6) Smart Syllabus 2027
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '9'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 20.11.2026 (Important Note): Ethics (Grades 9 to 12) ka koi Smart Syllabus / ALP notify nahi hua.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Is subject mein kuch nahi nikala gaya: poori kitaab exam mein hai.', '10'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'ethics'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);
