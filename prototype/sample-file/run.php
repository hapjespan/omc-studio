<?php

require __DIR__.'/../../app/Services/Exchange/Csv/CsvWriter.php';
require __DIR__.'/../../app/Services/Exchange/Csv/CsvReader.php';

use App\Services\Exchange\Csv\CsvReader;
use App\Services\Exchange\Csv\CsvWriter;

$labels = json_decode(file_get_contents(__DIR__.'/../../lang/nl.json'), true);

function body(array $rows): string
{
    $h = fopen('php://memory', 'w+');
    $w = new CsvWriter($h);
    foreach ($rows as $r) {
        $w->write($r);
    }
    rewind($h);

    return stream_get_contents($h);
}

function read(string $csv, string $variant, int $cols): array
{
    $p = tempnam(sys_get_temp_dir(), 'proto');
    file_put_contents($p, $csv);
    $out = [];
    foreach ((new CsvReader($p))->lines() as $n => $c) {
        if ($n === 1) {
            continue;
        }
        $marked = str_starts_with($c[0], '#');
        $alone = count(array_filter(array_slice($c, 1), fn ($x) => trim($x) !== '')) === 0;
        $skip = match ($variant) {
            'A' => $marked,
            'A3' => $marked && $alone,
            'C' => $n <= 1 + $cols,
        };
        if (! $skip) {
            $out[$n] = $c[0].(($c[1] ?? '') !== '' ? ' | '.$c[1] : '');
        }
    }
    unlink($p);

    return $out;
}

$cols = ['code', 'name', 'kind', 'supplier', 'owner', 'cost_centre', 'application', 'year', 'budget', 'forecast', 'run_percentage', 'change_percentage', 'fte'];
$head = array_map(fn ($k) => $labels["exchange.cost_record.$k"], $cols);
$explain = array_map(fn ($k) => ["#$k: explanation of $k"], $cols);
$data = [
    ['K-100', 'Hosting', 'Operating', 'Acme Hosting', 'Jan', 'CC10', 'CRM', '2025', '12000,00', '13000,00', '80', '20', '1,50'],
    ['K-101', 'Licences', 'Operating', 'Vendor B', 'Piet', 'CC11', 'ERP', '2025', '5000,00', '5000,00', '100', '0', '0,00'],
];
$lonely = [['#42', '', '', '', '', '', '', '', '', '', '', '', '']];
$withData = [['#42', 'Hashtag cost', 'Operating', '', '', '', '', '2025', '1,00', '1,00', '100', '0', '0']];
$padded = str_replace("\n", str_repeat(';', 12)."\n", body(array_merge([$head], $explain))).body($data);

echo "Sample file head:\n".implode("\n", array_slice(explode("\n", body(array_merge([$head], $explain, $data))), 0, 3))."\n\n";

foreach (['A' => '"#" first cell, anywhere', 'A3' => '"#" first cell AND every other cell empty', 'C' => 'leading block, first N lines after header'] as $v => $name) {
    echo "== $v  $name\n";
    $cases = [
        'sample re-uploaded as is        ' => body(array_merge([$head], $explain, $data)),
        'Excel padded (;;;) explanations ' => $padded,
        'explanations deleted by user    ' => body(array_merge([$head], $data)),
        'explanations under the rows     ' => body(array_merge([$head], $data, $explain)),
        'real row "#42", name only       ' => body(array_merge([$head], $lonely)),
        'real row "#42" with data        ' => body(array_merge([$head], $withData)),
        'only 2 real rows, no expl. (C)  ' => body(array_merge([$head], $data)),
    ];
    foreach ($cases as $label => $csv) {
        echo " $label: ".json_encode(read($csv, $v, count($cols)))."\n";
    }
}
