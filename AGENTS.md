# AGENTS.md — AI / Developer ke rules

> Kaam shuru karne se pehle **[STATUS.md](STATUS.md)** lazmi parho, phir ye file.

## Pehle samjho, phir badlo
- Existing code inspect karo pehle; existing patterns reuse karo
  (`includes/helpers.php`, `includes/auth.php`, `includes/paper.php`).
- Jo feature STATUS.md mein PLANNED hai, use DONE mat samjho aur mat batao.
- Completeness audit karo: saari classes/subjects/chapters/pages check kiye baghair
  "ready" mat kaho. Sample-only data pehle do dafa missing feature lag chuka hai.

## Workflow (Umer ke saath)
- Code GitHub repo `umer30/my_futre` (branch `main`) par push hota hai.
  Umer `C:\xampp\htdocs\my_futre` mein `git pull` karta hai, SQL phpMyAdmin mein
  import karta hai, `http://localhost/my_futre` par test karta hai.
- **Push confirm honay ke baad hi** Umer ko `git pull` ka kaho.
- Har delivery mein batao: kya change hua, konsi SQL file import karni hai
  (ya "koi SQL nahi"), konsay pages check karne hain.
- **Chhoti fix = sirf wahi file/query.** Poori zip dobara kabhi nahi
  (Umer ki wazeh hidayat hai).
- Ek phase confirm honay ke baad agla shuru karo; "next" ka matlab agla phase.

## Secrets / safety
- `config.php`, `.env`, `uploads/` **kabhi GitHub par nahi** (`.gitignore` mein hain).
- Passwords, wallet numbers ya credentials code/docs mein hardcode nahi.
  Prices aur wallet number Admin > Settings (`settings` table) se aate hain.
- Har POST par CSRF (`csrf_field()`/`csrf_check()`), har output `e()` se escape,
  har query prepared statement. Entitlement hamesha server-side check karo,
  sirf UI lock par bharosa nahi.
- Uploads: mime whitelist, random filename, private serving (payment screenshots
  aur support images public URL se nahi milte).

## Database
- Engine **MariaDB** hai (XAMPP), MySQL nahi. `DATETIME` use karo,
  `CAST(... AS JSON)` kabhi nahi — import toot jata hai.
- Har SQL file idempotent ho (dobara import se duplicate/error na ho),
  `database/update-<naam>.sql` naam rakho, aur STATUS/DATABASE.md mein likho.
- Existing user data preserve karo; reset sirf Umer ki approval se.

## Design
- Reference site ka design/flow match karna ho to use **live khol kar dekho**
  usi kaam mein; yaad-dasht se replica bana kar "match ho gaya" mat kaho.
- Naam, logo, copy, sawal apne rakho — reference ki branding/content copy nahi.
- Design tokens [DESIGN.md](DESIGN.md) mein hain; CSS change par `sw.js` ka
  `CACHE_VERSION` barhao warna users ko purani CSS milegi.
- Print paper style kabhi kharab na karo (`.no-print`, `@media print`, A4).

## Honesty
- Jo live test nahi hua (PHP/MariaDB/browser), saaf batao ke live test Umer ke
  XAMPP par hoga, aur error aaye to exact error message bhejne ka kaho.
- Ghalti ho to seedha mano aur sirf wahi theek karke do.

## Communication
- Roman Urdu + English technical terms, short aur practical jawab,
  copy-paste commands/steps. Ek waqt mein ek sawal.
- Jab choice Umer ki ho (price, naam, next phase), options de kar poochho,
  khud assume mat karo.

## Docs update rule
- Har phase/fix ke saath **STATUS.md usi commit mein update karo**
  (done / pending-test / planned lists aur date).
- Nayi table/page/endpoint bane to DATABASE.md / PRD.md / API.md bhi update karo.
