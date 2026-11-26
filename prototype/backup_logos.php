<?php
// Throwaway: php prototype/backup_logos.php  (temp dir + in-memory sqlite only)
function setup(): array {
    $d = sys_get_temp_dir().'/proto5_'.bin2hex(random_bytes(3)); mkdir("$d/up", 0777, true);
    file_put_contents("$d/up/a.png", 'A');
    $db = new PDO('sqlite::memory:'); $db->exec('create table orgs(logo text)'); $db->exec("insert into orgs values('a.png')");
    return [$d, $db];
}
function replaceLogo(PDO $db, string $d): void {
    file_put_contents("$d/up/b.png", 'B'); $db->exec("update orgs set logo='b.png'"); @unlink("$d/up/a.png");
}
function snap(PDO $db): array { return $db->query('select logo from orgs')->fetchAll(PDO::FETCH_COLUMN); }
function copyUp(string $d, string $to, ?callable $hook = null): void {
    @mkdir($to); if ($hook) $hook(); foreach (glob("$d/up/*") as $f) copy($f, "$to/".basename($f));
}
function missing(array $refs, string $to): array { return array_values(array_filter($refs, fn($r) => !is_file("$to/$r"))); }
function rmd(string $p): void { array_map('unlink', glob("$p/*") ?: []); @rmdir($p); }

function v1(bool $persistent): string {
    [$d, $db] = setup(); $fired = false;
    for ($i = 1; $i <= 3; $i++) {
        $refs = snap($db); $to = "$d/bk$i";
        copyUp($d, $to, function () use (&$fired, $db, $d, $persistent) { if (!$fired || $persistent) { $fired = true; replaceLogo($db, $d); } });
        if (!missing($refs, $to)) return "ok on attempt $i, refs=".implode(',', $refs);
        rmd($to);
    }
    return 'FAIL exit 1: "logo changed during copy", partial removed';
}
function v2(bool $persistent): string {
    [$d, $db] = setup(); $refs = snap($db); $to = "$d/bk";
    copyUp($d, $to, fn() => replaceLogo($db, $d));
    $m = missing($refs, $to); if ($m) { rmd($to); return 'FAIL exit 1: missing '.implode(',', $m).', cleaned (operator reruns)'; }
    return 'ok';
}
function v3(bool $persistent): string {
    [$d, $db] = setup(); $refs = snap($db); $to = "$d/bk";
    copyUp($d, $to, null);
    return 'ok, refs='.implode(',', $refs).' (editors see "temporarily unavailable" during backup)';
}
foreach (['V1 verify+retry' => 'v1', 'V2 verify, fail fast' => 'v2', 'V3 block writes' => 'v3'] as $n => $f) {
    echo str_pad($n, 22), str_pad('one-off replace', 20), $f(false), "\n";
    echo str_pad($n, 22), str_pad('persistent failure', 20), $f(true), "\n";
}
