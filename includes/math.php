<?php
declare(strict_types=1);

/**
 * Formula support (Test Papers, Maths): paper ke matan mein $...$ ke andar chhota TeX subset.
 * Ek hi parse tree se teen cheezein banti hain:
 *   math_mathml()  browser / print ke liye MathML (Edge / Chrome / Safari / Firefox khud draw karte hain, koi JS nahi)
 *   math_omml()    Word (.docx) ke liye asli Word equation (OMML)
 *   math_plain()   saada linear text (fallback)
 * Syntax: database/test-papers/README.md ("Maths formulas"). Ghalat syntax par MathError (tools/check-math.php pakarta hai).
 */

final class MathError extends RuntimeException {}

const MATH_GREEK = [
    'alpha' => 'α', 'beta' => 'β', 'gamma' => 'γ', 'delta' => 'δ', 'epsilon' => 'ε', 'varepsilon' => 'ε', 'zeta' => 'ζ',
    'eta' => 'η', 'theta' => 'θ', 'iota' => 'ι', 'kappa' => 'κ', 'lambda' => 'λ', 'mu' => 'μ', 'nu' => 'ν', 'xi' => 'ξ',
    'pi' => 'π', 'rho' => 'ρ', 'sigma' => 'σ', 'tau' => 'τ', 'phi' => 'φ', 'varphi' => 'φ', 'chi' => 'χ', 'psi' => 'ψ',
    'omega' => 'ω', 'Gamma' => 'Γ', 'Delta' => 'Δ', 'Theta' => 'Θ', 'Lambda' => 'Λ', 'Pi' => 'Π', 'Sigma' => 'Σ',
    'Phi' => 'Φ', 'Psi' => 'Ψ', 'Omega' => 'Ω',
];
const MATH_OPS = [
    'times' => '×', 'div' => '÷', 'pm' => '±', 'mp' => '∓', 'cdot' => '·', 'neq' => '≠', 'ne' => '≠', 'le' => '≤',
    'leq' => '≤', 'ge' => '≥', 'geq' => '≥', 'lt' => '<', 'gt' => '>', 'approx' => '≈', 'equiv' => '≡', 'sim' => '∼',
    'cong' => '≅', 'propto' => '∝', 'to' => '→', 'rightarrow' => '→', 'leftarrow' => '←', 'Rightarrow' => '⇒',
    'Leftrightarrow' => '⇔', 'leftrightarrow' => '↔', 'in' => '∈', 'notin' => '∉', 'subset' => '⊂', 'subseteq' => '⊆',
    'supset' => '⊃', 'cup' => '∪', 'cap' => '∩', 'emptyset' => '∅', 'varnothing' => '∅', 'infty' => '∞',
    'therefore' => '∴', 'because' => '∵', 'angle' => '∠', 'triangle' => '△', 'parallel' => '∥', 'perp' => '⊥',
    'circ' => '∘', 'degree' => '°', 'ldots' => '…', 'cdots' => '⋯', 'dots' => '…', 'forall' => '∀', 'exists' => '∃',
    'neg' => '¬', 'land' => '∧', 'wedge' => '∧', 'lor' => '∨', 'vee' => '∨', 'sum' => '∑', 'prod' => '∏',
    'prime' => '′', 'mid' => '|', 'vert' => '|', 'lvert' => '|', 'rvert' => '|', 'langle' => '⟨', 'rangle' => '⟩',
    'odot' => '⊙', 'oplus' => '⊕', 'setminus' => '∖', 'backslash' => '\\',
];
const MATH_FUNCS = ['sin', 'cos', 'tan', 'cot', 'sec', 'csc', 'cosec', 'log', 'ln', 'exp', 'lim', 'max', 'min', 'det', 'adj', 'mod'];
const MATH_ENVS = ['matrix' => ['', ''], 'bmatrix' => ['[', ']'], 'pmatrix' => ['(', ')'], 'vmatrix' => ['|', '|'], 'Bmatrix' => ['{', '}'], 'cases' => ['{', '']];
const MATH_ACCENTS = ['vec' => '→', 'overrightarrow' => '→', 'hat' => '^', 'bar' => '¯', 'overline' => '‾', 'dot' => '˙', 'tilde' => '~'];

/** $s (bina $ ke) ko tree mein badlo. */
function math_parse(string $s): array {
    $s = str_replace("\x1E", '|', $s); // paper parser ne | ko chhupaya tha
    $toks = math_tokens($s);
    $i = 0;
    $row = math_parse_row($toks, $i, []);
    if ($i < count($toks)) throw new MathError('Faltu "' . $toks[$i][1] . '"');
    return $row;
}

/** @return list<array{0:string,1:string}> */
function math_tokens(string $s): array {
    $out = [];
    $chars = preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $n = count($chars);
    for ($i = 0; $i < $n; $i++) {
        $c = $chars[$i];
        if ($c === '\\') {
            $j = $i + 1;
            if ($j < $n && preg_match('/[A-Za-z]/', $chars[$j])) {
                $name = '';
                while ($j < $n && preg_match('/[A-Za-z]/', $chars[$j])) $name .= $chars[$j++];
                $out[] = ['cmd', $name];
                $i = $j - 1;
            } elseif ($j < $n) {
                $out[] = ['cmd', $chars[$j]];
                $i = $j;
            } else {
                throw new MathError('Akela \\');
            }
            continue;
        }
        if (ctype_digit($c) || ($c === '.' && $i + 1 < $n && ctype_digit($chars[$i + 1]))) {
            $num = $c;
            while ($i + 1 < $n && (ctype_digit($chars[$i + 1]) || ($chars[$i + 1] === '.' && $i + 2 < $n && ctype_digit($chars[$i + 2])))) $num .= $chars[++$i];
            $out[] = ['num', $num];
            continue;
        }
        if ($c === ' ' || $c === "\t" || $c === '~') { $out[] = ['sp', ' ']; continue; }
        if (in_array($c, ['{', '}', '^', '_', '&'], true)) { $out[] = [$c, $c]; continue; }
        $out[] = ['ch', $c];
    }
    return $out;
}

/** Row parse karo jab tak $stop (token type/value) na mile. */
function math_parse_row(array $t, int &$i, array $stop): array {
    $items = [];
    $n = count($t);
    while ($i < $n) {
        [$ty, $v] = $t[$i];
        if ($ty === 'sp') { $i++; continue; }
        if (in_array($ty, $stop, true) || ($ty === 'cmd' && in_array('\\' . $v, $stop, true))) break;
        if ($ty === '^' || $ty === '_') {
            $base = $items ? array_pop($items) : ['row', []];
            $i++;
            $arg = math_parse_arg($t, $i);
            if ($ty === '^' && ($arg === ['mo', '∘'] || $arg === ['row', [['mo', '∘']]])) $arg = ['mo', '°']; // 30^\circ = 30°
            if ($base[0] === 'subsup' || $base[0] === 'sub' || $base[0] === 'sup') {
                // x_1^2 ya x^2_1
                if ($base[0] === 'sub' && $ty === '^') { $base = ['subsup', $base[1], $base[2], $arg]; $items[] = $base; continue; }
                if ($base[0] === 'sup' && $ty === '_') { $base = ['subsup', $base[1], $arg, $base[2]]; $items[] = $base; continue; }
                throw new MathError('Do ' . $ty . ' ek saath — {} lagao');
            }
            $items[] = $ty === '^' ? ['sup', $base, $arg] : ['sub', $base, $arg];
            continue;
        }
        if ($ty === '}') throw new MathError('Band } zyada hai');
        if ($ty === '&') throw new MathError('& sirf matrix ke andar');
        $atom = math_parse_atom($t, $i);
        // unary minus / plus (shuru mein, ya bracket / operator ke baad): darmiyan mein space nahi
        if ($atom[0] === 'mo' && ($atom[1] === '−' || $atom[1] === '+' || $atom[1] === '±')) {
            $prev = $items ? end($items) : null;
            if ($prev === null || ($prev[0] === 'mo' && !in_array($prev[1], [')', ']', '}', '|', '‖', '!', '°', '′'], true))) $atom[2] = 'prefix';
        }
        $items[] = $atom;
    }
    return ['row', $items];
}

function math_skip_sp(array $t, int &$i): void {
    while ($i < count($t) && $t[$i][0] === 'sp') $i++;
}

function math_parse_arg(array $t, int &$i): array {
    math_skip_sp($t, $i);
    if ($i >= count($t)) throw new MathError('^ / _ / \\frac ke baad kuch nahi');
    [$ty, $v] = $t[$i];
    if ($ty === '{') {
        $i++;
        $row = math_parse_row($t, $i, ['}']);
        if ($i >= count($t)) throw new MathError('{ band nahi hua');
        $i++;
        return $row;
    }
    // TeX se farq: x^23 = x^{23} (poora number), jo paper likhne wale ka matlab hota hai
    return math_parse_atom($t, $i);
}

function math_parse_atom(array $t, int &$i): array {
    [$ty, $v] = $t[$i];
    $i++;
    if ($ty === 'num') return ['mn', $v];
    if ($ty === '{') {
        $row = math_parse_row($t, $i, ['}']);
        if ($i >= count($t)) throw new MathError('{ band nahi hua');
        $i++;
        return $row;
    }
    if ($ty === 'ch') {
        if (preg_match('/^[A-Za-z]$/', $v)) return ['mi', $v];
        if ($v === '-') return ['mo', '−'];
        if ($v === "'") return ['mo', '′'];
        if ($v === '*') return ['mo', '∗'];
        if (preg_match('/^\p{Greek}$/u', $v)) return ['mi', $v];
        if (preg_match('/^[\p{L}]$/u', $v)) return ['mtext', $v];
        return ['mo', $v];
    }
    if ($ty !== 'cmd') throw new MathError('Ghalat jagah "' . $v . '"');
    // commands
    if (isset(MATH_GREEK[$v])) return ['mi', MATH_GREEK[$v], ctype_upper($v[0])];
    if (isset(MATH_OPS[$v])) return ['mo', MATH_OPS[$v]];
    if (in_array($v, MATH_FUNCS, true)) return ['fn', $v];
    if (isset(MATH_ACCENTS[$v])) return ['acc', $v, math_parse_arg($t, $i)];
    switch ($v) {
        case 'frac': case 'dfrac': case 'tfrac':
            $a = math_parse_arg($t, $i);
            return ['frac', $a, math_parse_arg($t, $i)];
        case 'sqrt':
            math_skip_sp($t, $i);
            if ($i < count($t) && $t[$i] === ['ch', '[']) throw new MathError('\\sqrt[n] ke bajaye \\root{n}{x} likho');
            return ['sqrt', math_parse_arg($t, $i), null];
        case 'root':
            $n = math_parse_arg($t, $i);
            return ['sqrt', math_parse_arg($t, $i), $n];
        case 'text': case 'mathrm': case 'textrm': case 'mbox': case 'unit':
            return [$v === 'mathrm' ? 'fnraw' : 'mtext', math_raw_group($t, $i)];
        case 'left':
            $open = math_fence_char($t, $i);
            $body = math_parse_row($t, $i, ['\\right']);
            if ($i >= count($t)) throw new MathError('\\left ka \\right nahi');
            $i++;
            $close = math_fence_char($t, $i);
            return ['fence', $open, $close, $body];
        case 'begin':
            $env = math_raw_group($t, $i);
            if (!isset(MATH_ENVS[$env])) throw new MathError('Nahi pata environment: ' . $env);
            $rows = [[]];
            while (true) {
                $cell = math_parse_row($t, $i, ['&', '\\\\', '\\end']);
                $rows[count($rows) - 1][] = $cell;
                if ($i >= count($t)) throw new MathError('\\begin{' . $env . '} ka \\end nahi');
                [$ty2, $v2] = $t[$i];
                $i++;
                if ($ty2 === '&') continue;
                if ($ty2 === 'cmd' && $v2 === '\\') { $rows[] = []; continue; }
                $end = math_raw_group($t, $i);
                if ($end !== $env) throw new MathError('\\end{' . $end . '} ghalat, chahiye ' . $env);
                break;
            }
            // aakhri khaali row (\\ ke baad) hata do
            $last = end($rows);
            if (count($rows) > 1 && count($last) === 1 && $last[0] === ['row', []]) array_pop($rows);
            [$o, $c] = MATH_ENVS[$env];
            return ['matrix', $o, $c, $rows, $env === 'cases'];
        case ',': case ':': case ';': return ['space', '0.2em'];
        case 'quad': return ['space', '1em'];
        case 'qquad': return ['space', '2em'];
        case '!': return ['space', '0'];
        case ' ': return ['space', '0.25em'];
        case '{': case '}': case '%': case '$': case '#': case '&': case '_': return ['mo', $v];
        case '|': return ['mo', '‖'];
        case '\\': throw new MathError('\\\\ sirf matrix ke andar');
    }
    throw new MathError('Nahi pata command: \\' . $v);
}

/** {abc} ka kacha text (text / begin / end ke liye). */
function math_raw_group(array $t, int &$i): string {
    math_skip_sp($t, $i);
    if ($i >= count($t) || $t[$i][0] !== '{') throw new MathError('{ chahiye');
    $i++;
    $s = '';
    $depth = 0;
    while ($i < count($t)) {
        [$ty, $v] = $t[$i];
        if ($ty === '{') $depth++;
        if ($ty === '}') { if ($depth === 0) { $i++; return $s; } $depth--; }
        $s .= $ty === 'cmd' ? (strlen($v) > 1 ? '\\' . $v : $v) : $v;
        $i++;
    }
    throw new MathError('{ band nahi hua');
}

function math_fence_char(array $t, int &$i): string {
    math_skip_sp($t, $i);
    if ($i >= count($t)) throw new MathError('\\left / \\right ke baad bracket chahiye');
    [$ty, $v] = $t[$i];
    $i++;
    if ($ty === 'ch' && in_array($v, ['(', ')', '[', ']', '|', '.'], true)) return $v === '.' ? '' : $v;
    if ($ty === 'cmd' && in_array($v, ['{', '}', '|', 'lvert', 'rvert', 'langle', 'rangle'], true)) {
        return ['{' => '{', '}' => '}', '|' => '‖', 'lvert' => '|', 'rvert' => '|', 'langle' => '⟨', 'rangle' => '⟩'][$v];
    }
    throw new MathError('\\left / \\right ke baad ghalat bracket');
}

/* ---------------- MathML ---------------- */

function math_x(string $s): string { return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); }

function math_ml(array $n): string {
    switch ($n[0]) {
        case 'row':
            $inner = implode('', array_map('math_ml', $n[1]));
            return count($n[1]) === 1 && $n[1][0][0] !== 'fn' ? $inner : '<mrow>' . $inner . '</mrow>';
        case 'mi': return !empty($n[2]) ? '<mi mathvariant="normal">' . math_x($n[1]) . '</mi>' : '<mi>' . math_x($n[1]) . '</mi>';
        case 'mn': return '<mn>' . math_x($n[1]) . '</mn>';
        case 'mo':
            if (in_array($n[1], ['°', '′', '|', '‖'], true)) return '<mo lspace="0" rspace="0"' . (in_array($n[1], ['|', '‖'], true) ? ' stretchy="false"' : '') . '>' . math_x($n[1]) . '</mo>';
            if (($n[2] ?? '') === 'prefix') return '<mo form="prefix" lspace="0" rspace="0">' . math_x($n[1]) . '</mo>';
            if (in_array($n[1], ['(', ')', '[', ']', '{', '}'], true)) return '<mo stretchy="false">' . math_x($n[1]) . '</mo>';
            return '<mo>' . math_x($n[1]) . '</mo>';
        case 'fn': return '<mi mathvariant="normal">' . math_x($n[1]) . '</mi><mo>&#x2061;</mo>';
        case 'fnraw': return '<mi mathvariant="normal">' . math_x($n[1]) . '</mi>';
        case 'mtext': return '<mtext>' . math_x($n[1]) . '</mtext>';
        case 'space': return '<mspace width="' . $n[1] . '"/>';
        case 'sup':
            if ($n[1][0] === 'fn') return '<msup><mi mathvariant="normal">' . math_x($n[1][1]) . '</mi>' . math_ml_one($n[2]) . '</msup><mo>&#x2061;</mo>';
            return '<msup>' . math_ml_one($n[1]) . math_ml_one($n[2]) . '</msup>';
        case 'sub': return '<msub>' . math_ml_one($n[1]) . math_ml_one($n[2]) . '</msub>';
        case 'subsup': return '<msubsup>' . math_ml_one($n[1]) . math_ml_one($n[2]) . math_ml_one($n[3]) . '</msubsup>';
        case 'frac': return '<mfrac>' . math_ml_one($n[1]) . math_ml_one($n[2]) . '</mfrac>';
        case 'sqrt': return $n[2] === null ? '<msqrt>' . math_ml($n[1]) . '</msqrt>' : '<mroot>' . math_ml_one($n[1]) . math_ml_one($n[2]) . '</mroot>';
        case 'acc':
            // overline: font mein stretch nahi hota — CSS ki upar wali line (print mein bhi)
            if ($n[1] === 'overline' || ($n[1] === 'bar' && !($n[2][0] === 'mi' || $n[2][0] === 'mn'))) {
                return '<mrow style="border-top:0.065em solid currentColor;padding-top:0.1em">' . math_ml($n[2]) . '</mrow>';
            }
            $ch = MATH_ACCENTS[$n[1]];
            return '<mover accent="true">' . math_ml_one($n[2]) . '<mo stretchy="' . (in_array($n[1], ['overline', 'overrightarrow'], true) ? 'true' : 'false') . '">' . math_x($ch) . '</mo></mover>';
        case 'fence':
            return '<mrow>' . ($n[1] !== '' ? '<mo>' . math_x($n[1]) . '</mo>' : '') . math_ml($n[3]) . ($n[2] !== '' ? '<mo>' . math_x($n[2]) . '</mo>' : '') . '</mrow>';
        case 'matrix':
            $rows = '';
            foreach ($n[3] as $r) {
                $rows .= '<mtr>' . implode('', array_map(static fn($c) => '<mtd' . ($n[4] ? ' style="text-align:left"' : '') . '>' . math_ml($c) . '</mtd>', $r)) . '</mtr>';
            }
            return '<mrow>' . ($n[1] !== '' ? '<mo>' . math_x($n[1]) . '</mo>' : '') . '<mtable>' . $rows . '</mtable>' . ($n[2] !== '' ? '<mo>' . math_x($n[2]) . '</mo>' : '') . '</mrow>';
    }
    throw new MathError('Andar ki ghalti: ' . $n[0]);
}

/** msup / mfrac waghera ka har bacha ek hi element ho. */
function math_ml_one(array $n): string {
    $x = math_ml($n);
    return $n[0] === 'fn' ? '<mrow>' . $x . '</mrow>' : $x;
}

function math_mathml(string $tex): string {
    return '<math>' . math_ml(math_parse($tex)) . '</math>';
}

/* ---------------- OMML (Word) ---------------- */

function math_om_run(string $t, bool $plain = false, int $size = 22): string {
    return '<m:r>' . ($plain ? '<m:rPr><m:sty m:val="p"/></m:rPr>' : '')
        . '<w:rPr><w:rFonts w:ascii="Cambria Math" w:hAnsi="Cambria Math"/><w:sz w:val="' . $size . '"/><w:szCs w:val="' . $size . '"/></w:rPr>'
        . '<m:t xml:space="preserve">' . math_x($t) . '</m:t></m:r>';
}

function math_om(array $n, int $sz): string {
    $e = static fn(array $x): string => math_om($x, $sz);
    switch ($n[0]) {
        case 'row': return implode('', array_map($e, $n[1]));
        case 'mi': return math_om_run($n[1], !empty($n[2]), $sz);
        case 'mn': case 'mo': case 'fnraw': return math_om_run($n[1], true, $sz);
        case 'fn': return math_om_run($n[1], true, $sz) . math_om_run(' ', true, $sz);
        case 'mtext': return math_om_run($n[1], true, $sz);
        case 'space': return $n[1] === '0' ? '' : math_om_run(' ', true, $sz);
        case 'sup':
            if ($n[1][0] === 'fn') return '<m:sSup><m:e>' . math_om_run($n[1][1], true, $sz) . '</m:e><m:sup>' . $e($n[2]) . '</m:sup></m:sSup>' . math_om_run(' ', true, $sz);
            return '<m:sSup><m:e>' . $e($n[1]) . '</m:e><m:sup>' . $e($n[2]) . '</m:sup></m:sSup>';
        case 'sub': return '<m:sSub><m:e>' . $e($n[1]) . '</m:e><m:sub>' . $e($n[2]) . '</m:sub></m:sSub>';
        case 'subsup': return '<m:sSubSup><m:e>' . $e($n[1]) . '</m:e><m:sub>' . $e($n[2]) . '</m:sub><m:sup>' . $e($n[3]) . '</m:sup></m:sSubSup>';
        case 'frac': return '<m:f><m:num>' . $e($n[1]) . '</m:num><m:den>' . $e($n[2]) . '</m:den></m:f>';
        case 'sqrt':
            return $n[2] === null
                ? '<m:rad><m:radPr><m:degHide m:val="1"/></m:radPr><m:deg/><m:e>' . $e($n[1]) . '</m:e></m:rad>'
                : '<m:rad><m:deg>' . $e($n[2]) . '</m:deg><m:e>' . $e($n[1]) . '</m:e></m:rad>';
        case 'acc':
            if (in_array($n[1], ['bar', 'overline'], true)) return '<m:bar><m:barPr><m:pos m:val="top"/></m:barPr><m:e>' . $e($n[2]) . '</m:e></m:bar>';
            $chr = ['vec' => "\u{20D7}", 'overrightarrow' => "\u{20D7}", 'hat' => "\u{0302}", 'dot' => "\u{0307}", 'tilde' => "\u{0303}"][$n[1]];
            return '<m:acc><m:accPr><m:chr m:val="' . $chr . '"/></m:accPr><m:e>' . $e($n[2]) . '</m:e></m:acc>';
        case 'fence':
            return '<m:d><m:dPr><m:begChr m:val="' . math_x($n[1]) . '"/><m:endChr m:val="' . math_x($n[2]) . '"/></m:dPr><m:e>' . $e($n[3]) . '</m:e></m:d>';
        case 'matrix':
            $cols = max(array_map('count', $n[3]));
            $m = '<m:m><m:mPr><m:mcs><m:mc><m:mcPr><m:count m:val="' . $cols . '"/><m:mcJc m:val="' . ($n[4] ? 'left' : 'center') . '"/></m:mcPr></m:mc></m:mcs></m:mPr>';
            foreach ($n[3] as $r) {
                $m .= '<m:mr>';
                for ($c = 0; $c < $cols; $c++) $m .= '<m:e>' . (isset($r[$c]) ? $e($r[$c]) : '') . '</m:e>';
                $m .= '</m:mr>';
            }
            $m .= '</m:m>';
            if ($n[1] === '' && $n[2] === '') return $m;
            return '<m:d><m:dPr><m:begChr m:val="' . math_x($n[1]) . '"/><m:endChr m:val="' . math_x($n[2]) . '"/></m:dPr><m:e>' . $m . '</m:e></m:d>';
    }
    throw new MathError('Andar ki ghalti: ' . $n[0]);
}

function math_omml(string $tex, int $size = 22): string {
    return '<m:oMath>' . math_om(math_parse($tex), $size) . '</m:oMath>';
}

/* ---------------- Plain text ---------------- */

function math_pl(array $n): string {
    $wrap = static function (array $x): string {
        $s = math_pl($x);
        return ($x[0] === 'row' && count($x[1]) > 1) ? '(' . $s . ')' : $s;
    };
    switch ($n[0]) {
        case 'row': return implode('', array_map('math_pl', $n[1]));
        case 'mi': case 'mn': case 'mtext': case 'fnraw': return $n[1];
        case 'mo': return in_array($n[1], ['+', '−', '=', '×', '÷', '<', '>', '≤', '≥', '≠', '±'], true) ? ' ' . $n[1] . ' ' : $n[1];
        case 'fn': return $n[1] . ' ';
        case 'space': return ' ';
        case 'sup': return $wrap($n[1]) . '^' . $wrap($n[2]);
        case 'sub': return $wrap($n[1]) . '_' . $wrap($n[2]);
        case 'subsup': return $wrap($n[1]) . '_' . $wrap($n[2]) . '^' . $wrap($n[3]);
        case 'frac': return $wrap($n[1]) . '/' . $wrap($n[2]);
        case 'sqrt': return ($n[2] !== null ? math_pl($n[2]) : '') . '√' . $wrap($n[1]);
        case 'acc': return math_pl($n[2]) . (in_array($n[1], ['vec', 'overrightarrow'], true) ? '⃗' : '');
        case 'fence': return $n[1] . math_pl($n[3]) . $n[2];
        case 'matrix':
            return $n[1] . implode('; ', array_map(static fn($r) => implode(' ', array_map('math_pl', $r)), $n[3])) . $n[2];
    }
    return '';
}

function math_plain(string $tex): string {
    return trim((string)preg_replace('/ {2,}/', ' ', math_pl(math_parse($tex))));
}

/* ---------------- Matan mein $...$ dhoondna ---------------- */

/** Matan ko tukron mein: [['t', text], ['m', tex], ...]. \$ = asal dollar. */
function math_split(string $s): array {
    if (!str_contains($s, '$')) return [['t', $s]];
    $out = [];
    $parts = preg_split('/(?<!\\\\)\$/u', $s);
    foreach ($parts ?: [] as $k => $p) {
        if ($p === '' && $k % 2 === 0) continue;
        $out[] = [$k % 2 ? 'm' : 't', $k % 2 ? $p : str_replace('\\$', '$', $p)];
    }
    if (count($parts ?: []) % 2 === 0) throw new MathError('$ band nahi hua');
    return $out;
}

/** HTML: math tukron ko MathML, baqi par $textFn (escape waghera). Ghalat formula par saada text (site na toote). */
function math_html(string $s, callable $textFn): string {
    try { $parts = math_split($s); } catch (MathError) { return $textFn($s); }
    $h = '';
    foreach ($parts as [$k, $v]) {
        if ($k === 't') { $h .= $textFn($v); continue; }
        try { $h .= '<span class="tp-math" dir="ltr">' . math_mathml($v) . '</span>'; }
        catch (MathError) { $h .= '<span class="tp-math" dir="ltr">' . e($v) . '</span>'; }
    }
    return $h;
}
