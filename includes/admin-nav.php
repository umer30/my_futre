<?php
// Admin sidebar: sirf management links, frontend/end-user cheezein nahi.
$adminSections = [
  'Overview' => ['index.php'=>'Dashboard','reports.php'=>'Reports'],
  'Content' => ['classes.php'=>'Classes','subjects.php'=>'Subjects','chapters.php'=>'Chapters','questions.php'=>'Questions','import-questions.php'=>'Import Questions','ready-tests.php'=>'Ready Tests','patterns.php'=>'Paper Patterns'],
  'Papers' => ['past-papers.php'=>'Past Papers','boards.php'=>'Boards','pairing-schemes.php'=>'Pairing Schemes','smart-syllabus.php'=>'Smart Syllabus','model-papers.php'=>'Model Papers'],
  'Business' => ['payments.php'=>'Payments','institutes.php'=>'Institutes','referrals.php'=>'Referrals','coupons.php'=>'Coupons'],
  'System' => ['users.php'=>'Users','support.php'=>'Support','settings.php'=>'Settings'],
];
$adminPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
foreach ($adminSections as $links) {
    if (isset($links[$adminPage])) { $adminPageTitle = $links[$adminPage]; break; }
}
$adminIcons = [
  'index.php'=>'<rect x="4" y="4" width="7" height="7" rx="1"/><rect x="13" y="4" width="7" height="7" rx="1"/><rect x="4" y="13" width="7" height="7" rx="1"/><rect x="13" y="13" width="7" height="7" rx="1"/>',
  'reports.php'=>'<path d="M5 20V10M12 20V4M19 20v-7"/>',
  'classes.php'=>'<path d="M4 6h16M4 12h16M4 18h10"/>',
  'subjects.php'=>'<path d="M5 4h14v16H5zM9 4v16"/>',
  'chapters.php'=>'<path d="M6 3h12v18H6zM9 8h6M9 12h6"/>',
  'questions.php'=>'<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5A2.5 2.5 0 1 1 12 12v2M12 17h.01"/>',
  'import-questions.php'=>'<path d="M12 4v10M7 10l5 5 5-5M5 20h14"/>',
  'ready-tests.php'=>'<path d="M6 3h12v18H6zM9 12l2 2 4-4"/>',
  'patterns.php'=>'<path d="M4 5h16M4 12h16M4 19h16M9 5v14M15 5v14"/>',
  'past-papers.php'=>'<path d="M7 3h7l4 4v14H7zM14 3v4h4"/>',
  'boards.php'=>'<path d="M4 21V5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2zm0 0a2 2 0 0 0 2 2h13"/>',
  'pairing-schemes.php'=>'<circle cx="8" cy="8" r="3"/><circle cx="16" cy="16" r="3"/><path d="M10.5 10.5l3 3"/>',
  'smart-syllabus.php'=>'<path d="M6 3h12v18H6zM9 8h6M9 12h3M14 15l-4 4M10 15l4 4"/>',
  'model-papers.php'=>'<path d="M6 3h9l3 3v15H6zM15 3v3h3M9 11h6M9 14h6M9 17h4"/>',
  'payments.php'=>'<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/>',
  'institutes.php'=>'<path d="M4 21V8l8-5 8 5v13M9 21v-6h6v6"/>',
  'referrals.php'=>'<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3 3-5 6-5s6 2 6 5M16 5a3 3 0 0 1 0 6M18 15c2 .7 3 2.4 3 5"/>',
  'coupons.php'=>'<path d="M4 8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4zM13 6v2M13 11v2M13 16v2"/>',
  'users.php'=>'<circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.5 3-5.5 7-5.5s7 2 7 5.5"/>',
  'support.php'=>'<path d="M4 5h16v11H9l-5 4z"/>',
  'settings.php'=>'<circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1"/>',
];
?>
<aside class="admin-side no-print" id="admin-side">
  <a class="admin-brand" href="index.php"><span class="admin-brand-mark">PS</span><span class="admin-brand-text">Admin Panel</span></a>
  <nav aria-label="Admin">
<?php foreach ($adminSections as $sec => $links): ?>
  <h4><?= e($sec) ?></h4>
  <?php foreach ($links as $file => $label): ?>
  <a href="<?= e($file) ?>"<?= $adminPage === $file ? ' class="active" aria-current="page"' : '' ?> title="<?= e($label) ?>"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?= $adminIcons[$file] ?? '' ?></svg><span><?= e($label) ?></span></a>
  <?php endforeach; ?>
<?php endforeach; ?>
  </nav>
  <button class="admin-collapse-btn" type="button" aria-label="Sidebar chhota/bara karo" onclick="var c=document.body.classList.toggle('admin-collapsed');try{localStorage.setItem('ts-admin-collapsed',c?'1':'0');}catch(e){}"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M14 6l-6 6 6 6"/></svg><span>Collapse</span></button>
</aside>
<div class="admin-overlay no-print" onclick="document.body.classList.remove('admin-nav-open')"></div>
<script>try{if(localStorage.getItem('ts-admin-collapsed')==='1')document.body.classList.add('admin-collapsed');}catch(e){}</script>
