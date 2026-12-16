<?php
require_once __DIR__ . '/includes/institute.php';
require_once __DIR__ . '/includes/coupon.php';
$base = ''; $pageTitle = 'Pricing';
$user = current_user();
$pdo = db();
$validUntil = setting('pro_valid_until', '31 July 2027');
$wallet = setting('wallet_number', '03XX-XXXXXXX (admin settings mein apna number lagao)');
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
// Countdown sirf tab jab admin ne asal early-bird end date set ki ho aur woh future mein ho.
$earlyEndsTs = 0;
$earlyEndsRaw = trim(setting('early_bird_ends_at', ''));
if ($earlyEndsRaw !== '') {
    $ts = strtotime($earlyEndsRaw);
    if ($ts && $ts > time()) $earlyEndsTs = $ts;
}
$savePct = ($regular[1] > $prices[1] && $regular[1] > 0)
    ? (int)round((($regular[1] - $prices[1]) / $regular[1]) * 100) : 0;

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
    <?php if ($earlyEndsTs): ?>
    <div class="countdown-strip" id="early-countdown" data-ends="<?= $earlyEndsTs ?>">
      <span>&#9200; Early bird price khatam honay mein:</span>
      <b class="cd-val" data-cd="d">--</b><span>din</span>
      <b class="cd-val" data-cd="h">--</b><span>ghantay</span>
      <b class="cd-val" data-cd="m">--</b><span>min</span>
      <b class="cd-val" data-cd="s">--</b><span>sec</span>
    </div>
    <?php endif; ?>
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
      <a class="btn plan-cta-btn" id="go-pro-guest" href="register.php">Go Pro — pehle free account banao</a>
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

<?php if ($user && !$isAdmin && !$allOwned): ?>
<!-- Go Pro popup: form asal checkout.php ko hi submit hota hai (wahi validation/approval flow) -->
<div class="modal-backdrop" id="pro-modal" hidden>
  <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="pro-modal-title">
    <button type="button" class="modal-close" id="pro-modal-close" aria-label="Band karo">&times;</button>
    <h2 id="pro-modal-title">Go Pro</h2>
    <ol class="modal-steps" aria-label="Steps">
      <li data-step-dot="1" class="active">1. Classes</li>
      <li data-step-dot="2">2. Coupon</li>
      <li data-step-dot="3">3. Payment</li>
    </ol>
    <form method="post" action="checkout.php" enctype="multipart/form-data" id="pro-form">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="submit_payment">

      <section data-step="1">
        <p class="modal-hint">Woh class(es) select karo jo unlock karni hain. Zyada classes = kam per-class price.</p>
        <div class="class-pills">
          <?php foreach ($classes as $c): $cid = (int)$c['id']; ?>
          <label class="class-pill<?= $owned[$cid] ? ' owned' : '' ?>">
            <input type="checkbox" name="class_ids[]" value="<?= $cid ?>" <?= $owned[$cid] ? 'disabled' : '' ?>>
            <span><?= e($c['label']) ?><?= $owned[$cid] ? ' — Pro active' : '' ?></span>
          </label>
          <?php endforeach; ?>
        </div>
        <div class="modal-summary" id="modal-summary-1"></div>
        <p class="modal-error" id="modal-error-1" role="alert" hidden></p>
        <div class="modal-actions">
          <button type="button" class="btn ghost" data-close>Cancel</button>
          <button type="button" class="btn" id="to-step-2">Agay — coupon / payment</button>
        </div>
      </section>

      <section data-step="2" hidden>
        <?php if ($couponReady): ?>
        <p class="modal-hint">Coupon code hai to yahan lagao, warna skip karke payment par jao.</p>
        <label for="modal-coupon">Coupon code (optional)</label>
        <div class="coupon-row">
          <input id="modal-coupon" name="coupon_code" maxlength="40" placeholder="Maslan DEMO20" autocomplete="off" style="text-transform:uppercase">
          <button type="button" class="btn small ghost" id="coupon-apply">Coupon lagao</button>
          <button type="button" class="btn small ghost" id="coupon-remove" hidden>Hatao</button>
        </div>
        <p class="modal-coupon-msg" id="coupon-msg" role="status" aria-live="polite"></p>
        <?php else: ?>
        <p class="modal-hint">Coupon system abhi setup nahi hua — baghair coupon payment kar sakte ho.</p>
        <input type="hidden" name="coupon_code" value="">
        <?php endif; ?>
        <div class="modal-summary" id="modal-summary-2"></div>
        <div class="modal-actions">
          <button type="button" class="btn ghost" data-back="1">Peeche</button>
          <button type="button" class="btn" id="to-step-3">Agay — payment</button>
        </div>
      </section>

      <section data-step="3" hidden>
        <p class="modal-hint">Pehle is number par <b id="pay-amount">Rs 0</b> bhejo, phir transaction ID aur screenshot lagao:</p>
        <div class="wallet-box">
          <div><small>JazzCash / Easypaisa number</small><b id="wallet-number"><?= e($wallet) ?></b></div>
          <button type="button" class="btn small ghost" id="wallet-copy">Copy</button>
        </div>
        <div class="modal-summary" id="modal-summary-3"></div>
        <label for="modal-method">Method</label>
        <select id="modal-method" name="method">
          <option value="jazzcash">JazzCash</option>
          <option value="easypaisa">Easypaisa</option>
        </select>
        <label for="modal-txn">Transaction ID</label>
        <input id="modal-txn" name="transaction_id" maxlength="120" autocomplete="off">
        <label for="modal-shot">Payment screenshot (JPG/PNG/WebP, max 2 MB)</label>
        <input id="modal-shot" type="file" name="screenshot" accept="image/jpeg,image/png,image/webp">
        <p class="modal-error" id="modal-error-3" role="alert" hidden></p>
        <div class="modal-actions">
          <button type="button" class="btn ghost" data-back="2">Peeche</button>
          <button type="submit" class="btn" id="pro-submit">Payment submit karo</button>
        </div>
        <p class="plan-foot">Submit ke baad payment pending ho jayegi. Admin verify karke class activate karega. Seedha page chahiye to <a href="checkout.php">checkout page</a> bhi maujood hai.</p>
      </section>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
(function () {
  var prices = <?= json_encode($prices) ?>;
  var fmt = function (n) { return 'Rs ' + Math.round(n).toLocaleString('en-US'); };

  // Countdown (sirf jab server ne asal end date di ho)
  var cd = document.getElementById('early-countdown');
  if (cd) {
    var ends = parseInt(cd.getAttribute('data-ends'), 10) * 1000;
    var tick = function () {
      var diff = ends - Date.now();
      if (diff <= 0) { cd.hidden = true; return; }
      var s = Math.floor(diff / 1000);
      var vals = { d: Math.floor(s / 86400), h: Math.floor(s % 86400 / 3600), m: Math.floor(s % 3600 / 60), s: s % 60 };
      cd.querySelectorAll('[data-cd]').forEach(function (el) {
        el.textContent = String(vals[el.getAttribute('data-cd')]).padStart(2, '0');
      });
      setTimeout(tick, 1000);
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

  var guest = document.getElementById('go-pro-guest');
  if (guest) {
    guest.addEventListener('click', function (ev) {
      ev.preventDefault();
      showToast('Pehle free account banao, phir Go Pro se class unlock karo.');
      setTimeout(function () { window.location.href = 'register.php'; }, 900);
    });
  }

  var modal = document.getElementById('pro-modal');
  var tiles = document.querySelectorAll('.bundle-tile');
  if (!modal) {
    tiles.forEach(function (t) {
      t.addEventListener('click', function () {
        showToast(<?= $user ? "'Ye classes pehle se Pro hain.'" : "'Pehle free account banao, phir bundle select karo.'" ?>);
        <?php if (!$user): ?>setTimeout(function () { window.location.href = 'register.php'; }, 900);<?php endif; ?>
      });
    });
    return;
  }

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
    tiles.forEach(function (t) {
      t.classList.toggle('selected', parseInt(t.getAttribute('data-bundle'), 10) === selected().length && selected().length > 0);
    });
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
    modal.querySelectorAll('[data-step-dot]').forEach(function (dot) {
      dot.classList.toggle('active', parseInt(dot.getAttribute('data-step-dot'), 10) === n);
    });
    refresh();
    var first = form.querySelector('[data-step="' + n + '"] input:not([type="hidden"]):not([disabled]), [data-step="' + n + '"] select, [data-step="' + n + '"] button');
    if (first) first.focus();
  };
  var openModal = function (preselect) {
    lastFocus = document.activeElement;
    if (preselect) {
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
    modal.hidden = true;
    document.body.style.overflow = '';
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  };

  var goBtn = document.getElementById('go-pro-btn');
  if (goBtn) goBtn.addEventListener('click', function () { openModal(0); });
  tiles.forEach(function (t) {
    t.addEventListener('click', function () { openModal(parseInt(t.getAttribute('data-bundle'), 10)); });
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
  document.getElementById('to-step-2').addEventListener('click', function () {
    if (!selected().length) {
      err1.textContent = 'Kam se kam 1 class select karo.';
      err1.hidden = false;
      return;
    }
    err1.hidden = true;
    showStep(2);
  });
  document.getElementById('to-step-3').addEventListener('click', function () { showStep(3); });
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

  form.addEventListener('submit', function (ev) {
    var err3 = document.getElementById('modal-error-3');
    var txn = document.getElementById('modal-txn').value.trim();
    var shot = document.getElementById('modal-shot');
    var problem = '';
    if (!selected().length) problem = 'Kam se kam 1 class select karo.';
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
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
