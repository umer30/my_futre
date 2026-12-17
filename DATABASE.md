# DATABASE.md — Data Model

> Engine: **MariaDB** (XAMPP), charset `utf8mb4`. SQL rules [AGENTS.md](AGENTS.md) mein.
> Asal schema: `database/schema.sql`. Ye file summary hai, schema hi source of truth hai.

## Tables (actual, maujood)
| Table | Kaam | Ahem columns / relations |
|---|---|---|
| `classes` | 4 classes | `name` (9/10/11/12), `label`, `sort_order` |
| `subjects` | 36 subjects | `class_id` FK, `name`, `slug` |
| `chapters` | 468 chapters | `subject_id` FK, `number`, `title_en`, `title_ur`, `is_free` (pehle 2 = 1), `syllabus_group` (quarter/half/full) |
| `users` | Accounts | `role` (institute/teacher/student/admin), `name`, `institute_name`, `email` unique, `mobile`, `password_hash`, `logo_path`, `email_verified_at`, `google_id` unique (Google Sign-In, NULL = linked nahi), `avatar_url` |
| `questions` | Sawal bank | `chapter_id` FK, `type` (mcq/short/long/composition/grammar/translation), `marks`, `text_en`, `text_ur`, `options_json` (TEXT), `correct_option`, `is_exercise`, `is_active` |
| `patterns` | Paper patterns | `subject_id`, `category`, mcq/short/long counts, `total_marks`, `time_minutes` |
| `ready_tests` | Tayyar tests | `subject_id`, `category` (chapter/two_chapter/quarter/half/full/mcq), `title`, `is_free` |
| `ready_test_questions` | Test ↔ sawal | `ready_test_id` FK, `question_id` FK, `sort_order` |
| `payments` | Manual payment | `user_id`, `amount`, `method` (jazzcash/easypaisa/other), `transaction_id`, `screenshot_path` (private), `status` (pending/verified/rejected/refunded), `plan_type` (classes/institute/institute_plus), `plan_label`, `coupon_code`, `discount_amount`, `original_amount` (`amount` = asal paid/discounted) |
| `subscriptions` | Pro access | `user_id`, class/bundle, `starts_at`/`expires_at` **DATETIME**, `status` (active/expired/cancelled) |
| `generated_papers` | Bane hue papers | `user_id`, `paper_code`, `medium`, `answer_key`, `is_watermarked` |
| `downloads` | Word limit count | `user_id`, `format` (pdf/docx/zip), `created_at` |
| `schedules` | Test schedules | `user_id`, `title`, `start_date`, `skip_sundays`, `holidays_json`/`subject_ids_json`/`schedule_json` (TEXT) |
| `settings` | Key-value settings | `setting_key` PK, `setting_value` — prices (`price_*`), `wallet_number`, `pro_valid_until`, Word daily limit |
| `login_attempts` | Login throttling | `email`, `ip`, `attempted_at` DATETIME |
| `support_threads` | Support chat | `user_id` FK, `subject`, `status` (open/closed), `last_message_at` DATETIME |
| `support_messages` | Chat messages | `thread_id` FK, `sender_id` FK, `is_admin`, `body`, `image_path`, `is_read` |
| `institutes` | Academy plan | `owner_user_id` FK, `plan` (institute/institute_plus), `teacher_limit` (owner count nahi), `join_code` unique, `status` (pending/active/expired), `starts_at`/`expires_at` DATETIME |
| `institute_members` | Institute ↔ user | `institute_id` FK, `user_id` FK, `role` (owner/teacher), unique pair |
| `institute_leads` | Academy lead form | `academy_name`, `owner_name`, `phone`, `city`, `teacher_count`, `classes_wanted`, `status` (new/contacted/converted/rejected) |
| `referrals` | Teacher referral | `referrer_id` FK, `referred_user_id` FK unique, `status` (pending/paid/rewarded/cancelled), `payment_id` FK, `reward_amount`, `rewarded_at` DATETIME |
| `coupons` | Discount codes | `code` unique UPPERCASE, `discount_type` (percent/fixed), `discount_value`, `applies_to` (all/class/institute), `max_uses` NULL=unlimited, `used_count` (sirf approval par barhta hai, refund par kam), `per_user_limit`, `starts_at`/`expires_at` DATETIME, `is_active` |
| `pairing_schemes` | Admin-entered pairing scheme per class/subject/year | `class_id`, `subject_id`, `session_year` (unique teeno), `total_marks`, `duration`, structured `mcq_count`/`mcq_marks`, `short_total`/`short_attempt`/`short_marks_each`, `long_total`/`long_attempt`/`long_marks_each`, `note`, `is_active` |
| `pairing_scheme_rows` | Scheme ki chapter-wise rows | `scheme_id` FK cascade, `section`, `question_label`, `chapters_text`, `attempt_rule`, `marks`, `sort_order` |
| `past_papers` | Board past papers (admin-added) | `class_id`, `subject_id`, `board`, `year`, `group_name`, `title`, `file_path` (private uploads/past-papers) ya `external_url`, `is_pro` (1 = us class ki subscription lazmi) |
| `past_paper_questions` | Past paper ka structured data (admin-added) | `past_paper_id` FK cascade, `type` mcq/short/long, `question_en/ur`, `options_json`, `correct_option`, `marks`, `sort_order` |
| `past_paper_downloads` | Free-limit ginne ke liye download log | `user_id` FK, `past_paper_id` FK (dono cascade); free limit alag papers ki ginti par hai |
| `referral_payouts` | Commission withdrawal | `user_id` FK, `amount`, `method` (jazzcash/easypaisa), `account_number`, `account_title`, `status` (requested/paid/rejected), `paid_at` DATETIME |

`users` mein referral columns bhi hain: `referral_code` unique (existing users
ko SQL backfill `R` + padded id deta hai, naye users ko PHP random code),
`referred_by` (index hai, FK nahi — re-import safety ke liye).

Note: JSON columns asal mein TEXT hain (MariaDB compatibility); PHP mein
`json_encode`/`json_decode` hota hai. `CAST(... AS JSON)` kabhi use na karo.

## SQL files aur import order (fresh setup)
1. `database/schema.sql` — saari base tables.
2. `database/seed-sample.sql` — 4 classes, 36 subjects, Class 9 Physics sample.
3. `database/seed-phase2a.sql` — patterns + ready tests (sample subject).
4. `database/seed-phase2b.sql` — schedules table + Word daily limit setting.
5. `database/update-2026-12-12.sql` — **sab se zaroori:** 468 chapters,
   har subject ke patterns/ready tests, real Urdu/Tarjuma titles, settings,
   login_attempts. Bina is ke sirf Class 9 Physics dikhega.
6. `database/seed-mcq-class9-10.sql` — 2,210 MCQ (Class 9+10).
7. `database/seed-mcq-class11.sql` — 1,300 MCQ (1st Year).
8. `database/seed-mcq-class12.sql` — 1,170 MCQ (2nd Year).
9. `database/update-support-chat.sql` — support tables.
10. `database/update-institute-plan.sql` — institute tables + payments
    `plan_type`/`plan_label` columns + institute price/limit settings defaults.
11. `database/update-referral.sql` — referral tables + users
    `referral_code`/`referred_by` columns + existing users ko code backfill +
    `referral_commission_percent` (20) / `referral_min_withdraw` (500) settings.

12. `database/update-coupons.sql` — coupons table + payments par
    `coupon_code`/`discount_amount`/`original_amount` columns + example
    coupon DEMO20 (20%, max 100, per user 1; admin deactivate kar sakta hai,
    dobara import par wapas active nahi hota).

13. `database/seed-subjective-class9.sql` — 904 short/long sawal (Class 9,
    har chapter 5 short 2 marks + 3 long 5 marks).
14. `database/seed-subjective-class10.sql` — 864 short/long sawal (Class 10).
15. `database/seed-subjective-class11.sql` — 1,040 short/long sawal
    (1st Year, 130 chapters x 8).
16. `database/seed-subjective-class12.sql` — 936 short/long sawal
    (2nd Year, 117 chapters x 8). Subjective kul 3,744 (468 chapters x 8).

17. `database/update-google-signin.sql` — users par `google_id` (unique) +
    `avatar_url` columns aur `google_client_id` setting (default khaali =
    Google button band). Client ID Admin > Settings se lagti hai; client
    secret is flow mein hota hi nahi.
18. `database/update-past-papers.sql` — past_papers table (khali, koi seed
    nahi; content admin add karta hai).
19. `database/update-pairing-schemes.sql` — pairing_schemes +
    pairing_scheme_rows tables (khali, koi seed nahi; admin editor se
    data enter hota hai, warna estimated scheme fallback).
20. `database/update-past-paper-limit.sql` — past_paper_downloads table +
    `past_paper_free_limit` setting (default 5; Pro unlimited).
21. `database/update-past-paper-questions.sql` — past_paper_questions table
    (khali, koi seed nahi; data Admin > Past Papers > Edit se add hota hai,
    phir medium/answer-key/bubble ke saath PDF + Word banta hai).

22. `database/update-ready-test-free-flags.sql` — half/full-book ready tests
    ko Pro (`is_free=0`) karta hai; purani seed ne half ko galti se Free
    kar diya tha (pricing table half/full ko Pro kehta hai).

Saari files idempotent hain (dobara import se duplicate nahi banta).
MCQ seeds `NOT EXISTS (chapter_id + text_en)` guard use karte hain.
Bari files phpMyAdmin upload limit ki wajah se class-wise split hain.

## Verification queries (phpMyAdmin SQL tab)
```sql
SELECT c.name, COUNT(*) AS mcqs FROM questions q
JOIN chapters ch ON ch.id=q.chapter_id
JOIN subjects s ON s.id=ch.subject_id
JOIN classes c ON c.id=s.class_id GROUP BY c.name;
SELECT COUNT(*) AS total_chapters FROM chapters;  -- 468 hona chahiye
SELECT c.name, q.type, COUNT(*) AS total FROM questions q
JOIN chapters ch ON ch.id=q.chapter_id
JOIN subjects s ON s.id=ch.subject_id
JOIN classes c ON c.id=s.class_id GROUP BY c.name, q.type;
```

## Referral balance rule
Available balance = `SUM(reward_amount)` jahan status `rewarded` hai
− `SUM(amount)` jahan payout status `requested` ya `paid` hai.
Isi liye payout request balance reserve karti hai aur reject par release
ho jata hai; alag balance column nahi hai, hamesha inhi tables se banta hai.

## Coupon rule
Payable kam se kam Rs 1 rehta hai (discount price se zyada nahi hota).
`used_count` sirf verified payment par barhta hai; pending payment
per-user limit mein count hoti hai lekin global `max_uses` nahi khaati.
Referral commission `payments.amount` (discounted) par banta hai.

## Backup
Code GitHub par safe hai. Database, `config.php` aur `uploads/` sirf Umer ke
PC par hain — in teeno ka backup lazmi hai (zip karke USB/Drive par bhi rakho).
