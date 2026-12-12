<?php
require_once __DIR__ . '/../includes/auth.php';
$base = '../'; $pageTitle = 'Admin — Import Questions';
$user = require_admin('../');
$pdo = db();

$columns = ['chapter_id','class_name','subject_slug','chapter_number','type','marks','text_en','text_ur',
    'option_a_en','option_a_ur','option_b_en','option_b_ur','option_c_en','option_c_ur','option_d_en','option_d_ur',
    'correct_option','is_exercise'];

// Downloadable template (admin only, checked above).
if (isset($_GET['template'])) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="questions-import-template.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Urdu correctly
    fputcsv($out, $columns);
    fputcsv($out, ['', '9', 'physics', '1', 'mcq', '1', '[Sample import] SI unit of length is?', 'SI میں لمبائی کی اکائی ہے؟',
        'Metre', 'میٹر', 'Kilogram', 'کلوگرام', 'Second', 'سیکنڈ', 'Ampere', 'ایمپیئر', 'A', '0']);
    fputcsv($out, ['', '9', 'physics', '1', 'short', '2', '[Sample import] Define physical quantity.', 'طبیعی مقدار کی تعریف کریں۔',
        '', '', '', '', '', '', '', '', '', '0']);
    fclose($out);
    exit;
}

$result = null; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    $file = $_FILES['csv'] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $errors[] = 'CSV file upload nahi hui.';
    } elseif (($file['size'] ?? 0) > 2097152) {
        $errors[] = 'File bohat bari hai (max 2 MB).';
    } else {
        $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        $mime = mime_content_type($file['tmp_name']);
        $allowedMimes = ['text/csv', 'text/plain', 'application/vnd.ms-excel', 'application/csv'];
        if ($ext !== 'csv' || !in_array($mime, $allowedMimes, true)) {
            $errors[] = 'Sirf .csv file allowed hai.';
        } else {
            $handle = fopen($file['tmp_name'], 'r');
            if (!$handle) {
                $errors[] = 'File khul nahi saki.';
            } else {
                $header = fgetcsv($handle);
                if ($header === false) {
                    $errors[] = 'CSV khaali hai.';
                } else {
                    // Normalise header names (strip BOM, spaces, case).
                    $header = array_map(fn($h) => strtolower(trim(str_replace("\xEF\xBB\xBF", '', (string)$h))), $header);
                    // text_ur can substitute for text_en, so only type is strictly required in header.
                    $missing = array_diff(['type'], $header);
                    if ($missing) {
                        $errors[] = 'CSV header mein ye column missing hai: ' . implode(', ', $missing) . '. Template download karke usi format mein bharo.';
                    } else {
                        $insert = $pdo->prepare('INSERT INTO questions (chapter_id,type,marks,text_en,text_ur,options_json,correct_option,is_exercise) VALUES (?,?,?,?,?,?,?,?)');
                        $chapterCache = [];
                        $resolveChapter = function (array $row) use ($pdo, &$chapterCache): ?int {
                            $chapterId = (int)($row['chapter_id'] ?? 0);
                            if ($chapterId > 0) {
                                if (!array_key_exists('id:' . $chapterId, $chapterCache)) {
                                    $st = $pdo->prepare('SELECT id FROM chapters WHERE id = ?');
                                    $st->execute([$chapterId]);
                                    $chapterCache['id:' . $chapterId] = $st->fetchColumn() ? $chapterId : null;
                                }
                                return $chapterCache['id:' . $chapterId];
                            }
                            $className = trim((string)($row['class_name'] ?? ''));
                            $slug = strtolower(trim((string)($row['subject_slug'] ?? '')));
                            $number = (int)($row['chapter_number'] ?? 0);
                            if ($className === '' || $slug === '' || $number <= 0) return null;
                            $key = $className . '|' . $slug . '|' . $number;
                            if (!array_key_exists($key, $chapterCache)) {
                                $st = $pdo->prepare('SELECT ch.id FROM chapters ch JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id WHERE c.name = ? AND s.slug = ? AND ch.number = ?');
                                $st->execute([$className, $slug, $number]);
                                $v = $st->fetchColumn();
                                $chapterCache[$key] = $v ? (int)$v : null;
                            }
                            return $chapterCache[$key];
                        };

                        $inserted = 0; $skipped = 0; $rowNo = 1; $validTypes = ['mcq','short','long','composition','grammar','translation'];
                        while (($cells = fgetcsv($handle)) !== false) {
                            $rowNo++;
                            if ($rowNo > 5001) { $errors[] = 'Row limit (5000) se zyada rows hain, baqi skip kar di.'; break; }
                            // Skip fully empty lines.
                            if (count(array_filter(array_map(fn($c) => trim((string)$c), $cells))) === 0) continue;
                            $row = [];
                            foreach ($header as $i => $name) $row[$name] = isset($cells[$i]) ? trim((string)$cells[$i]) : '';

                            $type = strtolower($row['type'] ?? '');
                            $textEn = $row['text_en'] ?? '';
                            $textUr = $row['text_ur'] ?? '';
                            $marksRaw = $row['marks'] ?? '';
                            $marks = $marksRaw === '' ? 1.0 : (float)$marksRaw;

                            if (!in_array($type, $validTypes, true)) {
                                $errors[] = "Row $rowNo: type ghalat hai ('" . $type . "'). Allowed: " . implode(', ', $validTypes) . '.';
                                $skipped++; continue;
                            }
                            if ($textEn === '' && $textUr === '') {
                                $errors[] = "Row $rowNo: text_en aur text_ur dono khaali hain.";
                                $skipped++; continue;
                            }
                            if (!is_numeric($marksRaw === '' ? '1' : $marksRaw) || $marks <= 0 || $marks > 100) {
                                $errors[] = "Row $rowNo: marks ghalat hain ('" . $marksRaw . "').";
                                $skipped++; continue;
                            }
                            $chapterId = $resolveChapter($row);
                            if (!$chapterId) {
                                $errors[] = "Row $rowNo: chapter nahi mila. chapter_id do, ya class_name + subject_slug + chapter_number sahi do (maslan 9, physics, 1).";
                                $skipped++; continue;
                            }
                            $options = null; $correct = null;
                            if ($type === 'mcq') {
                                $options = [];
                                $badOption = false;
                                foreach (['a','b','c','d'] as $l) {
                                    $en = $row['option_' . $l . '_en'] ?? '';
                                    $ur = $row['option_' . $l . '_ur'] ?? '';
                                    if ($en === '' && $ur === '') $badOption = true;
                                    $options[strtoupper($l)] = ['en' => $en, 'ur' => $ur];
                                }
                                $correct = strtoupper(trim($row['correct_option'] ?? ''));
                                if ($badOption) {
                                    $errors[] = "Row $rowNo: MCQ ke chaaron options (A-D, English ya Urdu) lazmi hain.";
                                    $skipped++; continue;
                                }
                                if (!in_array($correct, ['A','B','C','D'], true)) {
                                    $errors[] = "Row $rowNo: correct_option A, B, C ya D hona chahiye.";
                                    $skipped++; continue;
                                }
                                $options = json_encode($options, JSON_UNESCAPED_UNICODE);
                            }
                            $isExercise = in_array(strtolower($row['is_exercise'] ?? '0'), ['1','yes','true'], true) ? 1 : 0;
                            // Dedup: same chapter+type+text already in bank -> skip (re-import safe).
                            $dup = $pdo->prepare("SELECT COUNT(*) FROM questions WHERE chapter_id=? AND type=? AND COALESCE(text_en,'')=? AND COALESCE(text_ur,'')=?");
                            $dup->execute([$chapterId, $type, $textEn, $textUr]);
                            if ((int)$dup->fetchColumn() > 0) {
                                $errors[] = "Row $rowNo: ye sawal pehle se question bank mein hai, duplicate skip kar diya.";
                                $skipped++; continue;
                            }
                            try {
                                $insert->execute([$chapterId, $type, $marks, $textEn ?: null, $textUr ?: null, $options, $correct, $isExercise]);
                                $inserted++;
                            } catch (Throwable $ex) {
                                $errors[] = "Row $rowNo: database mein insert nahi hua.";
                                $skipped++;
                            }
                        }
                        $result = ['inserted' => $inserted, 'skipped' => $skipped];
                    }
                }
                fclose($handle);
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>
<h1>Bulk Import Questions (CSV)</h1>
<p><a href="index.php">Admin home</a> · <a href="questions.php">Questions</a> · <a href="ready-tests.php">Ready Tests</a></p>
<p>Pehle template download karo, Excel mein bharo, <b>CSV UTF-8</b> save karke yahan upload karo. Max 2 MB, max 5000 rows.</p>
<p><a class="btn" href="import-questions.php?template=1">Template CSV download karo</a></p>

<h2>Columns</h2>
<p><code><?= e(implode(', ', $columns)) ?></code></p>
<ul>
  <li>Chapter pehchan: ya <b>chapter_id</b> do, ya <b>class_name + subject_slug + chapter_number</b> (maslan <code>9</code>, <code>physics</code>, <code>1</code>). Sirf slug kaafi nahi, kyunki physics har class mein hai.</li>
  <li><b>type</b>: mcq / short / long / composition / grammar / translation</li>
  <li><b>marks</b>: number, maslan 1, 2, 5. Khaali chhoro to 1.</li>
  <li>MCQ ke liye chaaron options A-D (English ya Urdu) aur <b>correct_option</b> A/B/C/D lazmi hai.</li>
  <li><b>is_exercise</b>: 1 ya 0.</li>
  <li>Ghalat rows skip ho jati hain aur row number ke saath error list aati hai. Sahi rows insert ho jati hain.</li>
</ul>

<?php if ($result): ?>
<div class="alert ok">Import mukammal: <b><?= (int)$result['inserted'] ?></b> sawal insert hue, <b><?= (int)$result['skipped'] ?></b> rows skip huin.</div>
<?php endif; ?>
<?php if ($errors): ?>
<div class="alert err"><b>Errors:</b><ul>
<?php foreach (array_slice($errors, 0, 100) as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
<?php if (count($errors) > 100): ?><li>... aur <?= count($errors) - 100 ?> errors</li><?php endif; ?>
</ul></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
<?= csrf_field() ?>
<label>CSV file</label>
<input type="file" name="csv" accept=".csv,text/csv" required>
<p><button class="btn" type="submit">Import karo</button></p>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
