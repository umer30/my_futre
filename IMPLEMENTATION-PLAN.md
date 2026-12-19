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
| [ ] IP-0.4 | Site ka final naam | IP-3.3 |
| [ ] IP-0.5 | Live hosting kab aur kahan (PHP/MariaDB versions TRD.md se milane hain) | Stage 4 |
| [ ] IP-0.6 | Email verification abhi chahiye ya live ke baad? (Turnstile code ban chuka, sirf keys) | Stage 5 |
| [ ] IP-0.7 | Nav phases B/C/D (modal system, paper edit, skeletons) chahiye ya nahi | Stage 6 |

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
- [ ] **IP-3.3 Naam badlo** (IP-0.4 ke baad) — header, footer, manifest, `<title>`, paper header, docs. `sw.js` CACHE_VERSION barhao.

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

## Stage 6 — Nav phases (IP-0.7 ke baad, sirf agar haan)

- [ ] **IP-6.1 B: modal system** · [ ] **IP-6.2 C: paper edit (swap/delete)** — Pro sawal browser ko pehle se mat bhejo (AGENTS rule) · [ ] **IP-6.3 D: skeletons**

---

## Scope se bahar (PRD.md)
Online payment gateway, native app, live classes, OMR/result, doosre boards,
English-only curriculum. Inke liye task mat banao jab tak Umer na kahe.
