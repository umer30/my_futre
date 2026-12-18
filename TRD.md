# TRD.md — Technical Requirements (versions, stack, auth)

> Pehle [STATUS.md](STATUS.md) aur [AGENTS.md](AGENTS.md) parho.
> Architecture ki tafseel [ARCHITECTURE.md](ARCHITECTURE.md) mein hai; ye file sirf
> **pakki technical shartein** rakhti hai taake AI apni marzi ka stack/version na laye.
> Last updated: **18 Dec 2026**

## 1. Runtime versions (pinned)

| Cheez | Minimum (code is se kam par nahi chalega) | Target (isi par test karo) | Kyun |
|---|---|---|---|
| PHP | **8.0** | XAMPP 8.2.x (PHP 8.2) | Code `str_contains()` use karta hai (PHP 8.0+). |
| MariaDB | **10.2.7** | XAMPP wali MariaDB 10.4.x | `JSON` columns (10.2.7+), `ADD COLUMN/INDEX IF NOT EXISTS` (10.1.4+). |
| Apache | 2.4 | XAMPP wala | `.htaccess` se `uploads/` mein script band. |
| Browser | Chrome/Edge/Firefox ke last 2 versions, Android Chrome | — | PWA + print. |

> ⚠️ **Umer ka asal XAMPP version abhi docs mein likha nahi.** Check karke yahan
> "Target" column update karo: XAMPP Control Panel ka title, ya
> `C:\xampp\php\php.exe -v` aur phpMyAdmin home page par "Server version".
> Live hosting lene se pehle hosting ka PHP/MariaDB version is table se milao.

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
  (+ `admin.css`), JS `assets/js/*.js` (`nav.js`, `paper-fit.js`, `print-flow.js`,
  `dashboard.js`, `admin-ajax.js`, `pwa.js`). Koi CDN nahi; fonts self-hosted
  `assets/fonts/` (Mona Sans, Noto Nastaliq Urdu, Kalam).
- **PWA:** `manifest.webmanifest` + `sw.js` (`CACHE_VERSION` har CSS/JS change par barhao).
- **Word/PDF:** Word = `ZipArchive` se haath ka .docx; PDF = browser "Print → Save as PDF".

### Vite / Tailwind / Vue — FAISLA PENDING
Repo mein `package.json` (vue ^3.5.17, vite ^6.3.5, tailwindcss ^4.1.11),
`vite.config.js`, `assets/css/tailwind.src.css`, `assets/css/modern-ui.css`,
`assets/js/modern-ui.js` aur `assets/build/modern-ui.js` maujood hain.
**18 Dec 2026 check (GitHub `main`):** koi bhi PHP page in build files ko load nahi karta
(`modern-ui` / `tailwind` ka koi `<link>`/`<script>` nahi). Lekin `PHASE-2-CHECKLIST.md`
kehta hai ke footer/header ne kabhi `assets/build/modern-ui.js` aur `modern-ui.css` load kiye
the (Ready Tests Vue search waghera) — shayad woh revert ho gaye. **Umer ke PC par check karo:**
`findstr /s /i "modern-ui tailwind" includes\*.php` — kuch na mile to site plain PHP par hai.
Umer ka faisla aane tak:
- Naya code **npm/Tailwind/Vue par depend na kare**.
- `PHASE-2-CHECKLIST.md` (Vue/AJAX search) isi faislay se juri hai: "hata do" par woh
  checklist bhi band/archive karo.
- Faisla "hata do" ho to upar wali files delete karo; "rakho" ho to versions
  exact pin karo (`^` hata kar) aur `package-lock.json` commit karo.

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
