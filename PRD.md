# PRD.md — Product Requirements

> Current state ke liye pehle [STATUS.md](STATUS.md) parho. Ye file product ki
> definition hai; DONE vs PLANNED ki asal list STATUS.md mein hai.

## Problem
Punjab Board ke teachers/institutes ko har chapter ke tests haath se banane mein
waqt lagta hai. Tayyar chapter-wise tests, MCQ bank aur print-ready paper
(Dual/English/Urdu medium, answer key, bubble sheet) ek jagah chahiye.

## Value proposition
Class 9, 10, 1st Year, 2nd Year — 39 subjects, 481 chapters, har chapter ke
ready tests + 10 MCQ. Paper 2 minute mein, institute ke naam/logo ke saath,
print ya Word mein.

## Users / roles (`users.role`)
| Role | Kaun | Kya karta hai |
|---|---|---|
| `institute` | Academy owner | Paper apne naam se, Institute Plan owner (join code se teachers ko Pro) |
| `teacher` | Subject teacher | Ready tests, apna paper, MCQ bank, schedule |
| `student` | Talib ilm | Free chapters, MCQ practice, Pro se poora access |
| `admin` | Umer | Payments approve, content CRUD, settings, support inbox |

## Core journeys
1. **Free demo:** Home → class → subject → pehle 2 chapters free → paper dekho/print.
2. **Ready test:** Class → subject → category (chapter/two-chapter/quarter/half/full)
   → paper preview (medium, answer key) → print/PDF/Word (Pro) / WhatsApp share.
3. **Apna test:** Make Test wizard: subject → chapters → pattern (MCQ/short/long
   counts, medium) → generate → paper.
4. **Pro khareedna:** Plans → class/bundle select → JazzCash/Easypaisa par payment
   → transaction ID + screenshot upload → admin approve → subscription active.
5. **Support:** har page par neeche daayein gol button → **chat panel** page ke upar khulta hai
   (alag page nahi; guest ko "free account banayein") → message / screenshot / camera tasveer →
   admin reply → panel khula ho to har 5 sec mein jawab aa jata hai. Purani baatein `support.php` par.
6. **Admin:** Payments queue approve/reject, questions import (CSV), ready tests
   banana, settings (prices/wallet/validity), support inbox, users.

## Functional requirements (DONE)
- Catalogue: 4 classes × 9 subjects, chapters Free/Pro badge ke saath.
- Entitlement: pehle 2 chapters/subject free; Pro subscription per class/bundle;
  server-side check har paper/MCQ/Word par.
- Paper: institute naam/logo, Name/Roll/Section/Date, marks/time, bubble sheet,
  Dual/English/Urdu, answer key toggle, free par watermark.
- Institute profile (Dashboard > Branding, 20 Dec): naam, shehar, address, phone, logo, **paper ke neeche apni
  line** (max 150; paper + Word ke aakhir mein, print par page nahi barhta), live preview. Pro par naam/logo kul
  3 dafa badal sakte hain (Admin > Settings `brand_change_limit`, 0 = had nahi; pehli dafa lagana count nahi;
  free par had nahi; server-side check); Admin > Users se ginti reset.
- Paper Save + History (21 Dec): paper par Save (sidebar, toolbar, phone bar) — isi browser mein aakhri 5 tests
  (localStorage, account-wise); account menu > History popup mein class-wise cards, wahan se paper dobara kholo
  ya hatao. Server par kuch save nahi hota (DB wali list Dashboard > Mere papers).
- Past Papers flow (21 Dec): board/group chunne par "Paper ban raha hai" loader phir paper; paper page par
  board/group badalne ka dropdown, Save (History), "Back to Boards" = popup board step.
- Pairing Scheme viewer (21 Dec): subject chunte hi poori sheet (official marks/time, MCQ chapter table, short
  question cards, totals bar), neeche sticky Back · Download PDF; PECTAA scheme na ho to "Estimated".
- MCQ Bank single (15) / multi chapter (up to 30), OMR-style grid.
- Syllabus Division (quarter/half/full chapter groups).
- Smart Syllabus (PECTAA ALP, 20 Dec, Class 9 ke 10 (General Science samet; Ethics mein sirf "kuch nahi nikala" note), Class 10 ke 10 (General Science samet), 1st Year ke 8 aur 2nd Year ke 8 subjects / Exam 2027; Tarjuma-tul-Quran ka PECTAA ne nahi diya; Class 9 Computer naye book ke 9 units par): Syllabus page par nikale chapters/topics, Make Test + MCQ Bank mein "Smart Syllabus 2027" button, Ready Test par switch — teeno 20 Dec se default on (teacher band kar sakta hai); poore nikale chapters paper se server-side hat-te hain, topic-level sirf dikhaya jata hai.
- Test Schedule (21 Dec): Ready (poora session) | Manual (start/end) → dates (Sunday/Saturday off, sarkari chhuttiyan,
  vacation) → 4 patterns ("needs N days") → subjects → live preview; sirf asal ready tests, save + saare tests PDF.
- My Teachers (21 Dec, Institute Plan owner): teacher account khud banao (naam + username + password, email zaroori
  nahi), har teacher ki classes/subjects, access badlo, password badlo, remove; teacher limit; login "Email ya
  username"; teacher ki hadd server-side.
- My Ready Schedule (21 Dec, Pro): apni dates wale saved schedules class-wise (sirf Pro classes), har schedule ke
  saare tests ek PDF (cover + har test ka paper us din ki date ke saath), delete; free = "No class yet" + Go Pro.
- E-Sheet builder (21 Dec): Maths (34 pages) / Science (26 pages) answer book, title page (roll no / paper code
  bubbles, date, hidayat English + Urdu), 9 colour themes, header preview, Download PDF; Free = site mark, Pro = institute.
- Word download Pro-only, rozana limit (default 5, Admin > Settings `word_daily_limit`; `downloads` table se count).
- Manual payment + screenshot (private storage), duplicate transaction check.
- Support chat threads, image attach, unread badges, admin close/reopen; har page par chat panel (20 Dec).
- PWA install + offline page; dark mode.
- Admin CRUD: classes, subjects, chapters, questions, patterns, ready tests + question
  assignment, coupons, institutes + leads, past papers, pairing schemes, smart syllabus (rows + PDFs), users, settings,
  support inbox, reports + CSV.
- Baad ke phases: Institute Plan, Teacher Referral, coupons, past papers, pairing scheme,
  Complete File bundles, Google Sign-In, security hardening, forgot password — sab ban chuke
  aur Stage 2 (18–19 Dec 2026) mein automated verify ho chuke (STATUS.md). Sirf insaan wale
  tests baqi: asal phone, asal Google login, asal payment, printer, PWA install.

## PLANNED (abhi nahi hai)
> 19 Dec 2026 sync (IP-3.1): STATUS.md "PLANNED" ke mutabiq. Har item kisi faislay (Stage 0) par
> ruka hai — tarteeb [IMPLEMENTATION-PLAN.md](IMPLEMENTATION-PLAN.md) mein. Jo yahan likha hai woh
> **bana nahi**; isay DONE mat samjho.
- **Email verification** (IP-0.6 → IP-5.2): `users.email_verified_at` column hai, lekin sirf
  Google Sign-In use set karta hai. Email/password register par token bhejna + verify page nahi bana.
- **Asal email bhejna** (IP-5.1): forgot-password ka code ban chuka (local par reset link test hua),
  lekin email sirf live server par jayegi — HTTPS `base_url` + `mail_from` setup baqi.
- **Mobile app jaisa experience** (Stage 6, IP-6.1–6.12, Umer 19 Dec: haan): phone tab bar, baqi pages
  bina refresh, skeleton, bottom-sheet popups + Back button, slide animation, paper page bottom bar,
  press effect, manifest shortcuts, offline pichle public pages, Lighthouse 90+. IP-6.1–6.11 ban chuke,
  6.12 (asli phone test) baqi.
- **Live hosting** (IP-0.5 → Stage 4): deploy, `create-admin.php`, Google console mein live domain,
  weekly backup, PWA install test, Cloudflare Turnstile keys (Turnstile ka code ban chuka, keys
  khaali = band).

## Non-functional
- Plain PHP + MariaDB, koi dependency nahi; XAMPP par offline bhi chale.
- Urdu text sahi render ho (utf8mb4, Nastaliq fallback, line-height).
- Mobile responsive; paper A4 print saaf.
- Security: CSRF, prepared statements, output escaping, login throttling,
  rate limits + anti-bot (`includes/security.php`), private uploads, server-side entitlement.
- Live hosting par HTTPS lazmi (PWA install ke liye).

## Pages (actual files)
> 18 Dec 2026 ko repo se mila kar update. Kaun sa page kahan le jata hai: [APP-FLOW.md](APP-FLOW.md).

**Catalogue / paper:** `index.php`, `class.php`, `subject.php`, `ready-tests.php`,
`ready-test.php`, `mcq-bank.php`, `make-test.php`, `syllabus.php`, `bundles.php`
(Complete Files), `download-word.php`.
**Past papers / pairing:** `past-papers.php`, `past-paper-view.php`,
`past-paper-preview.php`, `past-paper-download.php`, `past-paper-print.php`,
`past-paper-word.php`, `pairing-scheme.php`, `smart-syllabus.php` + `smart-syllabus-pdf.php` (apni PDF, Pro par institute logo) + `smart-syllabus-file.php`
(public Smart Syllabus 2027: class → subject → excluded chapters/topics, official PDF, share),
`model-papers.php` + `model-paper-file.php` (Model Papers 2027: official PECTAA PDFs, folder-driven, free; admin read-only status `admin/model-papers.php`),
`passing-tips.php` + `passing-tips-pdf.php` (Passing Tips 2027: pairing se Weak / Average / Topper plan, kam se kam chapters; page free, A4 PDF sirf Pro).
**Tools:** `schedule.php`, `e-sheet.php`.
**Plans / payment:** `plans.php`, `checkout.php`, `coupon-check.php` (AJAX),
`institute.php`, `referral.php`.
**Account:** `login.php`, `register.php`, `logout.php`, `google-auth.php`,
`forgot-password.php` + `reset-password.php` (token link, 1 ghanta; email live
server ke mail setup par jati hai), `dashboard.php`, `create-admin.php` (sirf pehla admin).
**Support:** `support.php`, `support-chat.php` (panel JSON), `support-poll.php`, `support-image.php`.
**Baqi:** `policy.php`, `offline.html`.
**Admin (`admin/`):** `index.php`, `payments.php`, `payment-file.php`, `users.php`,
`classes.php`, `subjects.php`, `chapters.php`, `questions.php`, `import-questions.php`,
`patterns.php`, `ready-tests.php`, `ready-test-questions.php`, `past-papers.php`,
`pairing-schemes.php`, `smart-syllabus.php`, `coupons.php`, `institutes.php`, `referrals.php`,
`reports.php`, `support.php`, `settings.php`.

## Free vs Pro
- Free: har subject ke pehle 2 chapters, unke ready tests/MCQ, watermark wala paper.
- Pro: saaray chapters, full-book tests, Word download, baghair watermark.
- Prices/settings Admin > Settings se; early-bird/bundle `bundle_price()` se.

## Out of scope (abhi)
Online payment gateway, mobile native app, live classes, result checking/OMR scan,
doosray boards (sirf Punjab Board), English-only curriculum.

## Success criteria
- Pehla test: 10 academies ko free demo → 2 paid (Institute/Pro).
- Har chapter mein sawal maujood (MCQ + short/long seed 16 Dec 2026 se).
- Payment approve honay par user ko baghair rukawat Pro mil jaye.
- Paper print bilkul saaf A4 aaye, Urdu sahi dikhe.
- Complete Files (`bundles.php`): subject/class complete file (MCQ+short+long, answer key), free preview 2 chapters/subject, Pro full + subject Word.
- Test Papers (`test-papers.php`, waqax §22): Smart Syllabus 2026–27 ki test series (chapter-wise / combined / half / full / term) — sawal PECTAA PDFs se, hamare paper format mein, PECTAA logo / doosri site ka footer nahi; user ka apna school naam/logo. Free (view, Print/PDF, Word), answer key nahi, edit nahi; question bank se alag. Phase 1: English 9th (14 papers). Phase 2: Physics, Chemistry, Biology, Computer 9th (82 papers) English + Urdu, page par medium switch (English / اردو / Dual) aur Word usi medium mein. Phase 3: Urdu 9th (13 papers) poora RTL (Urdu labels, یا, Word bhi RTL); Tarjuma-tul-Quran 9th (30 papers), ayat tasdeeq shuda Quran text se (hawale ke zariye, haath se type nahi), Naskh font; Islamiyat 9th (13 papers), ahadith tasveer se type aur check. Phase 4a: English 10th (9 papers). Phase 4b–4e: Physics + Chemistry + Biology + Computer 10th (24 + 24 + 21 + 14 papers, English + Urdu). Phase 4f: Urdu 10th (11 papers, poora RTL). Maths 9th aur 10th ke baqi subjects planned.
- Past Papers (`past-papers.php`): class/subject/board/group popup, admin-added PDF/external link ya structured sawal data (koi fake seed nahi). Data ho to view page par medium/answer key/bubble/layout, institute header, Print/PDF + Word (Pro, rozana limit); data na ho to sirf PDF aur Word par saaf note. Free account default 5 papers, Pro unlimited, preview limit nahi khaata.
- Paper edit mode (`paper-edit.php`, 20 Dec): bana hua paper (ready test, apna test, MCQ bank, dashboard se) kholo, kisi sawal par tap karo → doosre khule chapter se list mein se chuno, random badlo, text edit (sirf is paper mein, bank nahi), hatao, "asal paper wapas". Har action server par check (malik, same subject/type, chapter entitlement); print/PDF/Word mein edited paper. Had (20 Dec): us class ka Pro = jitne chaho; free account / guest = har paper ke 2 sawal (Admin > Settings `paper_edit_free_limit`, 0 = band), had par Go Pro.
- Pairing Scheme (`pairing-scheme.php`): Admin > Pairing Schemes editor se har class/subject ki asal scheme enter hoti hai (total marks, MCQ count/marks, short/long total+attempt+marks each, chapter-wise rows); jis subject ki scheme enter na ho wahan estimated weightage fallback (saaf label). Official PECTAA scheme 2027 SQL se dali (20 Dec): Class 9 ke 9 subjects (General Science samet), Class 10 ke 9 (General Science samet), 1st Year ke 8, 2nd Year ke 8. Summary free, printable sheet free par site mark, Pro par institute naam/logo, colour/B&W.
