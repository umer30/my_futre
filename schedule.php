<?php
require_once __DIR__ . '/includes/paper.php';
$base = ''; $pageTitle = 'Test Schedule Generator';
$pdo = db(); $user = current_user();
$error = null; $warnings = []; $schedule = null; $scheduleTitle = '';

$classes = [];
if ($pdo) {
    try { $classes = $pdo->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll(); }
    catch (Throwable $ex) { $classes = []; }
}
$classId = (int)($_POST['class_id'] ?? $_GET['class_id'] ?? ($classes[0]['id'] ?? 0));
$classRow = null; $subjects = [];
if ($pdo && $classId) {
    $st = $pdo->prepare('SELECT * FROM classes WHERE id = ?');
    $st->execute([$classId]); $classRow = $st->fetch() ?: null;
    if ($classRow) {
        $st = $pdo->prepare('SELECT * FROM subjects WHERE class_id = ? ORDER BY sort_order, name');
        $st->execute([$classId]); $subjects = $st->fetchAll();
    }
}

/** Render a schedule table (used for fresh + saved schedules). */
function render_schedule(array $rows, ?array $user, string $title): void {
    $instName = $user['institute_name'] ?? $user['name'] ?? 'Your Institute Name';
    ?>
<div class="paper">
  <?php if ($user && !empty($user['logo_path'])): ?><p style="text-align:center"><img src="<?= e($user['logo_path']) ?>" alt="logo" style="max-height:70px"></p><?php endif; ?>
  <h2><?= e($instName) ?></h2>
  <?php if ($user && (!empty($user['address']) || !empty($user['phone']))): ?><h3><?= e($user['address'] ?? '') ?> <?= e($user['phone'] ?? '') ?></h3><?php endif; ?>
  <h3><?= e($title) ?></h3>
  <table>
    <tr><th>#</th><th>Date</th><th>Day</th><th>Subject</th><th>Test</th><th>Category</th></tr>
    <?php foreach ($rows as $i => $r): ?>
    <tr>
      <td><?= $i + 1 ?></td><td><?= e($r['date']) ?></td><td><?= e($r['day']) ?></td>
      <td><?= e($r['subject']) ?></td><td><?= e($r['test']) ?></td><td><?= e($r['category']) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
    <?php
}

// View a saved schedule (owner or admin only).
$savedId = (int)($_GET['id'] ?? 0);
if ($savedId && $pdo) {
    include __DIR__ . '/includes/header.php';
    if (!$user) {
        echo '<div class="alert err">Saved schedule dekhne ke liye log in karo.</div>';
        include __DIR__ . '/includes/footer.php'; exit;
    }
    try {
        $st = $pdo->prepare('SELECT s.*, c.label AS class_label FROM schedules s JOIN classes c ON c.id = s.class_id WHERE s.id = ?');
        $st->execute([$savedId]); $saved = $st->fetch() ?: null;
    } catch (Throwable $ex) { $saved = null; }
    if (!$saved) {
        echo '<div class="alert err">Schedule nahi mila. Agar abhi Phase 2B import nahi kiya to pehle database/seed-phase2b.sql import karo.</div>';
        include __DIR__ . '/includes/footer.php'; exit;
    }
    if (($user['role'] ?? '') !== 'admin' && (int)($saved['user_id'] ?? 0) !== (int)$user['id']) {
        echo '<div class="alert err">Ye schedule aapke account ka nahi hai.</div>';
        include __DIR__ . '/includes/footer.php'; exit;
    }
    $rows = json_decode($saved['schedule_json'] ?? '[]', true) ?: [];
    echo '<p class="no-print"><a href="schedule.php">Schedule Generator</a> · <button class="btn" onclick="window.print()">Print / Save as PDF</button></p>';
    render_schedule($rows, $user, ($saved['title'] ?: 'Test Schedule') . ' — ' . $saved['class_label']);
    include __DIR__ . '/includes/footer.php'; exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate']) && $pdo && $classRow) {
    csrf_check();
    $subjectById = [];
    foreach ($subjects as $s) $subjectById[(int)$s['id']] = $s;
    $selected = [];
    foreach (array_unique(array_map('intval', is_array($_POST['subject_ids'] ?? null) ? $_POST['subject_ids'] : [])) as $sid) {
        if (isset($subjectById[$sid])) $selected[] = $subjectById[$sid];
    }
    $startRaw = trim(is_string($_POST['start_date'] ?? null) ? $_POST['start_date'] : '');
    $start = DateTimeImmutable::createFromFormat('Y-m-d', $startRaw);
    if ($start && $start->format('Y-m-d') !== $startRaw) $start = false; // reject overflow dates like 2026-02-31
    $category = in_array($_POST['category'] ?? '', ['chapter','two_chapter','quarter','half','full','mixed'], true)
        ? $_POST['category'] : 'chapter';
    $rounds = max(1, min(12, (int)($_POST['rounds'] ?? 3)));
    $skipSundays = !empty($_POST['skip_sundays']);
    $scheduleTitle = trim(is_string($_POST['title'] ?? null) ? $_POST['title'] : '') ?: ('Test Schedule — ' . $classRow['label']);
    $holidays = [];
    foreach (explode(',', (string)($_POST['holidays'] ?? '')) as $h) {
        $h = trim($h);
        if ($h === '') continue;
        $hd = DateTimeImmutable::createFromFormat('Y-m-d', $h);
        if ($hd && $hd->format('Y-m-d') === $h) $holidays[$h] = true;
        else $warnings[] = 'Holiday date samajh nahi aayi, skip kar di: ' . $h . ' (format YYYY-MM-DD rakho)';
    }

    if (!$selected) $error = 'Kam se kam ek subject tick karo.';
    elseif (!$start) $error = 'Start date theek select karo (YYYY-MM-DD).';
    else {
        // Deterministic: rounds outer loop, subjects in selected order inner loop,
        // one test per day, cursor skips Sundays (if ticked) and listed holidays.
        // Test label: next unused ready test of that subject+category, else chapter/category label.
        $cycle = ['chapter', 'two_chapter', 'quarter', 'half', 'full'];
        $usedReady = [];
        $rows = [];
        $cursor = $start;
        for ($round = 1; $round <= $rounds; $round++) {
            foreach ($selected as $subj) {
                while (($skipSundays && $cursor->format('N') === '7') || isset($holidays[$cursor->format('Y-m-d')])) {
                    $cursor = $cursor->modify('+1 day');
                }
                $cat = $category === 'mixed' ? $cycle[($round - 1) % count($cycle)] : $category;
                $label = null;
                $st = $pdo->prepare('SELECT id, title FROM ready_tests WHERE subject_id = ? AND category = ? ORDER BY sort_order, id');
                $st->execute([(int)$subj['id'], $cat]);
                foreach ($st->fetchAll() as $rt) {
                    if (!isset($usedReady[(int)$rt['id']])) {
                        $usedReady[(int)$rt['id']] = true;
                        $label = $rt['title'];
                        break;
                    }
                }
                if ($label === null) {
                    if ($cat === 'chapter') {
                        $st = $pdo->prepare('SELECT number, title_en FROM chapters WHERE subject_id = ? ORDER BY sort_order, number LIMIT 1 OFFSET ' . (int)($round - 1));
                        $st->execute([(int)$subj['id']]);
                        $ch = $st->fetch();
                        $label = $ch ? ('Chapter ' . (int)$ch['number'] . ' Test — ' . $ch['title_en'])
                                     : ($subj['name'] . ' Chapter Test ' . $round);
                    } else {
                        $label = $subj['name'] . ' ' . category_label($cat) . ' Test ' . $round;
                    }
                }
                $rows[] = [
                    'date' => $cursor->format('Y-m-d'),
                    'day' => $cursor->format('l'),
                    'subject' => $subj['name'],
                    'test' => $label,
                    'category' => category_label($cat),
                ];
                $cursor = $cursor->modify('+1 day');
            }
        }
        // Warn about subjects with no chapters/tests instead of silently fabricating.
        foreach ($selected as $subj) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM chapters WHERE subject_id=?');
            $st->execute([(int)$subj['id']]);
            if ((int)$st->fetchColumn() === 0) {
                $warnings[] = $subj['name'] . ' ke chapters abhi seed nahi hue — schedule mein sirf naam aaya hai. database/update-2026-12-12.sql import karo.';
            }
        }
        $schedule = $rows;
        if ($user) {
            try {
                $st = $pdo->prepare('INSERT INTO schedules (user_id,class_id,title,start_date,category,skip_sundays,holidays_json,subject_ids_json,schedule_json) VALUES (?,?,?,?,?,?,?,?,?)');
                $st->execute([(int)$user['id'], $classId, $scheduleTitle, $start->format('Y-m-d'), $category,
                    $skipSundays ? 1 : 0, json_encode(array_keys($holidays)),
                    json_encode(array_map(fn($s) => (int)$s['id'], $selected)), json_encode($rows)]);
                $warnings[] = 'Schedule save ho gaya hai (neeche My Schedules mein milega).';
            } catch (Throwable $ex) {
                $warnings[] = 'Schedule ban gaya lekin save nahi hua. Pehle database/seed-phase2b.sql import karo, phir dobara generate karo.';
            }
        } else {
            $warnings[] = 'Guest mode: schedule print kar sakte ho, save karne ke liye log in karo.';
        }
    }
}

$mySchedules = [];
if ($pdo && $user) {
    try {
        $st = $pdo->prepare('SELECT s.id, s.title, s.start_date, s.created_at, c.label AS class_label FROM schedules s JOIN classes c ON c.id = s.class_id WHERE s.user_id = ? ORDER BY s.id DESC LIMIT 20');
        $st->execute([(int)$user['id']]); $mySchedules = $st->fetchAll();
    } catch (Throwable $ex) { $mySchedules = []; }
}

include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
if ($error) echo '<div class="alert err no-print">' . e($error) . '</div>';
foreach ($warnings as $w) echo '<div class="alert no-print">' . e($w) . '</div>';
?>
<nav class="breadcrumb no-print"><a href="index.php">Home</a><span class="sep">/</span><span class="here">Test Schedule</span></nav>
<h1 class="no-print">Test Schedule Generator</h1>
<p class="no-print">Class aur subjects select karo, start date do — har din ek test, subjects bari bari, Sundays aur holidays skip (agar tick karo). Schedule print bhi hoga aur log in ho to save bhi.</p>

<form data-ajax-form method="get" class="no-print">
  <label for="f-class-id">Class</label>
  <select id="f-class-id" name="class_id" onchange="this.form.requestSubmit()">
    <?php foreach ($classes as $c): ?>
    <option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $classId ? 'selected' : '' ?>><?= e($c['label']) ?></option>
    <?php endforeach; ?>
  </select>
</form>

<?php if ($classRow): ?>
<form method="post" class="no-print">
<?= csrf_field() ?>
<input type="hidden" name="class_id" value="<?= (int)$classRow['id'] ?>">
<label for="f-title">Schedule title (optional)</label>
<input id="f-title" name="title" value="<?= e($_POST['title'] ?? '') ?>" placeholder="e.g. <?= e($classRow['label']) ?> Test Schedule — December">
<label>Subjects tick karo</label>
<?php foreach ($subjects as $s): ?>
<div><label style="font-weight:normal">
  <input type="checkbox" name="subject_ids[]" value="<?= (int)$s['id'] ?>"
    <?= in_array((int)$s['id'], array_map('intval', $_POST['subject_ids'] ?? []), true) ? 'checked' : '' ?>>
  <?= e($s['name']) ?>
</label></div>
<?php endforeach; ?>
<div class="grid">
  <div><label for="f-start-date">Start date</label><input id="f-start-date" type="date" name="start_date" value="<?= e($_POST['start_date'] ?? date('Y-m-d')) ?>" required></div>
  <div><label for="f-category">Test type / sequence</label>
    <select id="f-category" name="category">
      <?php foreach (['chapter'=>'Chapter-wise','two_chapter'=>'Two-chapter','quarter'=>'Quarter book','half'=>'Half book','full'=>'Full book','mixed'=>'Mixed sequence (chapter, two-chapter, quarter, half, full...)'] as $v => $label): ?>
      <option value="<?= e($v) ?>" <?= (($_POST['category'] ?? '') === $v) ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select></div>
  <div><label for="f-rounds">Rounds (har subject ke kitne tests)</label><input id="f-rounds" type="number" name="rounds" min="1" max="12" value="<?= e($_POST['rounds'] ?? 3) ?>"></div>
</div>
<label style="font-weight:normal"><input type="checkbox" name="skip_sundays" value="1" <?= ($_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($_POST['skip_sundays'])) ? 'checked' : '' ?>> Sundays skip karo</label>
<label for="f-holidays">Holidays (optional, comma se alag dates, YYYY-MM-DD)</label>
<input id="f-holidays" name="holidays" value="<?= e($_POST['holidays'] ?? '') ?>" placeholder="2026-12-25, 2027-01-01">
<p><button class="btn" type="submit" name="generate" value="1">Generate schedule</button></p>
</form>
<?php endif; ?>

<?php if ($schedule): ?>
<p class="no-print"><button class="btn" onclick="window.print()">Print / Save as PDF</button></p>
<?php render_schedule($schedule, $user, $scheduleTitle); ?>
<?php endif; ?>

<?php if ($user): ?>
<h2 class="no-print">My Schedules</h2>
<?php if (!$mySchedules): ?><p class="no-print">Abhi koi saved schedule nahi hai. Agar schedule save nahi ho raha to database/seed-phase2b.sql import karo.</p>
<?php else: ?><table class="no-print"><tr><th>Title</th><th>Class</th><th>Start</th><th>Saved</th><th></th></tr>
<?php foreach ($mySchedules as $s): ?>
<tr><td><?= e($s['title']) ?></td><td><?= e($s['class_label']) ?></td><td><?= e($s['start_date']) ?></td><td><?= e($s['created_at']) ?></td>
<td><a href="schedule.php?id=<?= (int)$s['id'] ?>">Dekho / Print</a></td></tr>
<?php endforeach; ?></table><?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
