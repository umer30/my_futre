# WAQAX-FLOW.md — waqax.com ka page-by-page flow (reference)

> 20 Dec 2026 ko waqax.com browser mein shuru se aakhir tak dekha (free demo, bina login,
> desktop + 390px). Yahan sirf **flow, structure aur transition** likha hai, unka naam/logo/
> copy/sawal nahi (AGENTS.md). Hamari site ka farq har hisse ke neeche **"Hum:"** mein.
> Features ki tafseeli list: [WAQAX-GAP.md](WAQAX-GAP.md).

---

## 0. Transition (ek page se doosre page) — exact

| Cheez | Waqax |
|---|---|
| Routing | Ek hi page (SPA), hash routes: `#dashboard`, `#class-9`, `#physics9-ch`, `#paper` … |
| Click ke baad | ~100ms mein naya content (data pehle se aaya hota hai). Purane page ka koi fade-out nahi |
| Scroll | Foran **top par** (0), Back par bhi top par (scroll yaad nahi rakhta) |
| Animation | Sirf `<main>` ke andar ka hissa: **opacity 0.55 → 1** aur **6px neeche se upar**, **0.22s ease**. Bas |
| Header / offer patti | Bilkul nahi hilte, koi animation nahi |
| Slide (daayen/baayen) | **Nahi** |
| View Transitions API | **Nahi** |
| Popup khulna | Backdrop 0.16s fade + blur 3px; dabba 0.22s (6px upar + 0.98 → 1 scale) |
| Loading | Grey shimmer skeleton (sirf jab data der se aaye) |

**Hum (20 Dec patch ke baad):** isi tarah — slide/View Transition hata di, `main.ts-enter` =
opacity .55 → 1 + 6px, 0.22s ease, header nahi hilta. Farq: hum Back par purana scroll wapas
laate hain (waqax top par le jata hai) — chahiye to ye bhi waqax jaisa kar sakte hain.

## 1. Mobile (390px)

- Header sticky: logo · dark-mode chand · **Log in** · **Sign up** (Pricing aur Free demo chhup jate hain).
- **Neeche tab bar NAHI hai.** Sirf neeche daayein gol support chat button.
- Hero: logo plaque → eyebrow → headline → text → "Try free demo" + "Log in" (poori chaurai ke button) → paper tasveer.

**Hum:** tab bar 20 Dec patch mein chhupa di (CSS ki ek line, wapas lana aasan).

## 2. Home `/`

1. Upar patti (offer hone par): "Early Bird Discount … Ends in hh m ss · Go Pro".
2. Header: logo + "TEST SERIES 2027" · Free demo pill · chand · Pricing · Log in · **Sign up**.
3. Hero card: eyebrow "SMART SYLLABUS 2027 · PUNJAB BOARDS", headline, text, **Try free demo** / **Log in**, "No sign-up needed", do paper tasveerein ("Full A4 page", "English + Urdu" tags), neeche stats strip: classes · subjects · boards · "PDF colour or B&W".
4. **Choose your class**: 4 cards (rang: 9 blue, 10 purple, 1st teal, 2nd orange) — "N subjects ready" pill. Click → seedha us class ke **Ready test series** (`#class-9-tests`).
5. Do wide cards: **Past Papers 2026** (popup) aur **E-Sheet** (signup popup).
6. Footer: logo + tagline · YouTube / Facebook / WhatsApp Channel / Email pills · links (Test series, Test schedule, Plans, Privacy, Terms, Refund Policy, Service Policy, Contact) · copyright.

## 3. Free demo dashboard `#dashboard`

Banner: "FREE DEMO · NO ACCOUNT NEEDED" + Sign up free / Log in → **Choose a class** (4 cards,
"Test series & schedule") → **My Ready Schedule** (NEW, apni dates, Pro) → **Past Papers 2026** →
**Pairing Scheme 2027** → **PECTAA Test Papers 2027** (NEW) → **E-Sheet** (NEW).

## 4. Class hub `#class-9`

Back to home · breadcrumb · class banner (subjects ready · session 26-27 · Smart Syllabus 2027) →
do bare cards: **Ready test series** (`#class-9-tests`) aur **Test schedule** (`#class-9-schedule`).

## 5. Subjects `#class-9-tests`

Step "1 CHOOSE A SUBJECT", groups: **Compulsory** (English, Urdu, Islamiat, Tarjuma-tul-Quran) ·
**Science** · **Tech** · **Arts**. Har subject: 2-letter tile + naam + us ke test types ki line.
1st/2nd Year mein groups nahi, 9 subjects.

## 6. Subject `#physics9`

Banner (chapters · ready tests · Smart Syllabus) → **Pairing Scheme 2027** patti (PDF) →
tabs **Tests** | **Syllabus division** (`#physics9-syllabus`) →
"Make a test" card (**Create test**, Free: Chapters 1-2) →
"Test series with schedule" cards: Chapter-wise (9 · 30 marks · 40 min · 2 free) · 2 chapters
(4 · 40 marks · 60 min · 1 free) · Quarter (4 · 60 · 1 free) · Half (2 · 60 · 1 free) · Full (3 · 60 · Pro) →
"MCQ tests": MCQ bank (2 free) · Full book MCQ test 50/100 (Pro) → Free demo note + **Get Pro · Rs 1000**.

Syllabus division tab: har test type ki table (Test · Syllabus · Marks).

## 7. Test list `#physics9-ch` / `-two` / `-qtr` / `-half` / `-full` / `-mcq`

"2 CHOOSE A TEST/PAPER" · "Syllabus of all N tests · view or PDF" · har test card (number, naam,
Free/Pro, marks · time, chapters) · **COMPLETE FILE** (saare tests ek file, Pro) · "OTHER TEST TYPES" chips.
Quarter/half/full par note: "board format paper kholte waqt chunte ho, paper par badal sakte ho".

## 8. Paper `#paper`

1. Test par click → **Select your board** popup (9 boards grid) → paper.
2. Upar: Back to test type · breadcrumb · title + chips · "Syllabus · Chapter 1" dropdown.
3. Left: OPTIONS button + Dual · Key · Code · Fit chips. Options panel: Medium (Dual/English/اردو),
   Board format dropdown, Answer key, Bubble sheet, Paper code toggles, Layout.
4. Toolbar: page "1 / 2" · zoom − 100% + · **Edit** · **Download PDF** (colour / B&W popup) · Download Word.
5. Edit: kisi sawal par click → chapter chuno · Swap · Delete.

## 9. Create your own test `#physics9-make`

Step 1 type: Single chapter · Multiple chapters · Half book (Pro) · Full book (Pro) · Complete series (Pro);
upar "Board paper · your own scheme" (New). Step 2 chapter (`-make-single`). Step 3 pattern
(`-make-single-1`): **Without choice** (6 patterns: Quick 30, Class 35, Chapter 45 recommended,
Comprehensive 50; Objective 12 MCQ, MCQ test 20) · **With choice** (4 patterns, "any 9 of 14 short") ·
**Build your own** (≤12 MCQ, 15 short, 3 long) · Medium · Answer key · summary · **Generate test**.

## 10. Test schedule `#class-9-schedule`

Pehle chooser: **Ready schedule** (4 patterns, poora session, PDF + Word) | **Manual schedule** (New:
apni start/end date). Manual: 1 Dates (start, end = Full Book din, Sunday/Saturday/doosri chhuttiyan,
"78 test days · 90 days, 12 holidays") → har pattern ke "needs N days" → 2 Subjects → 3 Schedule.

## 11. Popups (dashboard se)

- **Past Papers**: class → subject → board/group (9th, 1st Year).
- **Pairing Scheme**: class (4) → subject → PDF; signup = PDF, Pro = naam/logo.
- **PECTAA Test Papers**: class (9th, 10th) → subject (tests count) → category (Chapter-wise, Two
  chapters, Half, Full, **Term papers**) → list: har test "View" + "Download PDF".
- **E-Sheet**: signup popup (Maths 34 pages, Science).

## 12. Account

- **Sign up** `#signup`: step 1 "Who is this account for?" — Institute (Principal/Director) · Teacher ·
  Student/Parent. Step 2 (Institute): Google se ya email; **logo upload** (plain background khud hatata
  hai; logo na ho to naam watermark), institute name*, address*, phone* (+ "paper par print karo"
  checkbox), doosra phone, contact person, email, password (6+), terms.
- **Log in** `#login`: Continue with Google · Email **ya username** (institute ke banaye teachers) ·
  password (Show) · Forgot password · Create account. Honeypot + Turnstile.

## 13. Plans `#plans`

Free card (list) · Pro card: regular Rs 4,000 kati hui, early bird Rs 1,000, 75% OFF, bundles
(1/2/3/4), countdown (din:ghante:min:sec, LIVE), features groups (Ready tests · Make your own paper ·
Print and share), footnotes.

## 14. Support chat

Gol button → **WhatsApp jaisa panel** page ke upar (alag page nahi): "Usually replies within a few
hours", welcome message, attach, camera, **voice note**; guest ko "Create your free account to chat".

**Hum:** support alag page (`support.php`) — panel jaisa banana Stage 7 task ho sakta hai.

## 15. Policy pages `/privacy` `/terms` `/refund` `/service-policy` `/contact`

Alag saaf layout: "Back to website" · breadcrumb Home › Help · title · "Last updated" · Print button ·
"On this page" numbered sections · neeche doosri policies ke links.
