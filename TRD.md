# TRD.md — Technical Requirements (versions, stack, auth)

> Pehle [STATUS.md](STATUS.md) aur [AGENTS.md](AGENTS.md) parho.
> Architecture ki tafseel [ARCHITECTURE.md](ARCHITECTURE.md) mein hai; ye file sirf
> **pakki technical shartein** rakhti hai taake AI apni marzi ka stack/version na laye.
> Last updated: **18 Dec 2026**

## 1. Runtime versions (pinned)

| Cheez | Minimum (code is se kam par nahi chalega) | Target (isi par test karo) | Kyun |
|---|---|---|---|
| PHP | **8.0** | **8.2.12** (XAMPP 8.2.12, Umer ka PC) | Code `str_contains()` use karta hai (PHP 8.0+). |
| MariaDB | **10.2.7** | **10.4.32** (Umer ka PC) | `JSON` columns (10.2.7+), `ADD COLUMN/INDEX IF NOT EXISTS` (10.1.4+). |
| Apache | 2.4 | **2.4.58** (Win64, OpenSSL 3.1.3) | `.htaccess` se `uploads/` mein script band. |
| Browser | Chrome/Edge/Firefox ke last 2 versions, Android Chrome | — | PWA + print. |

> Target versions Umer ke XAMPP se 18 Dec 2026 ko liye (phpMyAdmin home). XAMPP update ho
> to yahan bhi badlo. Live hosting lene se pehle hosting ka PHP/MariaDB version is table
> se milao: PHP 8.2+ aur MariaDB 10.4+ behtar, minimum column se kam bilkul nahi.

**MySQL rule:** live par MySQL ho to bhi SQL MariaDB-compatible likho
(`DATETIME`, koi `CAST(... AS JSON)` nahi) — AGENTS.md dekho.

## 2. Zaroori PHP extensions

| Extension | Kahan use hota hai | Na ho to |
|---|---|---|
| `pdo_mysql` | Har page (`includes/db.php`) | Site nahi chalegi |
| `mbstring` | Urdu/English text cut/upper (`mb_*`) | Urdu text toot sakta hai |
| `zip` (`ZipArchive`) | Word .docx (`includes/docx.php`) | Word download band (code check karta hai) |
| `gd` | PWA icons (`assets/icons/icon.php`) | Install icons nahi banenge |
| `curl` (ya `allow_url_fopen`) | Google Sign-In token verify (`includes/google.php`) | Google login fail |
| `fileinfo` | Upload/file mime check (`mime_content_type`) | Screenshot/support image/past paper files fail |
| `session`, `json` | Login, JSON columns | Site nahi chalegi |

XAMPP mein ye sab by default ON hain; live hosting par confirm karo.

## 3. Stack faislay (locked)

- **Backend:** plain PHP 8, server-rendered pages, PDO prepared statements.
  Koi framework (Laravel waghera), koi Composer package nahi.
- **Database:** MariaDB, `utf8mb4_unicode_ci`. Schema/seed/update SQL files
  `database/` mein, idempotent (DATABASE.md mein import order).
- **Frontend:** vanilla HTML/CSS/JS. Asal CSS `assets/css/style.css`
  (admin bhi isi se), JS `assets/js/*.js` (`nav.js`, `paper-fit.js`, `print-flow.js`,
  `dashboard.js`, `admin-ajax.js`, `pwa.js`). Koi CDN nahi; fonts self-hosted
  `assets/fonts/` (Mona Sans, Noto Nastaliq Urdu, Kalam).
- **PWA:** `manifest.webmanifest` + `sw.js` (`CACHE_VERSION` har CSS/JS change par barhao).
- **Word/PDF:** Word = `ZipArchive` se haath ka .docx; PDF = browser "Print → Save as PDF".

### Vite / Tailwind / Vue — HATA DIYA (18 Dec 2026, Umer ka faisla)
Koi page in build files ko load nahi karta tha, is liye `package.json`, `vite.config.js`,
`assets/css/tailwind.src.css`, `assets/css/modern-ui.css`, `assets/js/modern-ui.js`,
`assets/build/`, `PHASE-2-CHECKLIST.md` aur `docs/modernization-plan.md` hata diye gaye.
**Rule: koi npm / build step / Tailwind / Vue nahi** — sirf plain PHP + vanilla CSS/JS.
(`make-test.php`, `mcq-bank.php`, `schedule.php` ke forms par bacha hua `data-ajax-form`
attribute be-asar hai; forms normal GET submit hote hain.)

## 4. Auth aur access (pakki shartein)

- Session based login, `password_hash()` / `password_verify()`.
- Roles: `institute`, `teacher`, `student`, `admin` (`users.role`).
- Login zaroori pages top par `require_login()`; admin pages `require_admin()`.
  Abhi login-only: `dashboard.php`, `checkout.php`, `support.php`, `referral.php`
  + poora `admin/`. Baqi pages public hain lekin andar entitlement check karte hain.
- **Entitlement hamesha server-side:** `can_access_chapter()`,
  `can_access_ready_test()`, `has_active_subscription()`, `has_institute_pro()`
  (`includes/auth.php`). UI ka lock sirf dikhawa hai.
- Login throttling: `login_attempts`. Rate limits + anti-bot: `includes/security.php`
  (`rate_limits` table, na ho to session fallback; honeypot + signed min fill time;
  Cloudflare Turnstile **optional** — keys Admin > Settings mein, khaali = band).
  Root `.htaccess` `includes/`, `database/`, `*.md`, `*.sql`, `config*.php` waghera par 403;
  `send_security_headers()` (X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy).
- Password reset: `password_reset_tokens`
  (sha256 hash, 1 ghanta expiry, rate limit). Google Sign-In: ID token
  server-side verify (aud/iss/exp/email_verified/nonce), client secret nahi.
- Har POST par CSRF, har output `e()`, har query prepared statement.
- Uploads: jpg/png/webp/gif, ~2MB, random naam, private serving
  (`admin/payment-file.php`, `support-image.php`).
- PostgreSQL wala RLS yahan **nahi** hai — row ki ownership PHP mein check hoti hai
  (support thread, payment file, saved schedule, downloads).

## 5. Config / secrets

- `config.php` (template: `config.example.php`) — DB credentials, `mail_from` waghera.
  **Kabhi GitHub par nahi.** `uploads/` bhi nahi.
- Prices, wallet numbers, limits (`word_daily_limit`, past paper free limit,
  referral %) `settings` table se — code mein hardcode nahi.

## 6. Kya mana hai (AI ke liye)
- Naya framework, ORM, Composer package, CDN, ya build step laana — Umer ki
  approval ke baghair nahi.
- MySQL-only SQL (`CAST AS JSON`, `JSON_TABLE` waghera).
- Client-side sirf check karke Pro content dena.
