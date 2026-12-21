<?php
require_once __DIR__ . '/includes/past-papers.php';
$base = ''; $pageTitle = 'Past Papers';
$pdo = db(); $user = current_user();
$ready = past_papers_table_ready($pdo);
$freeLimit = past_paper_free_limit();
$freeUsed = past_paper_free_used($pdo, $user);

$classId   = (int)($_GET['class_id'] ?? 0);
$subjectId = (int)($_GET['subject_id'] ?? 0);
$board     = board_canonical_name($_GET['board'] ?? '', $pdo); // purana ?board=DG+Khan link bhi chalta hai
$group     = in_array($_GET['group'] ?? '', past_paper_groups(), true) ? $_GET['group'] : '';
$year      = (int)($_GET['year'] ?? 0);
$q         = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');

$classes = $subjects = $papers = $years = [];
$classStats = $subjectStats = $boardPapers = [];
$totalPapers = 0; $latestYear = (int)date('Y');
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
        if ($years) $latestYear = (int)$years[0];
        foreach ($pdo->query('SELECT class_id, COUNT(DISTINCT subject_id) AS subjects_ready, COUNT(*) AS papers FROM past_papers GROUP BY class_id')->fetchAll() as $r) {
            $classStats[(int)$r['class_id']] = $r;
        }
        foreach ($pdo->query("SELECT subject_id, COUNT(DISTINCT board) AS boards, COUNT(*) AS papers,
                GROUP_CONCAT(DISTINCT group_name ORDER BY group_name SEPARATOR ', ') AS groups_list
                FROM past_papers GROUP BY subject_id")->fetchAll() as $r) {
            $subjectStats[(int)$r['subject_id']] = $r;
        }
        // Board step ke liye saaray papers (class/subject/board/group/year) — modal JS filter karega.
        $boardPapers = $pdo->query('SELECT p.*, c.label AS class_label, s.name AS subject_name
            FROM past_papers p JOIN classes c ON c.id = p.class_id JOIN subjects s ON s.id = p.subject_id
            ORDER BY p.year DESC, p.board, p.group_name, p.id DESC LIMIT 500')->fetchAll();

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

function pp_class_meta(array $c): array {
    $name = (string)($c['name'] ?? '');
    $map = [
        '9'  => ['9th', '9th Class', 'SSC Part I · Matric', 'c9'],
        '10' => ['10th', '10th Class', 'SSC Part II · Matric', 'c10'],
        '11' => ['1st', '1st Year', 'HSSC Part I · Intermediate', 'c11'],
        '12' => ['2nd', '2nd Year', 'HSSC Part II · Intermediate', 'c12'],
    ];
    return $map[$name] ?? [e($c['label']), e($c['label']), '', 'c9'];
}
function pp_subject_meta(array $s): array {
    $map = [
        'physics' => ['Ph','s-blue'], 'chemistry' => ['Ch','s-purple'], 'biology' => ['Bi','s-teal'],
        'mathematics' => ['Ma','s-orange'], 'maths' => ['Ma','s-orange'],
        'computer-science' => ['CS','s-grey'], 'english' => ['En','s-pink'],
        'urdu' => ['Ur','s-grey'], 'islamiyat' => ['Is','s-grey'], 'islamiat' => ['Is','s-grey'],
        'tarjuma-tul-quran' => ['TQ','s-green'], 'pakistan-studies' => ['PS','s-teal'],
        'general-science' => ['GS','s-orange'],
        'ethics' => ['Et','s-grey'],
    ];
    $slug = (string)($s['slug'] ?? '');
    if (isset($map[$slug])) return $map[$slug];
    $words = preg_split('/[^A-Za-z]+/', (string)($s['name'] ?? 'S'), -1, PREG_SPLIT_NO_EMPTY) ?: ['S'];
    $abbr = count($words) > 1 ? strtoupper($words[0][0] . $words[1][0]) : ucfirst(strtolower(substr($words[0], 0, 2)));
    return [$abbr, 's-grey'];
}
function pp_board_code(string $board): string {
    return past_paper_board_code($board);
}
$initialStep = $subjectId > 0 ? 3 : ($classId > 0 ? 2 : 1);
include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
?>
<h1>Past Papers</h1>
<p>Punjab Boards ke puranay papers — class, subject, board aur group choose karo.
Free account par <?= $freeLimit ?> papers milte hain, Pro par unlimited.</p>
<?php ob_start(); ?>
        <div class="pairing-class-grid">
          <?php foreach ($classes as $c): [$badge, $title, $sub, $cls] = pp_class_meta($c);
            $readySubjects = (int)($classStats[(int)$c['id']]['subjects_ready'] ?? 0); ?>
          <?php if ($readySubjects > 0): ?>
          <button class="pairing-class-card pp-class" type="button" data-class-id="<?= (int)$c['id'] ?>" data-class-label="<?= e($title) ?>">
            <span class="pairing-class-badge <?= $cls ?>"><?= e($badge) ?></span>
            <span class="pairing-card-text"><b><?= e($title) ?></b><small><?= e($sub) ?></small>
              <span class="pairing-count <?= $cls ?>"><?= $readySubjects ?> subject<?= $readySubjects === 1 ? '' : 's' ?> ready</span></span>
            <span class="pairing-arrow <?= $cls ?>">&rarr;</span>
          </button>
          <?php else: ?>
          <div class="pairing-class-card pp-disabled" aria-disabled="true">
            <span class="pairing-class-badge <?= $cls ?>"><?= e($badge) ?></span>
            <span class="pairing-card-text"><b><?= e($title) ?></b><small><?= e($sub) ?></small>
              <span class="pairing-count pp-soon">Papers jald aa rahe hain</span></span>
          </div>
          <?php endif; endforeach; ?>
        </div>
<?php $ppClassGrid = ob_get_clean(); ?>
<?php if ($ready): ?>
<!-- Seedha page kholne par popup khud nahi khulta: class yahin chuno, phir subject/board popup mein -->
<section class="pp-inline no-print" aria-labelledby="pp-inline-title">
  <h2 id="pp-inline-title">Class chuno</h2>
  <?= $ppClassGrid ?>
</section>
<?php endif; ?>

<?php if (!$ready): ?>
<div class="alert">Past Papers abhi setup ho rahe hain. Admin ko phpMyAdmin mein
<b>database/update-past-papers.sql</b> import karna hai, us ke baad Admin &gt; Past Papers se papers add honge.</div>
<?php endif; ?>

<!-- Past Papers popup: class -> subject -> board/group -->
<div class="pairing-backdrop" id="pp-modal" hidden>
  <div class="pairing-modal" role="dialog" aria-modal="true" aria-labelledby="pp-title">
    <div class="pairing-head">
      <button class="pairing-head-btn" type="button" id="pp-back" aria-label="Peeche">&lsaquo;</button>
      <div class="pairing-head-text">
        <div class="pairing-eyebrow"><span class="pairing-year"><?= $latestYear ?></span> PAST PAPERS · PUNJAB BOARDS
          <span class="pairing-class-pill" id="pp-pill-class" hidden></span>
          <span class="pairing-class-pill" id="pp-pill-subject" hidden></span>
        </div>
        <h2 id="pp-title">Choose the class</h2>
      </div>
      <button class="pairing-head-btn" type="button" id="pp-close" aria-label="Band karo">&times;</button>
    </div>

    <div class="pairing-body">
      <section class="pp-step" data-step="1">
        <?= $ppClassGrid ?>
        <?php if ($ready && $totalPapers === 0): ?><p class="modal-hint">Abhi koi past paper add nahi hua — papers jald aa rahe hain.</p><?php endif; ?>
      </section>

      <section class="pp-step" data-step="2" hidden>
        <?php foreach ($classes as $c):
          $classSubjects = array_filter($subjects, fn($s) => (int)$s['class_id'] === (int)$c['id'] && isset($subjectStats[(int)$s['id']]));
        ?>
        <div class="pp-subjects" data-class-id="<?= (int)$c['id'] ?>" hidden>
          <?php if ($classSubjects): ?>
          <div class="pairing-subject-grid">
            <?php foreach ($classSubjects as $s): [$abbr, $color] = pp_subject_meta($s); $st = $subjectStats[(int)$s['id']]; ?>
            <button class="pairing-subject-card pp-subject" type="button" data-subject-id="<?= (int)$s['id'] ?>" data-subject-label="<?= e($s['name']) ?>">
              <span class="pairing-subject-tile <?= $color ?>"><?= e($abbr) ?></span>
              <span class="pairing-card-text"><b><?= e($s['name']) ?></b>
                <small><?= (int)$st['boards'] ?> board<?= (int)$st['boards'] === 1 ? '' : 's' ?><?= $st['groups_list'] ? ' · ' . e(str_replace(['Group I','Group II'], ['Group I','Group II'], (string)$st['groups_list'])) : '' ?></small></span>
              <span class="pairing-arrow">&rarr;</span>
            </button>
            <?php endforeach; ?>
          </div>
          <?php if (count($classSubjects) < 9): ?><p class="modal-hint">Baaki subjects jald add ho rahe hain.</p><?php endif; ?>
          <?php else: ?><p class="modal-hint">Is class ke papers jald aa rahe hain.</p><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </section>

      <section class="pp-step" data-step="3" hidden>
        <div class="pp-board-grid" id="pp-boards"></div>
        <p class="modal-hint">Har paper mein objective aur subjective dono hisay hain (PDF admin ne jaisa upload kiya).</p>
      </section>

      <!-- Board/group chunne ke baad chhota loader, phir paper page (Back = board step) -->
      <section class="pp-step pp-making" data-step="4" hidden aria-live="polite">
        <div class="pp-making-sheet" aria-hidden="true">
          <i class="pp-making-head"></i><i></i><i class="short"></i><i></i><i></i><i class="short"></i><i></i>
          <span class="pp-making-scan"></span>
        </div>
        <b class="pp-making-title">Paper ban raha hai&hellip;</b>
        <small class="pp-making-sub" id="pp-making-sub"></small>
      </section>
    </div>

    <div class="pairing-foot"><span class="pairing-info">i</span>
      <span>Free account: <b><?= $freeLimit ?> past papers</b> PDF mein<?php if ($user): ?> (<?= $freeUsed ?>/<?= $freeLimit ?> istemal ho gaye)<?php endif; ?> ·
      <a id="pp-gopro" href="<?= e(go_pro_url($classId)) ?>"><b>Go Pro</b></a>: unlimited past papers PDF.</span>
    </div>
  </div>
</div>

<script>
(function () {
  var papers = <?= json_encode(array_map(function ($p) use ($pdo, $user) {
      return [
          'id' => (int)$p['id'], 'class_id' => (int)$p['class_id'], 'subject_id' => (int)$p['subject_id'],
          'board' => (string)$p['board'], 'code' => pp_board_code((string)$p['board']),
          'year' => (int)$p['year'], 'group' => (string)$p['group_name'],
          'title' => (string)$p['title'], 'is_pro' => !empty($p['is_pro']),
          'state' => past_paper_download_state($pdo, $user, $p),
      ];
  }, $boardPapers), JSON_UNESCAPED_UNICODE) ?>;
  var csrf = <?= json_encode(csrf_token()) ?>;
  var modal = document.getElementById('pp-modal');
  var title = document.getElementById('pp-title');
  var pillClass = document.getElementById('pp-pill-class');
  var pillSubject = document.getElementById('pp-pill-subject');
  var step = <?= $initialStep ?>, classId = <?= $classId ?>, subjectId = <?= $subjectId ?>;
  var titles = {1: 'Choose the class', 2: 'Choose the subject', 3: 'Choose board and group', 4: 'Paper ban raha hai'};
  var goTimer = 0;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function renderBoards() {
    var wrap = document.getElementById('pp-boards');
    var rows = papers.filter(function (p) { return p.class_id === classId && p.subject_id === subjectId; });
    if (!rows.length) { wrap.innerHTML = '<p class="modal-hint">Is subject ke papers jald aa rahe hain.</p>'; return; }
    var boards = {};
    rows.forEach(function (p) { (boards[p.board] = boards[p.board] || []).push(p); });
    wrap.innerHTML = '';
    Object.keys(boards).sort().forEach(function (board) {
      var list = boards[board];
      var card = document.createElement('div'); card.className = 'pp-board-card';
      var years = [...new Set(list.map(function (p) { return p.year; }))].sort().reverse();
      var head = document.createElement('div');
      head.innerHTML = '<b></b><small></small>';
      head.querySelector('b').textContent = board + ' Board';
      head.querySelector('small').textContent = 'Board · ' + years.join(', ') + ' · ' + list[0].code;
      card.appendChild(head);
      var btns = document.createElement('div'); btns.className = 'pp-group-btns';
      list.sort(function (a, b) { return b.year - a.year || a.group.localeCompare(b.group); }).forEach(function (p) {
        var label = (p.group || 'Paper') + (years.length > 1 ? ' · ' + p.year : '') + (p.is_pro ? ' · Pro' : '');
        // Board/group button seedha download nahi karta — paper view page khulta hai
        // (preview + sidebar + download wahan hai, lock/limit bhi wahin samajh aata hai).
        var a = document.createElement('a');
        a.className = 'btn small' + (p.state === 'open' ? '' : p.state === 'login' ? ' ghost' : ' amber');
        a.href = 'past-paper-view.php?id=' + p.id;
        a.textContent = label;
        a.setAttribute('data-pp-paper', board + ' Board ' + p.year + (p.group ? ' \u00b7 ' + p.group : ''));
        btns.appendChild(a);
      });
      card.appendChild(btns);
      wrap.appendChild(card);
    });
  }
  // Board/group tap: pehle loader (sheet + scan line), phir wahi link dobara (nav.js soft navigation).
  document.getElementById('pp-boards').addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[data-pp-paper]');
    if (!a || a.hasAttribute('data-pp-go') || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    document.getElementById('pp-making-sub').textContent =
      [pillSubject.textContent, pillClass.textContent].filter(Boolean).join(' \u00b7 ') + ' \u00b7 ' + a.getAttribute('data-pp-paper');
    show(4);
    goTimer = setTimeout(function () {
      goTimer = 0;
      if (modal.hidden || step !== 4) return;
      a.setAttribute('data-pp-go', '');
      a.click();
      a.removeAttribute('data-pp-go');
    }, reduce ? 250 : 700);
  });
  function show(n) {
    if (n !== 4 && goTimer) { clearTimeout(goTimer); goTimer = 0; }
    step = n; title.textContent = titles[n];
    modal.querySelectorAll('.pp-step').forEach(function (el) {
      el.hidden = parseInt(el.getAttribute('data-step'), 10) !== n;
    });
    modal.querySelectorAll('.pp-subjects').forEach(function (el) {
      el.hidden = parseInt(el.getAttribute('data-class-id'), 10) !== classId;
    });
    pillClass.hidden = n < 2 || !pillClass.textContent;
    pillSubject.hidden = n < 3 || !pillSubject.textContent;
    if (n === 3) renderBoards();
  }
  var lastFocus = null;
  function open() { lastFocus = document.activeElement; modal.hidden = false; show(step); document.getElementById('pp-close').focus(); }
  function close() {
    if (goTimer) { clearTimeout(goTimer); goTimer = 0; }
    if (step === 4) show(3);
    modal.hidden = true; if (lastFocus && lastFocus.focus) lastFocus.focus();
  }
  // Paper se Back (bfcache) par loader na dikhe: board step par wapas.
  window.addEventListener('pageshow', function (e) { if (e.persisted && step === 4) show(3); });
  document.getElementById('pp-close').addEventListener('click', close);
  document.getElementById('pp-back').addEventListener('click', function () { if (step > 1) show(step - 1); else close(); });
  modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) close(); });
  // Page wale aur popup wale dono class cards
  document.querySelectorAll('.pp-class').forEach(function (btn) {
    btn.addEventListener('click', function () {
      classId = parseInt(btn.getAttribute('data-class-id'), 10);
      pillClass.textContent = btn.getAttribute('data-class-label');
      var gp = document.getElementById('pp-gopro'); if (gp) gp.href = 'plans.php?go=pro&class_id=' + classId;
      show(2);
      if (modal.hidden) open();
    });
  });
  modal.querySelectorAll('.pp-subject').forEach(function (btn) {
    btn.addEventListener('click', function () {
      subjectId = parseInt(btn.getAttribute('data-subject-id'), 10);
      pillSubject.textContent = btn.getAttribute('data-subject-label');
      show(3);
    });
  });
  // Direct URL preselect: class/subject labels pill mein lagao.
  if (classId) { var cb = modal.querySelector('.pp-class[data-class-id="' + classId + '"]'); if (cb) pillClass.textContent = cb.getAttribute('data-class-label'); }
  if (subjectId) { var sb = modal.querySelector('.pp-subject[data-subject-id="' + subjectId + '"]'); if (sb) pillSubject.textContent = sb.getAttribute('data-subject-label'); }
  // Popup sirf tab khud khule jab link kisi khaas class/subject ka ho (maslan paper se wapas aana)
  if (step > 1) open();
})();
</script>

<h2>Saaray papers (filter se dhoondo)</h2>
<?php $myBoard = user_board_name($user, $pdo); ?>
<?php if ($myBoard !== '' && $board !== $myBoard): ?>
<p><a class="btn small ghost" href="past-papers.php?board=<?= e(urlencode($myBoard)) ?>">Sirf mera board: <?= e($myBoard) ?> Board ke papers</a></p>
<?php elseif ($myBoard !== '' && $board === $myBoard): ?>
<p><a class="btn small ghost" href="past-papers.php">Saaray boards ke papers dekho</a></p>
<?php endif; ?>
<form method="get" class="no-print">
  <label for="f-class-id">Class</label>
  <select id="f-class-id" name="class_id">
    <option value="0">— Saari classes —</option>
    <?php foreach ($classes as $c): ?>
    <option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $classId ? 'selected' : '' ?>><?= e($c['label']) ?></option>
    <?php endforeach; ?>
  </select>
  <label for="f-subject-id">Subject</label>
  <select id="f-subject-id" name="subject_id">
    <option value="0">— Saaray subjects —</option>
    <?php foreach ($subjects as $s): ?>
    <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $subjectId ? 'selected' : '' ?>><?= e($s['class_label']) ?> — <?= e($s['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <label for="f-board">Board</label>
  <select id="f-board" name="board">
    <option value="">— Saaray boards —</option>
    <?php foreach (past_paper_boards() as $b): ?>
    <option value="<?= e($b) ?>" <?= $b === $board ? 'selected' : '' ?>><?= e($b) ?> Board</option>
    <?php endforeach; ?>
  </select>
  <label for="f-year">Saal</label>
  <select id="f-year" name="year">
    <option value="0">— Saaray saal —</option>
    <?php foreach ($years as $y): ?>
    <option value="<?= (int)$y ?>" <?= (int)$y === $year ? 'selected' : '' ?>><?= (int)$y ?></option>
    <?php endforeach; ?>
  </select>
  <label for="f-group">Group</label>
  <select id="f-group" name="group">
    <option value="">— Dono groups —</option>
    <?php foreach (past_paper_groups() as $g): ?>
    <option value="<?= e($g) ?>" <?= $g === $group ? 'selected' : '' ?>><?= e($g) ?></option>
    <?php endforeach; ?>
  </select>
  <label for="f-q">Search (title mein)</label>
  <input id="f-q" name="q" value="<?= e($q) ?>" placeholder="Maslan Physics">
  <p><button class="btn" type="submit">Papers dhoondo</button>
  <a class="btn ghost" href="past-papers.php">Filter saaf karo</a></p>
</form>

<?php if ($ready && $totalPapers === 0): ?>
<div class="empty-state"><h3>Past papers jald aa rahe hain</h3>
<p>Abhi koi past paper add nahi hua. Papers add hote hi yahan board / saal / group ke hisaab se milenge.
Tab tak Ready Tests aur Complete Files se tayyari karo.</p>
<a class="btn" href="ready-tests.php">Ready Tests</a> <a class="btn ghost" href="bundles.php">Complete Files</a></div>
<?php elseif ($ready && !$papers): ?>
<div class="empty-state"><h3>Is filter mein koi paper nahi mila</h3>
<p>Ye combination abhi add nahi hua. Filter badal kar dekho ya saaray papers dekho.</p>
<a class="btn ghost" href="past-papers.php">Saaray papers dekho</a></div>
<?php elseif ($papers): ?>
<p><b><?= count($papers) ?></b> paper<?= count($papers) === 1 ? '' : 's' ?> mile.</p>
<table>
<tr><th>Paper</th><th>Class</th><th>Subject</th><th>Board</th><th>Saal</th><th>Group</th><th>Access</th><th></th></tr>
<?php foreach ($papers as $p): $state = past_paper_download_state($pdo, $user, $p); ?>
<tr>
  <td><b><?= e($p['title']) ?></b></td>
  <td><?= e($p['class_label']) ?></td>
  <td><?= e($p['subject_name']) ?></td>
  <td><?= e($p['board'] !== '' ? $p['board'] . ' Board' : '—') ?></td>
  <td><?= (int)$p['year'] ?></td>
  <td><?= e($p['group_name'] !== '' ? $p['group_name'] : '—') ?></td>
  <td><?php if (empty($p['is_pro'])): ?><span class="badge free">Free</span><?php elseif ($state === 'open'): ?><span class="badge free">Pro — khula hai</span><?php else: ?><span class="badge lock">Pro</span><?php endif; ?></td>
  <td><a class="btn small<?= $state === 'open' ? '' : ($state === 'login' ? ' ghost' : ' amber') ?>"
    href="past-paper-view.php?id=<?= (int)$p['id'] ?>">Paper dekho</a></td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
