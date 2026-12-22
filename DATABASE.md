# DATABASE.md — Data Model

> Engine: **MariaDB** (XAMPP), charset `utf8mb4`. SQL rules [AGENTS.md](AGENTS.md) mein.
> Asal schema: `database/schema.sql`. Ye file summary hai, schema hi source of truth hai.

## Tables (actual, maujood)
| Table | Kaam | Ahem columns / relations |
|---|---|---|
| `classes` | 4 classes | `name` (9/10/11/12), `label`, `sort_order` |
| `boards` | Punjab ke 9 BISE boards (21 Dec) | `name` unique (Bahawalpur, D.G. Khan, Faisalabad, Gujranwala, Lahore, Multan, Rawalpindi, Sahiwal, Sargodha), `slug` unique, `code` (BISE LHR waghera), `sort_order`, `is_active`. Admin > Boards se manage; SQL `database/update-boards-2026-12-21.sql` |
| `subjects` | 39 subjects (Class 9 aur 10 General Science + Class 9 Ethics samet) | `class_id` FK, `name`, `slug` |
| `chapters` | 476 chapters (Class 9 Computer naye book ke 9 units + General Science 9 ke 6 + General Science 10 ke 5, number 7-11 + Ethics 9 ke 5) | `subject_id` FK, `number`, `title_en`, `title_ur`, `is_free` (pehle 2 = 1), `syllabus_group` (quarter/half/full) |
| `users` | Accounts | `role` (institute/teacher/student/admin), `name`, `institute_name`, `email` unique (NULL ho sakta hai: owner ka banaya teacher), `username` unique (NULL = nahi; My Teachers login), `mobile`, `password_hash`, `logo_path`, `email_verified_at`, `google_id` unique (Google Sign-In, NULL = linked nahi), `avatar_url`, `paper_footer` (paper ke neeche apni line, max 150, NULL = kuch nahi), `brand_changes` (Pro par naam/logo kitni dafa badla; had `settings.brand_change_limit`, admin reset), `board_id` (user ka apna BISE board, NULL = select nahi kiya; profile/register se) |
| `questions` | Sawal bank | `chapter_id` FK, `type` (mcq/short/long/composition/grammar/translation), `marks`, `text_en`, `text_ur`, `options_json` (TEXT), `correct_option`, `is_exercise`, `is_active` |
| `patterns` | Paper patterns | `subject_id`, `category`, mcq/short/long counts, `total_marks`, `time_minutes` |
| `ready_tests` | Tayyar tests | `subject_id`, `category` (chapter/two_chapter/quarter/half/full/mcq), `title`, `is_free` |
| `ready_test_questions` | Test ↔ sawal | `ready_test_id` FK, `question_id` FK, `sort_order` |
| `payments` | Manual payment | `user_id`, `amount`, `method` (jazzcash/easypaisa/other), `transaction_id`, `screenshot_path` (private), `status` (pending/verified/rejected/refunded), `plan_type` (classes/institute/institute_plus), `plan_label`, `coupon_code`, `discount_amount`, `original_amount` (`amount` = asal paid/discounted) |
| `subscriptions` | Pro access | `user_id`, class/bundle, `starts_at`/`expires_at` **DATETIME**, `status` (active/expired/cancelled) |
| `generated_papers` | Bane hue papers | `user_id`, `paper_code`, `medium`, `answer_key`, `is_watermarked`; `question_ids_json` paper edit se badalta hai; `pattern_json` mein edit ke liye `text_edits` ({qid: {en, ur}}, sirf is paper ka text) aur `original_ids` ("asal paper wapas") — naya column nahi |
| `downloads` | Word limit count | `user_id`, `format` (pdf/docx/zip), `created_at` |
| `schedules` | Test schedules | `user_id`, `title`, `start_date`, `skip_sundays`, `holidays_json`/`subject_ids_json`/`schedule_json` (TEXT; har row: date, day, subject, test, category, aur 21 Dec se `ready_test_id`, `subject_id` — My Ready Schedule PDF ke liye) |
| `settings` | Key-value settings | `setting_key` PK, `setting_value` — prices (`price_*`), `wallet_number`, `pro_valid_until`, Word daily limit |
| `login_attempts` | Login throttling | `email`, `ip`, `attempted_at` DATETIME (email+ip lock 5/15min, ip-only 20/15min) |
| `rate_limits` | Rate limit hits (anti-bot/brute force) | `action` (register_ok/coupon_check/join_code_fail/...), `subject_key` (`ip:...` / `user:N`), `created_at` DATETIME; 2 din purani rows khud saaf |
| `support_threads` | Support chat | `user_id` FK, `subject`, `status` (open/closed), `last_message_at` DATETIME |
| `support_messages` | Chat messages | `thread_id` FK, `sender_id` FK, `is_admin`, `body`, `image_path`, `is_read` |
| `institutes` | Academy plan | `owner_user_id` FK, `plan` (institute/institute_plus), `teacher_limit` (owner count nahi), `join_code` unique, `status` (pending/active/expired), `starts_at`/`expires_at` DATETIME |
| `institute_members` | Institute ↔ user | `institute_id` FK, `user_id` FK, `role` (owner/teacher), unique pair, `class_ids_json` (`[1,3]`, NULL = saari classes), `subject_ids_json` (`{"1":[1,2]}`: is class mein sirf ye subjects; jo class map mein nahi us ke saare), `created_by_owner` (1 = owner ne banaya, owner password badal sakta hai) |
| `institute_leads` | Academy lead form | `academy_name`, `owner_name`, `phone`, `city`, `teacher_count`, `classes_wanted`, `status` (new/contacted/converted/rejected) |
| `referrals` | Teacher referral | `referrer_id` FK, `referred_user_id` FK unique, `status` (pending/paid/rewarded/cancelled), `payment_id` FK, `reward_amount`, `rewarded_at` DATETIME |
| `coupons` | Discount codes | `code` unique UPPERCASE, `discount_type` (percent/fixed), `discount_value`, `applies_to` (all/class/institute), `max_uses` NULL=unlimited, `used_count` (sirf approval par barhta hai, refund par kam), `per_user_limit`, `starts_at`/`expires_at` DATETIME, `is_active` |
| `pairing_schemes` | Admin-entered pairing scheme per class/subject/year | `class_id`, `subject_id`, `session_year` (unique teeno), `total_marks`, `duration`, structured `mcq_count`/`mcq_marks`, `short_total`/`short_attempt`/`short_marks_each`, `long_total`/`long_attempt`/`long_marks_each`, `note`, `is_active` |
| `pairing_scheme_rows` | Scheme ki chapter-wise rows | `scheme_id` FK cascade, `section`, `question_label`, `chapters_text`, `attempt_rule`, `marks`, `sort_order` |
| `smart_syllabus` | Board ka Smart Syllabus (PECTAA ALP) per subject/year | `subject_id` FK cascade, `session_year`, `chapter_id` (FK cascade; NULL = subject note), `whole_chapter` (1 = poora chapter exam mein nahi, smart paper se nikalta hai; 0 = sirf kuch topics, dikhaya jata hai), `detail` TEXT, `sort_order`. Year = `pro_valid_until` ka saal |
| `smart_syllabus_files` | Official PECTAA Smart Syllabus PDFs (admin upload, public page `smart-syllabus.php`) | `class_id` FK cascade, `subject_id` (FK cascade; NULL = poori class ki file), `session_year`, `title`, `file_path` (uploads/smart-syllabus, `.htaccess` deny — sirf `smart-syllabus-file.php`), `page_from`/`page_to` (class PDF mein subject ke pages), `page_count`, `source_note`, `sort_order`, `is_active` |
| `past_papers` | Board past papers (admin-added) | `class_id`, `subject_id`, `board` (boards table ka naam, maslan `Lahore`; purani likhai `DG Khan` SQL se `D.G. Khan` ho jati hai), `year`, `group_name`, `title`, `file_path` (private uploads/past-papers) ya `external_url`, `is_pro` (1 = us class ki subscription lazmi) |
| `past_paper_questions` | Past paper ka structured data (admin-added) | `past_paper_id` FK cascade, `type` mcq/short/long, `question_en/ur`, `options_json`, `correct_option`, `marks`, `sort_order` |
| `past_paper_downloads` | Free-limit ginne ke liye download log | `user_id` FK, `past_paper_id` FK (dono cascade); free limit alag papers ki ginti par hai |
| `referral_payouts` | Commission withdrawal | `user_id` FK, `amount`, `method` (jazzcash/easypaisa), `account_number`, `account_title`, `status` (requested/paid/rejected), `paid_at` DATETIME |

`users` mein referral columns bhi hain: `referral_code` unique (existing users
ko SQL backfill `R` + padded id deta hai, naye users ko PHP random code),
`referred_by` (index hai, FK nahi — re-import safety ke liye).

`password_reset_tokens` (`database/update-auth-security.sql`): `user_id` FK cascade,
`email`, `token_hash` (sha256, raw token kabhi save nahi), `request_ip`,
`expires_at` (1 ghanta), `used_at`. Forgot-password rate limit isi se hota hai.

## ERD (relations)

> 18 Dec 2026 ko `database/*.sql` ke `CREATE TABLE` / `FOREIGN KEY` se banaya.
> GitHub par ye diagram khud render hota hai. Nayi table/FK aaye to yahan bhi lagao.

```mermaid
erDiagram
    classes ||--o{ subjects : "has"
    subjects ||--o{ chapters : "has"
    chapters ||--o{ questions : "has"
    subjects ||--o{ patterns : "has"
    subjects ||--o{ ready_tests : "has"
    patterns |o--o{ ready_tests : "used by (SET NULL)"
    ready_tests ||--o{ ready_test_questions : "lists"
    questions ||--o{ ready_test_questions : "in"

    classes |o--o{ users : "default class (SET NULL)"
    users ||--o{ payments : "makes"
    users ||--o{ subscriptions : "owns"
    classes ||--o{ subscriptions : "unlocks"
    payments |o--o{ subscriptions : "creates (SET NULL)"

    users |o--o{ generated_papers : "makes (SET NULL)"
    subjects ||--o{ generated_papers : "for"
    users |o--o{ downloads : "logs (SET NULL)"
    generated_papers |o--o{ downloads : "of (SET NULL)"
    users ||--o{ schedules : "saves"
    classes ||--o{ schedules : "for"

    users ||--o{ support_threads : "opens"
    support_threads ||--o{ support_messages : "has"
    users ||--o{ support_messages : "sends"

    users ||--o{ institutes : "owns"
    institutes ||--o{ institute_members : "has"
    users ||--o{ institute_members : "joins"

    users ||--o{ referrals : "refers (referrer_id)"
    users ||--o| referrals : "is referred (referred_user_id)"
    payments |o--o{ referrals : "rewards (SET NULL)"
    users ||--o{ referral_payouts : "requests"

    classes ||--o{ pairing_schemes : "has"
    subjects ||--o{ pairing_schemes : "has"
    pairing_schemes ||--o{ pairing_scheme_rows : "has"
    subjects ||--o{ smart_syllabus : "has"
    chapters |o--o{ smart_syllabus : "excluded in"
    classes ||--o{ smart_syllabus_files : "has"
    subjects |o--o{ smart_syllabus_files : "has"
    classes ||--o{ past_papers : "has"
    subjects ||--o{ past_papers : "has"
    past_papers ||--o{ past_paper_questions : "has"
    past_papers ||--o{ past_paper_downloads : "logged"
    users ||--o{ past_paper_downloads : "downloads"
    users ||--o{ password_reset_tokens : "requests"

    classes {
        bigint id PK
        varchar name
        int sort_order
    }
    subjects {
        bigint id PK
        bigint class_id FK
        varchar slug
    }
    chapters {
        bigint id PK
        bigint subject_id FK
        int number
        tinyint is_free
        enum syllabus_group
    }
    questions {
        bigint id PK
        bigint chapter_id FK
        enum type
        json options_json
        tinyint is_active
    }
    users {
        bigint id PK
        enum role
        varchar email UK
        varchar google_id UK
        varchar referral_code UK
        bigint referred_by "soft ref, no FK"
    }
    payments {
        bigint id PK
        bigint user_id FK
        enum status
        varchar plan_type
        varchar coupon_code "soft ref to coupons.code"
    }
    subscriptions {
        bigint id PK
        bigint user_id FK
        bigint class_id FK
        bigint payment_id FK
        datetime expires_at
        enum status
    }
    institutes {
        bigint id PK
        bigint owner_user_id FK
        enum plan
        varchar join_code UK
        enum status
    }
    ready_tests {
        bigint id PK
        bigint subject_id FK
        bigint pattern_id FK
        json chapter_ids_json
        tinyint is_free
    }
    generated_papers {
        bigint id PK
        bigint user_id FK
        bigint subject_id FK
        json question_ids_json
        varchar paper_code
    }
```

**Standalone tables (koi FK nahi):** `settings` (key-value), `login_attempts`
(email/ip), `rate_limits` (action + subject_key), `coupons` (`payments.coupon_code` se code ke zariye juda, FK nahi),
`institute_leads` (lead form, convert hone par admin haath se institute banata hai).

**Soft relations (JSON mein ids, FK nahi — delete par khud saaf nahi hotay):**
- `ready_tests.chapter_ids_json`, `generated_papers.chapter_ids_json` / `question_ids_json` → `chapters` / `questions`
- `payments.classes_json` → `classes`
- `schedules.subject_ids_json` → `subjects`
- `users.referred_by` → `users.id`

Is liye chapter/question delete karne se pehle in jaghon ka khayal rakho; behtar hai
`questions.is_active = 0` karo, delete nahi.

**RLS:** MariaDB mein Postgres jaisi Row Level Security nahi. Row ki ownership PHP mein
check hoti hai (TRD.md section 4).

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
    (20 Dec, koi SQL nahi) `paper_edit_free_limit` setting — free account / guest har paper ke kitne sawal edit
    kar sakta hai (default 2 jab row na ho; 0 = band; Pro unlimited). Admin > Settings se banti hai.
21. `database/update-past-paper-questions.sql` — past_paper_questions table
    (khali, koi seed nahi; data Admin > Past Papers > Edit se add hota hai,
    phir medium/answer-key/bubble ke saath PDF + Word banta hai).

22. `database/update-ready-test-free-flags.sql` — half/full-book ready tests
    ko Pro (`is_free=0`) karta hai; purani seed ne half ko galti se Free
    kar diya tha (pricing table half/full ko Pro kehta hai).

23. `database/update-security-hardening.sql` — `rate_limits` table, indexes
    (`login_attempts(ip, attempted_at)`, `generated_papers(user_id, created_at)`,
    `ready_test_questions(ready_test_id, sort_order)`, `payments(user_id, status)`,
    `subscriptions(user_id, status, expires_at)`) aur khaali
    `turnstile_site_key` / `turnstile_secret_key` settings. Import na ho to bhi
    site chalti hai (rate limits session fallback par).

24. `database/update-smart-syllabus-2027.sql` — `smart_syllabus` table + Class 10 ka Smart Syllabus 2027
    (78 rows) aur 8 subjects ki official pairing schemes 2027 (50 rows), source PECTAA notification
    20.11.2026. Chapters (step 5) aur step 19 ke baad. Subject ka data pehle se ho to skip; scheme
    `INSERT IGNORE` (admin ki dali scheme nahi chhedti).
25. `database/update-cs9-new-book-2027.sql` — Class 9 Computer ke 12 chapters → naye book ke 9 units
    (sawal shift, delete nahi; khali chapters aur Chapter 10-12 / two-chapter 9-10, 11-12 ready tests
    delete; baqi ready tests naye units par) + Class 9 Computer ka Smart Syllabus 2027 (8 rows) aur
    official pairing scheme 2027 (5 rows), source PECTAA notification 14.11.2026. Step 24 ke baad.
    Seed/`update-2026-12-12.sql` dobara chale to ye file bhi dobara chalao.
26. `database/update-smart-syllabus-2027-class11.sql` — 1st Year ka Smart Syllabus 2027 (8 subjects,
    86 rows) + 7 subjects ki official pairing schemes 2027 (48 rows; Islamiyat nahi), source PECTAA
    notification 06.11.2026; English-11 unit 9 aur 12 ke naye titles. Step 24 ke baad.
27. `database/update-smart-syllabus-2027-class12.sql` — 2nd Year ka Smart Syllabus 2027 (8 subjects,
    88 rows) + 8 subjects ki official pairing schemes 2027 (50 rows), source PECTAA notification
    14.11.2026 (No. 1258). Book chapters → site chapters (Physics/Biology −12, Chemistry −16). Step 24 ke baad.
28. `database/update-smart-syllabus-2027-class9.sql` — Class 9 ke baqi 7 subjects ka Smart Syllabus 2027
    (72 rows) + 7 official pairing schemes 2027 (51 rows, Islamiyat samet), source PECTAA notification
    06.11.2026 (No. 1238). Computer 9 nahi chhedta (step 25). Step 24 ke baad.
29. `database/update-pairing-islamiyat11-2027.sql` — 1st Year Islamiyat ki official pairing scheme 2027
    (50 marks, 5 rows; abwab → site ke asbaq) + Islamiyat-11 smart note ka text update. Step 26 ke baad.
30. `database/update-general-science-9.sql` — naya subject General Science (Class 9): 6 chapters, 108 sawal
    (EN + UR), 6 patterns, 12 ready tests, Smart Syllabus 2027 (7 rows) + official pairing 2027 (4 rows),
    source PECTAA notification 14.11.2026 (No. 1255). Step 24 ke baad.
31. `database/update-general-science-10.sql` — naya subject General Science (Class 10): 5 chapters (book numbering
    7-11), 90 sawal (EN + UR), 6 patterns, 10 ready tests, Smart Syllabus 2027 (5 rows) + official pairing 2027
    (5 rows, 75 marks), source PECTAA notification 20.11.2026 (Annex-A, Grade-10). Step 24 ke baad.
32. `database/update-ethics-9.sql` — naya subject Ethics / Akhlaqiat (Class 9): 5 abwab (PCTB kitab), 90 sawal
    (EN + UR), 6 patterns, 10 ready tests, Smart Syllabus 2 note rows ("kuch nahi nikala"); official pairing nahi
    (PECTAA ne nahi di — estimated fallback). Step 24 ke baad.
33. `database/update-institute-profile.sql` — `users` par `paper_footer` + `brand_changes` (Institute profile:
    footer line, Pro par naam/logo badalne ki had). `ADD COLUMN IF NOT EXISTS`, purana data wahi. Kisi bhi step ke baad.
34. `database/update-my-teachers.sql` — My Teachers (waqax #19): `users.email` NULL ho sakta hai, `users.username`
    (unique index), `institute_members` par `class_ids_json`, `subject_ids_json`, `created_by_owner`.
    `IF NOT EXISTS`, purana data wahi. Kisi bhi step ke baad.
35. `database/update-test-papers.sql` — Test Papers (waqax §22): naya `test_papers` table (`class_id`, `subject_id` FK
    cascade, `slug` — `(subject_id, slug)` unique, `series` chapter/combined/half/full/term, `sort_order`, `title`,
    `syllabus`, `total_marks`, `marks_note`, `time_text`, `direction` ltr/rtl, `body` MEDIUMTEXT markup, `is_active`).
    Question bank / chapters se koi relation nahi. Kisi bhi step ke baad.
36. `database/update-test-papers-9-english.sql` — English 9th ke 14 papers (35 ke baad). `database/test-papers/` ki
    `.txt` files se `build-sql.php` banata hai; `INSERT … SELECT … ON DUPLICATE KEY UPDATE` (dobara import par update).
37. `database/update-test-papers-9-physics.sql`, `…-9-chemistry.sql`, `…-9-biology.sql`, `…-9-computer.sql` — Phase 2:
    9th science ke 82 papers (19 + 22 + 24 + 17), `body` mein English + Urdu (`=u` / `=o`). 35 ke baad, kisi bhi tarteeb
    mein. Koi naya column nahi. Idempotent (`(subject_id, slug)` par update).
38. `database/update-test-papers-9-urdu.sql` — Phase 3: Urdu 9th ke 13 papers (Test 1–10 chapter 40/45 marks, 11–12
    half, 13 full, 75 marks), `direction = 'rtl'`, `body` poora Urdu (koi `=u` / `=o` nahi). 35 ke baad. Koi naya column
    nahi. Idempotent (`(subject_id, slug)` par update).
39. `database/update-test-papers-9-tarjama.sql` — Phase 3: Tarjuma-tul-Quran 9th ke 30 papers (18 chapter + 9 combined
    30 marks, 2 half + 1 full 50 marks), `direction = 'rtl'`. Quran ki ayat `body` mein `[[19:31|…]]` (tasdeeq shuda
    text + hawala). 35 ke baad. Koi naya column nahi. Idempotent.
40. `database/update-test-papers-9-islamiat.sql` — Phase 3: Islamiyat 9th ke 13 papers (6 chapter + 4 combined 30 marks,
    2 half + 1 full 100 marks), `direction = 'rtl'`, ahadith `[[h|…]]`. 35 ke baad. Koi naya column nahi. Idempotent.
41. `database/update-test-papers-10-english.sql` — Phase 4a: English 10th ke 9 papers (6 combined 40 marks,
    2 half + 1 full 75 marks), `class_id`/`subject_id` class 10 ke English (subject lookup `classes.name = '10'` se). 35 ke
    baad. Koi naya column nahi. Idempotent.
42. `database/update-test-papers-10-physics.sql` — Phase 4b: Physics 10th ke 24 papers (12 chapter + 6 combined 30
    marks, 2 half + 1 full (Test 21) + Full Paper + 2 term 60 marks), English + Urdu (`=u`/`=o`). 35 ke baad.
    Koi naya column nahi. Idempotent.
43. `database/update-test-papers-10-chemistry.sql` — Phase 4c: Chemistry 10th ke 24 papers (13 chapter + 6 combined
    30 marks, 2 half + 1 full + 2 term 60 marks), English + Urdu. 35 ke baad. Koi naya column nahi. Idempotent.
44. `database/update-smart-syllabus-files.sql` — Smart Syllabus module: naya `smart_syllabus_files` table (official
    PECTAA PDFs). `CREATE TABLE IF NOT EXISTS`, purana data wahi. Kisi bhi step ke baad.
45. `database/update-test-papers-10-biology.sql` — Phase 4d: Biology 10th ke 21 papers (10 chapter + 5 combined
    30 marks, 2 half + 2 full + 2 term 60 marks), English + Urdu. 35 ke baad. Koi naya column nahi. Idempotent.
46. `database/update-test-papers-10-computer.sql` — Phase 4e: Computer Science 10th ke 14 papers (7 chapter + 4
    combined 30 marks, 2 half + 1 full 50 marks), English + Urdu. 35 ke baad. Koi naya column nahi. Idempotent.
47. `database/update-test-papers-10-urdu.sql` — Phase 4f: Urdu 10th ke 11 papers poora RTL (8 chapter 40 marks +
    3 full book 75 marks). 35 ke baad. Koi naya column nahi. Idempotent.
48. `database/update-passing-tips.sql` phir `database/update-passing-tips-seed.sql` — Passing Tips 2027: 2 nayi tables
    `passing_groups` (subject_id, session_year, q_label (unique saath), kind mcq/short/long, total_q / attempt_q,
    marks_each) aur `passing_items` (group_id FK, chapter_number, q_count, long_q / part / part_marks, needs). Seed 24 subjects (120 groups,
    636 items) `classes.name` + `subjects.slug` se jodta hai; generator `database/tools/build-passing-tips.php`
    (pairing scheme rows se). Pairing tables (#33+) aur Smart Syllabus ke baad. Idempotent (dobara import = wahi ginti).
49. `database/update-test-papers-10-tarjama.sql` — Phase 4g: Tarjuma-tul-Quran 10th ke 25 papers poora RTL (15 surah-wise
    + 7 do-surah 30 marks, 2 half + 1 full 50 marks; Quran text tasdeeq shuda hawalon se). 35 ke baad. Koi naya column
    nahi. Idempotent.
50. `database/update-test-papers-10-pakistan-studies.sql` — Phase 4h: Pakistan Studies 10th ke 14 papers (10 chapter /
    do-chapter 30 marks + 2 half + 1 full 100 marks English + Urdu; 1st Term 100 marks sirf Urdu RTL). 35 ke baad.
    Koi naya column nahi. Idempotent.
51. `database/update-test-papers-10-maths.sql` — Phase 4i: Mathematics 10th ke 21 papers (12 chapter + 6 do-chapter
    30 marks — Test 11 sirf 5 —, 2 half + 1 full 75 marks; English + Urdu). Formulas `body` mein `$…$` (TeX subset,
    `includes/math.php` render karta hai). 35 ke baad. Koi naya column nahi. Idempotent.

Saari files idempotent hain (dobara import se duplicate nahi banta).
MCQ seeds `NOT EXISTS (chapter_id + text_en)` guard use karte hain.
Bari files phpMyAdmin upload limit ki wajah se class-wise split hain.

## Verification queries (phpMyAdmin SQL tab)
```sql
SELECT c.name, COUNT(*) AS mcqs FROM questions q
JOIN chapters ch ON ch.id=q.chapter_id
JOIN subjects s ON s.id=ch.subject_id
JOIN classes c ON c.id=s.class_id GROUP BY c.name;
SELECT COUNT(*) AS total_chapters FROM chapters;  -- 481 hona chahiye (update-cs9-new-book-2027.sql + update-general-science-9/10.sql + update-ethics-9.sql ke baad)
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
