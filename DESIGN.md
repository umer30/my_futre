# DESIGN.md — Design System

> Asal CSS: `assets/css/style.css`. Tokens neeche wahi hain jo code mein hain.
> Reference (WAQAX) ka look/flow match hai, lekin **naam, logo, copy apni hai**.

## Visual direction
Royal-blue, safed cards, pale blue-grey background. Short home page:
hero card → Choose your class → 2 resource cards → footer.
Container max-width **1130px**, center.

## Colors (CSS variables, `:root`)
| Token | Value | Use |
|---|---|---|
| `--blue` | `#0B5ED7` | Primary, brand, buttons |
| `--blue2` | `#1266E3` | Links, headings accent |
| `--bright` | `#2F86FF` | Gradient, highlights |
| `--navy` / `--ink` | `#0B1F3A` | Headings/text |
| `--footer` | `#0A1730` | Footer background |
| `--bg` | `#EEF3F8` | Page background |
| `--card` / `--panel` | `#fff` | Cards/panels |
| `--muted` | `#64748B` | Secondary text |
| `--line` | `#DCE6F2` | Borders |
| `--pale` | `#EAF2FE` | Pale blue fills, Free demo pill |
| `--purple` | `#7C3AED` | Class 10 accent |
| `--teal` | `#0F766E` | 1st Year accent |
| `--green` | `#16A34A` | Free/success, Class 9 ke saath bhi |
| `--orange` | `#F97316` | 2nd Year accent |
| `--pink` | `#E11D63` | E-Sheet tile |
| `--maroon` | `#9F1239` | Subject tiles |
| `--free-bg` | `#DCFCE7` | Free badge background |
| `--pro-bg` / `--pro-ink` | `#FFF7ED` / `#EA580C` | Pro/lock badge |
| `--red` | `#C62828` | Print/PDF button |

Class colour coding: **Class 9 blue, Class 10 purple, 1st Year teal, 2nd Year orange.**
Subject tiles abbreviation ke saath (Ph/Ch/Bi/Ma/CS/En/Ur/Is/TQ), accent palette se.

## Dark mode (`html[data-theme="dark"]`)
`--bg:#071426`, `--card:#0D1B30`, `--header-bg:#0E1E38`, text white,
links `#3B9CFF`, `--line:#1E3555`. Moon button toggle, `localStorage` mein save,
page load par flash ke baghair apply. **Paper preview hamesha white** (print ke liye).

## Typography
**Mona Sans** (variable: weight 200–900, width 75–125%) — poori site ka UI font,
self-hosted `assets/fonts/` se (`@font-face`, koi CDN nahi, XAMPP par offline chale).
Token: `--font-ui` (Mona Sans → Segoe UI → system). Sirf Latin subset hai, is liye
Urdu glyphs khud Segoe UI / Nastaliq stack par girte hain.
Headings 800, `font-stretch:106%`, letter-spacing `-.025em` (h1) / `-.015em` (h2).
Home hero h1: `font-stretch:112%`, `clamp(34px,4.5vw,60px)`, line-height 1.03.
**Kalam** (400) — sirf home hero ke "Pehle" haath-se-likhe note ke liye; kahin aur nahi.
**Urdu (screen):** `.urdu`, `.urdu-steps` → self-hosted Noto Nastaliq Urdu (family naam
`"TS Nastaliq"`, Arabic subset, ~160KB). **Paper ke andar** (`:where(.paper) .urdu`) purana
stack hi rehta hai, taake paper ki lines/page count na badlein.
**Numerals:** Mona Sans ka tabular zero slashed hai (Ø jaisa), is liye UI mein `tabular-nums`
nahi; proportional lining figures. Paper apne Arial/Georgia par.
**Specificity rule:** paper-guard rules hamesha `:where(...)` mein (specificity 0), warna wo
`.board-paper` ke apne fonts ko override kar dete hain (18 Dec ko yehi bug pakda gaya).
**Paper font kabhi nahi badalta:** `.paper` aur `.ppv-fake-paper` `--font-legacy`
(Segoe UI stack) par hain, board paper apna Arial/Georgia rakhta hai, aur `@media print`
mein body bhi `--font-legacy` par. Naya font sirf screen UI ke liye.
Licence: SIL OFL (`assets/fonts/OFL-*.txt`). Font file badlo to `sw.js` PRECACHE + CACHE_VERSION.
Eyebrow labels 11px uppercase, letter-spacing `.14em`, blue.
Urdu: Nastaliq font stack fallback, line-height ~2.1, `[dir=rtl]` support.

## Surfaces / states (polish layer, 18 Dec 2026)
- Shadows layered: `--shadow-sm` (1px + 4px/12px soft), `--shadow` (2px + 14px/30px soft); dark mein gehre.
- `--muted` light `#56677D` (bg `#EEF3F8` par ≥4.5:1).
- Buttons: hover darker blue `#0A53C0` + soft blue shadow, `:active` 1px neeche; ghost hover = pale bg.
- Inputs: hover border `#B9CDE6`, focus = outline (a11y) + 4px soft ring; placeholder `#66768C`.
- Tables: `th` 13px/700; row hover sirf non-paper tables par (`tbody tr:not(.paper tr):hover`).
- Nav: active link ke neeche 2px blue bar; dark mode mein nav/footer links light (`#E3ECF7`/`#DCE8F7`).
- Ye sab `style.css` ke aakhir mein "Polish layer" block mein. Admin bhi `style.css` use karta hai (purani `admin.css` 22 Dec ko hata di, kahin load nahi hoti thi).

## Navigation motion (nav.js)
- Allowlist pages bina reload: purana `<main>` 0.12s fade-out, naya 0.24s fade + 10px upar (ease-out-expo).
  `view-transition-name` sirf transition ke dauran (warna `<main>` stacking context ban kar modals dabata).
- Load 120ms se lamba ho to upar 3px blue progress line. Reduced motion par koi animation nahi.
- Kisi link ko normal reload chahiye to `data-no-nav` lagao.
- Rukh (IP-6.6): `html[data-nav-dir]` = `forward` (link: naya `tsInR` .3s daayen se, purana `tsOutL` .16s),
  `back` (Back: `tsInL` / `tsOutR`), `fade` (tab bar, GET filter form: upar wala fade-up). Faasla
  `--nav-in`/`--nav-out` = 48/28px ≤760px, 20/12px desktop. Sirf View Transitions wale browsers.
- Naye `<main>` ki `<script>` swap ke baad chalti hain; page script ke document/window listeners agle swap par
  hat jate hain. Page script mein timer loop ho to `el.isConnected` check karke rukna. Top-level `const`/`let`
  page scripts mein mat likho (dobara visit par redeclare error) — `var`/IIFE use karo.
- Bahar (normal reload): login/register/forgot/reset, checkout, support, Word download, admin.
- Skeleton: load 200ms se lamba ho to `main` ke bachche chhup kar `.ts-skel` (cards / paper / text) aata hai —
  `--card` + `--line` cards, shimmer `#DAE4F0→#F0F5FA` (dark `#132740→#1D3758`) 1.4s linear; min 250ms dikhe.
  Naya page type ho to `nav.js` ki `SKEL_PAPER` / `SKEL_TEXT` list mein daalo (baqi sab cards).

## Offer + popup motion (plans.php)
- Popup: backdrop `rgba(7,17,36,.58)` + 4px blur, 0.18s fade; card 0.28s slide-up (22px, ease-out-expo);
  band honay par 0.17s. ≤640px par bottom sheet (upar radius 22, grab handle, card khud scroll).
- Price hero: pro-bg → card gradient, kati hui regular price (red line), badi price 32–42px/900,
  gol orange "% OFF" stamp (-12deg, spring entry). Bachat pill = free-bg/green.
- Countdown card: navy `#0B1F3A` + blue/orange radial glow, 4 tiles (sec tile orange), LIVE tag,
  pulsing dot, 6px amber→orange bar. Label "Offer ka aakhri din" red jab < 24h.
- Honesty rule: offer/countdown sirf admin settings se; khaali ho to kuch nahi dikhta. Fake reset timer kabhi nahi.
- Reduced motion: stamp/pulse/slide sab band; print mein offer blocks hidden.

## Popups = bottom sheet phone par (IP-6.4)
- ≤640px: har popup (`.modal-card`, `.pairing-modal`, `.pairing-dl-modal`) neeche chipka, poori chaurai,
  upar radius 22, max-height `100dvh - 14px`, andar scroll, `tsSheetUp` .32s; 42×5px grab handle
  (green head par safed 50%). Desktop: `tsFadeIn` backdrop + `tsCardUp` card.
- Swipe down (`assets/js/sheet.js`): 30% height (max 140px) ya flick (>0.55px/ms aakhri 120ms, >40px)
  par band (.2s), warna .28s wapas. Band = backdrop click, is liye naya popup bhi yahi pattern rakhe:
  backdrop par click se band, aur card selector `sheet.js` ki `CARDS` list mein.
- Accessibility (IP-6.11): safed text wali tile/button par `#F97316`/`#16A34A` nahi — `#C2410C`/`#15803D`
  (4.5:1). Hara text `--green-ink`. Har form field ka `<label for>` + `id`. Heading darja na chhodo: card
  ke andar chhota title chahiye to `<h2 class="h3">`; footer `.foot-h`. Paragraph ke text link underline.
  Naya font aaye to `includes/header.php` mein preload aur file ka naya naam (1 saal cache).
- Offline (IP-6.10): patti `.ts-offline` = `--ink` par `--card` text, pill, halka safed ring (gehre
  footer par bhi dikhe); desktop neeche beech, phone par baayen (support button ki jagah chhod kar).
  `offline.html` apne inline tokens rakhta hai (style.css ke baghair bhi chale). Naya public page bane
  to `includes/header.php` ki offline list mein daalo; login/Pro/paper wala kabhi nahi.
- Install (IP-6.9): browser/app ki status bar = header ka rang (`theme-color` light `#FFFFFF`, dark
  `#0E1E38`; theme badalne wala naya button bane to `#theme-color-meta` bhi badle). Shortcut icons
  `icon.php?size=96&g=…`: blue gradient + safed tile + neela glyph (tile ke andar, maskable safe zone).
  Bars (tab/paper/logo) `user-select:none`; content kabhi nahi.
- Press (IP-6.8): `sheet.js` `[data-pressed]` = `sm` (`scale:.96`), `lg` (>320px chaura, `.985`), `text`
  (inline link, opacity .6); `.btn`/paper bar/mode button par `brightness(.93)`. `scale` property hai,
  `transform` nahi (maujooda transform na toote). Touch par ~35ms rAF intezar; release ≥90ms baad.
  Kisi cheez par press na chahiye to woh link/button/label na ho, ya disabled ho.
- Paper bar (IP-6.7, ≤760px): fixed neeche, `--header-bg`, 3 barabar buttons (52px, radius 14, pale/blue;
  PDF solid blue), safe-area padding; is page par tab bar chhupta (`body:has(#paperbar)`). Options =
  `#paper-opts` wrapper (desktop `display:contents`) phone par bottom sheet + "Paper options / Done" head.
  Naya paper page: sidebar ko `paper_opts_start()` + `paper_opts_head()` mein lapeto, asal PDF/Word
  button par `data-pb-pdf` / `data-pb-word`, aur `paper_action_bar()`.
- Back button (IP-6.5): khula popup/menu = ek history entry. Back pehle "wapas" step button (`STEP_BACK`
  list: `#pp-back`, `#pairing-back`, `.modal-back-link[data-back]`), warna band. Naya popup: backdrop
  selector `LAYERS` mein, aur steps hon to unka wapas button `STEP_BACK` mein.

## Components
- **Header:** sticky white, 72px, halki bottom border. Left logo lockup
  (44px white rounded-square mark + bold italic blue wordmark + letter-spaced
  subline + blue year pill). Right: pale-blue "Free demo" pill, moon button,
  Pricing, Log in (bordered), Sign up (solid blue). Logged-in: Dashboard,
  Support (unread badge), Admin (agar admin), Go Pro, Logout. Mobile: Menu button.
- **Announcement bar** (inner pages; home, login/register/password, paper wale pages
  — ready-test, make-test, mcq-bank, past-paper-view — aur admin par nahi): blue→indigo→
  orange gradient, offer text, countdown chips (validity setting ho to),
  white "Go Pro" pill. Fake discount/date kabhi nahi.
- **Hero:** contained card, 24px radius, animated blue gradient
  (`#0757D9`→`#2F86FF`), dotted texture, concentric circles, glass status pill,
  48px headline pale-yellow (`#FFF3B0`) highlight ke saath, white CTA +
  glass secondary, do overlapping rotated CSS paper mockups, floating badges,
  neeche dark stats strip (4 columns).
- **Cards:** white, 14–20px radius, 1px `--line` border, soft shadow
  (`--shadow: 0 6px 24px rgba(11,31,58,.07)`), hover lift jahan munasib.
- **Class cards:** coloured top accent, tinted circle top-right, 64px gradient
  icon tile, subject-count pill, circular chevron.
- **Chapter/test cards:** 2 columns, pale-blue number square, title, grey meta,
  right par green Free pill + blue View, ya amber Pro pill + locked Go Pro.
- **Dashboard (`dashboard.php`) ki tartib:** hero (naam/logo, plan, stats) →
  branding adhoori ho to amber setup card ("Branding set karo") → "Apna test
  banao" navy card + Recent papers (aakhri 4, Word button) → classes → Tools
  (8 ek jaisi white tiles, tinted icon chip, 4/2/1 columns) → "Mera account"
  tabs (Branding + live paper-header preview, Papers, Plan & payments,
  Institute, Referral). Naya tool = nayi tile, alag rang ka bara banner nahi.
- **Buttons:** semibold, 8–12px radius; primary solid blue, ghost/bordered,
  small variant. Pills sirf badges/Free demo/announcement CTA ke liye.
- **Pill system:** status/label pills (`.badge` free/pro/lock, `.dash-tag`, save/off/
  best/inc pills) sab 12px, 800 weight, `2px 10px`, poori golai. Rang ka matlab:
  hara = Free/included, neela = Pro active, amber = Pro locked, purple = New/Wizard.
  Filter/tab pills (tabs, cat-tabs, medium) controls hain, un ka size alag.
- **Delete/Remove:** `.btn.btn-delete` — aam halat mein muted text, hover/focus par
  laal; kabhi primary ya Edit jitna numayan nahi. Confirm dialog wesa hi.
- **Disabled button:** `.btn:disabled` dhundla + not-allowed, aur wajah saath likhi
  ho (maslan Make Test: "Pehle kam az kam ek chapter chuno").
- **Forms:** inputs 10px radius, pale border, focus ring; labels small semibold navy.
- **Tables:** saaf header, zebra/hover; admin bhi isi CSS se.
- **Paper page:** left control sidebar ~300px (medium segmented Dual/English/Urdu,
  answer-key toggle, red Print/PDF, Word Pro), right preview panel + toolbar.
- **Pricing:** Free card chhota, Pro card bara, blue→orange gradient border,
  bundle mini-cards, feature rows green check ke saath.
- **Footer:** dark navy, white logo plaque, description, policy/support pills,
  right vertical links, bottom bar copyright + Privacy/Terms.
- **Floating support:** bottom-right 56px solid blue circle, white chat icon,
  unread badge. Auto popup nahi.
- **Phone tab bar (IP-6.1):** sirf ≤760px, neeche fixed: Home · Classes · Apna test · Dashboard
  (guest par "Log in"). Header-bg, upar halki border/shadow, 24px line icons, label 11.5px bold;
  active = blue + pale pill icon ke peeche (dark: `#3B9CFF`). Safe-area padding; floating support,
  install banner aur toast iske upar; print mein hidden. Markup `includes/footer.php`, nav.js swap karta hai.
- **PWA install banner:** neeche, mobile par floating support ke upar,
  print mein hidden.

## Print rules (kabhi kharab na karo)
`@media print`: header/footer/announcement/toolbar/sidebar/floating/install
banner hidden (`.no-print`), paper border/shadow khatam, A4 `@page` margin,
lined answer area ~9mm. Paper ke andar ki tables ko screen wale style se alag rakho.

## Responsive
Hero stack, class cards 4→2→1 column, subject cards 3→1, chapter cards 2→1
(≤900px), pricing single column, paper sidebar preview ke upar (≤1020px),
header Menu button ≤1100px (logged-in nav ~1010px chaurha hai).
Board paper (`.board-paper`) screen par hamesha A4 (210mm) width par banta hai aur
`assets/js/paper-fit.js` use CSS `zoom` se screen mein fit karta hai (mobile par
"Poora size (100%)" toggle); print par zoom 1. Paper ko mobile ke liye reflow
mat karo — print jaisa hi dikhna chahiye.
Naya breakpoint banane se pehle maujooda values reuse karo (1100/1020/900/760/560);
admin mein sidebar ki wajah se content-driven 1200 (dashboard tables) aur 1320
(Questions filter row) bhi hain.

## Accessibility (focus, touch, motion)
- **Keyboard focus:** global `:focus-visible` = 3px `var(--bright)` outline, offset 2px
  (sirf keyboard par, mouse click par nahi). Dark surfaces (`.hero`, `.foot`,
  `.announce`, `.summary-bar`) par ring safed. Chhupe input wale toggles
  (`.switch`, `.ppv-toggle`, `.ppv-seg`) mein ring nazar aane wale hisse par.
  `outline:none` kabhi mat lagao.
- **Touch targets:** `@media (pointer:coarse)` mein har button/tab/pill/footer/
  breadcrumb/admin link kam az kam 44px. Desktop (mouse) par compact density
  wesi hi. Jahan height barhane se bar/row phailti (announce "Go Pro", switch),
  wahan `::after` se hit area barhao. Naya control banao to isi block mein daalo.
- **Reduced motion:** `prefers-reduced-motion:reduce` par animations/transitions
  band, hover lift band, smooth scroll band; loading spinner chalta rehta hai.

## States

- **Empty state:** `.empty-state` (dashed card, h3 kya khali hai, ek line kyun,
  agla qadam button). Setup/SQL hidayat sirf admin ko (`.empty-state-admin`).
- **Popups:** seedha page kholne par khud nahi khulte; class cards page par,
  popup user ke click par. Sirf khaas class/subject wale link (maslan paper se
  wapas) par usi step par khulte hain. PWA install banner pehle print ke baad.
Loading/empty/error: saaf Roman-Urdu-friendly message (maslan chapters mein sawal
na hon to wajah + agla step). Dead button kabhi nahi — jo feature nahi, woh
button bhi nahi (fake zoom/controls mat lagao).
