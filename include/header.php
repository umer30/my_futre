<?php
// Set $base = '' on root pages, '../' on admin pages, before including.
$base = $base ?? '';
$pageTitle = $pageTitle ?? 'Test Series Starter';
$user = function_exists('current_user') ? current_user() : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> — Test Series Starter</title>
<link rel="stylesheet" href="<?= e($base) ?>assets/css/style.css">
</head>
<body>
<header class="top no-print">
  <a class="brand" href="<?= e($base) ?>index.php">Test Series <span>Starter</span></a>
  <nav>
    <a href="<?= e($base) ?>index.php">Home</a>
    <a href="<?= e($base) ?>plans.php">Plans</a>
    <a href="<?= e($base) ?>make-test.php">Create Test</a>
    <a href="<?= e($base) ?>ready-tests.php">Ready Tests</a>
    <a href="<?= e($base) ?>mcq-bank.php">MCQ Bank</a>
    <a href="<?= e($base) ?>schedule.php">Schedule</a>
    <a href="<?= e($base) ?>e-sheet.php">E-Sheet</a>
    <?php if ($user): ?>
      <a href="<?= e($base) ?>dashboard.php">Dashboard</a>
      <?php if (($user['role'] ?? '') === 'admin'): ?><a href="<?= e($base) ?>admin/index.php">Admin</a><?php endif; ?>
      <a href="<?= e($base) ?>logout.php">Logout (<?= e($user['name']) ?>)</a>
    <?php else: ?>
      <a href="<?= e($base) ?>login.php">Log in</a>
      <a class="btn small" href="<?= e($base) ?>register.php">Sign up</a>
    <?php endif; ?>
  </nav>
</header>
<main class="wrap">
<?php if ($f = take_flash()): ?><div class="alert ok"><?= e($f) ?></div><?php endif; ?>
