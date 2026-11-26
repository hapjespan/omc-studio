<?php

require __DIR__.'/common.php';
$f = seed();
$r = connect($f);
$w = connect($f);
$t = microtime(true);
$stamp = fn () => $r->query('SELECT v FROM stamp')->fetchColumn();
$attempts = 0;
$writer = '';
do {
    $attempts++;
    $before = $stamp();
    $years = readYears($r);
    $attempts === 1 && $writer = tryEdit($w);
    $rest = readRest($r);
} while ($before !== $stamp() && $attempts < 5);
report('v3 stamp + retry', $years, $rest, $writer, $attempts, (microtime(true) - $t) * 1000);
