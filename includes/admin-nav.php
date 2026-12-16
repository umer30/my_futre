<?php
// Admin sidebar: sirf management links, frontend/end-user cheezein nahi.
$adminSections = [
  'Overview' => ['index.php'=>'Dashboard','reports.php'=>'Reports'],
  'Content' => ['classes.php'=>'Classes','subjects.php'=>'Subjects','chapters.php'=>'Chapters','questions.php'=>'Questions','import-questions.php'=>'Import Questions','ready-tests.php'=>'Ready Tests','patterns.php'=>'Paper Patterns'],
  'Papers' => ['past-papers.php'=>'Past Papers','pairing-schemes.php'=>'Pairing Schemes'],
  'Business' => ['payments.php'=>'Payments','institutes.php'=>'Institutes','referrals.php'=>'Referrals','coupons.php'=>'Coupons'],
  'System' => ['users.php'=>'Users','support.php'=>'Support','settings.php'=>'Settings'],
];
$adminPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
?>
<aside class="admin-side no-print">
<?php foreach ($adminSections as $sec => $links): ?>
  <h4><?= e($sec) ?></h4>
  <?php foreach ($links as $file => $label): ?>
  <a href="<?= e($file) ?>"<?= $adminPage === $file ? ' class="active"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
<?php endforeach; ?>
</aside>
