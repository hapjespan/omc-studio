<?php

// php -d zend.assertions=1 -d assert.exception=1 prototype/archived_rule.php  (throwaway, in-memory sqlite only)
class Refused extends Exception {}

function db(): PDO
{
    $p = new PDO('sqlite::memory:');
    $p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $p->exec("create table cost_records(id integer primary key, name text, archived_at text);
              create table yearly_figures(id integer primary key, cost_record_id int, amount int);
              insert into cost_records values(1,'orig',null);
              insert into yearly_figures values(1,1,100);");

    return $p;
}
function row(PDO $p)
{
    return $p->query('select * from cost_records where id=1')->fetch(PDO::FETCH_ASSOC);
}
function figs(PDO $p)
{
    return (int) $p->query('select count(*) from yearly_figures')->fetchColumn();
}
function archive(PDO $p)
{
    $p->exec("update cost_records set archived_at='now' where id=1");
}
function deleteFigure(PDO $p)
{
    $p->exec('delete from yearly_figures');
}
function restoreFigure(PDO $p)
{
    $p->exec('insert into yearly_figures values(1,1,100)');
}

// A: reload under lock, then check
$A = [
    'edit' => function (PDO $p) {
        if (row($p)['archived_at'] !== null) {
            throw new Refused('cost_record_archived');
        }
        $p->exec("update cost_records set name='edited' where id=1");
    },
    'undo' => function (PDO $p) {
        if (row($p)['archived_at'] !== null) {
            throw new Refused('cost_record_archived');
        }
        restoreFigure($p);
    },
];
// B: conditional write, zero affected rows means refuse
$B = [
    'edit' => function (PDO $p) {
        if ($p->exec("update cost_records set name='edited' where id=1 and archived_at is null") === 0) {
            throw new Refused('cost_record_archived');
        }
    },
    'undo' => function (PDO $p) {
        $n = $p->exec('insert into yearly_figures select 1,1,100 where exists(select 1 from cost_records where id=1 and archived_at is null)');
        if ($n === 0) {
            throw new Refused('cost_record_archived');
        }
    },
];
// C: database trigger backstop
$C = [
    'setup' => function (PDO $p) {
        $p->exec("create trigger no_edit before update of name on cost_records when old.archived_at is not null begin select raise(abort,'cost_record_archived'); end;
                create trigger no_fig before insert on yearly_figures when (select archived_at from cost_records where id=new.cost_record_id) is not null begin select raise(abort,'cost_record_archived'); end;");
    },
    'edit' => function (PDO $p) {
        $p->exec("update cost_records set name='edited' where id=1");
    },
    'undo' => function (PDO $p) {
        restoreFigure($p);
    },
];

foreach (['A reload-under-lock' => $A, 'B conditional-write' => $B, 'C db-trigger' => $C] as $label => $v) {
    echo "== $label\n";
    $p = db();
    isset($v['setup']) && $v['setup']($p);
    archive($p);
    try {
        $v['edit']($p);
        $r = 'ACCEPTED';
    } catch (Throwable $e) {
        $r = 'refused: '.$e->getMessage();
    }
    echo "  edit after archive: $r, name=".row($p)['name']."\n";
    assert(row($p)['name'] === 'orig', "$label leaked edit");

    $p = db();
    isset($v['setup']) && $v['setup']($p);
    deleteFigure($p);
    archive($p);
    try {
        $v['undo']($p);
        $r = 'ACCEPTED';
    } catch (Throwable $e) {
        $r = 'refused: '.$e->getMessage();
    }
    echo "  undo after archive: $r, figures=".figs($p)."\n";
    assert(figs($p) === 0, "$label restored figure");

    $p = db();
    isset($v['setup']) && $v['setup']($p);
    $v['edit']($p);
    deleteFigure($p);
    $v['undo']($p);
    echo '  active edit+undo: name='.row($p)['name'].', figures='.figs($p)."\n";
    assert(row($p)['name'] === 'edited' && figs($p) === 1);
}
echo "all failure rows exercised\n";
