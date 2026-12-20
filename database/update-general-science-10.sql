-- New subject: General Science (Class 10) — 5 chapters, question bank, patterns, ready tests,
-- Smart Syllabus 2027 + official pairing scheme 2027.
-- Chapters (Punjab book, numbering book wali 7-11): 7 Energy, 8 Current Electricity, 9 Basic Electronics,
-- 10 Science and Technology, 11 Space and Nuclear Programme of Pakistan. Chapter 7-8 free, baqi Pro.
-- Sawal PaperSetter.pk ke apne likhe hue hain (har chapter 10 MCQ + 5 short + 3 long, English + Urdu);
-- PECTAA model paper se koi sawal copy nahi. Smart Syllabus 2027 ke nikale topics par sawal nahi banaye.
-- Source (smart syllabus + pairing): PECTAA notification 20.11.2026 (Annex-A), Revised Smart Syllabus (ALP) Grade-10.
-- Import AFTER schema.sql, seed data aur update-smart-syllabus-2027.sql (smart_syllabus table).
-- Safe to re-import (idempotent): har INSERT NOT EXISTS / INSERT IGNORE guard ke saath.
-- MariaDB compatible: koi CAST AS JSON nahi.

SET NAMES utf8mb4;

-- 1) Subject
INSERT INTO subjects (class_id, name, slug, sort_order)
SELECT c.id, 'General Science', 'general-science', 10 FROM classes c
WHERE c.name = '10' AND NOT EXISTS (SELECT 1 FROM subjects s WHERE s.class_id = c.id AND s.slug = 'general-science');

-- 2) Chapters (7-8 free; quarter = 7-8, half = 9, full = 10-11)

INSERT INTO chapters (subject_id, number, title_en, title_ur, is_free, syllabus_group, sort_order)
SELECT s.id, CAST(d.num AS UNSIGNED), d.te, d.tu, CAST(d.free AS UNSIGNED), d.grp, CAST(d.num AS UNSIGNED)
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT '7' AS num, 'Energy' AS te, 'توانائی' AS tu, '1' AS free, 'quarter' AS grp
    UNION ALL SELECT '8', 'Current Electricity', 'رواں برق', '1', 'quarter'
    UNION ALL SELECT '9', 'Basic Electronics', 'بنیادی الیکٹرانکس', '0', 'half'
    UNION ALL SELECT '10', 'Science and Technology', 'سائنس اور ٹیکنالوجی', '0', 'full'
    UNION ALL SELECT '11', 'Space and Nuclear Programme of Pakistan', 'پاکستان کا خلائی اور ایٹمی پروگرام', '0', 'full'
) d
WHERE s.slug = 'general-science'
  AND NOT EXISTS (SELECT 1 FROM chapters x WHERE x.subject_id = s.id AND x.number = CAST(d.num AS UNSIGNED));

-- 3) Questions (guard: chapter + text_en)
INSERT INTO questions (chapter_id, type, marks, text_en, text_ur, options_json, correct_option, is_exercise, is_active)
SELECT ch.id, d.qtype, CAST(d.marks AS DECIMAL(5,2)), d.en, d.ur, NULLIF(d.opts, ''), NULLIF(d.ans, ''), 0, 1
FROM chapters ch JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'general-science'
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT 'mcq' AS qtype, '1.00' AS marks, 'The SI unit of work is:' AS en, 'کام کا SI یونٹ ہے:' AS ur, '{"A": {"en": "Joule", "ur": "جول"}, "B": {"en": "Watt", "ur": "واٹ"}, "C": {"en": "Newton", "ur": "نیوٹن"}, "D": {"en": "Pascal", "ur": "پاسکل"}}' AS opts, 'A' AS ans
    UNION ALL SELECT 'mcq', '1.00', 'Work is done on a body when a force:', 'کسی جسم پر کام اس وقت ہوتا ہے جب قوت:', '{"A": {"en": "Is applied on a wall", "ur": "دیوار پر لگائی جائے"}, "B": {"en": "Moves the body in its own direction", "ur": "جسم کو اپنی سمت میں حرکت دے"}, "C": {"en": "Acts for a long time", "ur": "دیر تک عمل کرے"}, "D": {"en": "Is very small", "ur": "بہت کم ہو"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'The kinetic energy of a body of mass m moving with speed v is:', 'کمیت m اور رفتار v والے جسم کی حرکی توانائی ہے:', '{"A": {"en": "mv", "ur": "mv"}, "B": {"en": "mgh", "ur": "mgh"}, "C": {"en": "½ mv²", "ur": "½ mv²"}, "D": {"en": "m²v", "ur": "m²v"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'The energy stored in a compressed spring is:', 'دبے ہوئے اسپرنگ میں ذخیرہ شدہ توانائی ہے:', '{"A": {"en": "Heat energy", "ur": "حرارتی توانائی"}, "B": {"en": "Sound energy", "ur": "آواز کی توانائی"}, "C": {"en": "Light energy", "ur": "روشنی کی توانائی"}, "D": {"en": "Elastic potential energy", "ur": "لچکدار مخفی توانائی"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'Which of the following is a renewable source of energy?', 'درج ذیل میں سے توانائی کا قابلِ تجدید ذریعہ کون سا ہے؟', '{"A": {"en": "Sunlight", "ur": "دھوپ"}, "B": {"en": "Coal", "ur": "کوئلہ"}, "C": {"en": "Natural gas", "ur": "قدرتی گیس"}, "D": {"en": "Petroleum", "ur": "پیٹرولیم"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'Coal, petroleum and natural gas are called:', 'کوئلہ، پیٹرولیم اور قدرتی گیس کہلاتے ہیں:', '{"A": {"en": "Nuclear fuels", "ur": "نیوکلیئر ایندھن"}, "B": {"en": "Fossil fuels", "ur": "فوسل فیول"}, "C": {"en": "Biofuels", "ur": "حیاتیاتی ایندھن"}, "D": {"en": "Solar fuels", "ur": "شمسی ایندھن"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'The energy obtained from the heat inside the earth is called:', 'زمین کے اندر کی حرارت سے حاصل ہونے والی توانائی کہلاتی ہے:', '{"A": {"en": "Tidal energy", "ur": "مدوجزر کی توانائی"}, "B": {"en": "Wind energy", "ur": "ہوا کی توانائی"}, "C": {"en": "Geothermal energy", "ur": "ارضی حرارتی توانائی"}, "D": {"en": "Solar energy", "ur": "شمسی توانائی"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'Biogas mainly consists of:', 'بائیو گیس زیادہ تر کس گیس پر مشتمل ہوتی ہے؟', '{"A": {"en": "Oxygen", "ur": "آکسیجن"}, "B": {"en": "Nitrogen", "ur": "نائٹروجن"}, "C": {"en": "Hydrogen", "ur": "ہائیڈروجن"}, "D": {"en": "Methane", "ur": "میتھین"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'Electricity produced from the energy of falling water is called:', 'گرتے ہوئے پانی کی توانائی سے پیدا ہونے والی بجلی کہلاتی ہے:', '{"A": {"en": "Hydroelectricity", "ur": "پن بجلی"}, "B": {"en": "Thermal electricity", "ur": "حرارتی بجلی"}, "C": {"en": "Solar electricity", "ur": "شمسی بجلی"}, "D": {"en": "Nuclear electricity", "ur": "نیوکلیئر بجلی"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'In a nuclear power station, heat is produced by:', 'نیوکلیئر بجلی گھر میں حرارت کس عمل سے پیدا ہوتی ہے؟', '{"A": {"en": "Burning of coal", "ur": "کوئلہ جلانے سے"}, "B": {"en": "Fission of uranium nuclei", "ur": "یورینیم کے مرکزوں کی فشن سے"}, "C": {"en": "Burning of gas", "ur": "گیس جلانے سے"}, "D": {"en": "Friction", "ur": "رگڑ سے"}}', 'B'
    UNION ALL SELECT 'short', '2.00', 'What is meant by energy? Write its SI unit.', 'توانائی سے کیا مراد ہے؟ اس کا SI یونٹ لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Differentiate between renewable and non-renewable sources of energy.', 'توانائی کے قابلِ تجدید اور ناقابلِ تجدید ذرائع میں فرق بیان کریں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is biogas? How is it produced?', 'بائیو گیس کیا ہے؟ یہ کیسے تیار کی جاتی ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write two advantages of solar energy.', 'شمسی توانائی کے دو فوائد لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Define power and write its relation with work and time.', 'پاور کی تعریف کریں اور کام اور وقت کے ساتھ اس کا تعلق لکھیں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the main sources of energy: fossil fuels, water, sunlight and wind.', 'توانائی کے بڑے ذرائع بیان کریں: فوسل فیول، پانی، دھوپ اور ہوا۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Explain kinetic energy and potential energy with formulas and examples.', 'حرکی توانائی اور مخفی توانائی کی فارمولوں اور مثالوں کے ساتھ وضاحت کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Write a note on the generation of electricity in thermal and hydel power stations.', 'حرارتی اور پن بجلی گھروں میں بجلی کی پیداوار پر نوٹ لکھیں۔', '', ''
) d
WHERE ch.number = 7
  AND NOT EXISTS (SELECT 1 FROM questions x WHERE x.chapter_id = ch.id AND x.text_en = d.en);

INSERT INTO questions (chapter_id, type, marks, text_en, text_ur, options_json, correct_option, is_exercise, is_active)
SELECT ch.id, d.qtype, CAST(d.marks AS DECIMAL(5,2)), d.en, d.ur, NULLIF(d.opts, ''), NULLIF(d.ans, ''), 0, 1
FROM chapters ch JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'general-science'
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT 'mcq' AS qtype, '1.00' AS marks, 'The SI unit of electric current is:' AS en, 'برقی کرنٹ کا SI یونٹ ہے:' AS ur, '{"A": {"en": "Volt", "ur": "وولٹ"}, "B": {"en": "Ohm", "ur": "اوہم"}, "C": {"en": "Ampere", "ur": "ایمپیئر"}, "D": {"en": "Coulomb", "ur": "کولمب"}}' AS opts, 'C' AS ans
    UNION ALL SELECT 'mcq', '1.00', 'The SI unit of resistance is:', 'مزاحمت کا SI یونٹ ہے:', '{"A": {"en": "Ohm", "ur": "اوہم"}, "B": {"en": "Ampere", "ur": "ایمپیئر"}, "C": {"en": "Volt", "ur": "وولٹ"}, "D": {"en": "Farad", "ur": "فیراڈ"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'Potential difference is measured by:', 'پوٹینشل ڈفرنس کس آلے سے ناپا جاتا ہے؟', '{"A": {"en": "Ammeter", "ur": "ایمیٹر"}, "B": {"en": "Voltmeter", "ur": "وولٹ میٹر"}, "C": {"en": "Thermometer", "ur": "تھرمامیٹر"}, "D": {"en": "Barometer", "ur": "بیرومیٹر"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'In a series combination of resistors, the quantity that remains the same is:', 'مزاحمتوں کے سلسلہ وار ملاپ میں کون سی مقدار یکساں رہتی ہے؟', '{"A": {"en": "Voltage", "ur": "وولٹیج"}, "B": {"en": "Resistance", "ur": "مزاحمت"}, "C": {"en": "Power", "ur": "پاور"}, "D": {"en": "Current", "ur": "کرنٹ"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'In a parallel combination of resistors, the quantity that remains the same is:', 'مزاحمتوں کے متوازی ملاپ میں کون سی مقدار یکساں رہتی ہے؟', '{"A": {"en": "Current", "ur": "کرنٹ"}, "B": {"en": "Potential difference", "ur": "پوٹینشل ڈفرنس"}, "C": {"en": "Resistance", "ur": "مزاحمت"}, "D": {"en": "Charge", "ur": "چارج"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'The unit of capacitance is:', 'کپیسٹنس کا یونٹ ہے:', '{"A": {"en": "Henry", "ur": "ہنری"}, "B": {"en": "Tesla", "ur": "ٹیسلا"}, "C": {"en": "Farad", "ur": "فیراڈ"}, "D": {"en": "Watt", "ur": "واٹ"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'The commercial unit of electrical energy is:', 'برقی توانائی کا تجارتی یونٹ ہے:', '{"A": {"en": "Kilowatt-hour", "ur": "کلوواٹ آور"}, "B": {"en": "Joule", "ur": "جول"}, "C": {"en": "Watt", "ur": "واٹ"}, "D": {"en": "Volt", "ur": "وولٹ"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'The frequency of alternating current supplied in Pakistan is:', 'پاکستان میں سپلائی ہونے والے متبادل کرنٹ کی فریکوئنسی ہے:', '{"A": {"en": "100 Hz", "ur": "100 ہرٹز"}, "B": {"en": "60 Hz", "ur": "60 ہرٹز"}, "C": {"en": "25 Hz", "ur": "25 ہرٹز"}, "D": {"en": "50 Hz", "ur": "50 ہرٹز"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'A generator converts:', 'جنریٹر تبدیل کرتا ہے:', '{"A": {"en": "Electrical energy into mechanical energy", "ur": "برقی توانائی کو میکانیکی توانائی میں"}, "B": {"en": "Mechanical energy into electrical energy", "ur": "میکانیکی توانائی کو برقی توانائی میں"}, "C": {"en": "Heat energy into light energy", "ur": "حرارتی توانائی کو روشنی میں"}, "D": {"en": "Chemical energy into heat energy", "ur": "کیمیائی توانائی کو حرارت میں"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'A battery provides:', 'بیٹری فراہم کرتی ہے:', '{"A": {"en": "Alternating current", "ur": "متبادل کرنٹ"}, "B": {"en": "No current", "ur": "کوئی کرنٹ نہیں"}, "C": {"en": "Direct current", "ur": "یک سمتی کرنٹ"}, "D": {"en": "Magnetic current", "ur": "مقناطیسی کرنٹ"}}', 'C'
    UNION ALL SELECT 'short', '2.00', 'Define coulomb, the unit of charge.', 'چارج کے یونٹ کولمب کی تعریف کریں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Differentiate between alternating current and direct current.', 'متبادل کرنٹ اور یک سمتی کرنٹ میں فرق بیان کریں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is a capacitor? Write its unit.', 'کپیسٹر کیا ہے؟ اس کا یونٹ لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'How is a voltmeter connected in a circuit, and why?', 'وولٹ میٹر کو سرکٹ میں کیسے جوڑا جاتا ہے اور کیوں؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Define one kilowatt-hour.', 'ایک کلوواٹ آور کی تعریف کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Explain the series combination of resistors and derive the formula for equivalent resistance.', 'مزاحمتوں کے سلسلہ وار ملاپ کی وضاحت کریں اور مساوی مزاحمت کا فارمولا اخذ کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Explain the parallel combination of resistors and derive the formula for equivalent resistance.', 'مزاحمتوں کے متوازی ملاپ کی وضاحت کریں اور مساوی مزاحمت کا فارمولا اخذ کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the construction and working of step-up and step-down transformers.', 'اسٹیپ اپ اور اسٹیپ ڈاؤن ٹرانسفارمر کی بناوٹ اور کام کرنے کا طریقہ بیان کریں۔', '', ''
) d
WHERE ch.number = 8
  AND NOT EXISTS (SELECT 1 FROM questions x WHERE x.chapter_id = ch.id AND x.text_en = d.en);

INSERT INTO questions (chapter_id, type, marks, text_en, text_ur, options_json, correct_option, is_exercise, is_active)
SELECT ch.id, d.qtype, CAST(d.marks AS DECIMAL(5,2)), d.en, d.ur, NULLIF(d.opts, ''), NULLIF(d.ans, ''), 0, 1
FROM chapters ch JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'general-science'
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT 'mcq' AS qtype, '1.00' AS marks, 'Which of the following is a semiconductor?' AS en, 'درج ذیل میں سے سیمی کنڈکٹر کون سا ہے؟' AS ur, '{"A": {"en": "Copper", "ur": "تانبا"}, "B": {"en": "Silicon", "ur": "سلیکان"}, "C": {"en": "Glass", "ur": "شیشہ"}, "D": {"en": "Rubber", "ur": "ربڑ"}}' AS opts, 'B' AS ans
    UNION ALL SELECT 'mcq', '1.00', 'Adding a small amount of impurity to a pure semiconductor is called:', 'خالص سیمی کنڈکٹر میں تھوڑی سی ملاوٹ شامل کرنے کو کہتے ہیں:', '{"A": {"en": "Doping", "ur": "ڈوپنگ"}, "B": {"en": "Heating", "ur": "گرم کرنا"}, "C": {"en": "Coating", "ur": "کوٹنگ"}, "D": {"en": "Rectification", "ur": "ریکٹیفکیشن"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'In an N-type semiconductor, the majority charge carriers are:', 'N-ٹائپ سیمی کنڈکٹر میں زیادہ تعداد والے چارج کیریئر ہوتے ہیں:', '{"A": {"en": "Holes", "ur": "ہولز"}, "B": {"en": "Protons", "ur": "پروٹان"}, "C": {"en": "Neutrons", "ur": "نیوٹران"}, "D": {"en": "Electrons", "ur": "الیکٹران"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'A diode allows current to flow:', 'ڈائیوڈ کرنٹ کو بہنے دیتا ہے:', '{"A": {"en": "In both directions", "ur": "دونوں سمتوں میں"}, "B": {"en": "In no direction", "ur": "کسی سمت میں نہیں"}, "C": {"en": "In one direction only", "ur": "صرف ایک سمت میں"}, "D": {"en": "Only at night", "ur": "صرف رات کو"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'The process of converting AC into DC is called:', 'متبادل کرنٹ کو یک سمتی کرنٹ میں تبدیل کرنے کا عمل کہلاتا ہے:', '{"A": {"en": "Amplification", "ur": "ایمپلیفکیشن"}, "B": {"en": "Rectification", "ur": "ریکٹیفکیشن"}, "C": {"en": "Doping", "ur": "ڈوپنگ"}, "D": {"en": "Modulation", "ur": "موڈولیشن"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'A transistor has how many terminals?', 'ٹرانزسٹر کے کتنے ٹرمینل ہوتے ہیں؟', '{"A": {"en": "Three", "ur": "تین"}, "B": {"en": "Two", "ur": "دو"}, "C": {"en": "Four", "ur": "چار"}, "D": {"en": "Five", "ur": "پانچ"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'The part of a computer called its "brain" is the:', 'کمپیوٹر کا کون سا حصہ اس کا "دماغ" کہلاتا ہے؟', '{"A": {"en": "Keyboard", "ur": "کی بورڈ"}, "B": {"en": "Mouse", "ur": "ماؤس"}, "C": {"en": "Printer", "ur": "پرنٹر"}, "D": {"en": "CPU", "ur": "سی پی یو"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'One byte is equal to:', 'ایک بائٹ برابر ہے:', '{"A": {"en": "4 bits", "ur": "4 بٹس"}, "B": {"en": "16 bits", "ur": "16 بٹس"}, "C": {"en": "8 bits", "ur": "8 بٹس"}, "D": {"en": "2 bits", "ur": "2 بٹس"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'The memory whose data is lost when the computer is switched off is:', 'وہ میموری جس کا ڈیٹا کمپیوٹر بند ہونے پر ختم ہو جاتا ہے:', '{"A": {"en": "RAM", "ur": "ریم"}, "B": {"en": "ROM", "ur": "روم"}, "C": {"en": "Hard disk", "ur": "ہارڈ ڈسک"}, "D": {"en": "USB drive", "ur": "یو ایس بی ڈرائیو"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'The worldwide network of computers is called the:', 'کمپیوٹرز کا عالمی نیٹ ورک کہلاتا ہے:', '{"A": {"en": "Intranet", "ur": "انٹرانیٹ"}, "B": {"en": "Internet", "ur": "انٹرنیٹ"}, "C": {"en": "Telegraph", "ur": "ٹیلی گراف"}, "D": {"en": "Radar", "ur": "ریڈار"}}', 'B'
    UNION ALL SELECT 'short', '2.00', 'What are semiconductors? Give two examples.', 'سیمی کنڈکٹر کیا ہیں؟ دو مثالیں دیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is meant by doping?', 'ڈوپنگ سے کیا مراد ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write two uses of a transistor.', 'ٹرانزسٹر کے دو استعمالات لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Differentiate between hardware and software.', 'ہارڈ ویئر اور سافٹ ویئر میں فرق بیان کریں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is rectification?', 'ریکٹیفکیشن کیا ہے؟', '', ''
    UNION ALL SELECT 'long', '5.00', 'Explain a P-N junction diode and its behaviour in forward and reverse bias.', 'P-N جنکشن ڈائیوڈ اور فارورڈ اور ریورس بائیس میں اس کے رویے کی وضاحت کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the main parts of a computer and the function of each.', 'کمپیوٹر کے بڑے حصے اور ہر ایک کا کام بیان کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Write a note on the uses of computers and the internet in education, banking and health.', 'تعلیم، بینکاری اور صحت میں کمپیوٹر اور انٹرنیٹ کے استعمالات پر نوٹ لکھیں۔', '', ''
) d
WHERE ch.number = 9
  AND NOT EXISTS (SELECT 1 FROM questions x WHERE x.chapter_id = ch.id AND x.text_en = d.en);

INSERT INTO questions (chapter_id, type, marks, text_en, text_ur, options_json, correct_option, is_exercise, is_active)
SELECT ch.id, d.qtype, CAST(d.marks AS DECIMAL(5,2)), d.en, d.ur, NULLIF(d.opts, ''), NULLIF(d.ans, ''), 0, 1
FROM chapters ch JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'general-science'
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT 'mcq' AS qtype, '1.00' AS marks, 'In the word LASER, the letter "S" stands for:' AS en, 'لفظ LASER میں حرف "S" سے مراد ہے:' AS ur, '{"A": {"en": "Simple", "ur": "سادہ"}, "B": {"en": "Sound", "ur": "آواز"}, "C": {"en": "Stimulated", "ur": "اسٹیمولیٹڈ (تحریک شدہ)"}, "D": {"en": "Solar", "ur": "شمسی"}}' AS opts, 'C' AS ans
    UNION ALL SELECT 'mcq', '1.00', 'Atoms of the same element having different numbers of neutrons are called:', 'ایک ہی عنصر کے وہ ایٹم جن میں نیوٹران کی تعداد مختلف ہو، کہلاتے ہیں:', '{"A": {"en": "Isotopes", "ur": "آئسوٹوپس"}, "B": {"en": "Ions", "ur": "آئنز"}, "C": {"en": "Molecules", "ur": "مالیکیول"}, "D": {"en": "Compounds", "ur": "مرکبات"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'Optical fibres work on the principle of:', 'آپٹیکل فائبر کس اصول پر کام کرتے ہیں؟', '{"A": {"en": "Refraction only", "ur": "صرف انعطاف"}, "B": {"en": "Total internal reflection", "ur": "مکمل اندرونی انعکاس"}, "C": {"en": "Diffraction", "ur": "انحراف"}, "D": {"en": "Absorption", "ur": "جذب"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Ultrasound scanning uses:', 'الٹرا ساؤنڈ اسکیننگ میں استعمال ہوتی ہیں:', '{"A": {"en": "X-rays", "ur": "ایکس ریز"}, "B": {"en": "Gamma rays", "ur": "گاما شعاعیں"}, "C": {"en": "Radio waves", "ur": "ریڈیائی لہریں"}, "D": {"en": "High-frequency sound waves", "ur": "زیادہ فریکوئنسی کی آواز کی لہریں"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'A CT scan is made with the help of:', 'سی ٹی اسکین کس کی مدد سے کیا جاتا ہے؟', '{"A": {"en": "X-rays", "ur": "ایکس ریز"}, "B": {"en": "Sound waves", "ur": "آواز کی لہریں"}, "C": {"en": "Infrared rays", "ur": "زیریں سرخ شعاعیں"}, "D": {"en": "Visible light", "ur": "نظر آنے والی روشنی"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'The radioisotope used in the diagnosis and treatment of thyroid disorders is:', 'تھائیرائیڈ کی بیماریوں کی تشخیص اور علاج میں استعمال ہونے والا ریڈیو آئسوٹوپ ہے:', '{"A": {"en": "Carbon-14", "ur": "کاربن-14"}, "B": {"en": "Cobalt-60", "ur": "کوبالٹ-60"}, "C": {"en": "Iodine-131", "ur": "آیوڈین-131"}, "D": {"en": "Uranium-235", "ur": "یورینیم-235"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'The age of old fossils is found by using:', 'پرانے فوسلز کی عمر معلوم کرنے کے لیے استعمال ہوتا ہے:', '{"A": {"en": "Iodine-131", "ur": "آیوڈین-131"}, "B": {"en": "Carbon-14", "ur": "کاربن-14"}, "C": {"en": "Sodium-24", "ur": "سوڈیم-24"}, "D": {"en": "Phosphorus-32", "ur": "فاسفورس-32"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Microwaves are used in:', 'مائیکرو ویوز استعمال ہوتی ہیں:', '{"A": {"en": "Photography only", "ur": "صرف فوٹوگرافی میں"}, "B": {"en": "Making glass", "ur": "شیشہ بنانے میں"}, "C": {"en": "Sugar refining", "ur": "چینی صاف کرنے میں"}, "D": {"en": "Radar and cooking ovens", "ur": "ریڈار اور کھانا پکانے کے اوون میں"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'In Pakistan, sugar is mainly obtained from:', 'پاکستان میں چینی زیادہ تر کس سے حاصل کی جاتی ہے؟', '{"A": {"en": "Sugarcane", "ur": "گنا"}, "B": {"en": "Wheat", "ur": "گندم"}, "C": {"en": "Cotton", "ur": "کپاس"}, "D": {"en": "Rice", "ur": "چاول"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'Cobalt-60 is mainly used for:', 'کوبالٹ-60 زیادہ تر کس کام آتا ہے؟', '{"A": {"en": "Dating fossils", "ur": "فوسلز کی عمر معلوم کرنا"}, "B": {"en": "Treatment of cancer", "ur": "کینسر کا علاج"}, "C": {"en": "Cooking food", "ur": "کھانا پکانا"}, "D": {"en": "Making paper", "ur": "کاغذ بنانا"}}', 'B'
    UNION ALL SELECT 'short', '2.00', 'What are isotopes? Name the isotopes of hydrogen.', 'آئسوٹوپس کیا ہیں؟ ہائیڈروجن کے آئسوٹوپس کے نام لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write two medical uses of laser.', 'لیزر کے دو طبی استعمالات لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is ultrasound? Write one of its uses.', 'الٹرا ساؤنڈ کیا ہے؟ اس کا ایک استعمال لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write two uses of microwaves.', 'مائیکرو ویوز کے دو استعمالات لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is a CT scan?', 'سی ٹی اسکین کیا ہے؟', '', ''
    UNION ALL SELECT 'long', '5.00', 'Explain how an optical fibre works and describe its uses in communication and medicine.', 'آپٹیکل فائبر کیسے کام کرتا ہے؟ مواصلات اور طب میں اس کے استعمالات بیان کریں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Write a note on laser and its uses in industry and medicine.', 'لیزر اور صنعت و طب میں اس کے استعمالات پر نوٹ لکھیں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the uses of electromagnetic waves (radio waves, microwaves and X-rays) in daily life.', 'روزمرہ زندگی میں برقناطیسی لہروں (ریڈیائی لہریں، مائیکرو ویوز اور ایکس ریز) کے استعمالات بیان کریں۔', '', ''
) d
WHERE ch.number = 10
  AND NOT EXISTS (SELECT 1 FROM questions x WHERE x.chapter_id = ch.id AND x.text_en = d.en);

INSERT INTO questions (chapter_id, type, marks, text_en, text_ur, options_json, correct_option, is_exercise, is_active)
SELECT ch.id, d.qtype, CAST(d.marks AS DECIMAL(5,2)), d.en, d.ur, NULLIF(d.opts, ''), NULLIF(d.ans, ''), 0, 1
FROM chapters ch JOIN subjects s ON s.id = ch.subject_id AND s.slug = 'general-science'
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT 'mcq' AS qtype, '1.00' AS marks, 'The space research agency of Pakistan is:' AS en, 'پاکستان کا خلائی تحقیقاتی ادارہ ہے:' AS ur, '{"A": {"en": "NASA", "ur": "ناسا"}, "B": {"en": "PAEC", "ur": "پی اے ای سی"}, "C": {"en": "SUPARCO", "ur": "سپارکو"}, "D": {"en": "PCSIR", "ur": "پی سی ایس آئی آر"}}' AS opts, 'C' AS ans
    UNION ALL SELECT 'mcq', '1.00', 'Pakistan''s first rocket, launched from Sonmiani in 1962, was:', '1962 میں سونمیانی سے چھوڑا جانے والا پاکستان کا پہلا راکٹ تھا:', '{"A": {"en": "Rehbar-I", "ur": "رہبر-I"}, "B": {"en": "Ghauri", "ur": "غوری"}, "C": {"en": "PakSat-1R", "ur": "پاک سیٹ-1R"}, "D": {"en": "Apollo", "ur": "اپالو"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'The Pakistan Atomic Energy Commission (PAEC) was established in:', 'پاکستان اٹامک انرجی کمیشن (پی اے ای سی) کب قائم ہوا؟', '{"A": {"en": "1947", "ur": "1947"}, "B": {"en": "1956", "ur": "1956"}, "C": {"en": "1972", "ur": "1972"}, "D": {"en": "1998", "ur": "1998"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'Pakistan''s first nuclear power plant, KANUPP, is located in:', 'پاکستان کا پہلا ایٹمی بجلی گھر کینپ (KANUPP) کہاں واقع ہے؟', '{"A": {"en": "Lahore", "ur": "لاہور"}, "B": {"en": "Chashma", "ur": "چشمہ"}, "C": {"en": "Islamabad", "ur": "اسلام آباد"}, "D": {"en": "Karachi", "ur": "کراچی"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'Pakistan conducted its nuclear tests in:', 'پاکستان نے ایٹمی دھماکے کس سال کیے؟', '{"A": {"en": "1974", "ur": "1974"}, "B": {"en": "1988", "ur": "1988"}, "C": {"en": "1998", "ur": "1998"}, "D": {"en": "2005", "ur": "2005"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'A satellite that appears fixed above one place on the earth is called:', 'وہ سیٹلائٹ جو زمین پر ایک ہی جگہ کے اوپر ٹھہرا ہوا نظر آئے، کہلاتا ہے:', '{"A": {"en": "Geostationary satellite", "ur": "جیو اسٹیشنری سیٹلائٹ"}, "B": {"en": "Natural satellite", "ur": "قدرتی سیٹلائٹ"}, "C": {"en": "Polar satellite", "ur": "قطبی سیٹلائٹ"}, "D": {"en": "Spy satellite", "ur": "جاسوس سیٹلائٹ"}}', 'A'
    UNION ALL SELECT 'mcq', '1.00', 'The first person to walk on the moon was:', 'چاند پر قدم رکھنے والا پہلا انسان تھا:', '{"A": {"en": "Yuri Gagarin", "ur": "یوری گیگارن"}, "B": {"en": "Neil Armstrong", "ur": "نیل آرمسٹرانگ"}, "C": {"en": "Galileo", "ur": "گلیلیو"}, "D": {"en": "Newton", "ur": "نیوٹن"}}', 'B'
    UNION ALL SELECT 'mcq', '1.00', 'The world''s first artificial satellite, launched in 1957, was:', '1957 میں چھوڑا جانے والا دنیا کا پہلا مصنوعی سیٹلائٹ تھا:', '{"A": {"en": "Badar-I", "ur": "بدر-I"}, "B": {"en": "Hubble", "ur": "ہبل"}, "C": {"en": "Apollo-11", "ur": "اپالو-11"}, "D": {"en": "Sputnik-1", "ur": "سپوتنک-1"}}', 'D'
    UNION ALL SELECT 'mcq', '1.00', 'The Nuclear Institute for Agriculture and Biology (NIAB) is located in:', 'نیوکلیئر انسٹی ٹیوٹ فار ایگریکلچر اینڈ بائیولوجی (NIAB) کہاں واقع ہے؟', '{"A": {"en": "Multan", "ur": "ملتان"}, "B": {"en": "Peshawar", "ur": "پشاور"}, "C": {"en": "Faisalabad", "ur": "فیصل آباد"}, "D": {"en": "Quetta", "ur": "کوئٹہ"}}', 'C'
    UNION ALL SELECT 'mcq', '1.00', 'The moon is a ___ satellite of the earth.', 'چاند زمین کا ___ سیٹلائٹ ہے۔', '{"A": {"en": "Artificial", "ur": "مصنوعی"}, "B": {"en": "Natural", "ur": "قدرتی"}, "C": {"en": "Communication", "ur": "مواصلاتی"}, "D": {"en": "Weather", "ur": "موسمی"}}', 'B'
    UNION ALL SELECT 'short', '2.00', 'What is a satellite? Name its two types.', 'سیٹلائٹ کیا ہے؟ اس کی دو اقسام کے نام لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is a geostationary satellite?', 'جیو اسٹیشنری سیٹلائٹ کیا ہے؟', '', ''
    UNION ALL SELECT 'short', '2.00', 'Write two uses of nuclear technology in medicine.', 'طب میں ایٹمی ٹیکنالوجی کے دو استعمالات لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'Name two nuclear power plants of Pakistan.', 'پاکستان کے دو ایٹمی بجلی گھروں کے نام لکھیں۔', '', ''
    UNION ALL SELECT 'short', '2.00', 'What is remote sensing?', 'ریموٹ سینسنگ کیا ہے؟', '', ''
    UNION ALL SELECT 'long', '5.00', 'Write a note on the nuclear programme of Pakistan and its peaceful uses.', 'پاکستان کے ایٹمی پروگرام اور اس کے پُرامن استعمالات پر نوٹ لکھیں۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Write a note on the major landmarks of space exploration, from Sputnik-1 to the moon landing.', 'خلائی تحقیق کے اہم سنگِ میل پر نوٹ لکھیں، سپوتنک-1 سے چاند پر اترنے تک۔', '', ''
    UNION ALL SELECT 'long', '5.00', 'Describe the role of nuclear technology in the agriculture and health sectors of Pakistan.', 'پاکستان میں زراعت اور صحت کے شعبوں میں ایٹمی ٹیکنالوجی کے کردار کو بیان کریں۔', '', ''
) d
WHERE ch.number = 11
  AND NOT EXISTS (SELECT 1 FROM questions x WHERE x.chapter_id = ch.id AND x.text_en = d.en);

-- 4) Patterns (same as other subjects)
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Chapter test 30 marks','chapter',10,5,5,2,2,30,40 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10' WHERE s.slug = 'general-science'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='Chapter test 30 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Two-chapter test 40 marks','two_chapter',12,8,6,4,2,40,60 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10' WHERE s.slug = 'general-science'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='Two-chapter test 40 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Quarter book test 60 marks','quarter',12,8,8,4,2,60,120 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10' WHERE s.slug = 'general-science'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='Quarter book test 60 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Half book test 60 marks','half',15,10,8,5,3,60,150 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10' WHERE s.slug = 'general-science'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='Half book test 60 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'Full book test 60 marks','full',15,10,8,5,3,60,150 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10' WHERE s.slug = 'general-science'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='Full book test 60 marks');
INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes)
SELECT s.id,'MCQ bank 15','mcq',15,0,0,0,0,15,20 FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10' WHERE s.slug = 'general-science'
AND NOT EXISTS (SELECT 1 FROM patterns x WHERE x.subject_id=s.id AND x.name='MCQ bank 15');

-- 5) Ready tests: chapter-wise (7-8 free), two-chapter pairs 7-8 (free) + 9-10, quarter (free), half + full (Pro)
INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id, (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='chapter' ORDER BY p.id LIMIT 1),
  'chapter', CONCAT('[', ch.id, ']'), CONCAT(s.name,' Chapter ',ch.number,' Test'), ch.is_free, ch.number
FROM chapters ch JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id AND c.name='10'
WHERE s.slug='general-science'
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title=CONCAT(s.name,' Chapter ',ch.number,' Test'));

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id, (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='two_chapter' ORDER BY p.id LIMIT 1),
  'two_chapter', CONCAT('[', a.id, ', ', b.id, ']'),
  CONCAT(s.name,' Two-Chapter Test (Ch ',a.number,'-',b.number,')'), CASE WHEN a.number=7 THEN 1 ELSE 0 END, 100+a.number
FROM chapters a JOIN chapters b ON b.subject_id=a.subject_id AND b.number=a.number+1
JOIN subjects s ON s.id=a.subject_id JOIN classes c ON c.id=s.class_id AND c.name='10'
WHERE s.slug='general-science' AND MOD(a.number,2)=1
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title=CONCAT(s.name,' Two-Chapter Test (Ch ',a.number,'-',b.number,')'));

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id, (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='quarter' ORDER BY p.id LIMIT 1),
  'quarter', CONCAT('[',(SELECT GROUP_CONCAT(ch.id ORDER BY ch.number) FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group IN ('quarter')),']'),
  CONCAT(s.name,' Quarter Book Test'), 1, 900
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10' WHERE s.slug = 'general-science'
AND EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id)
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title=CONCAT(s.name,' Quarter Book Test'));

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id, (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='half' ORDER BY p.id LIMIT 1),
  'half', CONCAT('[',(SELECT GROUP_CONCAT(ch.id ORDER BY ch.number) FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group IN ('quarter','half')),']'),
  CONCAT(s.name,' Half Book Test'), 0, 901
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10' WHERE s.slug = 'general-science'
AND EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id)
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title=CONCAT(s.name,' Half Book Test'));

INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order)
SELECT s.id, (SELECT p.id FROM patterns p WHERE p.subject_id=s.id AND p.category='full' ORDER BY p.id LIMIT 1),
  'full', CONCAT('[',(SELECT GROUP_CONCAT(ch.id ORDER BY ch.number) FROM chapters ch WHERE ch.subject_id=s.id AND ch.syllabus_group IN ('quarter','half','full')),']'),
  CONCAT(s.name,' Full Book Test'), 0, 902
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10' WHERE s.slug = 'general-science'
AND EXISTS (SELECT 1 FROM chapters ch WHERE ch.subject_id=s.id)
AND NOT EXISTS (SELECT 1 FROM ready_tests rt WHERE rt.subject_id=s.id AND rt.title=CONCAT(s.name,' Full Book Test'));

-- 6) Smart Syllabus 2027
INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order)
SELECT s.id, 2027, ch.id, CAST(d.whole AS UNSIGNED), d.detail, CAST(d.so AS UNSIGNED)
FROM subjects s
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT '' AS num, '0' AS whole, 'PECTAA notification 20.11.2026 (Annex-A): Revised Smart Syllabus / ALP General Science Grade-10, session 2026-27, BISE Annual Exam 2027.' AS detail, '0' AS so
    UNION ALL SELECT '', '0', 'Neeche diye topics aur exercise sawalon se paper ke kisi hisse mein sawal nahi. Koi chapter poora nahi nikala.', '10'
    UNION ALL SELECT '7', '0', '7.3 Interconversion of Energy (p. 94-95), Exercise: Q# 4 (i), Q# 7; 7.8 Degradation of Environment (p. 103-104), Exercise: Q# 3 (v), Q# 4 (iv).', '20'
    UNION ALL SELECT '8', '0', '8.11 Dangers of Electricity and Precautionary Measures (p. 120-122). Exercise: koi sawal nahi nikala.', '30'
    UNION ALL SELECT '10', '0', '10.9 E.E.G. (Electroencephalography) (p. 159). Exercise: Q# 4 (iv).', '40'
) d
LEFT JOIN chapters ch ON ch.subject_id = s.id AND d.num <> '' AND ch.number = CAST(d.num AS UNSIGNED)
WHERE s.slug = 'general-science'
  AND (d.num = '' OR ch.id IS NOT NULL)
  AND NOT EXISTS (SELECT 1 FROM smart_syllabus x WHERE x.subject_id = s.id AND x.session_year = 2027);

-- 7) Official pairing scheme 2027
INSERT IGNORE INTO pairing_schemes
  (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
   mcq_count, mcq_marks, short_total, short_attempt, short_marks_each, long_total, long_attempt, long_marks_each, note, is_active)
SELECT s.class_id, s.id, 2027, 75, '2:30 hours (Objective 20 min + Subjective 2:10)', 15, 60,
       15, 15, 27, 18, 2, 5, 3, 8, 'PECTAA notification 20.11.2026 (Annex-A) ke mutabiq, Smart Syllabus (ALP) BISE Exam 2027. Excluded hissa se koi sawal nahi. MCQs poori kitab (chapter 7-11) se. Board paper mein har long sawal 8 marks ka hai.', 1
FROM subjects s JOIN classes c ON c.id = s.class_id AND c.name = '10' WHERE s.slug = 'general-science';

INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
SELECT ps.id, r.section, r.label, r.chapters, r.attempt, CAST(r.marks AS DECIMAL(6,1)), CAST(r.so AS UNSIGNED)
FROM pairing_schemes ps
JOIN subjects s ON s.id = ps.subject_id AND s.slug = 'general-science'
JOIN classes c ON c.id = s.class_id AND c.name = '10'
JOIN (
    SELECT 'Objective' AS section, 'Q-1 MCQs' AS label, '7, 8, 9, 10, 11' AS chapters, 'Har chapter se 3' AS attempt, '15' AS marks, '10' AS so
    UNION ALL SELECT 'Part-I Short', 'Q-2 Short answers', '7, 11', '9 mein se 6 karo · ch 7 se 5, ch 11 se 4', '12', '20'
    UNION ALL SELECT 'Part-I Short', 'Q-3 Short answers', '8', '9 mein se 6 karo · sab ch 8 se', '12', '30'
    UNION ALL SELECT 'Part-I Short', 'Q-4 Short answers', '9, 10', '9 mein se 6 karo · ch 9 se 5, ch 10 se 4', '12', '40'
    UNION ALL SELECT 'Part-II Detailed', 'Q-5 to Q-9 Detailed', '7, 8, 9, 10, 11', '5 mein se 3 karo · har chapter se 1 (Q-5: ch 7 … Q-9: ch 11) · har sawal 8', '24', '50'
) r
WHERE ps.session_year = 2027
  AND NOT EXISTS (SELECT 1 FROM pairing_scheme_rows x WHERE x.scheme_id = ps.id);
