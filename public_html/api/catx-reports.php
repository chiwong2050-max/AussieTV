<?php /* Aussie TV: list of visitor reports (newest first). Key in ../../private/reports-admin.key. 20261203 */
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
$pv=dirname(__DIR__,2).'/private'; $key=@trim(@file_get_contents($pv.'/reports-admin.key')); $given=(string)($_GET['key']??$_POST['key']??'');
if($key===''||!hash_equals($key,$given)){ http_response_code(404); echo 'Not found'; exit; }
$d=new PDO('sqlite:'.$pv.'/reports.sqlite'); $d->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION); $d->exec('PRAGMA busy_timeout=3000');
$d->exec('CREATE TABLE IF NOT EXISTS reports(id INTEGER PRIMARY KEY AUTOINCREMENT,ts INTEGER NOT NULL,k TEXT NOT NULL,reason TEXT NOT NULL,note TEXT,ip_hash TEXT NOT NULL,status TEXT NOT NULL DEFAULT "new")');
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['id'],$_POST['st'])&&in_array($_POST['st'],['new','checked','dismissed'],true)){ $u=$d->prepare('UPDATE reports SET status=? WHERE id=?'); $u->execute([$_POST['st'],(int)$_POST['id']]); header('Location: ?key='.rawurlencode($key).'&f='.rawurlencode($_POST['f']??'new')); exit; }
$f=$_GET['f']??'new'; if(!in_array($f,['new','checked','dismissed','all'],true)) $f='new';
if($f==='all'){ $rows=$d->query('SELECT * FROM reports ORDER BY id DESC LIMIT 300')->fetchAll(PDO::FETCH_ASSOC); } else { $s=$d->prepare('SELECT * FROM reports WHERE status=? ORDER BY id DESC LIMIT 300'); $s->execute([$f]); $rows=$s->fetchAll(PDO::FETCH_ASSOC); }
$RL=['stream'=>'Stream not working','name'=>'Wrong name or country','other'=>'Something else'];
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Aussie TV reports</title>
<style>body{font:15px/1.4 system-ui,sans-serif;margin:12px;color:#1e293b}table{border-collapse:collapse;width:100%}td,th{border-bottom:1px solid #e2e8f0;padding:6px;text-align:left;vertical-align:top}form{display:inline}button{min-height:32px}</style></head><body>
<h1>Channel reports (<?=htmlspecialchars($f)?>)</h1><p><?php foreach(['new','checked','dismissed','all'] as $x) echo '<a href="?key='.rawurlencode($key).'&amp;f='.$x.'">'.$x.'</a> · ';?></p>
<table><tr><th>Time (UTC)</th><th>Channel</th><th>Reason</th><th>Note</th><th>Status</th><th></th></tr>
<?php foreach($rows as $r): ?><tr><td><?=gmdate('Y-m-d H:i',$r['ts'])?></td><td><a href="/channel/<?=htmlspecialchars($r['k'])?>/" target="_blank"><?=htmlspecialchars($r['k'])?></a></td><td><?=htmlspecialchars($RL[$r['reason']]??$r['reason'])?></td><td><?=htmlspecialchars((string)$r['note'])?></td><td><?=htmlspecialchars($r['status'])?></td><td>
<?php foreach(['checked','dismissed'] as $st) echo '<form method="post"><input type="hidden" name="key" value="'.htmlspecialchars($key).'"><input type="hidden" name="f" value="'.htmlspecialchars($f).'"><input type="hidden" name="id" value="'.(int)$r['id'].'"><input type="hidden" name="st" value="'.$st.'"><button>'.$st.'</button></form> ';?></td></tr><?php endforeach; if(!$rows) echo '<tr><td colspan="6">Nothing here.</td></tr>';?></table></body></html>
