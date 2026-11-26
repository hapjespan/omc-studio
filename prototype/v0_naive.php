<?php

require __DIR__.'/common.php';
$f = seed();
$r = connect($f);
$w = connect($f);
$t = microtime(true);
$years = readYears($r);
$writer = tryEdit($w);
$rest = readRest($r);
report('v0 naive (today)', $years, $rest, $writer, 1, (microtime(true) - $t) * 1000);
