# Test Papers source files (waqax §22)

Har paper ek `.txt` file: `database/test-papers/<class>/<folder>/<slug>.txt`
(jaise `9/english/test-01.txt`). Source: PECTAA Smart Syllabus 2026–27 ki PDFs (Word files nahi milti).
PECTAA logo aur "Free download: waqasnawaz.org" footer **nahi** rakhte — paper par user ka apna school naam/logo aata hai.

## Banana / import
```
C:\xampp\php\php.exe database\test-papers\build-sql.php 9 english English
```
Ye `database/update-test-papers-9-english.sql` banata hai (idempotent, `(subject_id, slug)` par update).
Pehle `database/update-test-papers.sql` (table), phir data file phpMyAdmin mein import.
Generated `.sql` haath se edit na karo — `.txt` badlo aur dobara build karo.
10th: `build-sql.php 10 english English` — subject `classes.name` + `subjects.name` dono se milta hai, is liye 10th
ka English (class 10) hi lagta hai, 9th wala nahi.

## File format
Upar `@meta` lines, phir **ek khali line**, phir body.

```
@series chapter        chapter | combined | half | full | term
@sort 1                list mein tarteeb
@title Test 1 — Unit 1: The Saviour of Mankind
@syllabus Unit 1; Poem "Daffodils" (revision); ...
@marks 40
@marks_note Objective: 8 + Subjective: 32
@time Objective 20 minutes; Subjective 2 hours 10 minutes   (optional)
@dir rtl               (optional — Urdu / Islamiat / Tarjama ke poore paper ke liye)
```

| Line | Matlab |
|---|---|
| `== Objective` | section banner |
| `## Q.1 (A) \| Choose the correct form of verb... \| 2` | sawal heading: label \| text \| marks |
| `? stem \| A \| B \| C \| D` | MCQ (poore paper mein 1, 2, 3 … khud number) |
| `- text` | (i), (ii) … item |
| `n- text` | 1. 2. … item |
| `a- text` | lambe sawal ke hisse (a), (b) … (Urdu medium mein (الف), (ب)) |
| `=u text` | upar wali line (heading / MCQ / item / plain) ka Urdu tarjuma — science papers (dual medium) |
| `=o a \| b \| c \| d` | upar wale MCQ ke options ka Urdu (4 hisse) |
| `u- text` | Urdu (RTL) item (1) (2) … |
| `> text` | paragraph / passage |
| `~ text` | nazm / shair ki ek line (lagataar lines ek block) |
| `* a \| b \| c` | words list (a • b • c) |
| `OR` | darmiyan mein OR |
| `. text` | saadi line (heading se pehle = paper ka note) |
| `__word__` | underline (PDF mein underlined lafz) |

Marks check: har paper mein `##` marks ka jod `@marks` ke barabar hona chahiye (E2E test yahi dekhta hai).
Board pattern ka Section II: `## Note | Answer any two questions. Each question carries 9 marks. | 18`, phir har sawal
`## Q.5 |  | ` (khali text/marks) aur us ke `a-` hisse.

## Medium (science, Phase 2)
Jis paper mein `=u` / `=o` lines hon us ke page par **English / اردو / Dual** switch aata hai (`?medium=english|urdu|dual`,
default dual); Word download bhi usi medium mein. English subject ke papers (koi `=u` nahi) hamesha English.
Physics / Chemistry / Biology / Computer 9th: PDFs se convert + Urdu proofread (spacing, toote glyphs, brackets).
Maths: neeche "Maths formulas" (PDF text layer toota hai — page images se type karo).

## Urdu (RTL) papers (Phase 3)
`@dir rtl` wala paper poora Urdu hai: `=u` / `=o` nahi likhte, medium switch nahi aata. Render: options (الف)–(د),
number ke baad ۔, `OR` ki jagah یا, `~` misre do column mein (ek shair = do lagataar `~` lines), `a-` hisse (الف)/(ب).
Heading: `## سوال نمبر 1: | text | 5`; marks khali chhod sakte ho (`| text |`) agar PDF par chhape na hon.
Urdu 9th PDFs ka text layer toota hua hai — page images se type karo, ﷺ / ؒ poore likho.

## Quran ki ayat (Tarjuma-tul-Quran)
Ayat kabhi haath se type nahi: `{{q 19:31}}` (poori ayat), `{{q 19:36 w7-9}}` (alfaaz 7–9) likho, phir Quran tool
(Tanzil "quran-simple" text) inhein `[[19:36 w7-9|هَٰذَا صِرَاطٌ مُسْتَقِيمٌ]]` bana deta hai aur check karta hai ke text
hawale se harf ba harf mile. Page par sirf text dikhta hai (Naskh, `.tp-ar`), Word mein saada. `[[|lafz]]` = lughat ka
1–3 alfaaz wala lafz jo usi shakal mein ayat mein nahi (PDF jaisa, haath se — check karwao). `[[…]]` MCQ / heading
line mein bhi chal jata hai (andar ka `|` split nahi hota).
Ahadith / dua (Quran ke ilawa Arabic): `[[h|…]]` — tasveer se airaab samet type (tasdeeq shuda source nahi), hawala
`(صحیح مسلم: 817)` saada text mein. Inhein PDF text layer se check karo aur teacher se check karwao.

## Maths formulas (Phase 4i)
Formula `$...$` ke andar chhota TeX subset (`includes/math.php`): page par MathML (browser khud draw karta hai, koi JS
nahi), Word mein asli equation. `$...$` MCQ / heading / `=u` line mein bhi chalta hai (andar ka `|` split nahi hota).
Check: `php database/tools/check-math.php database/test-papers/10/maths` (0 problems lazmi).

| Likho | Banta hai |
|---|---|
| `$x^2$`, `$x^{-19}$`, `$z_1$`, `$x_1^2$` | power / subscript (ek se zyada cheez ho to `{}`) |
| `$\frac{x+2}{x^2-x-12}$` | fraction |
| `$\sqrt{41}$`, `$\root{3}{8}$` | √41, ∛8 |
| `$\begin{bmatrix} 3 & 5 \\ 5 & 6 \end{bmatrix}$` | matrix `[ ]` (`pmatrix` ( ), `vmatrix` determinant \| \|) |
| `$|z|$`, `$\left( \frac{a}{b} \right)^2$` | modulus, bara bracket |
| `$\theta$`, `$\pi$`, `$30^\circ$` ya `$30°$`, `$(f \circ g)(x)$` | θ π 30° (akela `\circ` = composition ∘) |
| `$\times \div \pm \neq \le \ge \cdot \infty \to \therefore \angle \cup \cap \in$` | × ÷ ± ≠ ≤ ≥ · ∞ → ∴ ∠ ∪ ∩ ∈ |
| `$\sin^2\theta$`, `$\log x$` | sin, cos, tan, log … seedhe |
| `$\vec{v}$`, `$\hat{i}$`, `$\overline{AB}$`, `$\overrightarrow{AB}$` | vector / unit vector / line segment |
| `$\text{and}$` | formula ke andar saada lafz |

Qaide: ikaiyan aur lafz formula se bahar (`$r = 6$ cm`, `$\theta = 0.6$ rad`); minus `-` likho (− khud banta hai);
spaces formula mein ginay nahi jate (`$x = 0,\ y \neq 0$` mein `\ ` = chhota space). Asal dollar: `\$`.
