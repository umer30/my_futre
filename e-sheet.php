<?php
require_once __DIR__ . '/includes/auth.php';
$base = ''; $pageTitle = 'E-Sheet — Practice Answer Sheet';
$user = current_user();
$instName = $user['institute_name'] ?? $user['name'] ?? 'Your Institute Name';
include __DIR__ . '/includes/header.php';
?>
<nav class="breadcrumb no-print"><a href="index.php">Home</a><span class="sep">/</span><span class="here">E-Sheet</span></nav>
<h1 class="no-print">E-Sheet — Practice Answer Sheet</h1>
<p class="no-print">Free hai, log in zaroori nahi. Print karke students ko do: MCQ bubble grid aur lined answer pages ek hi sheet mein.</p>
<p class="no-print"><button class="btn" onclick="window.print()">Print / Save as PDF</button></p>

<div class="paper">
  <?php if ($user && !empty($user['logo_path'])): ?><p style="text-align:center"><img src="<?= e($user['logo_path']) ?>" alt="logo" style="max-height:70px"></p><?php endif; ?>
  <h2><?= e($instName) ?></h2>
  <?php if ($user && (!empty($user['address']) || !empty($user['phone']))): ?><h3><?= e($user['address'] ?? '') ?> <?= e($user['phone'] ?? '') ?></h3><?php endif; ?>
  <h3>Practice Answer Sheet (E-Sheet)</h3>
  <div class="meta">
    <span>Name: ____________</span><span>Roll No: ______</span><span>Section: ______</span><span>Date: __________</span>
  </div>
  <div class="meta">
    <span>Subject: ____________</span><span>Class: ______</span><span>Total Marks: ______</span><span>Obtained: ______</span>
  </div>

  <h3>MCQ Bubble Sheet (30 MCQs)</h3>
  <table class="bubble-grid">
    <tr><th>Q</th><th>A</th><th>B</th><th>C</th><th>D</th><th>Q</th><th>A</th><th>B</th><th>C</th><th>D</th><th>Q</th><th>A</th><th>B</th><th>C</th><th>D</th></tr>
    <?php for ($i = 0; $i < 10; $i++): ?>
    <tr>
      <?php foreach ([$i + 1, $i + 11, $i + 21] as $q): ?>
      <td><?= $q ?></td><td>○</td><td>○</td><td>○</td><td>○</td>
      <?php endforeach; ?>
    </tr>
    <?php endfor; ?>
  </table>
  <p style="text-align:center"><i>Sahi jawab wale circle ko poora bharo (●). Ek sawal ka sirf ek jawab.</i></p>

  <h3>Short Questions — Jawab yahan likho</h3>
  <?php for ($q = 1; $q <= 5; $q++): ?>
  <p><b>Q<?= $q ?>.</b></p>
  <div class="lined"><span></span><span></span><span></span><span></span></div>
  <?php endfor; ?>

  <h3>Long Questions — Jawab yahan likho</h3>
  <?php for ($q = 1; $q <= 2; $q++): ?>
  <p><b>Q<?= $q ?>.</b></p>
  <div class="lined"><?php for ($i = 0; $i < 14; $i++): ?><span></span><?php endfor; ?></div>
  <?php endfor; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
