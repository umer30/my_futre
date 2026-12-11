<?php
require_once __DIR__ . '/includes/auth.php';
$base = ''; $pageTitle = 'Plans';
$user = current_user();
include __DIR__ . '/includes/header.php';
?>
<h1>Plans</h1>
<div class="grid">
  <div class="card">
    <h2>Free — Rs 0</h2>
    <ul>
      <li>Har subject ke pehle 2 chapter tests</li>
      <li>MCQ bank 2 chapters ke liye</li>
      <li>PDF apne naam/logo/address ke saath (watermark ke saath)</li>
      <li>Full-book tests nahi, Word files nahi</li>
    </ul>
    <a class="btn ghost" href="make-test.php">Open free tests</a>
  </div>
  <div class="card">
    <h2>Pro</h2>
    <ul>
      <li>1 class: Rs <?= e(number_format(bundle_price(1))) ?></li>
      <li>2 classes: Rs <?= e(number_format(bundle_price(2))) ?></li>
      <li>3 classes: Rs <?= e(number_format(bundle_price(3))) ?></li>
      <li>4 classes: Rs <?= e(number_format(bundle_price(4))) ?> (best value)</li>
      <li>Saray chapters, quarter/half/full-book, complete files, unlimited PDF, no watermark</li>
      <li>Validity: <?= e(setting('pro_valid_until', '31 July 2027')) ?></li>
    </ul>
    <?php if ($user): ?><a class="btn" href="checkout.php">Go Pro</a>
    <?php else: ?><a class="btn" href="login.php">Go Pro — pehle log in karo</a><?php endif; ?>
  </div>
</div>
<p>Payment manual hai: JazzCash/Easypaisa par payment karke screenshot upload karo, admin verify karke class activate karega. Refund: 7 din ke andar agar koi Pro test download na kiya ho.</p>
<?php include __DIR__ . '/includes/footer.php'; ?>
