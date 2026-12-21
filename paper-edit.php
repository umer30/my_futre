<?php
// Paper edit mode (WAQAX-GAP 4.7): bana hua paper kholo, kisi sawal par tap karo →
// doosre chapter se sawal chuno, random badlo, text likho ya hatao. Sirf paper badalta hai,
// question bank nahi. Har action server par check: paper ka malik, same subject, chapter
// entitlement (Pro sawal free user ko kabhi nahi bheje jate), same type.
// Had (20 Dec): us class ka Pro = jitne chaho; free/guest = har paper ke `paper_edit_free_limit`
// (Admin > Settings, default 2) sawal — paper_edit_limit() / paper_edit_count(), server par.
require_once __DIR__ . '/includes/paper.php';
$base = ''; $pageTitle = 'Paper edit karo';
$pdo = db(); $user = current_user();
header('X-Robots-Tag: noindex');

// ---------- JSON actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $out = function (array $data, int $status = 200): void {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    };
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) {
        $out(['ok' => false, 'error' => 'Session purana ho gaya. Page refresh karke dobara try karo.'], 403);
    }
    if (!$pdo) $out(['ok' => false, 'error' => 'Database connect nahi ho raha.'], 500);
    $paper = fetch_paper_by_code($pdo, trim((string)($_POST['code'] ?? '')));
    if (!$paper || !can_edit_paper($user, $paper)) $out(['ok' => false, 'error' => 'Ye paper nahi mila ya aapka nahi hai.'], 403);

    $medium = paper_medium_from_request();
    $answerKey = !empty($_POST['answer_key']);
    $view = saved_paper_view($pdo, $paper, $user, $medium, $answerKey);
    if (!$view) $out(['ok' => false, 'error' => 'Subject nahi mila.'], 404);
    $subject = $view['subject'];
    $classId = (int)$subject['class_id'];
    $limit = paper_edit_limit($user, $classId);
    $ids = $view['ids'];
    $pattern = $view['pattern'];
    $edits = paper_text_edits($pattern);
    $action = (string)($_POST['action'] ?? '');
    $qid = (int)($_POST['qid'] ?? 0);
    $pos = array_search($qid, $ids, true);

    // Target sawal (bank wala asal text + is paper ka text).
    $target = null; $bankRow = null;
    if ($pos !== false) {
        foreach ($view['questions'] as $q) if ((int)$q['id'] === $qid) { $target = $q; break; }
        $bankRow = questions_by_ids($pdo, [$qid])[0] ?? null;
    }
    $needTarget = in_array($action, ['get', 'list', 'replace', 'random', 'delete', 'text'], true);
    if ($needTarget && (!$target || !$bankRow)) $out(['ok' => false, 'error' => 'Ye sawal is paper mein nahi hai. Page refresh karo.'], 400);

    // Chapter is subject ka ho aur user ke liye khula ho (free chapter ya Pro unlocked).
    $openChapter = function (int $chapterId) use ($pdo, $subject, $user, $classId): ?array {
        $st = $pdo->prepare('SELECT * FROM chapters WHERE id = ? AND subject_id = ?');
        $st->execute([$chapterId, (int)$subject['id']]);
        $ch = $st->fetch() ?: null;
        return ($ch && can_access_chapter($user, $ch, $classId)) ? $ch : null;
    };
    $notInPaper = function (array $list) use ($ids): string {
        return $list ? ' AND id NOT IN (' . implode(',', array_fill(0, count($list), '?')) . ')' : '';
    };

    if ($action === 'get') {
        $out(['ok' => true, 'type' => $target['type'], 'chapter_id' => (int)$target['chapter_id'],
            'en' => (string)($target['text_en'] ?? ''), 'ur' => (string)($target['text_ur'] ?? ''),
            'edited' => !empty($target['_edited']), 'can_delete' => count($ids) > 1,
            'limit' => $limit, 'used' => paper_edit_count($ids, $pattern)]);
    }
    if ($action === 'list') {
        $ch = $openChapter((int)($_POST['chapter_id'] ?? 0));
        if (!$ch) $out(['ok' => false, 'error' => 'Ye chapter Pro hai ya is subject ka nahi. Go Pro se khulega.'], 403);
        $st = $pdo->prepare('SELECT id, text_en, text_ur, marks FROM questions WHERE chapter_id = ? AND type = ? AND is_active = 1'
            . $notInPaper($ids) . ' ORDER BY is_exercise DESC, id ASC LIMIT 80');
        $st->execute(array_merge([(int)$ch['id'], $target['type']], $ids));
        $items = array_map(fn($r) => ['id' => (int)$r['id'], 'en' => mb_substr((string)$r['text_en'], 0, 220),
            'ur' => mb_substr((string)$r['text_ur'], 0, 220), 'marks' => (float)$r['marks']], $st->fetchAll());
        $out(['ok' => true, 'items' => $items]);
    }

    $before = $ids;
    $msg = '';
    if ($action === 'replace' || $action === 'random') {
        if ($action === 'replace') {
            $newRow = questions_by_ids($pdo, [(int)($_POST['new_id'] ?? 0)])[0] ?? null;
            if (!$newRow) $out(['ok' => false, 'error' => 'Naya sawal nahi mila.'], 400);
        } else {
            $chId = (int)($_POST['chapter_id'] ?? 0) ?: (int)$target['chapter_id'];
            if (!$openChapter($chId)) $out(['ok' => false, 'error' => 'Ye chapter Pro hai ya is subject ka nahi. Go Pro se khulega.'], 403);
            $st = $pdo->prepare('SELECT id FROM questions WHERE chapter_id = ? AND type = ? AND is_active = 1' . $notInPaper($ids) . ' ORDER BY RAND() LIMIT 1');
            $st->execute(array_merge([$chId, $target['type']], $ids));
            $newId = (int)$st->fetchColumn();
            if (!$newId) $out(['ok' => false, 'error' => 'Is chapter mein is qisam ka koi aur sawal baqi nahi. Doosra chapter chuno.'], 400);
            $newRow = questions_by_ids($pdo, [$newId])[0] ?? null;
        }
        if (!$newRow || $newRow['type'] !== $target['type']) $out(['ok' => false, 'error' => 'Sawal ki qisam (MCQ/short/long) wahi honi chahiye.'], 400);
        if (in_array((int)$newRow['id'], $ids, true)) $out(['ok' => false, 'error' => 'Ye sawal pehle se paper mein hai.'], 400);
        if (!$openChapter((int)$newRow['chapter_id'])) $out(['ok' => false, 'error' => 'Ye sawal Pro chapter ka hai. Go Pro se khulega.'], 403);
        $ids[$pos] = (int)$newRow['id'];
        unset($edits[(string)$qid]);
        $msg = 'Sawal badal diya.';
    } elseif ($action === 'delete') {
        if (count($ids) <= 1) $out(['ok' => false, 'error' => 'Paper mein kam se kam ek sawal rehna chahiye.'], 400);
        array_splice($ids, $pos, 1);
        unset($edits[(string)$qid]);
        $msg = 'Sawal hata diya.';
    } elseif ($action === 'text') {
        $en = trim(str_replace("\r\n", "\n", (string)($_POST['en'] ?? '')));
        $ur = trim(str_replace("\r\n", "\n", (string)($_POST['ur'] ?? '')));
        if ($en === '' && $ur === '') $out(['ok' => false, 'error' => 'English ya Urdu, koi ek text likho.'], 400);
        if (mb_strlen($en) > 2000 || mb_strlen($ur) > 2000) $out(['ok' => false, 'error' => 'Text bohat lamba hai (2000 harf tak).'], 400);
        if ($en === trim((string)$bankRow['text_en']) && $ur === trim((string)$bankRow['text_ur'])) unset($edits[(string)$qid]);
        else $edits[(string)$qid] = ['en' => $en, 'ur' => $ur];
        $msg = 'Text save ho gaya (sirf is paper mein).';
    } elseif ($action === 'reset') {
        if (!empty($pattern['original_ids']) && is_array($pattern['original_ids'])) $ids = array_values(array_map('intval', $pattern['original_ids']));
        $edits = [];
        unset($pattern['original_ids']);
        $msg = 'Asal paper wapas aa gaya.';
    } else {
        $out(['ok' => false, 'error' => 'Ghalat action.'], 400);
    }

    // Free had: naya sawal badalne se ginti had se upar jaye to mana (pehle se badle sawal par kaam chalta rahe).
    if ($action !== 'reset' && $limit !== null) {
        $probe = $pattern;
        if (!isset($probe['original_ids'])) $probe['original_ids'] = $before;
        $probe['text_edits'] = $edits;
        $usedBefore = paper_edit_count($before, $pattern);
        $usedAfter = paper_edit_count($ids, $probe);
        if ($usedAfter > $limit && $usedAfter > $usedBefore) {
            $out(['ok' => false, 'error' => $limit === 0
                    ? 'Paper edit Pro feature hai. Go Pro se khulega.'
                    : 'Free account har paper mein sirf ' . $limit . ' sawal badal sakta hai. Zyada ke liye Go Pro karo, ya "Asal paper wapas" se pehle wale edit hatao.',
                'pro_url' => go_pro_url($classId), 'limit' => $limit, 'used' => $usedBefore], 403);
        }
    }

    if ($action !== 'reset' && !isset($pattern['original_ids'])) $pattern['original_ids'] = $before;
    if ($edits) $pattern['text_edits'] = $edits; else unset($pattern['text_edits']);
    $st = $pdo->prepare('UPDATE generated_papers SET question_ids_json = ?, pattern_json = ? WHERE id = ?');
    $st->execute([json_encode(array_values($ids)), json_encode($pattern, JSON_UNESCAPED_UNICODE), (int)$paper['id']]);

    // Ready-test page apna code session mein yaad rakhta hai; edit ke baad woh page asal paper dikhata hai,
    // is liye us page ka Word button edited paper na de: mapping hatao, wahan agli dafa naya record banega.
    foreach ($_SESSION as $k => $v) {
        if (is_string($k) && str_starts_with($k, 'ready_paper_') && $v === (string)$paper['paper_code']) unset($_SESSION[$k]);
    }
    $paper['question_ids_json'] = json_encode(array_values($ids));
    $paper['pattern_json'] = json_encode($pattern, JSON_UNESCAPED_UNICODE);
    $view = saved_paper_view($pdo, $paper, $user, $medium, $answerKey);
    ob_start();
    render_paper($view['opts']);
    $html = ob_get_clean();
    $out(['ok' => true, 'msg' => $msg, 'html' => $html, 'count' => count($view['questions']),
        'marks' => rtrim(rtrim(number_format((float)$view['opts']['total_marks'], 2), '0'), '.'),
        'edited' => isset($pattern['original_ids']) || !empty($pattern['text_edits']),
        'limit' => $limit, 'used' => paper_edit_count(array_values($ids), $pattern)]);
}

// ---------- Page ----------
$code = trim((string)($_GET['code'] ?? ''));
$paper = ($pdo && $code !== '') ? fetch_paper_by_code($pdo, $code) : null;
$medium = in_array($_GET['medium'] ?? '', ['dual', 'english', 'urdu'], true) ? $_GET['medium'] : (string)($paper['medium'] ?? 'dual');
$answerKey = isset($_GET['answer_key']) ? !empty($_GET['answer_key']) : false;
$view = ($paper && can_edit_paper($user, $paper)) ? saved_paper_view($pdo, $paper, $user, $medium, $answerKey) : null;

include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
if (!$view) {
    ?>
<h1>Paper edit karo</h1>
<div class="alert err">Ye paper nahi mila, ya aapke account ka nahi hai. <?php if (!$user): ?>Bina login banaya paper sirf usi browser session mein edit hota hai. <?php endif; ?>Naya paper bana kar wahan se "Paper edit karo" dabao.</div>
<p><a class="btn" href="make-test.php">Apna test banao</a> <?php if ($user): ?><a class="btn ghost" href="dashboard.php">Dashboard</a><?php else: ?><a class="btn ghost" href="login.php">Log in</a><?php endif; ?></p>
    <?php
    include __DIR__ . '/includes/footer.php'; exit;
}
$subject = $view['subject'];
$classId = (int)$subject['class_id'];
$edited = isset($view['pattern']['original_ids']) || !empty($view['pattern']['text_edits']);
$limit = paper_edit_limit($user, $classId);
$used = paper_edit_count($view['ids'], $view['pattern']);
$backLabel = ['ready' => 'Ready test', 'mcq' => 'MCQ bank', 'make' => 'Apna test'][$view['kind']] ?? 'Wapas';
$self = fn(array $over) => 'paper-edit.php?' . http_build_query(array_merge(['code' => $code, 'medium' => $medium] + ($answerKey ? ['answer_key' => 1] : []), $over));
$chapterList = [];
foreach (fetch_chapters($pdo, (int)$subject['id']) as $ch) {
    $chapterList[] = ['id' => (int)$ch['id'], 'n' => (int)$ch['number'], 't' => (string)$ch['title_en'], 'open' => can_access_chapter($user, $ch, $classId)];
}
?>
<a class="back-pill no-print" href="<?= e($view['back']) ?>"><small>&larr; <?= e($backLabel) ?></small><b><?= e($subject['class_label']) ?> — <?= e($subject['name']) ?></b></a>
<nav class="breadcrumb no-print"><a href="index.php">Home</a><span class="sep">/</span><a href="class.php?id=<?= $classId ?>"><?= e($subject['class_label']) ?></a><span class="sep">/</span><a href="subject.php?id=<?= (int)$subject['id'] ?>"><?= e($subject['name']) ?></a><span class="sep">/</span><span class="here">Paper edit</span></nav>
<h1 class="no-print" style="font-size:28px">Paper edit karo <span class="badge free">Edit mode</span></h1>
<p class="pe-intro no-print">Kisi bhi sawal par <b>tap/click</b> karo: doosre chapter se sawal chuno, random badlo, text likho ya hatao. Sirf ye paper badalta hai, question bank nahi.</p>
<?php if ($limit === 0): ?><div class="alert no-print">Paper edit <b>Pro feature</b> hai. Paper print ya PDF ho sakta hai, magar sawal badalne ke liye <a href="<?= e(go_pro_url($classId)) ?>">Go Pro</a> karo.</div>
<?php elseif ($limit !== null): ?><div class="alert no-print">Free account: har paper ke <b><?= (int)$limit ?> sawal</b> badal sakte ho (badalna, text likhna ya hatana). Pro par jitne chaho — <a href="<?= e(go_pro_url($classId)) ?>">Go Pro</a>.</div><?php endif; ?>
<?php if ($view['missing']): ?><div class="alert no-print"><?= (int)$view['missing'] ?> sawal ab question bank mein active nahi, woh paper mein nahi dikhte.</div><?php endif; ?>

<div class="paper-layout" id="pe-root" data-code="<?= e($code) ?>" data-medium="<?= e($medium) ?>" data-answer-key="<?= $answerKey ? '1' : '0' ?>">
<?= paper_opts_start() ?><aside class="paper-side no-print"><?= paper_opts_head() ?>
  <div class="lbl">Medium</div>
  <span class="segmented" role="group" aria-label="Medium">
    <?php foreach (['dual' => 'Dual', 'english' => 'English', 'urdu' => 'Urdu'] as $mk => $ml): ?>
    <a class="<?= $medium === $mk ? 'active' : '' ?>" href="<?= e($self(['medium' => $mk])) ?>"><?= $ml ?></a>
    <?php endforeach; ?>
  </span>
  <div class="lbl">Answer key</div>
  <div class="switch-row"><span>Answer key dikhao</span>
    <label class="switch"><input type="checkbox" <?= $answerKey ? 'checked' : '' ?> aria-label="Answer key dikhao" onchange="var u=<?= e(json_encode($self(['answer_key' => null]))) ?>+(this.checked?'&answer_key=1':'');if(history.state&&history.state.tsSheet)location.replace(u);else location.href=u"><i></i></label>
  </div>
  <?= paper_code_switch() ?>
  <div class="lbl">Download / Print</div>
  <button class="btn red" type="button" onclick="window.print()" data-pb-pdf>Print / Save as PDF</button>
  <?= paper_save_button($subject, (string)$view['title'], (string)paper_saved_url($code, $medium, $answerKey), (float)$view['opts']['total_marks'], $medium, 'pe' . $code) ?>
  <?= word_download_form($user, $classId, $code, $medium, $answerKey) ?>
  <div class="lbl">Edit</div>
  <button class="btn ghost" type="button" id="pe-reset" <?= $edited ? '' : 'hidden' ?>>&#8634; Asal paper wapas</button>
  <a class="btn ghost" href="<?= e($view['back']) ?>">&larr; <?= e($backLabel) ?> par wapas</a>
  <p class="hint">Word aur PDF mein edit kiya hua paper hi aata hai.</p>
</aside></div>
<div class="paper-panel">
  <div class="paper-toolbar no-print">
    <span class="status-pill">&#9998; Edit mode</span>
    <span class="meta-pill"><b id="pe-count"><?= count($view['questions']) ?></b> sawal</span>
    <?php if ($limit !== null): ?><span class="meta-pill" id="pe-free">Free edit <b id="pe-used"><?= (int)$used ?></b>/<?= (int)$limit ?></span><?php endif; ?>
    <span class="meta-pill"><b id="pe-marks"><?= e(rtrim(rtrim(number_format((float)$view['opts']['total_marks'], 2), '0'), '.')) ?></b> marks</span>
    <span class="spacer"></span>
    <?= paper_save_button($subject, (string)$view['title'], (string)paper_saved_url($code, $medium, $answerKey), (float)$view['opts']['total_marks'], $medium, 'pe' . $code, 'btn small ghost', false) ?>
    <button class="btn small red" type="button" onclick="window.print()">Print</button>
  </div>
<?php render_paper($view['opts']); ?>
<?= paper_action_bar() ?>
</div>
</div>

<form id="pe-csrf" hidden><?= csrf_field() ?></form>
<script type="application/json" id="pe-chapters"><?= json_encode($chapterList, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<div class="modal-backdrop pe-backdrop no-print" id="pe-sheet" hidden>
  <div class="modal-card pe-card" role="dialog" aria-modal="true" aria-labelledby="pe-title">
    <button class="modal-close" type="button" data-pe-close aria-label="Band karo">&times;</button>
    <h2 class="pe-title" id="pe-title">Sawal</h2>
    <div class="pe-preview" id="pe-preview"></div>
    <div class="pe-view" data-view="menu">
      <button class="pe-act" type="button" data-pe-go="pick"><b>Doosra sawal chuno</b><small>Kisi bhi khule chapter se list mein se</small></button>
      <button class="pe-act" type="button" data-pe-do="random"><b>Random badlo</b><small>Isi chapter ka koi aur sawal</small></button>
      <button class="pe-act" type="button" data-pe-go="text"><b>Text edit karo</b><small>Sirf is paper mein, bank nahi badlega</small></button>
      <button class="pe-act pe-danger" type="button" data-pe-do="delete"><b>Hatao</b><small>Sawal paper se nikal do</small></button>
    </div>
    <div class="pe-view" data-view="pick" hidden>
      <button class="modal-back-link pe-back" type="button" data-back data-pe-go="menu">&larr; Wapas</button>
      <label for="pe-chapter">Chapter</label>
      <select id="pe-chapter"></select>
      <div class="pe-list" id="pe-list" role="list"></div>
    </div>
    <div class="pe-view" data-view="text" hidden>
      <button class="modal-back-link pe-back" type="button" data-back data-pe-go="menu">&larr; Wapas</button>
      <label for="pe-en">English</label>
      <textarea id="pe-en" rows="3" maxlength="2000"></textarea>
      <label for="pe-ur">Urdu</label>
      <textarea id="pe-ur" class="urdu" dir="rtl" rows="3" maxlength="2000"></textarea>
      <button class="btn" type="button" data-pe-do="text">Text save karo</button>
    </div>
    <p class="pe-msg" id="pe-msg" role="status" aria-live="polite"></p>
  </div>
</div>
<div class="pe-toast no-print" id="pe-toast" role="status" aria-live="polite" hidden></div>
<?php if ($limit !== 0): ?><script src="assets/js/paper-edit.js" defer></script><?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
