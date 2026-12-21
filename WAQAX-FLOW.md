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
opacity .55 → 1 + 6px, 0.22s ease, header nahi hilta. Back/Forward par bhi ab top par (20 Dec,
waqax jaisa); purani scroll jagah sirf refresh (F5) par.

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

**Hum (21 Dec, done):** chooser Ready | Manual, Dates (Sunday/Saturday off, 7 sarkari chhuttiyan, vacation, aur dates;
manual mein test days ginti), 4 patterns "needs N days", subjects, live preview, sirf asal ready tests. Farq: PDF hai,
Word nahi; quarter ek hi (×4 nahi); subject groups abhi nahi.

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

**Hum (20 Dec):** panel ban gaya — gol button se page ke upar (computer: neeche daayein card; phone:
poori neeche wali sheet, kheencho / Back = band), welcome message, screenshot attach, phone par camera,
guest ko "free account banayein". Purani baatein `support.php`. **Voice note abhi nahi.**

## 15. Policy pages `/privacy` `/terms` `/refund` `/service-policy` `/contact`

Alag saaf layout: "Back to website" · breadcrumb Home › Help · title · "Last updated" · Print button ·
"On this page" numbered sections · neeche doosri policies ke links.

---

# Login ke baad aur tools ka andar ka flow (20 Dec 2026 raat, Umer ke login se)

## 16. Logged-in header aur menu

- Nav: **Dashboard · Test series · Schedule · Past Papers · Pairing Scheme · My Teachers · Plans**.
  "Test series" / "Schedule" naya page nahi kholte — **"Choose your class" popup** (4 classes).
- Daayein: "● Free plan · **Upgrade**" pill, phir logo + institute naam wala button.
- Account menu: naam + email · Dashboard · Past Papers · Pairing Scheme · E-Sheet · **History** ·
  **My Teachers** · **Institute profile** · Plans & upgrade · Log out.
- Dashboard banner: "Good evening, {naam}", logo + institute + shehar, YOUR PLAN + Go Pro button,
  3 stats (Total downloads · PDF files · Word files, har ek par "None today").

**Hum (20 Dec):** header ban gaya — Dashboard · Test series · Schedule · Past Papers · Pairing Scheme;
"Test series" / "Schedule" = class popup; daayein "● Free plan · Upgrade" (Pro: "Pro · N classes", admin: "Admin")
pill aur logo/naam wala account menu (naam + email · Dashboard · Institute profile · Mere papers · Past Papers ·
Pairing Scheme · E-Sheet · Complete Files · Institute Plan · Support · Plans & upgrade · Log out). Farq: computer
par jagah kam, is liye account button par sirf logo + teer (naam menu ke andar; phone menu mein poora naam);
alag "Plans" link nahi (pill + menu). My Teachers / History abhi nahi (alag kaam) — dono 21 Dec tak ban gaye (#18, #19). Dashboard banner pehle hi
isi tarteeb par tha; ab teeno stats ke neeche aaj ki ginti ("None today").

## 17. Institute profile `#profile`

Logo (plain background khud hatata hai; logo na ho to naam watermark) · institute naam · address ·
phone + "paper par print karo" · doosra phone · **Footer text (paper ke neeche apni line)** · apna naam ·
**live preview** (paper header). Rule: **Free par naam/logo kitni dafa bhi badlo, Pro par kul 3 dafa**
(account sharing rokne ke liye); phone kabhi bhi.

**Hum (20 Dec, done):** footer line field (paper + Word ke aakhir mein) + Pro par naam/logo kul 3 dafa (Admin >
Settings se badlo, Admin > Users se reset) + live preview mein footer bhi. Baqi: logo ka background khud hatana,
doosra phone aur "phone print karo" toggle abhi nahi.

## 18. History (popup) aur Save

Paper toolbar mein **Save** button. Account menu → History popup: "Your saved tests", class-wise cards
(Class 9 · 3 saved). Aakhri 5 tests **isi device par** (browser storage).

**Hum (21 Dec, done):** Save (sidebar, toolbar, phone bar) + account menu > History popup, class-wise cards,
aakhri 5 isi browser mein (account-wise); guest ke liye More > Saved tests. Dobara Save dabao = hatao.

## 19. My Teachers (Pro)

Free par Go Pro popup: "Add teacher Pro users ke liye; har teacher ko **username** do, sirf us ki
classes/subjects". Login par "Email ya username".

**Hum (21 Dec, done):** `my-teachers.php` sirf **Institute Plan** owner ke liye (Umer ka faisla; free / class Pro =
Institute Plan card). Owner naam + username + password se teacher banata hai, classes aur har class ke subjects
chunta hai, access badalna / password badalna / remove; limit form + server dono par. Login "Email ya username".
Teacher ki hadd server-side har subject wale page par lagti hai.

## 20. Past Papers — poora flow

Popup: **Choose the class** (9th · 1st Year, "N subjects ready") → **Choose the subject** (2-letter tile,
"9 boards · Group I & II"; "More subjects are being added") → **Choose the board and group** (har board
card: naam, "Board · 2026 · FBD" code, Group I / Group II buttons; jo group nahi woh button nahi) →
chhota **"paper ban raha hai" loader** (sheet + scan line) → **paper page**: title "Physics 9th ·
Faisalabad Board 2026 · Group I", chips "Past paper … 60 marks" + "Past Paper 2026 · as the board set it",
"Syllabus · Group I · Faisalabad Board 2026" dropdown, Options (Dual · Key · Fit), pages "1/3",
zoom, Save, Download PDF, Download Word. Paper hamare board-style jaisa (institute header, "FULL BOOK
PRE-BOARD PAPER", board naam, answer sheet bubbles, MCQ table). Free par "WAQAX Preview" watermark.
"Back to Boards" → popup wapas board step par. Footer: "Free account: 5 past papers PDF … Pro unlimited".

**Hum:** flow same hai (past-paper-view). Farq: "Back to Boards" step par wapas aur loader check karo.
**Hum (21 Dec, done):** loader (sheet + scan line) board/group ke baad, Back to Boards = board step, paper page par
board/group dropdown aur Save. "1/3" pages counter nahi (HTML paper).

## 21. Pairing Scheme — viewer

Popup: class (4) → subject (har card: "60 marks · 2 hours", English/Urdu "2 pages"), neeche
"Made from the official PECTAA pairing scheme 2027". Subject par **full-screen viewer**:
- Upar patli bar: back · "9TH CLASS · PAIRING SCHEME 2027" · subject. Neeche info patti (Free = WAQAX mark).
- A4 sheet: institute header (logo box + naam pill + address) · title band "9TH CLASS PAIRING SCHEME 2027" ·
  SUBJECT pill · boards line ("For all Punjab boards: … Annual Examination 2027") · 4 stat boxes
  (Total marks · Total time · Objective marks/time · Subjective marks/time) ·
  **Q#1 MCQ table** (chapter # → MCQs, 3 column pairs, "Total MCQs from 9 chapters = 12") ·
  **Short questions** (Q#2/Q#3/Q#4 cards: chapter → S.Q table, "Attempt any 5 out of 8", "5 × 2 = 10") ·
  **Long questions** (Q#5/6/7 cards: chapters, "(a) 4 + (b) 5 Marks") · Note box · totals bar
  (Objective · Short · Long · TOTAL dark) · footer line (site · class/subject · Page 1 of 1).
- Neeche sticky: **Back** · **Download PDF** (red).

**Hum:** pairing sheet maujood hai — is layout (Q-cards, totals bar, sticky Back/Download) se milao.
**Hum (21 Dec, done):** viewer page (patli bar, info patti, A4 sheet, sticky Back · Download PDF), MCQ chapter table,
S.Q cards, totals bar, cards par official marks · waqt. Farq: "Page 1 of 1" nahi; site header upar rehta hai (poora
full-screen nahi); jo rule text saaf parse na ho wahan table ki jagah asal text.

## 22. PECTAA Test Papers

Popup: class (9th "9 subjects · 173 tests", 10th "9 subjects · 166 tests") → subject ("19 tests") →
**category** (rangeen cards: Chapter-wise 9 · Two chapters 4 · Half book 2 · Full book 2 · **Term papers** 2) →
list (har test: number, "Test 01 · 30 marks · 8 MCQs, 7 short, 2 long · 2 pages", **View** + **Download PDF**) →
View = wahi full-screen viewer (upar back + "9TH CLASS · PHYSICS · PECTAA 2027 · Chapter 1", beech mein
**PECTAA ki asal PDF** pages, neeche Back + Download PDF).

**Hum (21 Dec, Phase 1 done — English 9th):** `test-papers.php` → `test-paper.php` → `test-paper-word.php`. Umer ke faisle:
sawal PECTAA PDFs se, lekin PDF nahi dikhate — hamare paper format mein (board-paper header, user ka school naam/logo),
PECTAA logo aur waqasnawaz footer nahi; free; answer key nahi; edit nahi. Farq: popup ki jagah page par class tab +
subject chip + series sections; har card par View · PDF · Word (waqax par sirf View + Download PDF).
**Phase 2 (21 Dec):** Physics, Chemistry, Biology, Computer 9th — English + Urdu, page par Medium switch (English / اردو /
Dual), Word usi medium mein (waqax sirf PECTAA PDF dikhata hai). Maths 9th, Phase 3 (Urdu, Tarjama, Islamiat) aur 10th **PLANNED**.
**Phase 3 Urdu (21 Dec):** Urdu 9th ke 13 papers, poora RTL paper (Urdu option labels, یا, misre do column), Word bhi RTL.
**Phase 3 Tarjuma-tul-Quran (21 Dec):** 30 papers (surah-wise, do surah, half, full); ayat tasdeeq shuda Quran text se
(waqax sirf PDF dikhata hai).
**Phase 3 Islamiyat (21 Dec):** 13 papers (baab-wise, combined, half, full 100 marks), ahadith Naskh mein.
**Phase 4a English 10th (22 Dec):** 9 papers (combined 40, half/full 75 marks); list par 10th Class tab.
**Phase 4b Physics 10th (22 Dec):** 24 papers (chapter, combined, half, full, term), English + Urdu medium.
**Phase 4c Chemistry 10th (22 Dec):** 24 papers (chapter, combined, half, full, term), English + Urdu medium.
**Phase 4d Biology 10th (22 Dec):** 21 papers (chapter, combined, half, full, term), English + Urdu medium.
**Phase 4e Computer 10th (22 Dec):** 14 papers (chapter, combined, half, full), English + Urdu medium.
**Phase 4f Urdu 10th (22 Dec):** 11 papers (chapter, full), poora RTL.
Maths 9th aur 10th ke baqi subjects **PLANNED**.

## 23. E-Sheet builder

Popup "Which E-Sheet do you want?": **Maths** (34 pages) | **Science** (Physics · Chemistry · Biology ·
Computer, 26 pages). Click → full-screen builder: upar back + "Maths E-Sheet" + ×; Maths/Science toggle
cards; **Header preview** (har page ka upar); description; Free/Pro note (Free = site naam/logo/watermark,
Pro = institute naam/logo/address/phone); **Colours: 9 themes** (Navy & Red, Maroon & Navy, Green & Red,
Teal & Orange, Royal Blue & Sky, Purple & Pink, Charcoal & Red, Midnight & Teal, Black & White);
daayein **Page preview** (title page: date boxes, Exam/Part/Annual/Morning-Evening bubbles, Roll No +
Paper Code bubble grids, instructions English + Urdu, Name/Father's name/Roll in words/signatures);
neeche sticky **Download PDF**.

**Hum:** hamara e-sheet ek simple page hai — builder (Maths/Science, 9 colours, preview) banana (IP-7.10).
**Hum (21 Dec, done):** chooser (Maths 34 · Science 26 pages), builder (toggle, header preview, Free/Pro note, 9 rang,
page preview, sticky Download PDF), title page (date, bubbles, Roll No + Paper Code grids, English + Urdu hidayat).
Farq: site header upar rehta hai (poora full-screen nahi), × ki jagah ‹ back; screen par 3 sample pages, PDF mein saaray.

## 24. My Ready Schedule (Pro)

Free par: "No class yet — Pro for a class opens its schedules here" + Go Pro. Pro: apni dates se
schedule, class-wise save, us ke saare tests ek PDF mein.

**Hum (21 Dec, done):** `my-schedule.php` (Pro classes ke cards, "+ New schedule", saved list: Schedule · Saare tests
PDF · delete), `schedule-pdf.php` (cover + har test ka paper, date ke saath; medium, answer key). Free = "No class yet"
+ Go Pro. Schedule banana `schedule.php` ke naye chooser (§10) se.
