<?php
require_once __DIR__ . '/includes/paper.php';
$base = ''; $pageTitle = 'Test Schedule';
$pdo = db(); $user = current_user();
$error = null; $warnings = []; $schedule = null; $scheduleTitle = ''; $savedNewId = 0;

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
    echo '<p class="no-print"><a href="my-schedule.php">My Ready Schedule</a> · <a href="schedule.php">Schedule Generator</a> · <button class="btn" onclick="window.print()">Print / Save as PDF</button>'
        . ' <a class="btn ghost" href="schedule-pdf.php?id=' . (int)$saved['id'] . '">Saare tests ek PDF</a></p>';
    echo '<div class="sg-sheet">';
    render_schedule($rows, $user, ($saved['title'] ?: 'Test Schedule') . ' — ' . $saved['class_label']);
    echo '</div>';
    include __DIR__ . '/includes/footer.php'; exit;
}

// ---- Schedule banao (waqax #10): chooser Ready | Manual → 1 Dates → 2 Pattern → 3 Subjects → schedule ----
// Har din ek test. Sirf asal ready tests (har row ka ready_test_id) — koi naqli test naam nahi.
$SC_PATTERNS = [
    'chapter'     => ['Chapter-wise → Half → Full', ['chapter', 'half', 'full'], 'Har chapter ka test, phir half book, phir full book.'],
    'two_chapter' => ['Two chapters → Half → Full', ['two_chapter', 'half', 'full'], 'Do do chapters ke tests, phir half book, phir full book.'],
    'quarter'     => ['Quarter → Half → Full', ['quarter', 'half', 'full'], 'Quarter book, phir half book, phir full book.'],
    'sendup'      => ['Half & Full (send-up)', ['half', 'full'], 'Board se pehle send-up: half book aur full book.'],
];
// Pakistan ki fixed-date gazetted chhuttiyan (Eid wagaira chaand par — woh "aur chhuttiyan" mein likho).
$SC_HOLIDAYS = ['12-25' => 'Quaid Day / Christmas · 25 Dec', '02-05' => 'Kashmir Day · 5 Feb', '03-23' => 'Pakistan Day · 23 Mar',
    '05-01' => 'Labour Day · 1 May', '05-28' => 'Youm-e-Takbeer · 28 May', '08-14' => 'Independence Day · 14 Aug', '11-09' => 'Iqbal Day · 9 Nov'];
$mode = in_array($_POST['mode'] ?? $_GET['mode'] ?? '', ['ready', 'manual'], true) ? (string)($_POST['mode'] ?? $_GET['mode']) : '';

// Class ke ready tests: [subject_id][category][] (sort_order se)
$scTests = [];
if ($pdo && $classRow) {
    $st = $pdo->prepare("SELECT rt.id, rt.subject_id, rt.category, rt.title FROM ready_tests rt JOIN subjects s ON s.id = rt.subject_id
        WHERE s.class_id = ? AND rt.category IN ('chapter','two_chapter','quarter','half','full') ORDER BY rt.subject_id, rt.sort_order, rt.id");
    $st->execute([$classId]);
    foreach ($st->fetchAll() as $t) $scTests[(int)$t['subject_id']][(string)$t['category']][] = $t;
}
$scCounts = [];
foreach ($subjects as $s) foreach ($SC_PATTERNS as $pk => $p) {
    $n = 0; foreach ($p[1] as $cat) $n += count($scTests[(int)$s['id']][$cat] ?? []);
    $scCounts[(int)$s['id']][$pk] = $n;
}

function sc_date(?string $raw): ?DateTimeImmutable {
    $raw = trim((string)$raw);
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $raw);
    return ($d && $d->format('Y-m-d') === $raw) ? $d : null;
}

$sgf = [ // form values (POST par wahi wapas)
    'start' => (string)($_POST['start_date'] ?? date('Y-m-d')), 'end' => (string)($_POST['end_date'] ?? ''),
    'sun' => $_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($_POST['skip_sundays']), 'sat' => !empty($_POST['skip_saturdays']),
    'preset' => $_SERVER['REQUEST_METHOD'] !== 'POST' ? array_keys($SC_HOLIDAYS) : array_values(array_intersect(array_keys($SC_HOLIDAYS), (array)($_POST['preset'] ?? []))),
    'vac_from' => (string)($_POST['vac_from'] ?? ''), 'vac_to' => (string)($_POST['vac_to'] ?? ''),
    'holidays' => (string)($_POST['holidays'] ?? ''), 'pattern' => isset($SC_PATTERNS[$_POST['pattern'] ?? '']) ? (string)$_POST['pattern'] : 'chapter',
    'subjects' => $_SERVER['REQUEST_METHOD'] !== 'POST' ? array_map(fn($s) => (int)$s['id'], $subjects) : array_map('intval', (array)($_POST['subject_ids'] ?? [])),
    'title' => (string)($_POST['title'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate']) && $pdo && $classRow && $mode) {
    csrf_check();
    $start = sc_date($sgf['start']);
    $end = $mode === 'manual' ? sc_date($sgf['end']) : null;
    $selected = [];
    foreach ($subjects as $s) if (in_array((int)$s['id'], $sgf['subjects'], true)) $selected[] = $s;
    $off = []; // chhuttiyan: Y-m-d => true
    $vf = sc_date($sgf['vac_from']); $vt = sc_date($sgf['vac_to']);
    if ($sgf['vac_from'] !== '' || $sgf['vac_to'] !== '') {
        if (!$vf || !$vt || $vt < $vf || $vf->diff($vt)->days > 120) $warnings[] = 'Vacation ki dates theek nahi (from ≤ to, 120 din tak) — vacation skip nahi hui.';
        else for ($d = $vf; $d <= $vt; $d = $d->modify('+1 day')) $off[$d->format('Y-m-d')] = true;
    }
    foreach (preg_split('/[\s,]+/', $sgf['holidays'], -1, PREG_SPLIT_NO_EMPTY) as $h) {
        $hd = sc_date($h);
        if ($hd) $off[$hd->format('Y-m-d')] = true;
        else $warnings[] = 'Chhutti ki date samajh nahi aayi, skip kar di: ' . $h . ' (YYYY-MM-DD)';
    }
    $isOff = function (DateTimeImmutable $d) use ($sgf, &$off): bool {
        $n = $d->format('N');
        return ($sgf['sun'] && $n === '7') || ($sgf['sat'] && $n === '6') || isset($off[$d->format('Y-m-d')])
            || in_array($d->format('m-d'), $sgf['preset'], true);
    };
    if (!$selected) $error = 'Kam se kam ek subject chuno.';
    elseif (!$start) $error = 'Start date theek chuno.';
    elseif ($mode === 'manual' && (!$end || $end < $start)) $error = 'End date theek chuno (start ke baad).';
    elseif ($mode === 'manual' && $start->diff($end)->days > 400) $error = 'Schedule 400 din se lamba nahi ho sakta.';
    else {
        // Queue: har stage mein subjects bari bari (sab ka pehla test, phir sab ka doosra ...)
        $queue = [];
        foreach ($SC_PATTERNS[$sgf['pattern']][1] as $cat) {
            $max = 0; foreach ($selected as $s) $max = max($max, count($scTests[(int)$s['id']][$cat] ?? []));
            for ($k = 0; $k < $max; $k++) foreach ($selected as $s) {
                $t = $scTests[(int)$s['id']][$cat][$k] ?? null;
                if ($t) $queue[] = [$s, $t];
            }
        }
        $noTests = array_values(array_filter($selected, fn($s) => ($scCounts[(int)$s['id']][$sgf['pattern']] ?? 0) === 0));
        if (!$queue) $error = 'Chune hue subjects mein is pattern ke ready tests abhi nahi hain. Doosra pattern ya subject chuno.';
        else {
            $rows = []; $cursor = $start; $guard = 0;
            foreach ($queue as [$s, $t]) {
                while ($isOff($cursor) && $guard++ < 2000) $cursor = $cursor->modify('+1 day');
                $rows[] = ['date' => $cursor->format('Y-m-d'), 'day' => $cursor->format('l'), 'subject' => $s['name'],
                    'test' => $t['title'], 'category' => category_label((string)$t['category']),
                    // waqax #24: My Ready Schedule ke "saare tests ek PDF" ke liye
                    'ready_test_id' => (int)$t['id'], 'subject_id' => (int)$s['id']];
                $cursor = $cursor->modify('+1 day');
            }
            $lastDate = $rows[count($rows) - 1]['date'];
            if ($mode === 'manual' && $lastDate > $end->format('Y-m-d')) {
                $avail = 0; for ($d = $start; $d <= $end; $d = $d->modify('+1 day')) if (!$isOff($d)) $avail++;
                $error = 'Is pattern ko ' . count($rows) . ' test days chahiye, aap ki dates mein sirf ' . $avail . ' hain. End date aage karo, chhuttiyan kam karo ya kam subjects chuno.';
            } else {
                foreach ($noTests as $s) $warnings[] = $s['name'] . ' ke is pattern ke ready tests abhi nahi — schedule mein shamil nahi.';
                $schedule = $rows;
                $scheduleTitle = trim($sgf['title']) ?: ($classRow['label'] . ' Test Schedule — ' . $SC_PATTERNS[$sgf['pattern']][0]);
                $scheduleTitle = mb_substr($scheduleTitle, 0, 200);
                if ($user) {
                    try {
                        $st = $pdo->prepare('INSERT INTO schedules (user_id,class_id,title,start_date,category,skip_sundays,holidays_json,subject_ids_json,schedule_json) VALUES (?,?,?,?,?,?,?,?,?)');
                        $st->execute([(int)$user['id'], $classId, $scheduleTitle, $start->format('Y-m-d'), $sgf['pattern'], $sgf['sun'] ? 1 : 0,
                            json_encode(['preset' => $sgf['preset'], 'saturday' => $sgf['sat'], 'dates' => array_keys($off)]),
                            json_encode(array_map(fn($s) => (int)$s['id'], $selected)), json_encode($rows)]);
                        $savedNewId = (int)$pdo->lastInsertId();
                        $warnings[] = 'Schedule save ho gaya — My Ready Schedule mein milega.';
                    } catch (Throwable $ex) {
                        $warnings[] = 'Schedule ban gaya lekin save nahi hua. Pehle database/seed-phase2b.sql import karo, phir dobara banao.';
                    }
                } else {
                    $warnings[] = 'Guest: schedule print kar sakte ho; save ke liye log in karo.';
                }
            }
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
$self = 'schedule.php?class_id=' . $classId;
$fmt = function (string $ymd): string { $d = sc_date($ymd); return $d ? $d->format('D j M Y') : $ymd; };
?>
<section class="sg-page no-print">
  <?php $wiz = $mode && !$schedule && $classRow; // wizard mein upar patli bar hi title hai ?>
  <?php if (!$wiz): ?><p class="es-eyebrow">TEST SCHEDULE<?= $classRow ? ' · ' . e(mb_strtoupper((string)$classRow['label'])) : '' ?></p><?php endif; ?>
  <h1<?= $wiz ? ' class="sr-only"' : '' ?>><?= $schedule ? e($scheduleTitle) : ($wiz ? e($classRow['label']) . ' — ' . ($mode === 'ready' ? 'Ready schedule' : 'Manual schedule') : 'Test schedule banao') ?></h1>
  <?php if ($error): ?><div class="alert err" role="alert"><?= e($error) ?></div><?php endif; ?>
  <?php foreach ($warnings as $w): ?><div class="alert"><?= e($w) ?></div><?php endforeach; ?>

<?php if ($schedule): ?>
  <p class="sg-result-meta"><b><?= count($schedule) ?> tests</b> · <?= e($fmt($schedule[0]['date'])) ?> – <?= e($fmt($schedule[count($schedule) - 1]['date'])) ?></p>
  <div class="sg-result-act">
    <button class="btn red" type="button" onclick="window.print()">Print / PDF</button>
    <?php if ($savedNewId): ?><a class="btn" href="schedule-pdf.php?id=<?= $savedNewId ?>">Saare tests ek PDF</a> <a class="btn ghost" href="my-schedule.php?class_id=<?= $classId ?>">My Ready Schedule</a><?php endif; ?>
    <a class="btn ghost" href="<?= e($self) ?>">Naya schedule</a>
  </div>
</section>
<div class="sg-sheet"><?php render_schedule($schedule, $user, $scheduleTitle); ?></div>
<?php else: ?>
  <nav class="sg-classes" aria-label="Class">
    <?php foreach ($classes as $c): ?><a class="<?= (int)$c['id'] === $classId ? 'active' : '' ?>" href="schedule.php?class_id=<?= (int)$c['id'] ?><?= $mode ? '&amp;mode=' . e($mode) : '' ?>"<?= (int)$c['id'] === $classId ? ' aria-current="page"' : '' ?>><?= e($c['label']) ?></a><?php endforeach; ?>
  </nav>
<?php if (!$classRow): ?>
  <p>Class chuno.</p>
</section>
<?php elseif (!$mode): ?>
  <p class="es-choose-sub">Har din ek test, subjects bari bari, chhuttiyan chhor kar. Schedule print karo; log in ho to save bhi, aur Pro mein us ke saare tests ek PDF mein.</p>
  <div class="es-choose-grid sg-choose">
    <a class="es-choose-card" href="<?= e($self) ?>&amp;mode=ready">
      <span class="es-choose-ic sg-ic-ready" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="15" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4M8 14.5l2.5 2.5 5-5"/></svg></span>
      <span class="es-choose-text"><b>Ready schedule</b><small>Poora session · 4 patterns · aaj se shuru</small><span class="es-choose-pages">PDF</span></span>
      <span class="es-choose-arrow" aria-hidden="true">&rarr;</span>
    </a>
    <a class="es-choose-card" href="<?= e($self) ?>&amp;mode=manual">
      <span class="es-choose-ic sg-ic-manual" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="15" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4M8 15h3M13 15h3"/></svg></span>
      <span class="es-choose-text"><b>Manual schedule <span class="dash-tag">New</span></b><small>Apni start / end date, Saturday-Sunday, chhuttiyan</small><span class="es-choose-pages">Test days ginti</span></span>
      <span class="es-choose-arrow" aria-hidden="true">&rarr;</span>
    </a>
  </div>
  <?php if ($user): ?><p class="es-choose-note">Saved schedules class-wise aur saare tests ek PDF: <a href="my-schedule.php"><b>My Ready Schedule</b></a> (Pro).</p><?php endif; ?>
</section>
<?php else: ?>
</section>
<form method="post" class="sg-form no-print" id="sg-form" data-mode="<?= e($mode) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="class_id" value="<?= $classId ?>"><input type="hidden" name="mode" value="<?= e($mode) ?>">
  <div class="es-top">
    <a class="es-top-btn" href="<?= e($self) ?>" aria-label="Wapas: Ready ya Manual chuno">&lsaquo;</a>
    <span class="es-top-text"><small><?= e(mb_strtoupper((string)$classRow['label'])) ?> · TEST SCHEDULE</small><b><?= $mode === 'ready' ? 'Ready schedule' : 'Manual schedule' ?></b></span>
  </div>

  <section class="es-card sg-step" aria-labelledby="sg-h1">
    <h2 class="sg-step-h" id="sg-h1"><span>1</span>Dates</h2>
    <div class="sg-dates">
      <label>Pehla test<input type="date" name="start_date" id="sg-start" value="<?= e($sgf['start']) ?>" required></label>
      <?php if ($mode === 'manual'): ?><label>Aakhri din (full book tak)<input type="date" name="end_date" id="sg-end" value="<?= e($sgf['end']) ?>" required></label><?php endif; ?>
    </div>
    <div class="sg-offs">
      <label class="sg-chip"><input type="checkbox" name="skip_sundays" value="1" id="sg-sun"<?= $sgf['sun'] ? ' checked' : '' ?>><span>Sunday off</span></label>
      <label class="sg-chip"><input type="checkbox" name="skip_saturdays" value="1" id="sg-sat"<?= $sgf['sat'] ? ' checked' : '' ?>><span>Saturday off</span></label>
    </div>
    <details class="sg-hol"<?= ($sgf['holidays'] !== '' || $sgf['vac_from'] !== '') ? ' open' : '' ?>>
      <summary>Chhuttiyan <small id="sg-hol-n"><?= count($sgf['preset']) ?> sarkari</small></summary>
      <div class="sg-offs">
        <?php foreach ($SC_HOLIDAYS as $md => $lbl): ?><label class="sg-chip"><input type="checkbox" name="preset[]" value="<?= e($md) ?>" data-sg-preset<?= in_array($md, $sgf['preset'], true) ? ' checked' : '' ?>><span><?= e($lbl) ?></span></label><?php endforeach; ?>
      </div>
      <div class="sg-dates">
        <label>Vacation se<input type="date" name="vac_from" id="sg-vf" value="<?= e($sgf['vac_from']) ?>"></label>
        <label>Vacation tak<input type="date" name="vac_to" id="sg-vt" value="<?= e($sgf['vac_to']) ?>"></label>
      </div>
      <label class="sg-more">Aur chhuttiyan (Eid wagaira, comma se: YYYY-MM-DD)<input name="holidays" id="sg-more" value="<?= e($sgf['holidays']) ?>" placeholder="2027-03-20, 2027-03-21"></label>
    </details>
    <?php if ($mode === 'manual'): ?><p class="sg-days" id="sg-days" aria-live="polite"></p><?php endif; ?>
  </section>

  <section class="es-card sg-step" aria-labelledby="sg-h2">
    <h2 class="sg-step-h" id="sg-h2"><span>2</span>Pattern</h2>
    <div class="sg-patterns" role="radiogroup" aria-labelledby="sg-h2">
      <?php foreach ($SC_PATTERNS as $pk => $p): ?>
      <label class="sg-pattern">
        <input type="radio" name="pattern" value="<?= e($pk) ?>"<?= $sgf['pattern'] === $pk ? ' checked' : '' ?>>
        <span class="sg-pattern-body"><b><?= e($p[0]) ?></b><small><?= e($p[2]) ?></small>
          <span class="sg-need" data-sg-need="<?= e($pk) ?>"></span></span>
      </label>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="es-card sg-step" aria-labelledby="sg-h3">
    <h2 class="sg-step-h" id="sg-h3"><span>3</span>Subjects <button type="button" class="sg-all" id="sg-all">Sab / koi nahi</button></h2>
    <div class="sg-subjects">
      <?php foreach ($subjects as $s): ?><label class="sg-chip"><input type="checkbox" name="subject_ids[]" value="<?= (int)$s['id'] ?>" data-sg-subject<?= in_array((int)$s['id'], $sgf['subjects'], true) ? ' checked' : '' ?>><span><?= e($s['name']) ?></span></label><?php endforeach; ?>
    </div>
    <label class="sg-more">Schedule ka naam (optional)<input name="title" maxlength="200" value="<?= e($sgf['title']) ?>" placeholder="<?= e($classRow['label']) ?> Test Schedule"></label>
  </section>

  <div class="es-bottom sg-bottom">
    <span class="es-bottom-info"><b id="sg-preview-n">—</b><small id="sg-preview-d">&nbsp;</small></span>
    <button class="btn red" type="submit" name="generate" value="1" id="sg-go">Schedule banao</button>
  </div>
</form>
<script type="application/json" id="sg-data"><?= json_encode(['counts' => $scCounts, 'mode' => $mode], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script>
(function () {
  var form = document.getElementById('sg-form'), dataEl = document.getElementById('sg-data');
  if (!form || !dataEl) return;
  var D = JSON.parse(dataEl.textContent), manual = D.mode === 'manual';
  var $ = function (id) { return document.getElementById(id); };
  var DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'], MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  function parse(v) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v || ''); return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null; }
  function ymd(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function nice(d) { return DAYS[d.getDay()] + ' ' + d.getDate() + ' ' + MON[d.getMonth()] + ' ' + d.getFullYear(); }
  function offTest() {
    var sun = $('sg-sun').checked, sat = $('sg-sat').checked, set = {}, preset = {};
    form.querySelectorAll('[data-sg-preset]:checked').forEach(function (c) { preset[c.value] = 1; });
    ($('sg-more').value || '').split(/[\s,]+/).forEach(function (h) { if (parse(h)) set[h] = 1; });
    var vf = parse($('sg-vf').value), vt = parse($('sg-vt').value);
    if (vf && vt && vt >= vf) for (var d = new Date(vf); d <= vt; d.setDate(d.getDate() + 1)) set[ymd(d)] = 1;
    return function (d) { var k = ymd(d); return (sun && d.getDay() === 0) || (sat && d.getDay() === 6) || set[k] || preset[k.slice(5)]; };
  }
  function update() {
    var subs = [].map.call(form.querySelectorAll('[data-sg-subject]:checked'), function (c) { return c.value; });
    var isOff = offTest(), start = parse($('sg-start').value), end = manual ? parse(($('sg-end') || {}).value) : null;
    var avail = null;
    if (manual && start && end && end >= start) {
      var all = 0, off = 0;
      for (var d = new Date(start); d <= end && all < 800; d.setDate(d.getDate() + 1)) { all++; if (isOff(d)) off++; }
      avail = all - off;
      $('sg-days').textContent = avail + ' test days · ' + all + ' din, ' + off + ' chhuttiyan';
    } else if (manual) $('sg-days').textContent = 'Start aur end date chuno — test days yahan ginay jayenge.';
    var picked = (form.querySelector('input[name="pattern"]:checked') || {}).value, needPicked = 0;
    form.querySelectorAll('[data-sg-need]').forEach(function (el) {
      var pk = el.getAttribute('data-sg-need'), n = 0;
      subs.forEach(function (s) { n += (D.counts[s] && D.counts[s][pk]) || 0; });
      if (pk === picked) needPicked = n;
      el.textContent = 'needs ' + n + ' days';
      el.classList.toggle('sg-need-bad', avail !== null && n > avail);
      el.classList.toggle('sg-need-ok', avail !== null && n > 0 && n <= avail);
    });
    $('sg-preview-n').textContent = needPicked + ' tests';
    var info = '';
    var noEnd = manual && !(start && end && end >= start);
    if (!subs.length) info = 'Kam se kam ek subject chuno';
    else if (!start) info = 'Pehle test ki date chuno';
    else if (noEnd) info = 'Aakhri din chuno (pehle test ke baad)';
    else if (needPicked) {
      var c = new Date(start), last = null, i = 0, guard = 0;
      while (i < needPicked && guard++ < 3000) { if (!isOff(c)) { last = new Date(c); i++; } c.setDate(c.getDate() + 1); }
      var first = new Date(start); guard = 0; while (isOff(first) && guard++ < 400) first.setDate(first.getDate() + 1);
      info = last ? nice(first) + ' – ' + nice(last) : '';
      if (avail !== null && needPicked > avail) info = (needPicked - avail) + ' test days kam hain — end date aage karo';
    } else info = 'Is pattern ke ready tests in subjects mein nahi';
    $('sg-preview-d').textContent = info;
    $('sg-go').disabled = !subs.length || !start || noEnd || !needPicked || (avail !== null && needPicked > avail);
    $('sg-hol-n').textContent = form.querySelectorAll('[data-sg-preset]:checked').length + ' sarkari';
  }
  form.addEventListener('input', update);
  form.addEventListener('change', update);
  $('sg-all').addEventListener('click', function () {
    var boxes = form.querySelectorAll('[data-sg-subject]'), on = [].some.call(boxes, function (b) { return !b.checked; });
    boxes.forEach(function (b) { b.checked = on; }); update();
  });
  update();
})();
</script>
<?php endif; ?>
<?php endif; ?>

<?php if ($user && $mySchedules && !$mode && !$schedule): ?>
<section class="sg-page no-print">
<h2>My Schedules</h2>
<table><tr><th>Title</th><th>Class</th><th>Start</th><th></th></tr>
<?php foreach ($mySchedules as $s): ?>
<tr><td><?= e($s['title']) ?></td><td><?= e($s['class_label']) ?></td><td><?= e($s['start_date']) ?></td>
<td><a href="schedule.php?id=<?= (int)$s['id'] ?>">Dekho / Print</a></td></tr>
<?php endforeach; ?></table>
</section>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
