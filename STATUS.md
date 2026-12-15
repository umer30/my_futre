# STATUS.md — SAB SE PEHLE YE PARHO (AI / Developer)

> **Rule:** Har phase ya fix ke saath ye file usi commit mein update karo.
> Last updated: **15 Dec 2026**

## Ye site kya hai
Punjab Board test-series / paper-generator site (WAQAX-style flow, apna naam "Test Series",
apni wording). Classes **9, 10, 1st Year, 2nd Year** — institutes, teachers aur students
ke liye printable ready tests, MCQ bank aur apna paper banana.

## Stack
- Plain **PHP 8 + PDO**, **MariaDB** (XAMPP), vanilla HTML/CSS/JS.
- Koi framework, Composer, npm ya CDN nahi. PWA: `manifest.webmanifest` + `sw.js`.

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

## PUSHED, lekin user-test abhi pending
- **Royal-blue restyle + dark mode + PWA** (14 Dec push): Umer ko `git pull` +
  Ctrl+F5 karke check karna hai ke design reference se kitna match karta hai;
  PWA install localhost par chalega, LAN IP par nahi, live par HTTPS lazmi.
- **Support Chat** (14 Dec push): `database/update-support-chat.sql` import karke
  test thread banana pending hai (user thread + screenshot, admin inbox, unread
  badge, 5-second polling).
- Phase 2B ke Schedule / E-Sheet / Word download alag se explicitly confirm nahi hue.

## PLANNED (abhi bana nahi — invent mat karo ke hai)
1. **Institute Plan (Phase 1, monetization):** landing page, lead form, institute
   accounts, join_code se teachers ko Pro, admin institutes/leads.
   Detail: monetization plan document (Umer ke paas) + DATABASE.md "PLANNED".
2. **Teacher Referral (Phase 2):** referral link, 20% commission tajweez,
   payout requests, admin approval.
3. Short/long questions seeding (abhi sirf MCQ bhare hain).
4. Email verification, Cloudflare Turnstile captcha.
5. Complete-file / subject bundle downloads.
6. Google Sign-in (reference mein hai, hamaray paas nahi).

## Pending faislay (Umer ne karne hain — AI ruk kar pooche)
- Institute prices final (tajweez: 5 teachers Rs 7,500 early / 12,000 regular;
  15 teachers Rs 15,000 / 25,000, poora session).
- Referral reward: 20% cash commission ya 1 month free Pro?
- Site ka final naam (abhi neutral "Test Series" hai).
- Live hosting kab (HTTPS ke baghair PWA install asal users ke liye nahi chalega).
- JazzCash/Easypaisa number Admin > Settings mein set karna (confirm nahi hua).
- Database + config + uploads ka backup chalana / weekly reminder (confirm nahi).
- 10 academies ko free demo bhejna (monetization pehla test).

## Kaise continue karein (doc read order)
1. **STATUS.md** (ye file) — kya ho gaya, kya pending.
2. **AGENTS.md** — kaam ke rules.
3. **PRD.md** — product, users, features.
4. **DESIGN.md** — design system.
5. **ARCHITECTURE.md** — code structure, flows.
6. **DATABASE.md** — tables, SQL files, import order.
7. **API.md** — internal endpoints (public REST API nahi hai).
8. **README.md** — XAMPP setup steps aur test checklists.

## Communication
Umer Roman Urdu + English technical terms mein short messages likhta hai.
Jawab usi register mein, short, practical, copy-paste commands ke saath.
Ek waqt mein ek sawal. "next" ka matlab agla phase shuru karo.
