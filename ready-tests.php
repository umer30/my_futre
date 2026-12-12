<?php
require_once __DIR__ . '/includes/paper.php';
$base = ''; $pageTitle = 'Ready Tests';
$pdo = db(); $user = current_user();
$subjectId = (int)($_GET['subject_id'] ?? 0);
$category = is_string($_GET['category'] ?? null) ? $_GET['category'] : '';
$chapterFilter = (int)($_GET['chapter_id'] ?? 0);
$categories = ['chapter', 'two_chapter', 'quarter', 'half', 'full'];
if ($category !== '' && !in_array($category, $categories, true)) $category = '';

$subjects = []; $subject = null; $tests = []; $counts = [];
if ($pdo) {
    try {
        $subjects = $pdo->query('SELECT s.*, c.label AS class_label FROM subjects s JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.sort_order')->fetchAll();
    } catch (Throwable $ex) { $subjects = []; }
    if ($subjectId) {
        $subject = fetch_subject($pdo, $subjectId);
        if ($subject) {
            $st = $pdo->prepare('SELECT category, COUNT(*) AS n FROM ready_tests WHERE subject_id = ? GROUP BY category');
            $st->execute([$subjectId]);
            foreach ($st->fetchAll() as $r) $counts[$r['category']] = (int)$r['n'];
            $sql = 'SELECT rt.*, p.name AS pattern_name, p.total_marks, p.time_minutes,
                           (SELECT COUNT(*) FROM ready_test_questions rq WHERE rq.ready_test_id = rt.id) AS assigned_count
                    FROM ready_tests rt LEFT JOIN patterns p ON p.id = rt.pattern_id
                    WHERE rt.subject_id = ?';
            $params = [$subjectId];
            if ($category !== '') { $sql .= ' AND rt.category = ?'; $params[] = $category; }
            $sql .= ' ORDER BY rt.sort_order, rt.id';
            $st = $pdo->prepare($sql);
            $st->execute($params);
            $tests = $st->fetchAll();
            if ($chapterFilter) {
                $tests = array_values(array_filter($tests, function ($t) use ($chapterFilter) {
                    $ids = json_decode($t['chapter_ids_json'] ?? '[]', true);
                    return is_array($ids) && in_array($chapterFilter, array_map('intval', $ids), true);
                }));
            }
        }
    }
}
include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
?>
<h1>Ready Tests</h1>
<form method="get" class="no-print">
  <label>Subject select karo</label>
  <select name="subject_id" onchange="this.form.submit()">
    <option value="0">— Subject chuno —</option>
    <?php foreach ($subjects as $s): ?>
    <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $subjectId ? 'selected' : '' ?>><?= e($s['class_label']) ?> — <?= e($s['name']) ?></option>
    <?php endforeach; ?>
  </select>
</form>

<?php if (!$subject): ?>
<p>Upar se subject select karo, ya <a href="index.php">class se shuru karo</a>. Har subject ke chapter-wise, two-chapter, quarter, half aur full-book ready tests hain.</p>
<?php else: $hasPro = has_active_subscription($user, (int)$subject['class_id']); ?>
<p><a href="index.php">Home</a> / <a href="class.php?id=<?= (int)$subject['class_id'] ?>"><?= e($subject['class_label']) ?></a> /
<a href="subject.php?id=<?= (int)$subject['id'] ?>"><?= e($subject['name']) ?></a> / Ready Tests</p>
<h2><?= e($subject['class_label']) ?> — <?= e($subject['name']) ?> Ready Tests</h2>
<p>
  <a class="btn ghost small" href="mcq-bank.php?subject_id=<?= (int)$subject['id'] ?>">MCQ Bank</a>
  <a class="btn ghost small" href="syllabus.php?subject_id=<?= (int)$subject['id'] ?>">Syllabus Division</a>
  <a class="btn ghost small" href="make-test.php?subject_id=<?= (int)$subject['id'] ?>">Create your own test</a>
  <?php if (!$hasPro): ?><a class="btn small" href="plans.php">Go Pro</a><?php endif; ?>
</p>

<div class="grid">
  <div class="card"><h3>All categories</h3><p><?= array_sum($counts) ?> ready tests</p>
    <a class="btn<?= $category === '' ? '' : ' ghost' ?>" href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>">Sab dekho</a></div>
  <?php foreach ($categories as $cat): ?>
  <div class="card"><h3><?= e(category_label($cat)) ?></h3><p><?= (int)($counts[$cat] ?? 0) ?> tests</p>
    <a class="btn<?= $category === $cat ? '' : ' ghost' ?>" href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>&category=<?= e($cat) ?>"><?= e(category_label($cat)) ?> dekho</a></div>
  <?php endforeach; ?>
</div>

<h2><?= $category !== '' ? e(category_label($category)) . ' tests' : 'Sab ready tests' ?></h2>
<?php if (!$tests): ?>
<div class="alert">Is subject/category mein abhi ready tests nahi hain. phpMyAdmin mein <b>database/update-2026-12-12.sql</b> import karo — sab subjects ke ready tests ban jayenge.</div>
<?php else: ?>
<table>
<tr><th>Test</th><th>Category</th><th>Marks / Time</th><th>Access</th><th></th></tr>
<?php foreach ($tests as $t): $open = can_access_ready_test($user, $t, (int)$subject['class_id']); ?>
<tr>
  <td><b><?= e($t['title']) ?></b>
    <?php if (!empty($t['pattern_name'])): ?><div><?= e($t['pattern_name']) ?></div><?php endif; ?>
    <div><?= (int)$t['assigned_count'] > 0 ? (int)$t['assigned_count'] . ' assigned questions' : 'Pattern se generate hoga' ?></div></td>
  <td><?= e(category_label($t['category'])) ?></td>
  <td><?= !empty($t['total_marks']) ? (int)$t['total_marks'] . ' marks' : '—' ?><?= !empty($t['time_minutes']) ? ' / ' . (int)$t['time_minutes'] . ' min' : '' ?></td>
  <td><?php if (!empty($t['is_free'])): ?><span class="badge free">Free</span>
      <?php elseif ($open): ?><span class="badge pro">Pro — unlocked</span>
      <?php else: ?><span class="badge lock">Pro — locked</span><?php endif; ?></td>
  <td><?php if ($open): ?><a class="btn small" href="ready-test.php?id=<?= (int)$t['id'] ?>">Paper dekho</a>
      <?php else: ?><a href="plans.php">Go Pro</a><?php endif; ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
