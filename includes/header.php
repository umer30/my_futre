<?php
// Set $base = '' on root pages, '../' on admin pages, before including.
require_once __DIR__ . '/support.php';
$base = $base ?? '';
$pageTitle = $pageTitle ?? 'Test Series';
$user = function_exists('current_user') ? current_user() : null;
$supportUnread = $user ? support_unread_count($user) : 0;
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$navLink = function ($file, $label) use ($base, $currentPage) {
    $active = ($base === '' && $currentPage === $file) ? ' class="active"' : '';
    return '<a' . $active . ' href="' . e($base . $file) . '">' . e($label) . '</a>';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> — Test Series</title>
<meta name="description" content="Punjab Board test series: chapter-wise, quarter, half aur full-book ready tests, MCQ bank aur paper generator — Class 9 to 2nd Year.">
<link rel="stylesheet" href="<?= e($base) ?>assets/css/style.css">
</head>
<body>
<header class="top no-print">
  <a class="brand" href="<?= e($base) ?>index.php"><span class="brand-mark">TS</span>Test&nbsp;<span>Series</span></a>
  <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" onclick="var n=document.getElementById('site-nav');var open=n.classList.toggle('open');this.setAttribute('aria-expanded',open?'true':'false');">Menu</button>
  <nav class="nav-links" id="site-nav">
    <?= $navLink('index.php', 'Home') ?>
    <?= $navLink('ready-tests.php', 'Ready Tests') ?>
    <?= $navLink('make-test.php', 'Create Test') ?>
    <?= $navLink('mcq-bank.php', 'MCQ Bank') ?>
    <?= $navLink('schedule.php', 'Schedule') ?>
    <?= $navLink('e-sheet.php', 'E-Sheet') ?>
    <?= $navLink('plans.php', 'Pricing') ?>
    <?php if ($user): ?>
      <?= $navLink('dashboard.php', 'Dashboard') ?>
      <a<?= $base === '' && $currentPage === 'support.php' ? ' class="active"' : '' ?> href="<?= e($base) ?>support.php">Support<?php if ($supportUnread > 0): ?> <span class="badge unread"><?= $supportUnread ?></span><?php endif; ?></a>
      <?php if (($user['role'] ?? '') === 'admin'): ?><a<?= $currentPage === 'index.php' && $base !== '' ? ' class="active"' : '' ?> href="<?= e($base) ?>admin/index.php">Admin</a><?php endif; ?>
      <?php if (($user['role'] ?? '') !== 'admin'): ?><a class="btn small amber" href="<?= e($base) ?>plans.php">Go Pro</a><?php endif; ?>
      <a href="<?= e($base) ?>logout.php">Logout (<?= e($user['name']) ?>)</a>
    <?php else: ?>
      <?= $navLink('login.php', 'Log in') ?>
      <a class="btn small" href="<?= e($base) ?>register.php">Sign up free</a>
    <?php endif; ?>
  </nav>
</header>
<main class="wrap">
<?php if ($f = take_flash()): ?><div class="alert ok"><?= e($f) ?></div><?php endif; ?>
