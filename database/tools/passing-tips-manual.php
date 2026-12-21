<?php
// Passing Tips: jo pairing rows build-passing-tips.php khud parse nahi kar sakta, un ka data haath se
// (official PECTAA pairing PDF / pairing_scheme_rows dekh kar). Key: "<classes.name>/<subjects.slug>" => [q_label => data].
//   MCQ / short: ['head' => [total, attempt] (short ke liye lazmi), 'map' => [chapter => ginti]]
//   Long:        [total, attempt, ['a' => marks, 'b' => marks] | null, [['q' => 'Q-5', 'items' => [['part' => '', 'needs' => '7']]], …]]
declare(strict_types=1);
return [
    // Row: "2 mein se 1 karo · Q-8: (a) Ch 6 (b) Ch 8 ya 11 · Q-9: (a) Ch 10 (b) Ch 9 ya 12" — marks nahi likhe;
    // row 8 marks, Q-5..Q-7 wale "(a) 4 + (b) 4" jaise (8 = 4 + 4).
    '10/mathematics' => [
        'Q-8..Q-9' => [2, 1, ['a' => 4, 'b' => 4], [
            ['q' => 'Q-8', 'items' => [['part' => 'a', 'needs' => '6'], ['part' => 'b', 'needs' => '8|11']]],
            ['q' => 'Q-9', 'items' => [['part' => 'a', 'needs' => '10'], ['part' => 'b', 'needs' => '9|12']]],
        ]],
    ],
    '10/general-science' => [
        // "9 mein se 6 karo · sab ch 8 se"
        'Q-3' => ['head' => [9, 6], 'map' => [8 => 9]],
        // "5 mein se 3 karo · har chapter se 1 (Q-5: ch 7 … Q-9: ch 11) · har sawal 8"
        'Q-5..Q-9' => [5, 3, null, [
            ['q' => 'Q-5', 'items' => [['part' => '', 'needs' => '7']]],
            ['q' => 'Q-6', 'items' => [['part' => '', 'needs' => '8']]],
            ['q' => 'Q-7', 'items' => [['part' => '', 'needs' => '9']]],
            ['q' => 'Q-8', 'items' => [['part' => '', 'needs' => '10']]],
            ['q' => 'Q-9', 'items' => [['part' => '', 'needs' => '11']]],
        ]],
    ],
];
