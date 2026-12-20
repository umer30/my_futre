<?php
require_once __DIR__ . '/includes/paper.php';
$base = ''; $pageTitle = 'Syllabus Division';
$pdo = db(); $user = current_user();
$subjectId = (int)($_GET['subject_id'] ?? 0);
$subjects = []; $subject = null; $chapters = [];
if ($pdo) {
    try {
        $subjects = $pdo->query('SELECT s.*, c.label AS class_label FROM subjects s JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.sort_order')->fetchAll();
    } catch (Throwable $ex) { $subjects = []; }
    if ($subjectId) {
        $subject = fetch_subject($pdo, $subjectId);
        if ($subject) $chapters = fetch_chapters($pdo, $subjectId);
    }
}
include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
?>
<h1>Syllabus Division</h1>
<form method="get" class="no-print">
  <label for="f-subject-id">Subject select karo</label>
  <select id="f-subject-id" name="subject_id" onchange="this.form.submit()">
    <option value="0">— Subject chuno —</option>
    <?php foreach ($subjects as $s): ?>
    <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $subjectId ? 'selected' : '' ?>><?= e($s['class_label']) ?> — <?= e($s['name']) ?></option>
    <?php endforeach; ?>
  </select>
</form>

<?php if (!$subject): ?>
<p>Upar se subject select karo — har subject ki quarter / half / full-book syllabus division milegi.</p>
<?php else:
    // Grouping: syllabus_group column if set (quarter chapters, then half, then full),
    // cumulative sets Quarter = quarter group, Half = quarter+half, Full = all.
    // Fallback if no group is set: first quarter of chapters, first half, all.
    $hasGroups = false;
    foreach ($chapters as $ch) if (!empty($ch['syllabus_group'])) { $hasGroups = true; break; }
    if ($hasGroups) {
        $quarter = array_values(array_filter($chapters, fn($ch) => $ch['syllabus_group'] === 'quarter'));
        $halfExtra = array_values(array_filter($chapters, fn($ch) => $ch['syllabus_group'] === 'half'));
        $half = array_merge($quarter, $halfExtra);
        usort($half, fn($a, $b) => (int)$a['number'] <=> (int)$b['number']);
        $full = $chapters;
    } else {
        $n = count($chapters);
        $quarter = array_slice($chapters, 0, max(1, (int)ceil($n / 4)));
        $half = array_slice($chapters, 0, max(1, (int)ceil($n / 2)));
        $full = $chapters;
    }
    $sets = [
        ['Quarter book', 'quarter', $quarter],
        ['Half book', 'half', $half],
        ['Full book', 'full', $full],
    ];
?>
<nav class="breadcrumb"><a href="index.php">Home</a><span class="sep">/</span><a href="class.php?id=<?= (int)$subject['class_id'] ?>"><?= e($subject['class_label']) ?></a><span class="sep">/</span><a href="subject.php?id=<?= (int)$subject['id'] ?>"><?= e($subject['name']) ?></a><span class="sep">/</span><span class="here">Syllabus Division</span></nav>
<h2><?= e($subject['class_label']) ?> — <?= e($subject['name']) ?></h2>
<div class="tabs">
  <a href="subject.php?id=<?= (int)$subject['id'] ?>">Tests</a>
  <a class="active" href="syllabus.php?subject_id=<?= (int)$subject['id'] ?>">Syllabus Division</a>
  <a href="mcq-bank.php?subject_id=<?= (int)$subject['id'] ?>">MCQ Bank</a>
  <a href="make-test.php?subject_id=<?= (int)$subject['id'] ?>">Create your own</a>
</div>
<?php if (!$chapters): ?><div class="alert">Is subject ke chapters abhi seed nahi hue.</div><?php endif; ?>

<?php $smart = smart_syllabus($pdo, (int)$subject['id']);
if ($smart):
    $chById = [];
    foreach ($chapters as $ch) $chById[(int)$ch['id']] = $ch;
    $smartRows = function (array $ids) use ($smart, $chById): array {
        $rows = [];
        foreach ($ids as $cid) if (isset($chById[$cid])) $rows[] = [$chById[$cid], $smart['details'][$cid] ?? []];
        usort($rows, fn($a, $b) => (int)$a[0]['number'] <=> (int)$b[0]['number']);
        return $rows;
    }; ?>
<section class="smart-box" id="smart" aria-labelledby="smart-title">
  <div class="smart-head">
    <h2 id="smart-title"><?= e(smart_label($smart)) ?> <small>(ALP)</small></h2>
    <span class="badge smart-part">Board exam <?= (int)$smart['year'] ?></span>
  </div>
  <?php foreach ($smart['notes'] as $note): ?><p class="smart-note"><?= e($note) ?></p><?php endforeach; ?>
  <?php if ($smart['excluded']): ?>
  <h3>Ye chapters poore exam mein nahi</h3>
  <ul class="smart-list">
    <?php foreach ($smartRows(array_keys($smart['excluded'])) as [$ch, $details]): ?>
    <li><b>Chapter <?= (int)$ch['number'] ?>:</b> <?= e($ch['title_en']) ?><?php if ($details): ?> <span class="smart-detail"><?= e(implode(' ', $details)) ?></span><?php endif; ?></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <?php if ($smart['partial']): ?>
  <h3>In chapters ke ye topics aur exercise sawal exam mein nahi</h3>
  <div class="table-wrap"><table class="smart-table">
  <tr><th>Chapter</th><th>Excluded hissa</th></tr>
  <?php foreach ($smartRows(array_keys($smart['partial'])) as [$ch, $details]): ?>
  <tr><td><b><?= (int)$ch['number'] ?>.</b> <?= e($ch['title_en']) ?></td><td><?= e(implode(' ', $details)) ?></td></tr>
  <?php endforeach; ?>
  </table></div>
  <p class="hint">Question bank ke sawal topic ke hisaab se tagged nahi, is liye ye topics paper se khud nahi nikalte. Paper banane ke baad <b>Paper edit karo</b> se aise sawal badal sakte ho.</p>
  <?php endif; ?>
  <p class="smart-actions">
    <a class="btn small" href="make-test.php?subject_id=<?= (int)$subject['id'] ?>">Smart syllabus se test banao</a>
    <a class="btn small ghost" href="pairing-scheme.php?class_id=<?= (int)$subject['class_id'] ?>&subject_id=<?= (int)$subject['id'] ?>">Pairing scheme <?= (int)$smart['year'] ?></a>
  </p>
</section>
<?php endif; ?>

<?php foreach ($sets as [$label, $cat, $list]): if (!$list) continue; ?>
<h2><?= e($label) ?> — Chapters <?= $list ? e($list[0]['number']) . '–' . e($list[count($list) - 1]['number']) : '—' ?></h2>
<p><a class="btn small" href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>&category=<?= e($cat) ?>"><?= e($label) ?> ready tests dekho</a></p>
<table>
<tr><th>Chapter</th><th>Title</th><th>Group</th><th>Access</th><th></th></tr>
<?php foreach ($list as $ch): $open = can_access_chapter($user, $ch, (int)$subject['class_id']); ?>
<tr>
  <td><?= (int)$ch['number'] ?></td>
  <td><?= e($ch['title_en']) ?> <?= smart_chapter_badge($smart ?? null, (int)$ch['id']) ?><?php if (!empty($ch['title_ur'])): ?><div class="urdu"><?= e($ch['title_ur']) ?></div><?php endif; ?></td>
  <td><?= e($ch['syllabus_group'] ?? '—') ?></td>
  <td><?php if (!empty($ch['is_free'])): ?><span class="badge free">Free</span>
      <?php elseif ($open): ?><span class="badge pro">Pro — unlocked</span>
      <?php else: ?><span class="badge lock">Pro — locked</span><?php endif; ?></td>
  <td><?php if ($open): ?>
      <a href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>&category=chapter&chapter_id=<?= (int)$ch['id'] ?>">Chapter test</a> ·
      <a href="mcq-bank.php?subject_id=<?= (int)$subject['id'] ?>&chapter_id=<?= (int)$ch['id'] ?>">MCQ</a> ·
      <a href="make-test.php?subject_id=<?= (int)$subject['id'] ?>&chapter_id=<?= (int)$ch['id'] ?>">Test banao</a>
      <?php else: ?><a href="<?= e(go_pro_url((int)$subject['class_id'])) ?>">Go Pro</a><?php endif; ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php endforeach; ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
