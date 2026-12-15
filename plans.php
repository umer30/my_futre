<?php
require_once __DIR__ . '/includes/institute.php';
$base = ''; $pageTitle = 'Pricing';
$user = current_user();
$validUntil = setting('pro_valid_until', '31 July 2027');
include __DIR__ . '/includes/header.php';
?>
<nav class="breadcrumb"><a href="index.php">Home</a><span class="sep">/</span><span class="here">Pricing</span></nav>
<span class="eyebrow">Pricing</span>
<h1 style="font-size:32px;margin-top:4px">Free shuru karo, Pro se sab kholo</h1>
<p style="color:var(--muted);max-width:640px">Free mein har subject ke pehle 2 chapters open hain. Pro mein muntakhib class(es) ke saray chapters, full-book tests aur Word download khul jata hai. Pro validity: <b><?= e($validUntil) ?></b> tak.</p>

<div class="pricing-cols">
  <div class="plan-box">
    <span class="badge free">Free</span>
    <div class="price">Rs 0</div>
    <p style="color:var(--muted)">Hamesha free — pehle try karo, phir decide karo.</p>
    <div class="feat-row"><span class="feat-tile" style="background:#16A34A">&#128214;</span><span><b>Har subject ke pehle 2 chapters</b><small>Chapter tests aur MCQ bank</small></span><span class="tick">&#10003;</span></div>
    <div class="feat-row"><span class="feat-tile" style="background:#1266E3">&#128196;</span><span><b>PDF apne naam/logo ke saath</b><small>Free par halka watermark hota hai</small></span><span class="tick">&#10003;</span></div>
    <div class="feat-row"><span class="feat-tile" style="background:#0F766E">&#128197;</span><span><b>Test Schedule + E-Sheet</b><small>Dono free tools</small></span><span class="tick">&#10003;</span></div>
    <div class="feat-row"><span class="feat-tile" style="background:#94A3B8">&#128274;</span><span><b>Saray chapters / full-book tests</b><small>Sirf Pro mein</small></span><span class="cross">&#10005;</span></div>
    <div class="feat-row"><span class="feat-tile" style="background:#94A3B8">&#128274;</span><span><b>Word download</b><small>Sirf Pro mein</small></span><span class="cross">&#10005;</span></div>
    <p style="margin-top:18px"><a class="btn ghost" style="width:100%;justify-content:center" href="index.php#choose-class">Free demo try karo</a></p>
  </div>

  <div class="plan-box pro-box">
    <span class="badge lock">Pro</span> <span class="badge pro">Popular</span>
    <div class="price-panel">
      <b style="color:var(--navy)">Kitni classes unlock karni hain?</b>
      <div class="bundle-grid">
      <?php for ($n = 1; $n <= 4; $n++): ?>
        <div class="bundle-card<?= $n === 4 ? ' best' : '' ?>">
          <?php if ($n === 4): ?><span class="badge pro">Best value</span><?php endif; ?>
          <h3><?= $n ?> class<?= $n > 1 ? 'es' : '' ?></h3>
          <p class="price">Rs <?= e(number_format(bundle_price($n))) ?></p>
          <small style="color:var(--muted)">ek dafa payment</small>
        </div>
      <?php endfor; ?>
      </div>
      <small style="color:var(--muted)">Validity <?= e($validUntil) ?> tak · JazzCash / Easypaisa</small>
    </div>
    <div class="feat-row"><span class="feat-tile" style="background:#1266E3">&#9733;</span><span><b>Saray chapters ke tests</b><small>Chapter, two-chapter, quarter, half, full book</small></span><span class="tick">&#10003;</span></div>
    <div class="feat-row"><span class="feat-tile" style="background:#7C3AED">&#10003;</span><span><b>Poora MCQ Bank</b><small>Saray chapters, bubble sheet + answer key</small></span><span class="tick">&#10003;</span></div>
    <div class="feat-row"><span class="feat-tile" style="background:#E11D63">&#128196;</span><span><b>Unlimited PDF, baghair watermark</b><small>Institute ke naam/logo ke saath</small></span><span class="tick">&#10003;</span></div>
    <div class="feat-row"><span class="feat-tile" style="background:#F97316">W</span><span><b>Word download</b><small>Rozana 5 files tak, edit karne ke liye</small></span><span class="tick">&#10003;</span></div>
    <div class="feat-row"><span class="feat-tile" style="background:#0F766E">&#128172;</span><span><b>Priority support chat</b><small>Screenshot ke saath sawal bhejo</small></span><span class="tick">&#10003;</span></div>
    <p style="margin-top:18px">
    <?php if ($user): ?><a class="btn" style="width:100%;justify-content:center" href="checkout.php">Go Pro — checkout karo</a>
    <?php else: ?><a class="btn" style="width:100%;justify-content:center" href="login.php">Go Pro — pehle log in karo</a><?php endif; ?>
    </p>
  </div>
</div>

<div class="section-title"><h2>Academy hai? Institute Plan</h2><p>Saaray teachers ek hi package mein — har teacher alag Pro na khareede.</p></div>
<div class="pricing-cols">
<?php foreach ([institute_plan_info('institute'), institute_plan_info('institute_plus')] as $ip): ?>
  <div class="plan-box">
    <span class="badge pro"><?= e($ip['label']) ?></span>
    <div class="price">Rs <?= e(number_format($ip['price_early'] > 0 ? $ip['price_early'] : $ip['price'])) ?></div>
    <p style="color:var(--muted)"><?= (int)$ip['teacher_limit'] ?> teachers tak · saari 4 classes Pro · naam/logo wala paper + Word download<?php if ($ip['price_early'] > 0 && $ip['price'] > $ip['price_early']): ?> · <s>Rs <?= e(number_format($ip['price'])) ?></s> early bird<?php endif; ?></p>
    <p><a class="btn" style="width:100%;justify-content:center" href="institute.php"><?= e($ip['label']) ?> ki tafseel dekho</a></p>
  </div>
<?php endforeach; ?>
</div>

<table class="compare">
<tr><th>Feature</th><th>Free — Rs 0</th><th>Pro</th></tr>
<tr><td>Har subject ke pehle 2 chapter tests</td><td class="yes">✓</td><td class="yes">✓</td></tr>
<tr><td>Saray chapters ke tests</td><td class="no">—</td><td class="yes">✓</td></tr>
<tr><td>Two-chapter / quarter tests</td><td>Free walay kuch</td><td class="yes">✓ saray</td></tr>
<tr><td>Half / full-book tests</td><td class="no">—</td><td class="yes">✓</td></tr>
<tr><td>MCQ Bank</td><td>2 chapters</td><td class="yes">✓ saray chapters</td></tr>
<tr><td>PDF institute ke naam/logo ke saath</td><td>Watermark ke saath</td><td class="yes">✓ baghair watermark</td></tr>
<tr><td>Word download</td><td class="no">—</td><td class="yes">✓ 5 files / din</td></tr>
<tr><td>Test Schedule + E-Sheet</td><td class="yes">✓</td><td class="yes">✓</td></tr>
<tr><td>Support chat</td><td class="yes">✓</td><td class="yes">✓ priority</td></tr>
</table>

<p style="color:var(--muted)">Coupon code hai? Checkout par lagao — discount wahi price mein kam ho jayega, payment discounted amount ki hi karni hai.</p>
<div class="section-title"><h2>Payment kaise hoti hai</h2></div>
<div class="how">
  <div class="how-step"><div class="n">1</div><h3>Class(es) chuno</h3><p>Login karke checkout par woh class select karo jo unlock karni hai.</p></div>
  <div class="how-step"><div class="n">2</div><h3>JazzCash / Easypaisa</h3><p>Checkout par diye gaye number par payment bhejo aur screenshot upload karo.</p></div>
  <div class="how-step"><div class="n">3</div><h3>Activation</h3><p>Admin payment verify karke class activate kar dega — phir saray tests khul jayenge.</p></div>
</div>

<div class="section-title"><h2>Aksar sawal</h2></div>
<div class="faq">
  <details><summary>Refund mil sakta hai?</summary><p>7 din ke andar agar koi Pro test download na kiya ho to full refund. Tafseel <a href="policy.php?page=refund">Refund Policy</a> mein hai.</p></details>
  <details><summary>Ek se zyada class ek saath le sakte hain?</summary><p>Ji, bundle sasta parta hai: 2 classes Rs <?= e(number_format(bundle_price(2))) ?>, 4 classes Rs <?= e(number_format(bundle_price(4))) ?>.</p></details>
  <details><summary>Pro kab tak valid hai?</summary><p>Is offer ki validity <?= e($validUntil) ?> tak hai.</p></details>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
