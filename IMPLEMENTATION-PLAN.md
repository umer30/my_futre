# IMPLEMENTATION-PLAN.md — Aagay ka kaam, choti choti tasks mein

> Pehle [STATUS.md](STATUS.md) parho. STATUS = **jo ho chuka** (log).
> Ye file = **jo karna hai**, is tarteeb mein, ek waqt mein ek task.
> Last updated: **18 Dec 2026**

## Kaise use karein
- AI ko ek waqt mein **sirf ek task ID** do: "IP-2.3 karo".
- Har task: kaunsi files, "done" ka matlab, SQL hai ya nahi.
- Task khatam → STATUS.md update + yahan `[x]` + commit/push → Umer XAMPP par test.
- Task jo "⛔ Faisla" par ruka hai, us par AI kaam **nahi** karega jab tak Umer jawab na de.
- Naya idea aaye to pehle yahan task likho, phir banao. Jo is list mein nahi, wo scope se bahar hai.

---

## Stage 0 — Faislay (Umer, koi code nahi)

| ID | Faisla | Kis cheez ko rokta hai |
|---|---|---|
| [x] IP-0.1 | Vite/Tailwind/Vue — **hata do** (Umer, 18 Dec 2026) | IP-1.1 |
| [ ] IP-0.2 | Institute prices final | IP-3.2 |
| [ ] IP-0.3 | Referral % aur minimum withdrawal final | IP-3.2 |
| [x] IP-0.4 | Site ka final naam — **PaperSetter.pk** (20 Dec) | IP-3.3 |
| [ ] IP-0.5 | Live hosting kab aur kahan (PHP/MariaDB versions TRD.md se milane hain) | Stage 4 |
| [ ] IP-0.6 | Email verification abhi chahiye ya live ke baad? (Turnstile code ban chuka, sirf keys) | Stage 5 |
| [x] IP-0.7 | Mobile app-jaisa experience — **haan** (Umer, 19 Dec 2026): naya Stage 6 list. Paper edit (purana Phase C) Umer ne 20 Dec ko maanga — **ban gaya** (`paper-edit.php`) | Stage 6 |
| [x] IP-0.8 | Half book ka pehla half Free? — **nahi**, half book poora Pro rahega (Umer, 19 Dec 2026) | koi kaam nahi |
| [x] IP-0.9 | 9th/10th ke Tech + Arts subjects (~37) add karne hain? — **haan** (Umer, 19 Dec 2026) | Stage 7 |
| [x] IP-0.10 | "Paper Desk" (chat se paper, AI kharcha) chahiye? — **nahi** (Umer, 19 Dec 2026) | koi kaam nahi |

## Stage 1 — Repo saaf (chhote, safe kaam)

- [x] **IP-1.0 PC ka kaam GitHub par** (done 18 Dec: `6a7a574`, `176031a`) — "Security + load hardening" (18 Dec) PC par hai lekin
  GitHub `main` (`449fb2f`) par nahi. Pehle woh commit + push karo, warna PC aur GitHub phir alag.
  Done: `git status` saaf, GitHub par STATUS mein security section. SQL: nahi (import IP-2.1 mein).

- [x] **IP-1.1 Vite/Tailwind faisla lagu karo** — hata diya (18 Dec 2026)
  - "Hatao": `package.json`, `vite.config.js`, `assets/css/tailwind.src.css`,
    `assets/css/modern-ui.css`, `assets/js/modern-ui.js`, `assets/build/` delete; `.gitignore` se `node_modules/` rehne do.
  - "Rakho": versions exact pin, `package-lock.json` commit, TRD.md update.
  - Done: `grep -r "modern-ui\|tailwind"` sirf intended jaghon par; site pehle jaisi. SQL: nahi.
- [x] **IP-1.2 PC ki uncommitted files** (done 18 Dec: `2d3bb99`, `.impeccable/` ignore `58ae0df`) — `.gitignore`, `uploads/.htaccess`, `uploads/index.html`
  commit karo (uploads guard GitHub par bhi ho). `tailwind.css`/`package-lock.json` IP-1.1 ke hisaab se.
  Done: `git status` PC par saaf. SQL: nahi.
- [x] **IP-1.3 TRD versions bharo** (done 18 Dec: PHP 8.2.12, MariaDB 10.4.32, Apache 2.4.58) — Umer ka `php -v` + phpMyAdmin "Server version" TRD.md table mein.
  Done: "Target" column mein asal number. SQL: nahi.

## Stage 2 — Pending user-tests (naya feature nahi, sirf check + fix)

Har task = Umer XAMPP par STATUS.md ke us section ke "check" steps chalaye;
error aaye to exact message → AI sirf wahi fix kare.

- [x] **IP-2.1 SQL imports confirm** (verified 18 Dec raat; `update-auth-security.sql` bhi import ki) — past-paper 4 files + `update-ready-test-free-flags.sql`
  + `update-security-hardening.sql` (DATABASE.md wala order). Done: DATABASE.md ki verification queries sahi number dein.
- [ ] **IP-2.2 Payment settings** — Admin > Settings mein asal wallet numbers + account title.
  Done: Go Pro popup mein sirf set methods dikhen.
- [x] **IP-2.3 Navigation (nav.js)** (verified 18 Dec raat, headless Edge 1280 + 390, 0 errors) — index → class → subject → tests → paper, Back/Forward, mobile 390px.
- [x] **IP-2.4 Go Pro guest popup + offer countdown** (verified 18 Dec raat) — guest → register → wapas popup; `early_bird_ends_at` set karke timer.
- [x] **IP-2.5 Design review phases 1–5 + site polish + home font** (automated audit 18 Dec raat, dark-mode fixes) — har page 1440 aur 390 par, light/dark.
- [x] **IP-2.6 Admin redesign** (19 admin pages audit 18 Dec raat, assign page dark fix) — layout, questions, subjects, chapters pages.
- [x] **IP-2.7 Past papers** (verified 18 Dec raat, admin + free + Pro + pairing editor) — popup flow, view, PDF/Word, free limit 5, pairing scheme editor.
- [x] **IP-2.8 Paper print** (verified 18-19 Dec, PDF fixes) — board-style print, A4, Urdu font, answer key.
- [x] **IP-2.9 Plans/checkout/coupon/referral/institute end-to-end** (verified 19 Dec, timezone fix) — test account se payment →
  admin approve → Pro khula → referral reward → refund → wapas lock.
- [x] **IP-2.9b Security hardening** (verified 19 Dec, 29/29, koi code change nahi) — STATUS ke curl/limit checks: 6 ghalat login, coupon 429,
  ghalat join code limit, honeypot; `http://localhost/my_futre/STATUS.md` aur `/database/` par 403.
- [x] **IP-2.10 STATUS.md saaf karo** (done 19 Dec) — jo pass ho gaye un ke "user-test pending" hata kar "verified (date)".

> Stage 2 khatam honay tak **naya feature shuru mat karo** — 20+ features test ke intezar mein hain.

## Stage 3 — Docs sync (chhote)

- [x] **IP-3.1 PRD.md "PLANNED" section** STATUS ke mutabiq rakho (har naye faislay par). — 19 Dec sync done; aagay har faislay par dobara.
- [ ] **IP-3.2 Prices/referral** settings mein lagao (IP-0.2, IP-0.3 ke baad). SQL: shayad settings update file.
- [x] **IP-3.3 Naam badlo** (20 Dec, PaperSetter.pk, sw v60) — header, footer, manifest, `<title>`, paper header, docs. `sw.js` CACHE_VERSION barhao.

## Stage 4 — Live hosting (IP-0.5 ke baad)

- [ ] **IP-4.1 Hosting check** — PHP ≥ 8.0, MariaDB ≥ 10.2.7, extensions (TRD.md section 2), HTTPS.
- [ ] **IP-4.2 Deploy** — code upload, `config.php` server par, SQL import order (DATABASE.md), `uploads/` writable + `.htaccess`.
- [ ] **IP-4.3 Admin** — `create-admin.php` se admin, phir file delete.
- [ ] **IP-4.4 Google Sign-In** — live domain Google console mein add, `google_client_id` setting.
- [ ] **IP-4.5 Backup** — DB + `config.php` + `uploads/` ka weekly backup chalu.
- [ ] **IP-4.6 PWA** — HTTPS par install test (Android Chrome).
- [ ] **IP-4.7 Turnstile keys** — Cloudflare se site/secret key, Admin > Settings mein lagao;
  `config.php` mein `trusted_ip_header` agar Cloudflare proxy ke peeche ho.

## Stage 5 — PLANNED features (IP-0.6 ke baad)

- [ ] **IP-5.1 Email bhejna** — live server ka mail setup (`mail_from`), forgot-password ka asal email test.
- [ ] **IP-5.2 Email verification** — register par token, `email_verified_at` set; nayi table `update-email-verify.sql` (idempotent).

### Smart Syllabus module (22 Dec 2026)
- [x] **SS-1** Public page `smart-syllabus.php` (class → subject → chapters, share, viewer) + `smart-syllabus-file.php`.
- [x] **SS-2** `admin/smart-syllabus.php` (rows CRUD + PDF upload) + `update-smart-syllabus-files.sql`.
- [x] **SS-3** Links (header, footer, home, dashboard, admin nav), nav.js, offline list, sw v79, docs.
- [ ] **SS-4** Umer: SQL import + PECTAA official PDFs upload + XAMPP par check (phone bhi).

### Passing Tips 2027 (22 Dec 2026, `PASSING-TIPS-MODULE.md`)
- [x] **PT-1** Tables `update-passing-tips.sql` + seed generator `database/tools/build-passing-tips.php` → `update-passing-tips-seed.sql` (24 subjects).
- [x] **PT-2** `includes/passing-tips.php` plan hisaab + CLI test (§3: 2nd Year CS 32 / 59 / 75, fixture 24/24).
- [x] **PT-3** `passing-tips.php` (class → subject → 3 plan tabs / tips mode) + `passing-tips-pdf.php` (Pro A4).
- [x] **PT-4** Links (header, footer, home, dashboard, Smart Syllabus), nav.js, offline list, sw v87, docs.
- [ ] **PT-5** Umer: 2 SQL import + XAMPP par check (phone bhi).
- [ ] **PT-6** *(optional)* `admin/passing-tips.php` — groups / items edit.

## Stage 6 — Mobile app jaisa experience (Umer ki list, 19 Dec 2026)

> Har task alag phase: build → automated test (headless Edge 390 + 1280, light/dark) → STATUS →
> Umer confirm → agla. Server-side entitlement wahi rahega; Pro sawal browser ko pehle se nahi jayenge.
> Har CSS/JS change par `sw.js` CACHE_VERSION barhao. Print paper style kabhi na toote.

| Task | Kya hoga | Abhi (19 Dec) |
|## Stage 7 — 9th/10th Tech + Arts subjects (IP-0.9 haan, 19 Dec 2026)

> Naam/list board ke official syllabus se, kisi site se copy nahi. Data (sawal) wala kaam Umer ne
> baad mein rakha hai — is liye pehle structure, phir chapters, sawal sab se aakhir mein.

- [ ] **IP-7.1 Subject groups** — 9th/10th par Compulsory / Science / Tech / Arts groups (DB column ya
  mapping, idempotent `database/update-subject-groups.sql`), class page par group-wise subjects.
- [ ] **IP-7.2 Subjects add** — Tech aur Arts subjects (9th ~19, 10th ~18) official naamon ke saath;
  jin subjects ke chapters/sawal nahi unpar "sawal pending" (abhi bhi ye label hai), koi fake data nahi.
- [ ] **IP-7.3 Chapters** — har naye subject ke chapters board syllabus se (Umer/teacher list de ya
  verify kare).
- [ ] **IP-7.4 Sawal + ready tests** — data wala kaam (Umer ne baad mein rakha).
- Note: schedule ke groups (subjects group-wise tick + same din wale subjects) IP-7.1 ke baad.

**Baqi ideas** (19 Dec ki waqax gap list se, 22 Dec ko file hatate waqt yahan laaye — PLANNED nahi, Umer ka
faisla; shuru se pehle dobara check karo ke ban to nahi gaya):
- Full book MCQ test (50 / 100 MCQs, har chapter se, har dafa naya set).
- "Board paper · apni scheme": poora pairing paper khule, MCQ / short / long aur choice badlo.
- Tarjuma-tul-Quran / Pak Studies: chapter-wise do sets.
- Category-level "Complete file" (saare tests ek file) + category page par "syllabus of all tests".
- Paper screen par zoom − / + aur page count.
- Locked feature par signup popup (faide + "Sign up free").
- Schedule ka Word (Pro).
- Alag Service Policy page; footer mein apne social links (YouTube / Facebook / WhatsApp channel).

---|---|---|
| [x] IP-6.1 | Phone par neeche tab bar: Home · Classes · Apna test · Dashboard | **done 19 Dec** (automated 21/21, sw v46) — Umer confirm pending |
| [x] IP-6.2 | Bina refresh navigation baqi saare pages par bhi (Make Test, MCQ Bank, Past Papers, Dashboard…) | **done 19 Dec** — 19 pages; `<main>` scripts swap ke baad chalti, listeners saaf (automated 28/29, sw v47) — Umer confirm pending |
| [x] IP-6.3 | Skeleton loading: tap par khaali safed screen kabhi nahi | **done 19 Dec** — 200ms ke baad cards/paper/text khaaka (automated 17/17, sw v48) — Umer confirm pending |
| [x] IP-6.4 | Saare popups neeche se slide hon, swipe down se band | **done 19 Dec** — 5 popups phone par bottom sheet, `sheet.js` swipe (automated 37/37, sw v49) — Umer confirm pending |
| [x] IP-6.5 | Android Back button pehle popup band kare, page na chhode | **done 19 Dec** — 5 popups + phone menu, steps par pehle step wapas (automated 31/31, sw v50) — Umer confirm pending |
| [x] IP-6.6 | Aage/peeche jaane par slide animation | **done 19 Dec** — link = daayen se, Back = baayen se, tab bar = fade (automated 16/16, sw v51) — Umer confirm pending |
| [x] IP-6.7 | Paper page par phone mein neeche PDF · Word · Options bar | **done 19 Dec** — 4 paper pages, Options = sidebar bottom sheet (automated 26/26, sw v52) — Umer confirm pending |
| [x] IP-6.8 | Har tap par foran press effect, koi delay nahi | **done 19 Dec** — sab links/buttons/cards, touch ~35–50ms, scroll par nahi (automated 17/17, sw v53) — Umer confirm pending |
| [x] IP-6.9 | Install karne par app jaisa: icon ke shortcuts, browser bar nahi | **done 19 Dec** — 4 shortcuts + apne icons, `id`, `launch_handler`, status bar header ke rang ki, iPhone status bar `default` (automated 27/27, sw v54) — asli phone par Umer confirm pending |
| [x] IP-6.10 | Offline mein bhi pichle khule pages dikhen (sirf public pages) | **done 19 Dec** — server `X-TS-Offline: public` (sirf guest + 15 public pages), SW `test-series-pages` (max 40), logout par saaf, `offline.html` par saved list, offline patti (automated 27/27, sw v57) — asli phone par Umer confirm pending |
| [x] IP-6.11 | Speed: Lighthouse mobile 90+ | **done 20 Dec** — 21 pages: Accessibility/Best Practices/SEO 100, Performance 98–100 (bundles 93–99); labels, headings, contrast, font preload, forced reflow, font cache, gzip (localhost XAMPP; live par dobara naapna) |
| [ ] IP-6.12 | Umer asli phone (Android + iPhone) par test kare | sirf insaan |

---

## Scope se bahar (PRD.md)
Online payment gateway, native app, live classes, OMR/result, doosre boards,
English-only curriculum. Inke liye task mat banao jab tak Umer na kahe.
