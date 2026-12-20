<?php
require_once __DIR__ . '/includes/paper.php';
require_once __DIR__ . '/includes/pairing-schemes.php';
$base = ''; $pageTitle = 'Pairing Scheme';
$pdo = db(); $user = current_user();

function pairing_data(PDO $pdo, int $subjectId): ?array {
    $subject = fetch_subject($pdo, $subjectId);
    if (!$subject) return null;
    $st = $pdo->prepare(
        "SELECT ch.*,
            SUM(q.type = 'mcq') AS mcq_count,
            SUM(q.type = 'short') AS short_count,
            SUM(q.type = 'long') AS long_count,
            COALESCE(SUM(q.marks), 0) AS bank_marks
         FROM chapters ch
         LEFT JOIN questions q ON q.chapter_id = ch.id AND q.is_active = 1
         WHERE ch.subject_id = ?
         GROUP BY ch.id
         ORDER BY ch.sort_order, ch.number"
    );
    $st->execute([$subjectId]);
    $chapters = $st->fetchAll();
    $pattern = null;
    try {
        $st = $pdo->prepare("SELECT * FROM patterns WHERE subject_id = ? AND category = 'full' ORDER BY total_marks DESC LIMIT 1");
        $st->execute([$subjectId]);
        $pattern = $st->fetch() ?: null;
    } catch (Throwable $ex) { $pattern = null; }
    $totalBankMarks = 0.0;
    foreach ($chapters as $ch) $totalBankMarks += (float)$ch['bank_marks'];
    return ['subject' => $subject, 'chapters' => $chapters, 'pattern' => $pattern, 'total_bank_marks' => $totalBankMarks];
}

function pairing_chapter_title(array $ch, string $medium): string {
    if ($medium === 'urdu' && !empty($ch['title_ur'])) return (string)$ch['title_ur'];
    if ($medium === 'dual' && !empty($ch['title_ur'])) return $ch['title_en'] . ' — ' . $ch['title_ur'];
    return (string)$ch['title_en'];
}

function pairing_render_table(array $data, string $medium): void {
    $pattern = $data['pattern'];
    $totalMarks = $pattern ? (int)$pattern['total_marks'] : 0;
    echo '<table><tr><th>Ch</th><th>Chapter</th><th>MCQ bank</th><th>Short bank</th><th>Long bank</th>'
       . '<th>Estimated weightage</th>' . ($totalMarks > 0 ? '<th>Estimated marks (of ' . $totalMarks . ')</th>' : '') . '</tr>';
    foreach ($data['chapters'] as $ch) {
        $share = $data['total_bank_marks'] > 0 ? (float)$ch['bank_marks'] / $data['total_bank_marks'] : 0;
        echo '<tr><td>' . (int)$ch['number'] . '</td>'
           . '<td>' . e(pairing_chapter_title($ch, $medium)) . '</td>'
           . '<td>' . (int)($ch['mcq_count'] ?? 0) . '</td>'
           . '<td>' . (int)($ch['short_count'] ?? 0) . '</td>'
           . '<td>' . (int)($ch['long_count'] ?? 0) . '</td>'
           . '<td>' . e(number_format($share * 100, 1)) . '%</td>'
           . ($totalMarks > 0 ? '<td>' . e(number_format($share * $totalMarks, 1)) . '</td>' : '')
           . '</tr>';
    }
    echo '</table>';
}

function pairing_render_admin_table(array $scheme): void {
    foreach (pairing_group_rows($scheme['rows']) as $section => $rows) {
        $sectionMarks = 0.0;
        foreach ($rows as $row) $sectionMarks += (float)$row['marks'];
        echo '<section class="pairing-section">';
        echo '<div class="pairing-section-head"><h3>' . e($section) . '</h3>'
           . ($sectionMarks > 0 ? '<span class="pairing-marks-badge">' . e(pairing_marks_label($sectionMarks)) . ' marks</span>' : '')
           . '</div>';
        echo '<div class="pairing-q-grid">';
        foreach ($rows as $row) {
            echo '<article class="pairing-q-card">';
            echo '<div class="pairing-q-top"><span class="pairing-q-label">' . e($row['question_label']) . '</span>'
               . ((float)$row['marks'] > 0 ? '<span class="pairing-marks-badge">' . e(pairing_marks_label($row['marks'])) . ' marks</span>' : '')
               . '</div>';
            $chapters = trim((string)$row['chapters_text']);
            if ($chapters !== '') {
                $chips = preg_split('/\s*,\s*|\s+and\s+/i', $chapters, -1, PREG_SPLIT_NO_EMPTY) ?: [$chapters];
                echo '<div class="pairing-chips"><small>Chapters</small>';
                foreach ($chips as $chip) echo '<span class="pairing-chip">' . e(trim($chip)) . '</span>';
                echo '</div>';
            }
            if (trim((string)$row['attempt_rule']) !== '') {
                echo '<p class="pairing-attempt">' . e($row['attempt_rule']) . '</p>';
            }
            echo '</article>';
        }
        echo '</div></section>';
    }
}

function pairing_admin_line(array $scheme): string {
    $bits = [];
    if ((int)$scheme['total_marks'] > 0) $bits[] = 'Total ' . (int)$scheme['total_marks'] . ' marks';
    if (trim((string)$scheme['duration']) !== '') $bits[] = (string)$scheme['duration'];
    if ((int)$scheme['objective_marks'] > 0) $bits[] = 'Objective ' . (int)$scheme['objective_marks'];
    if ((int)$scheme['subjective_marks'] > 0) $bits[] = 'Subjective ' . (int)$scheme['subjective_marks'];
    return $bits ? implode(' · ', $bits) . '.' : '';
}

function pairing_pattern_line(?array $pattern): string {
    if (!$pattern) return 'Board pattern is subject ke liye abhi set nahi hai.';
    $bits = [];
    if ((int)$pattern['mcq_count'] > 0) $bits[] = 'MCQ ' . (int)$pattern['mcq_count'];
    if ((int)$pattern['short_attempt'] > 0) $bits[] = 'Short ' . (int)$pattern['short_attempt'] . ' of ' . (int)$pattern['short_total'];
    if ((int)$pattern['long_attempt'] > 0) $bits[] = 'Long ' . (int)$pattern['long_attempt'] . ' of ' . (int)$pattern['long_total'];
    if ((int)$pattern['total_marks'] > 0) $bits[] = 'Total ' . (int)$pattern['total_marks'] . ' marks';
    if ((int)$pattern['time_minutes'] > 0) $bits[] = (int)$pattern['time_minutes'] . ' minutes';
    return 'Full-book pattern: ' . implode(' · ', $bits) . '.';
}


function pairing_class_meta(array $class): array {
    $map = [
        '9'  => ['badge' => '9th', 'title' => '9th Class',  'sub' => 'SSC Part I · Matric',        'color' => 'c9'],
        '10' => ['badge' => '10th','title' => '10th Class', 'sub' => 'SSC Part II · Matric',       'color' => 'c10'],
        '11' => ['badge' => '1st', 'title' => '1st Year',   'sub' => 'HSSC Part I · Intermediate', 'color' => 'c11'],
        '12' => ['badge' => '2nd', 'title' => '2nd Year',   'sub' => 'HSSC Part II · Intermediate','color' => 'c12'],
    ];
    return $map[(string)($class['name'] ?? '')] ?? ['badge' => (string)($class['label'] ?? ''), 'title' => (string)($class['label'] ?? ''), 'sub' => 'Punjab Boards', 'color' => 'c9'];
}

function pairing_subject_meta(array $subject): array {
    $map = [
        'physics' => ['Ph', 's-blue'], 'chemistry' => ['Ch', 's-purple'],
        'biology' => ['Bi', 's-teal'], 'mathematics' => ['Ma', 's-orange'],
        'computer-science' => ['CS', 's-grey'], 'english' => ['En', 's-pink'],
        'urdu' => ['Ur', 's-grey'], 'islamiyat' => ['Is', 's-grey'],
        'tarjuma-tul-quran' => ['TQ', 's-green'], 'pakistan-studies' => ['PS', 's-teal'],
        'general-science' => ['GS', 's-orange'],
        'ethics' => ['Et', 's-grey'],
    ];
    $slug = (string)($subject['slug'] ?? '');
    if (isset($map[$slug])) return ['abbr' => $map[$slug][0], 'color' => $map[$slug][1]];
    $words = preg_split('/[^A-Za-z]+/', (string)($subject['name'] ?? 'S'), -1, PREG_SPLIT_NO_EMPTY) ?: ['S'];
    $abbr = count($words) > 1 ? strtoupper($words[0][0] . $words[1][0]) : ucfirst(strtolower(substr($words[0], 0, 2)));
    return ['abbr' => $abbr, 'color' => 's-grey'];
}

function pairing_duration_label(int $minutes): string {
    if ($minutes <= 0) return '';
    $h = intdiv($minutes, 60); $m = $minutes % 60;
    if ($h > 0 && $m === 0) return $h . ($h === 1 ? ' hour' : ' hours');
    if ($h > 0) return $h . 'h ' . $m . 'm';
    return $m . ' minutes';
}

// Printable pairing scheme: free = site mark ke saath, Pro = institute branding, baghair mark.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $subjectId = (int)($_POST['subject_id'] ?? 0);
    $medium = in_array($_POST['medium'] ?? '', ['dual', 'english', 'urdu'], true) ? $_POST['medium'] : 'dual';
    $data = ($pdo && $subjectId > 0) ? pairing_data($pdo, $subjectId) : null;
    if (!$data) {
        include __DIR__ . '/includes/header.php';
        echo '<h1>Pairing Scheme</h1><div class="alert err">Subject nahi mila.</div><p><a class="btn ghost" href="pairing-scheme.php">Wapas</a></p>';
        include __DIR__ . '/includes/footer.php';
        exit;
    }
    $subject = $data['subject'];
    $adminScheme = pairing_admin_scheme($pdo, (int)$subject['id']);
    $isPro = has_active_subscription($user, (int)$subject['class_id']);
    $pageTitle = $subject['class_label'] . ' — ' . $subject['name'] . ' — Pairing Scheme';
    $validUntil = setting('pro_valid_until', '31 July 2027');
    $sessionYear = preg_match('/(20\d{2})/', $validUntil, $m) ? $m[1] : '2027';
    $pattern = $data['pattern'];
    $totMcq = $totShort = $totLong = 0;
    foreach ($data['chapters'] as $ch) {
        $totMcq += (int)($ch['mcq_count'] ?? 0);
        $totShort += (int)($ch['short_count'] ?? 0);
        $totLong += (int)($ch['long_count'] ?? 0);
    }
    include __DIR__ . '/includes/header.php';
    echo '<div class="no-print" style="margin:16px 0"><button class="btn" type="button" id="pairing-download-open">Download PDF / Print</button> '
       . '<a class="btn ghost" href="pairing-scheme.php?class_id=' . (int)$subject['class_id'] . '&subject_id=' . (int)$subject['id'] . '&medium=' . e($medium) . '">Pairing Scheme par wapas</a>'
       . ($isPro ? '' : ' <a class="btn amber" href="' . e(go_pro_url((int)$subject['class_id'])) . '">Go Pro — apna naam/logo lagao</a>') . '</div>';
    echo '<div class="paper pairing-paper" id="pairing-sheet">';
    if (!$isPro) echo '<div class="pairing-watermark" aria-hidden="true">PaperSetter.pk</div>';
    // Institute header
    echo '<div class="pairing-sheet-head">';
    if ($isPro && $user && !empty($user['logo_path'])) {
        echo '<span class="pairing-sheet-logo"><img src="' . e($user['logo_path']) . '" alt="logo"></span>';
    } else {
        echo '<span class="pairing-sheet-logo pairing-sheet-logo-text">' . ($isPro ? 'Logo' : 'PS') . '</span>';
    }
    echo '<span class="pairing-sheet-inst">';
    if ($isPro) {
        $instName = $user['institute_name'] ?? $user['name'] ?? 'Your Institute Name';
        echo '<span class="pairing-sheet-name">' . e($instName) . '</span>';
        if ($user && (!empty($user['address']) || !empty($user['phone']))) {
            echo '<small>' . e(trim(($user['address'] ?? '') . ' ' . ($user['phone'] ?? ''))) . '</small>';
        }
    } else {
        echo '<span class="pairing-sheet-name">PaperSetter.pk</span><small>Punjab Board Test Series</small>';
    }
    echo '</span></div>';
    // Dark title bar + subject pill
    echo '<div class="pairing-sheet-title">' . e(strtoupper($subject['class_label'])) . ' PAIRING SCHEME ' . e($adminScheme ? (string)$adminScheme['session_year'] : $sessionYear) . ($adminScheme ? '' : ' (ESTIMATED)') . '</div>';
    echo '<p class="pairing-sheet-subject"><span>SUBJECT</span><b>' . e(strtoupper($subject['name'])) . '</b></p>';
    // Stat boxes (hamaray pattern / bank data se)
    $stats = [];
    if ($adminScheme && (int)$adminScheme['total_marks'] > 0) $stats[] = [(int)$adminScheme['total_marks'], 'TOTAL MARKS'];
    elseif ($pattern && (int)$pattern['total_marks'] > 0) $stats[] = [(int)$pattern['total_marks'], 'TOTAL MARKS'];
    if ($adminScheme && trim((string)$adminScheme['duration']) !== '') $stats[] = [(string)$adminScheme['duration'], 'TOTAL TIME'];
    if ($adminScheme && (int)($adminScheme['mcq_count'] ?? 0) > 0) {
        $stats[] = [(int)$adminScheme['mcq_count'] . ' MCQ · ' . (int)$adminScheme['mcq_marks'] . ' marks', 'OBJECTIVE'];
    } elseif ($adminScheme && (int)$adminScheme['objective_marks'] > 0) {
        $stats[] = [(int)$adminScheme['objective_marks'], 'OBJECTIVE'];
    }
    if ($adminScheme && (int)($adminScheme['short_total'] ?? 0) > 0) {
        $stats[] = [(int)$adminScheme['short_attempt'] . ' of ' . (int)$adminScheme['short_total']
            . ' · ' . pairing_marks_label((int)$adminScheme['short_attempt'] * (float)$adminScheme['short_marks_each']) . ' marks', 'SHORT QUESTIONS'];
    }
    if ($adminScheme && (int)($adminScheme['long_total'] ?? 0) > 0) {
        $stats[] = [(int)$adminScheme['long_attempt'] . ' of ' . (int)$adminScheme['long_total']
            . ' · ' . pairing_marks_label((int)$adminScheme['long_attempt'] * (float)$adminScheme['long_marks_each']) . ' marks', 'LONG QUESTIONS'];
    }
    if ($adminScheme && !(int)($adminScheme['short_total'] ?? 0) && (int)$adminScheme['subjective_marks'] > 0) {
        $stats[] = [(int)$adminScheme['subjective_marks'], 'SUBJECTIVE'];
    }
    if (!$adminScheme && $pattern && (int)$pattern['time_minutes'] > 0) $stats[] = [pairing_duration_label((int)$pattern['time_minutes']), 'TOTAL TIME'];
    if (!$adminScheme && $pattern && (int)$pattern['mcq_count'] > 0) $stats[] = [(int)$pattern['mcq_count'], 'MCQ IN PAPER'];
    if (!$adminScheme && $pattern && ((int)$pattern['short_attempt'] > 0 || (int)$pattern['long_attempt'] > 0)) {
        $stats[] = [(int)$pattern['short_attempt'] . ' short · ' . (int)$pattern['long_attempt'] . ' long', 'SUBJECTIVE'];
    }
    if (!$adminScheme) $stats[] = [count($data['chapters']), 'CHAPTERS'];
    echo '<div class="pairing-stats">';
    foreach ($stats as $stat) echo '<span class="pairing-stat"><b>' . e((string)$stat[0]) . '</b><small>' . e($stat[1]) . '</small></span>';
    echo '</div>';
    if ($adminScheme) {
        if (pairing_admin_line($adminScheme) !== '') echo '<p class="pairing-pattern-line">' . e(pairing_admin_line($adminScheme)) . '</p>';
        pairing_render_admin_table($adminScheme);
        if (trim((string)$adminScheme['note']) !== '') {
            echo '<div class="pairing-note"><b>Note:</b> ' . e($adminScheme['note']) . '</div>';
        }
    } else {
        echo '<p class="pairing-pattern-line">' . e(pairing_pattern_line($pattern)) . '</p>';
        pairing_render_table($data, $medium);
        echo '<div class="pairing-note"><b>Note:</b> Ye estimated / tajweez weightage hai, hamaray question bank aur pattern se hisaab ki gayi hai. '
           . 'Ye board ki official pairing scheme nahi hai aur board paper mein marks ki guarantee nahi deti.</div>';
    }
    // Totals bar
    if ($adminScheme) {
        $rowsMarks = 0.0;
        foreach ($adminScheme['rows'] as $row) $rowsMarks += (float)$row['marks'];
        echo '<div class="pairing-totals">'
           . '<span><small>QUESTIONS</small><b>' . count($adminScheme['rows']) . '</b></span>'
           . '<span><small>ROWS MARKS</small><b>' . e(pairing_marks_label($rowsMarks)) . '</b></span>'
           . '<span class="pairing-totals-main"><small>TOTAL MARKS</small><b>' . (int)$adminScheme['total_marks'] . '</b></span>'
           . '</div>';
    } else {
        echo '<div class="pairing-totals">'
           . '<span><small>MCQ BANK</small><b>' . $totMcq . '</b></span>'
           . '<span><small>SHORT BANK</small><b>' . $totShort . '</b></span>'
           . '<span><small>LONG BANK</small><b>' . $totLong . '</b></span>'
           . '<span class="pairing-totals-main"><small>CHAPTERS</small><b>' . count($data['chapters']) . '</b></span>'
           . '</div>';
    }
    if (!$isPro) {
        echo '<p class="pairing-mark">PaperSetter.pk · ' . e($subject['class_label']) . ' ' . e($subject['name'])
           . ' Pairing Scheme' . ($adminScheme ? '' : ' (Estimated)') . ' · Pro par institute ka naam, logo aur address</p>';
    } else {
        echo '<p class="pairing-mark">' . e($subject['class_label']) . ' ' . e($subject['name']) . ' Pairing Scheme' . ($adminScheme ? '' : ' (Estimated)') . '</p>';
    }
    echo '</div>';
    // Colour / Black & white download popup
    ?>
<div class="pairing-dl-backdrop no-print" id="pairing-dl-modal" hidden>
  <div class="pairing-dl-modal" role="dialog" aria-modal="true" aria-labelledby="pairing-dl-title">
    <button class="pairing-dl-close" type="button" id="pairing-dl-close" aria-label="Band karo">&times;</button>
    <div class="pairing-dl-eyebrow">DOWNLOAD PDF</div>
    <h2 id="pairing-dl-title">Colour ya black &amp; white?</h2>
    <p class="pairing-dl-note"><?php if ($isPro): ?>Pro sheet par aapke institute ka naam aur logo aayega.<?php else: ?>Free PDF par <b>PaperSetter.pk</b> ka mark aayega. Pro par aapke institute ka naam aur logo lag jayega.<?php endif; ?></p>
    <div class="pairing-dl-options">
      <button class="pairing-dl-option" type="button" data-print-mode="colour">
        <span class="pairing-dl-preview colour" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
        <b>Colour</b><small>Jaisa screen par dikh raha hai</small>
      </button>
      <button class="pairing-dl-option" type="button" data-print-mode="bw">
        <span class="pairing-dl-preview bw" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
        <b>Black &amp; white</b><small>Har printer ke liye, kam ink lagegi</small>
      </button>
    </div>
  </div>
</div>
<script src="assets/js/print-flow.js"></script>
<script>
(function () {
  var modal = document.getElementById('pairing-dl-modal');
  var openBtn = document.getElementById('pairing-download-open');
  if (!modal || !openBtn) return;
  var lastFocus = null;
  function open() {
    lastFocus = document.activeElement;
    if (window.TSPrint) TSPrint.markOptions(modal);
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    document.getElementById('pairing-dl-close').focus();
  }
  function close() {
    modal.hidden = true;
    document.body.style.overflow = '';
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }
  openBtn.addEventListener('click', open);
  document.getElementById('pairing-dl-close').addEventListener('click', close);
  modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
  document.addEventListener('keydown', function (e) {
    if (!modal.hidden && e.key === 'Escape') close();
  });
  modal.querySelectorAll('[data-print-mode]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var mode = btn.getAttribute('data-print-mode');
      if (window.TSPrint) TSPrint.remember(mode);
      close();
      var go = function () {
        document.body.classList.toggle('print-bw', mode === 'bw');
        setTimeout(function () { window.print(); }, 60);
      };
      // Making the PDF progress; Cancel dabao to print nahi khulta.
      if (window.TSPrint) TSPrint.making(go); else go();
    });
  });
  window.addEventListener('afterprint', function () {
    document.body.classList.remove('print-bw');
  });
})();
</script>
<?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

$subjectId = (int)($_GET['subject_id'] ?? 0);
$classId = (int)($_GET['class_id'] ?? 0);
$medium = in_array($_GET['medium'] ?? '', ['dual', 'english', 'urdu'], true) ? $_GET['medium'] : 'dual';
$classes = []; $subjects = []; $subjectsByClass = []; $data = null; $adminScheme = null;
if ($pdo) {
    try {
        $classes = $pdo->query(
            'SELECT c.*, COUNT(s.id) AS subject_count FROM classes c
             LEFT JOIN subjects s ON s.class_id = c.id
             GROUP BY c.id ORDER BY c.sort_order, c.id'
        )->fetchAll();
    } catch (Throwable $ex) { $classes = []; }
    try {
        $subjects = $pdo->query(
            'SELECT s.*, c.label AS class_label, c.name AS class_name,
                    (SELECT COUNT(*) FROM chapters ch WHERE ch.subject_id = s.id) AS chapter_count
             FROM subjects s JOIN classes c ON c.id = s.class_id
             ORDER BY c.sort_order, s.sort_order, s.name'
        )->fetchAll();
    } catch (Throwable $ex) { $subjects = []; }
    // Full-book pattern marks/time hamari apni patterns table se (na ho to khaali).
    try {
        $patterns = $pdo->query(
            "SELECT subject_id, total_marks, time_minutes FROM patterns
             WHERE category = 'full' ORDER BY total_marks DESC"
        )->fetchAll();
        $patternBySubject = [];
        foreach ($patterns as $pat) {
            $sid = (int)$pat['subject_id'];
            if (!isset($patternBySubject[$sid])) $patternBySubject[$sid] = $pat;
        }
        foreach ($subjects as &$s) {
            $pat = $patternBySubject[(int)$s['id']] ?? null;
            $s['pattern_marks'] = $pat ? (int)$pat['total_marks'] : 0;
            $s['pattern_minutes'] = $pat ? (int)$pat['time_minutes'] : 0;
        }
        unset($s);
    } catch (Throwable $ex) { /* patterns table na ho to marks/time nahi dikhega */ }
    foreach ($subjects as $s) $subjectsByClass[(int)$s['class_id']][] = $s;
    if ($subjectId > 0) $data = pairing_data($pdo, $subjectId);
    $adminScheme = $data ? pairing_admin_scheme($pdo, $subjectId) : null;
    if ($data) $classId = (int)$data['subject']['class_id'];
}
$classById = [];
foreach ($classes as $c) $classById[(int)$c['id']] = $c;
if ($classId > 0 && !isset($classById[$classId])) $classId = 0;
$initialStep = $data ? 3 : ($classId > 0 ? 2 : 1);
$selectedClass = $classId > 0 ? ($classById[$classId] ?? null) : null;
$selectedClassTitle = $selectedClass ? pairing_class_meta($selectedClass)['title'] : '';
$validUntil = setting('pro_valid_until', '31 July 2027');
$sessionYear = preg_match('/(20\d{2})/', $validUntil, $m) ? $m[1] : '2027';
include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
?>
<h1>Pairing Scheme</h1>
<p>Class aur subject chuno — jis subject ki scheme admin ne enter ki hai woh asal scheme milegi, baqi par estimated weightage.
Free printable par site ka mark aayega; Pro par institute ka naam, logo aur address, baghair mark ke.</p>
<?php ob_start(); ?>
        <div class="pairing-class-grid">
          <?php foreach ($classes as $c): $meta = pairing_class_meta($c); ?>
          <button class="pairing-class-card" type="button" data-class-id="<?= (int)$c['id'] ?>" data-class-title="<?= e($meta['title']) ?>">
            <span class="pairing-class-badge <?= e($meta['color']) ?>"><?= e($meta['badge']) ?></span>
            <span class="pairing-card-text"><b><?= e($meta['title']) ?></b><small><?= e($meta['sub']) ?></small>
              <span class="pairing-count <?= e($meta['color']) ?>"><?= (int)$c['subject_count'] ?> subjects</span></span>
            <span class="pairing-arrow <?= e($meta['color']) ?>">&rarr;</span>
          </button>
          <?php endforeach; ?>
          <?php if (!$classes): ?><p>Classes abhi add nahi huin.</p><?php endif; ?>
        </div>
<?php $pairingClassGrid = ob_get_clean(); ?>
<?php if ($data): ?>
<p class="no-print"><button class="btn" type="button" id="pairing-open">Doosra subject chuno</button></p>
<?php else: ?>
<!-- Seedha page kholne par popup khud nahi khulta: class yahin chuno, phir subject popup mein -->
<section class="pp-inline no-print" aria-labelledby="pairing-inline-title">
  <h2 id="pairing-inline-title">Class chuno</h2>
  <?= $pairingClassGrid ?>
</section>
<?php endif; ?>
<form method="get" class="no-print">
  <label for="f-subject-id">Subject</label>
  <select id="f-subject-id" name="subject_id" onchange="this.form.submit()">
    <option value="0">— Subject chuno —</option>
    <?php foreach ($subjects as $s): ?>
    <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $subjectId ? 'selected' : '' ?>><?= e($s['class_label']) ?> — <?= e($s['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <label for="f-medium">Medium</label>
  <select id="f-medium" name="medium" onchange="this.form.submit()">
    <?php foreach (['dual' => 'Dual (English + Urdu)', 'english' => 'English', 'urdu' => 'Urdu'] as $v => $label): ?>
    <option value="<?= e($v) ?>" <?= $medium === $v ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
</form>

<?php if (!$data): ?>
<p>Upar se subject select karo — saari 4 classes ke 39 subjects ki pairing scheme hamaray chapters aur question bank se banti hai.</p>
<?php else: $subject = $data['subject']; $canPrint = has_active_subscription($user, (int)$subject['class_id']); ?>
<h2><?= e($subject['class_label']) ?> — <?= e($subject['name']) ?>
<?php if ($adminScheme): ?> <span class="pairing-admin-badge">Admin scheme <?= (int)$adminScheme['session_year'] ?></span><?php endif; ?></h2>
<?php if ($adminScheme): ?>
<p><?= e(pairing_admin_line($adminScheme)) ?></p>
<?php pairing_render_admin_table($adminScheme); ?>
<?php if (trim((string)$adminScheme['note']) !== ''): ?><div class="alert"><b>Note:</b> <?= e($adminScheme['note']) ?></div><?php endif; ?>
<?php else: ?>
<p><?= e(pairing_pattern_line($data['pattern'])) ?></p>
<?php if (!$data['chapters']): ?>
<div class="alert">Is subject ke chapters abhi add nahi hue.</div>
<?php else: pairing_render_table($data, $medium); endif; ?>
<div class="alert"><b>Note:</b> Ye <b>estimated / tajweez</b> weightage hai — hamaray question bank ke marks share aur
full-book pattern se hisaab ki gayi hai. Ye board ki official pairing scheme nahi hai aur board paper mein
marks ki guarantee nahi deti.</div>
<?php endif; ?>
<form method="post" class="no-print">
<?= csrf_field() ?>
<input type="hidden" name="subject_id" value="<?= (int)$subject['id'] ?>">
<input type="hidden" name="medium" value="<?= e($medium) ?>">
<p><button class="btn" type="submit">Printable sheet kholo<?= $canPrint ? ' (institute naam ke saath)' : ' (site mark ke saath)' ?></button>
<?php if (!$canPrint): ?> <a class="btn amber" href="<?= e(go_pro_url((int)$subject['class_id'])) ?>">Go Pro</a><?php endif; ?></p>
</form>
<?php endif; ?>

<!-- Pairing Scheme popup: class -> subject -> scheme -->
<div class="pairing-backdrop" id="pairing-modal" hidden>
  <div class="pairing-modal" role="dialog" aria-modal="true" aria-labelledby="pairing-title">
    <div class="pairing-head">
      <button class="pairing-head-btn" type="button" id="pairing-back" aria-label="Wapas">&lsaquo;</button>
      <div class="pairing-head-text">
        <div class="pairing-eyebrow"><span class="pairing-year"><?= e($sessionYear) ?></span> PAIRING SCHEME · PUNJAB BOARDS
          <span class="pairing-class-pill" id="pairing-class-pill" <?= $selectedClassTitle === '' ? 'hidden' : '' ?>><?= e($selectedClassTitle) ?></span></div>
        <h2 id="pairing-title">Choose the class</h2>
      </div>
      <button class="pairing-head-btn" type="button" id="pairing-close" aria-label="Band karo">&times;</button>
    </div>

    <div class="pairing-body">
      <section class="pairing-step" data-step="1">
        <?= $pairingClassGrid ?>
      </section>

      <section class="pairing-step" data-step="2" hidden>
        <?php foreach ($classes as $c): ?>
        <div class="pairing-subject-grid" data-class-subjects="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $classId ? '' : 'hidden' ?>>
          <?php foreach ($subjectsByClass[(int)$c['id']] ?? [] as $s): $sm = pairing_subject_meta($s);
            $bits = [];
            if (!empty($s['pattern_marks'])) $bits[] = (int)$s['pattern_marks'] . ' marks';
            if (!empty($s['pattern_minutes'])) $bits[] = pairing_duration_label((int)$s['pattern_minutes']);
            if (!$bits && isset($s['chapter_count'])) $bits[] = (int)$s['chapter_count'] . ' chapters';
          ?>
          <a class="pairing-subject-card" href="pairing-scheme.php?class_id=<?= (int)$c['id'] ?>&amp;subject_id=<?= (int)$s['id'] ?>&amp;medium=<?= e($medium) ?>">
            <span class="pairing-subject-tile <?= e($sm['color']) ?>"><?= e($sm['abbr']) ?></span>
            <span class="pairing-card-text"><b><?= e($s['name']) ?></b><small><?= e(implode(' · ', $bits)) ?></small></span>
            <span class="pairing-arrow">&rarr;</span>
          </a>
          <?php endforeach; ?>
          <?php if (empty($subjectsByClass[(int)$c['id']])): ?><p>Is class ke subjects abhi add nahi hue.</p><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </section>

      <section class="pairing-step" data-step="3" hidden>
        <?php if ($data): $subject = $data['subject']; $canPrint = has_active_subscription($user, (int)$subject['class_id']); ?>
        <h3 class="pairing-scheme-title"><?= e($subject['class_label']) ?> — <?= e($subject['name']) ?>
        <?php if ($adminScheme): ?> <span class="pairing-admin-badge">Admin scheme <?= (int)$adminScheme['session_year'] ?></span><?php endif; ?></h3>
        <p><?= e($adminScheme ? pairing_admin_line($adminScheme) : pairing_pattern_line($data['pattern'])) ?></p>
        <div class="pairing-medium no-print">
          <?php foreach (['dual' => 'Dual', 'english' => 'English', 'urdu' => 'Urdu'] as $v => $label): ?>
          <a class="pairing-medium-pill<?= $medium === $v ? ' active' : '' ?>" href="pairing-scheme.php?class_id=<?= (int)$subject['class_id'] ?>&amp;subject_id=<?= (int)$subject['id'] ?>&amp;medium=<?= e($v) ?>"><?= e($label) ?></a>
          <?php endforeach; ?>
        </div>
        <div class="pairing-table-wrap">
        <?php if ($adminScheme): pairing_render_admin_table($adminScheme);
        elseif (!$data['chapters']): ?>
          <div class="alert">Is subject ke chapters abhi add nahi hue.</div>
        <?php else: pairing_render_table($data, $medium); endif; ?>
        </div>
        <?php if ($adminScheme): ?>
          <?php if (trim((string)$adminScheme['note']) !== ''): ?><div class="alert"><b>Note:</b> <?= e($adminScheme['note']) ?></div><?php endif; ?>
        <?php else: ?>
        <div class="alert"><b>Note:</b> Ye <b>estimated / tajweez</b> weightage hai, board ki official pairing scheme nahi aur marks ki guarantee nahi deti.</div>
        <?php endif; ?>
        <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="subject_id" value="<?= (int)$subject['id'] ?>">
        <input type="hidden" name="medium" value="<?= e($medium) ?>">
        <p><button class="btn" type="submit">Printable sheet kholo<?= $canPrint ? ' (institute naam ke saath)' : ' (site mark ke saath)' ?></button>
        <?php if (!$canPrint): ?> <a class="btn amber" href="<?= e(go_pro_url((int)$subject['class_id'])) ?>">Go Pro</a><?php endif; ?></p>
        </form>
        <?php else: ?>
        <p>Pehle class aur subject chuno.</p>
        <?php endif; ?>
      </section>
    </div>

    <div class="pairing-foot">
      <span class="pairing-info">i</span>
      <span>Free account: PDF par <b>PaperSetter.pk</b> ka mark aayega · <a id="pairing-gopro" href="<?= e(go_pro_url($classId)) ?>"><b>Go Pro</b></a>:
      har scheme par <b>aapke institute ka naam, logo aur address</b>, unlimited PDF.</span>
    </div>
  </div>
</div>
<script>
(function () {
  var modal = document.getElementById('pairing-modal');
  if (!modal) return;
  var title = document.getElementById('pairing-title');
  var pill = document.getElementById('pairing-class-pill');
  var step = <?= (int)$initialStep ?>;
  var titles = {1: 'Choose the class', 2: 'Choose the subject', 3: 'Pairing scheme'};
  var lastFocus = null;
  function show(next) {
    step = next;
    modal.querySelectorAll('.pairing-step').forEach(function (el) {
      el.hidden = parseInt(el.getAttribute('data-step'), 10) !== step;
    });
    title.textContent = titles[step] || titles[1];
    pill.hidden = step === 1 || !pill.textContent.trim();
  }
  function open() {
    lastFocus = document.activeElement;
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    show(step);
    document.getElementById('pairing-close').focus();
  }
  function close() {
    modal.hidden = true;
    document.body.style.overflow = '';
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }
  // Page wale aur popup wale dono class cards
  document.querySelectorAll('button.pairing-class-card[data-class-id]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = btn.getAttribute('data-class-id');
      pill.textContent = btn.getAttribute('data-class-title') || '';
      var gp = document.getElementById('pairing-gopro'); if (gp) gp.href = 'plans.php?go=pro&class_id=' + id;
      modal.querySelectorAll('[data-class-subjects]').forEach(function (grid) {
        grid.hidden = grid.getAttribute('data-class-subjects') !== id;
      });
      show(2);
      if (modal.hidden) open();
    });
  });
  document.getElementById('pairing-back').addEventListener('click', function () {
    if (step > 1) show(step - 1); else close();
  });
  document.getElementById('pairing-close').addEventListener('click', close);
  modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
  document.addEventListener('keydown', function (e) {
    if (modal.hidden) return;
    if (e.key === 'Escape') close();
    if (e.key === 'Tab') {
      var focusable = modal.querySelectorAll('button, a[href]');
      var visible = Array.prototype.filter.call(focusable, function (el) { return el.offsetParent !== null; });
      if (!visible.length) return;
      var first = visible[0], last = visible[visible.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });
  var openBtn = document.getElementById('pairing-open');
  if (openBtn) openBtn.addEventListener('click', open);
  // Scheme page par ho to popup khud nahi khulta; sirf class wale link (subject chunna baqi) par
  if (step === 2) open();
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
