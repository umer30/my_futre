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
        'pairing-scheme.php', 'plans.php'], true)
    && !headers_sent()) {
    header('X-TS-Offline: public');
}
// Announcement bar: inner pages only. Home, login/register/password aur paper wale
// pages (jahan user kaam kar raha hai) par nahi; admin par bhi nahi.
$isAdminArea = ($base === '../');
$showAnnounce = ($base === '' && !in_array($currentPage, ['index.php', 'ready-test.php', 'make-test.php', 'mcq-bank.php', 'past-paper-view.php', 'login.php', 'register.php', 'forgot-password.php', 'reset-password.php'], true));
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
<meta name="description" content="PaperSetter.pk — Punjab Board paper generator aur test series: chapter-wise, quarter, half aur full-book ready tests aur MCQ bank — Class 9 to 2nd Year.">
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
    <a class="free-demo" href="<?= e($base) ?>index.php#choose-class">Free demo</a>
    <button class="theme-btn" type="button" aria-label="Dark mode on/off" title="Dark mode" onclick="var d=document.documentElement.getAttribute('data-theme')==='dark';if(d){document.documentElement.removeAttribute('data-theme');try{localStorage.setItem('ts-theme','light');}catch(e){}}else{document.documentElement.setAttribute('data-theme','dark');try{localStorage.setItem('ts-theme','dark');}catch(e){}}var m=document.getElementById('theme-color-meta');if(m)m.content=d?'#FFFFFF':'#0E1E38';">&#9790;</button>
    <?php if ($user): ?>
      <a<?= $base === '' && $currentPage === 'dashboard.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>dashboard.php">Dashboard</a>
      <a<?= $base === '' && $currentPage === 'past-papers.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>past-papers.php">Past Papers</a>
      <span class="nav-more">
        <button class="nav-more-btn<?= in_array($currentPage, ['institute.php','bundles.php','pairing-scheme.php'], true) ? ' active' : '' ?>" type="button" aria-expanded="false" aria-haspopup="true" onclick="var m=this.parentNode;var open=m.classList.toggle('open');this.setAttribute('aria-expanded',open?'true':'false');">More &#9662;</button>
        <span class="nav-more-menu">
          <a<?= $currentPage === 'institute.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>institute.php">Institute Plan</a>
          <a<?= $currentPage === 'bundles.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>bundles.php">Complete Files</a>
          <a<?= $currentPage === 'pairing-scheme.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>pairing-scheme.php">Pairing Scheme</a>
        </span>
      </span>
      <a<?= $base === '' && $currentPage === 'support.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>support.php">Support<?php if ($supportUnread > 0): ?> <span class="badge unread"><?= $supportUnread ?></span><?php endif; ?></a>
      <?php if (($user['role'] ?? '') === 'admin'): ?><a href="<?= e($base) ?>admin/index.php">Admin</a><?php endif; ?>
      <?php if (($user['role'] ?? '') !== 'admin'): ?><a class="btn small amber" href="<?= e($base) ?>plans.php">Go Pro</a><?php endif; ?>
      <form method="post" action="<?= e($base) ?>logout.php" style="display:inline;margin:0"><?= csrf_field() ?><button class="btn small ghost" type="submit">Logout (<?= e($user['name']) ?>)</button></form>
    <?php else: ?>
      <a<?= $base === '' && $currentPage === 'plans.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>plans.php">Pricing</a>
      <a<?= $base === '' && $currentPage === 'past-papers.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>past-papers.php">Past Papers</a>
      <span class="nav-more">
        <button class="nav-more-btn<?= in_array($currentPage, ['institute.php','bundles.php','pairing-scheme.php'], true) ? ' active' : '' ?>" type="button" aria-expanded="false" aria-haspopup="true" onclick="var m=this.parentNode;var open=m.classList.toggle('open');this.setAttribute('aria-expanded',open?'true':'false');">More &#9662;</button>
        <span class="nav-more-menu">
          <a<?= $currentPage === 'institute.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>institute.php">Institute Plan</a>
          <a<?= $currentPage === 'bundles.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>bundles.php">Complete Files</a>
          <a<?= $currentPage === 'pairing-scheme.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>pairing-scheme.php">Pairing Scheme</a>
        </span>
      </span>
      <a class="btn small ghost" href="<?= e($base) ?>login.php">Log in</a>
      <a class="btn small" href="<?= e($base) ?>register.php">Sign up</a>
    <?php endif; ?>
  </nav>
  </div>
</header>
<script>
document.addEventListener('click',function(e){document.querySelectorAll('.nav-more.open').forEach(function(m){if(!m.contains(e.target)){m.classList.remove('open');m.querySelector('.nav-more-btn').setAttribute('aria-expanded','false');}});});
document.addEventListener('keydown',function(e){if(e.key==='Escape'){document.querySelectorAll('.nav-more.open').forEach(function(m){m.classList.remove('open');var b=m.querySelector('.nav-more-btn');b.setAttribute('aria-expanded','false');b.focus();});}});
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
