# APP-FLOW.md — Screen-by-screen user journeys

> Pehle [STATUS.md](STATUS.md) aur [PRD.md](PRD.md) parho. PRD mein journeys ek line
> mein hain; ye file batati hai **kaunsi screen se kaunsi screen**, kaun dekh sakta hai,
> aur ghalat/locked haalat mein kya hota hai.
> 18 Dec 2026 ko code (`*.php` ke links, `require_login()`, `redirect()`, entitlement
> checks) se banayi. Koi naya page/redirect bane to yahan bhi lagao.

## Legend
- **[Public]** login ke baghair khulta hai (andar entitlement check ho sakta hai)
- **[Login]** `require_login()` — guest ko `login.php` par bhejta hai
- **[Admin]** `require_admin()`
- **Free** = chapter/test `is_free=1` · **Pro** = us class ki active subscription,
  ya active institute ka member, ya admin
- Bina-refresh navigation (`assets/js/nav.js`) sirf: index, class, subject,
  ready-tests, ready-test, syllabus, policy. Baqi pages normal reload.

## 0. Site map (sab se upar se)

```mermaid
flowchart TD
    H[index.php Home] --> C[class.php?id]
    C --> S[subject.php?id]
    S --> RTs[ready-tests.php?subject_id]
    RTs --> RT[ready-test.php?id → paper]
    S --> MT[make-test.php?subject_id]
    S --> MCQ[mcq-bank.php?subject_id]
    S --> SY[syllabus.php?subject_id]
    C --> SCH[schedule.php?class_id]
    C --> ES[e-sheet.php]
    H --> PP[past-papers.php popup]
    PP --> PPV[past-paper-view.php]
    H --> PS[pairing-scheme.php]
    H --> B[bundles.php]
    H --> PL[plans.php]
    PL --> CO[checkout.php  Login]
    CO --> D[dashboard.php  Login]
    H --> INS[institute.php]
    D --> SUP[support.php  Login]
    D --> REF[referral.php  Login]
    L[login.php / register.php / Google] --> D
    L -->|admin| A[admin/index.php  Admin]
```

## 1. Free demo / ready test

| # | Screen | Kaun | Kya hota hai | Agla |
|---|---|---|---|---|
| 1 | `index.php` | Public | 4 classes, hero, links | class card → `class.php?id=N` |
| 2 | `class.php?id=N` | Public | Us class ke subjects, schedule/e-sheet links | subject → `subject.php?id=N` |
| 3 | `subject.php?id=N` | Public | Chapters list (1–2 Free, baqi Pro lock badge), tools: Ready tests / Make test / MCQ bank / Syllabus | tool choose |
| 4 | `ready-tests.php?subject_id=N` | Public | Category tabs: chapter / two-chapter / quarter / half / full; har test par Free/Pro badge | test → `ready-test.php?id=N` |
| 5 | `ready-test.php?id=N` | Public | `can_access_ready_test()` check → paper preview, medium (dual/english/urdu), answer key, print / Save as PDF / WhatsApp share | Word → `download-word.php` |

**Locked/edge haalat:**
- Pro test, user Pro nahi → paper nahi dikhta, Go Pro message (`plans.php?go=pro&class_id=N`).
- Free user ka paper **watermark** ke saath (`has_active_subscription()` false).
- Word download (`download-word.php`): guest/Free → blocked message; Pro → rozana
  limit `word_daily_limit` (default 5), limit poori → "kal dobara, PDF/print abhi bhi" message.
- Prefetch `ready-test.php` ka nahi hota (har khulna paper record banata hai).

## 2. Apna test (Make Test) aur MCQ bank

| # | Screen | Kya hota hai |
|---|---|---|
| 1 | `make-test.php?subject_id=N` | Chapters select (locked chapters disabled), pattern: MCQ/short/long counts, medium, answer key |
| 2 | POST generate | Server sirf **allowed** chapters rakhta hai (`can_access_chapter()`), `pick_questions()` naye sawal, `save_generated_paper()` code ke saath |
| 3 | Paper | Preview/print, Free par watermark |

`mcq-bank.php` same flow hai lekin sirf MCQs. Agar user sirf locked chapters bheje
(form chhed kar) to server unhein nikal deta hai — Pro sawal nahi milte.

## 3. Account: register / login / password

```mermaid
flowchart LR
    G[Guest] --> R[register.php role: student/teacher/institute]
    G --> LI[login.php]
    G --> GG[Google button → google-auth.php]
    R -->|?next= safe| N[next URL]
    R -->|no next| D[dashboard.php]
    LI -->|admin| A[admin/index.php]
    LI -->|next| N
    LI -->|else| D
    GG --> D
    LI --> FP[forgot-password.php] --> RP[reset-password.php?token]
```

- `next` sirf `safe_go_pro_next()` se pass hota hai (bahar ka URL reject).
- `?ref=CODE` register par session mein rehta hai → account bante hi `referrals` row.
- Ghalat password baar baar → `login_attempts` se throttle (email+IP 5/15 min, IP 20/15 min).
- Login/register/forgot/institute lead par honeypot + min fill time (+ Turnstile agar keys hon);
  bot jaisa submit → form error. Register 5 accounts / IP / ghanta.
- Forgot password: hamesha same message ("agar account hai to link bhej diya") —
  email hai ya nahi, ye nahi batata. Token 1 ghanta, ek dafa use.
- Google: sirf jab `google_client_id` setting + google columns ready hon.
- `logout.php` → `index.php`.

## 4. Go Pro → payment → Pro active

| # | Screen | Kaun | Kya hota hai |
|---|---|---|---|
| 1 | `plans.php` (`?go=pro&class_id=N`) | Public | Popup: classes/bundles, offer price, countdown (sirf jab settings mein ho). **Guest:** steps/wallet number nahi, CTA "Free account banao" → `register.php?next=plans.php?go=pro&classes=…` |
| 2 | Popup step 2 (logged in) | Login | Wallet method (sirf jin ka number settings mein set hai), coupon field → `coupon-check.php` (AJAX, sirf dikhawa; asal check checkout par; 15 checks / 10 min, phir 429) |
| 3 | `checkout.php` POST | Login | Transaction ID + screenshot (jpg/png/webp/gif ~2MB) → `payments` row **pending** → `dashboard.php` |
| 4 | `admin/payments.php` | Admin | Screenshot (`admin/payment-file.php`) dekh kar **approve** / **reject** / **refund** |
| 5 | Approve | — | `subscriptions` active (expiry = settings validity), coupon `used_count++`, pehli payment par referral reward, institute plan ho to institute active + join code |
| 6 | `dashboard.php` | Login | Pro classes khul jati hain |

**Edge haalat:**
- Same transaction ID pehle verified ho → approve nahi hota, admin ko message.
- Reject → payment `rejected` + admin note; user ko dashboard par dikhta hai.
- Refund → subscription `cancelled`, institute `expired`, coupon count wapas.
- Institute plan: `checkout.php?plan=institute|institute_plus`, same flow.

## 5. Institute / teacher

| Screen | Kya hota hai |
|---|---|
| `institute.php` | Public lead form → `institute_leads` (admin `admin/institutes.php` se convert) |
| `institute.php` join code POST | Guest → `login.php`; logged in → `institute_members` mein add (teacher limit check) → `dashboard.php` |
| Pro effect | Active institute ka member saari classes mein Pro (`has_institute_pro()`) |

## 6. Past papers / pairing scheme / bundles

- `past-papers.php`: modal Step 1 class → Step 2 subject (sirf jin ke papers hain) →
  Step 3 board + Group I/II → `past-paper-view.php`.
- Download (`past-paper-download.php`, POST): guest → "pehle log in" (403);
  Free → **5 alag papers lifetime** (`past_paper_free_limit`), phir Go Pro message;
  `is_pro=1` paper sirf Pro. Pehle download kiya paper dobara free mein khulta hai.
- Print/Word: `past-paper-print.php`, `past-paper-word.php` (Word sirf Pro + daily limit).
- `pairing-scheme.php`: class/subject/year scheme; Pro check `has_active_subscription()`.
- `bundles.php`: complete file bundle print/download (medium, answer key).

## 7. Tools: schedule, e-sheet, syllabus

- `schedule.php?class_id=N`: subjects + start date + holidays/Sundays → schedule banta hai.
  **Save** ke liye login; saved schedule sirf owner ya admin khol sakta hai.
- `e-sheet.php`: practice answer sheet (MCQ bubble grid + lined pages), Free, login nahi; logged-in ho to institute naam lagta hai.
- `syllabus.php?subject_id=N`: chapter list, Free/Pro lock.

## 8. Support chat

```mermaid
flowchart LR
    U[User support.php Login] -->|message + screenshot POST| T[support_threads/messages]
    T --> AS[admin/support.php inbox]
    AS -->|reply POST| T
    T -->|support-poll.php har ~5s| U
```
- Image `support-image.php` se, login + ownership check (doosre ki image nahi khulti).
- Tables import na hon to setup notice, site nahi tootti.

## 9. Referral

`referral.php` [Login]: apna link `?ref=CODE` → dost register → pending →
dost ki **pehli approved payment** par reward (settings %) → balance =
rewarded − (requested + paid) → payout request (JazzCash/Easypaisa) →
`admin/referrals.php` paid/reject.

## 10. Admin

`admin/index.php` dashboard → payments, users, classes, subjects, chapters,
questions (+ CSV import), patterns, ready tests (+ questions), past papers,
pairing schemes, coupons, referrals, institutes, reports, support, settings.
Sab [Admin]. Admin login ke baad seedha `admin/index.php`.

## 11. Offline / PWA
Network na ho to PHP page → `offline.html`. POST, login/logout, `admin/`,
downloads, `uploads/`, support poll/image kabhi cache nahi.
