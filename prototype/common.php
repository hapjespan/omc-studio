<?php

function connect(string $file, int $busyMs = 0): PDO
{
    $pdo = new PDO('sqlite:'.$file, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $pdo->exec('PRAGMA journal_mode=wal');
    $pdo->exec('PRAGMA busy_timeout='.$busyMs);

    return $pdo;
}

function seed(): string
{
    $file = tempnam(sys_get_temp_dir(), 'snap').'.sqlite';
    $pdo = connect($file);
    $pdo->exec('CREATE TABLE stamp (id INTEGER PRIMARY KEY, v INTEGER); INSERT INTO stamp VALUES (1,0);
        CREATE TABLE years (id INTEGER PRIMARY KEY, year INTEGER); INSERT INTO years VALUES (1,2025);
        CREATE TABLE figures (id INTEGER PRIMARY KEY, year_id INTEGER, cents INTEGER); INSERT INTO figures VALUES (1,1,1000);
        CREATE TABLE allocations (id INTEGER PRIMARY KEY, target TEXT); INSERT INTO allocations VALUES (1,"A");
        CREATE TABLE targets (name TEXT PRIMARY KEY); INSERT INTO targets VALUES ("A");');

    return $file;
}

function edit(PDO $pdo): void
{
    $pdo->exec('BEGIN IMMEDIATE');
    $pdo->exec('INSERT INTO years VALUES (2,2026)');
    $pdo->exec('INSERT INTO figures VALUES (2,2,5000)');
    $pdo->exec('INSERT INTO targets VALUES ("B")');
    $pdo->exec('UPDATE allocations SET target="B"');
    $pdo->exec('UPDATE stamp SET v=v+1');
    $pdo->exec('COMMIT');
}

function readYears(PDO $r): array
{
    return $r->query('SELECT * FROM years ORDER BY id')->fetchAll();
}

function readRest(PDO $r): array
{
    return ['figures' => $r->query('SELECT * FROM figures ORDER BY id')->fetchAll(), 'allocations' => $r->query('SELECT * FROM allocations')->fetchAll(), 'targets' => array_column($r->query('SELECT name FROM targets')->fetchAll(), 'name')];
}

function consistent(array $years, array $rest): bool
{
    $ids = array_column($years, 'id');
    foreach ($rest['figures'] as $f) {
        if (! in_array($f['year_id'], $ids)) {
            return false;
        }
    }
    foreach ($rest['allocations'] as $a) {
        if (! in_array($a['target'], $rest['targets'])) {
            return false;
        }
    }

    return count($ids) === count($rest['figures']);
}

function report(string $name, array $years, array $rest, string $writer, int $reads, float $ms): void
{
    printf("%-22s consistent=%s years=%d figures=%d allocation=%s | writer: %s | read attempts=%d | %.0f ms\n", $name, consistent($years, $rest) ? 'YES' : 'NO ', count($years), count($rest['figures']), $rest['allocations'][0]['target'], $writer, $reads, $ms);
}

function tryEdit(PDO $w): string
{
    try {
        edit($w);

        return 'committed mid-export';
    } catch (PDOException $e) {
        return 'BLOCKED ('.explode("\n", $e->getMessage())[0].')';
    }
}
