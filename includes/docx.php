<?php
declare(strict_types=1);

/** Minimal .docx (WordprocessingML) builder — no Composer needed, only PHP ZipArchive. */

function docx_xml_escape(string $s): string {
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? $s;
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function docx_para(string $text, array $o = []): string {
    $align = $o['align'] ?? 'left';
    $size = (int)($o['size'] ?? 22); // half-points: 22 = 11pt
    $pPr = '<w:pPr>';
    if (!empty($o['rtl'])) $pPr .= '<w:bidi/>';
    // <w:bidi/> paragraph mein Word jc ko logical samajhta hai: "left" = start (RTL mein daayan), "right" = end (baayan).
    // Hamara 'align' hamesha nazar wali taraf hai, is liye RTL mein ulta likho.
    $visAlign = $align;
    if (!empty($o['rtl']) && ($align === 'left' || $align === 'right')) $align = $align === 'right' ? 'left' : 'right';
    $pPr .= '<w:jc w:val="' . $align . '"/>';
    $pPr .= '<w:spacing w:after="' . (int)($o['after'] ?? 120) . '"/></w:pPr>';
    $rPr = '<w:rPr>';
    if (!empty($o['bold'])) $rPr .= '<w:b/>';
    if (!empty($o['rtl'])) $rPr .= '<w:rtl/>';
    $rPr .= '<w:sz w:val="' . $size . '"/><w:szCs w:val="' . $size . '"/></w:rPr>';
    // Preserve line breaks.
    $parts = explode("\n", $text);
    $runs = '';
    foreach ($parts as $i => $part) {
        if ($i > 0) $runs .= '<w:r>' . $rPr . '<w:br/></w:r>';
        if ($part === '') continue;
        // 'math' => true: $...$ tukre asli Word equation (includes/math.php); ghalat formula saada text
        $segs = [['t', $part]];
        if (!empty($o['math']) && str_contains($part, '$') && function_exists('math_split')) {
            try { $segs = math_split($part); } catch (MathError) { $segs = [['t', $part]]; }
        }
        // Sirf ek formula wali line ko Word "display" equation bana kar beech mein rakhta hai — apni taraf rakho
        $solo = count($parts) === 1 && count(array_filter($segs, static fn($g) => $g[0] === 't' && trim($g[1]) !== '')) === 0
            && count(array_filter($segs, static fn($g) => $g[0] === 'm')) === 1;
        foreach ($segs as [$k, $v]) {
            if ($k === 'm') {
                try {
                    $om = math_omml($v, $size);
                    $runs .= $solo ? '<m:oMathPara><m:oMathParaPr><m:jc m:val="' . $visAlign . '"/></m:oMathParaPr>' . $om . '</m:oMathPara>' : $om;
                    continue;
                } catch (MathError) {}
            }
            if ($solo && trim($v) === '') continue;
            if ($v !== '') $runs .= '<w:r>' . $rPr . '<w:t xml:space="preserve">' . docx_xml_escape($v) . '</w:t></w:r>';
        }
    }
    return '<w:p>' . $pPr . $runs . '</w:p>';
}

function docx_table(array $rows, bool $headerBold = true): string {
    $xml = '<w:tbl><w:tblPr><w:tblW w:w="0" w:type="auto"/>'
        . '<w:tblBorders>'
        . '<w:top w:val="single" w:sz="6"/><w:left w:val="single" w:sz="6"/>'
        . '<w:bottom w:val="single" w:sz="6"/><w:right w:val="single" w:sz="6"/>'
        . '<w:insideH w:val="single" w:sz="6"/><w:insideV w:val="single" w:sz="6"/>'
        . '</w:tblBorders></w:tblPr>';
    foreach ($rows as $ri => $row) {
        $xml .= '<w:tr>';
        foreach ($row as $cell) {
            $xml .= '<w:tc>' . docx_para((string)$cell, [
                'bold' => $headerBold && $ri === 0,
                'align' => 'center', 'size' => 20, 'after' => 40,
            ]) . '</w:tc>';
        }
        $xml .= '</w:tr>';
    }
    return $xml . '</w:tbl>' . docx_para('', ['after' => 80]);
}

/**
 * Build a .docx binary string, or null if ZipArchive is unavailable.
 * $opts: subject, user, title, mcqs, shorts, longs, others, total_marks,
 *        time, medium, answer_key, code
 */
function build_paper_docx(array $opts): ?string {
    if (!class_exists('ZipArchive')) return null;
    $subject = $opts['subject'];
    $user = $opts['user'] ?? null;
    $medium = $opts['medium'] ?? 'dual';
    $showEn = $medium !== 'urdu';
    $showUr = $medium !== 'english';
    $mcqs = $opts['mcqs'] ?? [];
    $instName = $user['institute_name'] ?? $user['name'] ?? 'Your Institute Name';

    $body = '';
    $body .= docx_para((string)$instName, ['bold' => true, 'align' => 'center', 'size' => 32]);
    if ($user && (!empty($user['address']) || !empty($user['phone']))) {
        $body .= docx_para(trim(($user['address'] ?? '') . ' ' . ($user['phone'] ?? '')), ['align' => 'center', 'size' => 20]);
    }
    $title = trim(($subject['class_label'] ?? '') . ' — ' . ($subject['name'] ?? '') . (!empty($opts['title']) ? ' — ' . $opts['title'] : ''));
    $body .= docx_para($title, ['bold' => true, 'align' => 'center', 'size' => 26]);
    $body .= docx_para('Name: ____________    Roll No: ______    Section: ______    Date: __________', ['size' => 20]);
    $marks = rtrim(rtrim(number_format((float)($opts['total_marks'] ?? 0), 2), '0'), '.');
    $body .= docx_para('Total Marks: ' . $marks
        . (!empty($opts['time']) ? '    Time: ' . (int)$opts['time'] . ' minutes' : '')
        . '    Obtained: ______' . ((string)($opts['code'] ?? '') !== '' ? '    Paper Code: ' . $opts['code'] : ''), ['size' => 20]);
    if (!empty($opts['attempt_note'])) $body .= docx_para((string)$opts['attempt_note'], ['size' => 20]);

    if ($mcqs) {
        $body .= docx_para('MCQ Bubble Sheet', ['bold' => true, 'align' => 'center', 'size' => 24]);
        $rows = [['Q', 'A', 'B', 'C', 'D', 'Q', 'A', 'B', 'C', 'D']];
        for ($i = 0; $i < count($mcqs); $i += 2) {
            $row = [(string)($i + 1), '○', '○', '○', '○'];
            if (isset($mcqs[$i + 1])) $row = array_merge($row, [(string)($i + 2), '○', '○', '○', '○']);
            else $row = array_merge($row, ['', '', '', '', '']);
            $rows[] = $row;
        }
        $body .= docx_table($rows);
    }

    $questionText = function (array $q, int $num) use ($showEn, $showUr): string {
        $xml = '';
        $en = $showEn ? trim((string)($q['text_en'] ?? '')) : '';
        $ur = $showUr ? trim((string)($q['text_ur'] ?? '')) : '';
        $main = $en !== '' ? $en : $ur;
        $xml .= docx_para('Q' . $num . '. ' . $main . ' (' . ($q['marks'] ?? '') . ')', ['size' => 22, 'after' => 40]);
        if ($en !== '' && $ur !== '') {
            $xml .= docx_para($ur, ['size' => 22, 'rtl' => true, 'align' => 'right', 'after' => 40]);
        }
        return $xml;
    };

    if ($mcqs) {
        $body .= docx_para('Section A — MCQs', ['bold' => true, 'align' => 'center', 'size' => 24]);
        foreach ($mcqs as $i => $q) {
            $body .= $questionText($q, $i + 1);
            $qopts = json_decode($q['options_json'] ?? '{}', true) ?: [];
            foreach (['A', 'B', 'C', 'D'] as $letter) {
                if (!isset($qopts[$letter])) continue;
                $en = $showEn ? trim((string)($qopts[$letter]['en'] ?? '')) : '';
                $ur = $showUr ? trim((string)($qopts[$letter]['ur'] ?? '')) : '';
                $text = $letter . ') ' . trim($en . ($en !== '' && $ur !== '' ? ' — ' : '') . $ur);
                $body .= docx_para($text, ['size' => 22, 'after' => 20]);
            }
        }
    }
    foreach ([['Section B — Short Questions', $opts['shorts'] ?? []],
              ['Section C — Long Questions', $opts['longs'] ?? []],
              ['Section D — Other Questions', $opts['others'] ?? []]] as [$heading, $list]) {
        if (!$list) continue;
        $body .= docx_para($heading, ['bold' => true, 'align' => 'center', 'size' => 24]);
        foreach ($list as $i => $q) $body .= $questionText($q, $i + 1);
    }

    // Institute profile: paper ke aakhir mein user ki apni line (answer key se pehle).
    $footerLine = trim((string)($user['paper_footer'] ?? ''));
    if ($footerLine !== '') $body .= docx_para($footerLine, ['align' => 'center', 'size' => 18]);

    if (!empty($opts['answer_key']) && $mcqs) {
        $body .= docx_para('MCQ Answer Key', ['bold' => true, 'align' => 'center', 'size' => 24]);
        $rows = [['Q', 'Answer', 'Q', 'Answer', 'Q', 'Answer', 'Q', 'Answer', 'Q', 'Answer']];
        for ($i = 0; $i < count($mcqs); $i += 5) {
            $row = [];
            for ($j = 0; $j < 5; $j++) {
                $idx = $i + $j;
                $row[] = isset($mcqs[$idx]) ? (string)($idx + 1) : '';
                $row[] = isset($mcqs[$idx]) ? (string)($mcqs[$idx]['correct_option'] ?? '-') : '';
            }
            $rows[] = $row;
        }
        $body .= docx_table($rows);
    }

    $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math"><w:body>'
        . $body
        . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/>'
        . '<w:pgMar w:top="720" w:right="720" w:bottom="720" w:left="720"/></w:sectPr>'
        . '</w:body></w:document>';
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/>'
        . '<w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Calibri"/>'
        . '<w:sz w:val="22"/><w:szCs w:val="22"/></w:rPr></w:style></w:styles>';
    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
        . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
        . '</Types>';
    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
        . '</Relationships>';
    $docRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    $tmp = tempnam(sys_get_temp_dir(), 'docx');
    if ($tmp === false) return null;
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        @unlink($tmp);
        return null;
    }
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('word/document.xml', $document);
    $zip->addFromString('word/styles.xml', $styles);
    $zip->addFromString('word/_rels/document.xml.rels', $docRels);
    $zip->close();
    $bin = file_get_contents($tmp);
    @unlink($tmp);
    return $bin === false ? null : $bin;
}

/** Package document body XML into .docx binary (shared by bundle builder). */
function docx_package(string $body): ?string {
    $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math"><w:body>'
        . $body
        . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/>'
        . '<w:pgMar w:top="720" w:right="720" w:bottom="720" w:left="720"/></w:sectPr>'
        . '</w:body></w:document>';
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/>'
        . '<w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Calibri"/>'
        . '<w:sz w:val="22"/><w:szCs w:val="22"/></w:rPr></w:style></w:styles>';
    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
        . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
        . '</Types>';
    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
        . '</Relationships>';
    $docRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';
    $tmp = tempnam(sys_get_temp_dir(), 'docx');
    if ($tmp === false) return null;
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { @unlink($tmp); return null; }
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('word/document.xml', $document);
    $zip->addFromString('word/styles.xml', $styles);
    $zip->addFromString('word/_rels/document.xml.rels', $docRels);
    $zip->close();
    $bin = file_get_contents($tmp);
    @unlink($tmp);
    return $bin === false ? null : $bin;
}

/**
 * Complete subject file .docx: every chapter (page break per chapter),
 * MCQ + short + long, answer key at end.
 * $opts: subject, user, title, chapters [['chapter'=>row,'questions'=>rows]...], medium, answer_key
 */
function build_bundle_docx(array $opts): ?string {
    if (!class_exists('ZipArchive')) return null;
    $subject = $opts['subject'];
    $user = $opts['user'] ?? null;
    $medium = $opts['medium'] ?? 'dual';
    $showEn = $medium !== 'urdu';
    $showUr = $medium !== 'english';
    $instName = $user['institute_name'] ?? $user['name'] ?? 'Your Institute Name';
    $body = docx_para((string)$instName, ['bold' => true, 'align' => 'center', 'size' => 32]);
    if ($user && (!empty($user['address']) || !empty($user['phone']))) {
        $body .= docx_para(trim(($user['address'] ?? '') . ' ' . ($user['phone'] ?? '')), ['align' => 'center', 'size' => 20]);
    }
    $body .= docx_para(trim(($subject['class_label'] ?? '') . ' — ' . ($subject['name'] ?? '') . ' — ' . ($opts['title'] ?? 'Complete File')),
        ['bold' => true, 'align' => 'center', 'size' => 26]);
    $qtext = function (array $q, int $num) use ($showEn, $showUr): string {
        $en = $showEn ? trim((string)($q['text_en'] ?? '')) : '';
        $ur = $showUr ? trim((string)($q['text_ur'] ?? '')) : '';
        $main = $en !== '' ? $en : $ur;
        $xml = docx_para('Q' . $num . '. ' . $main . ' (' . ($q['marks'] ?? '') . ')', ['size' => 22, 'after' => 40]);
        if ($en !== '' && $ur !== '') $xml .= docx_para($ur, ['size' => 22, 'rtl' => true, 'align' => 'right', 'after' => 40]);
        return $xml;
    };
    $answerKeys = [];
    foreach (($opts['chapters'] ?? []) as $idx => $item) {
        $ch = $item['chapter'];
        if ($idx > 0) $body .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
        $body .= docx_para('Chapter ' . ($ch['number'] ?? '') . ': ' . ($ch['title_en'] ?? ''), ['bold' => true, 'align' => 'center', 'size' => 26]);
        if (!empty($ch['title_ur'])) $body .= docx_para((string)$ch['title_ur'], ['bold' => true, 'align' => 'center', 'size' => 24, 'rtl' => true]);
        $mcqs = []; $shorts = []; $longs = []; $others = [];
        foreach (($item['questions'] ?? []) as $q) {
            if ($q['type'] === 'mcq') $mcqs[] = $q;
            elseif ($q['type'] === 'short') $shorts[] = $q;
            elseif ($q['type'] === 'long') $longs[] = $q;
            else $others[] = $q;
        }
        if ($mcqs) {
            $body .= docx_para('Section A — MCQs', ['bold' => true, 'align' => 'center', 'size' => 24]);
            foreach ($mcqs as $i => $q) {
                $body .= $qtext($q, $i + 1);
                $qopts = json_decode($q['options_json'] ?? '{}', true) ?: [];
                foreach (['A', 'B', 'C', 'D'] as $letter) {
                    if (!isset($qopts[$letter])) continue;
                    $en = $showEn ? trim((string)($qopts[$letter]['en'] ?? '')) : '';
                    $ur = $showUr ? trim((string)($qopts[$letter]['ur'] ?? '')) : '';
                    $body .= docx_para($letter . ') ' . trim($en . ($en !== '' && $ur !== '' ? ' — ' : '') . $ur), ['size' => 22, 'after' => 20]);
                }
            }
            if (!empty($opts['answer_key'])) {
                $keys = [];
                foreach ($mcqs as $i => $q) $keys[] = ($i + 1) . ':' . ($q['correct_option'] ?? '-');
                $answerKeys[] = 'Chapter ' . ($ch['number'] ?? '') . ' — ' . implode('  ', $keys);
            }
        }
        foreach ([['Section B — Short Questions', $shorts], ['Section C — Long Questions', $longs], ['Section D — Other Questions', $others]] as [$heading, $list]) {
            if (!$list) continue;
            $body .= docx_para($heading, ['bold' => true, 'align' => 'center', 'size' => 24]);
            foreach ($list as $i => $q) $body .= $qtext($q, $i + 1);
        }
    }
    if ($answerKeys) {
        $body .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
        $body .= docx_para('MCQ Answer Key', ['bold' => true, 'align' => 'center', 'size' => 26]);
        foreach ($answerKeys as $line) $body .= docx_para($line, ['size' => 22]);
    }
    return docx_package($body);
}
