<?php
// Throwaway: in-memory disk + db. Run: php prototype/logo_upload.php
class Disk { public $f=[]; public $failWrite=false;
 function put($p,$b){ if($this->failWrite) return false; $this->f[$p]=$b; return true; }
 function del($p){ unset($this->f[$p]); } }
class Db { public $path='old.png'; public $fail=false;
 function save($p){ if($this->fail) throw new Exception('db'); $this->path=$p; } }

// A: check write result, stage, delete old after save
function A($d,$db){ $new='new.png'; $old=$db->path;
 if(!$d->put($new,'NEW')) throw new Exception('storage');
 try{ $db->save($new);}catch(Exception $e){ $d->del($new); throw $e; }
 $d->del($old); }
// B: same, but old delete is queued as an after-commit callback
function B($d,$db){ $new='new.png'; $old=$db->path; $after=[];
 if(!$d->put($new,'NEW')) throw new Exception('storage');
 try{ $db->save($new); $after[]=fn()=>$d->del($old);}catch(Exception $e){ $d->del($new); throw $e; }
 foreach($after as $a)$a(); }
// C: unique immutable paths, nothing deleted inline; a sweeper removes orphans later
function C($d,$db){ $new='v'.count($d->f).'.png';
 if(!$d->put($new,'NEW')) throw new Exception('storage');
 $db->save($new); }

foreach(['A','B','C'] as $fn){
 foreach(['ok'=>[0,0],'storage false'=>[1,0],'db fail'=>[0,1]] as $case=>[$s,$x]){
  $d=new Disk; $d->f['old.png']='OLD'; $db=new Db; $d->failWrite=(bool)$s; $db->fail=(bool)$x;
  try{$fn($d,$db);$r='ok';}catch(Exception $e){$r='error:'.$e->getMessage();}
  printf("%s %-14s %-14s path=%s files=%s\n",$fn,$case,$r,$db->path,implode(',',array_keys($d->f)));
 }}
