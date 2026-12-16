<?php /* Aussie TV "Report a problem": stores reports for a person to review. Never changes any channel. 20261203 */
header('Content-Type: application/json'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
function out($a,$c=200){ http_response_code($c); echo json_encode($a); exit; }
if(($_SERVER['REQUEST_METHOD']??'')!=='POST') out(['ok'=>0,'err'=>'method'],405);
$o=$_SERVER['HTTP_ORIGIN']??($_SERVER['HTTP_REFERER']??''); if($o!==''){ $hh=strtolower((string)parse_url($o,PHP_URL_HOST)); if($hh!=='aussietv.app'&&$hh!=='www.aussietv.app') out(['ok'=>0,'err'=>'origin'],403); }
$k=(string)($_POST['k']??''); $reason=(string)($_POST['reason']??'');
if(!preg_match('/^[a-z0-9-]{1,90}$/',$k)||!in_array($reason,['stream','name','other'],true)) out(['ok'=>0,'err'=>'bad'],400);
if(!is_file(dirname(__DIR__).'/channel/'.$k.'/index.html')) out(['ok'=>0,'err'=>'bad'],404);
if(trim((string)($_POST['website_url']??''))!=='') out(['ok'=>1]);
$ft=isset($_POST['ft'])&&is_numeric($_POST['ft'])?(float)$_POST['ft']:0; if($ft<1200) out(['ok'=>0,'err'=>'fast']);
$note=(string)($_POST['note']??''); $note=strip_tags($note); $note=html_entity_decode($note,ENT_QUOTES,'UTF-8'); $note=strip_tags($note);
$note=preg_replace('/[\w.+\-]+@[\w\-]+(\.[\w\-]+)+/u','[email removed]',$note); $note=preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/','',$note); $note=mb_substr(trim(preg_replace('/\s+/u',' ',$note)),0,500);
$ip=$_SERVER['REMOTE_ADDR']??''; $cf=$_SERVER['HTTP_CF_CONNECTING_IP']??''; if($cf&&filter_var($cf,FILTER_VALIDATE_IP)) $ip=$cf;
$pv=dirname(__DIR__,2).'/private'; if(!is_dir($pv)) $pv=dirname(__DIR__).'/../private';
$sf=$pv.'/reports-salt'; if(!is_file($sf)) @file_put_contents($sf,base64_encode(random_bytes(32))); $salt=@trim(@file_get_contents($sf)); if($salt==='') out(['ok'=>0,'err'=>'server'],500);
$ih=hash('sha256',$salt.'|'.$ip);
try{
 $d=new PDO('sqlite:'.$pv.'/reports.sqlite'); $d->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION); $d->exec('PRAGMA busy_timeout=3000');
 $d->exec('CREATE TABLE IF NOT EXISTS reports(id INTEGER PRIMARY KEY AUTOINCREMENT,ts INTEGER NOT NULL,k TEXT NOT NULL,reason TEXT NOT NULL,note TEXT,ip_hash TEXT NOT NULL,status TEXT NOT NULL DEFAULT "new")');
 $d->exec('CREATE INDEX IF NOT EXISTS r_ip ON reports(ip_hash,ts)'); $d->exec('CREATE INDEX IF NOT EXISTS r_k ON reports(k,ts)'); $now=time();
 $c=$d->prepare('SELECT COUNT(*) FROM reports WHERE ip_hash=? AND ts>?'); $c->execute([$ih,$now-3600]); if((int)$c->fetchColumn()>=6) out(['ok'=>0,'err'=>'limit'],429);
 $c->execute([$ih,$now-86400]); if((int)$c->fetchColumn()>=20) out(['ok'=>0,'err'=>'limit'],429);
 $c=$d->prepare('SELECT COUNT(*) FROM reports WHERE k=? AND ts>?'); $c->execute([$k,$now-86400]); if((int)$c->fetchColumn()>=30) out(['ok'=>1]);
 $c=$d->prepare('SELECT 1 FROM reports WHERE ip_hash=? AND k=? AND reason=? AND ts>?'); $c->execute([$ih,$k,$reason,$now-7*86400]); if($c->fetchColumn()) out(['ok'=>1]);
 $d->prepare('INSERT INTO reports(ts,k,reason,note,ip_hash) VALUES(?,?,?,?,?)')->execute([$now,$k,$reason,$note,$ih]);
}catch(Exception $e){ out(['ok'=>0,'err'=>'server'],500); }
out(['ok'=>1]);
