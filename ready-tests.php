<?php
require_once __DIR__ . '/includes/paper.php';
$base = ''; $pageTitle = 'Ready Tests';
$pdo = db(); $user = current_user();
$subjectId = (int)($_GET['subject_id'] ?? 0);
$category = is_string($_GET['category'] ?? null) ? $_GET['category'] : '';
$chapterFilter = (int)($_GET['chapter_id'] ?? 0);
$categories = ['chapter', 'two_chapter', 'quarter', 'half', 'full'];
$catLabels = ['chapter'=>'Chapter-wise','two_chapter'=>'Two-chapter','quarter'=>'Quarter book','half'=>'Half book','full'=>'Full book'];
if ($category !== '' && !in_array($category, $categories, true)) $category = '';

$subjects = []; $subject = null; $tests = []; $counts = []; $chapterNumbers = [];
if ($pdo) {
    try {
        $subjects = $pdo->query('SELECT s.*, c.label AS class_label FROM subjects s JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.sort_order')->fetchAll();
    } catch (Throwable $ex) { $subjects = []; }
    if ($subjectId) {
        $subject = fetch_subject($pdo, $subjectId);
        if ($subject) {
            $st = $pdo->prepare('SELECT id, number FROM chapters WHERE subject_id = ?');
            $st->execute([$subjectId]);
            foreach ($st->fetchAll() as $r) $chapterNumbers[(int)$r['id']] = (int)$r['number'];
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
$smart = $subject ? smart_syllabus($pdo, (int)$subject['id']) : null;
include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
?>
<?php if ($subject): ?><a class="back-pill" href="subject.php?id=<?= (int)$subject['id'] ?>"><small>&larr; Back</small><b><?= e($subject['class_label']) ?> — <?= e($subject['name']) ?></b></a><?php endif; ?>
<nav class="breadcrumb"><a href="index.php">Home</a><?php if ($subject): ?><span class="sep">/</span><a href="class.php?id=<?= (int)$subject['class_id'] ?>"><?= e($subject['class_label']) ?></a><span class="sep">/</span><a href="subject.php?id=<?= (int)$subject['id'] ?>"><?= e($subject['name']) ?></a><?php endif; ?><span class="sep">/</span><span class="here">Ready Tests</span></nav>
<h1 style="font-size:30px">Ready Tests</h1>
<?php if (!$subject): ?>
<p>Pehle class chuno, phir subject — har subject ke chapter-wise, two-chapter, quarter, half aur full-book ready tests milenge. Ya seedha subject select karo:</p>
<div class="class-grid">
<?php $seenClass = []; $ccStyles = ['cc-blue','cc-purple','cc-teal','cc-orange']; $ccIdx = 0; foreach ($subjects as $s): if (isset($seenClass[(int)$s['class_id']])) continue; $seenClass[(int)$s['class_id']] = true; ?>
  <a class="class-card <?= $ccStyles[$ccIdx++ % 4] ?>" href="class.php?id=<?= (int)$s['class_id'] ?>"><span class="class-tile"><?= e((stripos($s['class_label'], '1st') !== false ? '11' : (stripos($s['class_label'], '2nd') !== false ? '12' : (preg_replace('/\D+/', '', (string)$s['class_label']) ?: 'TS')))) ?></span><h2 class="h3"><?= e($s['class_label']) ?></h2><p>Ready tests har chapter ke</p><span class="pill">9 subjects · 2 chapters free</span><span class="chev">&rsaquo;</span></a>
<?php endforeach; ?>
</div>
<form method="get" class="no-print">
  <label for="f-subject-id">Ya subject seedha select karo</label>
  <select id="f-subject-id" name="subject_id" onchange="this.form.submit()">
    <option value="0">— Subject chuno —</option>
    <?php foreach ($subjects as $s): ?>
    <option value="<?= (int)$s['id'] ?>"><?= e($s['class_label']) ?> — <?= e($s['name']) ?></option>
    <?php endforeach; ?>
  </select>
</form>
<?php else: $hasPro = has_active_subscription($user, (int)$subject['class_id'], (int)$subject['id']); ?>
<h2 style="font-size:30px;margin-top:6px"><?= e($subject['class_label']) ?> — <?= e($subject['name']) ?></h2>
<div class="meta-pills"><span class="meta-pill"><?= array_sum($counts) ?> ready tests</span><span class="meta-pill">Chapter-wise se full book tak</span><span class="meta-pill">Answer key ke saath</span></div>
<div class="tabs">
  <a class="active" href="subject.php?id=<?= (int)$subject['id'] ?>">Tests</a>
  <a href="syllabus.php?subject_id=<?= (int)$subject['id'] ?>">Syllabus Division</a>
  <a href="mcq-bank.php?subject_id=<?= (int)$subject['id'] ?>">MCQ Bank</a>
  <a href="make-test.php?subject_id=<?= (int)$subject['id'] ?>">Create your own</a>
  <?php if (!$hasPro): ?><a href="<?= e(go_pro_url((int)$subject['class_id'])) ?>">Go Pro</a><?php endif; ?>
</div>
<div class="cat-tabs">
  <a class="<?= $category === '' ? 'active' : '' ?>" href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>">Sab (<?= array_sum($counts) ?>)</a>
  <?php foreach ($categories as $cat): ?>
  <a class="<?= $category === $cat ? 'active' : '' ?>" href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>&category=<?= e($cat) ?>"><?= e($catLabels[$cat]) ?> (<?= (int)($counts[$cat] ?? 0) ?>)</a>
  <?php endforeach; ?>
</div>

<?php if (!$tests): ?>
<div class="empty-state">
  <h3>Is category mein abhi ready tests nahi hain</h3>
  <p>Upar se doosri category chuno, ya chapters chun kar apna test khud banao.</p>
  <a class="btn" href="make-test.php?subject_id=<?= (int)$subject['id'] ?>">Apna test banao</a>
  <?php if (($user['role'] ?? '') === 'admin'): ?><p class="empty-state-admin">Admin: phpMyAdmin mein <b>database/update-2026-12-12.sql</b> import karo — sab subjects ke ready tests ban jayenge.</p><?php endif; ?>
</div>
<?php else:
  $grouped = [];
  foreach ($tests as $t) $grouped[$t['category']][] = $t;
  foreach ($categories as $cat): if (empty($grouped[$cat])) continue; ?>
<div class="section-title"><h2><?= e($catLabels[$cat]) ?> tests</h2><p><?= count($grouped[$cat]) ?> tests</p></div>
<div class="list-grid">
<?php foreach ($grouped[$cat] as $t): $open = can_access_ready_test($user, $t, (int)$subject['class_id']);
  $chIds = json_decode($t['chapter_ids_json'] ?? '[]', true); $chIds = is_array($chIds) ? array_map('intval', $chIds) : []; $chCount = count($chIds);
  $chNums = array_values(array_filter(array_map(function ($id) use ($chapterNumbers) { return $chapterNumbers[$id] ?? null; }, $chIds)));
  $smartOut = $smart && $chIds && !smart_filter_chapter_ids($smart, $chIds);
  if ($cat === 'chapter' && $chNums) { $box = (string)$chNums[0]; $boxTitle = 'Chapter ' . $chNums[0]; }
  elseif ($cat === 'two_chapter' && count($chNums) >= 2) { $box = $chNums[0] . '-' . $chNums[1]; $boxTitle = 'Chapters ' . $box; }
  elseif ($cat === 'quarter') { $box = 'Qtr'; $boxTitle = 'Quarter book'; }
  elseif ($cat === 'half') { $box = 'Half'; $boxTitle = 'Half book'; }
  elseif ($cat === 'full') { $box = 'Full'; $boxTitle = 'Full book'; }
  else { $box = $chCount ? (string)$chCount : '&#128196;'; $boxTitle = $catLabels[$cat]; } ?>
<div class="list-card">
  <span class="ch-num<?= strlen(strip_tags($box)) > 2 ? ' small' : '' ?>" title="<?= e($boxTitle) ?>"><?= $box ?></span>
  <div class="lc-main" style="flex:1">
    <div class="lc-title"><?= e($t['title']) ?></div>
    <div class="lc-meta"><?= e($catLabels[$cat]) ?><?= $chCount ? ' · ' . $chCount . ' chapter' . ($chCount > 1 ? 's' : '') : '' ?><?= !empty($t['total_marks']) ? ' · ' . (int)$t['total_marks'] . ' marks' : '' ?><?= !empty($t['time_minutes']) ? ' · ' . (int)$t['time_minutes'] . ' min' : '' ?><?= !empty($t['pattern_name']) ? ' · ' . e($t['pattern_name']) : '' ?></div>
  </div>
  <div class="lc-side">
    <?php if ($smartOut): ?><span class="badge smart-out" title="<?= e(smart_label($smart)) ?>: ye chapter board exam mein nahi">Smart <?= (int)$smart['year'] ?> mein nahi</span><?php endif; ?>
    <?php if (!empty($t['is_free'])): ?><span class="badge free">Free</span>
    <?php elseif ($open): ?><span class="badge pro">Pro — unlocked</span>
    <?php else: ?><span class="badge lock">Pro</span><?php endif; ?>
    <?php if ($open): ?><a class="btn small" href="ready-test.php?id=<?= (int)$t['id'] ?>">View</a>
    <?php else: ?><a class="btn small amber" href="<?= e(go_pro_url((int)$subject['class_id'])) ?>">&#128274; Go Pro</a><?php endif; ?>
  </div>
</div>
<?php endforeach; ?></div><?php endforeach; endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
