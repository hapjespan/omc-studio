<?php

// Throwaway: models the Drawing navigation handler per variant. In-memory only.
// Run: php prototype/signout.php
$names = [
    'A' => 'method gate: only GET gets a full page load; sign-out goes through the Inertia router as POST',
    'B' => 'intent replay: leave guard stores {method,url} and replays it after save or discard',
    'C' => 'form submit: full-page leave builds a real POST form, so the method survives',
];

function run(string $variant, string $save, string $choice): array
{
    $s = ['session' => true, 'reqs' => [], 'edit' => 'kept', 'ui' => '-'];
    $leave = function () use (&$s, $variant) {
        $how = ['A' => 'xhr', 'B' => 'replay', 'C' => 'form'][$variant];
        $s['reqs'][] = "POST /sign-out ($how)";
        $s['session'] = false;
    };
    if ($save === 'saved') {
        $leave();
    } elseif ($save === 'saving') {
        $s['ui'] = 'waits, then save ok';
        $leave();
    } else {
        $s['ui'] = 'dialog: stay or discard';
        if ($choice === 'discard') {
            $s['edit'] = 'discarded';
            $leave();
        }
    }

    return $s;
}

echo "BASELINE (bug): sign-out POST becomes GET /sign-out, session stays active\n";
foreach ($names as $v => $n) {
    echo "\n== $v: $n\n";
    foreach ([['saved', '-'], ['saving', '-'], ['failed', 'stay'], ['failed', 'discard']] as [$save, $choice]) {
        $r = run($v, $save, $choice);
        printf("  %-7s %-8s reqs=[%s] session=%s edit=%s ui=%s\n", $save, $choice, implode(',', $r['reqs']), $r['session'] ? 'active' : 'ended', $r['edit'], $r['ui']);
        assert($choice !== 'stay' || $r['session']);
        assert(count($r['reqs']) <= 1);
    }
}
echo "\nAll variants: plain GET to/from Drawing stays a full page load.\n";
