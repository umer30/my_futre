# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users
- **Teachers** (subject teachers) jo Punjab Board classes ke liye chapter-wise
  tests, MCQ practice aur test schedules banate aur print karte hain.
- **Academy / institute owners** jo paper apne institute ke naam aur logo se
  dena chahte hain, aur Institute Plan (join code) se apne teachers ko Pro dete hain.
- **Students** free chapters aur MCQ practice ke liye (secondary audience).
- **Admin** (Umer): payments, content, settings, support.

## Product Purpose
Har chapter ka test haath se banane mein waqt lagta hai. PaperSetter.pk tayyar
board-pattern papers deta hai: Class 9, 10, 1st Year, 2nd Year — 38 subjects,
476 chapters — ready tests, MCQ bank aur apna paper (Make Test), institute ke
naam/logo ke saath A4 print, PDF ya Word mein. Kamyabi: teacher do minute mein
print-ready paper le kar class mein de sake.

## Positioning
Punjab Board pattern ke mutabiq poora syllabus ek jagah, Dual / English / Urdu
medium, answer key aur bubble sheet ke saath, aur paper par teacher ke apne
institute ki branding — free demo sign-up ke baghair (har subject ke pehle 2 chapters).

## Operating Context
- Teacher aksar phone par dekhta hai aur print desktop/printer se karta hai;
  A4 print aur PDF asal deliverable hai.
- Payments manual (JazzCash/Easypaisa transaction ID + screenshot), admin approve.
- Site XAMPP par local bhi chalti hai: offline-first assets, koi CDN dependency nahi.

## Capabilities and Constraints
- Catalogue, ready tests, Make Test wizard, MCQ bank, Past Papers, Pairing Scheme,
  Complete Files, Test Schedule, E-Sheet, Institute Plan, Referral, Support chat, PWA.
- Entitlement server-side; free par paper par site ka mark, Pro par institute branding.
- Plain PHP 8 + MariaDB + vanilla CSS/JS (ek stylesheet `assets/css/style.css`).
- Print paper style kabhi kharab nahi hona chahiye (A4, `@media print`).
- Language: Roman Urdu + English UI copy; Urdu (Nastaliq, RTL) paper content.

## Brand Commitments
- Naam **PaperSetter.pk** (20 Dec 2026, pehle "Test Series"), "PS" mark, royal-blue identity (Umer ne 17 Dec 2026 ko
  "pehchan wahi, behtar" chuna — redesign nahi, refinement + naya font).
- Reference site ka naam, logo, copy ya sawal copy nahi hote.

## Evidence on Hand
- Real counts database se aate hain (ready tests, subjects, chapters).
- Koi testimonials, customer logos, reviews ya press nahi hain — bana kar mat dikhao.
- Prices aur wallet number Admin > Settings se aate hain; hardcode nahi.

## Product Principles
1. Paper hi product hai: jo screen par dikhe woh print mein bhi waisa ho.
2. Free demo pehle, sign-up baad mein: bharosa kaam dikha kar.
3. Teacher ka waqt: har flow ka seedha raasta print-ready paper tak.
4. Sach: sirf asli counts aur features; fake offers, dates ya reviews nahi.

## Accessibility & Inclusion
- Mobile-first teachers: touch targets 44px, keyboard focus ring, reduced motion
  (Design review Phase 2).
- Urdu text ke liye Nastaliq font aur RTL support.
