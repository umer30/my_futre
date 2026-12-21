<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

/**
 * Model Papers 2027 (PECTAA) — folder-driven: koi DB table, koi SQL nahi.
 * PDFs:  uploads/Model-Paper-2027/<9th-Class|10th-Class|1st-Year|2nd-Year>/<Subject>.pdf
 * Har request par folder scan hota hai: nayi PDF daalo to khud list mein aa jati hai.
 * uploads/ GitHub par nahi jata — live server par ye folder alag se upload karna hai.
 * uploads/.htaccess direct access band karta hai, is liye PDF sirf model-paper-file.php se milti hai
 * (realpath guard + sirf .pdf + sirf wohi file jo scan mein aaye).
 */

const MP_DIR = 'uploads/Model-Paper-2027';

/** slug => title, folder, style [rang, number, sup], sub-line. Rang DESIGN.md wale (9 blue, 10 purple, 1st teal, 2nd orange). */
function mp_classes(): array {
    return [
        '9th-class'  => ['title' => '9th Class',  'folder' => '9th-Class',  'style' => ['cc-blue', '9', 'th'],    'sub' => 'Matric Part-I'],
        '10th-class' => ['title' => '10th Class', 'folder' => '10th-Class', 'style' => ['cc-purple', '10', 'th'], 'sub' => 'Matric Part-II'],
        '1st-year'   => ['title' => '1st Year',   'folder' => '1st-Year',   'style' => ['cc-teal', '1', 'st'],    'sub' => 'Intermediate Part-I'],
        '2nd-year'   => ['title' => '2nd Year',   'folder' => '2nd-Year',   'style' => ['cc-orange', '2', 'nd'],  'sub' => 'Intermediate Part-II'],
    ];
}

function mp_url(?string $slug = null): string {
    return 'model-papers.php' . ($slug !== null && $slug !== '' ? '?class=' . rawurlencode($slug) : '');
}

/** PDF ka relative link (har value rawurlencode). Page apna $base aage lagata hai — localhost/domain kabhi nahi. */
function mp_file_url(string $slug, string $file, bool $download = false): string {
    return 'model-paper-file.php?class=' . rawurlencode($slug) . '&file=' . rawurlencode($file) . ($download ? '&dl=1' : '');
}

function mp_root(): ?string {
    $r = realpath(__DIR__ . '/../' . MP_DIR);
    return ($r && is_dir($r)) ? $r : null;
}

/** Class folder ki asal path (server par naam ka case mukhtalif ho to bhi), warna null. */
function mp_class_dir(string $slug): ?string {
    $classes = mp_classes();
    $root = mp_root();
    if (!isset($classes[$slug]) || !$root) return null;
    $want = strtolower($classes[$slug]['folder']);
    foreach (scandir($root) ?: [] as $name) {
        if ($name === '' || $name[0] === '.') continue;
        $p = $root . DIRECTORY_SEPARATOR . $name;
        if (strtolower($name) === $want && is_dir($p)) return $p;
    }
    return null;
}

/** "Physics-Tech.pdf" -> "Physics (Tech)", "ICT.pdf" -> "ICT", baaki: hyphen -> space, title case. */
function mp_subject_title(string $file): string {
    $stem = preg_replace('/\.pdf$/i', '', basename($file));
    $tech = (bool)preg_match('/[-_ ]tech$/i', $stem);
    if ($tech) $stem = (string)preg_replace('/[-_ ]tech$/i', '', $stem);
    $map = ['ict' => 'ICT', 'islamiat' => 'Islamiat', 'masihi-taleem' => 'Masihi Taleem', 'pakistan-studies' => 'Pakistan Studies',
        'computer-science' => 'Computer Science', 'general-science' => 'General Science', 'communication-skills' => 'Communication Skills',
        'health-sciences' => 'Health Sciences', 'fashion-designing' => 'Fashion Designing', 'tarjuma-tul-quran' => 'Tarjuma-tul-Quran'];
    $key = strtolower(trim($stem));
    if (isset($map[$key])) {
        $title = $map[$key];
    } else {
        $words = preg_split('/[-_\s]+/', trim($stem), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        // Chhote ALL-CAPS lafz (ICT, GS) waise hi rehte hain; baaki Title Case.
        $title = implode(' ', array_map(static fn($w) => (strlen($w) <= 4 && strtoupper($w) === $w && preg_match('/[A-Z]/', $w))
            ? $w : ucfirst(strtolower($w)), $words));
    }
    if ($title === '') $title = 'Model Paper';
    return $tech ? $title . ' (Tech)' : $title;
}

/** Card ka chhota nishan: "Computer Science (Tech)" -> "CS", "ICT" -> "ICT", "Physics" -> "Ph". */
function mp_abbr(string $title): string {
    $t = trim((string)preg_replace('/\s*\(Tech\)$/', '', $title));
    if ($t !== '' && strlen($t) <= 4 && strtoupper($t) === $t) return $t;
    $words = preg_split('/[\s-]+/', $t, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($words) >= 2) return strtoupper($words[0][0] . $words[1][0]);
    return $t !== '' ? ucfirst(strtolower(substr($t, 0, 2))) : 'MP';
}

/** Groups ki tarteeb: pehle compulsory, phir science, phir Tech / skills. */
function mp_group_labels(): array {
    return ['compulsory' => 'Compulsory', 'science' => 'Science', 'tech' => 'Tech & skills'];
}

/** [group, rank] — sorting har class mein ek jaisi. */
function mp_subject_rank(string $file): array {
    $stem = strtolower(preg_replace('/\.pdf$/i', '', basename($file)));
    $compulsory = ['english', 'urdu', 'islamiat', 'masihi-taleem', 'mathematics', 'pakistan-studies', 'tarjuma-tul-quran'];
    $science = ['physics', 'chemistry', 'biology', 'computer-science', 'general-science'];
    if (preg_match('/[-_ ]tech$/', $stem)) {
        $baseKey = (string)preg_replace('/[-_ ]tech$/', '', $stem);
        $i = array_search($baseKey, $science, true);
        return ['tech', $i === false ? 50 : (int)$i];
    }
    if (($i = array_search($stem, $compulsory, true)) !== false) return ['compulsory', (int)$i];
    if (($i = array_search($stem, $science, true)) !== false) return ['science', (int)$i];
    return ['tech', 100]; // Agriculture, ICT, Communication Skills waghera: naam ke hisaab se
}

function mp_size(int $bytes): string {
    return $bytes >= 1048576 ? number_format($bytes / 1048576, 1) . ' MB' : max(1, (int)round($bytes / 1024)) . ' KB';
}

/**
 * Class ki PDFs, sorted. Sirf .pdf files (case-insensitive), hidden/dot files aur folders nahi.
 * @return list<array{file:string,title:string,bytes:int,size:string,group:string,mtime:int}>
 */
function mp_files(string $slug): array {
    $dir = mp_class_dir($slug);
    if (!$dir) return [];
    $out = [];
    foreach (scandir($dir) ?: [] as $name) {
        if ($name === '' || $name[0] === '.' || !preg_match('/\.pdf$/i', $name)) continue;
        $p = $dir . DIRECTORY_SEPARATOR . $name;
        if (!is_file($p)) continue;
        [$group, $rank] = mp_subject_rank($name);
        $bytes = (int)filesize($p);
        $out[] = ['file' => $name, 'title' => mp_subject_title($name), 'bytes' => $bytes, 'size' => mp_size($bytes),
            'group' => $group, 'rank' => $rank, 'mtime' => (int)filemtime($p)];
    }
    $gOrder = array_flip(array_keys(mp_group_labels()));
    usort($out, static fn($a, $b) => [$gOrder[$a['group']], $a['rank'], $a['title']] <=> [$gOrder[$b['group']], $b['rank'], $b['title']]);
    return $out;
}

/**
 * Download/view guard: file ka naam scan ki list mein hona chahiye, realpath class folder ke andar,
 * sirf .pdf. Path traversal (../, \, null byte, absolute path) yahin ruk jata hai.
 */
function mp_find_file(string $slug, string $file): ?string {
    if ($file === '' || strlen($file) > 200 || $file !== basename($file) || strpbrk($file, "/\\\0") !== false
        || !preg_match('/\.pdf$/i', $file)) return null;
    $dir = mp_class_dir($slug);
    if (!$dir) return null;
    $listed = false;
    foreach (mp_files($slug) as $f) if ($f['file'] === $file) { $listed = true; break; }
    if (!$listed) return null;
    $path = realpath($dir . DIRECTORY_SEPARATOR . $file);
    $baseDir = realpath($dir);
    if (!$path || !$baseDir || strpos($path, $baseDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) return null;
    return $path;
}

/** Download ka saaf naam: Model-Paper-2027-9th-Class-Physics-Tech.pdf */
function mp_download_name(string $slug, string $file): string {
    $cls = mp_classes()[$slug]['folder'] ?? 'Class';
    return 'Model-Paper-2027-' . $cls . '-' . (trim((string)preg_replace('/[^A-Za-z0-9]+/', '-', mp_subject_title($file)), '-') ?: 'Paper') . '.pdf';
}

/**
 * Admin status: root ke andar anjaan cheezein, har class ke ignored (non-PDF) files aur kharab PDFs.
 * @return array{root:bool, unknown:list<string>, classes:array<string,array{dir:bool,files:list<array>,ignored:list<string>,bad:array<string,string>}>}
 */
function mp_status_report(): array {
    $root = mp_root();
    $classes = mp_classes();
    $report = ['root' => (bool)$root, 'unknown' => [], 'classes' => []];
    if ($root) {
        $known = array_map(static fn($c) => strtolower($c['folder']), $classes);
        foreach (scandir($root) ?: [] as $name) {
            if ($name === '' || $name[0] === '.') continue;
            if (!in_array(strtolower($name), $known, true)) $report['unknown'][] = $name . (is_dir($root . DIRECTORY_SEPARATOR . $name) ? '/' : '');
        }
    }
    foreach ($classes as $slug => $c) {
        $dir = mp_class_dir($slug);
        $files = $dir ? mp_files($slug) : [];
        $ignored = []; $bad = [];
        if ($dir) {
            foreach (scandir($dir) ?: [] as $name) {
                if ($name === '' || $name[0] === '.') continue;
                $p = $dir . DIRECTORY_SEPARATOR . $name;
                if (is_dir($p)) $ignored[] = $name . '/';
                elseif (!preg_match('/\.pdf$/i', $name)) $ignored[] = $name;
            }
            foreach ($files as $f) {
                $p = $dir . DIRECTORY_SEPARATOR . $f['file'];
                if ($f['bytes'] === 0) $bad[$f['file']] = 'Khaali file (0 bytes)';
                elseif (function_exists('mime_content_type') && mime_content_type($p) !== 'application/pdf') $bad[$f['file']] = 'Asal PDF nahi lagti — site par nahi khulegi';
            }
        }
        $report['classes'][$slug] = ['dir' => (bool)$dir, 'files' => $files, 'ignored' => $ignored, 'bad' => $bad];
    }
    return $report;
}
