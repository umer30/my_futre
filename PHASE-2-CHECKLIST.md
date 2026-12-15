# Phase 2 Modernization Checklist

Scope: AJAX/Fetch modernization for the existing PHP application. Work directly on `main`; no feature work outside this checklist until Phase 2 sign-off.

## Stage 1 — AJAX selector navigation

- [x] AJAX-enhanced GET selector forms and explicitly marked category links exist.
- [x] Loading bar and main-content loading feedback exist.
- [x] Same-origin PHP URL checks and normal-navigation fallback exist.
- [x] Static audit: pages containing scripts inside the fetched `main` must use full navigation, because scripts parsed with `DOMParser` do not execute automatically.
- [x] Local browser test: subject/class selectors on Ready Tests, MCQ Bank, Test Schedule, Create Your Own Test, and Syllabus Division (user-reported pass; MCQ selector rechecked locally).
- [x] Local browser test: category links, browser Back/Forward, refresh, and direct URL access.
- [x] Local browser test: server-error fallback and pages with inline scripts.
- [x] Local browser test: network failure fallback (simulated Fetch rejection forced normal full navigation).

## Stage 2 — Search, filters, and bulk selection

- [x] Ready Tests client-side search (Vue).
- [x] Syllabus Division chapter-table search.
- [x] MCQ Bank chapter search.
- [x] MCQ Bank Select visible / Clear visible and selected count; locked chapters excluded from bulk selection.
- [x] Local browser test: search results/counts, empty results, locked chapters, and bulk selection (Ready Tests, MCQ Bank, and Syllabus Division).
- [x] Confirm selected checkboxes remain correct when changing mode or subject (mode keeps current choices; subject change clears old choices).

## Stage 3 — AJAX action audit

- [x] Audit forms and actions to identify which safe GET/filter actions benefit from Fetch.
- [x] Keep state-changing POST actions on normal form submission unless there is a clear need and proper CSRF/error handling.
- [x] Document any actions intentionally left as normal navigation.

## Stage 4 — Regression and sign-off

- [x] Verify login form required fields, unauthenticated dashboard redirect, and logout rejects GET.
- [ ] Verify successful login/logout and authenticated session continuity (requires a signed-in test account).
- [ ] Test paper generation, print, answer key, and downloads.
- [ ] Test schedule generation/save/view.
- [x] Test mobile layout (390px viewport has no horizontal overflow), reduced-motion media rules, and console/runtime errors on tested pages.
- [x] Run `npm run build` and fix any build errors (CSS and Vite build passed, exit code 0).
- [ ] Mark Phase 2 complete only after local browser tests pass.

## Action audit notes

- AJAX interception is limited to explicitly marked `data-ajax-form` GET forms and `a[data-ajax-nav]` links.
- Intentionally normal navigation: login/register/password reset; checkout and payment flows; support messages/uploads; paper generation and downloads; schedule save; institute join/update; admin create/update/delete/approve/refund actions; unmarked GET filters and selectors. These actions remain normal form/link navigation; state-changing POST requests are not converted to Fetch.

## Browser test notes (2026-12-16)

- Fixed a blocker found during testing: the shared footer did not load `assets/build/modern-ui.js`, so the Phase 2 search/filter/AJAX features were not running in the browser. The footer now loads the built module.
- Fixed another blocker: `assets/css/modern-ui.css` was not linked in the shared header. It now loads, and reduced-motion rules were verified in the browser.
- Verified: Ready Tests matching and empty search; MCQ chapter matching and empty search; Select visible / Clear visible; locked chapters remain unchecked; selected count; mode switching; subject switching clears old selections; Syllabus Division matching and empty search; category navigation with Back/Forward; refresh/direct URL; server 404 fallback; simulated Fetch/network failure full-navigation fallback; inline-script full-navigation fallback; no console/runtime errors on tested pages.
- Not yet verified: simulated network disconnection; authenticated login/logout; end-to-end paper generation, print, answer key and downloads; schedule generation/save/view. Mobile overflow, reduced-motion rules, fresh-page console errors, and Stage 3 action audit were checked.

## Audit rule

A feature is not considered fully complete just because code is on GitHub. It needs both a code review and a local browser test. Keep status as Done, Testing, or Pending; do not report a completion percentage until acceptance checks are passed.
