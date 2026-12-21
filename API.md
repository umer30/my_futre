# API.md — Endpoints

> Pehle [STATUS.md](STATUS.md) parho.
> **Is site ki koi public REST API nahi hai.** Pages server-rendered PHP hain.
> Neeche sirf woh internal endpoints hain jo browser JS ya download ke liye hain.
> Nayi API tabhi banao jab asal zaroorat ho (maslan mobile app) — pehle Umer se poochho.

## Internal endpoints (actual)
| Endpoint | Method | Kaam | Auth |
|---|---|---|---|
| `support-chat.php` | GET `?action=open` / POST `action=send` | Chat panel: taaza open baat-cheet + messages (admin jawab read mark, `unread` baqi); send = message / image (thread na ho to nayi banti, subject = pehli line). JSON; guest **401**, ghalat CSRF **403**, validation **422** | Login (admin ko `{admin:true}`); POST par CSRF; sirf apni baat-cheet |
| `support-poll.php` | GET | Support thread ke naye messages JSON mein (`thread_id`, `after_id`) | Login; sirf apna thread, admin koi bhi |
| `support-image.php` | GET | Support chat ki image private serve karna | Login + thread ownership ya admin |
| `download-word.php` | POST | Paper ki .docx Word file (Pro, 5/day limit) — paper edit ke text edits bhi | Login + Pro entitlement + CSRF |
| `paper-edit.php?code=` | GET | Bana hua paper edit mode mein (sawal par tap → popup) | Paper ka malik (account) ya usi session ka guest paper; admin |
| `paper-edit.php` | POST | JSON actions: `get`, `list` (chapter ke sawal), `replace`, `random`, `text`, `delete`, `reset`; jawab mein naya paper HTML + `used` / `limit` (free had) | Malik + CSRF; naya sawal same subject + same type + khula chapter (Pro sawal free user ko nahi), paper mein kam se kam 1 sawal; free account/guest har paper ke `paper_edit_free_limit` (default 2) sawal — upar 403 + `pro_url` |
| `coupon-check.php` | POST | Coupon validate, JSON (15 / 10 min, phir 429) | Login + CSRF |
| `google-auth.php` | POST | Google ID token verify karke login | CSRF + session nonce |
| `admin/payment-file.php` | GET | Payment screenshot admin ko dikhana | Admin only |
| `assets/icons/icon.php?size=192\|512\|180&maskable=1` | GET | PWA icon PNG (GD se generate) | Public |
| `manifest.webmanifest` | GET | PWA manifest | Public |
| `sw.js` | GET | Service worker (cache strategy ARCHITECTURE.md mein) | Public |
| `offline.html` | GET | Offline fallback page | Public |
| `test-papers.php` | GET `?class_id=&subject_id=` | Test Papers list (class tab, subject chip, series sections) | Public (free) |
| `test-paper.php?id=` | GET (`&print=1` = khud print, `&medium=english\|urdu\|dual` — sirf Urdu wale papers, default dual) | Ek test paper; login + Institute profile ho to apna naam/logo/footer; 404 agar nahi | Public (free) |
| `smart-syllabus.php` | GET `?class=<slug>&subject=<slug>` (dono optional) | Smart Syllabus: class cards → subjects → excluded chapters/topics + official PDF; ghalat slug 404 | Public (free) |
| `smart-syllabus-pdf.php` | GET `?class=<slug>[&subject=<slug>][&dl=1]` | Smart Syllabus ki printable A4 sheet (poori class ya ek subject); free = site mark, Pro = institute naam/logo; ghalat slug 404 | Public (Pro branding server-side `has_active_subscription`) |
| `smart-syllabus-file.php?id=` | GET (`&dl=1` = download) | Official Smart Syllabus PDF inline (CSP sandbox); sirf active file, warna 404 | Public (free) |
| `model-papers.php` | GET `?class=9th-class\|10th-class\|1st-year\|2nd-year` (optional) | Model Papers 2027: class cards (count folder scan se) → subjects (View PDF / Download, search); ghalat class 404 | Public (free) |
| `model-paper-file.php` | GET `?class=<slug>&file=<naam>.pdf` (`&dl=1` = download) | Official PECTAA model paper PDF, `uploads/Model-Paper-2027/` se; naam scan list mein + realpath guard + mime check, warna 404 | Public (free) |
| `admin/model-papers.php` | GET | Model Papers folder ka read-only status (ginti, files, size, masle) | Admin only |
| `passing-tips.php` | GET `?class=<slug>` (optional) `&subject=<slug>` (optional) | Passing Tips 2027: class cards → subjects → 3 plan (Weak / Average / Topper; `#weak\|#average\|#topper`) ya tips mode; ghalat slug 404 | Public (free) |
| `passing-tips-pdf.php` | GET `?class=&subject=&plan=weak\|average\|topper` (`&dl=1` = popup khud) | Plan ki A4 sheet (Save as PDF); Pro = institute naam / logo, free / guest = locked + Go Pro; tips subject / ghalat plan 404 | Public (print/PDF Pro) |
| `test-paper-word.php?id=` | GET (`&medium=` jaisa upar) | Test paper ki .docx (koi quota nahi); 404 agar nahi, 500 agar ZipArchive nahi | Public (free) |

## Form POST endpoints (pages khud handle karte hain)
`login.php`, `register.php`, `checkout.php` (payment submit),
`coupon-check.php` (plans popup coupon AJAX, JSON, login + CSRF),
`make-test.php` (paper generate), `support.php` / `admin/support.php`
(message send, close/reopen), `dashboard.php` (profile/logo),
`schedule.php`, `my-schedule.php` (apna schedule delete, sirf owner),
`my-teachers.php` (`action` = `add` | `access` | `reset` | `remove`, `member_id`; sirf active Institute Plan ka owner,
sirf apne institute ke teacher members; `reset` sirf owner ke banaye accounts), aur admin pages ke CRUD forms.
`login.php` ka `email` field email ya username dono leta hai (`@` = email).
`schedule-pdf.php?id=` GET page hai (owner/admin + class subscription), koi DB write nahi. Sab par CSRF token lazmi hai.

## Conventions
- **Auth:** PHP session cookie. Authorization hamesha server-side
  (`require_login`, `require_admin`, ownership checks) — client par bharosa nahi.
- **CSRF:** har POST form mein `csrf_field()`, handler mein `csrf_check()`.
- **JSON:** `support-chat.php`, `support-poll.php` aur `coupon-check.php` JSON dete hain; error par bhi JSON,
  HTML error page nahi. `coupon-check.php` limit par **429** + `{"ok":false,"message":...}`
  (15 checks / 10 min, user + IP).
- **Rate limits / anti-bot:** `includes/security.php` (`rate_limit_*`, `bot_guard_*`).
  Public forms (login, register, forgot-password, institute lead) mein honeypot `website`
  + signed `form_ts` (min ~1.5s) + optional Turnstile; limits ki list `security_limit()` mein.
- **Validation:** server-side har input; upload mime whitelist + size limit.
- **Secrets:** koi API key client-side nahi; config sirf `config.php` mein
  jo Git se bahir hai.
- **Rate/abuse:** login throttling (`login_attempts`), support message
  rate sanity (15/min), max 5 open support threads per user,
  Word download 5/day.

## External services
- Abhi koi external API integration nahi hai. Payment manual hai
  (JazzCash/Easypaisa screenshot + admin approval), koi gateway nahi.
- Google Sign-In: GIS ID token `google-auth.php` (same-origin POST, CSRF +
  nonce) par aata hai, server `oauth2.googleapis.com/tokeninfo` se verify
  karta hai. Client ID settings mein hai (public), secret hai hi nahi.
- Cloudflare Turnstile: ban gaya, **optional** (login/register/forgot/institute lead);
  keys Admin > Settings mein, khaali = band.
- Email: forgot-password PHP `mail()` se link bhejta hai (live par mail setup chahiye).
  PLANNED: email verification.

## Agar kabhi API banani pare (future)
- `/api/` folder, JSON responses, session ya token auth, har endpoint par
  entitlement check server-side, versioning (`/api/v1/`).
- Pehle PRD/STATUS update karo aur Umer se approval lo.
- `bundles.php` POST (CSRF): action=print|word, subject_id ya class_id, medium, answer_key. Word sirf Pro subject file, daily limit.
- `past-papers.php` GET filters (class_id, subject_id, board, year, group, q); `past-paper-view.php` GET id — paper view page (sidebar + preview + download); `past-paper-preview.php` GET id — inline PDF preview, entitlement check, free limit nahi khaata; `past-paper-download.php` POST (CSRF) id — entitlement + free-limit check ke baad private PDF ya external link redirect; `past-paper-print.php` POST (CSRF) id+medium/answer_key/bubble/layout — structured paper ka print/PDF (limit log); `past-paper-word.php` POST (CSRF) id+medium/answer_key — structured paper ki .docx, sirf Pro + rozana Word limit. `admin/past-papers.php` POST (CSRF, admin) create/update/delete + PDF upload + structured sawal add/edit/delete/reorder/bulk paste import.
- Smart Syllabus: `make-test.php` POST `smart=1` aur `mcq-bank.php` POST (multi) `smart=1` — server poore nikale chapters hata deta hai (warning); `ready-test.php` GET — test mein nikala hua chapter ho to default sirf baqi chapters se paper (20 Dec se default on; `smart=0` = band); Make Test / MCQ Bank form mein bhi `smart` default 1; `syllabus.php#smart` box. Data `smart_syllabus` table.
- `pairing-scheme.php` GET subject_id + medium (free summary; admin scheme ho to woh, warna estimated); POST (CSRF) printable sheet colour/B&W, free par site mark, Pro par institute branding.
- `admin/pairing-schemes.php` POST (CSRF, admin) save/delete/copy scheme + paste-rows import.
- `admin/smart-syllabus.php` POST (CSRF, admin) `row_add` / `row_edit` / `row_delete` (smart_syllabus rows, subject + chapter class ke andar check) aur `file_add` (PDF upload) / `file_toggle` / `file_delete`.
