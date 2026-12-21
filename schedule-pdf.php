<?php
// My Ready Schedule (waqax #24): ek saved schedule ke saare tests ek PDF mein — cover (dates ki list) + har test ka paper.
// Sirf owner/admin, aur us class ki active subscription (server-side). Koi DB write nahi (generated_papers row nahi banti).
require_once __DIR__ . '/includes/paper.php';
$base = ''; $pageTitle = 'Schedule — saare tests';
$pdo = db(); $user = current_user();
$id = (int)($_GET['id'] ?? 0);
$medium = paper_medium_from_request();
$answerKey = !empty($_GET['answer_key']);
$saved = null;
if ($pdo && $id) {
    try {
        $st = $pdo->prepare('SELECT s.*, c.label AS class_label FROM schedules s JOIN classes c ON c.id = s.class_id WHERE s.id = ?');
        $st->execute([$id]); $saved = $st->fetch() ?: null;
    } catch (Throwable $ex) { $saved = null; }
}

include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
if (!$user) {
    echo '<div class="alert err">Schedule ke tests dekhne ke liye <a href="login.php">log in</a> karo.</div>';
    include __DIR__ . '/includes/footer.php'; exit;
}
// Doosre ka schedule = "nahi mila" (id se andaza na lage ke maujood hai).
if (!$saved || (($user['role'] ?? '') !== 'admin' && (int)($saved['user_id'] ?? 0) !== (int)$user['id'])) {
    echo '<div class="alert err">Schedule nahi mila. <a href="my-schedule.php">My Ready Schedule</a></div>';
    include __DIR__ . '/includes/footer.php'; exit;
}
$classId = (int)$saved['class_id'];
if (!has_active_subscription($user, $classId)) { ?>
<section class="ms-page">
  <div class="ms-empty">
    <span class="ms-empty-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="5" y="10.5" width="14" height="10" rx="2.5"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></svg></span>
    <h2>Saare tests ek PDF — Pro</h2>
    <p><?= e($saved['class_label']) ?> ka Pro lo: schedule ke har test ka paper aapke institute ke naam ke saath ek hi PDF mein.</p>
    <div class="ms-empty-act"><a class="btn red" href="<?= e(go_pro_url($classId)) ?>">Go Pro — <?= e($saved['class_label']) ?></a>
      <a class="btn ghost" href="schedule.php?id=<?= (int)$saved['id'] ?>">Sirf schedule dekho</a></div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; exit; }

$rows = json_decode((string)($saved['schedule_json'] ?? '[]'), true);
$rows = is_array($rows) ? array_values($rows) : [];
$papers = []; $skipped = []; $locked = []; $subjects = [];
// Purane saved schedules (waqax #24 se pehle) mein ready_test_id nahi: class + subject naam + test title se dhoondo.
$find = $pdo->prepare('SELECT rt.id FROM ready_tests rt JOIN subjects s ON s.id = rt.subject_id
    WHERE s.class_id = ? AND s.name = ? AND rt.title = ? ORDER BY rt.sort_order, rt.id LIMIT 1');
foreach ($rows as $i => $r) {
    if (!is_array($r)) continue;
    $rtId = (int)($r['ready_test_id'] ?? 0);
    if (!$rtId && !array_key_exists('ready_test_id', $r)) {
        $find->execute([$classId, (string)($r['subject'] ?? ''), (string)($r['test'] ?? '')]);
        $rtId = (int)($find->fetchColumn() ?: 0);
    }
    $test = $rtId ? ready_test_row($pdo, $rtId) : null;
    if (!$test || (int)$test['class_id'] !== $classId) { $skipped[] = $r; continue; }
    $sid = (int)$test['subject_id'];
    // Institute teacher ki subject hadd: na-ijazat subject ka paper PDF mein nahi.
    if (!has_active_subscription($user, $classId, $sid)) { $locked[] = $r; continue; }
    if (!array_key_exists($sid, $subjects)) $subjects[$sid] = fetch_subject($pdo, $sid);
    if (!$subjects[$sid]) { $skipped[] = $r; continue; }
    $b = ready_test_build($pdo, $test, $subjects[$sid], true);
    if (!$b['questions']) { $skipped[] = $r; continue; }
    $papers[] = ['n' => $i + 1, 'row' => $r, 'test' => $test, 'subject' => $subjects[$sid], 'b' => $b];
}

$dateText = function (array $r): string {
    $t = DateTimeImmutable::createFromFormat('Y-m-d', (string)($r['date'] ?? ''));
    return $t ? $t->format('D, j M Y') : (string)($r['date'] ?? '');
};
$first = $rows ? $dateText($rows[0]) : '';
$last = $rows ? $dateText($rows[count($rows) - 1]) : '';
$instName = trim((string)($user['institute_name'] ?? '')) ?: (string)($user['name'] ?? '');
$self = 'schedule-pdf.php?id=' . (int)$saved['id'];
$mediums = ['dual' => 'Dual', 'english' => 'English', 'urdu' => 'Urdu'];
?>
<div class="sp-root">
<div class="es-top no-print">
  <a class="es-top-btn" href="my-schedule.php?class_id=<?= $classId ?>" aria-label="Wapas: My Ready Schedule">&lsaquo;</a>
  <span class="es-top-text"><small>MY READY SCHEDULE · <?= e(mb_strtoupper((string)$saved['class_label'])) ?></small><b><?= e($saved['title']) ?></b></span>
</div>

<div class="sp-info no-print">
  <span class="sp-info-text"><b><?= count($papers) ?> test papers</b><?= $first ? ' · ' . e($first) . ($last !== $first ? ' – ' . e($last) : '') : '' ?></span>
  <span class="segmented" role="group" aria-label="Medium">
    <?php foreach ($mediums as $k => $lbl): ?><a class="<?= $medium === $k ? 'active' : '' ?>" href="<?= e($self . '&medium=' . $k . ($answerKey ? '&answer_key=1' : '')) ?>"><?= e($lbl) ?></a><?php endforeach; ?>
  </span>
  <a class="btn small ghost sp-key<?= $answerKey ? ' active' : '' ?>" href="<?= e($self . '&medium=' . $medium . ($answerKey ? '' : '&answer_key=1')) ?>" aria-pressed="<?= $answerKey ? 'true' : 'false' ?>"><?= $answerKey ? '&#10003; Answer key' : 'Answer key' ?></a>
</div>
<?php if ($locked): ?>
<div class="alert no-print sp-skip"><b><?= count($locked) ?> test<?= count($locked) === 1 ? '' : 's' ?> aapke account ke subjects mein nahi</b> (institute ne ye subject aapko nahi diya), PDF mein shamil nahi.</div>
<?php endif; ?>
<?php if ($skipped): ?>
<div class="alert no-print sp-skip"><b><?= count($skipped) ?> test<?= count($skipped) === 1 ? '' : 's' ?> ka ready paper nahi mila</b> (schedule mein sirf naam hai), PDF mein shamil nahi:
  <?= e(implode(' · ', array_map(fn($r) => (string)($r['subject'] ?? '') . ' — ' . (string)($r['test'] ?? ''), array_slice($skipped, 0, 6)))) ?><?= count($skipped) > 6 ? ' …' : '' ?></div>
<?php endif; ?>

<div class="sp-book">
  <div class="paper sp-cover">
    <?php if (!empty($user['logo_path'])): ?><p class="sp-cover-logo"><img src="<?= e($user['logo_path']) ?>" alt=""></p><?php endif; ?>
    <h2><?= e($instName) ?></h2>
    <?php if (!empty($user['address']) || !empty($user['phone'])): ?><p class="sp-cover-line"><?= e(trim(($user['address'] ?? '') . ' ' . ($user['phone'] ?? ''))) ?></p><?php endif; ?>
    <h3><?= e($saved['title']) ?></h3>
    <p class="sp-cover-line"><?= e($saved['class_label']) ?> · <?= count($rows) ?> tests<?= $first ? ' · ' . e($first) . ($last !== $first ? ' – ' . e($last) : '') : '' ?></p>
    <table class="sp-table">
      <thead><tr><th>#</th><th>Date</th><th>Subject</th><th>Test</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $i => $r): if (!is_array($r)) continue; ?>
        <tr><td><?= $i + 1 ?></td><td><?= e($dateText($r)) ?></td><td><?= e((string)($r['subject'] ?? '')) ?></td><td><?= e((string)($r['test'] ?? '')) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php foreach ($papers as $p): $t = $p['test']; $b = $p['b']; ?>
  <section class="sp-paper" aria-label="Test <?= (int)$p['n'] ?>">
    <p class="sp-paper-label no-print"><b>Test <?= (int)$p['n'] ?></b> · <?= e($dateText($p['row'])) ?> · <?= e($p['subject']['name']) ?></p>
    <?php render_paper([
        'subject' => $p['subject'], 'user' => $user, 'title' => $t['title'],
        'mcqs' => $b['parts']['mcqs'], 'shorts' => $b['parts']['shorts'], 'longs' => $b['parts']['longs'], 'others' => $b['parts']['others'],
        'total_marks' => $b['total_marks'], 'time' => $b['time'], 'medium' => $medium,
        'answer_key' => $answerKey, 'code' => 'RT-' . (int)$t['id'], 'watermarked' => false,
        'attempt_note' => trim($b['attempt_note']), 'bubble_sheet' => true,
        'syllabus_line' => category_label((string)($t['category'] ?? '')) . ' test · ' . $dateText($p['row'])
            . ($b['smart_on'] ? ' · ' . smart_label($b['smart']) : ''),
        'short_attempt' => (int)($t['short_attempt'] ?? 0), 'short_total' => (int)($t['short_total'] ?? 0),
        'long_attempt' => (int)($t['long_attempt'] ?? 0), 'long_total' => (int)($t['long_total'] ?? 0),
    ]); ?>
  </section>
  <?php endforeach; ?>
</div>

<div class="es-bottom no-print sp-bottom">
  <span class="es-bottom-info"><b><?= count($papers) ?> tests ek PDF</b><small><?= e($mediums[$medium]) ?><?= $answerKey ? ' · answer key' : '' ?> · cover + har test</small></span>
  <button class="btn red" type="button" id="sp-download"<?= $papers ? '' : ' disabled' ?>>Download PDF</button>
</div>
</div>
<script src="assets/js/print-flow.js"></script>
<script>
(function () {
  var b = document.getElementById('sp-download');
  if (!b) return;
  b.addEventListener('click', function () {
    var go = function () { setTimeout(function () { window.print(); }, 60); };
    if (window.TSPrint) TSPrint.making(go); else go();
  });
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
