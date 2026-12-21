<?php
// Admin > Model Papers 2027: read-only status. PDFs admin khud folder mein daalta hai
// (uploads/Model-Paper-2027/<Class>/), koi upload form / POST / DB table nahi.
// Public page: model-papers.php. Live server par uploads/Model-Paper-2027 alag se upload karna hai (GitHub par nahi).
require_once __DIR__ . '/../includes/model-papers.php';
$base = '../'; $pageTitle = 'Admin — Model Papers';
$user = require_admin('../');
$classes = mp_classes();
$report = mp_status_report();
$total = 0;
foreach ($report['classes'] as $r) $total += count($r['files']);

// Kya missing hai: 9th <-> 10th aur 1st <-> 2nd Year ke subjects ka farq (folder hi source of truth hai).
$pairs = [['9th-class', '10th-class'], ['1st-year', '2nd-year']];
$titlesOf = static fn(string $s): array => array_map(static fn($f) => $f['title'], $report['classes'][$s]['files']);
$diffs = [];
foreach ($pairs as [$a, $b]) {
    $ta = $titlesOf($a); $tb = $titlesOf($b);
    $diffs[] = [$a, $b, array_values(array_diff($ta, $tb)), array_values(array_diff($tb, $ta))];
}

include __DIR__ . '/../includes/header.php';
?>
<h1>Model Papers 2027</h1>
<p class="hint">Read-only: site <code>uploads/Model-Paper-2027/</code> folder har dafa scan karti hai. Nayi PDF class folder mein daalo
  (maslan <code>9th-Class/Physics.pdf</code>) — khud public page par aa jayegi, code ya SQL nahi.
  Public page: <a href="../<?= e(mp_url()) ?>" target="_blank" rel="noopener"><?= e(mp_url()) ?></a>.
  <br><b>Live server:</b> <code>uploads/</code> GitHub par nahi jata — ye folder server par alag se upload karna hoga.</p>

<?php if (!$report['root']): ?>
<div class="alert err">Folder <code>uploads/Model-Paper-2027/</code> nahi mila. Is mein <code>9th-Class</code>, <code>10th-Class</code>, <code>1st-Year</code>, <code>2nd-Year</code> folders banao.</div>
<?php endif; ?>

<section class="admin-stats" aria-label="Model papers ginti">
  <article class="admin-stat"><p>Kul PDFs</p><strong><?= $total ?></strong></article>
  <?php foreach ($classes as $s => $c): $r = $report['classes'][$s]; ?>
  <article class="admin-stat"><p><?= e($c['title']) ?></p><strong><?= $r['dir'] ? count($r['files']) : '—' ?></strong></article>
  <?php endforeach; ?>
</section>

<h2>Checks</h2>
<?php
$notes = [];
foreach ($report['unknown'] as $u) $notes[] = ['warn', 'Anjaan cheez <code>Model-Paper-2027/' . e($u) . '</code> — site isay nahi dikhati (folder ka naam 9th-Class / 10th-Class / 1st-Year / 2nd-Year hona chahiye).'];
foreach ($classes as $s => $c) {
    $r = $report['classes'][$s];
    if (!$r['dir']) { $notes[] = ['warn', '<b>' . e($c['title']) . ':</b> folder <code>' . e($c['folder']) . '/</code> nahi mila — public page par "jald aa rahe hain" dikhta hai.']; continue; }
    if (!$r['files']) $notes[] = ['warn', '<b>' . e($c['title']) . ':</b> folder khaali hai.'];
    foreach ($r['ignored'] as $i) $notes[] = ['info', '<b>' . e($c['title']) . ':</b> <code>' . e($i) . '</code> PDF nahi — ignore ho rahi hai.'];
    foreach ($r['bad'] as $f => $why) $notes[] = ['warn', '<b>' . e($c['title']) . ':</b> <code>' . e($f) . '</code> — ' . e($why) . '.'];
}
foreach ($diffs as [$a, $b, $onlyA, $onlyB]) {
    if ($onlyA) $notes[] = ['info', 'Sirf <b>' . e($classes[$a]['title']) . '</b> mein (' . e($classes[$b]['title']) . ' mein nahi): ' . e(implode(', ', $onlyA)) . '.'];
    if ($onlyB) $notes[] = ['info', 'Sirf <b>' . e($classes[$b]['title']) . '</b> mein (' . e($classes[$a]['title']) . ' mein nahi): ' . e(implode(', ', $onlyB)) . '.'];
}
?>
<?php if (!$notes): ?>
<p class="hint">Sab theek: har class ka folder mojood, sirf asal PDFs.</p>
<?php else: ?>
<ul class="mp-admin-notes">
  <?php foreach ($notes as [$kind, $html]): ?><li class="<?= $kind === 'warn' ? 'is-warn' : 'is-info' ?>"><?= $html ?></li><?php endforeach; ?>
</ul>
<p class="hint">"Sirf X mein" sirf farq dikhata hai — kuch subjects (maslan 10th mein Islamiat ki jagah Pakistan Studies) asal mein ek hi class mein hote hain.</p>
<?php endif; ?>

<?php foreach ($classes as $s => $c): $r = $report['classes'][$s]; ?>
<h2 id="mp-<?= e($s) ?>"><?= e($c['title']) ?> <small class="hint">— <code><?= e($c['folder']) ?>/</code> · <?= count($r['files']) ?> PDFs</small></h2>
<?php if (!$r['files']): ?>
<p class="hint"><?= $r['dir'] ? 'Folder khaali hai.' : 'Folder nahi mila.' ?></p>
<?php else: ?>
<div class="admin-table-wrap"><table>
<tr><th>#</th><th>Subject (site par naam)</th><th>File</th><th>Group</th><th class="num">Size</th><th class="num">Folder mein aayi</th><th>Status</th><th></th></tr>
<?php foreach ($r['files'] as $i => $f): ?>
<tr>
  <td><?= $i + 1 ?></td>
  <td><b><?= e($f['title']) ?></b></td>
  <td><code><?= e($f['file']) ?></code></td>
  <td><?= e(mp_group_labels()[$f['group']] ?? $f['group']) ?></td>
  <td class="num"><?= e($f['size']) ?></td>
  <td class="num"><?= e(date('d M Y', $f['mtime'])) ?></td>
  <td><?= isset($r['bad'][$f['file']]) ? '<span class="badge lock">Masla</span>' : '<span class="badge free">OK</span>' ?></td>
  <td><a href="../<?= e(mp_file_url($s, $f['file'])) ?>" target="_blank" rel="noopener">View</a></td>
</tr>
<?php endforeach; ?>
</table></div>
<?php endif; ?>
<?php endforeach; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
