# STATUS.md — SAB SE PEHLE YE PARHO (AI / Developer)

> **Rule:** Har phase ya fix ke saath ye file usi commit mein update karo.
> Last updated: **22 Dec 2026**

## Ye site kya hai
Punjab Board test-series / paper-generator site (WAQAX-style flow, apna naam **PaperSetter.pk** — 20 Dec se, pehle "Test Series",
apni wording). Classes **9, 10, 1st Year, 2nd Year** — institutes, teachers aur students
ke liye printable ready tests, MCQ bank aur apna paper banana.

## Stack
- Plain **PHP 8 + PDO**, **MariaDB** (XAMPP), vanilla HTML/CSS/JS.
- Koi framework, Composer, npm ya CDN nahi (Vite/Tailwind/Vue 18 Dec ko hata diye). PWA: `manifest.webmanifest` + `sw.js`.

## Repo / workflow
- GitHub repo: **`umer30/my_futre`**, branch `main`.
- Umer ke PC par folder: `C:\xampp\htdocs\my_futre`, site: `http://localhost/my_futre`,
  admin: `http://localhost/my_futre/admin/`.
- Flow: chat mein requirement → AI code GitHub push kare → Umer `git pull` kare →
  SQL file ho to phpMyAdmin mein import kare → XAMPP par test kare.
- **`config.php` aur `uploads/` KABHI GitHub par nahi** (DB password + user files).
- **MariaDB rules:** `DATETIME` use karo; `CAST(... AS JSON)` nahi (MySQL-only hai,
  import toot jata hai). SQL idempotent rakho (dobara import safe).
- Push confirm honay ke baad hi Umer ko `git pull` ka kaho.

## Boards — 9 BISE boards poori site par (21 Dec 2026, Umer ki request)
- Nayi `boards` table: Bahawalpur, D.G. Khan, Faisalabad, Gujranwala, Lahore, Multan,
  Rawalpindi, Sahiwal, Sargodha (`name`/`slug`/`code` BISE xxx/`sort_order`/`is_active`).
  Ek hi helper `includes/boards.php`; Past Papers ki purani hardcoded list khatam.
- **SQL import lazmi:** `database/update-boards-2026-12-21.sql` (idempotent, dobara safe).
  Import se pehle site default 9 boards par chalti hai, profile/register board save nahi hota.
  SQL puranay `past_papers.board` naam saaf karta hai (`DG Khan`/`BISE Lahore`/`Lahore Board`
  -> asal naam), unknown naam mehfooz. `users.board_id` naya column (NULL = select nahi).
- **Admin > Boards** (Papers group): list past-paper/user counts ke saath, add/edit/delete
  (delete guard jab papers/users hon), active/inactive, naam badalne par past papers bhi
  naye naam par. Admin Past Papers board dropdown + list board filter boards table se.
- **User:** Dashboard profile (Branding tab) mein Board select, hero mein city ke saath board;
  register par optional Board select; Admin > Users mein Board column.
- **Past Papers:** filter/popup/board code boards table se, purana `?board=DG+Khan` link
  chalta hai, profile board set ho to "Sirf mera board" shortcut. Pairing scheme page par
  board select nahi tha (sab boards ke liye ek scheme) — waisa hi rakha.
- sw.js v80. PHP parse + SQL simulation check hua; asal MariaDB import aur admin-login
  visual check Umer ke PC par baqi hai.

## Current state — 19 Dec 2026
- PC aur GitHub `main` barabar hain (`git log -1` dekho). Stage 1 done; **Stage 2 done** siwaye
  IP-2.2 (payment numbers — Umer baad mein dega).
- Stage 2 ke checks Claude ne Umer ke PC par headless Edge se chalaye (asal XAMPP + MariaDB, temp
  `e2e-*@example.invalid` users, baad mein data/uploads/sessions saaf, DB pehle jaisa). Tafseel neeche
  "Automated browser test" aur "Stage 2 automated checks" mein.
- Stage 2 ke fixes: `nav.js` TypeError (sw v41), dark mode + mobile e-sheet (v42), print (v43),
  timezone (`includes/db.php`), `update-auth-security.sql` import (local DB).
- **Har section ke heading par ab asal haalat hai:** "verified (date, kaise)", "page audit pass;
  ... user-check pending" (sirf page load/overflow/contrast/JS errors check hue, form actions nahi),
  ya "sirf insaan test kar sakta hai". Jo test nahi hua use verified nahi likha. Purane sections
  ke "Umer ke steps" history hain; jo baqi hai woh file ke aakhir wali checklist mein hai.
- **SQL imports — IP-2.1 verified (18 Dec 2026 raat, Umer ke local DB par):** `update-past-papers`,
  `update-pairing-schemes`, `update-past-paper-limit`, `update-past-paper-questions`,
  `update-ready-test-free-flags`, `update-security-hardening` sab maujood (tables, 5 indexes,
  `past_paper_free_limit=5`, half/full free=0). **`update-auth-security.sql` pehle import nahi thi**
  (forgot password chup-chaap fail hota tha) — ab import ki (2 dafa, idempotent). Test: forgot →
  token row, reset page → naya password, token dobara invalid, naye password se login, purana fail.
  Chapters 468, questions DATABASE.md ke mutabiq. Live server par bhi ye 7 files import karni hongi.
  Note: reset **email** sirf live par jayegi (`config.php` mein HTTPS `base_url` + `mail_from` chahiye).
- **Payment settings pending (IP-2.2):** Admin > Settings mein method-wise numbers (JazzCash/
  Easypaisa/SadaPay/NayaPay/UPaisa/Raast ID) aur payment account title. Purana `wallet_number`
  fallback local DB mein set hai.
- **Admin CRUD (19 Dec) verified** — tafseel "Stage 2 automated checks" ke aakhir mein. 2 asal bug theek:
  Chapters duplicate number ab error deta hai (pehle purana chapter overwrite hota tha), aur
  classes.php par Logout ab kaam karta hai (`admin-ajax.js`, sw v44). Koi SQL nahi.
- **Go Pro preselect 5 jaghen (19 Dec) verified** — koi bug nahi, koi code change nahi.
- **IP-3.1 (19 Dec) done:** PRD.md "PLANNED" aur "Functional requirements" STATUS ke mutabiq
  (email verify, asal email, nav B/C/D, live hosting; Stage 2 verified phases). Sirf docs.
- **Waqax gap list (19 Dec):** waqax.com se features ka farq dekha tha (sirf feature/flow, copy nahi). Reference
  files `WAQAX-GAP.md` / `WAQAX-FLOW.md` 22 Dec ko Umer ke kehne par hata di (list purani ho chuki thi); baqi khule
  ideas IMPLEMENTATION-PLAN Stage 7 ke neeche "Baqi ideas" mein.
- **waqax gap 1.7, 2.11, 4.4, 5.3 (19 Dec) done** — tafseel neeche "Gap chhote kaam" section. sw v45. Koi SQL nahi.
- **IP-6.1 phone tab bar (19 Dec) done** — tafseel neeche "Phone tab bar" section. sw v46. Koi SQL nahi.
- **IP-6.2 bina refresh baqi pages (19 Dec) done** — tafseel neeche "Bina refresh baqi pages" section. sw v47. Koi SQL nahi.
- **IP-6.3 skeleton loading (19 Dec) done** — tafseel neeche "Skeleton loading" section. sw v48. Koi SQL nahi.
- **IP-6.4 popups bottom sheet + swipe (19 Dec) done** — tafseel neeche "Popups bottom sheet" section. sw v49. Koi SQL nahi.
- **IP-6.5 Back button pehle popup band (19 Dec) done** — tafseel neeche "Back button" section. sw v50. Koi SQL nahi.
- **IP-6.6 aage/peeche slide (19 Dec) done** — tafseel neeche "Aage/peeche slide" section. sw v51. Koi SQL nahi.
- **IP-6.7 phone paper bar (19 Dec) done** — tafseel neeche "Phone paper bar" section. sw v52. Koi SQL nahi.
- **IP-6.8 har tap par press effect (19 Dec) done** — tafseel neeche "Press effect" section. sw v53. Koi SQL nahi.
- **IP-6.9 install par app jaisa (19 Dec) done** — tafseel neeche "Install shortcuts" section. sw v54. Koi SQL nahi.
- **IP-6.10 offline pichle public pages (19 Dec) done** — tafseel neeche "Offline pages" section. sw v57. Koi SQL nahi.
- **IP-6.11 Lighthouse mobile 90+ (20 Dec) done** — tafseel neeche "Lighthouse" section. sw v59. Koi SQL nahi.
- **IP-3.3 naam PaperSetter.pk (20 Dec) done** — tafseel neeche "Naam PaperSetter.pk" section. sw v60. Koi SQL nahi.
- **Paper edit mode (waqax gap 4.7, 20 Dec) done** — tafseel neeche "Paper edit mode" section. sw v61. Koi SQL nahi.
- **Smart Syllabus 2027 + 10th official pairing schemes (20 Dec) done** — tafseel neeche "Smart Syllabus 2027" section.
  sw v62. **SQL: `database/update-smart-syllabus-2027.sql`** (local DB mein import ho chuki, 2 dafa, idempotent).
- **Class 9 Computer naye book ke 9 units + Smart Syllabus/pairing 2027 (20 Dec) done** — tafseel neeche
  "Class 9 Computer naya book" section. **SQL: `database/update-cs9-new-book-2027.sql`** (local import ho chuki).
- **1st Year Smart Syllabus 2027 + official pairing schemes (20 Dec) done** — tafseel neeche "1st Year Smart
  Syllabus" section. **SQL: `database/update-smart-syllabus-2027-class11.sql`** (local import ho chuki). Koi code nahi.
- **2nd Year Smart Syllabus 2027 + official pairing schemes (20 Dec) done** — tafseel neeche "2nd Year Smart
  Syllabus" section. **SQL: `database/update-smart-syllabus-2027-class12.sql`** (local import ho chuki). Koi code nahi.
- **Class 9 baqi 7 subjects Smart Syllabus 2027 + official pairing schemes (20 Dec) done** — tafseel neeche "Class 9
  Smart Syllabus" section. **SQL: `database/update-smart-syllabus-2027-class9.sql`** (local import ho chuki). Koi code nahi.
- **1st Year Islamiyat official pairing scheme 2027 (20 Dec) done** — tafseel neeche "1st Year Islamiyat pairing"
  section. **SQL: `database/update-pairing-islamiyat11-2027.sql`** (local import ho chuki). Koi code nahi.
- **Naya subject General Science 9 (20 Dec) done** — tafseel neeche "General Science 9" section.
  **SQL: `database/update-general-science-9.sql`** (local import ho chuki). Code: sirf GS icon + counts (37 / 471).
- **Naya subject General Science 10 (20 Dec) done** — tafseel neeche "General Science 10" section.
  **SQL: `database/update-general-science-10.sql`** (local import ho chuki). Code: sirf counts (38 / 476).
- **Naya subject Ethics 9 (20 Dec) done** — tafseel neeche "Ethics 9" section.
  **SQL: `database/update-ethics-9.sql`** (local import ho chuki). Code: Et icon + counts (39 / 481).
- **Smart mode default on + paper edit Pro / free had (20 Dec) done** — tafseel neeche "Smart default + paper edit had"
  section. **Koi SQL nahi** (nayi setting `paper_edit_free_limit` na ho to default 2). `sw.js` **v63**.
- **Masihi Taleem 9 — Umer ne abhi chhoda (20 Dec):** kitab ki fehrist / text nahi mila; mazhabi mazmoon andaze se
  nahi likhna. Kitab (PDF ya fehrist) mile to banega; Smart Syllabus + pairing PECTAA 1255 page 13-15 se tayyar.
- **Support chat panel (20 Dec) done** — tafseel neeche "Support chat panel" section. **Koi SQL nahi**
  (purani `support_threads` / `support_messages`). `sw.js` **v67**.
- **Logged-in header + dashboard stats (20 Dec) done** — tafseel neeche "Logged-in header" section. **Koi SQL nahi**.
  `sw.js` **v68**.
- **Institute profile (20 Dec) done** — tafseel neeche "Institute profile" section. **SQL:
  `database/update-institute-profile.sql`** (local import ho chuki, 2 dafa, idempotent). `sw.js` **v69**.
- **Paper Save + History popup (21 Dec) done** — tafseel neeche "Paper Save + History" section. **Koi SQL nahi**
  (browser storage). `sw.js` **v70**.
- **Past Papers poora flow (21 Dec) done** — tafseel neeche "Past Papers flow" section. **Koi SQL nahi**. `sw.js` **v71**.
- **Pairing Scheme viewer (21 Dec) done** — tafseel neeche "Pairing Scheme viewer" section. **Koi SQL nahi**. `sw.js` **v72**.
- **E-Sheet builder (21 Dec) done** — tafseel neeche "E-Sheet builder" section. **Koi SQL nahi**. `sw.js` **v73**.
- **My Ready Schedule (21 Dec) done** — tafseel neeche "My Ready Schedule" section. **Koi SQL nahi**. `sw.js` **v74**.
- **Test schedule chooser (21 Dec) done** — tafseel neeche "Test schedule chooser" section. **Koi SQL nahi**. `sw.js` **v75**.
- **My Teachers (21 Dec) done** — tafseel neeche "My Teachers" section. **SQL: `database/update-my-teachers.sql`**
  (local import ho chuki, 2 dafa, idempotent). `sw.js` **v76**.
- Past Papers + Pairing viewer + E-Sheet + My Ready Schedule + Schedule chooser + My Teachers **push ho gaye** (commit `32f331a`, 21 Dec).
- **Go Pro banner fix (21 Dec)** — upar wala "Pro offer … Go Pro" banner ab sirf un ko jin ke paas saari classes ka Pro
  nahi (free, guest, kuch classes wale). Saari classes wale subscriber, institute owner (ya saari classes wala teacher)
  aur admin ko nahi. `includes/header.php` (`$hdrAllPro`). **Koi SQL nahi**, CSS nahi (sw wahi v76). Checked 21 Dec:
  free / guest / Pro 4 classes / admin / institute owner / sirf Class 9 teacher × dashboard, schedule, past papers
  (curl, E2E users, baad mein saaf); smoke 10/10, mt19 38/38, ms24 38/38, pp20 41/41.
- **Test Papers — Phase 1: English 9th (21 Dec) done** — tafseel neeche "Test Papers" section. **SQL: pehle
  `database/update-test-papers.sql` (table), phir `database/update-test-papers-9-english.sql` (14 papers)** — local import
  ho chuki, 2 dafa, idempotent. `sw.js` **v77**.
- **Test Papers — Phase 2: 9th Physics / Chemistry / Biology / Computer, English + Urdu medium switch (21 Dec) — pending
  Umer test.** 82 papers (Physics 19, Chemistry 22, Biology 24, Computer 17). **SQL (Phase 1 ki 2 files ke baad):
  `database/update-test-papers-9-physics.sql`, `…-chemistry.sql`, `…-biology.sql`, `…-computer.sql`** — local import
  2 dafa, idempotent. `sw.js` **v78** (CSS). Maths 9th, Phase 3 (Urdu, Tarjama, Islamiat) aur 10th abhi **PLANNED**.
- **Test Papers — Phase 3 (pehla hissa): Urdu 9th, poora RTL (21 Dec) — pending Umer test.** 13 papers. **SQL (Phase 1
  ki table file ke baad): `database/update-test-papers-9-urdu.sql`** — local import 2 dafa, idempotent. `sw.js` **v79**
  (CSS). Test 2–7 ke marks **45** (Umer ne 21 Dec ko confirm kiya). Tarjama, Islamiat, Maths 9th aur 10th
  abhi **PLANNED**.
- **Test Papers — Phase 3 (doosra hissa): Tarjuma-tul-Quran 9th (21 Dec) — pending Umer test.** 30 papers (18 surah-wise
  30 marks, 9 do-surah combined 30 marks, 2 half + 1 full 50 marks). **SQL: `database/update-test-papers-9-tarjama.sql`**
  (Phase 1 ki table file ke baad) — local import 2 dafa, idempotent. `sw.js` **v81** (CSS; Boards commit bhi v80 par tha). Islamiat, Maths 9th aur 10th
  abhi **PLANNED**.
- **Test Papers — Phase 3 (teesra hissa): Islamiyat 9th (21 Dec) — pending Umer test.** 13 papers (6 baab-wise + 4
  combined 30 marks, 2 half + 1 full 100 marks). **SQL: `database/update-test-papers-9-islamiat.sql`** — local import
  2 dafa, idempotent. Koi code/CSS change nahi (sw wahi v81). Phase 3 mukammal; Maths 9th aur 10th abhi **PLANNED**.
- **Test Papers — Phase 4a: English 10th (22 Dec) — pending Umer test.** 9 papers (PECTAA ke apne number: Test 1, 4,
  5, 7, 8, 10 combined 40 marks; 11 / 12 half + 13 full 75 marks). **SQL: `database/update-test-papers-10-english.sql`**
  — local import 2 dafa, idempotent. Koi code/CSS change nahi (sw wahi v81). List par ab **10th Class** tab bhi.
  Baqi 10th subjects abhi **PLANNED**.
- **Test Papers — Phase 4b: Physics 10th (22 Dec) — pending Umer test.** 24 papers (Test 1–12 chapter 10–21, 13–18
  combined 30 marks; 19/20 half, 21 + Full Paper full, Term 1/2 — 60 marks), English + Urdu medium switch.
  **SQL: `database/update-test-papers-10-physics.sql`** — local import 2 dafa, idempotent. Koi code/CSS change nahi
  (sw wahi v81).
- **Test Papers — Phase 4c: Chemistry 10th (22 Dec) — pending Umer test.** 24 papers (Test 1–13 chapter 14–26,
  14–19 combined 30 marks; Half 1/2, Full, Term 1/2 — 60 marks), English + Urdu medium switch.
  **SQL: `database/update-test-papers-10-chemistry.sql`** — local import 2 dafa, idempotent. Koi code/CSS change nahi
  (sw wahi v81).
- **22 Dec — Smart Syllabus module (public page):** `smart-syllabus.php` (class → subject → excluded chapters/topics,
  official PECTAA PDF view/download, share), `smart-syllabus-file.php`, `admin/smart-syllabus.php`. **SQL:
  `database/update-smart-syllabus-files.sql`** (naya table, local import 2 dafa). `sw.js` **v82**. Tafseel neeche.
- **22 Dec — Smart Syllabus mobile fix:** XAMPP par 390px class chooser 407px tak phailta tha (`.cp-item` column +
  `.cp-text small` nowrap) → `.ss-classes .cp-text{max-width:100%}` + `small{white-space:normal}`. `sw.js` **v83**.
  Koi SQL nahi. ss22 15/15 (XAMPP).
- **Test Papers — Phase 4d: Biology 10th (22 Dec) — pending Umer test.** 21 papers (Test 1–10 chapter 1–10,
  11–15 combined 30 marks; Half 1/2, Full 1/2, Term 1/2 — 60 marks), English + Urdu medium switch.
  **SQL: `database/update-test-papers-10-biology.sql`** — local import 2 dafa, idempotent. Koi code/CSS change nahi
  (sw wahi v83).
- **Test Papers — Phase 4e: Computer Science 10th (22 Dec) — pending Umer test.** 14 papers (Test 1, 3–8 chapter,
  9–12 combined 30 marks; Half 1/2 + Full Book 50 marks), English + Urdu medium switch. PECTAA ka Test 02 maujood
  nahi (Complete.pdf mein bhi nahi). Full-Paper / Term-1 / Term-2 PDFs purane C-programming syllabus ki — Umer ke
  faisle se **nahi** lagayin. **SQL: `database/update-test-papers-10-computer.sql`** — local import 2 dafa, idempotent.
  Koi code/CSS change nahi (sw wahi v83).
- **Test Papers — Phase 4f: Urdu 10th (22 Dec) — pending Umer test.** 11 papers poora RTL (Test 1–8 chapter 40 marks;
  Test 9–11 Full Book 75 marks, 2 hours 30 minutes, حصہ اول / حصہ دوم banners). **SQL:
  `database/update-test-papers-10-urdu.sql`** — local import 2 dafa, idempotent. Koi code/CSS change nahi (sw wahi v83).
- **Test Papers — Phase 4g: Tarjuma-tul-Quran 10th (22 Dec) — pending Umer test.** 25 papers poora RTL (Test 1–15
  surah-wise 30 marks, Test 16–22 do-surah combined 30 marks, Test 23 نصف اول + Test 24 نصف دوم + Test 25 مکمل کتاب
  50 marks). **SQL: `database/update-test-papers-10-tarjama.sql`** — local import 2 dafa, idempotent (25 papers,
  810 marks). Koi code/CSS change nahi (sw wahi v88). Tafseel neeche "Phase 4g".
- **Test Papers — Phase 4h: Pakistan Studies 10th (22 Dec) — pending Umer test.** 14 papers: Test 1–10 (8 chapter + 2
  do-chapter, 30 marks) aur Test 11–12 Half Book + Test 13 Full Book (100 marks) **English + Urdu (medium switch)**;
  1st Term Test (نصف اول, 100 marks) **sirf Urdu, poora RTL** (PDF hi Urdu medium ka hai). **SQL:
  `database/update-test-papers-10-pakistan-studies.sql`** — local import 2 dafa, idempotent (14 papers, 700 marks).
  Koi code/CSS change nahi (sw wahi v88). Tafseel neeche "Phase 4h".
- **Test Papers — Phase 4i: Mathematics 10th + formula support (22 Dec) — pending Umer test.** 21 papers English + Urdu
  (medium switch): Test 1–12 chapter-wise (30 marks; Test 11 = sirf 5 MCQs, 5 marks — PDF aisa hi), Test 13–18 do-chapter
  (30), Test 19 1st Half + Test 20 2nd Half + Test 21 Full Book (75). **Naya: formulas** — source mein `$\frac{a}{b}$`
  (chhota TeX), `includes/math.php` page par MathML (browser khud draw karta hai, koi JS / CDN nahi) aur Word mein asli
  equation banata hai. **SQL: `database/update-test-papers-10-maths.sql`** — local import 2 dafa, idempotent (21 papers,
  740 marks). CSS + `sw.js` **v89**. Tafseel neeche "Phase 4i".
- **22 Dec — Fix: Word (.docx) mein Urdu lines baen taraf aati thin — pending Umer test.** Wajah: `<w:bidi/>` paragraph
  mein Word `jc="right"` ko "end" (RTL mein baayan) samajhta hai. `docx_para()` ab RTL mein nazar wali taraf ke hisaab se
  ulta likhta hai, aur sirf-formula wali line (Word use display equation bana kar beech mein rakhta tha) `m:oMathPara`
  mein apni taraf. Test Papers (dual / urdu / poora RTL) aur paper generator ka Urdu Word dono theek. Asal Word (desktop)
  mein khol kar dekha: Maths Test 1 dual + Pak Studies 1st Term. Koi SQL nahi, koi CSS nahi.
- **22 Dec — Model Papers 2027 (official PECTAA PDFs) — pending Umer test.** `model-papers.php` (4 class cards →
  subjects, View PDF naye tab + Download, search), `model-paper-file.php`, `admin/model-papers.php` (read-only status).
  **Folder-driven, koi SQL / table nahi:** PDFs `uploads/Model-Paper-2027/<Class>/` mein — local par 9th 20, 10th 19,
  1st Year 9, 2nd Year 8 = **56**. `sw.js` **v86**. Tafseel neeche.
- **22 Dec — repo safai (Umer: bekaar files / tables / GitHub dekho).** Hata di: `assets/css/admin.css` (kahin load nahi
  hoti thi), 3 khaali `.gitkeep` (folders mein asal files hain). GitHub: merge ho chuki branches `perf/gradual-modernization`
  + `security/auth-hardening` delete (0 commit main se bahar). **Tables: koi delete nahi** — saari 36 code mein use
  hoti hain (khaali wali = institutes / referrals / support / past papers, features zinda, data abhi nahi). History mein
  `config.php` / `.env` / uploads kabhi commit nahi hue; secrets scan saaf. Koi SQL nahi, CSS change nahi (sw wahi v88).
- **22 Dec — `WAQAX-GAP.md` + `WAQAX-FLOW.md` hata di** (Umer: zaroorat nahi). Bade pending kaam pehle se Stage 7 mein;
  chhote khule ideas IMPLEMENTATION-PLAN "Baqi ideas" mein. Code mein sirf comments badle. `sw.js` **v88**. Koi SQL nahi.
- **22 Dec — Passing Tips 2027 (`PASSING-TIPS-MODULE.md` ke mutabiq) — pending Umer test.** `passing-tips.php`
  (class → subjects → har subject ke 3 plan Weak / Average / Topper) + `passing-tips-pdf.php` (A4 sheet, sirf Pro).
  **SQL (isi tarteeb se): `database/update-passing-tips.sql` phir `database/update-passing-tips-seed.sql`.**
  §3 acceptance (2nd Year Computer Science): **32 / 59 / 75** ✔. `sw.js` **v87**. Tafseel neeche.
- Agla: file ke aakhir wali **Pending checklist** ya IMPLEMENTATION-PLAN Stage 3 (docs sync).

## Smart Syllabus module (public) — verified 22 Dec (Claude ke Linux test server par: PHP 8 built-in server + MariaDB 10.11, repo ka saara SQL import; Umer ke XAMPP par user-check pending)
- **Kya hai:** waqasnawaz.org/smart-syllabus jaisa flow, **text apna** (unki site ka kuch copy nahi). Data wahi
  `smart_syllabus` table jo paper generator use karta hai (PECTAA notifications se) — naya data nahi daala.
- **URLs (query string, pretty rewrite nahi — `$base` relative paths aur nav.js swap ki wajah se):**
  `smart-syllabus.php` (class cards + FAQ), `?class=9th-class|10th-class|1st-year|2nd-year` (subjects group-wise:
  Compulsory / Science / Technical / Arts-Other, har ek par "X chapter bahar · Y mein kuch topics bahar"),
  `?class=…&subject=<slug>` (hero, official PDF card, related links: pairing scheme, test papers, smart ready tests,
  class ke baqi subjects; chapter list — Poora bahar / Kuch topics nahi / Poora exam mein + details; doosre subjects
  aur doosri classes ke chips). Ghalat class/subject = 404. Canonical + OG meta (`$canonicalUrl`, `$metaDescription`).
- **PDF:** admin upload (sirf `%PDF-`, 20 MB, random naam, `uploads/smart-syllabus/` — `.htaccess` deny). Class ki ek
  PDF + subject ke pages (`page_from`) → "View Online" full-screen viewer `#page=N` par khulta hai (Back / Esc /
  Download). `smart-syllabus-file.php?id=` sirf active file, CSP sandbox; `&dl=1` download.
- **Share:** native share (phone), WhatsApp, Facebook, link copy.
- **Apni PDF (22 Dec raat):** `smart-syllabus-pdf.php?class=…[&subject=…]` — poori class (saare subjects, Compulsory →
  Science → … tarteeb) ya ek subject ki A4 sheet, browser "Save as PDF" (Pairing Scheme jaisa colour / B&W popup,
  `&dl=1` par popup khud khulta hai). **Download sirf Pro** (us class ki subscription, institute ya admin — Umer ka
  faisla 22 Dec): upar school / institute ka naam, logo, address, koi mark nahi. **Free / guest:** sirf online preview
  (PaperSetter.pk mark), card aur page ka Download button = Go Pro, Ctrl+P / Save as PDF par sheet ki jagah "Pro par
  milti hai" page (`.ss-sheet-locked`, `.ss-print-lock`). Class page par "Complete 9th Class Smart
  Syllabus 2027 — saare N subjects · ek PDF" card, subject page par subject ka card; admin wali official PECTAA PDFs
  ab "Official PECTAA notification" naam se alag card. Page dekhna free hi hai (SEO + students). Check: 9th class PDF
  8 pages (free + Pro), Pro par naam dikha + watermark nahi, 390px overflow nahi, ghalat slug 404; guest + free par Download = Go Pro aur print mein sheet nahi, Pro par popup + sheet. `sw.js` **v85**.
- **Tarjuma-tul-Quran / Ethics:** PECTAA ne ALP jaari nahi kiya — row na ho to bhi "Poora syllabus exam mein".
- **Links:** header (More menu + account menu), footer, home "Paper ke saath aur kya milta hai", dashboard tile,
  admin sidebar Papers > Smart Syllabus. `nav.js` NAV/PREFETCH list + header offline list mein shamil.
- **Checks (22 Dec):** saare views 200, ghalat slug 404, PHP warnings nahi, `php -l` saari files; headless Chrome 1280 +
  390 + dark: horizontal overflow nahi, JS errors nahi; viewer khulna/Esc; nav.js se class → subject bina reload;
  admin: login → row add/edit (public page par dikhi)/delete, ghalat CSRF 403, PDF upload, nakli PDF reject, serve
  `application/pdf`, chhupi file 404. Test data baad mein saaf.
- **Umer ke steps:** `git pull` → phpMyAdmin `database/update-smart-syllabus-files.sql` → Admin > Smart Syllabus se
  PECTAA ki official PDFs upload (class-wise, subject ke page number ke saath) → `/smart-syllabus.php` dekho.

## Passing Tips 2027 (public; PDF sirf Pro) — verified 22 Dec (Umer ke XAMPP par Claude ne: CLI `database/tools/test-passing-tips.php` 11/11, headless `pt22.mjs` 18/18, regression 412/412 sab 18 suites (pt22 naya; mp25 ka sw-version check v86 → "v86+" kiya, dobara 22/22))
- **Kya hai:** har science / maths / Pak Studies subject ke liye pairing scheme 2027 se 3 plan — **Weak** (sirf pass:
  pass marks 33% + thori gunjaish, kam se kam chapters), **Average** (~2/3 marks), **Topper** (poore marks). Har plan:
  bara score + bar (pass line), MCQ / short / long split, chapter cards (Smart Syllabus ke "topics bahar" link ke saath),
  "Exam mein kya karo" lines, aur neeche "Marks kahan se aate hain" table (Smart Syllabus se bahar chapter grey).
  Language / Islamiyat / Tarjuma / Ethics (15 subjects) = **tips mode**: paper ka naqsha (pairing rows) + subject tips.
  Jis subject ki pairing nahi = "Pairing scheme jald".
- **URLs:** `passing-tips.php`, `?class=9th-class|10th-class|1st-year|2nd-year`, `&subject=<slug>` (tabs:
  `#weak` / `#average` / `#topper`, arrow keys; JS band ho to teeno plan neeche-neeche dikhte hain). Ghalat slug = 404.
- **Data:** 2 nayi tables `passing_groups` (sawal ka group: MCQ / short Q-2..Q-4 / long Q-5..Q-9, kitne karne) aur
  `passing_items` (har item: chapter, marks, kis long sawal ka hissa). Seed `database/tools/build-passing-tips.php` ne
  `pairing_scheme_rows.attempt_rule` parse karke banaya (+ 4 mushkil rows `passing-tips-manual.php` se) — 24 subjects,
  120 groups, 636 items; seed khud validate karta hai (MCQ / short / long ginti = scheme). Subjects `classes.name` +
  `subjects.slug` se milte hain (id nahi), is liye kisi bhi DB par chalta hai.
- **Hisaab:** `includes/passing-tips.php` — Smart Syllabus ke excluded chapters bahar, phir chapters ke har subset ka
  total (bitmask, saare 24 subjects < 0.5 s), sab se kam chapters jo target tak pohanchein; barabri par zyada marks, kam
  "topics bahar", chhote chapter number. Note: spec "scheme 23" kehta hai, local DB mein 2nd Year CS **scheme 51**
  (subject 31) hai — test id nahi, class + slug se dhoondta hai.
- **Test fixture:** `database/tools/passing-tips-expected.json` (Umer ka bheja 24 subjects ka expected weak / average /
  topper) — `php database/tools/test-passing-tips.php` saare 24 + §3 table + 9th physics / chemistry / maths check karta hai.
- **PDF (Pro):** `passing-tips-pdf.php?class=&subject=&plan=weak|average|topper` — A4, institute naam / logo / address,
  colour / B&W popup, `&dl=1` par popup khud. Guest / free: "Download PDF — Go Pro" + print par lock (Smart Syllabus
  PDF jaisa). Tips-mode subject / ghalat plan = 404.
- **Links:** header guest "More" + account menu, footer, home tool row, dashboard tile, Smart Syllabus subject page
  ("Is subject ka passing plan"); `nav.js` NAV / PREFETCH + offline list. Refactor: `ss_share_html()` ab
  `includes/smart-syllabus.php` mein, `pairing_render_viewer_rows()` ab `includes/pairing-schemes.php` mein (pages
  pehle jaise — ss22 / pv21 regression pass).
- **Checks (22 Dec, XAMPP):** `php -l`; seed 2 dafa import (120 / 636 dono dafa); 44 URLs (home + 4 class + 39 subject)
  200 bina PHP warning; 4 ghalat input 404; tabs click + `#average` + ArrowRight + nav.js swap ke baad; 1280 + 390
  (7 views) overflow nahi, mobile dark (stats 2×2, table wrapper mein scroll, sticky tabs); JS errors nahi; guest vs
  Pro PDF; koi waqasnawaz text nahi.
- **Umer ke steps:** `git pull` → phpMyAdmin: `database/update-passing-tips.sql` phir
  `database/update-passing-tips-seed.sql` → `localhost/my_futre/passing-tips.php` phone + laptop. 2nd Year →
  Computer Science par 32 / 59 / 75 aane chahiyen.
- **Spec:** `PASSING-TIPS-MODULE.md` (repo root) — flow, data, hisaab, checks; module isi ke mutabiq bana.
- **Phase 2 (optional, nahi bana):** `admin/passing-tips.php` (groups / items edit).

## Model Papers 2027 (public, free) — verified 22 Dec (Umer ke XAMPP par Claude ne: `mp25.mjs` 22/22, regression 394/394 sab 17 suites (mt19 ka "wrong password" phir timing se ek dafa fail, akela dobara 38/38))
- **Kya hai:** PECTAA ke official model papers (annual exam 2027) PDF jaisi hai waisi — koi OCR / parse / sawal
  extract nahi, PDFs ka naam / jagah nahi badli. Flow waqasnawaz.org/model-paper jaisa, design + wording apna.
- **Free:** guest bhi view + download kar sakta hai — login / Pro gate nahi (official papers).
- **Folder-driven:** `includes/model-papers.php` har request par `uploads/Model-Paper-2027/` scan karta hai — nayi
  PDF class folder mein daalo (maslan `9th-Class/Physics.pdf`) to khud list mein; sirf `.pdf`, baaki ignore.
  Folder naam: `9th-Class`, `10th-Class`, `1st-Year`, `2nd-Year` (case server par farq kare to bhi mil jata hai).
  Folder khaali / missing = "Model papers jald aa rahe hain"; ghalat `?class=` = asal 404 + wapas link.
- **URLs:** `model-papers.php` (4 cards, asal count folder se), `?class=9th-class|10th-class|1st-year|2nd-year`
  (breadcrumb, class tabs, subject search (client-side), groups Compulsory → Science → Tech & skills; har card par
  naam, size, **View PDF** (`target=_blank`, inline) + **Download** (`download` attr + `attachment`)).
  Naam filename se: `Physics-Tech` → Physics (Tech), `ICT` → ICT, `Communication-Skills` → Communication Skills
  (chhota map + hyphen → space title-case fallback).
- **PDF kaise milti hai:** `uploads/.htaccess` = `Require all denied`, is liye direct link kaam nahi karta →
  `model-paper-file.php?class=<slug>&file=<naam>.pdf[&dl=1]`. Guard: naam scan ki list mein ho, `basename`, `/ \ NUL`
  nahi, sirf `.pdf`, realpath class folder ke andar, `mime_content_type` = application/pdf; warna 404. Links sirf
  relative (`$base` + rawurlencode) — localhost / domain / `C:\xampp` kahin nahi. CSP sandbox nahi (Chrome/Edge ka
  PDF viewer sandbox mein nahi chalta); `nosniff`, `Cache-Control: public` 1 din, `Last-Modified` / 304. `sw.js` mein
  never-cache.
- **Admin > Papers > Model Papers:** read-only — kul + class-wise ginti, har class ki table (site wala naam, file,
  group, size, tareekh, OK/Masla, View), checks: anjaan folder, non-PDF files, khaali / nakli PDF, 9th↔10th aur
  1st↔2nd ka farq (maslan 10th mein Islamiat / Masihi Taleem nahi, Pakistan Studies hai). Koi form / POST nahi.
- **Links:** header guest "More" menu + account menu, footer, dashboard tile, admin sidebar; `nav.js` NAV/PREFETCH +
  header offline list.
- **Checks (22 Dec, XAMPP):** `php -l` saari files; 4 cards 20/19/9/8 = folder; har class ke cards = PDFs, PHP warning
  nahi; har class se ek View (inline) + Download (attachment) — exact bytes; 10 path-traversal / ghalat input = 404;
  direct `uploads/` URL 403; page source mein koi absolute PDF link nahi; admin 200 (non-admin 403, guest → login);
  headless Edge: search ("tech" = 5, "zzzz" = khaali message), nav.js se class kholne ke baad bhi search chalta hai,
  Edge PDF viewer inline kholta hai, 390px overflow nahi (buttons 44px), dark mode, JS errors nahi.
- **Live server par:** `uploads/` GitHub par nahi jata — website online karte waqt `uploads/Model-Paper-2027/` folder
  server par **alag se upload** karna hoga (wahi folder naam).

## Test Papers (waqax §22) — Phase 1 English 9th + Phase 2 science 9th + Phase 3 Urdu + Tarjuma + Islamiyat 9th + Phase 4a English 10th, + Phase 4b Physics + 4c Chemistry + 4d Biology + 4e Computer + 4f Urdu + 4g Tarjuma + 4h Pakistan Studies + 4i Maths 10th, verified 22 Dec (Maths 10th: `tp22m10.mjs` 13/13 — 21 papers, har `$…$` = drawn `<math>`, Urdu line mein LTR, marks / MCQ / Urdu, 3 mediums, print, Word asli equations (matrix bhi), mobile 390; regression 448/448 sab 21 suites; Pakistan Studies 10th: `tp22p10.mjs` 13/13, regression 435/435 sab 20 suites (tp22p10 naya; mt19 ka purana "wrong password" flake ki asal wajah mili — login form ka 1-second bot-guard ("Form bohat jaldi submit hua"); test mein submit se pehle 1.2s wait, ab 38/38 do dafa); Tarjuma 10th: `tp22q10.mjs` 10/10, regression 422/422 sab 19 suites (tp22q10 naya; mt19 ka "wrong password" phir timing se ek dafa fail, akela dobara 38/38); Urdu 10th: `tp22u10.mjs` 10/10, regression 372/372 sab 16 suites (tp22u10 naya); Computer 10th: `tp22s10.mjs` 21/21 (Physics + Chemistry + Biology + Computer), regression 362/362 sab 15 suites (mt19 ka "wrong password" phir ek dafa timing se fail, akela dobara 38/38); Biology 10th: `tp22s10.mjs` 19/19 (Physics + Chemistry + Biology), regression 360/360 sab 15 suites (ss22 ka admin check `smart_syllabus_files` import ke baad upload form dekhta hai); Chemistry 10th: `tp22s10.mjs` 17/17 (Physics + Chemistry), regression 343/343 (mt19 ka "wrong password" ek dafa timing se fail, dobara 38/38); Physics 10th: automated 15/15 `tp22s10.mjs`, regression 341/341; English 10th: automated 10/10 `tp22e10.mjs`, regression 316/316; Islamiyat: automated 10/10 `tp22i.mjs`, regression 306/306; Tarjuma: automated 10/10 `tp22q.mjs`, regression 296/296; Phase 3 Urdu: automated 11/11 `tp22u.mjs`, regression 285/285 sab suites; Phase 2: automated 21/21 `tp22s.mjs`; tp22 25/25, smoke 10/10, sg10 35/35, ms24 38/38, es23 38/38, pp20 41/41, pv21 39/39, mt19 38/38)
- **Phase 4i Mathematics 10th + formulas (22 Dec):** Umer ka faisla: server-side MathML. `includes/math.php` = TeX subset
  parser (fraction, √ / ∛, power / subscript, matrix / determinant, `\left( \right)`, vector `\vec` / `\hat`, overline,
  Greek, ≠ ≤ ≥ × ÷ ±, sin / cos / log …) → MathML (page / print) + OMML (Word equation) + saada text. `tp_inline` aur
  `docx_para(['math' => true])` ise use karte hain; ghalat formula par page nahi tootta (saada text). Paper parser `$…$`
  ke andar ka `|` split nahi karta (`|z|`, determinant). Syntax: `database/test-papers/README.md` "Maths formulas";
  check: `php database/tools/check-math.php database/test-papers/10/maths` (1856 formulas, 0 problems).
  PDF ka text layer bekaar (math letters + saari Urdu gayab) — 21 papers page images se type hue. Edge viewer wali
  aakhri-page image lambe PDFs mein page ka nichla hissa nahi dikhati thi — Windows PDF renderer se har aakhri page
  poora render kar ke aakhri sawal mila (Test 20 Q.9, Test 21 Q.8b–Q.9 isi se). Vectors PDF mein underline hain —
  yahan `\vec{a}` / `\hat{i}` (kitaab jaisa). PDF ki ghaltiyan theek kin: "Diameter" ka Urdu نصف دائرہ → قطر,
  مزکر → مرکز, کیثر رقمی → کثیر رقمی, multiple ka Urdu جزوِ ضربی → مضرب, Test 21 MCQ 12 ke chaaron options "Mean" chhape
  the → Test 11 wale (Mean / Median / Mode / Variance), Test 19 `√(3i)` → `√3 i`, `½ab sin ∝` → `sin α`. Jahan Urdu line
  mein formula nahi tha wahan English wala formula joda. Chand PDF ki baatein waisi hi: Test 3 / 5 / 19 mein capital X,
  Test 8 mein 6 cm radius par 10 cm chord, kuch sawal paper mein do dafa. **Teacher ek nazar formulas + Urdu check kare.**
  Word: Test 1 ki .docx asal Word (desktop) mein khol kar dekhi — 82 equations sahi.
- **Phase 4h Pakistan Studies 10th (22 Dec):** science 10th wala tareeqa — PDF text se draft (English theek, Urdu
  tooti hui), phir har paper page images se check: Urdu `=u` / `=o` theek, Q.2 / Q.3 ke marks (PDF mein beech wale
  khaane mein, converter nahi pakadta) bhare, chhoote items / `=u` jode. PDF ke aakhri page ki image neeche se kat'ti thi
  — `pdflast` (lamba viewport) se poora aakhri page dobara dekh kar Q.3 milaya. Test 1 mein 49:13 ayat tasdeeq shuda
  hawale se (English + Urdu dono taraf). Test 4 = Chapter 5 (header aisa hi), Test 12 = Chapters 5, 6, 8 (7 nahi, header
  jaisa). English mein ﷺ → (PBUH), Urdu mein poora durood. 1st Term: RCD / ECO / Veto Urdu script mein (آر سی ڈی…).
  PDF ki chand Urdu ghaltiyan theek kin (کون سے نئی صنعتیں → کون سی، آج کا خواتین → آج کل، رکھنی والی → رکھنے والی,
  جنگوں کے کا → جنگوں کا). **Teacher ek nazar Urdu check kare.** `tp_check` ab `[[…]]` (Quran / Hadith) ko English line
  mein Urdu nahi ginta.
- **Phase 4g Tarjuma-tul-Quran 10th (22 Dec):** 25 papers, 9th Tarjuma wala tareeqa: page images (Edge PDF viewer
  screenshot) se type, **Quran ki ayat / alfaaz haath se nahi** — `{{q S:A wX-Y}}` hawala, tool ne Tanzil ka tasdeeq shuda
  text daala aur har `[[…]]` harf ba harf check hua (0 problems). Tool fix: har surah ki pehli ayat mein Bismillah ke 4 lafz
  shamil ho jaate the (data mein shadda/fatha ki tarteeb farq) — ab hat jaate hain (9th ke papers par koi asar nahi).
  Kai papers mein ayat header wali surah ki nahi (maslan Yunus paper mein 6:151 / 7:157) — PDF jaisa hi rakha.
  **Quran teacher ek nazar check kare** — haath se type 15 lafz (ayat mein usi shakal mein nahi, PDF jaise airaab ke
  saath): test-02 اَلْاَغْلٰلَ، test-09 اَلْقِسْطَاسِ، test-16 ke 4 MCQ options (اَلنِّعْمَةُ، اَلنَّعِيْمُ، اَلنَّعَمُ، اَلنَّعْمَآءُ)، test-19
  بُشْرٰى، test-21 لَا تَزِرُ، test-23 اَلْاَغْلٰلَ / يَتَّبِعُوْنَهٗ / الْبَغْيِ / اَلْمَعْرُوْفِ، test-24 لَا تَنْهَرْهُمَا، test-25 يَتَّبِعُوْنَهٗ / يُبَشِّرُ.
  Chhoti fixes: اولواالعزم → اولوا العزم، کراماکاتبین → کراماً کاتبین، test-22 ke quote mein ھ → ہ، یٰسین → یٰسٓ.
  Huroof-e-muqatta'at (test-07 options الم / حم / طسم / الر) hawale se, bina harakat (Quran mein bhi aise hi).
- **Phase 4f Urdu 10th (22 Dec):** 11 papers, PDF ki text layer tooti hui — page images (Edge PDF viewer screenshot,
  aakhri page `zoom=125` taake neeche ka hissa na kate) se type, phir har paper ka aakhri page dobara tasveer se milaya.
  Header mein sirf numbers ("سبق: 1 نظم: 1 غزل: 1 + گرامر") — title/syllabus wahi. Time English mein ("2 hours 30 minutes")
  kyunki paper header English hai (Urdu time bidi se ulta dikhta tha). **Teacher check kare:** PDF ki chand ghaltiyan
  theek kin (کیلئے → کے لیے, دشن → دشمن, قاعد اعظم → قائد اعظم, امانے → امانت کی اندر سبھا, "سر متجاوز" → سرِ مُو تجاوز,
  ملغان → لمغان); test-10 MCQ x mein PDF ne (ب) aur (ج) dono "دل فزا" chhapa — waisa hi; MCQ اعراب options (test-10 xii,
  test-11 xii) ke zer/zabar chhote the — ek nazar; فاطمہ جناح ke saath رحمۃ اللہ علیہا; nazm mein سرکارؐ ka ؐ waisa.
- **Phase 4e Computer Science 10th (22 Dec):** 14 papers, naya syllabus (OS, System Recovery, Python, Control
  Structures, Data Science, AI/ML, AI applications, Digital Entrepreneurship). PDF ka purana Urdu font — ulte huroof
  ("ںی" = "یں") dumps aur English se theek; Python code English mein. 50-marks papers: Q.2–4 "any four" (8 each) +
  Note | 16 (Q.5–7 ek ek sawal). **Teacher check kare:** kuch Urdu options PDF mein nahi the — translate kiye (test-09
  MCQ 1, 7; test-13 MCQ 5); test-05 SQL MCQ aur test-07 Fairness MCQ ki Urdu ghair-grammatical thi — dobara likhi;
  test-10 MCQ 4 ki English mein blank nahi (PDF jaisa rakha).
- **Phase 4d Biology 10th (22 Dec):** 21 papers (Complete.pdf chhoda — wo sab papers ka majmua hai). Header format
  Chemistry jaisa; converter ka roman-label regex `[i]` order bhi pakadta hai (Q.2 ki Urdu ab khud aati hai). Section II
  9th format (Note | 18 + Q.5–7 a-/b- parts); half-2 ka "Q5" alag line par tha — dump se bhara. Urdu terms ek hi
  spelling (انسپائریشن، پلیٹ لیٹس، کیپلری، فرمنٹیشن، پلیسنٹا ...). **Teacher check kare:** PDF ka "انائریشن" (Inhalation)
  → انسپائریشن parha; "ہا جیلس" → ہائیلس (Hilus); "اسفیکٹر" → سفنکٹر; PDF ki English typo "body so STDs" →
  "body do STDs" (test-06, half-2, term-2); kuch Urdu stems mein English ke mutabiq lafz jode (سفید خون کے خلیے, پلازما).
- **Phase 4c Chemistry 10th (22 Dec):** 24 papers. PDF header naya (`Test 01 • Chapter 14 • 30 marks`) — title/syllabus
  is se bhare; 60-marks papers mein Section II (Note do lines mein + Q.5–7 ke (a)/(b) heading mein jure) 9th format
  mein toda (jod 52 → 60). Q.2 ke items ki Urdu converter ne nahi pakdi thi — layout dump se bhari. Urdu ke extra tags
  "(فوری جانچ)" / "(تعمیری فکر پر مبنی سوال)" English mein nahi, is liye hataye. **Teacher check kare:** PECTAA
  ethane/ethene dono ko "ایتھین" aur alkane/alkene dono ko "الکین" likhta hai — jahan dono ek jagah aate hain wahan
  English bracket; PDF mein zinc ko "زنگ" likha tha → "Zn-Mg گیلوانک سیل"; kuch Urdu lines English ke mutabiq
  ("دو استعمال" → "استعمالات").
- **Phase 4b Physics 10th (22 Dec):** 24 papers, 9th science wala pipeline (converter + Urdu proofread). 10th PDFs mein
  Q.2/Q.3 ke marks `7x2 = 14` alag jagah thay (layout se bhare), har page ka footer "(PECTAA)" option ke aakhir mein
  chipka tha (hataya), Term/Full papers mein Urdu converter ne nahi pakdi thi (layout dump se poori bhari). Urdu mein
  "SI unit" → "SI یونٹ". PDF ki ghaltiyan waise hi: test-06/19 MCQ option "Three half" (Urdu تین گنا), test-05 MCQ 4/8
  aur test-08 Q2 (i)/(vi) aur test-10 Q.3 dono sawal dohraye hue — **teacher check kare**. Test 20 Section II ke
  sawal PDF mein 1–3 thay, baqi papers jaise Q.5–7 kiye. `tp22e10.mjs` ab `subject_id=15` se, `tp22s.mjs` Biology
  query class 9 tak mehdood.
- **Phase 4a English 10th (22 Dec):** 9 papers — PECTAA ne 10th English ke sirf yehi number diye (2, 3, 6, 9 nahi hain).
  Test 1–10 combined (2–3 units, 40 marks: objective 8 + subjective 32), Test 11 First Half / 12 Second Half / 13 Full
  Book (75 marks: 19 + 56, time 20 min + 2 hr 10 min). 9th English jaisa format (`u-` Urdu, `__underline__` tasveer se,
  formula "(PBUH)"; Urdu passage mein 9th papers jaisa poora صلی اللہ علیہ وعلیٰ آلہٖ واصحابہٖ وسلم / رضی اللہ تعالیٰ عنہ).
  PDF ki ghaltiyan waise hi: test-11 spelling MCQ mein (B) aur (C) dono "farewel" — **teacher check kare**.
  `tp22.mjs` ka class-tab check ab "9th Class,10th Class".
- **Phase 3 Islamiyat (21 Dec):** 13 papers, poora RTL. Test 1–6 baab 1–6, Test 7 baab 1–6 mukhtalif jaiza, Test 8–10
  do do baab (combined), Test 11 نصف اول / 12 نصف دوم / 13 مکمل کتاب (100 marks, معروضی + انشائی). PECTAA ki PDFs ghalat
  jagah se kati hain (ek paper ka aakhri hissa agli PDF ke shuru mein) — har paper header se agle header tak joda gaya.
  Ahadith ka koi tasdeeq shuda source nahi: tasveer se airaab samet type, `[[h|…]]` (Naskh), aur har lafz PDF text layer
  se check (20 `[[h|…]]` tukre: ahadith + 4 asma-ul-husna MCQ options + 1 kitab ka naam; 1 lafz text layer mein ulta tha, wahi hadith test 11 mein pass). Hawale (صحیح مسلم: 817) waise hi.
  Ayat sirf 1 (البقرۃ 2:216, hawale se). **Umer / Islamiyat teacher ahadith ek nazar check kare.**
- **Phase 3 Tarjuma-tul-Quran (21 Dec):** 30 papers, poora RTL (Urdu paper jaisa). **Quran ki ayat / alfaaz haath se type
  nahi** — source file mein hawala `{{q 19:31}}` likha, tool ne Tanzil ka tasdeeq shuda text (alquran.cloud, "quran-simple",
  poore airaab) daala: `[[19:31|…]]` (hawala chhupa rehta hai, page par sirf ayat, Naskh font `.tp-ar`). Har `[[ ]]` ka
  text hawale se harf ba harf check hua (112 tukre). Text Madani/simple imla mein hai, PDF ki Indo-Pak imla se thoda farq
  ho sakta hai (e.g. الصَّلَاةِ / الصَّلٰوةِ) — alfaaz wahi. Lughat wale 11 alfaaz jo usi shakal mein ayat mein nahi (e.g.
  الزَّكٰوةُ) PDF jaise haath se `[[|…]]` mein — **Umer / Quran teacher ek nazar check kare**. PDF ki ayat ke hawale
  (مریم: 33) waise hi. 17 papers (Test 6–17, 22–26) mein PDF hi mein ayat nahi (sirf MCQ + sawal). Fix:
  `includes/test-papers.php` parser `[[…]]` ke andar ka `|` split nahi karta (MCQ / heading mein Quran lafz).
- **Phase 3 Urdu (21 Dec):** Urdu 9th ke 13 papers, poore Urdu mein (`@dir rtl`): Test 1–10 chapter (40 marks), Test 11
  نصف اول aur Test 12 نصف دوم (half, 75), Test 13 مکمل کتاب (full, 75). PDF ka Urdu text layer toota hua tha, is liye har
  paper PDF page images se type hua — **Umer / koi Urdu teacher ek nazar check kare**. Paper RTL: options (الف)–(د),
  number ke baad ۔, OR ki jagah یا, shair ke misre do column (italic nahi), iqtibas ke hisse (الف)/(ب); medium switch nahi;
  Word bhi RTL (`Urdu-9-Test-N.docx`). ﷺ / ؒ ki jagah poora likha (خاتم النبیین صلی اللہ علیہ وعلیٰ آلہٖ واصحابہٖ وسلم،
  رحمۃ اللہ علیہ). PDF ki saaf typing ghaltiyan theek kin (پورش→یورش، عاضے→عارضے، تعویز→تعویذ waghera); "jumlon ki
  durusti" wale ghalat jumle jaan boojh kar waise hi. **Marks:** Test 2–7 ke PDF header mein "Marks: 40"
  hai magar sawalon par 5+5+4+6+5+5+10+5 = 45 chhapa hai (Q5 sabaq ka khulasa aur Q6 nazm ka markazi khayal dono alag,
  beech mein یا nahi) — total **45** (jo sawalon par chhapa; Umer ne confirm kiya, 21 Dec). Test 8–10 mein Q6 par marks chhape hi nahi (baqi
  ka jod 40), wahan Q6 bina marks. Fix: `includes/test-papers.php` Urdu paper mein `a-` hisse (a)/(b) ki jagah (الف)/(ب)
  (page + Word).
- **Phase 2 (21 Dec):** Physics, Chemistry, Biology, Computer 9th — PECTAA PDFs bilingual hain, is liye har heading, MCQ,
  option aur sawal ke saath Urdu (`=u` / `=o` lines, format `database/test-papers/README.md`). Paper page par **Medium:
  English / اردو / Dual** switch (`?medium=`, default dual, `.no-print`); Urdu medium mein poora paper RTL, lambe sawal ke
  hisse (الف)/(ب); Word download usi medium mein (`…-urdu.docx` / `…-dual.docx`). English subject ke papers par switch nahi.
  Board pattern papers (half/full/term): Objective + Section I (Q2–Q4) + Section II "Answer any two" (`a-` parts).
  PDF ki Urdu mein spaces/glyphs toote the — converter ke baad har Urdu line English se mila kar proofread hui
  (spacing, spelling, brackets, ghalat jagah lagi Urdu). Jahan PDF mein Urdu option nahi tha / parhne layak nahi tha wahan
  hamara tarjuma (kuch MCQ options, Computer ki purane font wali lines) — **Umer / koi teacher ek nazar check kare**.
  Chemistry: alkane / alkene Urdu mein dono "الکین" — zer/zabar (الکَین / الکِین) se farq.
  Maths 9th abhi nahi: fractions, roots, powers PDF text se toot jate hain (2ˣ "2𝑥" banta hai). Formula support
  Phase 4i (Maths 10th) mein ban gaya — 9th ke papers usi tareeqe se image se type honge.
 (automated 25/25 `tp22.mjs`; sg10 35/35, ms24 38/38, es23 38/38, pp20 41/41, pv21 39/39, mt19 38/38, smoke 10/10)
- Umer ke faisle (21 Dec): sawal **PECTAA Smart Syllabus 2026–27 ki PDFs** se (Word files nahi hain), hamare paper format
  mein; PECTAA logo aur "waqasnawaz.org" footer **nahi**; paper par user ka apna school naam/logo (Institute profile);
  **free** (login ke baghair bhi dekh / print / Word); **answer key nahi**; teacher **edit nahi** kar sakta; question bank
  aur chapters table bilkul alag (nahi chhuye). Chapters PECTAA wale — Umer book bhejega to comparison hoga.
- Pages: `test-papers.php` (class tab → subject chip → sections Chapter-wise / Combined / Half / Full / Term, har card
  View · PDF · Word), `test-paper.php?id=` (board-paper header: institute naam/logo/footer line, Print/PDF, pichla/agla),
  `test-paper-word.php?id=` (.docx). Header: guest top nav + login account menu mein "Test Papers"; paper page par Go Pro
  banner nahi. Helpers: `includes/test-papers.php` (markup parse + HTML + Word).
- Data: `test_papers` table, har paper ka matan `body` mein saada markup. Source `.txt`: `database/test-papers/9/english/`
  (format `database/test-papers/README.md`), `build-sql.php` se SQL banti hai.
- English 9th: Test 1–8 (chapter, 40 marks), Test 9–10 (half, 75), Test 11 + Full-Book Paper (full, 75), Term 1–2 (75).
  Underlined lafz `__word__` se, Q.8 ke Urdu jumle PDF images se type kiye — **Umer ek dafa check kare**.
- Checks: 14 papers × (marks ka jod = total, MCQ 1…n har ek ke 4 options, Urdu lines, koi PECTAA/waqasnawaz text nahi),
  list (tab, chip, sections, 14 cards), guest placeholder header + login tip, institute user ka naam + logo, print media
  (toolbar chhupa), Word (headers, naam, Urdu, MCQ, markup saaf, 404), 390px overflow nahi, JS errors nahi.
- **PLANNED:** Maths 9th (formula support ab mojood — `includes/math.php`, sirf papers type karne hain). Naya PECTAA
  notice aaye to stored papers se khud match karna.

## My Teachers (waqax #19, sirf Institute Plan) — verified 21 Dec (automated 38/38 `mt19.mjs`: owner 1280 + 390, teacher banana (username, classes/subjects), duplicate/ghalat username, limit (form + server), doosre institute ka member / join-code teacher ka password nahi, access badalna, password reset, remove, username login (bara/chhota) + ghalat password, teacher ki hadd server-side (ready test khula/band), free / class subscriber / guest; ready test 19 × 3 pages pehle jaise; sg10 35/35, ms24 38/38, es23 38/38, pp20 41/41, pv21 39/39, smoke 10/10)
- `my-teachers.php` (account menu + dashboard Institute tab se): institute **owner** naam + **username** + password se
  teacher account banata hai (email zaroori nahi), har teacher ki **classes** aur har class ke **subjects** chunta hai,
  baad mein "Access badlo", **Password badlo** (sirf owner ke banaye accounts) aur **Remove** (membership khatam,
  account free reh jata hai, papers mehfooz). Teacher limit (`teacher_limit`) form aur server dono par; join code wala
  purana tareeqa bhi chalta hai (un teachers ki access bhi yahin badalti hai).
- Teacher member ko isi page par apni khuli classes/subjects nazar aati hain; free / class subscriber = Institute Plan
  card; guest = log in card.
- **Entitlement server-side:** `includes/auth.php` `institute_scope()` (`class_ids_json`, `subject_ids_json`);
  `has_active_subscription($user, $classId, $subjectId)` — subject wale saare checks (chapters, ready tests, MCQ bank,
  make test, Word, past papers, complete files, schedule PDF) ab subject bhi dete hain. Owner = koi hadd nahi; apni
  class subscription poori class kholti hai.
- Login: "Email ya username" (`@` ho to email, warna username, chhote huroof mein).
- **SQL: `database/update-my-teachers.sql`** — `users.email` NULL ho sakta hai, `users.username` (unique),
  `institute_members.class_ids_json / subject_ids_json / created_by_owner`. Import se pehle page "database update baqi"
  batata hai aur login/entitlement purane tareeqe se chalte hain.
- Files: `my-teachers.php` (naya), `login.php`, `includes/auth.php`, `includes/paper.php`, `includes/header.php`,
  `dashboard.php`, `schedule-pdf.php`, subject-aware checks (`bundles`, `download-word`, `make-test`, `mcq-bank`,
  `pairing-scheme`, `ready-test(s)`, `subject`, `includes/past-papers`, `past-paper-view/word`), `style.css` (`mt-*`), `sw.js` v76.
- **Live test Umer ke XAMPP par:** phpMyAdmin mein `database/update-my-teachers.sql` import → institute owner se
  login → account menu "My Teachers" → teacher banao (sirf Class 9 + 2 subjects) → logout → us username se login →
  Class 9 ka doosra subject / Class 10 Pro par band dikhe.

## Test schedule chooser (waqax #10) — verified 21 Dec (automated 35/35 `sg10.mjs`: Pro 1280, guest 390, dark; JS preview aur server dates 3 cases mein barabar (Sunday, Saturday + vacation, 5 Feb chhutti); manual kam din par button band + server bhi rokta hai; my schedule 38/38, e-sheet 38/38, past papers 41/41, pairing 39/39, smoke 10/10)
- `schedule.php?class_id=` = chooser: **Ready schedule** (poora session, aaj se) | **Manual schedule** (apni start/end
  date). Upar 4 class pills.
- Wizard: **1 Dates** (pehla test; manual mein aakhri din; Sunday off (default) / Saturday off; chhuttiyan: 7 fixed
  sarkari (25 Dec, 5 Feb, 23 Mar, 1 May, 28 May, 14 Aug, 9 Nov — untick ho sakti hain), vacation se/tak, aur dates
  (Eid wagaira); manual mein "24 test days · 28 din, 4 chhuttiyan") → **2 Pattern** (Chapter-wise → Half → Full ·
  Two chapters → Half → Full · Quarter → Half → Full · Half & Full send-up; har ek par "needs N days", manual mein
  hara/laal) → **3 Subjects** (sab default, "Sab / koi nahi") + naam → sticky bar live preview
  "4 tests · Mon 4 Jan 2027 – Thu 7 Jan 2027" + **Schedule banao**.
- Har din ek test; har stage mein subjects bari bari. **Sirf asal ready tests** (har row ka `ready_test_id`) — jis
  subject ke tests na hon woh bahar, note ke saath. Manual mein din kam hon to server bhi mana karta hai (values wapas).
- Natija: table (phone par side scroll), Print / PDF, log in ho to save → "Saare tests ek PDF" + My Ready Schedule;
  guest = sirf print. `schedules.category` mein pattern (`chapter|two_chapter|quarter|sendup`), `holidays_json` =
  `{preset, saturday, dates}`.
- Abhi nahi: "Quarter ×4" (har subject ka abhi 1 quarter test hai), subject groups (IP-7.1 ke baad), schedule Word.
- Purana "category + rounds + mixed" form hata diya; purane saved schedules waise hi khulte hain.
- Files: `schedule.php`, `style.css` (`sg-*`), `sw.js` v75.
- **Live test Umer ke XAMPP par** (Ctrl+F5): Schedule (header) → class → Ready → pattern/subjects → Schedule banao;
  Manual mein chhoti end date de kar "needs" laal dekho; phone par neeche bar.

## My Ready Schedule (waqax #24) — verified 21 Dec (automated 38/38 `ms24.mjs`: Pro 1280 + 390, free 390, guest, schedule banana → list → saare tests PDF (medium, answer key, Making PDF, print, A4), purana schedule, delete apna / doosre ka nahi; ready test refactor ke baad 19 tests × 3 variants = 57 pages pehle jaise; e-sheet 38/38, past papers 41/41, pairing 39/39, smoke 10/10)
- Naya page `my-schedule.php` (account menu "My Ready Schedule", dashboard card "Pro"): sirf woh classes jin ki active
  subscription ho (admin / institute = saari). Har class: "+ New schedule" (`schedule.php?class_id=`), saved schedules
  (title, dates, tests, subjects) → **Schedule** · **Saare tests PDF** · delete (POST + CSRF, sirf apna).
  Free / guest: "No class yet — Pro for a class opens its schedules here" + Go Pro (guest ko Log in bhi).
- Naya page `schedule-pdf.php?id=`: cover (institute naam/logo, title, dates ki table) + schedule ka **har test ek paper**
  (wahi paper jo `ready-test.php` deta hai, upar us din ki date), har paper naye page se. Medium Dual/English/Urdu,
  answer key, sticky Download PDF ("Making PDF" → print). Owner/admin + us class ki subscription server-side; doosre ka
  schedule = "nahi mila". **Koi `generated_papers` row nahi banti.**
- `schedule.php` ab har row mein `ready_test_id` + `subject_id` bhi save karta hai (`schedule_json`, column naya nahi).
  Purane saved schedules (bina id) class + subject naam + test title se match hote hain; jis row ka ready test na mile
  (sirf naam) woh PDF se bahar, upar note.
- Refactor: `ready-test.php` ka paper banane wala hissa `includes/paper.php` mein `ready_test_build()` + `ready_test_row()`
  (output bilkul wahi — 57 pages ka before/after diff 0).
- Files: `my-schedule.php`, `schedule-pdf.php` (naye), `schedule.php`, `ready-test.php`, `includes/paper.php`,
  `includes/header.php` (account menu), `dashboard.php` (card; E-Sheet card ka text bhi naya), `assets/js/nav.js`,
  `style.css`, `sw.js` v74.
- **Live test Umer ke XAMPP par** (Ctrl+F5): account menu > My Ready Schedule; "+ New schedule" se schedule banao →
  wapas list → Saare tests PDF → Download PDF; free account se "No class yet".

## E-Sheet builder (waqax #23) — verified 21 Dec (automated 38/38 `es23.mjs`: guest, free 1280, Pro, phone 390, print, Making PDF + Cancel, theme yaad; A4 PDF Maths = 34 pages; past papers 41/41 + pairing 39/39 + smoke 10/10 dobara)
- `e-sheet.php` (bina `type`) = chooser "Which E-Sheet do you want?": **Maths** (34 pages, aakhir mein 2 graph pages) |
  **Science** (Physics · Chemistry · Biology · Computer, 26 pages, aakhri page rough work / diagram). Log in zaroori nahi.
- `e-sheet.php?type=maths|science` = builder: upar ‹ + title, Maths/Science toggle, **Header preview** (har page ka upar),
  description, Free/Pro note, **9 colour themes** (radio, arrow keys), daayein page preview (title page, answer page,
  aakhri page), neeche sticky **Download PDF** ("Making PDF" loader → print, Cancel chalta hai).
- Title page: date boxes, Exam/Part/Annual/Morning-Evening bubbles, Roll No + Paper Code bubble grids, hidayat English +
  Urdu, Name / Father's name / Roll in words / signatures. Answer pages: lines + daayein "Rough work" column (Maths).
- Rang: `?theme=1..9` URL mein (share ho sakta hai), warna isi browser mein pichla rang (`localStorage ps_esheet_theme`).
  Ghalat `type` = chooser, ghalat theme = 1.
- Free = PaperSetter.pk naam, "PS" logo, halka watermark, foot "PaperSetter.pk · Free E-Sheet".
  Pro (`is_pro_user`) = institute naam, logo, address · phone, koi site mark nahi.
- Print: saaray pages (screen par sirf 3 sample), bars/labels chhupte hain, har page alag A4, rang print hote hain.
- Purana 30-MCQ practice sheet hata diya (ye answer book hai). Files: `e-sheet.php`, `style.css` (E-Sheet block), `sw.js` v73.
- **Live test Umer ke XAMPP par** (Ctrl+F5): E-Sheet → Maths → koi rang → Download PDF (34 pages); Science; phone par
  neeche bar; Pro account se institute naam.

## Pairing Scheme viewer (waqax #21) — verified 21 Dec (automated 39/39 `pv21.mjs`: saaray 39 subject viewers bina PHP error, free 1280, phone 390, Pro, print, dark; A4 PDF Physics 9 = 2 pages; past papers 41/41 + smoke 10/10 dobara)
- Popup: class → subject; subject card par **official** marks · waqt (`pairing_schemes` se, maslan "60 marks · 2 hours"),
  jis subject ki PECTAA scheme nahi (Tarjuma-tul-Quran 4, Ethics 9) us par "Estimated". Popup ka purana step 3 hata diya.
- Subject = **viewer page** `pairing-scheme.php?subject_id=` (purane `class_id&subject_id` link aur POST form bhi yahin):
  upar patli bar (‹ · "9TH CLASS · PAIRING SCHEME 2027" · subject · Official PECTAA / Estimated tag), info patti
  (Free = site mark + Go Pro, Pro = institute naam), A4 sheet, neeche sticky **‹ Back · Download PDF** (Colour / B&W popup).
- Sheet: institute header, title band, SUBJECT pill, "For all Punjab boards (BISE) · Annual Examination 2027", 4 stat
  boxes (Total marks · Total time · Objective marks + waqt · Subjective marks + waqt, `duration` text se),
  **Q-1 MCQ table** (3 column pairs Ch | MCQs, "Total MCQs from 9 chapters = 12"), **short cards** (Ch | S.Q table,
  "Attempt any 5 out of 8", "5 × 2 = 10"), long cards (chapters + rule), note, totals bar (Objective · Short · Long · TOTAL).
- Tables `attempt_rule` text se banti hain (`pairing_rule_parse()` in `includes/pairing-schemes.php`): jor head ke total /
  scheme ke `mcq_count` se na mile ya text samajh na aaye (English/Urdu topics, "sab ch 8 se") to card mein **asal text**
  — andaza nahi. Abhi 26/36 MCQ aur 67/76 short rows table banti hain.
- Print: bars chhupte hain, short cards 3 ek line mein, chhota section page par nahi toot'ta. "Page 1 of 1" nahi likha
  (lambi scheme 2-3 pages).
- Back = popup subjects step (`?class_id=`); viewer bina refresh khulta hai.
- Files: `pairing-scheme.php` (viewer, purane `pairing_render_admin_table`/`pairing_admin_line` hataye),
  `includes/pairing-schemes.php` (`pairing_row_kind`, `pairing_num_list`, `pairing_rule_parse`, `pairing_duration_parts`),
  `style.css`, `sw.js` v72.
- **Live test Umer ke XAMPP par** (Ctrl+F5): Pairing Scheme > 9th Class > Physics → sheet; Download PDF (colour + B&W);
  ‹ Back; phone par neeche bar; English 9 (text cards) aur Ethics 9 (Estimated).

## Past Papers flow (waqax #20) — verified 21 Dec (automated 41/41 `pp20.mjs`: free 1280, phone 390, reduced motion, dark, Pro; smoke 10/10 baqi pages + ready test Save)
- Popup ka flow pehle se tha (class → subject → board/group → `past-paper-view.php`). Naya:
- **Loader:** board/group button dabate hi popup mein "Paper ban raha hai" (sheet + scan line, subject · class ·
  board saal · group), ~0.7s baad paper page (bina refresh). Loader ke dauran Back / ‹ = board step, Escape / X =
  band — paper nahi khulta. Reduced motion: scan line ruki hui, 0.25s.
- **Back to Boards** (paper page) = popup board step par (pehle se tha, test hua); browser Back par loader atka nahi rehta.
- **Board / group badlo** dropdown paper page par (isi class + subject ke saaray papers: group · board saal),
  badalte hi wo paper khulta hai (bina refresh); bina JS "Kholo" button.
- **Save** past paper par bhi (sidebar Download card, toolbar, phone bar) — History mein link
  `past-paper-view.php?id=..&medium=..&answer_key=..`; sirf jab paper dikh raha ho (login + Pro paper par Pro).
  Phone par toolbar wala Save chhupa (neeche bar mein hai); toolbar ab wrap hota hai (pehle Word button kat jata tha).
- Jo nahi kiya: waqax jaisa "1/3" pages counter — hamara paper HTML hai, page ginti print par hi pakki hoti hai
  (toolbar sawal ginti dikhata hai).
- Files: `past-papers.php`, `past-paper-view.php`, `assets/js/history.js`, `style.css`, `sw.js` v71.
- **Live test Umer ke XAMPP par** (Ctrl+F5): Admin > Past Papers se 2 paper (ek subject, 2 group) daalo → Past Papers >
  class > subject > Group I (loader) → paper; dropdown se Group II; Save → History; "Back to Boards".

## Paper Save + History popup (waqax #18) — verified 21 Dec (automated 32/32 `hs.mjs`: Pro 1280, phone 390, guest, print, XSS; regression ip67 26/26 (bar mein ab Save), ip65 31/31, ip64 37/37, sc 28/28, pe20 28/28, hd 27/27)
- **Save** button paper ke sidebar / toolbar mein (ready test, apna test, MCQ bank, paper edit) aur phone paper bar
  mein (PDF · Word · **Save** · Options). Dabao = "Save ho gaya · History dekho" toast, button "★ Saved";
  dobara dabao = history se hatao.
- **Isi browser mein** (localStorage `ps_saved_v1_<user id>`, guest = 0) — har account ki alag list, **aakhri 5**;
  chhata save sab se purana hata deta hai. Server / DB mein kuch nahi (DB wali list "Mere papers" pehle se hai).
- **History popup:** account menu > "History (saved tests)" (guest: More > "Saved tests"). "Your saved tests",
  class-wise cards (Class 9 · 2 saved), har test: subject — title, marks · medium · waqt, × se hatao. Link se paper
  khulta hai (bina refresh, ek Back = pichla page); Back / Escape / X / backdrop = band.
- Link: ready test = usi page ka URL (sawal fixed); apna test / MCQ bank / edit = `paper-edit.php?code=` (malik
  check wahi). Guest ka apna test / MCQ paper sirf usi session tak khulta hai (popup mein likha hai).
- localStorage ka data sirf text ke tor par dikhta hai; link sirf `ready-test.php?` / `paper-edit.php?`.
- Files: `includes/paper.php` (`paper_save_button`, `paper_saved_url`, paper bar), `ready-test.php`, `make-test.php`,
  `mcq-bank.php`, `paper-edit.php`, `includes/header.php` (menu link), `includes/footer.php` (popup + toast),
  `assets/js/history.js` (naya), `sheet.js` (bar ka Save), `style.css`, `sw.js` v70.
- **Live test Umer ke XAMPP par** (Ctrl+F5): koi ready test kholo > Save; account menu > History; phone par neeche
  Save; Print preview mein Save button nahi chhapta.

## Institute profile (waqax #17) — verified 20 Dec (automated `pf.mjs`: Pro, free, admin, screen + print PDF, Word)
- **SQL `database/update-institute-profile.sql`:** `users` par `paper_footer` (VARCHAR 150, NULL) aur `brand_changes`
  (INT, default 0). `ADD COLUMN IF NOT EXISTS` — dobara import safe, purana data wahi.
- **Footer line:** Dashboard > Branding mein "Paper ke neeche apni line" (optional, max 150, faltu spaces saaf).
  Paper ke aakhri stars ke neeche (answer key page par nahi), print mein zero height (`.bp-footer-line`, jaise
  `.bp-end`) — PDF pages nahi barhte (test: 3 = 3, answer key ke saath 4 = 4). Word mein bhi (answer key se pehle).
  Khali = kuch nahi chhapta. Live preview mein "Paper ke aakhir mein" dabba.
- **Pro par naam / logo badalne ki had** (account sharing rokne ke liye): Admin > Settings `brand_change_limit`
  (default 3, 0 = had nahi). Pehli dafa naam / logo lagana count nahi; free / admin par had nahi. Had poori:
  naam readonly, logo band, peeli note; server par bhi check (readonly hata kar bhejo to bhi nahi badalta).
  Address, phone, footer hamesha badal sakte hain. Flash "Naam/logo badalne: 2 / 3 istemal".
- **Admin > Users:** "Naam/logo badla" column (N / 3) + **Reset** (CSRF, confirm) — Support par asal wajah ho to.
- Files: `includes/auth.php` (`profile_columns_ready`, `brand_change_limit`), `dashboard.php`, `includes/paper.php`,
  `includes/docx.php`, `admin/settings.php`, `admin/users.php`, `style.css`, `sw.js` v69.
- SQL import na ho to: footer field / had nahi dikhti, baqi profile pehle jaisa chalta hai (crash nahi).
- **Umer ke steps:** phpMyAdmin mein `database/update-institute-profile.sql` import (local ho chuki) → Ctrl+F5 →
  Dashboard > Branding: footer line likh kar save, koi ready test print preview mein neeche line dekho;
  Admin > Users mein naya column.

## Logged-in header (waqax #16 jaisi tarteeb) — verified 20 Dec (automated 27/27 `hd.mjs`: free, Pro dark, admin, guest, 1101–1366 + 390; regression ip64 37/37, ip65 31/31, sc 28/28)
- `includes/header.php` (sirf logged-in, guest header waisa hi): **Dashboard · Test series · Schedule · Past Papers ·
  Pairing Scheme**; "Free demo" pill aur bahar wala "Logout (naam)" / "Support" / "More" hata diye.
- **Test series / Schedule** = "Apni class chuno" popup (4 classes, "N subjects ready") → `class.php?id=` /
  `schedule.php?class_id=`. Popup header ke bahar (bina refresh nav sirf `#site-nav` badalta hai); `.modal-backdrop`
  hai is liye sheet.js: Back / phone par kheencho = band; class chunne par nav.js popup wali history entry replace
  karta hai, popup `ts:page` par band (ek hi Back = pichla page). Escape / backdrop / X bhi.
- **Plan pill:** "● Free plan · Upgrade" → plans; Pro "Pro · N classes" / "Pro · sab classes"; admin "Admin" →
  admin panel (has_active_subscription server par, har class).
- **Account menu** (logo ya pehla harf): naam + email · Dashboard · Institute profile (`dashboard.php#acc-branding`) ·
  Mere papers (`#acc-papers`) · Past Papers · Pairing Scheme · E-Sheet · Complete Files · Institute Plan · Support
  (unread badge + avatar par laal nukta) · Plans & upgrade / Admin panel · **Log out** (POST + CSRF).
  Computer (>1100px) par sirf logo + teer (jagah 836px, nav 1016px tha); <=1180 par free pill sirf "Upgrade";
  phone menu mein poora naam.
- Purana "More" / Escape script ab `button` dhoondta hai (account button `.nav-more-btn` nahi — pehle null error).
- `dashboard.php`: PDF / Word stats ke neeche bhi aaj ki ginti ("None today" / "N aaj").
- **Live test Umer ke XAMPP par** (Ctrl+F5): login karke header dekho, Test series / Schedule popup se class kholo,
  account menu se Institute profile aur Log out; phone par Menu kholo.

## Support chat panel (waqax #14 jaisa) — verified 20 Dec (automated 28/28 `sc.mjs`: guest, user 1280 light + dark, phone 390, admin; regression ip64 37/37, ip65 31/31, back-top 6/6)
- Har page par neeche daayein gol button ab **panel** kholta hai (alag page nahi). JS na ho / Ctrl+click = purana
  `support.php`. Admin ko panel nahi (us ki inbox `admin/support.php`).
- **Guest:** welcome message + "Free account banayein" / "Log in".
- **User:** sab se taazi open baat-cheet + messages; pehla message nayi baat-cheet banata hai (subject = pehli
  line). Enter = bhejo (computer), Shift+Enter nayi line; phone par Enter nayi line. Screenshot attach (JPG/PNG/WebP/GIF,
  2 MB, client + server check), phone par camera button. Panel khula ho to har 5 sec `support-poll.php` (tab chhupa ho
  to nahi). Support baat-cheet band kare to note; agla message nayi baat-cheet. Purani baaton mein naya jawab ho to
  note + badge. "Sab baatein" = `support.php`.
- Phone (<=640px): neeche se poori sheet, body scroll band; `sheet.js` mein `.sc-backdrop` joda — neeche kheencho /
  Back = band. Bina refresh page badlo to panel aur messages wahi rehte hain (`<main>` ke bahar).
- Naye: `support-chat.php` (JSON, CSRF, ownership, session lock foran chhorta hai), `assets/js/support-chat.js`,
  `includes/support.php` mein `support_latest_open_thread()` + `support_create_thread()`, footer markup, CSS
  (`.sc-*`, `.sr-only`). `sw.js` v67: `support-chat.php` kabhi cache nahi, `support-chat.js` precache. Print par panel nahi.
- **Voice note abhi nahi** (waqax mein hai; audio storage + admin player chahiye — Umer kahe to agla kaam).
- **Live test Umer ke XAMPP par** (Ctrl+F5): guest aur login dono se button dabao, message + screenshot bhejo,
  Admin > Support se jawab do — panel mein ~5 sec mein aana chahiye; phone par neeche kheench kar band karo.

## Waqax jaisa page transition + tab bar band (20 Dec 2026)
- waqax.com live naapa: koi slide / View Transition nahi; naya content foran,
  scroll top, sirf `<main>` 0.55 → 1 opacity + 6px upar, 0.22s ease; header/patti nahi hilte.
  Purana hamara: daayen/baayen slide + View Transition jo header ke upar se neeche phisalti dikhti thi.
- `assets/js/nav.js`: View Transition branch hata kar `apply()` + `main.ts-enter` (har dafa restart,
  animationend par class hat-ti hai). `style.css`: `@keyframes tsPageIn`, `.ts-enter` 0.22s ease.
- Waqax mobile par **neeche tab bar nahi** — `.tabbar,.tabbar-spacer{display:none!important}` (style.css
  aakhir; wapas chahiye to woh block hatao). `sw.js` **v64** (v63 smart/paper-edit commit mein lag chuka tha).
  **Koi SQL nahi.**
- waqax ka page-by-page flow ek reference doc mein likha tha (22 Dec ko hata diya).
- **Live test Umer ke XAMPP par** (Ctrl+F5): desktop + phone par page badlo — content foran, halka fade,
  header bilkul na hile; phone par neeche tab bar na ho.
- **Follow-up fix (20 Dec):** tab bar hatne ke baad phone par support button, install banner aur toasts
  (`plans-toast`, `ts-offline`, `pe-toast`) ~80px upar latke the; ab `body:not(:has(#paperbar))` par
  wapas neeche (18-22px + safe area). Paper pages (paperbar wale) ka offset waisa hi. Sirf `style.css`,
  `sw.js` **v65**, koi SQL nahi.
- **Back par bhi top (20 Dec):** `nav.js` — Back/Forward (bina reload, poora reload, aur bfcache) par page
  ab hamesha top par khulta hai, h1 par focus (naye page jaisa). Purani scroll jagah sirf refresh (F5) par.
  Purana rule (STATUS neeche "scroll yaad") ab sirf refresh ke liye. `sw.js` **v66**, koi SQL nahi.

## Automated browser test (headless Edge, Umer ke PC par) — 18 Dec 2026 raat
- Claude ne Umer ka manual checklist khud chalaya (asli XAMPP + MariaDB, temp `e2e-*@example.invalid`
  users; baad mein saara test data, uploads aur sessions saaf; DB pehle jaisa).
- **PASS (17/17 + extra):** secret files 403 / public 200 · login honeypot + `form_ts` + Google button ·
  login → dashboard · logo upload → ready-test paper aur Complete File par logo · Go Pro popup
  (class → method → DEMO20 → Rs 800 → screenshot → submit → dashboard flash) · register · forgot
  generic message + fast-submit block · Admin Payments row + screenshot (image/png) · Admin Settings
  Turnstile fields · bina refresh nav (1280 + 390, back/forward scroll restore, dashboard full load) ·
  guest + student Go Pro flow · offer countdown (temp settings: tick, Pakistan time, 33% stamp,
  mobile overflow nahi) · **0 JS errors**.
- **Fix:** `assets/js/nav.js` GET-form check `f.method` → `f.getAttribute('method')` (plans popup ka
  `<input name="method">` `form.method` ko chhupa deta tha → TypeError). `sw.js` CACHE_VERSION **v41**.
- Abhi bhi insaan wala test: asli phone/Safari, asli Google login, asli JazzCash/Easypaisa payment.

## Smart default + paper edit had — verified 20 Dec (automated 28/28 `pe20.mjs`; regression pe 50/50 (had 99 par), cs9 25/25, sm12 29/29, sm9 35/35)
- **Umer ka faisla:** Smart mode default on; paper edit sirf Pro ke liye, free walon ko 1-2 sawal.
- **Smart default on:**
  - **Ready Test:** switch khud on (paper sirf exam wale chapters se); band karne par `&smart=0` (medium / answer key
    links mein rehta hai). Pehle `&smart=1` se on hota tha.
  - **Make Test:** page khulte hi "Smart Syllabus 2027" mode on aur smart wale khule chapters tick. Chapter link se
    aaye (`?chapter_id`) aur woh chapter smart mein nahi to smart band, sirf woh chapter tick. Generate ke baad
    teacher ki chunni halat (smart on/off) rehti hai.
  - **MCQ Bank:** multi list mein smart wale chapters pehle se tick + button on; single mode waisa hi.
- **Paper edit had** (`paper_edit_limit()` / `paper_edit_count()` in `includes/paper.php`, server par):
  - Us class ka Pro (ya admin / institute) = jitne chaho. Free account aur guest = har paper ke **2 sawal**
    (Admin > Settings "Paper edit — free account", `paper_edit_free_limit`; 0 = free par edit band).
  - Ginti = badle ya hataye gaye asal sawal + jin asal sawalon ka text badla. Pehle se badle sawal ko dobara
    badalna / text likhna / hatana ginti nahi barhata; "Asal paper wapas" se ginti 0.
  - Had se upar naya edit: 403 + "Go Pro" link (popup mein). Edit page par free alert + "Free edit 1/2" pill;
    "Paper edit karo" patti par free ki had likhi. Had 0 par patti mein Go Pro, edit page par JS load nahi.
- Files: `includes/paper.php`, `paper-edit.php`, `assets/js/paper-edit.js`, `make-test.php`, `mcq-bank.php`,
  `ready-test.php`, `admin/settings.php`, `sw.js` (v63). CSS nahi badla; print style wahi (naye alert `.no-print`).
- Purana `smart.mjs` 44/48: 2 checks "default off" maante thay (ab jaan boojh kar on), 2 "Class 9 par smart nahi"
  (Class 9 ka smart data baad mein aaya) — dono purani tawaqqo, bug nahi.
- **Umer ke steps:** koi SQL nahi → Ctrl+F5 (naya sw v63) → free account se: paper banao → "Paper edit karo" →
  2 sawal badlo, teesra mana + Go Pro; Pro account se jitne chaho. Ready test / Make Test kholo: Smart pehle se on.
  Admin > Settings mein "Paper edit — free account" (2) badal kar dekh sakte ho.

## Ethics 9 (naya subject) — verified 20 Dec (automated 19/19: Pro + free, 1280 + 390 dark, Urdu paper; GS9 regression 19/19)
- **Kyun:** non-Muslim talaba Islamiyat ki jagah Ethics (Akhlaqiat) parhte hain; site par subject nahi tha (Stage 7 TO DO).
- **Source:** PCTB "Akhlaqiat 9" kitab (2011 manzoor; ilmkidunya par chapter-wise scan PDF) — fehrist aur har baab
  ki mashq khud dekhi. **5 abwab** (Class 9 mein sort 11): 1 Mazahib ka Taaruf (Introduction to Religions),
  2 Jain Mat (Jainism), 3 Akhlaq o Iqdar (Morals and Values — mukhtalif mazahib mein ibadat), 4 Aadab (Manners —
  ibadat gahen + daftar, bank, hospital, park), 5 Mashaheer (Famous Personalities — Imam Ghazali, Florence
  Nightingale). Chapter 1-2 free; quarter = 1-2, half = 1-3, full = 1-5.
- **90 sawal, PaperSetter.pk ke apne likhe** (har baab 10 MCQ + 5 short + 3 long, English + Urdu), kitab ke
  mazameen par; kitab ki mashq se copy nahi.
- 6 patterns + 10 ready tests (5 chapter, 2 two-chapter 1-2 free + 3-4, quarter free, half, full Pro).
- **Smart Syllabus:** sirf 2 note rows — PECTAA ne Ethics (Grades 9-12) ka Smart Syllabus notify nahi kiya
  (notification 20.11.2026, Important Note) → "kuch nahi nikala". **Pairing:** PECTAA ne official scheme nahi di →
  pairing page estimated weightage (saaf label) dikhata hai. Board paper 50 marks bataya jata hai (ilmkidunya) —
  official milay to Admin > Pairing Schemes se dal sakte hain.
- Code: Et icon (`class.php`, `subject.php`, `pairing-scheme.php`, `past-papers.php`); footer / institute / pairing
  intro counts 39 subjects · 481 chapters · 4,850+ MCQs. CSS nahi badla.
- **Had:** sawal kam hain (90); Urdu spot-review pending. Kitab 2011 wali hai — naya SNC edition aaye to milana.
- Generator: `scratchpad/tools/gen_eth9.py` + `scratchpad/eth9/data.py` (session scratchpad; SQL file asal source).
- **Umer ke steps:** phpMyAdmin mein `database/update-ethics-9.sql` import (local ho chuki; live par
  `update-smart-syllabus-2027.sql` ke baad) → Ctrl+F5 → Class 9 > Ethics > Chapter 1 test (Urdu medium);
  Make Test > Class 9 Ethics; Pairing Scheme > Class 9 Ethics (estimated).

## General Science 10 (naya subject) — verified 20 Dec (automated 19/19: Pro + free, 1280 + 390 dark, Urdu paper; GS9 regression 19/19)
- **Kyun:** PECTAA notification 20.11.2026 (Annex-A, Grade-10) mein General Science 10 ka Smart Syllabus + pairing +
  model paper hai; site par subject nahi tha (Stage 7 TO DO).
- **Subject + 5 chapters** (purani Punjab book; numbering **book wali 7-11**, taake PECTAA/book se mile; Class 10 mein
  sort 10): 7 Energy, 8 Current Electricity, 9 Basic Electronics, 10 Science and Technology, 11 Space and Nuclear
  Programme of Pakistan (Urdu naam bhi). Chapter 7-8 free; quarter = 7-8, half = 7-9, full = 7-11.
  Chapter 9 aur 11 ke naam PDF mein nahi thay — web search se liye, model paper ke sawal in se milte hain (book se confirm karna).
- **90 sawal, PaperSetter.pk ke apne likhe** (har chapter 10 MCQ + 5 short + 3 long, English + Urdu). PECTAA model
  paper se koi sawal copy nahi. Nikale topics (7.3 Interconversion of Energy, 7.8 Degradation of Environment,
  8.11 Dangers of Electricity, 10.9 EEG) par sawal nahi banaye.
- 6 patterns + 10 ready tests (5 chapter, 2 two-chapter 7-8 free + 9-10, quarter free, half, full Pro).
- **Smart Syllabus 2027** (5 rows, koi chapter poora nahi nikla) + **official pairing 2027**: 75 marks, 2:30 ghante —
  MCQ 15 (har chapter 3), short 3 × (9 mein se 6, har 2 marks): Q-2 ch 7 + 11, Q-3 ch 8, Q-4 ch 9 + 10;
  detailed Q-5 to Q-9 (har chapter 1), 5 mein se 3 × 8.
- Code: GS icon pehle se slug par (General Science 9 wala); footer / institute / pairing intro counts 38 subjects ·
  476 chapters · 4,800+ MCQs. CSS nahi badla. `general-science` slug ab Class 9 aur 10 dono mein (unique class + slug).
- **Had:** sawal kam hain (90); asal book se milana aur Urdu spot-review pending.
- Generator: `scratchpad/tools/gen_gsci10.py` + `scratchpad/gsci10/data.py` (session scratchpad; SQL file asal source).
- **Umer ke steps:** phpMyAdmin mein `database/update-general-science-10.sql` import (local ho chuki; live par
  `update-smart-syllabus-2027.sql` ke baad) → Ctrl+F5 → Class 10 > General Science > Chapter 7 test (Urdu medium);
  Make Test > Class 10 General Science; Pairing Scheme > Class 10 General Science.

## General Science 9 (naya subject) — verified 20 Dec (automated 19/19: Pro + free, 1280 + 390 dark, Urdu paper)
- **Kyun:** PECTAA notification 14.11.2026 (No. 1255) mein General Science 9 ka Smart Syllabus + pairing hai; site par
  subject hi nahi tha (Stage 7 TO DO).
- **Subject + 6 chapters** (purani Punjab book; Class 9 mein sort 10): 1 Introduction and Role of Science, 2 Our Life
  and Chemistry, 3 Biochemistry and Biotechnology, 4 Human Health, 5 Diseases – Causes and Prevention, 6 Environment
  and Natural Resources (Urdu naam bhi). Chapter 1-2 free; quarter = 1-2, half = 1-3, full = 1-6.
- **108 sawal, PaperSetter.pk ke apne likhe** (har chapter 10 MCQ + 5 short + 3 long, English + Urdu). PECTAA model
  paper se koi sawal copy nahi. Smart Syllabus 2027 ke nikale topics (1.5, 3.2 Enzyme, 4.2 Balanced Diet, Whooping
  Cough/Diphtheria, 5.4 Mental Diseases, 6.3, 6.7) par jaan boojh kar sawal nahi banaye.
- 6 patterns + 12 ready tests (6 chapter, 3 two-chapter, quarter, half, full) — baqi subjects jaise.
- **Smart Syllabus 2027** (7 rows, koi chapter poora nahi nikla) + **official pairing 2027**: 50 marks, 2 ghante —
  MCQ 12 (har chapter 2), short 4/6 + 4/6 (har 3 marks), detailed 2/3 (4 + 3).
- Code: GS icon (`class.php`, `subject.php`, `pairing-scheme.php`, `past-papers.php`); footer / institute /
  pairing intro mein counts 37 subjects · 471 chapters · 4,750+ MCQs. CSS nahi badla (sw version wahi).
- **Had:** sawal abhi kam hain (108); asal book se milana aur mazeed sawal admin se add karna behtar hoga.
  Urdu text ka insaan wala spot-review pending.
- Generator: `scratchpad/tools/gen_gsci9.py` + `scratchpad/gsci9/data.py` (session scratchpad; SQL file asal source).
- **Umer ke steps:** phpMyAdmin mein `database/update-general-science-9.sql` import (local ho chuki; live par
  `update-smart-syllabus-2027.sql` ke baad) → Ctrl+F5 → Class 9 > General Science > Chapter 1 test (Urdu medium);
  Make Test > General Science; Pairing Scheme > Class 9 General Science.

## 1st Year Islamiyat pairing 2027 — verified 20 Dec (automated 9/9: Pro, 1280 + 390 dark)
- **Source:** PECTAA notification 06.11.2026 (No. 1239, Annex-A), Grade-11: 50 marks, 2 ghante — MCQ 10, mukhtasar
  10 + 10, ahadith tarjuma 4, tafseeli 16 (5 rows, jor 50).
- PDF ki scheme book ke 7 abwab ke hisaab se; site par 27 asbaq. Mapping model paper ke MCQs aur nikale asbaq se mila
  kar: baab 1 = 1-2, baab 2 = 3-11, baab 3 = 12-15, baab 4 = 16-18, baab 5 = 19-21, baab 6 = 22-24, baab 7 = 25-27.
  Chapter chips mein poore nikale asbaq 18, 20, 26 nahi. Mapping pairing note aur Syllabus box ke note mein likhi hai.
- Syllabus box ka purana note ("site par abhi estimated") isi SQL ke UPDATE se badla (sirf purane text par chalta hai).
- Ahadith tarjuma (4) short/long fields mein nahi — admin editor mein "calculated total" warning aa sakti hai, data theek.
- Generator: `scratchpad/tools/gen_isl11.py` (session scratchpad; SQL file hi asal source hai).
- **Umer ke steps:** phpMyAdmin mein `database/update-pairing-islamiyat11-2027.sql` import (local ho chuki; live par
  `update-smart-syllabus-2027-class11.sql` ke baad) → Ctrl+F5 → Pairing Scheme > 1st Year Islamiyat; Syllabus >
  1st Year Islamiyat.

## Class 9 Smart Syllabus 2027 + pairing schemes (7 subjects) — verified 20 Dec (automated 35/35: Pro, 1280 + 390 dark; regression cs9 25/25, sm12 29/29)
- **Source:** PECTAA notification 06.11.2026 (No. 1238, Annex-A), Grade-9, session 2026-27, Exam 2027.
  Computer 9 pehle se (`update-cs9-new-book-2027.sql`) — is file ne use nahi chheda.
- **Smart Syllabus (72 rows):** English units 5, 8, 10 poore; Urdu asbaq 9, 11, 15, 17 poore; Maths unit 8 (Logic)
  poora + 12 units ke topics; Chemistry ch 12, 13 poore + 11 ke topics; Biology ch 11 (Biostatistics) poora + 10 ke
  topics; Physics 9 chapters ke topics; Islamiyat baab 7 poora + baab 1 (ahadith 3, 6, 7, 12, 14), 4, 5, 6 ke asbaq /
  shakhsiyat. Tarjuma-tul-Quran ka smart syllabus PECTAA ne nahi diya (koi box nahi).
- **Official pairing 2027 (7 subjects, 51 rows, har scheme ka jor = total):** English 75, Urdu 75, Maths 75,
  Physics 60, Chemistry 60, Biology 60, Islamiyat 100 (site ke 7 abwab = PDF ke 7 abwab, isliye Islamiyat bhi dali).
- Islamiyat mein ahadith tarjuma (10) + shakhsiyat (10) short/long fields mein nahi aate — admin editor mein dobara
  save par "calculated total" warning aa sakti hai, data theek hai (Urdu/English insha wale sawal bhi aise hi).
- Generator: `scratchpad/tools/gen_smart9.py` + `scratchpad/g9/d_*.py` (session scratchpad; SQL file hi asal source).
- **Umer ke steps:** phpMyAdmin mein `database/update-smart-syllabus-2027-class9.sql` import (local ho chuki;
  live par `update-smart-syllabus-2027.sql` ke baad) → Ctrl+F5 → Syllabus > Class 9 Physics/English/Islamiyat;
  Make Test > Class 9 Urdu > "Smart Syllabus 2027"; Pairing Scheme > Class 9 Islamiyat/Urdu.

## 2nd Year Smart Syllabus 2027 + pairing schemes — verified 20 Dec (automated 29/29: Pro, 1280 + 390 dark)
- **Source:** PECTAA notification 14.11.2026 (No. 1258, Annex-A), Grade-12, session 2026-27, Exam 2027.
- **Book vs site chapters:** naye book mein Physics 13-21, Chemistry 17-33, Biology 13-25; site par 1 se shuru
  (Physics/Biology = book − 12, Chemistry = book − 16). SQL mein site ke numbers; detail text mein "Book ch N".
- **Smart Syllabus (88 rows):** English units 2, 3, 6, 8, 12 poore; Urdu asbaq 7, 9, 10, 11, 16, 22 poore; Pak Studies
  baab 3, 4 poore; Biology ch 10 (book 22, Biostatistics) poora + baqi ke topics; Computer unit 5 poora + 8 units ke
  topics; Physics 9, Maths 11, Chemistry 17 chapters ke topics. Tarjuma-tul-Quran ka smart syllabus nahi.
- **Official pairing 2027 (8 subjects, 50 rows, har scheme ka jor = total):** English 100, Urdu 100, Maths 100,
  Physics 85, Chemistry 85, Biology 85, Computer 75, Pak Studies 50.
- Generator: `scratchpad/tools/gen_smart12.py` (session scratchpad; SQL file hi asal source hai).
- **Umer ke steps:** phpMyAdmin mein `database/update-smart-syllabus-2027-class12.sql` import (local ho chuki;
  live par `update-smart-syllabus-2027.sql` ke baad) → Ctrl+F5 → Syllabus > 2nd Year Chemistry/Physics;
  Make Test > 2nd Year English > "Smart Syllabus 2027"; Pairing Scheme > 2nd Year Chemistry/Pak Studies.

## 1st Year Smart Syllabus 2027 + pairing schemes — verified 20 Dec (automated 29/29: Pro, 1280 + 390 dark; regression smart 48/48, cs9 25/25)
- **Source:** PECTAA notification 06.11.2026 (No. 1239, Annex-A), Grade-11, session 2026-27, Exam 2027.
  Site ke 1st Year chapter numbers book se milte hain (koi chapter badalna nahi pada).
- **Smart Syllabus (86 rows):** Urdu asbaq 7, 12, 17, 18 poore; English units 4, 7, 9, 12 poore; Maths unit 8
  poora + 11 units ke topics (5, 9 poore exam mein); Physics 12 chapters ke topics; Chemistry ch 15, 16 poore +
  14 ke topics; Biology ch 7 poora + 11 ke topics; Computer 7 units ke topics (4, 8 poore exam mein);
  Islamiyat site ke asbaq 18, 20, 26 poore + 24 (Sufiya) ka hissa + ahadith 3, 5, 8, 12 note.
  Tarjuma-tul-Quran notification mein nahi (koi box nahi).
- **Official pairing 2027 (7 subjects, 48 rows, har scheme ka jor = total):** Urdu 100, English 100, Maths 100,
  Physics 85, Chemistry 85, Biology 85, Computer 75. Islamiyat ki scheme baad mein alag SQL se dali (upar
  "1st Year Islamiyat pairing").
- English unit 9 "To Peace (Poem)" → "Freedom (Poem)", unit 12 "Artificial Intelligence" → "The Impact of AI on
  Society, Human Relationships, and Ethics" (naye book ke naam; dono exam mein nahi).
- Urdu/English mein insha/translation wale sawal sirf rows mein hain (short/long fields mein nahi) — admin editor
  mein dobara save par "calculated total" warning aa sakti hai, data theek hai.
- Generator: `scratchpad/tools/gen_smart11.py` (session scratchpad; SQL file hi asal source hai).
- **Umer ke steps:** phpMyAdmin mein `database/update-smart-syllabus-2027-class11.sql` import (local ho chuki;
  live par `update-smart-syllabus-2027.sql` ke baad) → Ctrl+F5 → Syllabus > 1st Year Chemistry/English;
  Make Test > 1st Year English > "Smart Syllabus 2027"; Pairing Scheme > 1st Year Urdu/Physics.

## Class 9 Computer naya book (9 units) + Smart Syllabus 2027 — verified 20 Dec (automated 25/25: Pro, 1280 + 390 dark; regression smart 48/48, pe 50/50)
- **Source:** PECTAA notification 14.11.2026 (No. 1255, Annex-A) — Class 9 ke 3 subjects ka Smart Syllabus,
  pairing aur model paper: Computer Science & Entrepreneurship, General Science, Masihi Taleem.
  Tarjuma-tul-Quran aur Ethics (9th) mein kuch nahi nikala.
- **Masla tha:** site par 9th Computer ke 12 chapters (purani list) thay; naya book (2026-27) 9 units ka hai aur
  PECTAA ki pairing unhi units par hai. Unit titles PECTAA PDF (units 1, 2, 4, 5, 8) aur model paper se,
  baqi (3, 6, 7, 9) ek notes site se mila kar (titles purane chapters jaise hi).
- **Ab (SQL `update-cs9-new-book-2027.sql`):** 9 units — 1 Introduction to Computational Systems,
  2 System Design and Troubleshooting, 3 Computer Networks, 4 Computational Thinking, 5 Web Development,
  6 Data Science, 7 Emerging Technologies, 8 Ethical/Social/Legal, 9 Entrepreneurship.
  - Purane ch1 + ch2 (Number Systems) + ch5 (Software System) ke sawal → Unit 1; ch3 (Logic Design) + ch4
    → Unit 2; ch6-12 → Units 3-9. **Koi sawal delete nahi** (216 ke 216), chapter ids wahi (purane papers theek).
    Software System ko Unit 1 mein rakhna andaza hai (book ki table of contents se confirm karna).
  - Free: Unit 1-2; quarter = Unit 1-2, half = 1-5, full = 1-9 (Physics 9 jaisa).
  - Ready tests: Chapter 1-9 tests naye units par; Chapter 10-12 aur two-chapter (9-10, 11-12) tests delete.
    Jo saved paper delete hue test ka ho woh bhi khulta hai (title "Ready Test").
  - Smart Syllabus 2027: Unit 2 poora nahi; Units 1, 4, 5, 8 ke topics (page numbers ke saath).
    Note: Unit 1 mein purane Number Systems ke sample sawal hain (ye topic exam mein nahi) — Paper edit se badlo.
  - Official pairing 2027: 50 marks (MCQ 10 + short 3×(6 mein se 4) + long 3 mein se 2 × 8).
  - Dobara import safe; purani seed file (`update-2026-12-12.sql`) dobara chal jaye to ye file phir chalao.
- Footer + Institute page: "468 chapters" → "465 chapters".
- **Umer ke steps:** phpMyAdmin mein `database/update-cs9-new-book-2027.sql` import (local ho chuki; live par
  `update-smart-syllabus-2027.sql` ke baad) → Ctrl+F5 → Syllabus > Class 9 Computer (9 units + smart box);
  Make Test > Class 9 Computer > "Smart Syllabus 2027"; Pairing Scheme > Class 9 Computer.

## Smart Syllabus 2027 + 10th pairing schemes — verified 20 Dec (automated 48/48: Pro, 1280 + 390 dark; regression pe 50/50, 6.10 27/27 v62, rn 22/22, 6.11 13/13, 6.7 26/26; paper look `bp.mjs` bilkul wahi)
- **Source:** PECTAA notification 20.11.2026 (Annex-A) — Revised Smart Syllabus (ALP), pairing schemes aur model
  papers, Grade-10, session 2026-27, BISE Annual Exam 2027 (Umer ne link diya; PDF 79 pages, Urdu aur Pak Studies
  ke pages scan thay, dekh kar likhe). Model papers ke sawal copy **nahi** kiye — sirf syllabus aur pattern.
- **Nayi table `smart_syllabus`** (subject + session_year; `chapter_id` + `whole_chapter` + `detail`, ya
  `chapter_id` NULL = note). 10th ke 9 subjects, 78 rows: English units 4, 7, 10 poore; Urdu asbaq 5, 10, 11, 12, 16, 20
  poore; Pak Studies bab 4, 7 poore; Computer unit 2 poora + units 1, 5, 6, 8 ke topics; Maths, Physics, Chemistry,
  Biology ke har chapter ke topics/exercise sawal (page numbers ke saath); Tarjuma-tul-Quran "kuch nahi nikala" note.
  Session year pairing wala hi (`pro_valid_until` → 2027); agle saal naya data, purana khud lagna band.
- **Kahan dikhta hai** (`includes/smart-syllabus.php`, `includes/paper.php` se load):
  - **Syllabus page:** "Smart Syllabus 2027 (ALP)" box (`#smart`): note, poore nikale chapter, topic table
    (phone par block layout), "Smart syllabus se test banao" + "Pairing scheme 2027"; chapter tables mein badges.
  - **Make Test:** naya button "Smart Syllabus 2027" — saare khule chapter tick, poore nikale untick; nikala hua chapter
    khud tick karo to smart band (teacher ki marzi). Server bhi smart=1 par nikale chapter hatata hai (warning ke saath).
  - **MCQ Bank (multi):** "Smart Syllabus 2027 ke chapters tick karo" button, wahi server check; single list mein label.
  - **Ready Test:** jis test mein nikala hua chapter ho, sidebar mein "Sirf smart syllabus" switch (20 Dec se default
    on; band = `&smart=0`, medium/answer key links mein rehta hai); test ke saare chapter nikle hon to alert, switch nahi. Ready Tests list par
    aise tests par "Smart 2027 mein nahi" badge.
  - Smart se bane paper par line **"Smart Syllabus 2027"** (ready test: "Full book test · Smart Syllabus 2027"),
    `pattern_json.smart = 2027`; paper edit page par bhi.
  - **Had:** topic-level exclusion sirf dikhti hai — question bank ke sawal topic se tagged nahi, is liye Physics/Chem/
    Bio/Maths/CS ke nikale topics ke sawal paper mein aa sakte hain (Syllabus page par saaf likha; Paper edit se badlo).
    Asal question bank aane par sawalon ko topic se jorna agla kaam ho sakta hai.
- **10th ki official pairing schemes** (`pairing_schemes` + rows, session 2027): English, Urdu, Maths (75), Physics,
  Chemistry, Biology (60), Computer (50), Pak Studies (100) — 8 subjects, 50 rows, har scheme ke rows ka jor = total.
  Pairing page par ab "Admin scheme 2027" (estimated nahi). Physics/Chemistry ke chapter numbers site ke (book 10-21 /
  14-26), note mein likha. Tarjuma-tul-Quran ki scheme notification mein nahi (estimated hi). English/Urdu mein
  composition wale sawal rows mein hain; admin editor mein dobara save karo to "calculated total" warning aa sakti hai
  (short/long fields mein fit nahi hote) — data theek hai.
- INSERT IGNORE: admin ne kisi subject ki 2027 scheme pehle se dali ho to SQL use nahi chhedti.
- Saath mein: pairing printable sheet ka free logo "TS" → "PS" (rename mein reh gaya tha).
- **Umer ke steps:** phpMyAdmin mein `database/update-smart-syllabus-2027.sql` import (local ho chuki; live par
  karni hai) → Ctrl+F5 → Syllabus > Class 10 English/Physics; Make Test > Class 10 English > "Smart Syllabus 2027" >
  Generate; Ready Tests > English full book > switch; Pairing Scheme > Class 10 Physics.

## Paper edit mode (waqax gap 4.7) — verified 20 Dec (automated 50/50: free, Pro, 2 guests, 1280 + 390 touch, dark, print, Word)
- Naya page **`paper-edit.php?code=`** + `assets/js/paper-edit.js`. Ready test, apna test (make-test), MCQ bank ke
  paper ke upar patti "Koi sawal badalna hai? ✎ Paper edit karo"; dashboard par har paper ka "Kholo / edit".
- Paper par kisi sawal par tap/click (keyboard: Tab + Enter) → popup (phone par bottom sheet, swipe/Back se band):
  **Doosra sawal chuno** (chapter chuno → us chapter ke sawal ki list, paper wale nahi dikhte), **Random badlo**
  (isi chapter ka koi aur), **Text edit karo** (English/Urdu, sirf is paper mein — question bank nahi badalta),
  **Hatao**. Sidebar mein **"Asal paper wapas"** (saare edits khatam). Har action ke baad sirf paper badalta hai,
  scroll wahi; badla sawal hara chamakta hai, toast aata hai.
- **Server checks** (`paper-edit.php` POST, JSON): paper ka malik (account; guest ka paper sirf usi browser
  session mein; admin sab), CSRF, sawal paper mein ho, naya sawal **same subject + same type + khula chapter**
  (free user ko Pro chapter ki list/sawal 403 — Pro sawal browser ko nahi jate), paper mein pehle se na ho,
  kam se kam 1 sawal rahe, text 2000 harf tak.
- Ready test ka paper edit ho to us session ka ready-test code chhor diya jata hai — ready-test page agli dafa naya
  record banata hai, taake wahan ka Word button asal (be-edit) paper de.
- Data: naya column nahi. `generated_papers.question_ids_json` badalta hai; `pattern_json` mein `text_edits` aur
  `original_ids`. Print/PDF aur **Word** (download-word.php) dono mein edited paper (docx mein edited text test hua).
- `render_paper()` sirf edit page par sawalon par `data-qid` lagata hai; baqi pages ka HTML wahi. Paper ki shakal
  (`bp.mjs` screen + print, saare heading styles, paper height 1992) **bilkul wahi**. Edit ki outline/rang sirf
  `@media screen`; print mein patti/popup/toast chhupe.
- Regression: 6.2 30/30, 6.5 31/31, 6.7 26/26, 6.8 17/17, 6.10 27/27 (v61), 6.11 13/13.
- **20 Dec faisla ho gaya:** edit Pro ke liye; free account / guest ko har paper ke 2 sawal (setting
  `paper_edit_free_limit`) — upar "Smart default + paper edit had" section.
- Abhi nahi: MCQ options edit, naya sawal add karna, sawal upar/neeche karna, marks badalna.

## Naam PaperSetter.pk (IP-0.4 + IP-3.3) — verified 20 Dec (automated 22/22, 390 + 1280, light + dark, print)
- Umer ne naam **PaperSetter.pk** rakha. Badla: header brand (`PaperSetter` + halka `.pk`, mark **PS**;
  purana "2027" badge hata diya), `<title>` suffix "— PaperSetter.pk", meta description, footer plaque +
  copyright, install popup ("PaperSetter app install karein"), admin mark PS, manifest (name PaperSetter.pk,
  short_name PaperSetter), iPhone app title PaperSetter, app icon "PS" (`icon.php`), paper title bar ki right
  label + free sample footer (`includes/paper.php`), pairing sheet mark/watermark, offline page title,
  forgot-password email subject fallback, `config.example.php` app_name. "Punjab Board Test Series" sub-line
  aur "test series" (cheez ka naam) wahi rakhe.
- Andar ke naam (cache `test-series-*`, `ts-theme` key, `sess` prefix) **jaan-boojh kar nahi badle** — users ko
  nazar nahi aate aur badalne se saved offline pages/theme mit jate.
- Test: brand ek line, phone par Menu button se nahi takrata, overflow 0, page/title/footer mein purana naam
  nahi, paper label (138px) screen + print mein box ke andar, pairing, manifest, icon PNG, admin mark, 0 JS errors.
- **Umer:** local aur live `config.php` mein `'app_name' => 'PaperSetter.pk'` khud likho (config GitHub par nahi
  jata; forgot-password email ka subject isi se banta hai). Phone par purani install wali app ka naam/icon
  dobara install karne par badlega.

## Lighthouse mobile (IP-6.11) — verified 20 Dec (Lighthouse 13.9.1, mobile, 21 pages, localhost XAMPP)
- **Pehle:** Performance 95–100, Best Practices 100, SEO 100, lekin **Accessibility 85–100**
  (make-test, schedule 85; register, pairing 86), bundles CLS 0.117.
- **Ab:** 21 pages (public + login, register, ready-test, past-paper-view, dashboard login ke saath):
  **Accessibility 100, Best Practices 100, SEO 100 har page**; Performance 98–100 (bundles 93–99 —
  kabhi kabhi font der se aaye to CLS 0.117; 3 mein se 3 dobara runs 0).
- Kya theek hua:
  - 67 form labels ab apne field se jude (`for`/`id`, label dabao to field active) — login, register,
    forgot/reset password, institute, schedule, make-test, mcq-bank, past-papers, ready-tests, syllabus,
    pairing, checkout, referral, support. Naye id `f-<name>`.
  - Headings ka darja: footer "Quick links" h4→h2 (`.foot-h`), subject/class cards aur subject panels
    h3→h2 (`.h3` class, look wahi), paper "Part I/II" h3→h2 (`.paper h2.bp-part`; screen + print ki
    computed style aur paper height bilkul wahi — naapa).
  - Rang contrast: Go Pro amber button `#C2410C` (hover `#9A3412`), Maths/half-book/UPaisa/Word tiles
    `#C2410C`, Biology/Easypaisa tiles `#15803D`, class card orange `#C2410C`, pairing 11/12 rang, plans
    table "haan" aur status pill `--green-ink` (#15803D, dark #4ADE80), bundles `.fine` text, plans par
    "shamil nahi" row ab dhundli nahi (sirf icon grey). Paragraph ke andar text link underline.
  - Plans bundle buttons ka `aria-label` hataya (dikhne wala text hi naam).
  - Speed: Mona Sans font `preload` (layout shift kam); `nav.js` load par `scrollY` nahi padhta (forced
    reflow ~100ms bacha, performance 98 → 100); fonts par 1 saal cache (`.htaccess`, `immutable`);
    `.htaccess` mein gzip (mod_deflate) — **XAMPP mein mod_deflate band hai, live hosting par chalega,
    wahan test nahi hua**.
- Live server ke numbers alag honge (asli network/server). Live par dobara Lighthouse chalana (IP-4.x).
- Baqi tajaweez (abhi nahi ki): ek hi bari CSS (151KB, ~135KB har page par unused) aur render-blocking —
  critical CSS alag karna bara kaam hai; HTML `no-store` ki wajah se back-forward cache nahi (login
  safety ke liye theek).
- Files: 15 form pages (labels), `class.php`, `subject.php`, `plans.php`, `ready-tests.php`,
  `includes/footer.php`, `includes/header.php`, `includes/paper.php`, `assets/css/style.css`,
  `assets/js/nav.js`, `.htaccess`, `sw.js` v59. **Koi SQL nahi.** Back par scroll (bina reload + reload),
  labels, headings test 13/13; IP-6.2 (30/30), 6.5 (31/31) dobara pass.
- **Umer ke steps:** login page par "Email" likhe hue lafz par tap → cursor email box mein; Go Pro button
  ab thora gehra orange; class page par Maths/Biology tiles gehre; paper print/PDF pehle jaisa.

## Offline pages (IP-6.10) — verified 19 Dec (automated 27/27: guest, offline, login, logout, 390 + 1280)
- Internet band ho to pehle khule **public** pages phone mein se khulte hain (poora reload aur bina-reload
  navigation dono). Na khula page → `offline.html`, jis par ab "Ye pages offline khul sakte hain" ki
  list (naye pehle, max 12) aur site ke rang (dark mode bhi). Neeche patti: "Offline — sirf pehle khule
  pages" (phone par baayen, support button aur tab bar se door), internet aate hi hat jati hai.
- **Faisla server karta hai, browser nahi:** `includes/header.php` sirf tab `X-TS-Offline: public` header
  bhejta hai jab koi login NA ho, GET ho, flash message na ho, aur page in 15 mein ho: index, class,
  subject, ready-tests, syllabus, policy, schedule, e-sheet, bundles, institute, make-test, mcq-bank,
  past-papers, pairing-scheme, plans. `sw.js` sirf isi header wale jawab ko `test-series-pages` cache
  mein rakhta hai (max 40, purane pehle hatte; SW version badalne par nahi mitta).
- **Kabhi save nahi:** login ke baad koi page (dashboard, naam/Pro wala HTML), admin, paper pages
  (ready-test, past-paper-view, download/print), login/register/checkout, redirect.
- **Logout par saaf:** SW `logout.php` ki POST dekh kar cache mitata hai, aur `logout.php` ek 5 min ki
  `ts_clear_pages` cookie lagata hai jise `pwa.js` dekh kar mitata hai (dono mein se ek kaafi).
- Fix (purana masla): SW install ab `cache:'reload'` se files laata hai. Pehle version barhane ke baad
  bhi browser ke HTTP cache ki purani CSS/JS precache ho sakti thi.
- `offline.html` ab sirf sach mein internet aane par reload karta hai (jhoota `online` event saved
  page ki navigation kaat deta tha — test mein pakda).
- Files: `includes/header.php`, `logout.php`, `sw.js` v57, `offline.html`, `assets/js/pwa.js`,
  `assets/css/style.css`. **Koi SQL nahi.** IP-6.2 (30/30), 6.5 (31/31), 6.7 (26/26), 6.9 (27/27) dobara pass.
- **Umer ke steps:** logout ho kar 3–4 pages kholo (Home, koi subject, Syllabus, Pricing) → phone par
  airplane mode → wahi pages khulein, neeche "Offline" patti; koi naya page → "Internet nahi hai" +
  saved pages list. Login ho kar Dashboard kholo → airplane mode → Dashboard **na** khule (offline page).
  Internet on → patti hat jaye.

## Install shortcuts (IP-6.9) — verified 19 Dec (automated 27/27, Edge manifest + installability)
- Install ki hui app ke icon ko dabaye rakho to 4 shortcuts: **Apna test** (make-test.php),
  **Classes** (index.php#choose-class), **Past papers**, **Dashboard** (login na ho to login page).
  Har shortcut ka apna 96px icon `assets/icons/icon.php?size=96&g=make|classes|past|dash` (GD se,
  repo mein PNG file nahi; ghalat `g` par normal "TS" icon).
- Manifest: `id "."` (purani install wahi app rehti hai), `display standalone` + `display_override`,
  `launch_handler navigate-existing` (shortcut nayi window ki jagah khuli app mein), `categories
  education`, `theme_color #FFFFFF`. Edge: manifest errors 0, installability errors 0.
- App ki status bar ab header ke rang ki: light `#FFFFFF`, dark `#0E1E38` (`<meta id="theme-color-meta">`,
  dark button aur reload dono par badalta, bina-reload navigation mein bhi sahi).
- iPhone: `apple-mobile-web-app-status-bar-style` `black-translucent` → `default`. Pehle install ki
  hui iPhone app mein header status bar (time/battery) ke neeche chhup sakta tha, kyunki page mein
  safe-area padding nahi. **Asli iPhone par test nahi hua** (IP-6.12 mein Umer).
- Tab bar, paper bar, logo, menu button par lamba dabane se text select / copy menu nahi aata;
  page ka content pehle ki tarah select hota hai.
- Screenshots (install sheet ki tasveerein) nahi daali: repo mein binary image na rakhne ka rule.
- Files: `manifest.webmanifest`, `assets/icons/icon.php`, `includes/header.php`, `assets/css/style.css`,
  `sw.js` v54. **Koi SQL nahi.** IP-6.2 (30/30) aur IP-6.8 (17/17) dobara pass. Purana `tabbar` test
  ready-test par tab bar dhoondta hai jo IP-6.7 se wahan jaan-boojh kar chhupa hai (purana test, bug nahi).
- **Umer ke steps:** Android Chrome par site kholo → menu → *Install app* (pehle se installed ho to
  ek dafa hata kar dobara) → home screen icon ko dabaye rakho → 4 shortcuts dikhein, har ek sahi page
  khole; app mein upar browser bar na ho, status bar safed (dark mode mein gehri neeli).

## Press effect (IP-6.8) — verified 19 Dec (automated 17/17, touch 390 + mouse 1280 + reduced motion)
- Har link, button, label (switch/toggle), card par dabte hi asar: chhota button/card `scale .96`,
  bada card `.985`, text link halka (opacity .6); buttons thore gehre. Touch par ~35–50ms mein (scroll
  shuru ho to kuch nahi dabta), tez tap par bhi kam az kam ~90ms dikhta hai; mouse par foran.
- Browser ka grey/blue tap dabba band (`-webkit-tap-highlight-color`), double-tap zoom ki der band
  (`touch-action: manipulation`). Disabled button aur text field ke label par asar nahi. Sheet
  kheenchte waqt andar ka button daba hua nahi rehta. Reduced motion: scale nahi, sirf gehra rang.
- Pata chala: touchstart ke baad Chrome ~100ms tak `setTimeout` rok deta hai (test mein naapa), is liye
  intezar `requestAnimationFrame` se — warna asar ~120ms par aata.
- Files: `assets/js/sheet.js` (`data-pressed`), `assets/css/style.css`, `sw.js` v53, `DESIGN.md`.
  **Koi SQL nahi.** IP-6.2/6.4/6.7 tests dobara pass.
- **Umer ke steps:** phone par cards, buttons, tab bar dabao — ungli rakhte hi halka sa dabna dikhe;
  scroll karte hue cards na dabein.

## Phone paper bar (IP-6.7) — verified 19 Dec (automated 26/26 + footer check, 390 + 1280 + print, free + Pro)
- Phone (≤760px) par paper pages (ready test, Apna test paper, MCQ bank paper, past paper view) par
  neeche **PDF · Word · Options** bar; wahan app tab bar chhup jata hai. Desktop bilkul waisa.
- PDF/Word bar ke button page ke asal button dabate hain (`data-pb-pdf` / `data-pb-word`): ready/apna/
  MCQ = print dialog; past paper = colour/B&W popup; Word free = Go Pro popup, Pro = download form —
  Pro check, CSRF, limits sab wahi server-side. Jo button page par na ho woh bar se bhi chhup jata hai.
- Options = sidebar/toolbar hi phone par bottom sheet (medium, answer key, paper code, WhatsApp);
  Done / backdrop / swipe down / Back / Escape se band. Sheet se medium badlo to Back ek hi dafa;
  ready test ka Answer key switch sheet entry ko replace karta hai.
- Files: `includes/paper.php` (`paper_action_bar()`, `paper_opts_start/head()`, Word par `data-pb-word`),
  `ready-test.php`, `make-test.php`, `mcq-bank.php`, `past-paper-view.php`, `assets/js/sheet.js`
  (bar + Options; swipe ab sheet ki shakal dekh kar), `assets/css/style.css`, `sw.js` v52, `DESIGN.md`.
  **Koi SQL nahi.** Print paper style nahi chheda (bar/options print mein hidden).
- Test: 4 pages par bar + tab bar chhupa; PDF; Word free/Pro (dono ready test + past paper); Options
  sheet Done/Back/swipe; sheet mein medium + answer key; paper code switch sheet se; make-test bina
  paper par bar nahi; footer bar ke upar; 1280 sidebar 300px waisa; print hidden; 0 JS errors.
  IP-6.4/6.5 tests dobara pass.
- **Umer ke steps:** phone par koi ready test kholo → neeche PDF/Word/Options; Options mein medium
  badlo; Apna test bana kar bhi dekho.

## Aage/peeche slide (IP-6.6) — verified 19 Dec (automated 16/16, 390 + 1280 + reduced motion)
- Bina refresh navigation mein rukh ke hisaab se slide: link dabao = naya page daayen se aata hai,
  purana baayen khiskta hai; Back = ulta (baayen se); Forward = daayen se. Phone par 48px, desktop
  par halka 20px, saath fade. Neeche ka tab bar aur filter/subject badalna = pehle wala fade (wahi jagah).
- Rukh history entry ke waqt ke nishan (`i`) se: page reload ke baad bhi Back sahi taraf. Popup ka Back
  (IP-6.5) page animation nahi chalata. View Transitions na hon (purane browsers) to purana fade-up;
  reduced motion par koi animation nahi.
- Files: `assets/js/nav.js`, `assets/css/style.css`, `sw.js` v51, `DESIGN.md`. **Koi SQL nahi.**
- **Umer ke steps:** phone par Home → class → subject (daayen se aaye), phir Back (baayen se aaye);
  neeche tab bar dabao (sirf fade).

## Back button pehle popup band (IP-6.5) — verified 19 Dec (automated 31/31, 390 + 1280)
- Popup ya phone menu khula ho to Back (Android button / browser Back) page nahi chhorta: pehle
  pichla step (Plans checkout, Past Papers, Pairing ke steps), phir popup band, phir agla Back pichla page.
  Saare 5 popups + phone "Menu". Desktop par bhi.
- X / swipe / Escape / Menu button se band karo to faltu history entry khud hat jati hai (ek Back =
  pichla page). Forward se band popup dobara nahi khulta. Popup/menu ke andar link se naya page
  khule (bina refresh ya poora reload) to Back seedha popup wale page par (do dafa nahi).
- Kaam `assets/js/sheet.js` mein (popup khulte hi usi URL ki `{tsSheet:1}` history entry);
  `assets/js/nav.js` popstate pehle `TSSheet.onPop()` poochta hai, aur sheet entry ko replace karta hai.
  Page scripts nahi badlin. Files: `sheet.js`, `nav.js`, `sw.js` v50, `DESIGN.md`. **Koi SQL nahi.**
- Test: past papers step 2 → Back step 1 → Back band → Back index; X/Escape ke baad ek Back = index;
  Forward; board link → paper → Back past papers (popup band) → Back index; past paper download;
  plans go=pro step 2 → 1 → band → index; pairing (step 3 se band) + download; menu Back, menu link
  (bina refresh + support poora reload) ke baad ek Back; 1280; 0 JS errors. IP-6.2/6.4 tests dobara pass.
- **Umer ke steps:** Android phone par Past Papers > class > subject → phone ka Back dabao: pehle
  step wapas, phir popup band, phir pichla page. Menu khol kar Back bhi.

## Popups bottom sheet (IP-6.4) — verified 19 Dec (automated 37/37, touch emulation 390 + desktop 1280)
- Phone (≤640px) par saare 5 popups neeche se slide hote hain, grab handle ke saath: plans Go Pro,
  past papers (class/subject), pairing scheme (class), pairing download, past paper download.
  Desktop par center popup hi (fade + card up).
- **Swipe down = band:** sheet ungli ke saath neeche aati hai, peeche ka andhera halka hota hai; 30%
  (max 140px) se zyada ya tez flick par band, kam par wapas. Sheet andar scroll ho chuki ho to beech
  se kheenchna content scroll karta hai (upar handle wali patti se phir bhi band). Band hona page ka
  apna backdrop-click close chalata hai (focus wapas, body scroll khulta) — page scripts nahi badlin.
- Nayi file `assets/js/sheet.js` (footer mein, document par ek listener — bina refresh pages par bhi).
  Reduced motion par animation nahi. Files: `assets/js/sheet.js`, `includes/footer.php`,
  `assets/css/style.css`, `sw.js` v49 (sheet.js precache), `DESIGN.md`. **Koi SQL nahi.**
- Test: har popup sheet (neeche chipki, poori chaurai, radius 22, handle); 60px aahista → wapas; upar
  → kuch nahi; 230px → band + styles saaf; dobara kholo → phir slide-up; tez flick → band; andar
  scroll case; past paper download par form submit nahi hua; 1280 par center + swipe ka asar nahi;
  0 JS errors. Asli phone ki ungli ka ehsaas IP-6.12 mein Umer check karega.
- **Umer ke steps:** phone (ya DevTools 390px + touch) → Plans > Go Pro, Past Papers > class,
  Pairing Scheme > class → sheet ko neeche kheencho.

## Skeleton loading (IP-6.3) — verified 19 Dec (automated 17/17, dheema network 1.2–1.5s, 1280 + 390, light + dark)
- Bina refresh page aane mein 200ms se zyada lagay to purana page hat kar agle page ki shakal ka
  khaaka (shimmer) aata hai: **cards** (home, class, subject, tests, dashboard waghaira), **paper**
  (ready test, past paper view, MCQ bank), **text** (syllabus, policy, schedule, e-sheet). Tez load
  par kuch nahi dikhta (jhapak nahi); dikh jaye to kam az kam 250ms. `main` par `aria-busy`.
- Back par bhi skeleton, phir purani scroll jagah; do links jaldi dabao to aakhri page; redirect
  (guest → login) par skeleton phir normal reload; Back-forward cache se wapas page par skeleton
  atka nahi rehta. Reduced motion par shimmer band, print mein hidden.
- Normal reload wale pages (login, checkout, support) aur POST forms (paper generate, Word) par
  skeleton nahi — wahan browser purana page dikhata rehta hai jab tak naya na aaye.
- Files: `assets/js/nav.js`, `assets/css/style.css`, `sw.js` v48, `DESIGN.md`. **Koi SQL nahi.**
- **Umer ke steps:** Ctrl+F5 → Chrome DevTools > Network > "Slow 4G" → Home se class card,
  MCQ Bank, Syllabus dabao — khaali screen ki jagah khaaka dikhe, phir page.

## Bina refresh baqi pages (IP-6.2) — verified 19 Dec (automated 28/29, 1280 + 390, student + guest)
- `nav.js` ab in pages par bhi bina reload: schedule, e-sheet, bundles, institute, make-test, mcq-bank,
  past-papers, past-paper-view, pairing-scheme, plans, referral, dashboard (pehle 7 pages thay).
- Naye page ke `<main>` ki scripts swap ke baad tarteeb se chalti hain (external `src` pehle load, phir
  inline). Page script ke `document`/`window` listeners yaad rakhe jate hain aur agle swap par hata
  diye jate hain (Escape/keydown double nahi hota). Swap par `body` ka scroll-lock bhi khul jata hai.
  `plans.php` countdown page chhorne par ruk jata hai (`isConnected` check).
- Normal reload hi rehte hain: login, register, forgot, reset, checkout, support (chat polling),
  Word download pages, admin. Har POST form (paper generate, payment) normal submit hota hai.
- Test: 12 pages bina reload; make-test mode buttons + subject badalna (count 162 sawal); MCQ bank mode;
  past papers popup + Escape, 3 visits ke baad bhi keydown listeners 2 hi; past paper view par
  `print-flow.js` load; pairing class card; plans `go=pro` popup khud khula + class tick, Back par scroll
  lock khula; dashboard tabs; Back/Forward; support/checkout/login normal reload; guest dashboard →
  login; 390 tab bar; 0 JS errors, koi 500 nahi. Ek fail test ki apni ghalti (institute heading ka
  lafz), page theek khula. Countdown tick is test mein nahi dekha (abhi offer set nahi).
- Files: `assets/js/nav.js`, `plans.php`, `sw.js` v47, `DESIGN.md`. **Koi SQL nahi.**
- **Umer ke steps:** Ctrl+F5 → footer/tab bar se Make Test, MCQ Bank, Past Papers, Pairing, Plans,
  Dashboard kholo — page safed flash ke baghair badle, aur har page ke buttons/popup kaam karein.

## Phone tab bar (IP-6.1) — verified 19 Dec (automated 21/21 + screenshots, 390/760/761/1280, light + dark)
- Sirf ≤760px par neeche fixed: **Home · Classes · Apna test · Dashboard** (guest par "Log in").
  Classes → `index.php#choose-class`. Active tab server tay karta hai (class/subject/ready tests/paper/
  syllabus/MCQ bank/bundles = Classes; make-test = Apna test; dashboard/login/register = Dashboard);
  `nav.js` bina refresh par tab bar bhi naye page se badalta hai.
- Floating support, install banner aur toast tab bar ke upar; footer ke neeche spacer (kuch nahi
  chhupta); safe-area padding; print mein hidden; admin mein nahi. Files: `includes/footer.php`,
  `assets/js/nav.js`, `assets/css/style.css`, `DESIGN.md`. `sw.js` v46. **Koi SQL nahi.**
- Test: guest/student items, active har page par, Classes tab scroll aur class card/Home tab bina
  reload, 5 pages par footer/support overlap nahi + overflow nahi, print hidden, 761 par nahi / 760
  par haan, dark mein active `#3B9CFF` baqi muted, 0 JS errors. Asal phone par check (IP-6.12) baqi.
- **Umer ke steps:** phone (ya Chrome DevTools 390px) par Ctrl+F5 → neeche 4 tabs, har tab dabao.

## Gap chhote kaam (waqax gap 1.7, 2.11, 4.4, 5.3) — verified 19 Dec (automated 22/22 + print + screenshots)
- **1.7 Subject card test types** (`class.php`): har card par sirf maujood ready test categories +
  MCQ bank ("Chapter · 2 chapters · Quarter · Half · Full book · MCQ bank"). CSS `.subject-types`.
- **2.11 Pairing link** (`subject.php`): tabs mein "Pairing Scheme" aur side panel mein "Pairing
  scheme dekho" → `pairing-scheme.php?class_id=&subject_id=` (scheme na ho to estimated fallback).
- **4.4 Paper code switch:** `paper_code_switch()` / `paper_code_field()` / `paper_code_from_request()`
  (`includes/paper.php`); ready test sidebar, make-test + MCQ bank toolbar, past paper view (MCQ extras).
  JS `paper-fit.js`: `.bp-hide-code` class, localStorage `ts_paper_code`, Word form `show_code`.
  Screen + print + Word (`download-word.php`, `past-paper-word.php`, docx mein Paper Code chhupta)
  teeno. Past paper view par switch page reload nahi karta (baqi controls pehle jaise reload).
- **5.3 Make-test count** (`make-test.php`): Step 1 mein "N chapters · N sawal (MCQ · short · long)".
- Test: class 9 ke 9 cards, 390px overflow nahi, pairing click → page, count DB se match, switch
  off/on + reload yaad + print media chhupa + Word docx bina/saath code, make-test aur past paper
  view, 0 JS errors, koi 500 nahi. Temp data saaf. `sw.js` v45 (CSS + JS). **Koi SQL nahi.**
- **Umer ke steps:** Ctrl+F5 → Class 9 cards par test types; Physics → "Pairing Scheme" tab; koi
  ready test → sidebar "Paper code" off → header se code gayab, print mein bhi.

## Stage 2 automated checks — IP-2.4 se IP-2.9b (18–19 Dec 2026)
- **IP-2.4 PASS 16/16** (1280 + 390): guest popup → register → wapas `plans.php?go=pro&classes=1,2`
  popup khula, wahi classes tick; login `next` se wapas popup; bahar ka `next` reject; 0 JS errors.
- **IP-2.5/2.6 audit:** 19 public + 10 login + 19 admin pages × (1440, 390) × (light, dark) =
  192 page views — overflow, JS errors, failed requests, broken images, WCAG contrast. Sab pass.
- **Fix (dark mode):** paper preview ke MCQ table ka background dark ho jata tha → sawal parhe nahi
  jaate the. `html[data-theme=dark] .paper` ab light variables use karta hai (kaghaz hamesha light).
- **Fix (dark):** dashboard "Make my test" button safed-par-safed (gayab) tha + icon; footer logo
  plaque ka "Test Series" gayab; badges (Free/Pro/Lock) aur dashboard class links ka contrast.
- **Fix (admin dark):** `admin/ready-test-questions.php` ke safed panels mein headings/labels gayab
  the — panels ab theme colors use karte hain (light mode same).
- **Fix (mobile 390):** `e-sheet.php` bubble table 163px bahar nikalti thi — screen par chhote cells
  (print par koi asar nahi).
- `sw.js` CACHE_VERSION **v42**. **Koi SQL nahi.**
- **IP-2.7 Past papers + pairing PASS (code change nahi):** Admin se free PDF paper + Pro data-only
  paper + bulk paste (4 sawal) add; free user: popup class → subject → board/group → view, tap
  preview (PDF inline), Download PDF, Pro paper par lock + **seedha POST/preview bhi 403**; free limit
  (temp 1): doosra paper block, pehla dobara milta hai; Pro user: MCQ/short/long + Urdu, English
  medium, answer key, fit layout, print page, Word .docx. Pairing editor: save (calculated total 60),
  mismatch warning, public par "Admin scheme" + rows + note, free sheet watermark / Pro sheet
  institute naam, delete → estimated wapas. Saara test data hata diya, limit wapas 5.
- **IP-2.8 Paper print PASS** (asal A4 PDF, Edge print): guest free (watermark, chrome chhupa),
  answer key page, Pro (institute naam + logo, watermark nahi), Urdu/English medium, B&W grayscale,
  dark mode se print (paper safed), make-test, MCQ bank, Complete File, pairing printable; Urdu font
  "Urdu Typesetting" (Windows). **Print fixes (sirf `@media print`):**
  (1) `.paper-fit{overflow-x:auto}` print mein paper clip karta tha — PDF mein daayein kinare ke
  "Marks: 10", Urdu (i)(ii) numbers kat jaate the; ab `overflow:visible`.
  (2) Admin Reports ka global `table{break-inside:avoid}` MCQ table ko poora page 2 par dhakel deta
  tha (page 1 aadha khaali) — ab table page 1 se shuru, rows ke beech tootti hai.
  (3) Khatmi "— ☆☆☆ —" nishan kabhi akela naya page bana deta tha (12 mein se 2 papers) — ab zero
  height, sirf aakhri hisse ke baad. (4) `mcq-bank.php` links wali line print mein chhapti thi → `no-print`.
  `sw.js` **v43**. Koi SQL nahi.
- **IP-2.9 Plans/checkout/coupon/referral/institute PASS** (headless Edge, temp `e2e-*` users, 57/57
  + server-side checks): referrer ka code → `register.php?ref=CODE` (alert + `referrals` pending) →
  checkout class 9+10 + DEMO20 (Rs 1,500 → 1,200, `used_count` approval tak 0) → screenshot private,
  admin ko khulta hai → pending class / same Transaction ID (doosra user) / doosri institute payment
  blocked → admin approve: 2 subscriptions, Pro test khula, DEMO20 used 1, commission Rs 240 →
  balance < Rs 500 par payout form nahi + server bhi rokta hai → Institute Plan (Rs 7,500) approve:
  join code, commission Rs 1,500 → teacher join code se signup karke Institute Pro (class 9 + 11) →
  payout > balance server error, payout 600 request → admin Paid → refund B: subscriptions cancel,
  lock wapas, DEMO20 0, commission cancel → refund institute: expired, teacher/owner lock, commission
  payout ho chuka tha is liye WARNING (balance negative nahi) → reject + note, dashboard par dikhta,
  rejected Transaction ID dobara submit ho sakti hai. 0 JS errors. Saara test data hata diya.
  **Bug fix — timezone:** PHP XAMPP default `Europe/Berlin` par tha aur MariaDB `NOW()` Pakistan time
  par; naya activate hua institute PHP ko 4 ghante "future" mein lagta tha → teacher join code
  "plan active nahi" deta tha. `includes/db.php` ab `Asia/Karachi` set karta hai (config.php mein
  `'timezone'` optional) aur DB session ka `time_zone` bhi usi offset par. Koi SQL nahi, CSS nahi.
- **IP-2.9b Security re-checks PASS** (29/29, koi code change nahi): 5 ghalat login ke baad 6th
  koshish **sahi password** se bhi lock (15 min); na-maloom email par wohi generic message; ek IP
  se 20 ghalat (alag emails) ke baad nayi email bhi lock. Bot guard: foran submit, `form_ts`
  tamper / gayab → roka; honeypot: login (sahi password par bhi nahi), register (account nahi),
  institute lead (bot ko success, row nahi). CSRF ke baghair POST 403. `coupon-check.php`: GET 405,
  guest 401, CSRF 403, 15 guesses ke baad 429; checkout "Coupon lagao" bhi usi limit mein. Join
  code: 10 ghalat ke baad limit — institute page, dashboard aur signup teeno ek hi bucket. Logout
  GET 405. STATUS/AGENTS/PLAN/DATABASE.md, `database/`, `config*.php`, `includes/`, `.git/`,
  `.env`, `uploads/*` sab 403, `assets/` listing band. Headers: X-Frame-Options SAMEORIGIN,
  nosniff, Referrer-Policy; session cookie HttpOnly + SameSite=Lax. Note: response mein
  `X-Powered-By: PHP/8.2.12` aata hai (PHP version dikhta hai) — chhoti baat, faisla Umer ka.
- Chhoti baqi baatein (faisla Umer ka): orange "Go Pro" button par safed text ka contrast 2.8 hai
  (WCAG 4.5 chahta hai) — brand rang hai, is liye nahi chheda.
- **Admin CRUD automated (19 Dec 2026):** E2E-naam wala temp data, baad mein saaf (content counts
  4/36/468/8448/217/801, users 3, payments 2 — pehle jaise). PASS: Classes AJAX modal add/edit/
  delete; Subjects drawer (preselect, khaali naam inline error + aria-invalid, add, edit slug wohi,
  delete); Chapters drawer (khaali title error number preserve, add, Up/Down, search, delete);
  Questions drawer (MCQ correct B + short, filter par wapas, edit, delete); delete guards (sawal
  wala chapter, chapter wala subject, subject wali class); Patterns add/edit/copy, attempt>total
  roka; Ready test add + 2 sawal assign + delete; Coupons create (uppercase), duplicate code roka,
  update, toggle, delete — used coupon ka Delete button chhupa aur direct POST bhi server ne roka,
  payment wala coupon roka; Institute lead → contacted → convert (bina account wala email fail) →
  active + join code → teacher join → limit 9 → regen code → member remove → teacher Pro lock;
  Support chat thread → admin reply → user ko dikha → poll 200 → close; Reports today/7d/month/
  all + custom label, CSV payments/users (text/csv, attachment, password/hash nahi); 0 JS errors,
  koi 500 nahi.
- **Fix (Chapters duplicate number):** add par `INSERT … ON DUPLICATE KEY UPDATE` tha — maujood
  number dene se purana chapter chup-chaap overwrite (title/free/group). Ab error number field ke
  neeche ("Chapter N pehle se maujood hai ('title')"), drawer khula, input preserve; AJAX par
  `ok:false`. Test 9/9 (add, edit, AJAX). File: `admin/chapters.php`.
- **Fix (classes.php Logout):** `admin-ajax.js` ka document submit handler header ka Logout form
  bhi pakar kar `classes.php` par fetch kar deta tha — user logged-in rehta. Ab jis form ka
  `action` doosre page ka ho woh normal submit hota hai; class AJAX add/delete waise hi. sw v44.
- Note: is test ne local `DEMO20` coupon (unused) delete kar diya tha (test ki ghalti) —
  `update-coupons.sql` wali same values se wapas daal diya (id nayi).
- **Go Pro preselect 5 jaghen (19 Dec 2026) — 22/22 PASS, koi fix nahi:** temp past papers (1st Year
  Pro + Class 10 free), 2nd Year pairing scheme aur free student, baad mein saaf. Past-paper view:
  Pro paper ke 7 aur free paper ke 4 Go Pro/Word links apni class par; past papers popup footer
  class chunne par badalta hai. Bundles: 36 subject cards ka "Word (Pro)" apni class par, locked
  preview aur Word blocked page bhi. Pairing: 3 links class 4, popup mein class badlo to footer
  link badle. Ready test "Download Word (Pro)" class 4. Blocked pages: `past-paper-word.php` aur
  `download-word.php` (free user) us paper ki class par; class maloom na ho to generic Go Pro.
  Har jagah click → plans popup khula aur **sirf wohi class tick** (student + guest). 0 JS errors.

## Vite / Tailwind / Vue removal — sirf files delete (18 Dec 2026)
- Deleted: `package.json`, `vite.config.js`, `assets/css/tailwind.src.css`,
  `assets/css/modern-ui.css`, `assets/js/modern-ui.js`, `assets/build/`,
  `PHASE-2-CHECKLIST.md`, `docs/modernization-plan.md`. Local: `node_modules/`,
  `package-lock.json`, `assets/css/tailwind.css`.
- Check se pehle: koi PHP/JS/sw.js file in mein se kuch load nahi karti thi. `data-ajax-form`
  attributes (3 forms) be-asar rehte hain. `database/modernization-indexes.sql` rakha
  (optional indexes, Vite se mutalliq nahi).
- **Koi SQL nahi, sw.js bump nahi** (koi cached file nahi badli). Umer: `Ctrl+F5` ke baad
  Make Test / MCQ Bank / Schedule ke class-subject dropdown chala kar dekho.

## Planning docs complete — sirf docs (18 Dec 2026)
- Naye: **TRD.md** (min PHP 8.0 / MariaDB 10.2.7, extensions, locked stack, auth),
  **APP-FLOW.md** (screen-by-screen journeys + Mermaid diagrams),
  **IMPLEMENTATION-PLAN.md** (Stage 0 faislay → Stage 6, task IDs IP-x.y).
- **DATABASE.md** mein ERD (Mermaid) + soft relations (JSON id lists) + `password_reset_tokens`
  + `rate_limits` standalone list mein.
- **PRD.md** PLANNED section STATUS ke mutabiq sync; README/STATUS doc links update.
- Finding: GitHub `main` par Vite/Tailwind/Vue build (`assets/build/modern-ui.js`, `modern-ui.css`)
  kisi PHP page se load **nahi** hota (PHASE-2-CHECKLIST kehta hai pehle hota tha) — PC par
  check + IP-0.1 faisla.
- Docs cleanup: README (Turnstile/bundles/dark mode ab "ban gaye", folder `my_futre`), PRD pages
  list poori, API Turnstile/coupon-check/google-auth, ARCHITECTURE folder structure, STATUS current state.
- **Koi code/SQL change nahi**, XAMPP test ki zaroorat nahi. Umer ka asal PHP/MariaDB
  version TRD.md mein bharna baqi (IP-1.3).

## Bina refresh navigation (waqax-style Phase A) — verified 18 Dec (automated nav test, 1280 + 390)
- Reference (waqax.com) live dekha: SPA hai — hash routes, JSON prefetch, client-side paper. Hum ne
  SPA rewrite nahi kiya (Pro sawal browser ko bhejna AGENTS rule ke khilaf); PHP pages waise hi.
- Naya `assets/js/nav.js` (footer mein, non-admin): in pages par link click se poora reload nahi,
  sirf `<main>` + header nav badalte hain: index, class, subject, ready-tests, ready-test, syllabus, policy.
  History/Back/Forward, scroll yaad, hover/touch par prefetch (ready-test.php ka prefetch NAHI — wo paper
  record banata hai), View Transition animation (fade + halka upar), 3px progress line, h1 par focus.
  Redirect/error/script wala page → normal navigation (fallback). Allowlist se bahar ke pages normal.
- `paper-fit.js` ab page badalne par bhi chalta hai (`ts:page` event), dobara wrap nahi karta.
- `sw.js` CACHE_VERSION **v39**, `nav.js` precache mein.
- Check (headless Edge, 1440 + 390): index→class→subject→tests→paper→Urdu medium, document reload 0;
  Back/Forward sahi page + scroll; dashboard normal reload aur wapas scroll; console errors 0.
  **Live test Umer ke XAMPP par.** **Koi SQL nahi.**
- Agle phases (planned, abhi nahi): B modal system, C paper edit (swap/delete), D skeletons.

## Security + load hardening — verified 18–19 Dec (E2E 17/17 + IP-2.9b 29/29)
- **SQL import:** `database/update-security-hardening.sql` (idempotent; na ho to bhi site chalti hai).
- Root `.htaccess`: `.git/`, `includes/`, `database/`, `docs/`, `node_modules/`, `config*.php`,
  `package*.json`, `*.md`, `*.sql`, dotfiles → 403. `assets/`, `sw.js`, manifest, PHP pages normal.
- Headers (`send_security_headers()`, header.php + JSON endpoints): X-Frame-Options SAMEORIGIN,
  nosniff, Referrer-Policy, Permissions-Policy. CSP nahi lagaya (inline scripts / Google Sign-In).
- Naya `includes/security.php`: DB rate limits (`rate_limits`, session fallback) + anti-bot.
  - login: purana email+IP 5/15min + naya IP-only 20 ghalat / 15min.
  - register: 5 accounts / IP / ghanta, 30 submits / IP / ghanta, ghalat join code bhi ginta hai.
  - coupon-check.php + checkout "Coupon lagao": 15 / 10 min (user + IP), 429 JSON.
  - dashboard / institute join code: 10 ghalat / 15 min (user + IP).
  - checkout payment submit 6 / 10 min per user, referral payout 3 / 10 min; dono forms par
    `data-once` (footer script double-submit rokta hai).
  - login / register / forgot-password / institute lead: honeypot + signed min fill time (1.5s)
    + optional Cloudflare Turnstile (Admin > Settings keys; khaali = band, offline XAMPP theek).
- Load: ready-test.php bina session cookie (bot/load test) par `generated_papers` row nahi banata
  (`RT-<id>` code), guest inserts 60 / IP / ghanta. support-poll.php `session_write_close()`.
  `pick_questions()` ab `ORDER BY RAND()` nahi: ids index se, PHP shuffle, phir sirf chune hue rows.
  bundles.php N+1 khatam (per subject ek query + ek entitlement check). `setting()` per-request cache.
- **Logo fix:** `uploads/logos/.htaccess` mein `php_admin_flag` tha jo .htaccess mein allowed nahi —
  Apache har logo par 500 deta tha (paper/PDF par logo nahi aata tha). Ab whitelist: sirf
  `<32-hex>.png/jpg/webp/gif` public, baqi sab (php/html/listing) 403. payments/past-papers ab bhi band.
- `uploads/logos/.htaccess` aur `uploads/payments/.htaccess` pehle kabhi GitHub par nahi gayi thin
  (`.gitignore` ki `uploads/*` rule folder hi ignore karti hai, `!` exception kaam nahi karti) —
  ab force-add ki gayi hain taake fresh install par payment screenshots bhi private rahein.
- XSS audit: bundles.php, pairing-scheme.php, past-paper-view.php, admin/*.php — har dynamic echo
  `e()` / int cast / literal; koi fix zaroori nahi nikla.
- Check: php -l saari files; picker/bundles purane code se identical (324 + 468 cases); curl tests
  (fast submit, honeypot, forged ts, IP spray, coupon 429, join limit, register limit); ab load test
  (neeche); 26 pages x 5 widths audit 130/130. **CSS/JS file nahi badli → sw.js bump nahi.**
  **Live test Umer ke XAMPP par.**
- ab (local XAMPP, 1000 req, c=50): index ~610-660 rps, ready-tests ~420 rps, ready-test ~330 rps,
  plans ~310 rps; failed 0. 1,200 cookie-less ready-test hits par 0 nayi paper rows.

## Go Pro offer + guest popup (waqax #plans jaisa) — verified 18 Dec (E2E + IP-2.4 + offer countdown)
- `plans.php?go=pro&class_id=N` ab **guest ko bhi popup** dikhata hai (pehle sirf toast + register redirect):
  classes, bundles, offer, countdown. Guest ko payment steps / wallet number / csrf form nahi milta.
  Guest CTA "Free account banao aur Go Pro" → `register.php?next=plans.php?go=pro&classes=1,2`;
  "Login karo" link bhi wahi next. Account ke baad popup wahi classes select karke khulta hai.
- `safe_go_pro_next()` ab `classes=1,2[,3,4]` bhi allow karta hai (bahar ka URL ab bhi reject).
- Offer block (sirf Admin > Settings ki asal values, koi fake timer nahi):
  - `price_N_class_regular` > price → kati hui regular price, "% OFF" stamp, bachat pill.
  - `early_bird_ends_at` (Pakistan time, future) → "Jaldi karo — offer khatam honay mein" card:
    din/ghantay/min/sec tiles, LIVE, progress bar (aakhri 7 din), "Offer ka aakhri din" jab < 24 ghantay.
    Khatam ho jaye to khud chhup jata hai. Pro card par purani orange strip ki jagah yahi card.
  - Abhi local DB mein dono settings khaali hain → offer/countdown nazar nahi aayega jab tak admin set na kare.
- Popup motion: backdrop fade + blur, card slide-up, band honay par fade-out; mobile (≤640px) bottom sheet.
- `admin/settings.php` label mein "Pakistan time" (server timezone Europe/Berlin ho to bhi sahi waqt).
- `sw.js` CACHE_VERSION **v40**. **Koi SQL nahi.**
- Check (headless Edge): guest/student popup 1440 + 390 light/dark, guest → register next=classes=1,2,
  student wapas → 9th+10th select (Rs 1,500) → step 2; last-day aur expired states; evil next reject;
  overflow audit 130/130; console errors 0. **Live test Umer ke XAMPP par.**

## Site-wide polish + paper font fix — verified 18–19 Dec (IP-2.5/2.6 audit + IP-2.8 print)
- **Bug fix (kal ke push ka):** `.paper{font-family}` guard ne board paper ka Georgia font override
  kar diya tha (paper Segoe UI mein dikh raha tha). Ab guard `:where()` mein hai — paper ke computed
  fonts/sizes 47475bd (pehle) wale CSS se match karte hain (sirf random Paper Code ki chaurai ka farq).
- **Urdu:** screen UI par self-hosted Noto Nastaliq (`assets/fonts/noto-nastaliq-urdu-arabic-400.woff2`);
  paper ka Urdu pehle jaisa.
- **Polish layer** (`style.css` aakhir): layered shadows, muted text contrast, button hover/active,
  input hover/focus ring, placeholder contrast, table header + row hover (paper se bahar), nav active bar,
  dark mode mein nav/footer/brand/free-demo contrast fix.
- `tabular-nums` hataya: Mona Sans ka tabular zero slashed (Ø) tha — prices/admin numbers ajeeb lagte the.
- Admin polish `style.css` se (purani `admin.css` kahin load nahi hoti thi — 22 Dec ko hata di).
- `sw.js` CACHE_VERSION **v38**, Nastaliq font precache mein.
- Check: 26 pages × 5 widths overflow 0; paper computed-style diff (screen+print, 1440/390, 3 mediums);
  home/dashboard/pricing/ready-test/admin light+dark screenshots. **Live test Umer ke XAMPP par.**
- **Koi SQL nahi.**

## Home page + naya font — verified 18 Dec (IP-2.5/2.6 audit)
- **Font:** poori site ab **Mona Sans** (self-hosted, `assets/fonts/`, offline chalta hai).
  Paper/print font **nahi** badla (`.paper`, board paper, `@media print` purane stack par).
- **Home (`index.php`) naya layout — "Pehle / Ab":** blue hero mein headline + lede, neeche
  haath se likha note (Pehle) → board pattern paper (Ab) jo aap ke institute ke naam ke
  saath print hota hai. Class picker (9/10/1st/2nd Year) ab hero ke saath hi pehli screen par
  (`#choose-class` wahi anchor). Stats strip hata kar ek line mein facts. Neeche tools ki list
  (Test Schedule, E-Sheet, Institute Plan) drawn SVG icons ke saath (emoji hata diye).
- Purani hero CSS (`.hero`, `.sample-paper`, `.float-badge`, `.hero-stats`) hata di — sirf home par thi.
- `sw.js` CACHE_VERSION **v37**, fonts precache mein.
- Check: 26 pages × 5 widths overflow 0 (headless Edge, SW bypass), home 1440/1024/768/390/360 +
  dark mode screenshots, detector clean. **Live test Umer ke XAMPP par.**
- **Koi SQL nahi.**

## Consistency polish (Design review Phase 5) — verified (build-time headless checks + IP-2.5/2.6 audit 18 Dec)
- **Ek pill system:** status/label pills (Free/Pro/Locked badges, New/Wizard tags,
  save/off/best/included pills) ab ek hi size (12px, `2px 10px`). "New/Wizard"
  tags amber se purple (amber "Pro locked" se gadmad hota tha); dashboard E-Sheet
  ka "Free" ab hara `badge free`. Printed paper ke badges ko nahi chheda.
- **Delete khamosh:** admin ke saare Delete/Remove/Hatao buttons (11 pages) par
  `btn-delete`: muted grey text, hover/focus par laal. Confirm dialog wesa hi.
- **Make Test:** koi chapter na chuna ho to "Generate paper" disabled aur summary
  bar mein "Pehle kam az kam ek chapter chuno"; chapter chunte hi chalu. JS na ho
  to button pehle jaisa (server check wesa hi).
- **Polish pass:** `admin/ready-test-questions.php` ke help box ki 4px side-stripe
  ki jagah poora 1px border (critique detector finding). Dashboard tabs aur
  "Sab dekho" touch par 44px.
- `sw.js` v36. **Koi SQL nahi.**
- Verify (headless Edge): Generate 0 chapters par disabled + hint, chapter par
  chalu, Clear par phir disabled; Delete grey → hover laal; pills 12px/22px
  height; 26 pages × 5 widths overflow 0; touch audit mein sirf expected
  exceptions; design detector saaf.
- **Umer ke steps:** `git pull` → Ctrl+F5 → Make Test: chapter chune baghair
  Generate band, chapter chuno to chalu. Admin Questions/Subjects: Delete grey,
  mouse le jao to laal, confirm aaye. Dashboard/subject page par pills ek jaise.

## Bheerh kam (Design review Phase 4) — verified (build-time headless checks + IP-2.5/2.6 audit 18 Dec)
- **Offer bar** ab login, register, forgot/reset password, make-test, mcq-bank aur
  past-paper-view par nahi (`includes/header.php`); home aur ready-test par pehle
  se nahi thi. Plans, class, past papers jaise pages par wesi hi.
- **PWA install banner** pehli visit par nahi: `assets/js/pwa.js` `afterprint` par
  `ts-printed-once` flag rakhta hai; banner (aur iOS hint) sirf pehle print/PDF ke
  baad. Dismiss logic wesi hi.
- **Past Papers / Pairing Scheme popups** page kholte hi nahi khulte. Class cards
  page par ("Class chuno"), class chunne par popup subject step se. Pairing mein
  scheme page par ho to popup kabhi khud nahi khulta ("Doosra subject chuno"
  button se khulta hai). Sirf khaas class/subject wale link (maslan paper se
  wapas, ya class_id link) par popup usi step par khulta hai.
- **Ek jaisa empty state** (`.empty-state`): dashboard (papers, plan, payments),
  ready-tests, make-test, mcq-bank, referral, past papers. Ready-tests ki
  "phpMyAdmin mein SQL import karo" hidayat ab sirf admin ko; user ko "Apna test
  banao" button.
- `sw.js` v35. **Koi SQL nahi.**
- Verify (headless Edge): offer bar 8 pages par sahi; install banner print se
  pehle chhupa, `afterprint` ke baad aur agli visit par dikhta; Pairing: seedha
  page par popup band, class click par step 2, class_id link par step 2, subject
  ke saath band, button se step 3; Past Papers: seedha page par band, deep link
  par step 3; 26 pages × 5 widths overflow 0. Local DB mein past papers nahi, is
  liye Past Papers ke page wale class card ka click yahan test nahi hua
  (wohi handler Pairing par chala).
- **Umer ke steps:** `git pull` → Ctrl+F5 → login/register/make-test par offer bar
  nahi; Past Papers aur Pairing Scheme kholo — popup khud na khule, class card
  dabao to khule; koi paper print karo, phir install banner aaye (Chrome/Android).

## Dashboard tartib (Design review Phase 3) — verified (build-time headless checks + IP-2.5/2.6 audit 18 Dec)
- Review mein mila: dashboard ~5200px lamba tha. 7 alag rang ke bare banners
  ek ke neeche ek thay, "Apna test banao" baqi sab ke barabar tha, aur
  paper ka naam/logo set karne wala form sab se neeche tha.
- **Nayi tartib (`dashboard.php`):** hero waisa hi → branding adhoori ho
  (institute naam ya logo nahi) to setup card "Branding set karo" → "Apna test
  banao" bara card + Recent papers (aakhri 4, Word download) → Choose a class →
  Tools: 8 ek jaisi tiles (Ready Tests, MCQ Bank, Complete Files, Past Papers,
  Pairing Scheme, Test Schedule, E-Sheet, Support chat) → "Mera account" tabs.
- **Tabs (naya `assets/js/dashboard.js`):** Branding | Papers | Plan & payments
  | Institute | Referral. Branding adhoori ho to Branding tab khula, warna
  Papers. Arrow/Home/End keys, `#acc-plan` jaisa link seedha us tab par. JS na ho
  to saare panels ek ke neeche ek (har panel ka apna heading).
- **Branding tab:** form 2 columns mein, saath "Paper ke upar aise dikhega"
  live preview (naam/shehar/phone/logo likhte hi). Form fields, POST, CSRF aur
  join-code form bilkul wahi; sirf labels ko `for`/`id` diye.
- Mobile par hero ke 3 stats ek row mein (pehle 3 bare cards ek ke neeche ek).
- Purane banner CSS (`.dash-banner*`, `.banner-*`) hata diye (sirf dashboard
  mein use thay). `sw.js` v34 (dashboard.js precache). **Koi SQL nahi.**
- Verify (headless Edge): dashboard 390/768/1024/1440 par overflow 0, desktop
  page ~5200 → ~3000px; tab click/arrow/End, setup link (Branding tab + Name par
  focus), live preview, admin view, `#acc-plan` deep link, JS-off fallback check
  kiye; 26 pages × 5 widths overflow 0; design detector saaf.
- **Umer ke steps:** `git pull` → Ctrl+F5 → Dashboard kholo. Institute naam/logo
  khali ho to upar amber card; "Branding set karo" se form khule. Naam likho to
  preview badle; Save profile karo, flash aaye aur card gayab ho. Tabs badal kar
  Plan & payments, Institute (join code), Referral check karo. Recent papers ka
  Word button chalao.

## Accessibility (Design review Phase 2) — verified (build-time headless checks + IP-2.5/2.6 audit 18 Dec)
- Mobile audit (25 pages, 390px, touch emulation) mein ~55 qisam ke tap targets
  44px se chhote thay: Menu button, footer links/pills, breadcrumb, `.btn.small`,
  tabs, PWA install ka ×, FAQ, checkboxes (13px), admin sidebar/Edit/pagination.
- **Touch:** `style.css` ke aakhir mein naya block. `@media (pointer:coarse)` mein
  sab 44px (desktop mouse par admin ki compact density wesi hi). Announce "Go Pro"
  aur answer-key switch ka hit area `::after` se (bar ki height nahi barhi).
  Mobile menu links 44px ke, gap 0. Checkbox/radio 22px. Har pointer par:
  breadcrumb links aur admin row ke Edit/Chapters links ko thori padding (Delete
  button ki height ke barabar).
- **Keyboard focus:** global `:focus-visible` ring (3px `--bright`, dark surfaces par
  safed); `.switch`/`.ppv-toggle`/`.ppv-seg` ke chhupe inputs ki ring nazar aane
  wale hisse par. Mouse click par ring nahi aati.
- **Reduced motion (frontend):** hero background animation, hover lift, transitions
  aur smooth scroll band; "paper ban raha hai" spinner chalta rehta hai.
- Verify (headless Edge): 44px se chhote targets ab sirf jumle ke andar wale
  inline links (WCAG exception), labels ke andar checkboxes (label poora tap hota
  hai), aur `::after` wale do; 26 pages × 5 widths par overflow 0; Tab se focus
  ring blue, footer par safed, mouse click par nahi; reduced-motion emulation mein
  animations band aur spinner chalu. `sw.js` CACHE_VERSION v33. **Koi SQL nahi.**
- **Umer ke steps:** `git pull` → Ctrl+F5 → phone par footer links, breadcrumb,
  buttons aasani se tap hon; desktop par Tab dabate jao, har link/button par blue
  ring dikhe; admin Questions table mein Edit aur Delete ek height ke.

## Responsive fixes (Design review Phase 1) — verified (build-time headless checks + IP-2.5/2.6 audit 18 Dec)
- Senior design review (24 pages × 390/768/1440, headless Edge) mein mila: tablet
  (768) par har public page sideways scroll hota tha (header nav 760 par collapse
  hota tha jabke nav ~828px logged-out / ~1008px logged-in chahiye), mobile par
  paper ka MCQ table + bubble sheet bahir nikalte thay, bubble sheet desktop/print
  par bhi border se bahir thi, admin dashboard/subjects/payments mobile par phailte thay.
- **Header:** Menu button ab 1100px tak (`@media(max-width:1100px)` nav block,
  760 wale block se nikala). Admin user ka header 1101+ par ek line mein fit.
- **Paper (render_paper / `.board-paper`):** naya `assets/js/paper-fit.js`
  (footer se load) paper ko A4 width (210mm) par rakh kar screen ki chaurai mein
  CSS `zoom` se scale karta hai — mobile par paper bilkul print jaisa dikhta hai,
  "Poora size (100%)" / "Screen par fit karo" button sirf jab zoom < 0.85 ho.
  Print par `zoom:1` + width auto (`@media print`), button `.no-print`. JS/zoom na
  ho (Firefox < 126) to purana mobile reflow fallback (`.board-paper:not(.bp-fit)`).
- **Bubble sheet:** `repeat(6,1fr)` ki jagah `repeat(auto-fill,minmax(128px,1fr))`
  — har row ~124px se kam nahi hoti, ab jitni fit hon (A4 print par 4-5 per row).
- **Chapter/test cards** (`.list-grid`) 900px se neeche ek column (tablet par
  title har lafz par toot-ta tha).
- **Admin:** dashboard 2-column tables 1200px se neeche stack (+ panel
  `overflow-x:auto`), Subjects ke sr-only label ke liye `.admin-table-wrap`
  `position:relative`, Payments table `.admin-table-wrap` mein, Questions filter
  row (`.admin-filter-bar-questions`) 1320 tak 2 columns, mobile topbar par
  Logout ke saath naam chhupta hai (≤560).
- Verify: 24 pages × 5 widths (390/768/1024/1101/1440) par horizontal overflow
  0 (pehle 25 overflow cases), print-media check mein zoom 1 aur paper layout
  saaf. `sw.js` CACHE_VERSION v32 (paper-fit.js precache). **Koi SQL nahi.**
- **Phases (Umer ne "saare issues" chune, sab ban gaye 17 Dec 2026):** 2 touch targets 44px +
  `:focus-visible` + frontend reduced-motion; 3 dashboard tartib; 4 bheerh kam
  (offer bar/install banner/auto-open popups); 5 consistency polish.
- **Umer ke steps:** `git pull` → Ctrl+F5 → phone (ya browser 390px) par koi
  ready test kholo: poora A4 paper screen par fit, "Poora size (100%)" se
  side-scroll; Print/PDF pehle jaisa. Tablet/768 par header mein Menu button,
  sideways scroll nahi; subject page par chapter cards ek column. Admin
  dashboard, Subjects, Payments mobile par check karo.

## Admin Chapters page redesign — verified 19 Dec (admin CRUD E2E); duplicate number fix 19 Dec
- Umer ne kaha `admin/chapters.php` bohat messy hai; Phase 1/2 (Dashboard/
  Questions/Subjects) wala saaf, compact, data-first style lagaya. Kaam se
  pehle workspace ki chapters.php GitHub se sync ki (ChatGPT ke AJAX +
  subject-cards wali version); baqi files remote se barabar theen.
- Purani 36 subject cards wali grid hata di. Ab Class + Subject dropdown
  filters (cascade) aur search (`q`, title_en/title_ur LIKE, prepared)
  ek hi row mein. Table upar hai: No., Chapter (English + Urdu title,
  Title pending badge), Class — Subject, Group, Access (Free/Pro pill),
  Sawal count, actions; result count "X of 468 chapters", empty state saaf.
- Add/Edit form sirf button par side drawer mein (overlay, Esc, focus trap,
  focus wapas opener par). Filter wala subject Add drawer mein preselect;
  edit/save/delete/move ke baad wohi filtered list par wapas
  (return_query whitelisted: class_id/subject_id/q).
- Reorder Up/Down barqarar hai (number swap, transaction), delete guard
  barqarar hai (sawal hon to chapter delete nahi), Sawal link seedha
  `questions.php?chapter_id=` par jata hai.
- forms-pro: labels `for`, inline errors `aria-describedby` +
  `aria-invalid`, error summary links, pehle error par focus, server
  validation (subject maujood, number 1-999, English title lazmi,
  duplicate number) par input preserve, double-submit disable (drawer
  form + Up/Down/Delete), wazeh labels ("Save chapter"/"Update chapter").
  Motion tokens + reduced-motion pehle se admin scope mein; dark mode
  CSS variables se.
- PHP logic/CSRF/field names barqarar (sirf naye GET `class_id`/`q` filter
  aur hidden `return_query` add hue); AJAX JSON response server par
  barqarar hai lekin page ab native submit hai (Questions/Subjects ki
  tarah) — `admin-ajax.js` mein `initChapters()` add, purana cards/modal
  wala chapters code hata diya, classes ke hooks nahi chhue.
- `sw.js` CACHE_VERSION v31. **Koi SQL nahi.**
- **Umer ke steps:** `git pull` → Ctrl+F5 → Admin > Chapters: class/
  subject filter + search ek row, Add Chapter drawer (filter subject
  preselect), ek Edit, ek ghalat submit (khaali title) par inline error +
  input preserve, Up/Down reorder, Sawal link aur delete confirm check karo.

## Admin Subjects page redesign — verified 19 Dec (admin CRUD E2E)
- Umer ne `admin/subjects.php` ka design acha karne ko kaha; Phase 1/2 wala
  saaf, compact, data-first style lagaya. Kaam se pehle workspace ki
  subjects.php GitHub se sync ki (ChatGPT ke AJAX + class-cards wali version);
  baqi files (style.css/admin-ajax.js/sw.js/STATUS.md) remote se barabar theen.
- Class dropdown filter + search (`q`, name/slug LIKE, prepared) ek hi row
  mein; purani class cards (SHOW ALL/SELECT CLASS caps labels) hata diye.
  Table upar hai: Class, Subject, Slug, Chapters, Sawal, Sort, actions;
  result count "X of 36 subjects", empty state saaf.
- Add/Edit form sirf button par side drawer mein (overlay, Esc, focus trap,
  focus wapas opener par). Edit wohi filtered list par drawer khula laata hai;
  save/delete ke baad wohi filter par wapas (return_query whitelisted).
  Filter wali class Add drawer mein preselect hoti hai.
- forms-pro: labels `for`, inline errors `aria-describedby` + `aria-invalid`,
  error summary links, pehle error par focus, server validation (class maujood
  hai, naam khaali nahi, sort 0-999, duplicate slug) par input preserve,
  double-submit disable, wazeh labels ("Save subject"/"Update subject"),
  slug/sort hints. Motion tokens + reduced-motion pehle se admin scope mein.
- PHP logic/CSRF/field names barqarar (sirf naye GET `class_id`/`q` filter aur
  hidden `return_query` add hue); delete guard (chapters hon to delete nahi)
  aur slug links wala behaviour wohi hai. AJAX JSON response server par
  barqarar hai, lekin page ab native submit hai (Questions ki tarah) —
  `admin-ajax.js` mein `initSubjects()` add, classes/chapters ke hooks
  nahi chhue.
- `sw.js` CACHE_VERSION v30. **Koi SQL nahi.**
- **Umer ke steps:** `git pull` → Ctrl+F5 → Admin > Subjects: class filter +
  search ek row, Add Subject drawer (filter class preselect), ek Edit, ek
  ghalat submit (khaali naam) par inline error + input preserve, Chapters link
  aur delete confirm check karo.

## Admin UI redesign Phase 2 (Questions page) — verified 19 Dec (admin CRUD E2E)
- Class / Subject / Chapter / Type dropdown filters + search (`q`, text_en/text_ur
  LIKE, prepared) ek hi filter row mein; purani class cards aur subject chips
  hata diye. Class -> Subject -> Chapter options cascade hote hain.
- Table upar hai, **50 per page** server-side pagination (COUNT + LIMIT/OFFSET),
  result count "X–Y of Z", Previous/Next + page numbers, filters har link mein
  preserve hote hain. Purani LIMIT 500 wali list khatam.
- Add/Edit form sirf button par **side drawer** mein khulta hai (overlay, Esc,
  focus trap, focus wapas opener par). Edit link wohi filtered page par drawer
  khula laata hai; save/delete ke baad wohi filter/page par wapas (return_query
  whitelisted params).
- forms-pro: labels `for` ke saath, inline errors `aria-describedby` +
  `aria-invalid`, error summary links, pehle error par focus, server validation
  par input preserve (drawer khula, values waisay hi), double-submit disable,
  wazeh button labels ("Save question" / "Update question"), autocomplete off,
  marks par inputmode decimal. MCQ options fieldset mein, type MCQ na ho to
  chhup jate hain.
- Motion tokens (`--admin-motion-fast` 150ms, `--admin-motion-ui` 200ms,
  transform/opacity only) + `prefers-reduced-motion` query. Design tokens
  CSS variables mein hi hain; koi Tailwind/Framer framework ya CDN nahi.
- PHP logic/CSRF/queries/field names barqarar (sirf naye GET `q`/`page` aur
  hidden `return_query` add hue). `admin-ajax.js` ke baqi pages (classes/
  subjects/chapters) ke hooks nahi chhue; Questions par purana dead card code
  aur JSON-expecting AJAX intercept hata diya (PHP redirect deta tha, is liye
  woh intercept toast error deta tha) — ab native submit hai. Modal/toast ki
  CSS pehle thi hi nahi, woh bhi admin scope mein add kar di.
- `sw.js` CACHE_VERSION v29. **Koi SQL nahi.**
- **Umer ke steps:** `git pull` → Ctrl+F5 → Admin > Questions: filters ek row,
  search, pagination, Add Question drawer, ek Edit, ek ghalat submit (khaali
  sawal) par inline error + input preserve check karo. "next" kaho to baqi
  admin pages par wohi style.

## Admin UI redesign Phase 1 (layout + dashboard) — verified 18 Dec (IP-2.5/2.6 audit, light + dark, 390 + 1440)
- Sirf layout + dashboard; baqi admin pages ko naya layout mil gaya hai lekin
  un ka content redesign aglay phases mein hoga ("next" = Questions page).
- Layout: full-height 232px sidebar (inline SVG icons, collapse ho sakta hai,
  state localStorage mein), mobile par drawer + overlay, patli 52px topbar
  (page title, Site dekho, Logout), content/topbar ek alignment (24px).
- Look: maujooda blue brand/CSS variables, dark mode chalta hai, halka
  background, safed panels, 1px border, radius 8px, shadow sirf drawer/modal
  par, gradient/hover-lift/bare caps/unicode icons admin se hataye, body 14px,
  numbers tabular. Ye style `body.admin-body` scope mein hai, frontend
  bilkul nahi chhua.
- Dashboard tartib: "Tawajju chahiye" (pending payments, unread support, naye
  leads, pending payouts — har ek action button ke saath; kuch na ho to ek
  line), 4 bare numbers (revenue 30 din verified, Pro subscriptions, users,
  pending payments), recent 5 payments + recent 5 signups tables, content
  counts ek patli row. Welcome banner aur Quick access grid hataye.
- PHP logic/CSRF/queries/field names nahi badle (dashboard par sirf 3 nayi
  read-only queries: revenue30, recent payments, recent signups, sab guarded).
  `admin-ajax.js` ke hooks (`.admin-main`, tables, forms) barqarar hain.
- `sw.js` CACHE_VERSION v28. **Koi SQL nahi.**
- Note: design batch `0663641` aur Plan A Vite removal dono Umer ke kehne par
  REVERSE ho chuke hain (reverts `de6ec0b`, `f1acef6`); neeche purani entries
  is se superseded hain. Vite/Tailwind files PC/repo mein wapas maujood hain.
- **Umer ke steps:** `git pull` → Ctrl+F5 → admin login → dashboard tartib,
  sidebar collapse, mobile width par drawer, dark mode, ek doosra admin page
  (maslan Questions) ke layout check karo. "next" kaho to Questions page.

## Content (user-verified, 14 Dec 2026)
- **468 chapters**, 36 subjects (4 classes × 9), ~801 ready tests.
- **4,680 MCQ** seeded (har chapter 10, English + Urdu, answers ke saath);
  Umer ke counts: Class 9 = 1,154, Class 10 = 1,080, 1st Year = 1,300, 2nd Year = 1,170.
- MCQ original hain, kisi site se copy nahi. Urdu/Tarjuma/Islamiyat sawal
  title/theme level ke hain — launch se pehle human spot-review pending hai.

## Features DONE (user ke XAMPP par chalte hue confirm)
- Auth: register/login (institute/teacher/student), admin role, login throttling.
- Catalogue: class → subject → chapter, pehle 2 chapters/subject Free, baqi Pro lock
  (server-side entitlement check).
- Ready Tests: chapter / two-chapter / quarter / half / full book, paper preview,
  Dual/English/Urdu medium, answer key, bubble sheet, print/PDF, WhatsApp share.
- MCQ Bank (single/multi chapter), Make Test wizard, Syllabus Division.
- Test Schedule generator, printable E-Sheet.
- Plans/bundles + manual payment: JazzCash/Easypaisa screenshot upload, admin
  approve/reject, subscription activation.
- Pro Word (.docx) download, 5 files/day, institute naam + answer key ke saath.
- Admin: payments, users (password reset), subjects/chapters/questions CRUD,
  CSV bulk question import, ready tests CRUD + question assignment, settings
  (wallet number, prices, validity).
- Dashboard: profile, institute naam/logo (paper par aata hai), subscriptions,
  payments, generated papers.

## Admin panel cleanup + CRUD — verified 19 Dec (admin CRUD E2E); classes.php Logout fix 19 Dec
- Admin area ab sirf management hai: frontend header/footer (Free demo, Go Pro,
  Institute Plan, Complete Files, Past Papers/Pairing frontend links, Referral
  commission footer, floating support, PWA banner) admin pages par nahi aata.
  Admin header: Admin Panel + Site dekho + Logout. Left sidebar sections:
  Overview / Content / Papers / Business / System, active state ke saath.
- Dashboard: management counts + alerts (pending payments, support unread,
  institute leads, referral payouts) + management links. Test Schedule/E-Sheet
  frontend links hataye.
- Naye CRUD pages: `admin/classes.php` (add/edit/delete, subjects hon to delete
  guard), `admin/patterns.php` (paper pattern full CRUD + subject-to-subject copy).
- Subjects edit + delete guard (chapters hon to nahi), Chapters delete guard
  (sawal hon to nahi) + upar/neeche reorder, Questions edit + class/subject/
  chapter/type filters (MCQ options wala bug bhi fix), Ready Tests edit.
- Past Papers, Pairing Schemes, Settings, Users, Payments, Institutes,
  Referrals (payout approve/reject), Coupons, Support, Reports pehle jaisay.
- **Koi SQL nahi** — `git pull` + Ctrl+F5, admin login karke sidebar, Classes,
  Patterns aur ek edit/delete-guard check karo.

## Institute Plan Phase 1 — verified 19 Dec (IP-2.9 payment → join → refund); lead → convert → manage bhi verified 19 Dec (admin CRUD E2E)
- `institute.php` landing + lead form (login zaroori nahi), plans/home/header/footer
  se links. Prices Admin > Settings se: Institute 5 teachers Rs 7,500 early / 12,000,
  Institute Plus 15 teachers Rs 15,000 / 25,000 (tajweez prices, Umer final kare).
- **Rule: teacher_limit sirf teachers ki hai, owner count nahi hota.**
- Join code (8 chars) signup par ya dashboard/institute page se; limit full /
  ghalat / expired code par saaf error. Active institute member = saari classes Pro
  (`has_institute_pro()` entitlement functions mein).
- Payment: existing manual system reuse — `checkout.php?plan=institute|institute_plus`,
  admin approve par institute auto-activate + join code; refund par institute expire.
- Admin: `admin/institutes.php` (institutes + leads tabs, convert lead, members,
  code regenerate), dashboard counts.
- **Umer ke steps:** `git pull` → phpMyAdmin mein `database/update-institute-plan.sql`
  import → lead form test → admin lead convert/activate → teacher join code → Pro check.
  SQL import se pehle bhi site chalti hai (setup notice dikhta hai).

## Dashboard redesign — verified 18 Dec (IP-2.5/2.6 audit + E2E)
- Login ke baad dashboard reference-style layout mein: blue gradient hero
  (greeting time ke hisaab se Asia/Karachi, institute naam/logo/city profile se,
  YOUR PLAN + Go Pro price settings se), downloads stats (total/PDF/Word,
  downloads table se, na ho to zero), Choose a class 4 cards
  (9th/10th/1st/2nd, Matric/Intermediate labels), feature banners
  (Make Test, Complete Files, Schedule, E-Sheet, Ready Tests).
- Us waqt koi fake feature nahi lagaya tha; Past Papers + Pairing Scheme
  baad mein asal bana kar banners lagaye gaye (neeche wala section dekho).
  Chat-test abhi bhi nahi hai. Purani saari dashboard functionality neeche
  maujood hai: institute join/card, referral, subscriptions, payments,
  papers, profile/branding. Apna naam/branding, reference ki copy nahi.
- **Koi SQL nahi** — `git pull` + Ctrl+F5, phir login karke dashboard dekho.

## Purane pushes (14 Dec) — haalat 19 Dec
- **Royal-blue restyle + dark mode + PWA:** dark mode verified (IP-2.6, 192 page views); PWA
  install sirf asal phone + HTTPS (live) par check ho sakta hai — pending.
- **Support Chat:** tables maujood; Umer ke 16 Dec note ke mutabiq check hua tha. Stage 2 mein
  dobara automated test nahi hua (local DB mein abhi 0 threads).
- **Schedule / E-Sheet / Word:** Schedule + E-Sheet print verified (IP-2.8 leak scan), E-Sheet
  mobile fix (IP-2.6); past paper Word .docx verified (IP-2.7). Ready-test Word alag se nahi.

## Teacher Referral Phase 2 — verified 19 Dec (IP-2.9)
- Har user ka referral link `register.php?ref=CODE` (dashboard card +
  `referral.php` page: copy button, WhatsApp share, stats, masked list).
- **Rules:** reward sirf referred user ki PEHLI approved payment par
  (default 20%, Admin > Settings se change), ek user sirf ek dafa referred,
  khud ko refer nahi. Available balance = rewarded commission −
  (requested + paid payouts); payout request balance reserve karti hai,
  admin reject = release. Minimum withdrawal default Rs 500.
- Refund par commission cancel hota hai agar amount abhi available balance
  mein hai; payout reserve/paid ho chuka ho to admin ko warning milti hai
  (commission wapas nahi liya jata).
- Admin: `admin/referrals.php` (stats, payout paid/reject, referrals list),
  dashboard par pending payouts count.
- **Umer ke steps:** `git pull` → phpMyAdmin mein
  `database/update-referral.sql` import → Account A ka link lo →
  Account B us link se signup kare → B payment kare, admin approve kare →
  A ke referral page par balance dekho → payout request → Admin > Referrals
  se paid mark karo. SQL import se pehle bhi site/payments chalte hain.

## Admin Reports — verified 19 Dec (admin CRUD E2E): ranges, custom label, CSV
- `admin/reports.php` (Admin dashboard se **Reports** button): date range
  filter (Today / Last 7 / Last 30 / This month / All time / custom),
  KPI cards (users, signups, Pro active, revenue, pending payments,
  institutes/leads conversion, referral commission/payouts, support queue),
  CSS bar charts (last 14 days signups + revenue, revenue by plan),
  recent payments/signups/leads, top referrers, class-wise Pro aur content
  stats, payments/users CSV export (password kabhi nahi), print summary.
- Revenue sirf verified payments, approval date ke hisaab se. Institute /
  referral / support tables na hon to woh section setup notice dikhata hai,
  baqi report chalti hai. **Koi SQL nahi — sirf `git pull`, phir
  Admin > Reports check karo (date filters + CSV).**

## Coupon Codes — verified 19 Dec (IP-2.9 + IP-2.9b); Admin > Coupons create/edit/toggle/delete guards bhi verified 19 Dec (admin CRUD E2E)
- Checkout (class bundle + institute plans) par coupon field: Apply par
  asal price / discount / payable amount dikhta hai, submit par server
  dobara validate karta hai. Example coupon **DEMO20** (20% off, sab plans,
  max 100 uses, per user 1) SQL se banta hai — Admin > Coupons se
  deactivate/delete kar sakte ho.
- **Rules:** used_count sirf admin approval par barhta hai, refund par kam;
  pending payment global limit nahi khaati lekin per-user limit mein count
  hoti hai; payable kam se kam **Rs 1** (100% coupon par bhi screenshot
  lazmi); referral commission discounted paid amount par banta hai.
- Admin: `admin/coupons.php` (create/edit/deactivate/delete-unused, usage
  stats), payments list mein coupon + discount, dashboard active count.
- **Umer ke steps:** `git pull` → phpMyAdmin mein
  `database/update-coupons.sql` import → checkout par DEMO20 lagao →
  discounted amount ki payment screenshot bhejo → admin approve karo →
  Admin > Coupons mein used count 1 hona chahiye. SQL import se pehle
  checkout normal chalta hai, coupon field nahi dikhta.

## Short/Long Subjective Seed — local DB mein import ho chuka (19 Dec: short 2,348 / long 1,408); human spot-review pending
- `database/seed-subjective-class9.sql` — 113 chapters x 8 = **904** sawal
  (5 short 2 marks + 3 long 5 marks har chapter, English + Urdu).
- `database/seed-subjective-class10.sql` — 108 chapters x 8 = **864** sawal.
- `database/seed-subjective-class11.sql` — 130 chapters x 8 = **1,040** sawal
  (650 short + 390 long).
- `database/seed-subjective-class12.sql` — 117 chapters x 8 = **936** sawal
  (585 short + 351 long).
  Kul **3,744 subjective sawal** (468 chapters x 8), original,
  idempotent NOT EXISTS guard.
- Paper generation pehle se short/long pull karta hai (make-test presets,
  ready-test patterns Section B/C) — code change ki zaroorat nahi pari.
- Literature/Tarjuma/Islamiyat sawal title/theme level ke hain; launch se
  pehle human spot-review pending.
- **Umer ke steps:** `git pull` -> phpMyAdmin mein chaaron subjective SQL
  import karo (class9, class10, class11, class12) -> Make Test se har
  class ka ek paper banao (short/long ke saath) aur Section B/C check karo.

## Google Sign-In — client ID set; asal Google login sirf insaan test kar sakta hai (pending)
- Login/register par Google button (Google Identity Services), sirf tab
  dikhta hai jab Admin > Settings mein `google_client_id` set ho AUR
  `database/update-google-signin.sql` import ho chuka ho. Warna pages
  bilkul pehle jaise, email/password login hamesha chalta hai.
- Flow: GIS popup -> ID token same-origin POST `google-auth.php` (CSRF +
  session nonce) -> server Google tokeninfo se verify karta hai
  (aud/iss/exp/email_verified/sub/nonce) -> google_id se login, warna
  verified email se existing account link, warna naya student account
  (random password, referral/institute code register flow se aaya ho to
  woh bhi lag jata hai). Client secret kahin nahi hai, token store/log
  nahi hota.
- **Umer ke steps:** `git pull` -> phpMyAdmin mein
  `database/update-google-signin.sql` import -> Google Cloud Console mein
  Web OAuth Client banao (README "Google Sign-In" section) -> Client ID
  Admin > Settings mein lagao -> logout karke login page par Google se
  login test karo. Localhost origin `http://localhost` hai; LAN IP par
  nahi chalega, live par HTTPS domain origin lazmi hai.

## Complete File Bundle — verified 18–19 Dec (logo E2E + IP-2.8 print)
- `bundles.php`: har class ke subjects ki list (chapters + sawal counts).
  Subject complete file = saray chapters ke MCQ + short + long, institute
  naam/logo ke saath, chapter-wise page break, answer key aakhir mein.
  Poori class ki complete file bhi Print/PDF se milti hai (streamed output,
  chapter by chapter — memory safe).
- **Gating:** Free/guest ko har subject ke pehle 2 (free) chapters preview +
  locked count + Go Pro notice. Pro/institute member (has_active_subscription)
  ko poori file. Subject ki Word (.docx) sirf Pro, maujooda rozana Word limit
  (default 5/day, downloads table) lagti hai; class file Word nahi, sirf
  Print/PDF (bohat bari hoti hai).
- Header/footer/dashboard mein "Complete Files" link. **Koi SQL nahi.**
- **Umer ke steps:** `git pull` -> Ctrl+F5 -> `bundles.php` kholo -> free
  account se subject Print (2 chapters + locked notice) -> Pro account se
  poori subject Print + Word -> ek class complete file Print check karo.

## Past Papers + Pairing Scheme — verified 18 Dec (IP-2.7)
- **Past Papers** (`past-papers.php`): class / subject / board (9 Punjab
  boards: Lahore, Gujranwala, Rawalpindi, Faisalabad, Multan, Bahawalpur,
  Sargodha, Sahiwal, DG Khan) / saal / group (I, II) filter + title search.
  Table `past_papers` (`database/update-past-papers.sql`, idempotent).
  **Koi seed/fake paper nahi** — content admin Admin > Past Papers
  (`admin/past-papers.php`) se add karta hai: PDF upload (mime + %PDF check,
  max 20 MB, random naam, `uploads/past-papers/` private, .htaccess band) ya
  external http/https link. Download sirf `past-paper-download.php` (POST +
  CSRF) se, entitlement server-side: `is_pro=0` sab ke liye free, `is_pro=1`
  sirf us class ki active subscription / institute Pro / admin. Download
  `downloads` table mein log hota hai (table ho to). Table khali ho ya SQL
  import pending ho to page par saaf "jald aa rahe hain" / setup notice.
- **20 Dec:** Class 10 ke 8 subjects ki official PECTAA scheme 2027 ab DB mein (upar "Smart Syllabus 2027").
- **Pairing Scheme** (`pairing-scheme.php`): saari 4 classes ke 36 subjects,
  koi SQL nahi — chapters + question bank counts (MCQ/short/long) + full-book
  pattern se **estimated / tajweez** chapter weightage aur estimated marks.
  Saaf likha hai ke ye board ki official pairing scheme nahi, guarantee nahi.
  Summary sab ke liye free; printable sheet free account par site mark/
  watermark ke saath, Pro par institute naam/logo/address baghair mark ke
  (server-side entitlement check). Medium Dual/English/Urdu.
- **Pairing Scheme popup flow (16 Dec):** page khulte hi wide modal
  (dark-green header, session-year pill settings se, back/X, Esc/backdrop):
  Step 1 class cards 2x2 (9th blue/10th purple/1st teal/2nd orange,
  SSC/HSSC label, asal subject count DB se), Step 2 subject cards 3x3
  (abbreviation tile, naam, full-book pattern marks/time hamari patterns
  table se — na ho to chapter count), Step 3 scheme summary + medium +
  printable sheet. Footer free/Pro strip. Direct URL
  `pairing-scheme.php?class_id=&subject_id=&medium=` preselect karke
  sahi step par khulta hai; baghair JS purana form/summary fallback hai.
  Apni branding/copy. `sw.js` cache v14. **Koi SQL nahi.**
- **Pairing Scheme Colour/B&W download popup (16 Dec):** printable sheet par
  **Download PDF / Print** dabane se chhota modal khulta hai (DOWNLOAD PDF,
  "Colour ya black & white?", free mark / Pro institute naam-logo note,
  mini page preview walay 2 option cards, X/Esc/backdrop band). Colour =
  jaisa screen par; Black & white = print CSS grayscale + safed background
  (kam ink), `afterprint` par class hat jati hai. Sheet polish: institute
  header (logo box + naam pill + address), dark title bar (class + saal
  settings se + ESTIMATED), subject pill, stat boxes (total marks/time/
  MCQ/subjective/chapters — hamaray pattern/bank data se), note box,
  totals bar (MCQ/short/long bank + chapters), footer mark. Estimated note
  barkarar. `sw.js` cache v15. **Koi SQL nahi.**
- Dashboard par Past Papers + Pairing Scheme banners, header/footer links,
  Admin dashboard par Past Papers button + count. `sw.js` cache v10.
- **Umer ke steps:** `git pull` -> phpMyAdmin mein
  `database/update-past-papers.sql` import -> Admin > Past Papers se ek
  free + ek Pro paper add karo (PDF ya link) -> `past-papers.php` filter +
  download check (free guest, Pro baghair subscription lock) ->
  `pairing-scheme.php` har class ka ek subject summary + Pro printable check.

## Past Papers popup flow — verified 18 Dec (IP-2.7)
- `past-papers.php` khulte hi green-header modal: Step 1 class cards
  (chaaron classes; jis class mein papers hain wahan asal "N subjects
  ready" pill, jis mein nahi wahan disabled "Papers jald aa rahe hain" —
  maslan 10th/2nd Year naye syllabus ki wajah se abhi khali ho sakte hain),
  Step 2 subject cards (sirf jin subjects ke papers hain, asal boards
  count + groups, 9 se kam hon to "baaki subjects jald add ho rahe hain"),
  Step 3 board cards (board naam, saal, BISE code) Group I/II buttons ke
  saath — sirf jo group/saal asal mein maujood hai, button seedha wohi
  paper kholta hai. Back/X/Esc/backdrop, class+subject pills.
- **Free limit:** download ke liye login lazmi (taake ginti ho sake).
  Free account default **5 alag papers lifetime** (`past_paper_free_limit`
  Admin > Settings se), Pro (us class ki subscription/institute/admin)
  unlimited, `is_pro=1` papers sirf Pro. Pehle download kiya paper dobara
  khul jata hai, limit nahi khata. Word ka koi dawa nahi (feature nahi hai).
- SQL: `database/update-past-paper-limit.sql` (past_paper_downloads table
  + setting, idempotent). Import se pehle bhi page/download chalta hai,
  bas limit ki ginti nahi hoti. Neeche purana filter/table fallback hai.
- **Umer ke steps:** `git pull` -> phpMyAdmin mein
  `database/update-past-paper-limit.sql` import -> Ctrl+F5 ->
  `past-papers.php` popup class -> subject -> board/group download ->
  free account se 5 ke baad limit message check karo. `sw.js` cache v17.

## Past Paper view page — verified 18 Dec (IP-2.7)
- Board/group button (popup + table) ab seedha download nahi karta,
  `past-paper-view.php?id=` kholta hai: breadcrumb (Back to Boards popup
  step par wapas), title + info pills, left sidebar (paper ki maloomat,
  bara red Download PDF, free limit used/baqi ya Pro unlimited, institute
  naam wala saaf note), right preview panel (toolbar zoom -/+ %, Download
  PDF, blurred "Paper chhupa hai · tap karo" overlay — PDF tap ke baad
  hi load hota hai).
- **Honest:** medium / answer key / bubble sheet / layout toggles NAHI
  lagaye — hamaray past papers admin-uploaded asal board PDFs hain, un par
  ye option kaam nahi karte. Institute naam/logo bhi PDF par nahi lagta,
  sidebar mein saaf likha hai.
- Preview `past-paper-preview.php` se inline milta hai, entitlement
  server-side (login lazmi, Pro paper sirf Pro) aur **preview free limit
  nahi khaata** — limit sirf Download PDF (`past-paper-download.php`
  POST + CSRF) par gini jati hai. External-link paper preview mein asal
  link par redirect hota hai, note page par hai.
- **Koi SQL nahi.** `sw.js` cache v18 (preview/download kabhi cache nahi).
- **Umer ke steps:** `git pull` -> Ctrl+F5 -> Past Papers popup se
  class -> subject -> board/group -> view page par tap karke preview,
  zoom, sidebar limit aur Download PDF check karo -> guest aur Pro paper
  par lock wali shakl bhi dekho.

## Past Paper structured data + PDF/Word — verified 18 Dec (IP-2.7)
- Umer ki hidayat: PDF aur Word dono, paper ka data add karna hai, backend
  bhi banana hai. SQL: `database/update-past-paper-questions.sql`
  (`past_paper_questions`: type mcq/short/long, question_en/ur,
  options_json, correct_option, marks, sort_order; FK cascade, idempotent,
  koi seed/copied sawal nahi).
- **Admin data entry:** Admin > Past Papers > Edit > "Paper ka data":
  counts (MCQ/short/long/total marks), ek ek sawal add/edit/delete,
  upar/neeche reorder, aur **bulk paste import** (format page par likha hai:
  `mcq|EN|UR|A EN|A UR|B EN|B UR|C EN|C UR|D EN|D UR|Correct|Marks`,
  `short|EN|UR|Marks`, `long|EN|UR|Marks`; replace checkbox optional).
  Paper sirf data se bhi ban sakta hai (PDF/link lazmi nahi raha).
- **View page data ke saath:** medium Dual/English/Urdu, Answer key toggle,
  Bubble sheet toggle, Layout Normal/Fit, institute header (free par FREE
  SAMPLE mark, Pro par naam/logo), blurred preview tap-to-view,
  **Download PDF** (`past-paper-print.php`: entitlement + free-limit log,
  phir print window, Save as PDF) aur **Download Word**
  (`past-paper-word.php`: .docx existing builder se, sirf Pro, rozana Word
  limit, free-limit ginti bhi). Asal uploaded PDF ho to woh bhi alag button
  se milta hai.
- **Data na ho to honest shakl:** sirf uploaded PDF preview/download,
  Word button par "data add hone par Word milega", medium/answer-key
  toggles nahi dikhte.
- Entitlement/free limit PDF aur Word dono par lagti hai; preview limit
  nahi khaata. `sw.js` cache v19.
- **Umer ke steps:** `git pull` -> phpMyAdmin mein
  `database/update-past-paper-questions.sql` import -> Ctrl+F5 ->
  Admin > Past Papers > ek paper Edit -> bulk paste se kuch sawal add karo
  -> user page se woh paper kholo -> medium/answer key/bubble/layout
  badlo, tap preview, Download PDF (print) aur Pro se Download Word check
  karo -> data ke baghair walay paper par Word wala note dekho.
- **Colour/Black & white + Making the PDF (16 Dec):** structured paper ke
  Download PDF par pehle Colour/Black & white popup (selected card blue
  border, **Last used** badge, choice `localStorage` mein yaad — pairing
  scheme popup par bhi wohi last-used), phir **Making the PDF** progress
  modal (steps + %, takreeban 1 second, asal PDF browser print se banta
  hai — lambi fake generation nahi), **Cancel** dabao to print/submit
  nahi hota aur free limit bhi nahi khaati. B&W print grayscale + kam ink.
  Uploaded asal PDF par ye popup nahi lagta (us ka rang badal nahi sakta).
  Shared `assets/js/print-flow.js`, `sw.js` cache v20.

## Paper print design board-style — verified 19 Dec (IP-2.8 PDF + 4 print fixes)
- Umer ne download ki hui past-paper PDF bheji, paper waisa hi chahiye:
  login user ke school/college ka naam, logo, shehar paper par aaye.
- Shared `render_paper()` (`includes/paper.php`) board-style ho gaya, is liye
  **structured past paper, ready test, make-test aur MCQ bank** sab par naya
  design hai: Page 1 objective (logo box, institute naam, shehar, OBTAINED
  MARKS box out of objective marks, navy/gold title bar subject·class | title
  | board, Name/Roll/Paper Code/Marks/Time, syllabus line, Urdu note,
  ANSWER SHEET bubble grid, MCQ table D C B A | Questions | No RTL order,
  har cell mein Urdu upar English neeche), Page 2 subjective (Part-I short
  groups Q2/Q3/Q4 attempt any FIVE of eight jab 16+ shorts hon ya pattern
  attempt data ho, Part-II long, English left Urdu right, institute logo ka
  faint watermark), Page 3 answer key (ANSWER KEY · MCQS, For teachers,
  test naam + numbered answers table). Har hissa alag print page.
- Data-driven: obtained/marks objective aur subjective alag, time pattern se
  ya marks ratio se (12 MCQ = 15 min, 48 subjective = 1:45), paper code
  existing code (past paper PP-id), attempt rules pattern/admin data se,
  na ho to board default (short 5/8, past-paper long (a)/(b) pairs attempt
  ek kam). Medium/answer-key/bubble/layout toggles aur Colour/B&W barkarar.
  Free par FREE SAMPLE mark + footer note, Pro par sirf institute branding.
- **Koi SQL nahi.** `sw.js` cache v21.
- **Umer ke steps:** `git pull` -> Ctrl+F5 -> structured past paper kholo
  (profile mein institute naam/logo/shehar set ho) -> preview + Download PDF
  Colour aur B&W dono check karo -> ready test aur make-test paper bhi ek
  ek check karo ke design theek hai aur kuch toota nahi.

## Admin Pairing Scheme Editor — verified 18 Dec (IP-2.7)
- `database/update-pairing-schemes.sql`: `pairing_schemes` (unique
  class+subject+session_year) + `pairing_scheme_rows` (FK cascade),
  MariaDB idempotent, **koi seed/copied data nahi** — data admin khud
  official scheme dekh kar enter karta hai.
- Admin > Pairing Schemes (`admin/pairing-schemes.php`): 36 class/subject
  combos ki list status ke saath (enter hai / estimated chal rahi hai),
  dashboard par count (x/36). Edit form structured fields poochta hai:
  total marks, duration, kitne MCQ + MCQ total marks (per MCQ auto),
  short total/attempt/marks each, long total/attempt/marks each —
  **live calculated total** aur warning agar MCQ+short+long total marks
  se match na kare (save rukta nahi, warning flash mein bhi aati hai).
  Chapter-wise rows dynamic add/remove (section, label, chapters,
  attempt rule, marks), paste-rows import
  (`section|label|chapters|attempt|marks` ek line ek row), kisi doosri
  scheme se copy, delete, active/inactive toggle.
- Public `pairing-scheme.php`: jis subject ki active admin scheme hai
  wahan wohi dikhti hai ("Admin scheme" badge, estimated note nahi) —
  khoobsurat sheet: institute header, dark title bar, subject pill,
  stat boxes (total marks, time, MCQ, short/long attempt), section
  blocks (Q1/Q2/Q3) chapter chips + attempt rule + marks badges ke
  saath, note box, totals bar, footer. Colour/B&W, free par site mark,
  Pro par institute naam/logo. Scheme enter na ho to purani estimated
  fallback saaf label ke saath. Apni branding/copy.
- **Umer ke steps:** `git pull` -> phpMyAdmin mein
  `database/update-pairing-schemes.sql` import -> Admin > Pairing
  Schemes -> ek subject (maslan Class 9 Physics) ki scheme enter karo ->
  public Pairing Scheme par woh subject kholo, sheet + print check karo.
  `sw.js` cache v16.

## Plans page + Go Pro popup — verified 18–19 Dec (E2E + IP-2.4 + IP-2.9)
- `plans.php` naya layout: left heading, narrow Free demo card (Rs 0,
  tick/dash checklist, outline CTA), wide Pro card (blue border, big price,
  bundle tiles 1/2/3/4 classes per-class price ke saath, Best value 4-class,
  feature rows icon+title+desc+tick, full-width CTA, one-time payment
  footnote, trust row). Institute plans section, compare table, how-it-works
  aur FAQ neeche maujood hain. Apni branding/copy, prices Admin > Settings se.
- **Strikethrough/Save pill sirf tab** jab admin Admin > Settings mein
  `price_N_class_regular` set kare (0 = nahi dikhta). **Countdown strip sirf
  tab** jab `early_bird_ends_at` future date set ho — fake countdown nahi.
  Dono naye settings fields hain, SQL nahi chahiye (settings key-value hai).
- **Go Pro popup (logged-in):** 3 steps — (1) class checkbox pills, bundle
  price live auto-calc, owned classes disabled; (2) coupon optional,
  `coupon-check.php` AJAX (login+CSRF, JSON) se validate, classes badlein to
  coupon dobara lagana parta hai; (3) JazzCash/Easypaisa number settings se
  copy button ke saath, payable amount, method + transaction ID + screenshot.
  Form asal `checkout.php` ko submit hota hai — wahi CSRF/validation/pending
  payment/admin approval flow, coupon submit par server dobara validate karta
  hai. Error aaye to checkout page par error + selection wapas dikhta hai
  (screenshot dobara lagana hoga). Guest ko toast + register page.
  Modal accessible: Esc/backdrop/X band, focus trap, aria-modal.
  `checkout.php` direct page fallback ke tor par maujood hai.
- Popup Step 1 screenshot-style refine (16 Dec): centered modal, progress
  segments, class rows (selected pale-blue, unselected par green "+ Rs X"
  incremental pill settings prices se), orange upsell banner (agli class
  add button, sab select hon to hide), bundle tiles, mint summary strip
  (regular/you-pay/you-save sirf jab regular price set ho), footer bar +
  bara Continue. Step 2 payment-method selection: Easypaisa/JazzCash/
  SadaPay/NayaPay/UPaisa/Raast rows — sirf wohi method dikhta hai jis ka
  number Admin > Settings mein set ho (naye fields jazzcash_number,
  easypaisa_number, sadapay_number, nayapay_number, upaisa_number,
  raast_id; purana wallet_number JazzCash/Easypaisa fallback). Coupon
  Step 3 payment details mein merge hai. Checkout backend 6 methods
  accept karta hai. Apni copy, initial icon tiles (copied logos nahi).
- Popup Step 3 screenshot-style refine (16 Dec): method icon top-center,
  "X se payment karo" title, white card rows (AMOUNT coupon ke baad payable /
  PRO FOR classes / ACCOUNT NUMBER + Copy / ACCOUNT TITLE), pale-blue Urdu
  instructions box (apni wording, amount/method/title dynamic), coupon +
  transaction ID, bara Upload screenshot button (file picker, filename +
  preview, submit tab enable hota hai jab screenshot lag jaye). Account title
  Admin > Settings se: `payment_account_title` general + har method ka
  `{method}_title` optional (khaali = general; dono khaali hon to title row
  nahi dikhti). Kisi aur ka number/naam code mein nahi hai.
  `sw.js` cache v13. **Koi SQL nahi.**
- **Umer ke steps:** `git pull` -> Ctrl+F5 -> guest mein `plans.php` dekho
  (Free/Pro cards, Go Pro -> register) -> login karke Go Pro popup: 2 classes
  select (price live), DEMO20 lagao, payment step par number copy + test
  screenshot submit -> dashboard par pending flash -> Admin > Payments mein
  pending payment dekho. Chaho to Admin > Settings mein regular prices +
  early bird end date laga kar strikethrough/countdown bhi check karo.

## PLANNED (abhi bana nahi — invent mat karo ke hai)
1. Email verification (IP-0.6 → IP-5.2) — `email_verified_at` sirf Google Sign-In set karta hai;
   register par verify flow nahi.
2. Asal email bhejna (IP-5.1) — forgot-password code hai, email sirf live par (`mail_from`).
3. Mobile app jaisa experience (Stage 6, IP-6.1 se 6.12) — Umer ne 19 Dec ko haan kaha; IP-6.1 aur
   IP-6.2 se IP-6.11 ban gaye, IP-6.12 (asli phone test, Umer) baqi.
   (Paper edit mode 20 Dec ko ban gaya — waqax gap 4.7.)
5. 9th/10th Tech + Arts subjects + groups (Stage 7, IP-0.9 haan 19 Dec) — abhi bana nahi.
4. Live hosting (IP-0.5 → Stage 4) — Turnstile ka code ban chuka, sirf keys (IP-4.7).
(PRD.md "PLANNED" isi list ke mutabiq — 19 Dec IP-3.1.)

## Pending faislay (Umer ne karne hain — AI ruk kar pooche)
- **19 Dec ko ho gaye:** half book Pro hi rahega (IP-0.8); Tech + Arts subjects add honge (IP-0.9, Stage 7);
  Paper Desk (AI chat se paper) nahi (IP-0.10); mobile app jaisa experience haan (IP-0.7, Stage 6).
- Institute prices final (tajweez: 5 teachers Rs 7,500 early / 12,000 regular;
  15 teachers Rs 15,000 / 25,000, poora session).
- Referral reward 20% cash commission bana diya hai (Phase 2); percent/min
  withdrawal Admin > Settings se badal sakte ho, final confirm karna baqi hai.
- ~~Site ka final naam~~ — **20 Dec: PaperSetter.pk** (IP-0.4, IP-3.3 done).
- Live hosting kab (HTTPS ke baghair PWA install asal users ke liye nahi chalega).
- Method-wise payment numbers + account title Admin > Settings mein (IP-2.2, Umer baad mein dega).
- Database + config + uploads ka backup chalana / weekly reminder (confirm nahi).
- 10 academies ko free demo bhejna (monetization pehla test).

## Kaise continue karein (doc read order)
1. **STATUS.md** (ye file) — kya ho gaya, kya pending.
2. **AGENTS.md** — kaam ke rules.
3. **IMPLEMENTATION-PLAN.md** — aagay ka kaam, task IDs (IP-x.y), ek waqt mein ek.
4. **PRD.md** — product, users, features, scope.
5. **TRD.md** — pinned versions, extensions, stack/auth shartein.
6. **APP-FLOW.md** — screen-by-screen journeys aur locked/error haalat.
7. **DESIGN.md** — design system.
8. **ARCHITECTURE.md** — code structure, flows.
9. **DATABASE.md** — tables, ERD, SQL files, import order.
10. **API.md** — internal endpoints (public REST API nahi hai).
11. **README.md** — XAMPP setup steps aur test checklists.

## Communication
Umer Roman Urdu + English technical terms mein short messages likhta hai.
Jawab usi register mein, short, practical, copy-paste commands ke saath.
Ek waqt mein ek sawal. "next" ka matlab agla phase shuru karo.

## Go Pro class-context preselection — verified 18 Dec (guest/student Go Pro flow + IP-2.4)
- Class/subject (locked chapter samait)/ready-tests/ready-test/syllabus pages
  ke Go Pro links ab `plans.php?go=pro&class_id=N` deep link hain
  (`go_pro_url()` helper): logged-in user ke liye plans par popup seedha
  khul jata hai aur wohi class pehle se select hoti hai (price, bundle
  tiles, footer sab update). Extra click (plans top -> phir Go Pro) khatam.
- Ghalat class_id ignore hota hai; class pehle se Pro ho to toast
  "Ye class pehle se Pro hai" aur popup nahi khulta. Header Go Pro par
  koi preselect nahi (pehle jaisa).
- Guest: Go Pro -> register (`next` sirf apni plans Go Pro URL allow hai,
  open redirect nahi) -> account banne/login ke baad wapas plans popup
  usi class select ke saath. `sw.js` cache v22. **Koi SQL nahi.**
- **Umer ke steps:** `git pull` -> Ctrl+F5 -> Class 9 -> koi subject ->
  locked chapter par Go Pro: popup khula aur 9th select hona chahiye.
  Guest account se bhi yehi flow check karo.

## Go Pro preselect baqi 5 jaghen — verified 19 Dec (Go Pro preselect E2E, free student + guest)
- Audit ki baqi 5 jaghen bhi `go_pro_url(class_id)` deep link par hain:
  past-paper view (saaray Go Pro/Word/PDF buttons), complete file bundle
  (Word button, locked preview, blocked page), pairing scheme (buttons +
  popup footer, class choose karne par link update), paper Word button
  (`word_download_form`, make-test/MCQ bank), blocked pages
  (`download-word.php`, `past-paper-word.php` — class maloom ho to wohi
  preselect). Past papers popup footer bhi class ke hisaab se update hota hai.
- Header/dashboard/pricing Go Pro generic rehta hai (class context nahi).
- `sw.js` cache v24. **Koi SQL nahi.**
- Commit `9bda982`. **Umer ke steps:** `git pull` (PC/GitHub reconciliation
  ho chuki hai, pull safe hai) → Ctrl+F5 karke past paper, bundle, pairing
  aur Word button se Go Pro check karo, popup mein wohi class select honi
  chahiye.

## Header More menu + ready test number box + Half Book Free fix — verified 18 Dec (IP-2.1 half/full Pro + IP-2.5 header audit)
- Desktop header 1280px par toot raha tha (Sign up doosri line par). Institute
  Plan, Complete Files aur Pairing Scheme ab "More" dropdown mein hain
  (guest + logged-in dono; button aria-expanded, bahir click/Esc se band,
  mobile menu mein submenu andar khulta hai). Nav ab ek line (nowrap).
- Ready test cards ka number box ab chapter tests mein chapter number
  dikhata hai (pehle har box mein chapter count "1" tha), two-chapter mein
  range (maslan 1-2), quarter/half/full mein Qtr/Half/Full label.
- **Half Book "Free" ki wajah:** purani seed files (`seed-phase2a.sql`,
  `update-2026-12-12.sql`) har subject ke half book test ko `is_free=1`
  set karti theen, jabke pricing table half/full ko Pro kehta hai — badge
  bhi Free tha aur test baghair Pro khul bhi raha tha. Dono seeds theek
  kar di hain (half ab `is_free=0`; quarter Free rehta hai, pricing mein
  "Free walay kuch" hai).
- **Umer ke steps:** `git pull` → phpMyAdmin mein
  `database/update-ready-test-free-flags.sql` import (mojooda DB ke saaray
  half/full tests Pro ho jayenge, idempotent hai) → Ctrl+F5 → 1280px par
  header ek line + More menu, Ready Tests par chapter number boxes, aur
  Physics 9 Half Book par Pro badge check karo. `sw.js` cache v25.
- Note: SQL dobara import karne se admin ka khud Free kiya hua half/full
  test bhi phir Pro ho jayega.

## Design batch REVERSED (17 Dec 2026)
- Umer ke kehne par design batch commit 0663641 revert kar diya gaya hai. Us se pehle walay 3 fixes (fff1d5d: header More menu, chapter number box, Half Book Pro) barqarar hain.

## ChatGPT admin commits (PC se push) — verified 19 Dec (admin CRUD E2E): modal CRUD + ready-test assignment
- Admin cleanup `88d2fb2` ke baad ChatGPT ne Umer ke PC se **24 commits**
  push kiye, latest `9bfe155` (Improve ready test question assignment
  workflow). Remote `list_commits` se verified (17 Dec): admin modern
  styles/dashboard redesign (`c4b767f`, `bc8a44d`, `bb538d6`), admin
  AJAX/modal CRUD (`e45d322`–`502e44f`, `7e4421e`, layout fix `c14ec7d`),
  subjects class-card filters (`3c6e0e1`–`fb0dc7f`), chapters subject
  cards + modal/AJAX (`b9fa807`–`92636e6`), questions filters/modal/AJAX
  CRUD (`4a3ea21`–`9e9bf9a`), ready-test question assignment workflow
  (`9bfe155`).
- Ye commits GitHub par hain aur reconciliation ke baad PC par bhi hain;
  **Umer ka admin-login visual/XAMPP check pending hai** (admin dashboard,
  classes/subjects/chapters/questions modal CRUD, ready-test assignment).
  Koi naya SQL in commits ke saath record nahi hai.
- Coordination rule: jo AI bhi kaam kare, STATUS.md usi commit mein update
  kare aur kaam GitHub push kare, taake PC aur GitHub ek hi code dekhein.
  Ek waqt mein ek feature par ek AI.

## PC/GitHub reconciliation — done (17 Dec 2026)
- Audit mein mila: ChatGPT ka kaam GitHub par push ho chuka tha (upar walay
  24 commits), lekin PC par 23 `database/` SQL files deleted (uncommitted),
  `node_modules/` (1,303 files) untracked, aur Vite/Tailwind setup shuru
  (`package.json`/`vite.config.js` tracked, `assets/css/tailwind.css` +
  `package-lock.json` untracked) — plain-PHP/no-npm rule ke khilaf.
- Umer ki approval se reconciliation: Desktop par backup zip
  (`my_futre-backups\my_futre-backup-2026-12-17_121417.zip` — DB dump +
  `config.php` + `uploads/`), 23 SQL files restore, `node_modules/`
  `.gitignore` mein, fetch + fast-forward merge baghair conflict, home/plans
  pages 200 aur changed PHP files lint-clean. **PC aur GitHub level hain,
  pull safe hai.**
- Ye faislay ho gaye (18 Dec): Vite/Tailwind/Vue hata diya (IP-1.1), `.gitignore` + uploads
  guards commit (IP-1.2), `tailwind.css`/`package-lock.json` local-only.

## Pending checklist — Umer (19 Dec 2026)
1. **IP-2.2:** Admin > Settings mein method-wise payment numbers + payment account title.
1a. **Live par is tarteeb se import:** `database/update-smart-syllabus-2027.sql` → `update-cs9-new-book-2027.sql` →
   `update-smart-syllabus-2027-class11.sql` → `update-smart-syllabus-2027-class12.sql` →
   `update-smart-syllabus-2027-class9.sql` → `update-pairing-islamiyat11-2027.sql` →
   `update-general-science-9.sql` → `update-general-science-10.sql` → `update-ethics-9.sql` →
   `update-institute-profile.sql` (sab local ho chuki, 20 Dec).
   Ab chaaron classes ka Smart Syllabus 2027 aur official pairing hai (Tarjuma-tul-Quran ka PECTAA ne nahi diya).
1b. **TO DO — naye subjects (data abhi nahi, Stage 7):** PECTAA 14.11.2026 notification mein in ka Smart
   Syllabus + pairing + model paper hai, magar site par subject hi nahi (General Science 9, 10 aur Ethics 9 ab done, 20 Dec):
   - **Masihi Taleem 9** (lazmi, 100 marks, 3 ghante; har baab ka ek sabaq nikla: baab 1-3 sabaq 3, baab 4-6
     sabaq 4). **Umer ne abhi chhoda (20 Dec)** — kitab ki fehrist/text chahiye.
   Subject + chapters + sawal aayein to smart syllabus/pairing PDF se dal jayega (PDF:
   pectaa.edu.pk ALP-Notification-14.11.2026-1255).
2. **Sirf insaan wale tests:** asal phone (Android Chrome + iPhone Safari), asal Google login,
   asal JazzCash/Easypaisa payment → admin approve, asal printer par print, PWA install (live HTTPS).
3. ~~Admin form actions~~ — **done 19 Dec** (automated, upar "Admin CRUD automated"). Umer chahe to
   ek dafa Chapters mein maujood number de kar error dekh le aur classes.php se Logout kar ke dekh le.
4. ~~Go Pro preselect 5 jaghen~~ — **done 19 Dec** (automated, upar "Go Pro preselect 5 jaghen").
5. Urdu/Tarjuma/Islamiyat sawal ka human spot-review (MCQ + subjective).
6. Faislay: institute prices, referral % final, live hosting kab, backups,
   `X-Powered-By` header chhupana. (Site ka naam = PaperSetter.pk, 20 Dec; Go Pro contrast IP-6.11 mein theek.)
