<?php
require_once __DIR__ . '/includes/past-papers.php';
$base = ''; $pageTitle = 'Past Papers';
$pdo = db(); $user = current_user();
$ready = past_papers_table_ready($pdo);

$classId   = (int)($_GET['class_id'] ?? 0);
$subjectId = (int)($_GET['subject_id'] ?? 0);
$board     = in_array($_GET['board'] ?? '', past_paper_boards(), true) ? $_GET['board'] : '';
$group     = in_array($_GET['group'] ?? '', past_paper_groups(), true) ? $_GET['group'] : '';
$year      = (int)($_GET['year'] ?? 0);
$q         = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');

$classes = $subjects = $papers = $years = [];
$totalPapers = 0;
if ($pdo) {
    try { $classes = $pdo->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll(); } catch (Throwable $ex) { $classes = []; }
    try {
        $subjects = $pdo->query('SELECT s.*, c.label AS class_label FROM subjects s JOIN classes c ON c.id = s.class_id ORDER BY c.sort_order, s.sort_order, s.name')->fetchAll();
    } catch (Throwable $ex) { $subjects = []; }
}
if ($ready) {
    try {
        $totalPapers = (int)$pdo->query('SELECT COUNT(*) FROM past_papers')->fetchColumn();
        $years = $pdo->query('SELECT DISTINCT year FROM past_papers ORDER BY year DESC')->fetchAll(PDO::FETCH_COLUMN);
        $where = []; $args = [];
        if ($classId > 0)   { $where[] = 'p.class_id = ?';   $args[] = $classId; }
        if ($subjectId > 0) { $where[] = 'p.subject_id = ?'; $args[] = $subjectId; }
        if ($board !== '')  { $where[] = 'p.board = ?';      $args[] = $board; }
        if ($group !== '')  { $where[] = 'p.group_name = ?'; $args[] = $group; }
        if ($year > 0)      { $where[] = 'p.year = ?';       $args[] = $year; }
        if ($q !== '')      { $where[] = 'p.title LIKE ?';   $args[] = '%' . $q . '%'; }
        $sql = 'SELECT p.*, c.label AS class_label, s.name AS subject_name
                FROM past_papers p
                JOIN classes c ON c.id = p.class_id
                JOIN subjects s ON s.id = p.subject_id'
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY p.year DESC, c.sort_order, s.sort_order, p.board, p.group_name, p.id DESC LIMIT 200';
        $st = $pdo->prepare($sql);
        $st->execute($args);
        $papers = $st->fetchAll();
    } catch (Throwable $ex) { $papers = []; }
}
include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
?>
<h1>Past Papers</h1>
<p>Punjab Boards ke puranay papers — class, subject, board, saal aur group se dhoondo.
Free papers sab ke liye khulay hain, Pro papers us class ki subscription par milte hain.</p>

<?php if (!$ready): ?>
<div class="alert">Past Papers abhi setup ho rahe hain. Admin ko phpMyAdmin mein
<b>database/update-past-papers.sql</b> import karna hai, us ke baad Admin &gt; Past Papers se papers add honge.</div>
<?php endif; ?>

<form method="get" class="no-print">
  <label>Class</label>
  <select name="class_id">
    <option value="0">— Saari classes —</option>
    <?php foreach ($classes as $c): ?>
    <option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $classId ? 'selected' : '' ?>><?= e($c['label']) ?></option>
    <?php endforeach; ?>
  </select>
  <label>Subject</label>
  <select name="subject_id">
    <option value="0">— Saaray subjects —</option>
    <?php foreach ($subjects as $s): ?>
    <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $subjectId ? 'selected' : '' ?>><?= e($s['class_label']) ?> — <?= e($s['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <label>Board</label>
  <select name="board">
    <option value="">— Saaray boards —</option>
    <?php foreach (past_paper_boards() as $b): ?>
    <option value="<?= e($b) ?>" <?= $b === $board ? 'selected' : '' ?>><?= e($b) ?> Board</option>
    <?php endforeach; ?>
  </select>
  <label>Saal</label>
  <select name="year">
    <option value="0">— Saaray saal —</option>
    <?php foreach ($years as $y): ?>
    <option value="<?= (int)$y ?>" <?= (int)$y === $year ? 'selected' : '' ?>><?= (int)$y ?></option>
    <?php endforeach; ?>
  </select>
  <label>Group</label>
  <select name="group">
    <option value="">— Dono groups —</option>
    <?php foreach (past_paper_groups() as $g): ?>
    <option value="<?= e($g) ?>" <?= $g === $group ? 'selected' : '' ?>><?= e($g) ?></option>
    <?php endforeach; ?>
  </select>
  <label>Search (title mein)</label>
  <input name="q" value="<?= e($q) ?>" placeholder="Maslan Physics">
  <p><button class="btn" type="submit">Papers dhoondo</button>
  <a class="btn ghost" href="past-papers.php">Filter saaf karo</a></p>
</form>

<?php if ($ready && $totalPapers === 0): ?>
<div class="panel"><h2 style="margin-top:0">Past papers jald aa rahe hain</h2>
<p>Abhi koi past paper add nahi hua. Papers admin add karega, phir yahan board / saal / group ke hisaab se milenge.
Tab tak <a href="ready-tests.php">Ready Tests</a> aur <a href="bundles.php">Complete Files</a> se tayyari karo.</p></div>
<?php elseif ($ready && !$papers): ?>
<div class="panel"><h2 style="margin-top:0">Is filter mein koi paper nahi mila</h2>
<p>Ye combination abhi add nahi hua — past papers jald aa rahe hain. Filter badal kar dekho ya
<a href="past-papers.php">saaray papers</a> dekho.</p></div>
<?php elseif ($papers): ?>
<p><b><?= count($papers) ?></b> paper<?= count($papers) === 1 ? '' : 's' ?> mile.</p>
<table>
<tr><th>Paper</th><th>Class</th><th>Subject</th><th>Board</th><th>Saal</th><th>Group</th><th>Access</th><th></th></tr>
<?php foreach ($papers as $p): $open = can_access_past_paper($user, $p); ?>
<tr>
  <td><b><?= e($p['title']) ?></b></td>
  <td><?= e($p['class_label']) ?></td>
  <td><?= e($p['subject_name']) ?></td>
  <td><?= e($p['board'] !== '' ? $p['board'] . ' Board' : '—') ?></td>
  <td><?= (int)$p['year'] ?></td>
  <td><?= e($p['group_name'] !== '' ? $p['group_name'] : '—') ?></td>
  <td><?php if (empty($p['is_pro'])): ?><span class="badge free">Free</span><?php elseif ($open): ?><span class="badge free">Pro — khula hai</span><?php else: ?><span class="badge lock">Pro</span><?php endif; ?></td>
  <td><?php if ($open): ?>
    <form method="post" action="past-paper-download.php" style="margin:0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn small" type="submit">PDF kholo</button></form>
    <?php elseif (!$user): ?>
    <a class="btn small ghost" href="login.php">Log in karo</a>
    <?php else: ?>
    <a class="btn small amber" href="plans.php">Go Pro</a>
    <?php endif; ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
