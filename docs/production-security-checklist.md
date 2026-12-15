# Production security checklist

The real `config.php` is ignored by Git, so it cannot be verified from this repository. Complete these checks on the actual hosting account before launch.

## Required configuration
- Copy `config.example.php` to `config.php`; never commit credentials, SMTP passwords, or reset links.
- Use a dedicated database account with only required permissions and a strong password; do not use MySQL root on production.
- Set `base_url` to the exact public HTTPS URL without a trailing slash, and set `mail_from` to an authorized sender address.
- Configure and test a reliable production mail transport. This app uses PHP `mail()`; local XAMPP normally cannot send email by default.
- Enforce HTTPS at the server/reverse proxy and redirect HTTP to HTTPS. Trust forwarded headers only from a configured trusted proxy.
- Verify session cookies are Secure on HTTPS, HttpOnly, SameSite=Lax, and strict session mode is enabled.
- Delete `create-admin.php` from the live server after creating the first admin.
- Ensure config files and logs cannot be downloaded, errors are not displayed to visitors, and uploads cannot execute PHP.
- Import `database/update-auth-security.sql` before enabling password recovery.

## Authentication tests
1. More than 10 failed attempts for one email in 15 minutes should be throttled across IPs.
2. More than 30 failed attempts from one IP in 15 minutes should be throttled.
3. If the login-attempts table is unavailable, login should fail closed rather than skip throttling.
4. Logout is POST-only, CSRF-protected, and expires the session cookie.
5. Reset tokens are random, only SHA-256 hashes are stored, links expire in one hour, and each token is single-use.
6. Reset requests show the same public response whether or not an email exists; requests are limited to 3 per email/IP per hour.
7. Confirm all protected pages enforce login/role checks and all state-changing forms use CSRF protection.

## Limitations
Repository review cannot verify the live hosting configuration, PHP runtime, mail transport, or production logs. This checklist is not a penetration test; run it on staging and review server logs before release.
