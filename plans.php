<?php
require_once __DIR__ . '/includes/institute.php';
require_once __DIR__ . '/includes/coupon.php';
$base = ''; $pageTitle = 'Pricing';
$user = current_user();
$pdo = db();
$validUntil = setting('pro_valid_until', '31 July 2027');
$wallet = setting('wallet_number', '03XX-XXXXXXX (admin settings mein apna number lagao)');
$validUntilRaw = trim(setting('pro_valid_until', ''));
// Payment methods: sirf wohi dikhte hain jin ka number Admin > Settings mein set ho.
// JazzCash/Easypaisa ke liye purana combined wallet_number fallback hai.
$payMethods = [];
$methodDefs = [
    'easypaisa' => ['Easypaisa', 'EP', '#16A34A', 'easypaisa_number'],
    'jazzcash'  => ['JazzCash', 'JC', '#C62828', 'jazzcash_number'],
    'sadapay'   => ['SadaPay', 'SP', '#0F766E', 'sadapay_number'],
    'nayapay'   => ['NayaPay', 'NP', '#7C3AED', 'nayapay_number'],
    'upaisa'    => ['UPaisa', 'UP', '#F97316', 'upaisa_number'],
    'raast'     => ['Raast ID', 'RA', '#1266E3', 'raast_id'],
];
$generalTitle = trim(setting('payment_account_title', ''));
foreach ($methodDefs as $key => [$label, $initials, $color, $settingKey]) {
    $title = trim(setting($key . '_title', ''));
    if ($title === '') $title = $generalTitle;
    $num = trim(setting($settingKey, ''));
    if ($num === '' && in_array($key, ['jazzcash', 'easypaisa'], true)
        && trim(setting('wallet_number', '')) !== '' && !str_contains(setting('wallet_number', ''), '03XX')) {
        $num = trim(setting('wallet_number', ''));
    }
    if ($num !== '') $payMethods[$key] = ['label' => $label, 'initials' => $initials, 'color' => $color, 'number' => $num, 'title' => $title];
}
if (!$payMethods) { // koi number set nahi — purana behaviour, placeholder ke saath
    foreach (['easypaisa', 'jazzcash'] as $key) {
        [$label, $initials, $color] = $methodDefs[$key];
        $payMethods[$key] = ['label' => $label, 'initials' => $initials, 'color' => $color, 'number' => $wallet, 'title' => $generalTitle];
    }
}
$shortLabels = ['9th', '10th', '1st Year', '2nd Year'];
$couponReady = coupon_tables_ready($pdo);
$classes = [];
if ($pdo) {
    try { $classes = $pdo->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll(); }
    catch (Throwable $ex) { $classes = []; }
}
$prices = []; $regular = [];
for ($n = 1; $n <= 4; $n++) { $prices[$n] = bundle_price($n); $regular[$n] = bundle_regular_price($n); }
$owned = [];
foreach ($classes as $c) $owned[(int)$c['id']] = $user ? has_active_subscription($user, (int)$c['id']) : false;
$allOwned = $user && $classes && !in_array(false, $owned, true);
$isAdmin = $user && (($user['role'] ?? '') === 'admin');
// Deep link: class/subject page se Go Pro -> popup seedha khule, woh class select ho.
$goPro = (($_GET['go'] ?? '') === 'pro');
$preClassId = (int)($_GET['class_id'] ?? 0);
if ($preClassId > 0 && !isset($owned[$preClassId])) $preClassId = 0; // ghalat id ignore
// Guest popup se register/login ke baad: classes=1,2 wali saari classes dobara select hon.
$preClassIds = $preClassId > 0 ? [$preClassId] : [];
foreach (explode(',', (string)($_GET['classes'] ?? '')) as $cidRaw) {
    $cid = (int)$cidRaw;
    if ($cid > 0 && isset($owned[$cid]) && !in_array($cid, $preClassIds, true)) $preClassIds[] = $cid;
}
$preClassIds = array_slice($preClassIds, 0, 4);
$preFree = array_values(array_filter($preClassIds, fn($cid) => empty($owned[$cid])));
$preOwned = $preClassIds && !$preFree;
$nextUrl = go_pro_url($preClassId);
// Popup guest ko bhi dikhta hai (classes/price/offer); payment steps sirf login ke baad.
$showModal = !$isAdmin && !$allOwned;
// Countdown sirf tab jab admin ne asal early-bird end date set ki ho aur woh future mein ho.
$earlyEndsTs = 0;
$earlyEndsRaw = trim(setting('early_bird_ends_at', ''));
// Admin Pakistan time mein likhta hai; server (XAMPP) ka default timezone Europe/Berlin ho sakta hai.
$pkTz = new DateTimeZone('Asia/Karachi');
if ($earlyEndsRaw !== '') {
    try { $ts = (new DateTime($earlyEndsRaw, $pkTz))->getTimestamp(); } catch (Throwable $ex) { $ts = 0; }
    if ($ts && $ts > time()) $earlyEndsTs = $ts;
}
$savePct = ($regular[1] > $prices[1] && $regular[1] > 0)
    ? (int)round((($regular[1] - $prices[1]) / $regular[1]) * 100) : 0;
// Offer block: sirf Admin > Settings ki asal values se (regular price / early_bird_ends_at). Koi fake timer nahi.
$save1 = max(0, $regular[1] - $prices[1]);
$save4 = max(0, $regular[4] - $prices[4]);
$renderCountdown = function (string $variant) use ($earlyEndsTs, $pkTz): void {
    if (!$earlyEndsTs) return;
    $left = $earlyEndsTs - time();
    $label = $left < 86400 ? 'Offer ka aakhri din' : ((int)floor($left / 86400)) . ' din baqi';
    ?>
    <div class="offer-cd offer-cd--<?= e($variant) ?>" data-ends="<?= (int)$earlyEndsTs ?>">
      <p class="offer-tag<?= $left < 86400 ? ' last-day' : '' ?>"><span class="offer-tag-dot" aria-hidden="true"></span>Early bird offer &middot; <b data-cd-label><?= e($label) ?></b></p>
      <div class="offer-cd-card" role="timer" aria-label="Offer khatam honay mein baqi waqt">
        <div class="offer-cd-head"><span class="offer-cd-pulse" aria-hidden="true"></span><span>Jaldi karo — offer khatam honay mein</span><span class="offer-live">Live</span></div>
        <div class="offer-cd-tiles">
          <span class="cd-tile"><b data-cd="d">--</b><small>Din</small></span>
          <span class="cd-tile"><b data-cd="h">--</b><small>Ghantay</small></span>
          <span class="cd-tile"><b data-cd="m">--</b><small>Min</small></span>
          <span class="cd-tile cd-sec"><b data-cd="s">--</b><small>Sec</small></span>
        </div>
        <div class="offer-cd-bar" aria-hidden="true"><span data-cd-bar></span></div>
        <p class="offer-cd-foot">Offer <b><?= e((new DateTime('@' . $earlyEndsTs))->setTimezone($pkTz)->format('j M Y, g:i A')) ?></b> (Pakistan time) par khatam hoga.</p>
      </div>
    </div>
    <?php
};

$freeFeats = [
    ['#16A34A', '&#128214;', 'Har subject ke pehle 2 chapters', 'Chapter tests aur MCQ bank try karo', true],
    ['#1266E3', '&#128196;', 'PDF apne naam/logo ke saath', 'Free par halka watermark hota hai', true],
    ['#0F766E', '&#128197;', 'Test Schedule + E-Sheet', 'Dono free tools', true],
    ['#94A3B8', '&#128274;', 'Saray chapters / full-book tests', 'Sirf Pro mein', false],
    ['#94A3B8', 'W', 'Word download', 'Sirf Pro mein', false],
    ['#94A3B8', '&#128274;', 'Complete subject/class files', 'Sirf Pro mein (free preview 2 chapters)', false],
];
$proFeats = [
    ['#1266E3', '&#9733;', 'Saray chapters ke ready tests', 'Chapter, two-chapter, quarter, half aur full book'],
    ['#7C3AED', '&#10003;', 'Poora MCQ Bank + subjective sawal', 'MCQ, short aur long — bubble sheet + answer key'],
    ['#E11D63', '&#128196;', 'Complete Files', 'Poori subject ya poori class ki ek file, print/PDF'],
    ['#0F766E', '&#128218;', 'Past Papers + Pairing Scheme', 'Pro papers aur institute naam wali printable scheme'],
    ['#F97316', 'W', 'Word download', 'Edit karne ke liye .docx, rozana limit ke saath'],
    ['#0891B2', '&#128197;', 'Test Schedule + E-Sheet', 'Schedule generator aur printable answer sheet'],
    ['#16A34A', '&#127979;', 'Institute naam/logo wala paper', 'Baghair watermark, academy branding ke saath'],
    ['#DB2777', '&#128172;', 'Support chat', 'Screenshot ke saath sawal bhejo'],
];
include __DIR__ . '/includes/header.php';
?>
<nav class="breadcrumb"><a href="index.php">Home</a><span class="sep">/</span><span class="here">Pricing</span></nav>
<div class="plans-head">
  <span class="eyebrow">Pricing</span>
  <h1>Free shuru karo, Pro se sab kholo</h1>
  <p>Free mein har subject ke pehle 2 chapters open hain. Pro mein muntakhib class(es) ke saray chapters, full-book tests, complete files aur Word download khul jata hai. Pro validity: <b><?= e($validUntil) ?></b> tak.</p>
</div>

<div class="pricing-cols plans-cols">
  <!-- Free card -->
  <div class="plan-box free-box">
    <span class="badge free">Free demo</span>
    <div class="price">Rs 0</div>
    <p class="plan-sub">Hamesha free — pehle try karo, phir decide karo.</p>
    <?php foreach ($freeFeats as [$color, $icon, $title, $desc, $yes]): ?>
    <div class="feat-row<?= $yes ? '' : ' feat-off' ?>">
      <span class="feat-tile" style="background:<?= e($color) ?>"><?= $icon ?></span>
      <span><b><?= e($title) ?></b><small><?= e($desc) ?></small></span>
      <?php if ($yes): ?><span class="tick" aria-label="shamil hai">&#10003;</span><?php else: ?><span class="cross" aria-label="shamil nahi">&mdash;</span><?php endif; ?>
    </div>
    <?php endforeach; ?>
    <p class="plan-cta"><a class="btn ghost plan-cta-btn" href="index.php#choose-class">Free demo try karo</a></p>
    <p class="plan-foot">Koi payment nahi, koi card nahi chahiye.</p>
  </div>

  <!-- Pro card -->
  <div class="plan-box pro-box">
    <div class="pro-badges">
      <span class="badge lock">Pro</span>
      <?php if ($earlyEndsTs): ?><span class="badge pro">Early bird offer</span><?php else: ?><span class="badge pro">Popular</span><?php endif; ?>
    </div>
    <div class="pro-price-row">
      <span class="price">Rs <?= e(number_format($prices[1])) ?></span>
      <?php if ($regular[1] > $prices[1]): ?>
      <s class="pro-regular">Rs <?= e(number_format($regular[1])) ?></s>
      <span class="save-pill">Save <?= $savePct ?>%</span>
      <?php endif; ?>
      <span class="pro-per">/ class &middot; ek dafa payment</span>
    </div>
    <p class="plan-sub">Zyada classes, kam per-class price. Bundle chuno:</p>
    <div class="bundle-grid plans-bundles" role="group" aria-label="Bundle chuno">
      <?php for ($n = 1; $n <= 4; $n++): ?>
      <button type="button" class="bundle-card bundle-tile<?= $n === 4 ? ' best' : '' ?>" data-bundle="<?= $n ?>" aria-label="<?= $n ?> class<?= $n > 1 ? 'es' : '' ?> bundle, Rs <?= e(number_format($prices[$n])) ?>">
        <?php if ($n === 4): ?><span class="badge pro bundle-best-badge">Best value</span><?php endif; ?>
        <span class="bundle-n"><?= $n ?> class<?= $n > 1 ? 'es' : '' ?></span>
        <span class="price">Rs <?= e(number_format($prices[$n])) ?></span>
        <small>Rs <?= e(number_format((int)round($prices[$n] / $n))) ?> / class</small>
        <?php if ($regular[$n] > $prices[$n]): ?><small class="bundle-regular"><s>Rs <?= e(number_format($regular[$n])) ?></s></small><?php endif; ?>
      </button>
      <?php endfor; ?>
    </div>
    <?php $renderCountdown('card'); ?>
    <?php foreach ($proFeats as [$color, $icon, $title, $desc]): ?>
    <div class="feat-row">
      <span class="feat-tile" style="background:<?= e($color) ?>"><?= $icon ?></span>
      <span><b><?= e($title) ?></b><small><?= e($desc) ?></small></span>
      <span class="tick" aria-label="shamil hai">&#10003;</span>
    </div>
    <?php endforeach; ?>
    <p class="plan-cta">
      <?php if ($isAdmin): ?>
      <a class="btn plan-cta-btn" href="admin/index.php">Admin account — sab classes open hain</a>
      <?php elseif ($allOwned): ?>
      <a class="btn plan-cta-btn" href="dashboard.php">Saari classes Pro hain — Dashboard kholo</a>
      <?php elseif ($user): ?>
      <button type="button" class="btn plan-cta-btn" id="go-pro-btn">Go Pro — Rs <?= e(number_format($prices[1])) ?> se shuru</button>
      <?php else: ?>
      <a class="btn plan-cta-btn" id="go-pro-guest" href="register.php?next=<?= e(urlencode($nextUrl)) ?>">Go Pro — pehle free account banao</a>
      <?php endif; ?>
    </p>
    <p class="plan-foot">Ek dafa payment, validity <?= e($validUntil) ?> tak. JazzCash / Easypaisa se payment, admin verify karke activate karta hai.</p>
    <div class="trust-row">
      <span>&#128274; Secure manual payment</span>
      <span>&#8617; 7 din refund policy*</span>
      <span>&#128172; Support chat maujood</span>
    </div>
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
<tr><td>MCQ Bank + short/long sawal</td><td>2 chapters</td><td class="yes">✓ saray chapters</td></tr>
<tr><td>Complete subject/class files</td><td>2 chapters preview</td><td class="yes">✓ poori file</td></tr>
<tr><td>Past Papers (Pro) + Pairing Scheme print</td><td class="no">—</td><td class="yes">✓</td></tr>
<tr><td>PDF institute ke naam/logo ke saath</td><td>Watermark ke saath</td><td class="yes">✓ baghair watermark</td></tr>
<tr><td>Word download</td><td class="no">—</td><td class="yes">✓ rozana limit tak</td></tr>
<tr><td>Test Schedule + E-Sheet</td><td class="yes">✓</td><td class="yes">✓</td></tr>
<tr><td>Support chat</td><td class="yes">✓</td><td class="yes">✓</td></tr>
</table>

<p style="color:var(--muted)">Coupon code hai? Go Pro popup ya checkout par lagao — discount wahi price mein kam ho jayega, payment discounted amount ki hi karni hai. *Refund ki shartein <a href="policy.php?page=refund">Refund Policy</a> mein hain.</p>
<div class="section-title"><h2>Payment kaise hoti hai</h2></div>
<div class="how">
  <div class="how-step"><div class="n">1</div><h3>Class(es) chuno</h3><p>Go Pro par click karo, popup mein woh class select karo jo unlock karni hai.</p></div>
  <div class="how-step"><div class="n">2</div><h3>JazzCash / Easypaisa</h3><p>Popup mein diye gaye number par payment bhejo aur screenshot upload karo.</p></div>
  <div class="how-step"><div class="n">3</div><h3>Activation</h3><p>Admin payment verify karke class activate kar dega — phir saray tests khul jayenge.</p></div>
</div>

<div class="section-title"><h2>Aksar sawal</h2></div>
<div class="faq">
  <details><summary>Refund mil sakta hai?</summary><p>7 din ke andar agar koi Pro test download na kiya ho to full refund. Tafseel <a href="policy.php?page=refund">Refund Policy</a> mein hai.</p></details>
  <details><summary>Ek se zyada class ek saath le sakte hain?</summary><p>Ji, bundle sasta parta hai: 2 classes Rs <?= e(number_format($prices[2])) ?>, 4 classes Rs <?= e(number_format($prices[4])) ?>.</p></details>
  <details><summary>Pro kab tak valid hai?</summary><p>Is offer ki validity <?= e($validUntil) ?> tak hai.</p></details>
</div>

<div class="plans-toast" id="plans-toast" role="status" aria-live="polite" hidden></div>

<?php if ($showModal): ?>
<!-- Go Pro popup: login user ka form asal checkout.php ko hi submit hota hai (wahi validation/approval flow).
     Guest ko sirf step 1 (classes + offer) milta hai; payment steps login ke baad. -->
<div class="modal-backdrop" id="pro-modal" hidden>
  <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="pro-modal-title">
    <button type="button" class="modal-close" id="pro-modal-close" aria-label="Band karo">&times;</button>
    <p class="modal-eyebrow"><span aria-hidden="true">&#9733;</span> Go Pro<?= $earlyEndsTs ? ' &middot; Early bird offer' : '' ?></p>
    <h2 id="pro-modal-title">Apni classes chuno</h2>
    <p class="modal-subtitle" id="pro-modal-subtitle">Zyada classes add karo, zyada bachat karo.<?php if ($validUntilRaw !== ''): ?> Pro <?= e($validUntilRaw) ?> tak open hai.<?php endif; ?></p>
    <div class="modal-progress" role="progressbar" aria-label="Checkout progress" aria-valuemin="1" aria-valuemax="4" aria-valuenow="1" id="modal-progress">
      <span data-seg="1" class="on"></span><span data-seg="2"></span><span data-seg="3"></span><span data-seg="4"></span>
    </div>
    <?php if ($user): ?>
    <form method="post" action="checkout.php" enctype="multipart/form-data" id="pro-form">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="submit_payment">
    <?php else: ?>
    <div id="pro-form" class="pro-form-guest">
    <?php endif; ?>

      <section data-step="1">
        <?php if ($save1 > 0): ?>
        <div class="offer-price">
          <div class="op-main">
            <small class="op-label">Regular price</small>
            <s class="op-regular">Rs <?= e(number_format($regular[1])) ?></s>
            <small class="op-label op-early"><?= $earlyEndsTs ? 'Early bird price' : 'Abhi ki price' ?></small>
            <div class="op-now"><b>Rs <?= e(number_format($prices[1])) ?></b><span>/ class</span></div>
          </div>
          <div class="offer-stamp" role="img" aria-label="<?= $savePct ?>% off"><b><?= $savePct ?>%</b><span>OFF</span></div>
        </div>
        <p class="offer-save-pill">&#10003; 1 class par Rs <?= e(number_format($save1)) ?> bachat<?= $save4 > $save1 ? ' — 4 classes par Rs ' . e(number_format($save4)) : '' ?></p>
        <?php endif; ?>
        <div class="class-rows">
          <?php foreach ($classes as $i => $c): $cid = (int)$c['id']; $short = $shortLabels[$i] ?? $c['label']; ?>
          <label class="class-row<?= $owned[$cid] ? ' owned' : '' ?>" data-short="<?= e($short) ?>">
            <input type="checkbox" name="class_ids[]" value="<?= $cid ?>" <?= $owned[$cid] ? 'disabled' : '' ?>>
            <span class="class-row-text"><b><?= e($short) ?></b><small>Har subject ke saray tests</small></span>
            <?php if ($owned[$cid]): ?><span class="inc-pill owned-pill">Pro active</span><?php else: ?><span class="inc-pill" data-inc-pill></span><?php endif; ?>
          </label>
          <?php endforeach; ?>
        </div>
        <div class="upsell-banner" id="upsell-banner" hidden>
          <span class="upsell-star" aria-hidden="true">&#9733;</span>
          <span class="upsell-text"><b id="upsell-title"></b><small id="upsell-sub"></small></span>
          <button type="button" class="upsell-btn" id="upsell-add"></button>
        </div>
        <p class="saving-label">&#9733; ZYADA CLASSES, ZYADA BACHAT</p>
        <div class="modal-bundles" role="group" aria-label="Bundle chuno">
          <?php for ($n = 1; $n <= 4; $n++): ?>
          <button type="button" class="modal-bundle-tile<?= $n === 4 ? ' best' : '' ?>" data-count="<?= $n ?>">
            <?php if ($n === 4): ?><span class="modal-best-badge">Best value</span><?php endif; ?>
            <span class="mb-n"><?= $n === 4 ? 'All 4 classes' : $n . ' class' . ($n > 1 ? 'es' : '') ?></span>
            <b>Rs <?= e(number_format($prices[$n])) ?></b>
            <small><?= $n === 1 ? 'per class' : 'Rs ' . e(number_format((int)round($prices[$n] / $n))) . ' each' ?></small>
          </button>
          <?php endfor; ?>
        </div>
        <?php $renderCountdown('modal'); ?>
        <div class="mint-strip" id="mint-strip"></div>
        <p class="modal-error" id="modal-error-1" role="alert" hidden></p>
        <div class="modal-footer-bar"><span id="footer-classes">Koi class select nahi hui</span><b id="footer-total">Rs 0</b></div>
        <?php if ($user): ?>
        <button type="button" class="btn modal-continue" id="to-step-2">Continue</button>
        <?php else: ?>
        <button type="button" class="btn modal-continue" id="guest-continue">Free account banao aur Go Pro</button>
        <p class="modal-guest-note">Account pehle se hai? <a href="login.php?next=<?= e(urlencode($nextUrl)) ?>" id="guest-login">Login karo</a> &middot; Chuni hui classes account ke baad bhi select milengi.</p>
        <?php endif; ?>
      </section>
      <?php if ($user): ?>

      <section data-step="2" hidden>
        <button type="button" class="modal-back-link" data-back="1">&lsaquo; Classes badlo</button>
        <div class="method-rows">
          <?php foreach ($payMethods as $key => $m): ?>
          <button type="button" class="method-row" data-method="<?= e($key) ?>" data-number="<?= e($m['number']) ?>" data-label="<?= e($m['label']) ?>" data-title="<?= e($m['title']) ?>" data-initials="<?= e($m['initials']) ?>" data-color="<?= e($m['color']) ?>">
            <span class="method-tile" style="background:<?= e($m['color']) ?>"><?= e($m['initials']) ?></span>
            <span class="method-text"><b><?= e($m['label']) ?></b><small>Hamare account mein payment bhejo</small></span>
            <span class="method-chev" aria-hidden="true">&rsaquo;</span>
          </button>
          <?php endforeach; ?>
        </div>
        <p class="plan-foot">Payment ke baad transaction ID aur screenshot agle step mein lagana hai. Admin verify karke Pro activate karega.</p>
      </section>

      <section data-step="3" hidden>
        <div class="pay-icon-wrap"><span class="method-tile pay-icon" id="pay-icon">EP</span></div>
        <button type="button" class="modal-back-link" data-back="2">&lsaquo; Payment method badlo</button>
        <div class="pay-card">
          <div class="pay-row"><small>AMOUNT</small><b id="pay-amount">Rs 0</b></div>
          <div class="pay-row"><small>PRO FOR</small><b id="pay-classes">—</b></div>
          <div class="pay-row pay-row-num">
            <span><small id="wallet-label">ACCOUNT NUMBER</small><b id="wallet-number"><?= e($wallet) ?></b></span>
            <button type="button" class="btn small ghost" id="wallet-copy">Copy</button>
          </div>
          <div class="pay-row" id="wallet-title-row" hidden><small>ACCOUNT TITLE</small><b id="wallet-title"></b></div>
        </div>
        <input type="hidden" name="method" id="modal-method" value="">
        <div class="urdu-steps" dir="rtl" lang="ur">
          <ol>
            <li>اپنی <span id="ur-method">payment</span> ایپ کھولیں اور اوپر دیے گئے نمبر پر <b id="ur-amount">Rs 0</b> بھیجیں۔</li>
            <li>رقم بھیجنے سے پہلے اکاؤنٹ کا نام <b id="ur-title">ضرور ملا لیں</b> تاکہ رقم غلط جگہ نہ جائے۔</li>
            <li>ادائیگی کے بعد اسکرین شاٹ لیں جس میں رقم، تاریخ اور ٹرانزیکشن آئی ڈی صاف نظر آئے۔</li>
            <li>نیچے دیے گئے بٹن سے وہ اسکرین شاٹ اپ لوڈ کریں اور ٹرانزیکشن آئی ڈی لکھیں۔</li>
            <li>تصدیق کے بعد آپ کی منتخب کلاسز کا Pro فعال کر دیا جائے گا۔</li>
          </ol>
        </div>
        <?php if ($couponReady): ?>
        <label for="modal-coupon">Coupon code (optional)</label>
        <div class="coupon-row">
          <input id="modal-coupon" name="coupon_code" maxlength="40" placeholder="Maslan DEMO20" autocomplete="off" style="text-transform:uppercase">
          <button type="button" class="btn small ghost" id="coupon-apply">Coupon lagao</button>
          <button type="button" class="btn small ghost" id="coupon-remove" hidden>Hatao</button>
        </div>
        <p class="modal-coupon-msg" id="coupon-msg" role="status" aria-live="polite"></p>
        <?php else: ?>
        <input type="hidden" name="coupon_code" value="">
        <?php endif; ?>
        <label for="modal-txn">Transaction ID</label>
        <input id="modal-txn" name="transaction_id" maxlength="120" autocomplete="off">
        <input id="modal-shot" type="file" name="screenshot" accept="image/jpeg,image/png,image/webp" hidden>
        <div class="shot-preview" id="shot-preview" hidden>
          <img id="shot-img" alt="Payment screenshot preview">
          <span id="shot-name"></span>
        </div>
        <p class="modal-error" id="modal-error-3" role="alert" hidden></p>
        <button type="button" class="btn modal-continue" id="shot-btn">&#8682; Upload screenshot</button>
        <button type="submit" class="btn modal-continue" id="pro-submit" disabled>Payment submit karo</button>
        <p class="plan-foot">Screenshot JPG/PNG/WebP, max 2 MB. Submit ke baad payment pending ho jayegi, admin verify karke class activate karega. Seedha page chahiye to <a href="checkout.php">checkout page</a> bhi maujood hai.</p>
      </section>
    </form>
    <?php else: ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<script>
(function () {
  var prices = <?= json_encode($prices) ?>;
  var regular = <?= json_encode($regular) ?>;
  var validUntil = <?= json_encode($validUntilRaw) ?>;
  var fmt = function (n) { return 'Rs ' + Math.round(n).toLocaleString('en-US'); };

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Countdown (sirf jab server ne asal early_bird_ends_at di ho). Khatam ho jaye to chhup jata hai.
  var cds = Array.prototype.slice.call(document.querySelectorAll('.offer-cd[data-ends]'));
  if (cds.length) {
    var WEEK = 7 * 86400 * 1000;
    var pad = function (n) { return (n < 10 ? '0' : '') + n; };
    var tick = function () {
      if (!cds[0].isConnected) return; // bina refresh doosre page par chale gaye: loop band
      var now = Date.now(), live = false;
      cds.forEach(function (cd) {
        var diff = parseInt(cd.getAttribute('data-ends'), 10) * 1000 - now;
        if (diff <= 0) { cd.hidden = true; return; }
        live = true;
        var s = Math.floor(diff / 1000);
        var vals = { d: Math.floor(s / 86400), h: Math.floor(s % 86400 / 3600), m: Math.floor(s % 3600 / 60), s: s % 60 };
        cd.querySelectorAll('[data-cd]').forEach(function (el) {
          var v = pad(vals[el.getAttribute('data-cd')]);
          if (el.textContent === v) return;
          el.textContent = v;
          if (!reduceMotion && el.animate && el.offsetParent !== null) {
            el.animate([{ transform: 'translateY(-35%)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 280, easing: 'cubic-bezier(.16,1,.3,1)' });
          }
        });
        var bar = cd.querySelector('[data-cd-bar]');
        if (bar) bar.style.width = Math.max(2, Math.min(100, diff / WEEK * 100)) + '%';
        var label = cd.querySelector('[data-cd-label]');
        var lastDay = diff < 86400000;
        if (label) label.textContent = lastDay ? 'Offer ka aakhri din' : vals.d + ' din baqi';
        var tag = cd.querySelector('.offer-tag');
        if (tag) tag.classList.toggle('last-day', lastDay);
      });
      if (live) setTimeout(tick, 1000 - (Date.now() % 1000) + 5);
    };
    tick();
  }

  var toast = document.getElementById('plans-toast');
  var showToast = function (msg) {
    if (!toast) return;
    toast.textContent = msg;
    toast.hidden = false;
    setTimeout(function () { toast.hidden = true; }, 3500);
  };

  var modal = document.getElementById('pro-modal');
  var tiles = document.querySelectorAll('.bundle-tile');
  if (!modal) {
    tiles.forEach(function (t) {
      t.addEventListener('click', function () { showToast('Ye classes pehle se Pro hain.'); });
    });
    return;
  }
  var isGuest = <?= $user ? 'false' : 'true' ?>;

  var form = document.getElementById('pro-form');
  var boxes = Array.prototype.slice.call(form.querySelectorAll('input[name="class_ids[]"]'));
  var couponInput = document.getElementById('modal-coupon');
  var couponMsg = document.getElementById('coupon-msg');
  var couponState = null; // {code, original, discount, final}
  var lastFocus = null;

  var selected = function () { return boxes.filter(function (b) { return b.checked && !b.disabled; }); };
  var basePrice = function () { var n = selected().length; return n ? (prices[n] || 0) : 0; };
  var payable = function () { return couponState ? couponState.final : basePrice(); };

  var summaryHtml = function () {
    var n = selected().length;
    if (!n) return 'Abhi koi class select nahi hui.';
    var html = n + ' class' + (n > 1 ? 'es' : '') + ' &middot; ' + fmt(basePrice())
      + ' (' + fmt(basePrice() / n) + ' / class)';
    if (couponState) {
      html += '<br>Coupon <b>' + couponState.code + '</b>: &minus; ' + fmt(couponState.discount)
        + '<br><b>Payable: ' + fmt(couponState.final) + '</b>';
    }
    return html;
  };
  var refresh = function () {
    ['modal-summary-1', 'modal-summary-2', 'modal-summary-3'].forEach(function (id) {
      var el = document.getElementById(id);
      if (el) el.innerHTML = summaryHtml();
    });
    var pay = document.getElementById('pay-amount');
    if (pay) pay.textContent = fmt(payable());
    var urAmt = document.getElementById('ur-amount');
    if (urAmt) urAmt.textContent = fmt(payable());
    var pc = document.getElementById('pay-classes');
    if (pc) pc.textContent = selected().map(function (b) { return b.closest('.class-row').getAttribute('data-short'); }).join(', ') || '—';
    tiles.forEach(function (t) {
      t.classList.toggle('selected', parseInt(t.getAttribute('data-bundle'), 10) === selected().length && selected().length > 0);
    });
    refreshStep1();
  };
  var freeBoxes = function () { return boxes.filter(function (b) { return !b.disabled; }); };
  var refreshStep1 = function () {
    var n = selected().length, free = freeBoxes().length;
    var inc = n === 0 ? (prices[1] || 0) : (n < 4 ? (prices[n + 1] || 0) - (prices[n] || 0) : 0);
    boxes.forEach(function (b) {
      var row = b.closest('.class-row'); if (!row) return;
      var pill = row.querySelector('[data-inc-pill]');
      if (pill) {
        pill.hidden = b.checked || n >= free;
        pill.textContent = '+ ' + fmt(inc);
      }
    });
    // Upsell: agli unselected class
    var banner = document.getElementById('upsell-banner');
    var next = boxes.filter(function (b) { return !b.disabled && !b.checked; })[0];
    if (banner && next && n >= 1 && n < free) {
      var short = next.closest('.class-row').getAttribute('data-short');
      var saving = (n + 1) * (prices[1] || 0) - (prices[n + 1] || 0);
      document.getElementById('upsell-title').textContent = 'Ek aur class sirf ' + fmt(inc) + ' mein add karo';
      document.getElementById('upsell-sub').textContent = (saving > 0 ? 'Kul bachat ' + fmt(saving) + ' — ' : '') + (n + 1) + ' classes sirf ' + fmt(prices[n + 1]) + ' mein.';
      var addBtn = document.getElementById('upsell-add');
      addBtn.textContent = '+ ' + short;
      addBtn.onclick = function () { next.checked = true; next.dispatchEvent(new Event('change')); };
      banner.hidden = false;
    } else if (banner) banner.hidden = true;
    // Modal bundle tiles
    document.querySelectorAll('.modal-bundle-tile').forEach(function (t) {
      var c = parseInt(t.getAttribute('data-count'), 10);
      t.classList.toggle('selected', c === n && n > 0);
      t.disabled = c > free;
    });
    // Mint summary strip
    var mint = document.getElementById('mint-strip');
    if (mint) {
      if (!n) mint.innerHTML = '<div class="mint-cell"><small>You pay</small><b>Rs 0</b></div>';
      else if (regular[n] > prices[n]) {
        var save = regular[n] - prices[n];
        var pct = Math.round(save / regular[n] * 100);
        mint.innerHTML = '<div class="mint-cell"><small>Regular price</small><s>' + fmt(regular[n]) + '</s></div>'
          + '<div class="mint-cell"><small>You pay</small><b>' + fmt(prices[n]) + '</b></div>'
          + '<div class="mint-cell"><small>You save</small><b class="mint-save">' + fmt(save) + '</b><span class="off-pill">' + pct + '% off</span></div>';
      } else {
        mint.innerHTML = '<div class="mint-cell"><small>You pay</small><b>' + fmt(prices[n]) + '</b></div>'
          + '<div class="mint-cell"><small>Per class</small><b>' + fmt(prices[n] / n) + '</b></div>';
      }
    }
    // Footer bar
    var names = selected().map(function (b) { return b.closest('.class-row').getAttribute('data-short'); });
    var fc = document.getElementById('footer-classes');
    if (fc) fc.textContent = n ? n + ' class' + (n > 1 ? 'es' : '') + ': ' + names.join(', ') : 'Koi class select nahi hui';
    var ft = document.getElementById('footer-total');
    if (ft) ft.textContent = fmt(basePrice());
    var gl = document.getElementById('guest-login');
    if (gl) gl.href = 'login.php?next=' + encodeURIComponent(guestNext());
  };
  // Guest ki chuni classes register/login ke baad wapas isi popup mein select milti hain.
  var guestNext = function () {
    var ids = selected().map(function (b) { return b.value; });
    return 'plans.php?go=pro' + (ids.length > 1 ? '&classes=' + ids.join(',') : (ids.length ? '&class_id=' + ids[0] : ''));
  };
  var clearCoupon = function (msg) {
    couponState = null;
    var rm = document.getElementById('coupon-remove');
    if (rm) rm.hidden = true;
    if (couponMsg) { couponMsg.textContent = msg || ''; couponMsg.className = 'modal-coupon-msg'; }
    refresh();
  };
  boxes.forEach(function (b) {
    b.addEventListener('change', function () {
      if (couponState) clearCoupon('Classes badal gayin — coupon dobara lagao.');
      else refresh();
    });
  });

  var showStep = function (n) {
    form.querySelectorAll('[data-step]').forEach(function (sec) {
      sec.hidden = parseInt(sec.getAttribute('data-step'), 10) !== n;
    });
    modal.querySelectorAll('[data-seg]').forEach(function (seg) {
      seg.classList.toggle('on', parseInt(seg.getAttribute('data-seg'), 10) <= n);
    });
    var prog = document.getElementById('modal-progress');
    if (prog) prog.setAttribute('aria-valuenow', String(n));
    var titles = { 1: 'Apni classes chuno', 2: 'Payment ka tareeqa chuno', 3: 'Payment mukammal karo' };
    var selMethod = form.querySelector('.method-row.selected');
    if (n === 3 && selMethod) titles[3] = selMethod.getAttribute('data-label') + ' se payment karo';
    document.getElementById('pro-modal-title').textContent = titles[n] || 'Go Pro';
    var sub = document.getElementById('pro-modal-subtitle');
    if (sub) {
      if (n === 1) sub.innerHTML = 'Zyada classes add karo, zyada bachat karo.' + (validUntil ? ' Pro ' + validUntil + ' tak open hai.' : '');
      else if (n === 2) sub.textContent = fmt(payable()) + ' — ' + selected().length + ' class' + (selected().length > 1 ? 'es' : '') + (validUntil ? ' — Pro ' + validUntil + ' tak' : '');
      else sub.textContent = 'Amount bhejo, phir screenshot upload karo.';
    }
    refresh();
    var first = form.querySelector('[data-step="' + n + '"] input:not([type="hidden"]):not([disabled]), [data-step="' + n + '"] select, [data-step="' + n + '"] button');
    if (first) first.focus();
  };
  var closeTimer = null;
  var openModal = function (preselect, preselectIds) {
    openedOnce = true;
    lastFocus = document.activeElement;
    if (closeTimer) { clearTimeout(closeTimer); closeTimer = null; }
    modal.classList.remove('is-closing');
    if (preselectIds && preselectIds.length) {
      boxes.forEach(function (b) { b.checked = preselectIds.indexOf(parseInt(b.value, 10)) !== -1 && !b.disabled; });
      if (couponState) clearCoupon('');
    } else if (preselect) {
      var free = boxes.filter(function (b) { return !b.disabled; });
      boxes.forEach(function (b) { b.checked = false; });
      free.slice(0, preselect).forEach(function (b) { b.checked = true; });
      if (couponState) clearCoupon('');
    }
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    showStep(1);
    document.getElementById('pro-modal-close').focus();
  };
  var closeModal = function () {
    if (modal.hidden || closeTimer) return;
    var finish = function () {
      closeTimer = null;
      modal.hidden = true;
      modal.classList.remove('is-closing');
      document.body.style.overflow = '';
      if (lastFocus && lastFocus.focus) lastFocus.focus();
    };
    if (reduceMotion) { finish(); return; }
    modal.classList.add('is-closing');
    closeTimer = setTimeout(finish, 170);
  };

  var goBtn = document.getElementById('go-pro-btn') || document.getElementById('go-pro-guest');
  var preFree = <?= json_encode($preFree) ?>, openedOnce = false;
  if (goBtn) goBtn.addEventListener('click', function (ev) { ev.preventDefault(); openModal(0, openedOnce ? null : preFree); });
  tiles.forEach(function (t) {
    t.addEventListener('click', function () { openModal(parseInt(t.getAttribute('data-bundle'), 10)); });
  });
  document.querySelectorAll('.modal-bundle-tile').forEach(function (t) {
    t.addEventListener('click', function () {
      var c = parseInt(t.getAttribute('data-count'), 10);
      boxes.forEach(function (b) { b.checked = false; });
      freeBoxes().slice(0, c).forEach(function (b) { b.checked = true; });
      if (couponState) clearCoupon('Classes badal gayin — coupon dobara lagao.');
      else refresh();
    });
  });
  // Payment method rows: select karke payment details step par jao
  document.querySelectorAll('.method-row').forEach(function (row) {
    row.addEventListener('click', function () {
      document.getElementById('modal-method').value = row.getAttribute('data-method');
      document.getElementById('wallet-number').textContent = row.getAttribute('data-number');
      document.getElementById('wallet-label').textContent = 'ACCOUNT NUMBER — ' + row.getAttribute('data-label');
      var icon = document.getElementById('pay-icon');
      if (icon) { icon.textContent = row.getAttribute('data-initials'); icon.style.background = row.getAttribute('data-color'); }
      var title = row.getAttribute('data-title') || '';
      document.getElementById('wallet-title').textContent = title;
      document.getElementById('wallet-title-row').hidden = !title;
      document.getElementById('ur-method').textContent = row.getAttribute('data-label');
      document.getElementById('ur-title').textContent = title || 'ضرور ملا لیں';
      document.querySelectorAll('.method-row').forEach(function (r) { r.classList.toggle('selected', r === row); });
      showStep(3);
    });
  });
  document.getElementById('pro-modal-close').addEventListener('click', closeModal);
  modal.querySelectorAll('[data-close]').forEach(function (b) { b.addEventListener('click', closeModal); });
  modal.addEventListener('click', function (ev) { if (ev.target === modal) closeModal(); });
  document.addEventListener('keydown', function (ev) {
    if (modal.hidden) return;
    if (ev.key === 'Escape') closeModal();
    if (ev.key === 'Tab') {
      var focusables = Array.prototype.slice.call(
        modal.querySelectorAll('button, input, select, a[href]')
      ).filter(function (el) { return !el.disabled && el.offsetParent !== null; });
      if (!focusables.length) return;
      var firstEl = focusables[0], lastEl = focusables[focusables.length - 1];
      if (ev.shiftKey && document.activeElement === firstEl) { ev.preventDefault(); lastEl.focus(); }
      else if (!ev.shiftKey && document.activeElement === lastEl) { ev.preventDefault(); firstEl.focus(); }
    }
  });

  var err1 = document.getElementById('modal-error-1');
  var needOne = function () {
    if (selected().length) { err1.hidden = true; return true; }
    err1.textContent = 'Kam se kam 1 class select karo.';
    err1.hidden = false;
    return false;
  };
  var toStep2 = document.getElementById('to-step-2');
  if (toStep2) toStep2.addEventListener('click', function () { if (needOne()) showStep(2); });
  var guestBtn = document.getElementById('guest-continue');
  if (guestBtn) guestBtn.addEventListener('click', function () {
    if (!needOne()) return;
    guestBtn.disabled = true;
    guestBtn.textContent = 'Account page khul raha hai...';
    window.location.href = 'register.php?next=' + encodeURIComponent(guestNext());
  });
  modal.querySelectorAll('[data-back]').forEach(function (b) {
    b.addEventListener('click', function () { showStep(parseInt(b.getAttribute('data-back'), 10)); });
  });

  var applyBtn = document.getElementById('coupon-apply');
  if (applyBtn) {
    applyBtn.addEventListener('click', function () {
      var code = (couponInput.value || '').trim().toUpperCase();
      if (!code) { clearCoupon('Coupon code likho, ya skip karke payment par jao.'); return; }
      applyBtn.disabled = true;
      couponMsg.textContent = 'Coupon check ho raha hai...';
      couponMsg.className = 'modal-coupon-msg';
      var data = new FormData();
      data.append('csrf', form.querySelector('input[name="csrf"]').value);
      data.append('coupon_code', code);
      data.append('class_count', String(selected().length));
      fetch('coupon-check.php', { method: 'POST', body: data, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          applyBtn.disabled = false;
          if (res && res.ok) {
            couponState = { code: res.code, original: res.original, discount: res.discount, final: res.final };
            couponInput.value = res.code;
            document.getElementById('coupon-remove').hidden = false;
            couponMsg.textContent = res.message + ' Ab sirf ' + fmt(res.final) + ' bhejna hai.';
            couponMsg.className = 'modal-coupon-msg ok';
            refresh();
          } else {
            clearCoupon((res && res.message) || 'Coupon check nahi ho saka.');
            couponMsg.className = 'modal-coupon-msg err';
          }
        })
        .catch(function () {
          applyBtn.disabled = false;
          clearCoupon('Coupon check nahi ho saka. Dobara try karo ya baghair coupon payment karo.');
          couponMsg.className = 'modal-coupon-msg err';
        });
    });
    document.getElementById('coupon-remove').addEventListener('click', function () {
      couponInput.value = '';
      clearCoupon('Coupon hata diya gaya.');
    });
    couponInput.addEventListener('input', function () {
      if (couponState && couponInput.value.trim().toUpperCase() !== couponState.code) {
        clearCoupon('Coupon code badal gaya — dobara "Coupon lagao" dabao.');
      }
    });
  }

  var copyBtn = document.getElementById('wallet-copy');
  if (copyBtn) {
    copyBtn.addEventListener('click', function () {
      var num = document.getElementById('wallet-number').textContent.trim();
      var done = function () { copyBtn.textContent = 'Copy ho gaya'; setTimeout(function () { copyBtn.textContent = 'Copy'; }, 2000); };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(num).then(done).catch(function () { showToast(num); });
      } else { showToast(num); }
    });
  }

  var shotInput = document.getElementById('modal-shot');
  var shotBtn = document.getElementById('shot-btn');
  if (shotBtn && shotInput) {
    shotBtn.addEventListener('click', function () { shotInput.click(); });
    shotInput.addEventListener('change', function () {
      var f = shotInput.files && shotInput.files[0];
      var prev = document.getElementById('shot-preview');
      var submit = document.getElementById('pro-submit');
      if (!f) { prev.hidden = true; submit.disabled = true; return; }
      document.getElementById('shot-name').textContent = f.name;
      var img = document.getElementById('shot-img');
      if (window.URL && URL.createObjectURL) img.src = URL.createObjectURL(f);
      prev.hidden = false;
      shotBtn.innerHTML = '&#8682; Screenshot badlo';
      submit.disabled = false;
    });
  }

  if (!isGuest) form.addEventListener('submit', function (ev) {
    var err3 = document.getElementById('modal-error-3');
    var txn = document.getElementById('modal-txn').value.trim();
    var shot = document.getElementById('modal-shot');
    var problem = '';
    if (!selected().length) problem = 'Kam se kam 1 class select karo.';
    else if (!document.getElementById('modal-method').value) problem = 'Payment method select karo.';
    else if (!txn) problem = 'Transaction ID likho.';
    else if (!shot.files || !shot.files.length) problem = 'Payment screenshot lagao.';
    else if (shot.files[0].size > 2097152) problem = 'Screenshot bohat bara hai (max 2 MB).';
    if (problem) {
      ev.preventDefault();
      err3.textContent = problem;
      err3.hidden = false;
      return;
    }
    err3.hidden = true;
    var submit = document.getElementById('pro-submit');
    submit.disabled = true;
    submit.textContent = 'Submit ho raha hai...';
  });

  refresh();
  // Deep link auto-open: class pehle se select, price/tiles refresh() se update.
  <?php if ($goPro && $showModal): ?>
  <?php if ($preOwned): ?>
  showToast('Ye class pehle se Pro hai.');
  <?php else: ?>
  openModal(0, <?= json_encode($preFree) ?>);
  <?php endif; ?>
  <?php endif; ?>
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
