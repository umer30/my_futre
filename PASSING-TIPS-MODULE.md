# PASSING-TIPS-MODULE.md — Passing Tips 2027 (spec, VS Code Claude ke liye)

> Umer ki requirement (22 Dec 2026): waqasnawaz.org/passing-tips jaisa **flow**, magar text, design aur data **hamara apna**.
> Unki site ka koi jumla, tip ya table copy nahi karna (un ki terms copy se mana karti hain).
> Data sirf hamare DB se: `pairing_schemes` (PECTAA official 2027), `chapters`, `smart_syllabus`.
> Pehle `STATUS.md`, `AGENTS.md` aur Smart Syllabus module (`smart-syllabus.php`, `includes/smart-syllabus.php`) parho —
> yeh module usi pattern par banega.

---

## 1. Flow (4 screens, query-string URLs — Smart Syllabus jaisa)

| Screen | URL | Kya dikhe |
|---|---|---|
| 1. Class chuno | `passing-tips.php` | Hero + 4 class cards (har card par "N subjects") + "Plan kaise banta hai" (apne alfaaz) + 3 steps |
| 2. Subject chuno | `passing-tips.php?class=2nd-year` | Subjects group-wise (Compulsory / Science / Technical / Arts-Other, `ss_subject_group()`), har row par: total marks + "N chapters se pass" ya "Exam tips" |
| 3. Subject plan | `passing-tips.php?class=2nd-year&subject=computer-science` | Stats → plan tabs (Weak / Average / Topper) → plan detail → "Marks kahan se aate hain" table → exam day tips → related links |
| 4. Printable (Pro) | `passing-tips-pdf.php?class=…&subject=…&plan=weak` | A4 sheet, Pro par institute ka naam/logo (Smart Syllabus PDF jaisa, free = Go Pro) |

- Class slugs wahi: `ss_class_slug()` (9th-class, 10th-class, 1st-year, 2nd-year). Ghalat slug = **404**.
- Breadcrumb, canonical + OG (`$canonicalUrl`, `$metaDescription`), share buttons (`ss_share_html` reuse — usay
  `includes/smart-syllabus.php` mein move kar do taake dono pages use karein).
- Page dekhna **free**, login nahi. Sirf PDF/print Pro (neeche section 7).

### Screen 3 ka layout (upar se neeche)
1. **Hero:** eyebrow "Passing Tips 2027 · 2nd Year", H1 "Computer Science — Pass hone ka plan".
2. **Stats row (4 tiles):** Total marks · Pass marks · Time · MCQs (+ chhota "N topics Smart Syllabus se bahar" agar > 0).
3. **Plan tabs** (3 buttons, `role="tablist"`): **Weak** — "Sirf pass" · **Average** — "Achhe marks" · **Topper** — "Poore marks".
   Default **Weak**. Tab URL mein `#weak / #average / #topper` (share/back par wahi tab). Bina JS teeno plans upar-neeche dikhen.
4. **Plan panel** (har plan ka apna):
   - Bara number: "**32 / 75** marks" + chhota "Pass 25". Progress bar (pass line par nishaan).
   - Split: MCQs **4** · Short **12** · Long **16** (marks).
   - "**Ye 2 chapters tayyar karo**": numbered cards — chapter no. + title_en, neeche line:
     "2 MCQ · 3 short · Long Q-5 · 3 topics bahar" (jo 0 ho woh na likho; topics bahar par Smart Syllabus subject page ka link).
   - "**Exam mein kya karo**" (har plan ke numbers se khud bani lines, apne alfaaz):
     - MCQ: "15 mein se 4 MCQ in chapters se aate hain — phir bhi saare 15 karo, koi khali na chhoro."
     - Har short group: "Q-2: 9 mein se 6 karne hain — in chapters ke 3 sawal pehle karo."
     - Long: "Q-5, Q-6 in chapters se hain — yahi karo." (Topper: "5 mein se 3 karo, jo sab se achha aata ho.")
     - Aakhri line: "In chapters ki definitions aur exercise ke sawal zaroor yaad karo."
   - Weak plan ke neeche chhota note: "Ye kam se kam plan hai — waqt ho to ek do chapter aur kar lo."
5. **"Marks kahan se aate hain"** table (sab chapters): Ch · Chapter · MCQ · Short (Q-2/Q-3/Q-4) · Long · Smart Syllabus
   (badge: Poora bahar / Kuch topics bahar). Poora-bahar chapter greyed + kisi plan mein nahi.
6. **Exam day tips** (5-6 lines, apne alfaaz, sab subjects ke liye same — PHP array mein).
7. **Related links:** Smart Syllabus (subject page), Pairing Scheme, Test Papers (agar hain), Ready Tests (CTA), class ke baqi subjects.
8. Source line: "Source: PECTAA pairing scheme 2027 + Smart Syllabus. Official notification hi aakhri hai."

---

## 2. Data — kya kahan se aata hai

| Cheez | Source | Note |
|---|---|---|
| Class, subjects, slugs | `classes`, `subjects` | maujood |
| Total marks, time, MCQ count, short/long attempt, marks each | `pairing_schemes` (`total_marks`, `duration`, `mcq_count`, `mcq_marks`, `short_*`, `long_*`) | maujood, 34 schemes |
| Pass marks | hisaab: `ceil(total_marks * 0.33)` | BISE 33% (75 → 25, 100 → 33, 60 → 20) |
| Time tile | `duration` ka pehla hissa ("2:30 hours (…)" → "2h 30m") | parse helper |
| Chapter number + naam | `chapters` (`number`, `title_en`) | Urdu titles abhi mat dikhao (kuch purane hain) |
| Poora chapter bahar | `smart_syllabus.whole_chapter = 1` | plan se nikal do |
| "N topics bahar" | `smart_syllabus` rows jahan `whole_chapter = 0` us chapter ke (row count) | link Smart Syllabus par |
| **Chapter-wise MCQ / short / long ginti** | **NAYI tables (neeche)** | abhi sirf `pairing_scheme_rows.attempt_rule` mein **free text** hai |
| Exam tips, plan ke jumle | PHP mein (template + numbers) | DB nahi |

### 2.1 Masla: per-chapter ginti text mein hai
`pairing_scheme_rows.attempt_rule` ki misaalein (asal DB se):
```
Q-1 MCQs        : Ch 2: 3 · Ch 1, 3, 4, 6, 7: 2-2 · Ch 8, 9: 1-1
Q-1 MCQs        : Ch 3, 4, 6 se 2-2 · Ch 1, 2, 5, 7, 8, 9 se 1-1
Q-1 MCQs        : Ch 1-10 se 1-1 · Ch 11 se 2        /  Har chapter se 1  /  Unit 3, 4, 6 se 2-2 · baqi se 1-1
Q-2 Short       : 9 mein se 6 karo · Ch 1: 3 · Ch 2: 4 · Ch 6: 2
Q-2 Short       : 8 mein se 5 karo · Ch 1: 1 · 2: 2 · 3: 2 · 4: 3        /  har chapter se 2
Q-5 to Q-9 Long : 5 mein se 3 karo, har sawal 8 marks · Q-5 Ch 1 · Q-6 Ch 3 · Q-7 Ch 6 ya Ch 9
Q-5 to Q-7 Long : 3 mein se 2 karo, (a) 4 + (b) 5 alag chapters se · Q-5: 1-3 · Q-6: 4-6 · Q-7: 7-9
Q-5 to Q-7 Long : 3 mein se 2 karo, (a) 5 + (b) 4 · Q-5: 1 / 2 · Q-6: 3 / 7
Q-8, Q-9 Long   : 2 mein se 1 karo, (a) 4 + (b) 4 · Q-8: 7 ya 10 / 9
```
Har page load par yeh text parse karna kachcha hai. Is liye **ek dafa parse karke structured table mein seed** karo.

### 2.2 Nayi tables — `database/update-passing-tips.sql` (idempotent, MariaDB)
```sql
CREATE TABLE IF NOT EXISTS passing_groups (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject_id BIGINT UNSIGNED NOT NULL,
  session_year SMALLINT NOT NULL,
  q_label VARCHAR(20) NOT NULL,          -- 'Q-1', 'Q-2', 'Q-5..Q-9'
  kind ENUM('mcq','short','long') NOT NULL,
  total_q INT NOT NULL DEFAULT 0,        -- paper mein kitne (short: 9, long: 5, mcq: 15)
  attempt_q INT NOT NULL DEFAULT 0,      -- kitne karne (short: 6, long: 3, mcq: = total)
  marks_each DECIMAL(5,1) NOT NULL DEFAULT 1, -- mcq 1, short 2, long 8 (parts wale long: poore sawal ke marks)
  sort_order INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_pg (subject_id, session_year, q_label),
  CONSTRAINT fk_pg_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS passing_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_id BIGINT UNSIGNED NOT NULL,
  chapter_number INT NULL,        -- mcq/short: is chapter se
  q_count INT NOT NULL DEFAULT 0, -- mcq/short: kitne sawal
  long_q VARCHAR(10) NULL,        -- long: 'Q-5'
  part CHAR(1) NOT NULL DEFAULT '', -- long: '' (poora sawal) / 'a' / 'b'
  part_marks DECIMAL(5,1) NOT NULL DEFAULT 0,
  needs VARCHAR(60) NULL,         -- long: chapter shart. '1' | '6|9' (koi ek) | '1,2,3' (sab chahiye — range/unknown)
  sort_order INT NOT NULL DEFAULT 0,
  KEY idx_pi_group (group_id),
  CONSTRAINT fk_pi_group FOREIGN KEY (group_id) REFERENCES passing_groups(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```
`needs` ka matlab: `|` = in mein se **koi ek** chapter tayyar ho to kaafi; `,` = **sab** chahiye
(range "Q-5: 1-3, (a)/(b) alag chapters" → `1,2,3`, kyun ke pata nahi kaun se do aayenge).
"Q-5: 1 / 2" → do rows: part a needs `1`, part b needs `2`. "Q-8: 7 ya 10 / 9" → part a `7|10`, part b `9`.

### 2.3 Seed kaise banao (tool, ek dafa)
`database/tools/build-passing-tips.php` (CLI: `php database/tools/build-passing-tips.php > database/update-passing-tips-seed.sql`):
1. Har `pairing_schemes` (is_active, `pairing_session_year()`) ki rows padho.
2. `attempt_rule` parse karo (upar ki saari shaklein: `Ch a, b: x-x`, `Ch a-b se x-x`, `a: x` bina "Ch", `Unit`,
   `har chapter/unit se x`, `baqi se x`, `N mein se M karo`, `har sawal N marks`, `(a) x + (b) y`, `Q-n Ch a`,
   `Q-n: a-b`, `Q-n: a / b`, `ya`). "har chapter se" = us row ke `chapters_text` ke saare chapters.
3. **Validation** (fail ho to SQL mat likho, stderr par subject + row likho):
   - MCQ items ka jod = `mcq_count`; har short group ka jod = `total_q`; long sawal ginti = `long_total`.
   - Saare chapter numbers `chapters` table mein maujood.
4. Jo rows parse na hon → `database/tools/passing-tips-manual.php` mein haath se array (official pairing PDF dekh kar).
5. Output SQL: `INSERT … SELECT` subject ko `classes.name` + `subjects.slug` se dhoondo (id hardcode nahi),
   `ON DUPLICATE KEY UPDATE` groups ke liye; items pehle `DELETE … WHERE group_id IN (…)` phir insert (idempotent).

**Language / tips-only subjects** (English, Urdu, Islamiyat, Tarjuma-tul-Quran, Ethics, aur jin ki rows units-groups
"Units 1-4 + Review-I" jaisi hain): chapter plan **nahi** banta → groups seed mat karo. Page par "Exam tips" mode:
paper ka naqsha (pairing rows table, maujood `pairing_render_viewer_rows()` reuse) + subject-type tips
(language: grammar/translation/letter pehle; Islamiyat: ahadith/tarjuma). Subject list par label "Exam tips".

---

## 3. Plan ka hisaab — `includes/passing-tips.php`

```
passing_data(PDO, subject)  -> ['scheme', 'groups', 'chapters', 'out' (poora bahar), 'topics' (ch => count), 'mode' => 'plan'|'tips']
passing_marks(data, set)    -> ['total', 'mcq', 'short', 'long', 'by_group' => [...], 'long_qs' => [...]]
passing_plans(data)         -> ['weak' => plan, 'average' => plan, 'topper' => plan]
```
**Marks for a chapter set S:**
- MCQ = Σ (items in S ka q_count) × marks_each.
- Har short group: `min(Σ q_count in S, attempt_q) × marks_each`.
- Long group: har sawal (long_q) ke marks = us ke parts jin ki `needs` S se poori hoti hai (`|` = koi ek ∈ S,
  `,` = sab ∈ S); `part = ''` wale sawal ke marks = `marks_each`. Phir sab se zyada marks wale **attempt_q** sawal jodo.
- Total = MCQ + short + long.

**Plans** (poora-bahar chapters candidate list se bahar; candidate = woh chapters jin ka kisi group mein item ho):
- `pass = ceil(total_marks * 0.33)`
- **Weak:** sab se **kam chapters** jin ke marks ≥ `pass + max(3, ceil(total*0.05))`. Barabar ginti par: zyada marks,
  phir kam "topics bahar" (halka chapter), phir chhota chapter number.
- **Average:** sab se kam chapters jin ke marks ≥ `ceil(total * 2/3)`, wahi tie-break.
- **Topper:** saare candidate chapters.
- Search: subsets size 1, 2, 3 … (14 chapters tak 2^14 = 16k — fast). Natija request mein compute, cache ki zaroorat nahi.
- Agar weak target poore syllabus se bhi na mile → weak = topper (aur page par note).

**Acceptance (asal DB, 2nd Year Computer Science, scheme 23):** ye numbers aane chahiyen —

| Plan | Chapters | Total | MCQ / Short / Long |
|---|---|---|---|
| Weak | 1, 3 | 32 / 75 (pass 25) | 4 / 12 / 16 (Q-5, Q-6) |
| Average | 1, 4, 6, 9 | 59 / 75 | 7 / 28 / 24 (Q-5, Q-7, Q-9) |
| Topper | 1, 2, 3, 4, 6, 7, 8, 9 | 75 / 75 | 15 / 36 / 24 |

(Ch 5 kisi group mein nahi — plan se bahar.) Ek CLI test `database/tools/test-passing-tips.php` yeh assert kare,
aur 9th Physics (range wale long), 9th Chemistry (`a / b` parts), 9th Maths (`ya` + do long groups) ke liye bhi chal kar
koi PHP warning na de aur har plan ka total ≤ total_marks ho.

---

## 4. Files

| File | Kaam |
|---|---|
| `passing-tips.php` | screens 1-3 |
| `passing-tips-pdf.php` | A4 printable (Pro), `?plan=weak|average|topper` |
| `includes/passing-tips.php` | data + hisaab (section 3), `require_once includes/smart-syllabus.php` |
| `database/update-passing-tips.sql` | 2 tables |
| `database/update-passing-tips-seed.sql` | tool se bana data |
| `database/tools/build-passing-tips.php`, `passing-tips-manual.php`, `test-passing-tips.php` | seed + test |
| `admin/passing-tips.php` *(phase 2, optional)* | subject chuno → groups/items edit (pairing admin jaisa) |
| `assets/css/style.css` | `pt-*` classes; Smart Syllabus ke `ss-*` (hero, subject rows, share, related) reuse |

---

## 5. Links / wiring (Smart Syllabus jaisa)
- Header: logged-out "More" menu + account menu mein "Passing Tips"; footer quick links; home `tool-row`; dashboard tile.
- Smart Syllabus subject page ke `ss-related` mein "Is subject ka passing plan" link (aur ulta).
- `assets/js/nav.js` NAV_PAGES + PREFETCH mein `passing-tips.php`; header offline list mein bhi.
  Tabs ka JS `main` ke andar inline (nav.js swap ke baad chale) — `smart-syllabus.php` ka pattern.
- `sw.js` CACHE_VERSION +1. Docs: STATUS.md (section + Umer ke steps), DATABASE.md (2 tables + import steps),
  API.md (endpoints), PRD.md (pages), IMPLEMENTATION-PLAN.md (PT-1…PT-n).

## 6. Design / mobile
- Mobile pehle (390px): stats 2×2 grid, tabs sticky upar (scroll par), chapter cards full width, table horizontal
  scroll wrapper ke andar (page overflow nahi). Dark mode variables. Tabs keyboard se (←/→), `aria-selected`.
- Weak = amber, Average = blue, Topper = green accent. Progress bar par pass line.
- Print CSS: tabs, share, related chhupao.

## 7. Pro (Umer ka faisla, Smart Syllabus jaisa)
- Page dekhna free. **PDF/print sirf Pro**: `passing-tips-pdf.php` — upar school/institute ka naam, logo, address
  (`has_active_subscription($user, class_id, subject_id)`), colour/B&W popup (pairing jaisa), `&dl=1` par popup khud khule.
- Free/guest: button "🔒 Download PDF — Go Pro" (`go_pro_url(class_id)`), print par sheet ki jagah "Pro par milti hai"
  (`.ss-sheet-locked` / `.ss-print-lock` pattern reuse).

## 8. Checks (done kehne se pehle)
- `php -l` saari nayi files; seed 2 dafa import (idempotent); test script pass (section 3 table).
- Saare 4 class pages + har subject page 200, ghalat slug 404, koi PHP warning nahi.
- Headless 1280 + 390 + dark: overflow nahi, JS errors nahi, tabs click + `#average` URL se khule.
- Guest / free / Pro: PDF button aur print ka rawaiya section 7 jaisa.
- Koi waqasnawaz text nahi (grep "Waqas", "waqasnawaz").

## 9. Umer ke steps (push ke baad)
`git pull` → phpMyAdmin: `database/update-passing-tips.sql` phir `database/update-passing-tips-seed.sql` →
`localhost/my_futre/passing-tips.php` phone aur laptop par dekho.
