<?php
// Throwaway: three ways to replace live data from a backup, on temp dirs only.
function tree(string $d): array { $o=[]; foreach (glob($d.'/*') ?: [] as $f) { $o[basename($f)] = is_dir($f) ? tree($f) : file_get_contents($f); } return $o; }
function rrm(string $d): void { if (!file_exists($d)) return; foreach (array_diff(scandir($d), ['.','..']) as $f) { is_dir("$d/$f") ? rrm("$d/$f") : unlink("$d/$f"); } rmdir($d); }
function rcp(string $a, string $b, ?callable $hook = null): void { mkdir($b, 0777, true); foreach (array_diff(scandir($a), ['.','..']) as $f) { if ($hook) $hook($f); copy("$a/$f", "$b/$f"); } }
function missing(string $backup): array { $db = json_decode(file_get_contents("$backup/db.json"), true); return array_values(array_filter($db['logos'], fn($l) => !is_file("$backup/uploads/$l"))); }

// A: pre-check only, then today's delete-and-copy
function variantA(string $live, string $backup, ?callable $fail): string {
    if ($m = missing($backup)) return 'REFUSED before replacement, missing: '.implode(',', $m);
    copy("$backup/db.json", "$live/db.json"); rrm("$live/uploads"); rcp("$backup/uploads", "$live/uploads", $fail);
    return 'ok';
}
// B: pre-check, stage next to live, swap by rename, old install kept as recovery dir
function variantB(string $live, string $backup, ?callable $fail): string {
    if ($m = missing($backup)) return 'REFUSED before replacement, missing: '.implode(',', $m);
    $stage = "$live.stage"; $old = "$live.recovery"; rrm($stage); rrm($old); mkdir($stage);
    try { copy("$backup/db.json", "$stage/db.json"); rcp("$backup/uploads", "$stage/uploads", $fail); }
    catch (Throwable $e) { rrm($stage); return 'FAILED during staging, live untouched'; }
    rename($live, $old); rename($stage, $live);
    return "ok, previous install kept at $old";
}
// C: B plus automatic rollback if the swap itself fails midway
function variantC(string $live, string $backup, ?callable $fail, bool $swapFails = false): string {
    $r = variantB_stage($live, $backup, $fail); if ($r !== null) return $r;
    $stage = "$live.stage"; $old = "$live.recovery"; rename($live, $old);
    if ($swapFails) { rename($old, $live); rrm($stage); return 'FAILED during swap, rolled back automatically'; }
    rename($stage, $live); return "ok, previous install kept at $old";
}
function variantB_stage(string $live, string $backup, ?callable $fail): ?string {
    if ($m = missing($backup)) return 'REFUSED before replacement, missing: '.implode(',', $m);
    $stage = "$live.stage"; rrm($stage); rrm("$live.recovery"); mkdir($stage);
    try { copy("$backup/db.json", "$stage/db.json"); rcp("$backup/uploads", "$stage/uploads", $fail); }
    catch (Throwable $e) { rrm($stage); return 'FAILED during staging, live untouched'; }
    return null;
}

$cases = [
 'missing logo'   => ['logos' => ['a.png','b.png'], 'files' => ['a.png'], 'fail' => null],
 'copy fails mid' => ['logos' => ['a.png','b.png'], 'files' => ['a.png','b.png'], 'fail' => fn($f) => $f === 'b.png' ? throw new RuntimeException('disk') : null],
 'valid'          => ['logos' => ['a.png'], 'files' => ['a.png'], 'fail' => null],
];
foreach (['A' => 'variantA', 'B' => 'variantB', 'C' => 'variantC'] as $name => $fn) {
    echo "== Variant $name\n";
    foreach ($cases as $label => $c) {
        $root = sys_get_temp_dir().'/restore-proto-'.getmypid(); rrm($root); mkdir("$root/live/uploads", 0777, true); mkdir("$root/backup/uploads", 0777, true);
        file_put_contents("$root/live/db.json", '{"logos":["old.png"]}'); file_put_contents("$root/live/uploads/old.png", 'OLD');
        file_put_contents("$root/backup/db.json", json_encode(['logos' => $c['logos']]));
        foreach ($c['files'] as $f) file_put_contents("$root/backup/uploads/$f", 'NEW');
        $before = tree("$root/live");
        try { $msg = $fn("$root/live", "$root/backup", $c['fail']); } catch (Throwable $e) { $msg = 'CRASHED: '.$e->getMessage(); }
        $intact = is_dir("$root/live") && tree("$root/live") === $before;
        echo sprintf("  %-15s %-62s live intact: %s\n", $label, $msg, $intact ? 'yes' : 'NO');
        rrm("$root/live"); rrm("$root/live.stage"); rrm("$root/live.recovery"); rrm("$root/backup"); @rmdir($root);
    }
}
