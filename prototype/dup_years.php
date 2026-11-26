<?php

// Throwaway: three ways to detect duplicate (cost, fiscal year) rows in a CSV. In-memory only.
$years = ['2026' => 1, '2027' => 2];
$files = [
    'same cost, 2026 + 02026' => [[2, 'C100', '2026'], [3, 'c100 ', '02026']],
    'identical years' => [[2, 'C100', '2026'], [3, 'C100', '2026']],
    'diff cost, same year' => [[2, 'C100', '2026'], [3, 'C200', '2026']],
    'same cost, diff years' => [[2, 'C100', '2026'], [3, 'C100', '2027']],
    'unknown year' => [[2, 'C100', '1999'], [3, 'C100', '01999']],
];
$norm = fn ($c) => strtoupper(trim($c));
$resolve = fn ($y) => $GLOBALS['years'][(string) (int) trim($y)] ?? null;

function scan($rows, $keyOf)
{
    $seen = [];
    $d = [];
    foreach ($rows as [$l, $c, $y]) {
        $seen[$keyOf($c, $y)][] = $l;
    }
    foreach ($seen as $k => $ls) {
        if (count($ls) > 1) {
            $d[$k] = $ls;
        }
    }

    return $d;
}

// A: key on year text with leading zeros stripped, no fiscal-year lookup
$a = fn ($rows) => scan($rows, fn ($c, $y) => $GLOBALS['norm']($c).'|'.(int) $y);
// B: key on resolved fiscal-year id (story approach); one scan shared by preview and commit
$b = fn ($rows) => scan($rows, fn ($c, $y) => $GLOBALS['norm']($c).'|'.($GLOBALS['resolve']($y) ?? 'x'.(int) $y));
// C: no pre-scan; commit inserts into unique(cost, fiscal_year_id), rolls back on first violation
$c = function ($rows) {
    $db = [];
    $d = [];
    foreach ($rows as [$l, $cc, $y]) {
        $k = $GLOBALS['norm']($cc).'|'.($GLOBALS['resolve']($y) ?? 'x'.(int) $y);
        if (isset($db[$k])) {
            $d[$k] = [$db[$k], $l];
            break;
        } $db[$k] = $l;
    }

    return $d;
};

$bad = 0;
foreach ($files as $name => $rows) {
    $exp = in_array($name, ['same cost, 2026 + 02026', 'identical years', 'unknown year']);
    foreach (['A text-normalise' => $a, 'B resolved-id' => $b, 'C db-unique' => $c] as $v => $f) {
        $d = $f($rows);
        $lines = $d ? array_merge(...array_values($d)) : [];
        echo str_pad($name, 26), str_pad($v, 18), $d ? 'DUPLICATE lines '.implode('+', $lines).($v[0] === 'C' ? ' (commit rolled back, no preview)' : '') : 'ok', "\n";
        if ((bool) $d !== $exp) {
            $bad++;
            echo "  MISMATCH\n";
        }
    }
}
echo $bad ? "$bad mismatches\n" : "all variants match expectations\n";
