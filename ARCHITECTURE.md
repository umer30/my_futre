# ARCHITECTURE.md — Technical Architecture

> Pehle [STATUS.md](STATUS.md) aur [AGENTS.md](AGENTS.md) parho.

## Stack (sab se simple reliable)
- **Plain PHP 8 + PDO**, server-rendered pages. Koi framework nahi.
- **MariaDB** (XAMPP local; live hosting par bhi MariaDB/MySQL chalega lekin
  SQL MariaDB-compatible likho).
- **Vanilla HTML/CSS/JS**, ek hi stylesheet `assets/css/style.css`, koi CDN nahi.
- **PWA:** `manifest.webmanifest` + `sw.js` + `assets/js/pwa.js` + `offline.html`.
- Word download: PHP `ZipArchive` se .docx haath se banta hai (`includes/docx.php`),
  Composer nahi chahiye.
- Maths formulas (Test Papers): `includes/math.php` — `$…$` TeX subset server par MathML (browser khud draw karta
  hai, koi JS library nahi) aur Word equation (OMML) banta hai.

## Folder structure (actual)
```text
my_futre/
├── *.php                  # user pages (index, class, subject, ready-tests,
│                          #  make-test, mcq-bank, plans, checkout, dashboard,
│                          #  support, schedule, e-sheet, login, register, ...)
├── admin/*.php            # admin panel (payments, users, classes, subjects,
│                          #  chapters, questions, import, patterns, ready-tests,
│                          #  past papers, pairing schemes, coupons, institutes,
│                          #  referrals, reports, settings, support)
├── includes/
│   ├── db.php             # PDO connection, app_config(), db_setup_notice()
│   ├── auth.php           # current_user, require_login/admin, entitlement
│   ├── helpers.php        # e(), csrf, flash, setting(), bundle_price(),
│   │                      #  uploads, question picking, paper saving
│   ├── header.php         # layout top, nav, announcement, PWA meta, dark mode
│   ├── footer.php         # footer, floating support, install banner, pwa.js
│   ├── paper.php          # render_paper(), medium, Word form
│   ├── docx.php           # .docx builder
│   ├── support.php        # support chat helpers
│   ├── institute.php      # institute plan helpers
│   ├── referral.php       # referral commission/payout helpers
│   ├── coupon.php         # coupon validate/price helpers
│   ├── google.php         # Google Sign-In ID token verify
│   ├── past-papers.php    # past papers + free limit helpers
│   ├── pairing-schemes.php# admin pairing scheme helpers
│   ├── security.php       # rate limits + anti-bot (honeypot, form_ts, Turnstile)
│   └── admin-nav.php      # admin sidebar
├── assets/css/style.css   # poora design system (admin bhi)
├── assets/fonts/          # Mona Sans, Noto Nastaliq Urdu, Kalam (self-hosted)
├── assets/js/pwa.js       # service worker register + install prompt
├── assets/js/nav.js       # bina-refresh navigation (allowlist pages)
├── assets/js/paper-fit.js # board paper ko A4 rakh kar screen mein scale (zoom)
├── assets/js/print-flow.js# Colour/B&W + "Making the PDF" popup
├── assets/js/dashboard.js # dashboard "Mera account" tabs + branding preview
├── assets/js/admin-ajax.js# admin drawers/filters
├── assets/icons/icon.php  # GD se PNG icon generate (192/512/180, maskable)
├── database/*.sql         # schema + seeds + updates (DATABASE.md dekho)
├── manifest.webmanifest / sw.js / offline.html
├── config.example.php     # template; asal config.php sirf Umer ke PC par
├── config.php             # LOCAL ONLY — GitHub par kabhi nahi
└── uploads/               # LOCAL ONLY — screenshots, logos, support images
```

## Request flow
Browser → Apache/PHP page → `includes/db.php` PDO → MariaDB → HTML render
(`header.php`/`footer.php` layout). `$base` variable root pages par `''`,
admin pages par `'../'` hota hai — asset/link paths isi se bante hain,
subfolder (`/my_futre/`) mein bhi sahi chalte hain.

## Auth / session
- PHP session, `password_hash`/`password_verify`. Roles:
  `institute`, `teacher`, `student`, `admin` (`users.role`).
- `require_login()` / `require_admin()` har protected page ke top par.
- Login throttling: `login_attempts` table; baqi rate limits `includes/security.php`.
- Password reset: `forgot-password.php` → token (sha256, 1 ghanta) → `reset-password.php`.
- `create-admin.php` sirf pehla admin banata hai, phir khud band.
- Google Sign-In: GIS button login/register par (sirf jab
  `google_client_id` setting + google columns ready hon), ID token
  `google-auth.php` par Google tokeninfo se server-side verify
  (aud/iss/exp/email_verified/sub/nonce), phir google_id login /
  verified-email link / naya student account. Client secret nahi hai.
- Email verification **PLANNED** hai, abhi nahi (Google account ka email
  verified mark ho jata hai, apna email flow abhi nahi).

## Entitlement (Free vs Pro)
- `can_access_chapter()`, `can_access_ready_test()`,
  `has_active_subscription(user, classId)`, `is_pro_user()` — `includes/auth.php`.
- Rule: chapter `is_free=1` (pehle 2/subject) sab ke liye; baqi active
  subscription wali class ke liye. Check hamesha server-side.
- Institute membership se Pro: `has_institute_pro()` inhi functions mein hai —
  active (non-expired) institute ka member saari classes mein Pro hai.
  Tables na hon to guarded false, site nahi tootti.

## Payment flow (manual)
Plans → `checkout.php` (class/bundle, method jazzcash/easypaisa, transaction ID,
screenshot upload) → `payments` row `pending` → admin `admin/payments.php` mein
screenshot dekh kar approve/reject → approve par `subscriptions` row active
(expiry settings ki validity date, default 31 July 2027 pattern).
Screenshot private hai: `admin/payment-file.php` se sirf admin ko milta hai.
Institute payment bhi yahi flow hai: `checkout.php?plan=institute|institute_plus`
→ `payments.plan_type` → admin approve par institute auto-activate + join code,
refund par institute expire. Lead form `institute.php` se `institute_leads` mein
jata hai, admin `admin/institutes.php` se convert/activate karta hai.

## Referral (Monetization Phase 2)
`includes/referral.php` helpers, `referral.php` user page, `admin/referrals.php`.
Signup par `?ref=CODE` session mein rehta hai, account bante hi `referrals`
row (pending) + `users.referred_by` set hota hai; institute join code ke saath
dono ek saath chal sakte hain. Reward admin payment approval ke transaction
ke andar milta hai, sirf referred user ki pehli approved payment par
(idempotent — dobara approve/doosri payment par nahi). Balance alag column
nahi: rewarded commission − (requested + paid payouts). Payout request aur
admin paid/reject row lock ke saath hote hain taake balance double-spend na ho.
Tables na hon to referral chup chaap skip, payments/site nahi tootte.

## Paper generation
`pick_questions()` chapters/type/count ke hisaab se sawal chunta hai
(ready test deterministic, make-test har dafa naye), `save_generated_paper()`
paper code ke saath save karta hai, `render_paper()` preview/print HTML deta hai,
`download-word.php` Pro + daily limit check karke .docx deta hai.

## Support chat
`support.php` (user) + `admin/support.php` (inbox). Send = form POST + redirect
(CSRF ke saath). Receive = `support-poll.php` JSON polling har ~5 second.
Images `uploads/support/` mein random naam, `support-image.php` login +
ownership check ke baad deta hai. Tables na hon to setup notice, site nahi tootti.

## PWA
- `sw.js` root par (scope poori app, subfolder samet), versioned cache.
  **CSS/static change par `CACHE_VERSION` barhao.**
- Strategy: PHP pages network-first (offline → `offline.html`), static
  cache-first; POST, login/logout, `admin/`, support-poll/image, downloads,
  `uploads/` kabhi cache nahi.
- Icons PNG files nahi hain: `assets/icons/icon.php?size=192|512|180`
  GD se generate karta hai (GitHub push text-only hai, is liye ye tareeqa).
- Install: localhost par chalega, LAN IP par nahi, live par HTTPS lazmi.

## Security boundaries
- Prepared statements har jagah; output `e()`; POST par CSRF.
- Ownership checks: support thread, payment file, downloads — doosray ka
  record id badal kar nahi khulna chahiye.
- Upload validation: mime whitelist (jpg/png/webp/gif), ~2MB, random naam,
  uploads folder mein script execution band (`.htaccess`).
- Secrets sirf `config.php` mein, jo Git se bahir hai.
- Root `.htaccess`: `.git/`, `includes/`, `database/`, `docs/`, `node_modules/`,
  `config*.php`, `package*.json`, `*.md`, `*.sql`, dotfiles direct HTTP par 403.
- Headers: `send_security_headers()` (helpers.php) — X-Frame-Options SAMEORIGIN,
  nosniff, Referrer-Policy, Permissions-Policy. Strict CSP jaan boojh kar nahi
  (inline scripts, nav.js, Google Sign-In).
- Rate limits + anti-bot: `includes/security.php`, `rate_limits` table
  (na ho to session fallback). Turnstile sirf jab Admin > Settings mein keys hon.
  Proxy/Cloudflare ke peeche asal IP ke liye `config.php` → `trusted_ip_header`.

## Deployment
- Abhi: Umer ka XAMPP (`C:\xampp\htdocs\my_futre`), GitHub se `git pull`.
- Live (PLANNED): PHP + MariaDB hosting, HTTPS, `config.php` server par banao,
  SQL import order DATABASE.md wala, `create-admin.php` admin banane ke baad
  delete karo, `uploads/` writable rakho, backup schedule lagao.
- Backup: database + `config.php` + `uploads/` — code GitHub par safe hai,
  ye teen cheezein sirf Umer ke PC par hain.
