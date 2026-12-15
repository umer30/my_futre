# Phase 2 Modernization Checklist

Scope: AJAX/Fetch modernization for the existing PHP application. Work directly on `main`; no feature work outside this checklist until Phase 2 sign-off.

## Stage 1 — AJAX selector navigation

- [x] AJAX-enhanced GET selector forms and explicitly marked category links exist.
- [x] Loading bar and main-content loading feedback exist.
- [x] Same-origin PHP URL checks and normal-navigation fallback exist.
- [x] Static audit: pages containing scripts inside the fetched `main` must use full navigation, because scripts parsed with `DOMParser` do not execute automatically.
- [ ] Local browser test: subject/class selectors on Ready Tests, MCQ Bank, Test Schedule, Create Your Own Test, and Syllabus Division.
- [ ] Local browser test: category links, browser Back/Forward, refresh, and direct URL access.
- [ ] Local browser test: verify fallback on network/server errors and pages with inline scripts.

## Stage 2 — Search, filters, and bulk selection

- [x] Ready Tests client-side search (Vue).
- [x] Syllabus Division chapter-table search.
- [x] MCQ Bank chapter search.
- [x] MCQ Bank Select visible / Clear visible and selected count; locked chapters excluded from bulk selection.
- [ ] Local browser test: search results/counts, empty results, locked chapters, and bulk selection.
- [ ] Confirm selected checkboxes remain correct when changing mode or subject.

## Stage 3 — AJAX action audit

- [ ] Audit forms and actions to identify which safe GET/filter actions benefit from Fetch.
- [ ] Keep state-changing POST actions on normal form submission unless there is a clear need and proper CSRF/error handling.
- [ ] Document any actions intentionally left as normal navigation.

## Stage 4 — Regression and sign-off

- [ ] Test login/logout and session continuity.
- [ ] Test paper generation, print, answer key, and downloads.
- [ ] Test schedule generation/save/view.
- [ ] Test mobile layout, console errors, and reduced-motion behavior.
- [ ] Run `npm run build` and fix any build errors.
- [ ] Mark Phase 2 complete only after local browser tests pass.

## Audit rule

A feature is not considered fully complete just because code is on GitHub. It needs both a code review and a local browser test. Keep status as Done, Testing, or Pending; do not report a completion percentage until acceptance checks are passed.
