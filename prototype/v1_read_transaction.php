<?php

require __DIR__.'/common.php';
$f = seed();
$r = connect($f);
$w = connect($f);
$t = microtime(true);
$r->exec('BEGIN');
$years = readYears($r);
$writer = tryEdit($w);
$rest = readRest($r);
$r->exec('COMMIT');
report('v1 repeatable read', $years, $rest, $writer, 1, (microtime(true) - $t) * 1000);
echo '   next export sees: years='.count(readYears(connect($f))).PHP_EOL;
