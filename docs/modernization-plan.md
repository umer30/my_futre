# Gradual performance modernization

This project remains a PHP + PDO + MariaDB/MySQL application. The modernization is additive: existing server-rendered pages, sessions, CSRF checks, role checks, entitlement checks, payment flow, and paper generation remain authoritative.

## Phase 1 — Asset and database baseline

1. Record a baseline with Chrome DevTools Network (cold load and repeat load), Lighthouse, and representative database queries.
2. Run `npm install` and `npm run build` to generate minified Tailwind CSS and the selective Vue bundle. Commit the generated `package-lock.json` after dependency versions are resolved for repeatable installs.
3. The current custom stylesheet remains in place. Tailwind utilities are additive; migrate page sections gradually rather than replacing the existing design.
4. Review the optional index migration in `database/modernization-indexes.sql`. Back up the database and run it on staging first. Import this SQL through phpMyAdmin or the MariaDB client; it checks for existing indexes before adding them. Check query plans and write overhead before production.

## Phase 2 — Progressive AJAX navigation

Only links marked `data-ajax-nav` are enhanced. They use same-origin GET requests, replace the server-rendered main content, update browser history, and fall back to normal navigation on errors. Forms and POST requests are not intercepted. Never put payment, logout, account changes, or admin actions behind GET navigation.

## Phase 3 — Selective Vue 3

Vue is bundled only for small interactive islands. The first example is client-side filtering of already-rendered ready tests. The PHP response and server-side access checks remain the source of truth. Do not move authorization, payment decisions, or Pro entitlement checks into browser code.

## Build and verify

- Node.js 20+ recommended; run `npm install`, then `npm run build`.
- Confirm `assets/css/tailwind.css` and `assets/build/modern-ui.js` exist before deploying.
- Check desktop/mobile, login/logout, CSRF-protected forms, payment checkout, file uploads, print layouts, PWA install/offline behavior, and direct URLs to Pro content.
- Confirm POSTs are never cached by the service worker and private/admin responses remain network-only.
- Compare before/after transfer size and response timings; do not claim a performance improvement until measured.
- If assets change, increment `CACHE_VERSION` in `sw.js` and deploy the PHP files and generated assets together.

## Rollback

Remove the optional stylesheet/script includes or deploy the previous commit. The original CSS and ordinary server navigation remain functional. Do not roll back or replace authentication/security changes as part of this performance PR.
