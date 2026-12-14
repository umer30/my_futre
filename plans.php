<?php
require_once __DIR__ . '/includes/auth.php';
$base = ''; $pageTitle = 'Pricing';
$user = current_user();
$validUntil = setting('pro_valid_until', '31 July 2027');
include __DIR__ . '/includes/header.php';
?>
<nav class="breadcrumb"><a href="index.php">Home</a><span class="sep">/</span><span class="here">Pricing</span></nav>
<h1>Pricing — Free vs Pro</h1>
<p>Free mein har subject ke pehle 2 chapters open hain. Pro mein muntakhib class(es) sab khul jati hain. Pro validity: <b><?= e($validUntil) ?></b> tak.</p>

<div class="bundle-grid">
<?php for ($n = 1; $n <= 4; $n++): ?>
  <div class="card bundle-card<?= $n === 4 ? ' best' : '' ?>">
    <?php if ($n === 4): ?><span class="badge pro">Best value</span><?php endif; ?>
    <h3><?= $n ?> class<?= $n > 1 ? 'es' : '' ?></h3>
    <p class="price">Rs <?= e(number_format(bundle_price($n))) ?></p>
    <p>Poori validity ke liye, ek dafa payment.</p>
    <?php if ($user): ?><a class="btn<?= $n === 4 ? ' amber' : '' ?>" href="checkout.php">Go Pro</a>
    <?php else: ?><a class="btn<?= $n === 4 ? ' amber' : '' ?>" href="login.php">Go Pro — log in karo</a><?php endif; ?>
  </div>
<?php endfor; ?>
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
