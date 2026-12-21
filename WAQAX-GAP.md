# WAQAX-GAP.md — waqax.com se requirements aur hamari site ka farq

> 19 Dec 2026 ko waqax.com ko live browser mein khol kar dekha (free demo, bina login).
> Sirf **features / flow / structure** note kiye hain. Unka naam, logo, copy ya sawal
> hum copy nahi karte (AGENTS.md rule). Pehle [STATUS.md](STATUS.md) parho.
>
> **"Hum" column 19 Dec 2026 ko code + local DB se verify kiya** (Claude). "Waqax" column
> Umer ke observation se hai, dobara verify nahi kiya.
>
> Nishan: ✅ hamare paas hai · ⚠️ adha hai / farq hai · ❌ nahi hai

---

## 1. Catalogue (classes, subjects, boards)

| # | Requirement (waqax par jo dekha) | Hum |
|---|---|---|
| 1.1 | 4 classes: 9th, 10th, 1st Year, 2nd Year | ✅ |
| 1.2 | **73 subjects**: 9th = 28, 10th = 27, 1st Year = 9, 2nd Year = 9 | ⚠️ hamare 36 (har class 9: Physics, Chemistry, Biology, Computer Science, Mathematics, English, Urdu, Tarjuma-tul-Quran, Islamiyat / Pakistan Studies) |
| 1.3 | 9th/10th subjects **groups** mein: Compulsory, Science, Tech, Arts | ❌ — **IP-0.9 haan: Stage 7** |
| 1.4 | 9th/10th **Tech** subjects: Physics (Tech), Chemistry (Tech), Biology (Tech), Computer Science (Tech), General Science (Tech), ICT, Agriculture, Health Sciences, Fashion Designing, Communication Skills | ❌ |
| 1.5 | 9th/10th **Arts** subjects: General Science, Education, Civics, Home Economics, Health & Physical Education, Ethics, Food & Nutrition, Economics, Masihi Taleem (9th), Islamiat Elective ("coming soon") | ❌ |
| 1.6 | 10th aur 2nd Year mein Islamiat ki jagah **Pakistan Studies** | ✅ dono mein (verified) |
| 1.7 | Har subject card par us ke test types likhe hon (maslan "Chapter, 2 chapters, quarter, half, full book · MCQ tests") | ✅ 19 Dec: card par maujood test types ("Chapter · 2 chapters · Quarter · Half · Full book · MCQ bank") |
| 1.8 | 9 Punjab boards (Lahore, Faisalabad, Multan, Rawalpindi, Gujranwala, Sargodha, Sahiwal, Bahawalpur, D.G. Khan) | ✅ (sirf past papers mein) |
| 1.9 | "Session 26-27 · Smart Syllabus 2027" har jagah label | ⚠️ |

## 2. Ready test series (har subject)

Misal: Physics 9th — 9 chapters, waqax par **31 ready tests**, hamare **16**:

| # | Test type | Waqax | Hum (Physics 9th, verified) |
|---|---|---|---|
| 2.1 | Chapter-wise | 9 tests · 30 marks · 40 min · **2 Free** | ✅ 9 tests · 30 marks · 40 min · 2 Free |
| 2.2 | 2 chapters | 4 tests · 40 marks · 60 min · **1 Free** | ✅ 4 tests · 40 marks · 60 min · 1 Free |
| 2.3 | Quarter book | 4 tests · 60 marks · board pattern · **1 Free** | ⚠️ **1 test** · 60 marks · 120 min · Free |
| 2.4 | Half book | 2 tests (pehla half 5 ch, doosra 4 ch) · 60 marks · **pehla half Free** | ⚠️ **1 test** · 60 marks · 150 min · Pro — **faisla (IP-0.8): Pro hi rahega** |
| 2.5 | Full book | **3 alag papers**, pairing scheme 2027 · Pro | ⚠️ 1 full book test · Pro |
| 2.6 | English/Urdu/Islamiat: chapter, quarter, half, full (2-chapter nahi) | ⚠️ hamare in mein **2-chapter bhi hai** (English: 45/60/75 marks) |
| 2.7 | Tarjuma-tul-Quran / Pak Studies: chapter-wise **do sets**, half, full | ❌ hamara ek set (sab categories) |
| 2.8 | Har category ki **"Complete file"** — saare tests ek file, har test naye page se (Pro) | ⚠️ hamare paas subject/class-level bundle hai, category-level nahi |
| 2.9 | Category page par "Syllabus of all tests · view or PDF" | ⚠️ |
| 2.10 | Subject page par do tabs: **Tests** aur **Syllabus division** | ⚠️ tabs hain, lekin Syllabus Division alag page (`syllabus.php`) par le jata hai |
| 2.11 | Subject page par us subject ki **Pairing Scheme** ka link | ✅ 19 Dec: subject page par "Pairing Scheme" tab + "Pairing scheme dekho" button |

## 3. MCQ tests

| # | Requirement | Hum |
|---|---|---|
| 3.1 | MCQ bank: ek chapter se 15, ya kai chapters se 30 tak, answer key, 2 chapters Free | ✅ |
| 3.2 | **Full book MCQ test**: 50 ya 100 MCQs, har chapter se, har dafa naya set (Pro) | ❌ |

## 4. Paper page (sab se ahem)

| # | Requirement | Hum |
|---|---|---|
| 4.1 | Paper kholne se pehle **"Select your board"** popup (9 boards); paper usi board ke format mein, baad mein badal sakte hain | ❌ |
| 4.2 | Options panel: Medium **Dual / English / Urdu** | ✅ |
| 4.3 | Options panel: **Board format** dropdown (header mein "Lahore Board · Chapter test") | ❌ |
| 4.4 | Paper extras toggles: Answer key, Bubble sheet, **Paper code** | ✅ 19 Dec: "Paper code" switch (ready test, make test, MCQ bank, past paper view) — screen, print aur Word teeno; pasand yaad rehti hai |
| 4.5 | Layout (normal / fit) | ✅ |
| 4.6 | Zoom − / + %, **page count** ("1 / 2", "1 page" badge) | ⚠️ screen par auto-fit zoom hai (`paper-fit.js`); −/+ aur page count nahi |
| 4.7 | **Edit mode**: kisi bhi sawal par click → doosre chapter se sawal chuno, text edit, **Swap**, **Delete** | ✅ 20 Dec: `paper-edit.php` — doosre (khule) chapter se list mein se chuno, random badlo, text edit (sirf paper), hatao, asal paper wapas; ready test, apna test, MCQ bank aur dashboard se |
| 4.8 | Download PDF (colour / B&W) | ✅ (browser print se) |
| 4.9 | Download Word (Pro, 5/din) | ✅ (limit setting se, default 5) |
| 4.10 | Header: logo box, institute naam, address/phone, Obtained marks box, title bar, Name/Roll No/Paper Code/Marks/Time, bubble row, English + Urdu side by side | ✅ (16 Dec board-style design) |
| 4.11 | Free demo par "sample header" + FREE DEMO watermark; **free account par apna naam/logo/address** | ⚠️ free registered user ke header mein **uska naam/logo aata hai**, lekin "FREE SAMPLE" watermark + footer note ke saath; Pro par baghair mark |
| 4.12 | Breadcrumb + "Back to test type" | ✅ |

## 5. Create your own test

| # | Requirement | Hum |
|---|---|---|
| 5.1 | Types: Single chapter (30–50 marks ya sirf MCQ), Multiple chapters (test ya board paper), Half book (Pro), Full book (Pro, pairing scheme), **Complete series** (Pro, saare chapter tests + answer key) | ⚠️ hamara make-test chapters + counts |
| 5.2 | **"Board paper · your own scheme"**: poora 60-marks pairing scheme ek paper mein khule, MCQ/short/long aur choice badlo, koi hissa delete | ❌ |
| 5.3 | Page par subject ke kul sawal dikhen ("9 chapters · 809 questions") | ✅ 19 Dec: make-test Step 1 mein "9 chapters · 186 sawal (102 MCQ · 53 short · 31 long)" |
| 5.4 | Free: chapter 1 aur 2 (akele ya saath) | ✅ |

## 6. Test schedule

| # | Requirement | Hum |
|---|---|---|
| 6.1 | **4 patterns**: (a) chapter-wise → half → full, (b) 2 chapters → half → full, (c) quarter ×4 → half → full, (d) half & full (send-up) | ✅ 21 Dec: 4 patterns (Chapter-wise / Two chapters / Quarter → Half → Full, Half & Full send-up), "needs N days" — quarter abhi har subject ka 1 |
| 6.2 | Subjects groups ke hisaab se tick (Compulsory/Science/Tech/Arts) | ❌ (groups nahi) |
| 6.3 | **Board date sheet ke same din wale** Science/Tech/Arts subjects ek hi din share karein | ❌ |
| 6.4 | First test date, **Sunday off, Saturday off**, holidays list (Quaid Day, Christmas…) | ✅ 21 Dec: Sunday / Saturday off, 7 fixed sarkari chhuttiyan (tick), vacation se/tak, aur dates (Eid wagaira) |
| 6.5 | Live preview: "105 tests · Mon 21 Dec 2026 to Wed 21 Apr 2027" | ✅ 21 Dec: neeche bar mein "4 tests · Mon 4 Jan 2027 – Thu 7 Jan 2027" |
| 6.6 | Schedule PDF free, **Word Pro** | ⚠️ print/PDF hai, Word nahi |

## 7. Doosre tools

| # | Requirement | Hum |
|---|---|---|
| 7.1 | **Past Papers 2026** (ALP / Smart Syllabus): 9th + 1st Year, 9 boards, Group I & II, popup flow; free view, free account 5 PDF naam/logo ke saath, Pro unlimited PDF + Word (5/din) | ✅ code hai (IP-2.7 verified) — **data 0** |
| 7.2 | **Pairing Scheme 2027**: har class/subject, PDF institute naam/logo ke saath | ✅ code hai (IP-2.7 verified) — **data 0** (estimated fallback) |
| 7.3 | **PECTAA Test Papers 2027**: 9th + 10th, chapter-wise, half, full — view/download PDF | 🟡 9th English + Physics, Chemistry, Biology, Computer + Urdu + Tarjuma-tul-Quran + Islamiyat done (21 Dec) + English + Physics + Chemistry + Biology + Computer + Urdu 10th done (22 Dec, science English + Urdu medium, Urdu/Tarjuma/Islamiyat poora RTL, ayat tasdeeq shuda text se); Maths 9th + baqi 10th planned |
| 7.4 | **E-Sheet**: Maths (34 pages) + Science (Physics/Chemistry/Biology/Computer), board pattern, MCQ bubble + answer pages + rough work; signup zaroori, Pro par apna naam | ⚠️ hamara ek generic 30-MCQ sheet, login zaroori nahi |
| 7.5 | **Paper Desk**: chat se test banao ("chapters aur marks batao, paper tayyar") — AI | ❌ — **IP-0.10: nahi chahiye** |

## 8. Plans / payment

| # | Requirement | Hum |
|---|---|---|
| 8.1 | Free list: 2 chapter tests har subject, 1 two-chapter, 1 quarter, pehla half paper, 2 chapters MCQ bank, **PDF apne naam/logo ke saath**, schedule PDF; Full book aur Word nahi | ⚠️ hamara free: 2 chapter tests, 1 two-chapter, 1 quarter (yahan tak same), half Pro, naam/logo watermark ke saath |
| 8.2 | Pro per class: regular Rs 4,000, early bird Rs 1,000; 2 = 2,000, 3 = 2,500, 4 = 3,000; valid 31 July 2027 | ✅ settings se (prices aap ke) |
| 8.3 | Poori site ke upar early-bird strip + countdown + "Go Pro" | ✅ (settings se) |
| 8.4 | PDF unlimited, Word 5/din | ✅ |
| 8.5 | Locked feature par **signup popup** (feature ki tasveer + faide + "Sign up free") | ⚠️ |

## 9. Baqi site

| # | Requirement | Hum |
|---|---|---|
| 9.1 | Dark mode, support chat button | ✅ |
| 9.2 | Alag pages: Privacy, Terms, **Refund Policy**, **Service Policy**, Contact | ⚠️ ek `policy.php` mein Contact, Privacy, Terms, Refund — **Service Policy nahi** |
| 9.3 | Footer: YouTube, Facebook, WhatsApp channel, email | ❌ (apne links chahiye) |
| 9.4 | Home stats: "4 classes · 73 subjects · 9 boards · PDF colour/B&W" | ✅ (DB counts) |

## 10. Technical (sirf samajhne ke liye — hum copy nahi karte)

- Waqax SPA hai: hash routes (`#class-9`, `#class-9-tests`, `#physics9`, `#physics9-ch`, `#physics9-make`, `#class-9-schedule`, `#plans`, `#paper`).
- Har subject ka question bank JSON browser mein aata hai (`/api/web/bank/9-physics.json`), token se protected; PDF browser mein html2canvas + jsPDF se banta hai; Urdu font Jameel Noori.
- **Hamara faisla wahi rahega:** server-side PHP, Pro sawal kabhi browser ko pehle se nahi bheje jate (AGENTS rule), PDF browser print se.

---

## 11. DATA (seed) — sab se bara farq

| | Waqax (dekha) | Hum (abhi, verified 19 Dec) |
|---|---|---|
| Physics 9th | **809 sawal** / 9 chapters ≈ **90 per chapter** | **186** (102 MCQ + 53 short + 31 long) ≈ 21 per chapter |
| Poori site | — | **8,448** active sawal (4,692 MCQ + 2,348 short + 1,408 long), 468 chapters |
| Subjects | 73 | 36 |
| Past papers | 9 boards × Group I/II, 9th + 1st Year | 0 (admin ne add karne hain) |
| Pairing schemes | Har class/subject (official 2027) | 0 (estimated) |

**Zaroori note:** waqax ka question bank unka content hai (copyright). Hum use download ya
copy nahi karte. Hamara data in tareeqon se aayega:
1. **Apne original sawal** (AI se banwa kar, phir teacher review) — jaise 4,692 MCQ + 3,756 subjective bane.
2. **Asal BISE past papers** — board ke published papers, admin panel se enter.
3. **Official pairing scheme 2027** — board ki notification dekh kar admin editor mein.
4. Teachers ke apne notes/sawal (unki ijazat se) CSV import se.

**Tajweez target (core 9 subjects pehle):** har chapter **40 MCQ + 20 short + 8 long**,
pehle Class 9 aur 10 ki Science (Physics, Chemistry, Biology, Maths, CS), phir English/Urdu,
phir baqi. Tech/Arts subjects baad mein.
