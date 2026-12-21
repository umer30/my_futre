<?php
// Set $base = '' on root pages, '../' on admin pages, before including.
require_once __DIR__ . '/support.php';
send_security_headers();
$base = $base ?? '';
$pageTitle = $pageTitle ?? 'PaperSetter.pk';
$user = function_exists('current_user') ? current_user() : null;
$supportUnread = $user ? support_unread_count($user) : 0;
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
// IP-6.10 offline: sirf ye public pages, sirf jab koi login NA ho (aur flash message na ho), sw.js
// ko "X-TS-Offline: public" batate hain; wahi pages phone mein offline ke liye rakhe jate hain.
// Login / Pro / admin / paper pages ka HTML kabhi nahi (header hi nahi jata).
if (!$user && $base === '' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && empty($_SESSION['flash'])
    && in_array($currentPage, ['index.php', 'class.php', 'subject.php', 'ready-tests.php', 'syllabus.php', 'policy.php',
        'schedule.php', 'e-sheet.php', 'bundles.php', 'institute.php', 'make-test.php', 'mcq-bank.php', 'past-papers.php',
        'pairing-scheme.php', 'plans.php', 'test-papers.php', 'smart-syllabus.php', 'model-papers.php', 'passing-tips.php'], true)
    && !headers_sent()) {
    header('X-TS-Offline: public');
}
// Announcement bar: inner pages only. Home, login/register/password aur paper wale
// pages (jahan user kaam kar raha hai) par nahi; admin par bhi nahi.
$isAdminArea = ($base === '../');
// Logged-in header: class popup (Test series / Schedule) + plan pill ke liye classes aur Pro classes ki ginti.
$hdrClasses = []; $hdrPro = 0; $hdrClassCount = 0;
if ($user && !$isAdminArea && function_exists('db') && ($hdrPdo = db())) {
    try { $hdrClasses = $hdrPdo->query('SELECT c.id, c.label, (SELECT COUNT(*) FROM subjects s WHERE s.class_id = c.id) AS subject_count FROM classes c ORDER BY c.sort_order')->fetchAll(); } catch (Throwable $ex) { $hdrClasses = []; }
    $hdrClassCount = count($hdrClasses);
    foreach ($hdrClasses as $hc) { if (has_active_subscription($user, (int)$hc['id'])) $hdrPro++; }
}
// Jis ke paas pehle se saari classes ka Pro hai (class subscriber, institute owner/teacher, admin) us ko "Go Pro" offer nahi.
$hdrAllPro = $user && $hdrClassCount > 0 && $hdrPro >= $hdrClassCount;
$showAnnounce = (!$hdrAllPro && $base === '' && !in_array($currentPage, ['index.php', 'ready-test.php', 'make-test.php', 'mcq-bank.php', 'past-paper-view.php', 'test-paper.php', 'login.php', 'register.php', 'forgot-password.php', 'reset-password.php'], true));
$announceChips = [];
if ($showAnnounce) {
    $validUntil = function_exists('setting') ? setting('pro_valid_until', '') : '';
    $ts = $validUntil !== '' ? strtotime($validUntil) : false;
    if ($ts && $ts > time()) {
        $diff = $ts - time();
        $announceChips = [intdiv($diff, 86400) . ' din', intdiv($diff % 86400, 3600) . ' ghantay', intdiv($diff % 3600, 60) . ' min'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle === 'PaperSetter.pk' ? $pageTitle : $pageTitle . ' — PaperSetter.pk') ?></title>
<meta name="description" content="<?= e($metaDescription ?? 'PaperSetter.pk — Punjab Board paper generator aur test series: chapter-wise, quarter, half aur full-book ready tests aur MCQ bank — Class 9 to 2nd Year.') ?>">
<?php if (!empty($canonicalUrl)): ?>
<link rel="canonical" href="<?= e($canonicalUrl) ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= e($canonicalUrl) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<?php if (!empty($metaDescription)): ?><meta property="og:description" content="<?= e($metaDescription) ?>"><?php endif; ?>
<?php endif; ?>
<script>try{if(localStorage.getItem('ts-theme')==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}</script>
<link rel="preload" href="<?= e($base) ?>assets/fonts/mona-sans-latin-wdth.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e($base) ?>assets/css/style.css">
<!-- PWA -->
<link rel="manifest" href="<?= e($base) ?>manifest.webmanifest">
<meta name="theme-color" content="#FFFFFF" id="theme-color-meta">
<script>try{if(document.documentElement.getAttribute('data-theme')==='dark')document.getElementById('theme-color-meta').content='#0E1E38';}catch(e){}</script>
<link rel="apple-touch-icon" href="<?= e($base) ?>assets/icons/icon.php?size=180">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="PaperSetter">
<!-- /PWA -->
</head>
<body<?= $isAdminArea ? ' class="admin-body"' : '' ?>>
<?php if ($isAdminArea): ?>
<div class="admin-layout">
<?php include __DIR__ . '/admin-nav.php'; ?>
<div class="admin-shell">
<header class="admin-topbar no-print">
  <button class="admin-menu-btn" type="button" aria-label="Menu kholo/band karo" aria-expanded="false" onclick="var b=document.body;var open=b.classList.toggle('admin-nav-open');this.setAttribute('aria-expanded',open?'true':'false');"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>
  <span class="admin-topbar-title"><?= e($adminPageTitle ?? $pageTitle) ?></span>
  <nav class="admin-topbar-actions">
    <a href="../index.php">Site dekho</a>
    <?php if ($user): ?><form method="post" action="../logout.php" style="display:inline;margin:0"><?= csrf_field() ?><button class="btn small ghost" type="submit">Logout<span class="admin-logout-name"> (<?= e($user['name']) ?>)</span></button></form><?php endif; ?>
  </nav>
</header>
<?php else: ?>
<header class="top no-print">
  <div class="top-inner">
  <a class="brand" href="<?= e($base) ?>index.php">
    <span class="brand-mark">PS</span>
    <span class="brand-text">
      <span class="brand-name">PaperSetter<span class="tld">.pk</span></span>
      <span class="brand-sub">Punjab Board Test Series</span>
    </span>
  </a>
  <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" onclick="var n=document.getElementById('site-nav');var open=n.classList.toggle('open');this.setAttribute('aria-expanded',open?'true':'false');">Menu</button>
  <nav class="nav-links" id="site-nav">
    <?php if (!$user): ?><a class="free-demo" href="<?= e($base) ?>index.php#choose-class">Free demo</a><?php endif; ?>
    <button class="theme-btn" type="button" aria-label="Dark mode on/off" title="Dark mode" onclick="var d=document.documentElement.getAttribute('data-theme')==='dark';if(d){document.documentElement.removeAttribute('data-theme');try{localStorage.setItem('ts-theme','light');}catch(e){}}else{document.documentElement.setAttribute('data-theme','dark');try{localStorage.setItem('ts-theme','dark');}catch(e){}}var m=document.getElementById('theme-color-meta');if(m)m.content=d?'#FFFFFF':'#0E1E38';">&#9790;</button>
    <?php if ($user):
      // Logged-in header (waqax #16 jaisi tarteeb, apna naam/copy): links · plan pill · account menu.
      $hdrIsAdmin = ($user['role'] ?? '') === 'admin';
      $hdrName = trim((string)($user['institute_name'] ?? '')) ?: (string)$user['name'];
      $hdrTests = in_array($currentPage, ['class.php', 'subject.php', 'ready-tests.php', 'ready-test.php', 'syllabus.php', 'mcq-bank.php', 'make-test.php', 'bundles.php'], true);
      $hdrFree = !$hdrIsAdmin && $hdrPro === 0;
      $hdrPlanText = $hdrIsAdmin ? 'Admin' : ($hdrPro === 0 ? 'Free plan' : ($hdrClassCount > 0 && $hdrPro >= $hdrClassCount ? 'Pro · sab classes' : 'Pro · ' . $hdrPro . ' class' . ($hdrPro > 1 ? 'es' : ''))); ?>
      <a<?= $base === '' && $currentPage === 'dashboard.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>dashboard.php">Dashboard</a>
      <?php if ($hdrClasses): ?>
      <button type="button" class="nav-pick<?= $hdrTests ? ' active' : '' ?>" data-class-pick="tests" aria-haspopup="dialog" aria-controls="class-pick">Test series</button>
      <button type="button" class="nav-pick<?= $currentPage === 'schedule.php' ? ' active' : '' ?>" data-class-pick="schedule" aria-haspopup="dialog" aria-controls="class-pick">Schedule</button>
      <?php endif; ?>
      <a<?= $base === '' && $currentPage === 'past-papers.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>past-papers.php">Past Papers</a>
      <a<?= $base === '' && $currentPage === 'pairing-scheme.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>pairing-scheme.php">Pairing Scheme</a>
      <a class="plan-pill<?= $hdrFree ? ' is-free' : '' ?>" href="<?= e($base . ($hdrIsAdmin ? 'admin/index.php' : 'plans.php')) ?>"><span class="plan-dot" aria-hidden="true"></span><span class="plan-text"><?= e($hdrPlanText) ?></span><?php if ($hdrFree): ?><span class="plan-up">Upgrade</span><?php endif; ?></a>
      <span class="nav-more nav-acct">
        <button class="nav-acct-btn<?= in_array($currentPage, ['institute.php', 'support.php', 'e-sheet.php', 'my-schedule.php', 'schedule-pdf.php', 'my-teachers.php'], true) ? ' active' : '' ?>" type="button" aria-expanded="false" aria-haspopup="true" aria-label="Account menu: <?= e($hdrName) ?>" onclick="var m=this.parentNode;var open=m.classList.toggle('open');this.setAttribute('aria-expanded',open?'true':'false');">
          <span class="acct-av"><?php if (!empty($user['logo_path'])): ?><img src="<?= e($base . $user['logo_path']) ?>" alt=""><?php else: ?><?= e(mb_strtoupper(mb_substr($hdrName, 0, 1))) ?><?php endif; ?></span>
          <span class="acct-name"><?= e($hdrName) ?></span><?php if ($supportUnread > 0): ?><span class="acct-dot" aria-hidden="true"></span><?php endif; ?>
          <svg class="acct-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </button>
        <span class="nav-more-menu acct-menu">
          <span class="acct-head"><b><?= e($user['name']) ?></b><small><?= e($user['email'] ?? (!empty($user['username']) ? '@' . $user['username'] : '')) ?></small></span>
          <a href="<?= e($base) ?>dashboard.php">Dashboard</a>
          <a href="<?= e($base) ?>dashboard.php#acc-branding" data-acc-tab="branding">Institute profile</a>
          <a href="<?= e($base) ?>dashboard.php#acc-papers" data-acc-tab="papers">Mere papers</a>
          <a href="#saved-tests" data-history-open role="button" aria-haspopup="dialog" aria-controls="hist-pop">History (saved tests)</a>
          <a<?= in_array($currentPage, ['my-schedule.php', 'schedule-pdf.php'], true) ? ' class="active"' : '' ?> href="<?= e($base) ?>my-schedule.php">My Ready Schedule</a>
          <?php if (has_institute_pro($user)): ?><a<?= $currentPage === 'my-teachers.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>my-teachers.php">My Teachers</a><?php endif; ?>
          <a<?= $currentPage === 'past-papers.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>past-papers.php">Past Papers</a>
          <a<?= in_array($currentPage, ['test-papers.php', 'test-paper.php'], true) ? ' class="active"' : '' ?> href="<?= e($base) ?>test-papers.php">Test Papers</a>
          <a<?= $currentPage === 'pairing-scheme.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>pairing-scheme.php">Pairing Scheme</a>
          <a<?= $currentPage === 'smart-syllabus.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>smart-syllabus.php">Smart Syllabus</a>
          <a<?= $currentPage === 'model-papers.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>model-papers.php">Model Papers</a>
          <a<?= in_array($currentPage, ['passing-tips.php', 'passing-tips-pdf.php'], true) ? ' class="active"' : '' ?> href="<?= e($base) ?>passing-tips.php">Passing Tips</a>
          <a<?= $currentPage === 'e-sheet.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>e-sheet.php">E-Sheet</a>
          <a<?= $currentPage === 'bundles.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>bundles.php">Complete Files</a>
          <a<?= $currentPage === 'institute.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>institute.php">Institute Plan</a>
          <a<?= $currentPage === 'support.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>support.php">Support<?php if ($supportUnread > 0): ?> <span class="badge unread"><?= $supportUnread ?></span><?php endif; ?></a>
          <?php if ($hdrIsAdmin): ?><a href="<?= e($base) ?>admin/index.php">Admin panel</a><?php else: ?><a href="<?= e($base) ?>plans.php">Plans &amp; upgrade</a><?php endif; ?>
          <form method="post" action="<?= e($base) ?>logout.php" class="acct-logout"><?= csrf_field() ?><button type="submit">Log out</button></form>
        </span>
      </span>
    <?php else: ?>
      <a<?= $base === '' && $currentPage === 'plans.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>plans.php">Pricing</a>
      <a<?= $base === '' && $currentPage === 'past-papers.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>past-papers.php">Past Papers</a>
      <a<?= $base === '' && in_array($currentPage, ['test-papers.php', 'test-paper.php'], true) ? ' class="active"' : '' ?> href="<?= e($base) ?>test-papers.php">Test Papers</a>
      <span class="nav-more">
        <button class="nav-more-btn<?= in_array($currentPage, ['institute.php','bundles.php','pairing-scheme.php','smart-syllabus.php','model-papers.php','passing-tips.php','passing-tips-pdf.php'], true) ? ' active' : '' ?>" type="button" aria-expanded="false" aria-haspopup="true" onclick="var m=this.parentNode;var open=m.classList.toggle('open');this.setAttribute('aria-expanded',open?'true':'false');">More &#9662;</button>
        <span class="nav-more-menu">
          <a<?= $currentPage === 'institute.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>institute.php">Institute Plan</a>
          <a<?= $currentPage === 'bundles.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>bundles.php">Complete Files</a>
          <a<?= $currentPage === 'pairing-scheme.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>pairing-scheme.php">Pairing Scheme</a>
          <a<?= $currentPage === 'smart-syllabus.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>smart-syllabus.php">Smart Syllabus</a>
          <a<?= $currentPage === 'model-papers.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>model-papers.php">Model Papers</a>
          <a<?= in_array($currentPage, ['passing-tips.php', 'passing-tips-pdf.php'], true) ? ' class="active"' : '' ?> href="<?= e($base) ?>passing-tips.php">Passing Tips</a>
          <a href="#saved-tests" data-history-open role="button" aria-haspopup="dialog" aria-controls="hist-pop">Saved tests</a>
        </span>
      </span>
      <a class="btn small ghost" href="<?= e($base) ?>login.php">Log in</a>
      <a class="btn small" href="<?= e($base) ?>register.php">Sign up</a>
    <?php endif; ?>
  </nav>
  </div>
</header>
<?php if ($user && $hdrClasses):
  $hdrStyles = [['cc-blue', '9', 'Matric Part-I'], ['cc-purple', '10', 'Matric Part-II'], ['cc-teal', '11', 'Intermediate Part-I'], ['cc-orange', '12', 'Intermediate Part-II']]; ?>
<div class="modal-backdrop class-pick no-print" id="class-pick" hidden>
  <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="class-pick-title">
    <button type="button" class="modal-close" data-class-pick-close aria-label="Band karo">&times;</button>
    <p class="class-pick-eyebrow" id="class-pick-mode">Ready test series</p>
    <h2 id="class-pick-title">Apni class chuno</h2>
    <div class="class-pick-grid">
    <?php foreach ($hdrClasses as $i => $hc): $hs = $hdrStyles[$i % 4]; ?>
      <a class="cp-item <?= e($hs[0]) ?>" href="<?= e($base) ?>class.php?id=<?= (int)$hc['id'] ?>" data-tests="<?= e($base) ?>class.php?id=<?= (int)$hc['id'] ?>" data-schedule="<?= e($base) ?>schedule.php?class_id=<?= (int)$hc['id'] ?>">
        <span class="class-tile"><?= e($hs[1]) ?></span>
        <span class="cp-text"><b><?= e($hc['label']) ?></b><small><?= e($hs[2]) ?></small><small><?= (int)$hc['subject_count'] ?> subjects ready</small></span>
        <svg class="ico-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </a>
    <?php endforeach; ?>
    </div>
  </div>
</div>
<script>
/* "Test series" / "Schedule" = class popup (waqax #16). Document par ek listener: bina refresh nav ke baad bhi. */
(function(){
  var pick=document.getElementById('class-pick'); if(!pick) return; var opener=null;
  function close(){ if(pick.hidden) return; pick.hidden=true; document.body.style.overflow=''; if(opener&&document.contains(opener)) opener.focus({preventScroll:true}); }
  document.addEventListener('click',function(e){
    var b=e.target.closest&&e.target.closest('[data-class-pick]');
    if(b){ var mode=b.getAttribute('data-class-pick'); opener=b;
      document.getElementById('class-pick-mode').textContent=mode==='schedule'?'Test schedule':'Ready test series';
      pick.querySelectorAll('.cp-item').forEach(function(a){ a.href=a.getAttribute(mode==='schedule'?'data-schedule':'data-tests'); });
      var nav=document.getElementById('site-nav'); if(nav&&nav.classList.contains('open')){ nav.classList.remove('open'); var t=document.querySelector('.nav-toggle'); if(t) t.setAttribute('aria-expanded','false'); }
      pick.hidden=false; document.body.style.overflow='hidden';
      setTimeout(function(){ var f=pick.querySelector('.cp-item'); if(f) f.focus({preventScroll:true}); },30); return; }
    if(!pick.hidden && (e.target===pick || (e.target.closest&&e.target.closest('[data-class-pick-close]')))) close();
  });
  // Class chuni: nav.js naya page laata hai (popup wali history entry khud replace karta hai); page aane par popup band.
  document.addEventListener('ts:page',function(){ if(!pick.hidden){ pick.hidden=true; document.body.style.overflow=''; } });
  document.addEventListener('keydown',function(e){ if(e.key==='Escape'&&!pick.hidden){ e.preventDefault(); close(); } });
})();
</script>
<?php endif; ?>
<script>
document.addEventListener('click',function(e){document.querySelectorAll('.nav-more.open').forEach(function(m){if(!m.contains(e.target)){m.classList.remove('open');m.querySelector('button').setAttribute('aria-expanded','false');}});});
document.addEventListener('keydown',function(e){if(e.key==='Escape'){document.querySelectorAll('.nav-more.open').forEach(function(m){m.classList.remove('open');var b=m.querySelector('button');b.setAttribute('aria-expanded','false');b.focus();});}});
</script>
<?php endif; ?>
<?php if ($showAnnounce): ?>
<div class="announce no-print"><div class="announce-inner">
  <span>Pro offer — tamam classes unlock karo, saray chapters aur full-book tests ke saath</span>
  <?php foreach ($announceChips as $chip): ?><span class="count-chip"><?= e($chip) ?></span><?php endforeach; ?>
  <a class="go" href="<?= e($base) ?>plans.php">Go Pro</a>
</div></div>
<?php endif; ?>
<?php if ($isAdminArea): ?><main class="admin-main"><?php else: ?><main class="wrap"><?php endif; ?>
<?php if ($f = take_flash()): ?><div class="alert ok"><?= e($f) ?></div><?php endif; ?>
