# PaperSetter.pk — Punjab Board Test Series / Paper Generator (PHP + MariaDB, XAMPP)

> **AI / Developer: sab se pehle [STATUS.md](STATUS.md) parho** — wahan likha hai
> kya ho gaya hai, kya test pending hai, aur aagay kya banana hai.
> Phir [AGENTS.md](AGENTS.md) ke rules parho. Baqi docs:
> [PRD.md](PRD.md) · [TRD.md](TRD.md) · [APP-FLOW.md](APP-FLOW.md) · [DESIGN.md](DESIGN.md) ·
> [ARCHITECTURE.md](ARCHITECTURE.md) · [DATABASE.md](DATABASE.md) (ERD ke saath) · [API.md](API.md) ·
> [IMPLEMENTATION-PLAN.md](IMPLEMENTATION-PLAN.md)
> Har phase/fix ke saath STATUS.md usi commit mein update karo.

Plain PHP 8 + MySQL/MariaDB (PDO), vanilla CSS, no Composer, no CDN.
Neutral starter based on the WAQAX-like functional requirements. No WAQAX branding or question content is included; sample questions are labelled `[Sample]`.

## XAMPP par chalane ke steps (Roman Urdu)

1. XAMPP start karo: **Apache** aur **MySQL** dono ON karo.
2. Browser mein `http://localhost/phpmyadmin` kholo.
3. **New** par click karke database banao: naam `test_series`, collation `utf8mb4_unicode_ci`.
4. Us database ko select karke **Import** tab se pehle `database/schema.sql` import karo.
5. Phir **Import** se `database/seed-sample.sql` import karo.
   Is se 4 classes, 36 subjects, Class 9 Physics ke 9 chapters (1–2 free, baqi Pro) aur sample sawal aa jayenge.
6. Phir **Import** se `database/seed-phase2a.sql` import karo.
   Is se Physics 9 ke patterns aur ready tests (chapter / two-chapter / quarter / half / full) aa jayenge.
   Phir **Import** se `database/seed-phase2b.sql` import karo (schedules table + Word daily limit setting).
   Phir **Import** se `database/update-2026-12-12.sql` import karo.
   **Ye sab se zaroori file hai:** is se sab 4 classes ke 36 subjects ke chapters (459), har subject ke patterns aur ready tests (chapter / two-chapter / quarter / half / full) aa jayenge. Bina is ke sirf Class 9 Physics ke chapters dikhenge.
   **Import order hamesha ye hai: `schema.sql` -> `seed-sample.sql` -> `seed-phase2a.sql` -> `seed-phase2b.sql` -> `update-2026-12-12.sql`,** phir baqi saari files [DATABASE.md](DATABASE.md) wale order mein (MCQ/subjective seeds aur `update-*.sql`). Dobara import karne se duplicate nahi banta.
7. Code `C:\xampp\htdocs\my_futre` mein hona chahiye (GitHub se:
   `git clone https://github.com/umer30/my_futre.git C:\xampp\htdocs\my_futre`).
   Aagay updates sirf `git pull` se.
8. Agar MySQL user/password root/empty se alag hai to `config.php` edit karo.
   Default XAMPP: host `localhost`, database `test_series`, user `root`, password empty.
9. Browser mein kholo: `http://localhost/my_futre`
10. Pehla admin banao: `http://localhost/my_futre/create-admin.php`
   Ye page sirf pehla admin banata hai; admin ban jane ke baad ye khud band ho jata hai.
   Live server par admin banane ke baad `create-admin.php` delete kar do.
11. Admin se log in karke **Admin** panel dekho. Settings table mein `wallet_number` apna asal JazzCash/Easypaisa number lagao (phpMyAdmin > settings table).

## Test flow checklist

- [ ] Home page par 4 classes dikh rahi hain
- [ ] Class 9 > Physics > chapters 1–2 **Free**, 3–9 **Pro locked**
- [ ] Create Test: Physics, chapter 1+2 tick, MCQ 10 / Short 5 / Long 2, Generate — paper preview, watermark FREE SAMPLE, Print button
- [ ] Medium Dual / English / Urdu badal kar dekho, Answer key tick karke dekho
- [ ] Register (institute/teacher/student), log in, dashboard par profile/logo save karo, phir paper par naam/logo dekho
- [ ] Plans > Go Pro > class select, JazzCash/Easypaisa, transaction ID, screenshot upload — payment **pending** hogi
- [ ] Admin log in > Payments queue > screenshot dekho > Approve — class activate, expiry **31 July 2027** (agar ye date guzar chuki ho to approve date se +1 year)
- [ ] Approve ke baad wohi user Pro chapters select kar sakta hai, watermark hat jata hai
- [ ] Admin > Questions mein naya MCQ (options A–D English+Urdu, correct option) add karke test mein dekho

### Phase 2A test checklist

- [ ] Class 9 > Physics > **Ready Tests**: Chapter 1, Chapter 2, Two-Chapter, Quarter aur Half **Free**; Chapter 3 aur Full Book **Pro locked** (bina subscription)
- [ ] Free ready test kholo: paper preview, institute naam, Name/Roll No/Section/Date, marks/time, bubble sheet, medium Dual/English/Urdu, answer key tick, Print
- [ ] Pro locked test par click / direct URL: paper nahi khulta, Go Pro message aata hai (server-side check)
- [ ] **MCQ Bank**: Physics chapter 1 single mode = 15 MCQs ki koshish (sample bank mein chapter 1 mein 6 MCQ hain, is liye warning ke saath jitne hain utne ayenge); multi mode chapter 1+2 = up to 30 (sample mein kul 12 MCQ hain)
- [ ] MCQ Bank mein chapter 3 locked hai bina Pro ke; Pro approve hone ke baad khul jata hai
- [ ] **Syllabus Division**: Physics Quarter = ch 1–2, Half = ch 1–5, Full = ch 1–9, Free/Pro badges ke saath
- [ ] Admin > Ready Tests: naya ready test banao (subject, category, chapters tick, Free/Pro), list mein dekho, paper kholo, delete karo
- [ ] Admin > Import Questions: template CSV download karo, ek do rows bhar kar upload karo, inserted/skipped count aur row-number errors dekho; ghalat row (maslan chapter 99) skip honi chahiye

## Phase 1 se Phase 2A upgrade (agar Phase 1 pehle se htdocs mein chal raha hai)

1. Apni `config.php` aur `uploads/` folder **mat** overwrite karo — wohi rakho.
2. Phase 2A zip kholo. Nayi/changed files apne `C:\xampp\htdocs\test_series` mein copy/replace karo:
   nayi files `ready-tests.php`, `ready-test.php`, `mcq-bank.php`, `syllabus.php`, `includes/paper.php`,
   `admin/ready-tests.php`, `admin/import-questions.php`, `database/seed-phase2a.sql`;
   changed files `subject.php`, `index.php`, `dashboard.php`, `includes/header.php`, `includes/db.php`,
   `admin/index.php`, `admin/questions.php`, `assets/css/style.css`, `README.md`.
   Sab se asan: poora folder replace kar do, **lekin apni purani `config.php` aur `uploads/` wapas copy kar lo**.
3. phpMyAdmin mein apni maujooda `test_series` database select karke sirf `database/seed-phase2a.sql` import karo.
   Schema ya seed-sample dobara import karne ki zaroorat nahi (dobara kar bhi lo to sample duplicate nahi hoga).
4. Browser mein `http://localhost/my_futre` refresh karke upar wali Phase 2A checklist chalao.
5. Agar Phase 1 mein koi error aya tha to woh error pehle bhejo — Phase 2A usi base par bana hai.


### Phase 2B test checklist

- [ ] Pro user (subscription approve shuda) paper generate karke **Download Word (Pro)** dabaye — `.docx` download ho, Word mein khule, institute naam, Name/Roll No, sawal aur answer key (agar tick tha) dikhe
- [ ] Free/guest user ko Word button ki jagah **Go Pro** dikhe; direct `download-word.php` par bhi file na mile
- [ ] Ek din mein 5 Word downloads ke baad 6th par limit wala message aaye (admin par limit nahi lagti)
- [ ] **Schedule**: class select, 2-3 subjects tick, start date Sunday se pehle rakho, Sundays skip tick, ek holiday date do — schedule table mein Sunday/holiday par koi test na ho, subjects bari bari aayen, Print chale, log in ho to My Schedules mein save dikhe
- [ ] **E-Sheet**: bina log in khule, 30 MCQ bubble grid aur lined pages print hon
- [ ] Admin > Ready Tests > **Assign Questions**: sawal tick karke assign karo, order up/down ya number se badlo, ek sawal remove karo — phir ready test paper kholo, sawal assigned order mein aayen

## Phase 2A se Phase 2B upgrade (agar Phase 2A pehle se htdocs mein chal raha hai)

1. Apni `config.php` aur `uploads/` folder **mat** overwrite karo — wohi rakho.
2. Phase 2B zip kholo aur files `C:\xampp\htdocs\test_series` mein copy/replace karo:
   nayi files `download-word.php`, `schedule.php`, `e-sheet.php`, `includes/docx.php`,
   `admin/ready-test-questions.php`, `database/seed-phase2b.sql`;
   changed files `make-test.php`, `ready-test.php`, `mcq-bank.php`, `index.php`, `dashboard.php`,
   `subject.php`, `includes/header.php`, `includes/paper.php`, `includes/db.php`,
   `admin/index.php`, `admin/ready-tests.php`, `assets/css/style.css`, `database/schema.sql`, `README.md`.
   Sab se asan: poora folder replace kar do, **lekin apni purani `config.php` aur `uploads/` wapas copy kar lo**.
3. phpMyAdmin mein apni maujooda `test_series` database select karke sirf `database/seed-phase2b.sql` import karo.
4. Word download ke liye PHP ZipArchive on hona chahiye. XAMPP mein aam tor par on hota hai; agar error aaye to `C:\xampp\php\php.ini` mein `extension=zip` wali line se `;` hata kar Apache restart karo.
5. Browser mein `http://localhost/my_futre` refresh karke upar wali Phase 2B checklist chalao.

**MariaDB notes (XAMPP):** XAMPP mein MySQL nahi MariaDB hota hai. SQL mein `CAST(... AS JSON)` mat use karo (error #1064), aur expiry jaisi columns ke liye `TIMESTAMP NOT NULL` bina default ke mat rakho (error #1067) — `DATETIME` use karo. Is project ki SQL isi hisab se likhi hai.

## Folder structure

> Purana (Phase 2B tak ka) khaka. Poora aur taaza structure [ARCHITECTURE.md](ARCHITECTURE.md) mein hai.

```
test_series/
  index.php  class.php  subject.php  make-test.php
  ready-tests.php  ready-test.php  mcq-bank.php  syllabus.php
  schedule.php  e-sheet.php  download-word.php
  plans.php  checkout.php  dashboard.php
  register.php  login.php  logout.php  forgot-password.php  create-admin.php
  config.php  config.example.php  .gitignore
  includes/   db.php  auth.php  helpers.php  paper.php  docx.php  header.php  footer.php
  admin/      index.php  payments.php  payment-file.php  subjects.php  chapters.php  questions.php
              ready-tests.php  ready-test-questions.php  import-questions.php
  assets/css/ style.css (print A4 CSS isi mein hai)
  database/   schema.sql  seed-sample.sql  seed-phase2a.sql  seed-phase2b.sql  update-2026-12-12.sql
  uploads/    logos/  payments/ (.htaccess se protected)
```

## Phase 1 + 2A + 2B mein kya hai / kya nahi hai

**Hai (Phase 1):** auth by role, classes/subjects/chapters browse with Free/Pro locks, server-side entitlement check, create-your-own test + paper preview + browser print/PDF, answer key, watermark, plans, manual JazzCash/Easypaisa payment with screenshot, admin approve/reject + subscriptions, dashboard profile/branding, admin CRUD-lite (subjects/chapters/questions).

**Hai (Phase 2A):** ready tests catalogue (chapter-wise / two-chapter / quarter / half / full book) with Free/Pro badges aur server-side entitlement, ready test paper preview (assigned sawal hon to wohi order mein, warna pattern + chapters se generate), MCQ bank single chapter 15 / multi chapter up to 30 with bubble sheet + answer key, syllabus division page (quarter/half/full groups), admin ready tests create/list/delete, admin bulk question import CSV with template download aur row-wise error report.

**Hai (Phase 2B):** Word/DOCX download sirf Pro users ke liye (login + us class ki active subscription lazmi, roz max 5 Word downloads per user — settings mein `word_daily_limit`, admin bypass; PHP ZipArchive chahiye, Composer nahi; paper preview aur dashboard recent papers dono se), test schedule generator (class, subjects tick, start date, category/mixed sequence, rounds, Sundays skip, holidays list, printable table, log in ho to save + My Schedules), E-Sheet printable practice answer sheet (30 MCQ bubble grid + lined pages, free), admin ready-test assign-questions screen (filter/search, tick add, remove, up/down + numeric order, sirf usi subject ke sawal).

**Baad mein ban gaye (STATUS.md dekho):** forgot/reset password (token link; local XAMPP par email nahi jati, live par mail setup chahiye), Cloudflare Turnstile (optional, keys Admin > Settings), complete-file bundles, dark mode, past papers, pairing scheme, institute plan, referral, coupons, Google Sign-In, support chat, PWA.

**Abhi nahi hai:** email verification (IMPLEMENTATION-PLAN.md IP-5.2).

## Security notes

- `config.php` GitHub par **mat** bhejo — `.gitignore` mein pehle se hai. `.env`, `uploads/*`, `*.log` bhi ignored hain.
- Live server par database password lazmi badlo, HTTPS lagao.
- Payment screenshots private hain: `uploads/payments/.htaccess` direct access band karta hai, admin sirf `admin/payment-file.php` se (login ke baad) dekhta hai. Server par ye check karo ke Apache `.htaccess` parh raha hai (`AllowOverride All`).
- Uploads mein sirf JPG/PNG/WebP, max 2 MB, random filename. Uploaded files code ke tor par run nahi hoti (`.htaccess`).
- Har POST form par CSRF token hai, database queries prepared statements se hain, output `htmlspecialchars` se escape hota hai.
- Password `password_hash` / `password_verify` se save hota hai, plain text kabhi nahi.
- Admin banane ke baad live server se `create-admin.php` delete kar do.
- Agar password bhool jao (local XAMPP): phpMyAdmin > users table mein apna user dhoondo, phir ye chala kar naya hash banao aur `password_hash` column mein paste karo:
  `php -r "echo password_hash('NewPassword123', PASSWORD_DEFAULT);"`
  (XAMPP mein php.exe aam tor par `C:\xampp\php\php.exe` hota hai.)

## Notes

- `schema.sql` base tables deti hai; baad ki tables `update-*.sql` files se aati hain (poori list aur import order [DATABASE.md](DATABASE.md) mein). Seed files dobara import karne se data duplicate nahi hota.
- CSV import mein chapter pehchan ke liye `chapter_id` do, ya `class_name` + `subject_slug` + `chapter_number` (maslan `9`, `physics`, `1`). Sirf slug kaafi nahi kyunki har class mein physics hai.
- Urdu text `utf8mb4` mein save hota hai. Browser print mein Urdu font system ka use hoga; live PDF generation Phase 2 mein test karna hoga.
- Prices settings table se aati hain: 1 class Rs 1,000, 2 classes Rs 1,500, 3 classes Rs 2,000, 4 classes Rs 2,500.


## Support Chat phase

`git pull` ke baad phpMyAdmin mein apni database select karke sirf
`database/update-support-chat.sql` import karo (dobara import safe hai,
purane threads/messages mehfooz rahenge). SQL import se pehle support pages
setup ka message dikhayenge, site baqi theek chalegi.

- **User:** login ke baad upar **Support** link (unread jawab hon to badge
  mein count). Naya thread banao (subject + message, screenshot optional),
  admin ka jawab usi thread mein aayega; page khula ho to naya message
  khud aa jata hai (har 5 second poll).
- **Admin:** **Admin > Support inbox** — open/closed/all filter, unread
  count, thread khol kar reply (image bhi lag sakti hai), thread band ya
  dobara khol sakte ho. Band thread mein user message nahi bhej sakta.
- Images `uploads/support/` mein random naam se save hoti hain, direct web
  access band hai; sirf thread owner ya admin login ke baad dekh sakta hai.
  Sirf JPG/PNG/WebP/GIF, max 2 MB.

## Institute Plan (Monetization Phase 1)

Academy ke saaray teachers ek package mein: `institute.php` landing + lead form
(login zaroori nahi), Institute Plan 5 teachers aur Institute Plus 15 teachers
(prices Admin > Settings se change hoti hain). **Rule: teacher limit sirf
teachers ki hai, owner count nahi hota.**

Setup: `git pull` ke baad phpMyAdmin mein apni database select karke
**`database/update-institute-plan.sql`** import karo (dobara import safe hai).
SQL import se pehle bhi site chalti hai, institute pages par setup notice dikhega.

Flow: academy form bharti hai → Admin > Institutes > Leads mein lead aati hai →
admin convert/activate karta hai (ya owner login karke
`checkout.php?plan=institute` se payment screenshot bhejta hai, admin approve
karta hai) → owner ko dashboard par **join code** milta hai → teachers signup par
ya dashboard se code lagate hain → saari classes Pro khul jati hain.
Limit full / ghalat / expired code par saaf error aata hai.

## Teacher Referral (Monetization Phase 2)

Har user ka apna referral link hai: `register.php?ref=CODE` (dashboard card
aur `referral.php` page par copy/WhatsApp share ke saath). Jo dost is link se
signup karke **pehli dafa** Pro ya Institute Plan ki payment kare aur admin
approve kare, referrer ko us payment ka commission milta hai (default **20%**,
Admin > Settings se change). Balance **Rs 500** (setting se change) ya zyada
ho to user `referral.php` se JazzCash/Easypaisa payout maang sakta hai;
admin **Admin > Referrals** se paid/reject karta hai. Payout request balance
reserve kar leti hai, reject par wapas mil jata hai. Payment refund ho to
commission cancel ho jata hai agar amount abhi available balance mein hai;
warna admin ko warning milti hai.

Setup: `git pull` ke baad phpMyAdmin mein apni database select karke
**`database/update-referral.sql`** import karo (dobara import safe hai;
existing users ko code khud mil jayega). SQL import se pehle bhi site aur
payments chalte hain, referral pages par setup notice dikhega.

Test: Account A ka referral link lo → Account B us link se signup kare →
B payment screenshot bheje → admin approve kare → A ke `referral.php` par
balance aana chahiye → A payout request bheje → Admin > Referrals se
paid mark karo.

## Admin Reports

**Admin > Reports** (`admin/reports.php`) par date range (Today / Last 7 /
Last 30 days / This month / All time / custom) ke hisaab se signups, Pro
users, approved revenue (plan-wise bhi), pending payments, institute
leads/conversion, referral commission/payouts aur support queue ek jagah
milte hain, last 14 days ke CSS bar charts, recent tables, class-wise Pro
aur content stats ke saath. Payments aur users ki CSV export bhi hai
(range ke andar; users CSV mein password kabhi nahi jata). Koi nayi SQL
nahi chahiye — institute/referral/support tables import na hon to woh
section setup notice dikhayega, baqi report chalegi.

## Coupon Codes

Checkout (class bundle aur institute plans dono) par coupon code lag sakta
hai: class/plan select karke code likho, **Coupon lagao** dabao — asal price,
discount aur payable amount wahi dikh jayega, payment discounted amount ki
hi karni hai. Example coupon **DEMO20** (20% off, sab plans, max 100 uses,
har user ek dafa) pehle se bana hai. Admin **Admin > Coupons** se naye code
bana sakta hai (percent ya fixed Rs, sab/class/institute plans, max uses,
per-user limit, start/expiry date), edit/deactivate kar sakta hai, aur
jo coupon istemal na hua ho use delete bhi. Used count sirf payment
**approve** honay par barhta hai, refund par kam ho jata hai. Payable kam
se kam **Rs 1** rehta hai — 100% coupon par bhi Rs 1 ki payment aur
screenshot lazmi hai. Referral commission discounted paid amount par
banta hai.

Setup: `git pull` ke baad phpMyAdmin mein **`database/update-coupons.sql`**
import karo (dobara import safe hai). SQL import se pehle checkout normal
chalta hai, coupon field nahi dikhta.

Test: checkout par class select karo → DEMO20 lagao → discounted amount
dekho → usi amount ki payment screenshot bhejo → admin approve kare →
Admin > Coupons mein DEMO20 ka used count 1 hona chahiye, aur payments
list mein coupon + discount dikhna chahiye.

## PWA (app install)

Site ab PWA hai: `manifest.webmanifest`, `sw.js` (service worker),
`offline.html` aur `assets/js/pwa.js`. Icons koi PNG file nahi hain —
`assets/icons/icon.php` (GD) unhein on-the-fly generate karta hai
(`?size=192|512|180`, maskable ke liye `&maskable=1`); GD na ho to
SVG fallback milta hai. XAMPP mein GD aam taur par on hota hai.

- **Live hosting (HTTPS):** sab kuch khud chalta hai. Android/desktop
  Chrome mein install banner aayega (ya address bar mein install icon);
  iPhone Safari mein Share > **Add to Home Screen**.
- **Localhost XAMPP:** `http://localhost/my_futre` par bhi Chrome mein
  install chal jata hai, kyunki localhost ko browser secure maanta hai.
  (LAN IP, maslan `192.168.x.x`, par PWA nahi chalegi — HTTPS chahiye.)
- **Test:** Chrome mein site kholo > F12 > **Application** tab >
  **Manifest** (icons/name check) aur **Service Workers** (sw.js active).
  Phir DevTools > Network > **Offline** tick karke page reload karo —
  "Internet nahi hai" wala offline page aana chahiye.
- **Cache note:** jab bhi `assets/css/style.css` ya koi static file
  change ho, `sw.js` mein `CACHE_VERSION` barha do (`v1` -> `v2`),
  warna users ko purani cached file milti rahegi. PHP pages hamesha
  network se aate hain; login/admin/payment/support-poll kabhi cache
  nahi hote.
- Install banner band karne par dobara nahi aata (browser mein yaad
  rehta hai); app install ho jaye to banner khud ghayab ho jata hai.

## Short/Long Subjective Questions (saari 4 classes)
`git pull` ke baad phpMyAdmin mein ye chaar files import karo:
`database/seed-subjective-class9.sql`, `database/seed-subjective-class10.sql`,
`database/seed-subjective-class11.sql` aur
`database/seed-subjective-class12.sql` (dobara import safe hai, duplicate
nahi banta). Har chapter mein 5 short (2 marks) + 3 long (5 marks) sawal
English + Urdu mein milenge — kul 3,744 sawal. Phir Make Test se har class
ka paper bana kar Section B (Short) aur Section C (Long) check karo.

## Google Sign-In

Login aur sign-up page par **Google se login** ka button lag gaya hai.
Button sirf tab dikhta hai jab neeche wala setup mukammal ho; setup se
pehle pages bilkul pehle jaise hain aur email/password login hamesha
chalta hai. Client **secret** ki zaroorat nahi hai aur woh kahin lagana
bhi nahi hai — sirf Client ID chahiye, jo public hoti hai.

Setup steps:

1. `git pull` ke baad phpMyAdmin mein apni database select karke
   **`database/update-google-signin.sql`** import karo (dobara import
   safe hai).
2. [Google Cloud Console](https://console.cloud.google.com/) kholo,
   apne Google account se login karo, upar se **naya project** banao
   (naam maslan `PaperSetter`).
3. Left menu **APIs & Services > OAuth consent screen**: User type
   **External** select karo, app name `PaperSetter.pk`, apna email support
   aur developer contact mein lagao, Save karo. Scopes mein kuch add
   karne ki zaroorat nahi (email/profile default hai). Test users mein
   apna email add kar do, ya app ko **Publish** kar do taake har koi
   login kar sake.
4. **APIs & Services > Credentials > Create Credentials > OAuth client
   ID**: Application type **Web application**, naam maslan
   `PaperSetter Web`.
5. **Authorized JavaScript origins** mein ye add karo:
   - Localhost test ke liye: `http://localhost`
   - Live site ke liye: `https://aapka-domain.com` (apna asal domain)
   Authorized redirect URIs khaali chhod do, is flow mein nahi chahiye.
6. **Create** dabao, jo **Client ID** mile (`.apps.googleusercontent.com`
   par khatam hoti hai) woh copy karo. Client secret copy/lagana nahi hai.
7. Site par admin login karke **Admin > Settings** mein
   **Google Sign-In Client ID** wale khane mein woh ID paste karke Save
   karo.
8. Logout karke login page kholo — Google button aana chahiye. Apne
   Google account se login karke dashboard check karo.

Notes:
- **LAN IP** (`192.168.x.x`) par Google login nahi chalega, Google sirf
  `http://localhost` aur asal **HTTPS** domain ko maanta hai.
- Pehle se email/password wala account ho aur wahi email Google ki ho
  to dono khud link ho jate hain; purana password bhi chalta rehta hai.
- Naya Google account student role se banta hai; referral link ya
  institute join code register page se aaya ho to woh bhi lag jata hai.
- Button band karna ho to Admin > Settings mein Client ID khaali karke
  Save kar do.
