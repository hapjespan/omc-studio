<?php

// php prototype/8-literal-zero.php  (in-memory only)
$cases = ['new 0' => '0', 'update 0' => '0', 'blank' => '', 'spaces' => '  ', 'padded 0' => ' 0 ', 'text' => 'CC1', '00' => '00'];
$expect = ['new 0' => '0', 'update 0' => '0', 'blank' => null, 'spaces' => null, 'padded 0' => '0', 'text' => 'CC1', '00' => '00'];

$current = fn ($v) => trim($v) ?: null;
$a = fn ($v) => ($t = trim($v)) === '' ? null : $t;
$parse = fn ($cells) => array_map(fn ($c) => ($c = trim($c)) === '' ? null : $c, $cells);
$b = fn ($v) => $parse([$v])[0];
final class EmptyToNull
{
    public static function set($v): ?string
    {
        return $v === null || trim($v) === '' ? null : trim($v);
    }
}
$c = fn ($v) => EmptyToNull::set($v);

foreach (['current (bug)' => $current, 'A validator' => $a, 'B parse' => $b, 'C model' => $c] as $n => $f) {
    echo "== $n\n";
    $bad = 0;
    foreach ($cases as $k => $v) {
        $got = $f($v);
        $ok = $got === $expect[$k];
        $bad += ! $ok;
        printf("  %-9s -> %-6s %s\n", $k, var_export($got, true), $ok ? 'ok' : 'FAIL');
    }
    $rt = $f($f('0') ?? '');
    $unchanged = $f('0') === '0';
    $ok = $rt === '0' && $unchanged;
    $bad += ! $ok;
    printf("  export/import 0 -> %s, preview unchanged: %s %s\n", var_export($rt, true), var_export($unchanged, true), $ok ? 'ok' : 'FAIL');
    echo "  failures: $bad\n";
}
