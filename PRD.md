# PRD.md — Product Requirements

> Current state ke liye pehle [STATUS.md](STATUS.md) parho. Ye file product ki
> definition hai; DONE vs PLANNED ki asal list STATUS.md mein hai.

## Problem
Punjab Board ke teachers/institutes ko har chapter ke tests haath se banane mein
waqt lagta hai. Tayyar chapter-wise tests, MCQ bank aur print-ready paper
(Dual/English/Urdu medium, answer key, bubble sheet) ek jagah chahiye.

## Value proposition
Class 9, 10, 1st Year, 2nd Year — 36 subjects, 468 chapters, har chapter ke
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
5. **Support:** Login → Support thread (message + screenshot) → admin reply →
   polling se jawab page par aa jata hai.
6. **Admin:** Payments queue approve/reject, questions import (CSV), ready tests
   banana, settings (prices/wallet/validity), support inbox, users.

## Functional requirements (DONE)
- Catalogue: 4 classes × 9 subjects, chapters Free/Pro badge ke saath.
- Entitlement: pehle 2 chapters/subject free; Pro subscription per class/bundle;
  server-side check har paper/MCQ/Word par.
- Paper: institute naam/logo, Name/Roll/Section/Date, marks/time, bubble sheet,
  Dual/English/Urdu, answer key toggle, free par watermark.
- MCQ Bank single (15) / multi chapter (up to 30), OMR-style grid.
- Syllabus Division (quarter/half/full chapter groups).
- Test Schedule generator (dates, Sunday skip), printable E-Sheet.
- Word download Pro-only, 5/day limit (`downloads` table se count).
- Manual payment + screenshot (private storage), duplicate transaction check.
- Support chat threads, image attach, unread badges, admin close/reopen.
- PWA install + offline page; dark mode.
- Admin CRUD: subjects, chapters, questions, ready tests, users, settings.

## PLANNED (abhi nahi hai)
- Institute Plan + join_code (monetization Phase 1) — ban gaya 16 Dec 2026, user-test pending (STATUS.md dekho).
- Teacher Referral + commission/payouts (Phase 2) — ban gaya 16 Dec 2026, user-test pending (STATUS.md dekho).
- Short/long questions ki seeding (schema mein type hai, data sirf MCQ hai).
- Email verification (`email_verified_at` column hai, flow nahi), Turnstile,
  complete-file bundle downloads. (Google Sign-in + coupon codes ban gaye,
  STATUS.md dekho.)

## Non-functional
- Plain PHP + MariaDB, koi dependency nahi; XAMPP par offline bhi chale.
- Urdu text sahi render ho (utf8mb4, Nastaliq fallback, line-height).
- Mobile responsive; paper A4 print saaf.
- Security: CSRF, prepared statements, output escaping, login throttling,
  private uploads, server-side entitlement.
- Live hosting par HTTPS lazmi (PWA install ke liye).

## Pages (actual files)
Public/user: `index.php`, `class.php`, `subject.php`, `ready-tests.php`,
`ready-test.php`, `mcq-bank.php`, `make-test.php`, `syllabus.php`,
`schedule.php`, `e-sheet.php`, `plans.php`, `checkout.php`, `dashboard.php`,
`support.php`, `login.php`, `register.php`, `logout.php`,
`forgot-password.php` (mail na honay ki wajah se honest stub), `policy.php`,
`create-admin.php` (sirf pehla admin), `offline.html`.
Admin: `admin/index.php`, `admin/payments.php`, `admin/users.php`,
`admin/subjects.php`, `admin/chapters.php`, `admin/questions.php`,
`admin/import-questions.php`, `admin/ready-tests.php`,
`admin/ready-test-questions.php`, `admin/settings.php`, `admin/support.php`.

## Free vs Pro
- Free: har subject ke pehle 2 chapters, unke ready tests/MCQ, watermark wala paper.
- Pro: saaray chapters, full-book tests, Word download, baghair watermark.
- Prices/settings Admin > Settings se; early-bird/bundle `bundle_price()` se.

## Out of scope (abhi)
Online payment gateway, mobile native app, live classes, result checking/OMR scan,
doosray boards (sirf Punjab Board), English-only curriculum.

## Success criteria
- Pehla test: 10 academies ko free demo → 2 paid (Institute/Pro).
- Har chapter mein sawal maujood (MCQ done; short/long baad mein).
- Payment approve honay par user ko baghair rukawat Pro mil jaye.
- Paper print bilkul saaf A4 aaye, Urdu sahi dikhe.
- Complete Files (`bundles.php`): subject/class complete file (MCQ+short+long, answer key), free preview 2 chapters/subject, Pro full + subject Word.
- Past Papers (`past-papers.php`): class/subject/board/group popup, admin-added PDF/external link ya structured sawal data (koi fake seed nahi). Data ho to view page par medium/answer key/bubble/layout, institute header, Print/PDF + Word (Pro, rozana limit); data na ho to sirf PDF aur Word par saaf note. Free account default 5 papers, Pro unlimited, preview limit nahi khaata.
- Pairing Scheme (`pairing-scheme.php`): Admin > Pairing Schemes editor se har class/subject ki asal scheme enter hoti hai (total marks, MCQ count/marks, short/long total+attempt+marks each, chapter-wise rows); jis subject ki scheme enter na ho wahan estimated weightage fallback (saaf label). Summary free, printable sheet free par site mark, Pro par institute naam/logo, colour/B&W.
