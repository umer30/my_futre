<?php $base = $base ?? ''; $isAdminArea = ($base === '../'); ?>
</main><?php if ($isAdminArea): ?></div></div><script src="<?= e($base) ?>assets/js/admin-ajax.js" defer></script></body></html><?php return; endif; ?>
<footer class="foot no-print">
  <div class="foot-inner">
    <div>
      <a class="foot-plaque" href="<?= e($base) ?>index.php"><span class="brand-mark">PS</span>PaperSetter.pk</a>
      <p>Punjab Board classes 9, 10, 1st Year aur 2nd Year ke liye ready tests, MCQ bank aur paper generator — apne institute ke naam aur logo ke saath print karein.</p>
      <div class="foot-pills">
        <a href="<?= e($base) ?>policy.php?page=contact">Contact</a>
        <a href="<?= e($base) ?>policy.php?page=privacy">Privacy</a>
        <a href="<?= e($base) ?>policy.php?page=terms">Terms</a>
        <a href="<?= e($base) ?>policy.php?page=refund">Refund</a>
        <a href="<?= e($base) ?>support.php">Support</a>
      </div>
      <p class="fine">4 classes · 39 subjects · 481 chapters · 4,850+ MCQs · English / Urdu / Dual medium · A4 print-ready</p>
    </div>
    <div>
      <h2 class="foot-h">Quick links</h2>
      <nav class="foot-links" aria-label="Footer">
        <a href="<?= e($base) ?>schedule.php">Test Schedule</a>
        <a href="<?= e($base) ?>e-sheet.php">E-Sheet</a>
        <a href="<?= e($base) ?>ready-tests.php">Ready Tests</a>
        <a href="<?= e($base) ?>mcq-bank.php">MCQ Bank</a>
        <a href="<?= e($base) ?>plans.php">Pricing</a>
        <a href="<?= e($base) ?>institute.php">Institute Plan</a>
        <a href="<?= e($base) ?>bundles.php">Complete Files</a>
        <a href="<?= e($base) ?>past-papers.php">Past Papers</a>
        <a href="<?= e($base) ?>pairing-scheme.php">Pairing Scheme</a>
        <a href="<?= e($base) ?>smart-syllabus.php">Smart Syllabus 2027</a>
        <a href="<?= e($base) ?>model-papers.php">Model Papers 2027</a>
        <a href="<?= e($base) ?>passing-tips.php">Passing Tips 2027</a>
        <a href="<?= e($base) ?>referral.php">Referral — commission kamao</a>
        <?php if (function_exists('current_user') && current_user()): ?>
        <a href="<?= e($base) ?>dashboard.php">Dashboard</a>
        <a href="<?= e($base) ?>support.php">Support</a>
        <?php else: ?>
        <a href="<?= e($base) ?>login.php">Log in</a>
        <a href="<?= e($base) ?>register.php">Sign up</a>
        <?php endif; ?>
      </nav>
    </div>
  </div>
  <div class="foot-bottom">
    <span>&copy; <?= date('Y') ?> PaperSetter.pk. Saray rights mehfooz hain.</span>
    <span><a href="<?= e($base) ?>policy.php?page=privacy">Privacy</a><a href="<?= e($base) ?>policy.php?page=terms">Terms</a></span>
  </div>
</footer>
<?php
$fsUnread = 0;
if (function_exists('current_user') && function_exists('support_unread_count')) {
    $fsUser = current_user();
    if ($fsUser) $fsUnread = support_unread_count($fsUser);
}
?>
<?php
// Phone bottom tab bar (IP-6.1). Active tab server tay karta hai; nav.js bina refresh par ise naye page se badalta hai.
$tbPage = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
$tbUser = function_exists('current_user') ? current_user() : null;
$tbActive = $tbPage === 'index.php' ? 'home'
    : (in_array($tbPage, ['class.php', 'subject.php', 'ready-tests.php', 'ready-test.php', 'syllabus.php', 'mcq-bank.php', 'bundles.php'], true) ? 'classes'
    : ($tbPage === 'make-test.php' ? 'make'
    : (in_array($tbPage, ['dashboard.php', 'login.php', 'register.php'], true) ? 'account' : '')));
$tbItems = [
    'home' => ['index.php', 'Home', '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20h5v-6h4v6h5V9.5"/>'],
    'classes' => ['index.php#choose-class', 'Classes', '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>'],
    'make' => ['make-test.php', 'Apna test', '<path d="M14 3H6.5A1.5 1.5 0 0 0 5 4.5v15A1.5 1.5 0 0 0 6.5 21h11a1.5 1.5 0 0 0 1.5-1.5V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/>'],
    'account' => $tbUser
        ? ['dashboard.php', 'Dashboard', '<circle cx="12" cy="8" r="4"/><path d="M4 21c.8-4 4-6 8-6s7.2 2 8 6"/>']
        : ['login.php', 'Log in', '<circle cx="12" cy="8" r="4"/><path d="M4 21c.8-4 4-6 8-6s7.2 2 8 6"/>'],
];
?>
<div class="tabbar-spacer no-print" aria-hidden="true"></div>
<nav class="tabbar no-print" id="tabbar" aria-label="App navigation">
<?php foreach ($tbItems as $tbKey => $tb): ?>
  <a href="<?= e($base . $tb[0]) ?>"<?= $tbActive === $tbKey ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><?= $tb[2] ?></svg><span><?= e($tb[1]) ?></span></a>
<?php endforeach; ?>
</nav>
<?php $scPanel = !$tbUser || ($tbUser['role'] ?? '') !== 'admin'; // admin ki apni inbox hai (admin/support.php) ?>
<a class="floating-support no-print" href="<?= e($base) ?>support.php" aria-label="Support chat"<?= $scPanel ? ' aria-haspopup="dialog" aria-controls="sc-backdrop" aria-expanded="false"' : '' ?>>
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h16a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H9l-5 4V5a2 2 0 0 1 2-2zm3 6.5h10v2H7v-2zm0 4h7v2H7v-2z"/></svg>
  <?php if ($fsUnread > 0): ?><span class="fs-badge"><?= $fsUnread ?></span><?php endif; ?>
</a>
<?php if ($scPanel): ?>
<!-- Support chat panel (waqax #14 jaisa): page ke upar khulta hai; JS na ho to button support.php kholta hai -->
<div class="sc-backdrop no-print" id="sc-backdrop" hidden data-guest="<?= $tbUser ? '0' : '1' ?>">
  <section class="sc-panel" role="dialog" aria-modal="true" aria-labelledby="sc-title">
    <header class="sc-head">
      <span class="sc-avatar" aria-hidden="true">PS</span>
      <span class="sc-head-text"><strong id="sc-title">PaperSetter Support</strong><small>Aam tor par kuch ghanton mein jawab</small></span>
      <?php if ($tbUser): ?><a class="sc-all" href="<?= e($base) ?>support.php">Sab baatein</a><?php endif; ?>
      <button type="button" class="sc-close" data-sc-close aria-label="Chat band karein">&times;</button>
    </header>
    <div class="sc-body" id="sc-list">
      <div class="chat-row sc-welcome"><div class="chat-bubble from-admin"><div class="chat-who">Support Team</div><div class="chat-text">Assalam o Alaikum! Payment, Pro activation, paper ya account &mdash; jo bhi sawal ho yahan likhein. Screenshot bhi bhej sakte hain.</div></div></div>
      <?php if (!$tbUser): ?>
      <div class="sc-guest">
        <p>Chat ke liye free account banayein. Sirf 1 minute lagta hai.</p>
        <a class="btn" href="<?= e($base) ?>register.php">Free account banayein</a>
        <a class="btn ghost" href="<?= e($base) ?>login.php">Log in</a>
      </div>
      <?php else: ?>
      <div id="sc-msgs" aria-live="polite"></div>
      <p class="sc-loading" id="sc-loading">Baat-cheet load ho rahi hai&hellip;</p>
      <?php endif; ?>
    </div>
    <?php if ($tbUser): ?>
    <p class="sc-note" id="sc-note" hidden></p>
    <form class="sc-compose" id="sc-form" novalidate>
      <?= csrf_field() ?>
      <div class="sc-chip" id="sc-chip" hidden><span id="sc-chip-name"></span><button type="button" id="sc-chip-x" aria-label="Screenshot hatao">&times;</button></div>
      <div class="sc-row">
        <button type="button" class="sc-icon" id="sc-attach" aria-label="Screenshot / image lagao"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5 12.6 19.9a5 5 0 0 1-7.1-7.1l8.5-8.5a3.3 3.3 0 0 1 4.7 4.7l-8.5 8.5a1.7 1.7 0 0 1-2.4-2.4l7.8-7.8"/></svg></button>
        <button type="button" class="sc-icon sc-cam" id="sc-camera" aria-label="Camera se tasveer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg></button>
        <label class="sr-only" for="sc-input">Message</label>
        <textarea class="sc-input" id="sc-input" rows="1" maxlength="4000" placeholder="Message likhein&hellip;"></textarea>
        <button type="submit" class="sc-send" id="sc-send" aria-label="Bhejein"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12 20 4l-4 16-4-6.5z"/><path d="m12 13.5 8-9.5"/></svg></button>
      </div>
      <input type="file" id="sc-file" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
      <input type="file" id="sc-cam" accept="image/*" capture="environment" hidden>
      <p class="sc-err" id="sc-err" role="alert"></p>
    </form>
    <?php endif; ?>
  </section>
</div>
<?php endif; ?>
<!-- History popup (waqax #18): saved tests isi browser mein (localStorage, aakhri 5) — assets/js/history.js -->
<div class="modal-backdrop hist-pop no-print" id="hist-pop" hidden data-uid="<?= (int)($tbUser['id'] ?? 0) ?>" data-base="<?= e($base) ?>">
  <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="hist-title">
    <button type="button" class="modal-close" data-hist-close aria-label="Band karo">&times;</button>
    <p class="class-pick-eyebrow">History &middot; isi device par</p>
    <h2 id="hist-title">Your saved tests</h2>
    <div class="hist-list" id="hist-list"></div>
    <p class="hist-foot" id="hist-foot"></p>
  </div>
</div>
<div class="pe-toast hist-toast no-print" id="hist-toast" role="status" aria-live="polite" hidden></div>
<!-- PWA -->
<div id="pwa-install" class="pwa-install no-print" hidden>
  <span class="pwa-install-mark">PS</span>
  <span class="pwa-install-text"><strong>PaperSetter app install karein</strong><small id="pwa-install-hint">Home screen se ek tap mein khulegi, offline page bhi milega.</small></span>
  <button id="pwa-install-btn" class="btn small" type="button">Install</button>
  <button id="pwa-install-close" class="pwa-install-close" type="button" aria-label="Band karein">&times;</button>
</div>
<script>
/* form[data-once]: double / automated submit roko. Doosre handlers (validation) ne
   submit roka ho to kuch nahi; Back (bfcache) par button dobara on. */
(function () {
  document.addEventListener('submit', function (ev) {
    var f = ev.target;
    if (!f || !f.matches || !f.matches('form[data-once]') || ev.defaultPrevented) return;
    if (f.getAttribute('data-submitting')) { ev.preventDefault(); return; }
    f.setAttribute('data-submitting', '1');
    setTimeout(function () { f.querySelectorAll('button[type="submit"], button:not([type])').forEach(function (b) { b.disabled = true; }); }, 0);
  });
  window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-submitting]').forEach(function (f) {
      f.removeAttribute('data-submitting');
      f.querySelectorAll('button[disabled]').forEach(function (b) { b.disabled = false; });
    });
  });
})();
</script>
<script src="<?= e($base) ?>assets/js/nav.js" defer></script>
<script src="<?= e($base) ?>assets/js/sheet.js" defer></script>
<?php if ($scPanel): ?><script src="<?= e($base) ?>assets/js/support-chat.js" defer></script>
<?php endif; ?>
<script src="<?= e($base) ?>assets/js/pwa.js" defer></script>
<script src="<?= e($base) ?>assets/js/paper-fit.js" defer></script>
<script src="<?= e($base) ?>assets/js/history.js" defer></script>
<!-- /PWA -->
</body>
</html>
