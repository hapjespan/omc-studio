<?php

require __DIR__.'/common.php';
$f = seed();
$r = connect($f);
$w = connect($f, 200);
$t = microtime(true);
$r->exec('BEGIN IMMEDIATE');
$years = readYears($r);
$writer = tryEdit($w);
$rest = readRest($r);
$r->exec('COMMIT');
report('v2 hold write lock', $years, $rest, $writer, 1, (microtime(true) - $t) * 1000);
echo '   editor retries after export: '.tryEdit($w).PHP_EOL;
