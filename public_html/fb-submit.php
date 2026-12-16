<?php
/* Standard site feedback endpoint for non-WordPress sites (same fields as zz-feedback).
   Stores to ../private/site_feedback.jsonl, emails support@<domain>. Undo: /root/bk/fb-hreflang-20261031/UNDO.sh */
$C=@include dirname(__DIR__).'/private/fb-config.php'; if(!is_array($C)) $C=[];
$site=$C['site']??preg_replace('/^www\./','',strtolower($_SERVER['HTTP_HOST']??''));
$store=dirname(__DIR__).'/private/site_feedback.jsonl';
$json=empty($FB_LEGACY) && (stripos($_SERVER['HTTP_ACCEPT']??'','json')!==false || isset($_POST['elapsed']));
function fb_out($ok,$code='',$msg='',$st=200){ global $json; http_response_code($st); header('X-Robots-Tag: noindex'); header('Cache-Control: no-store');
  if($json){ header('Content-Type: application/json; charset=utf-8'); echo json_encode($ok?['ok'=>true]:['ok'=>false,'code'=>$code,'message'=>$msg]); exit; }
  header('Content-Type: text/html; charset=utf-8'); echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Feedback</title><p style="font-family:system-ui;padding:20px">'.($ok?'Thanks for your feedback!':htmlspecialchars($msg?:'Sorry, please try again later.')).' <a href="/">Back</a></p>'; exit; }
function fb_norm_lang($v){
  static $OK=['en','en-AU','en-US','en-GB','en-NZ','en-IE','zh','zh-Hans','zh-Hant','zh-CN','zh-TW','zh-HK','yue','vi','ar','pa','hi','ne','el','it','es','tl','fil','ko','ur','fa','ta','id','th','tr','ja','bn','fr','de','pt','pt-BR','ru','ht','pl','uk','gu','te','ml','mr','si','km','lo','my','so','sw','am','he','hy','nl','mi','ga','ms','sm','to','fj','hr','sr','mk'];
  $v=str_replace('_','-',trim((string)$v));
  if(!preg_match('/^([A-Za-z]{2,3})(?:-([A-Za-z]{4}))?(?:-([A-Za-z]{2}|\d{3}))?$/',$v,$m)) return 'en';
  $c=strtolower($m[1]).(!empty($m[2])?'-'.ucfirst(strtolower($m[2])):'').(!empty($m[3])?'-'.strtoupper($m[3]):'');
  if(in_array($c,$OK,true)) return $c; $b=strtolower($m[1]).(!empty($m[2])?'-'.ucfirst(strtolower($m[2])):'');
  if(in_array($b,$OK,true)) return $b; return in_array(strtolower($m[1]),$OK,true)?strtolower($m[1]):'en'; }
function fb_tok_ok(){ global $C; $t=(string)($_SERVER['HTTP_X_FB_TOKEN']??''); $h=(string)($C['token_hash']??''); return $t!==''&&$h!==''&&hash_equals($h,hash('sha256',$t)); }
function fb_rows(){ global $store; $r=[]; if(is_file($store)) foreach(file($store,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $ln){ $x=json_decode($ln,true); if(is_array($x)) $r[]=$x; } return $r; }
function fb_save_all($rows){ global $store; $t=$store.'.tmp'; file_put_contents($t,implode('',array_map(fn($x)=>json_encode($x,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)."\n",$rows)),LOCK_EX); rename($t,$store); }
/* daily review: GET ?list=1[&status=new] / POST ?status_id=ID&status=seen|fixed|declined|new|delete, header X-FB-Token */
if(isset($_GET['list'])){ $json=true; if(!fb_tok_ok()) fb_out(false,'fb_auth','forbidden',403); $st=(string)($_GET['status']??''); $all=fb_rows(); $cnt=[];
  foreach($all as $x){ $cnt[$x['status']]=($cnt[$x['status']]??0)+1; } $rows=array_values(array_filter(array_reverse($all),fn($x)=>!$st||$st==='all'||$x['status']===$st)); unset($rows['ip_hash']);
  header('Content-Type: application/json; charset=utf-8'); header('X-Robots-Tag: noindex'); echo json_encode(['site'=>$site,'counts'=>$cnt,'entries'=>array_map(function($x){unset($x['ip_hash']);return $x;},array_slice($rows,0,500))],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
if(isset($_GET['status_id'])){ $json=true; if(!fb_tok_ok()||$_SERVER['REQUEST_METHOD']!=='POST') fb_out(false,'fb_auth','forbidden',403); $id=(string)$_GET['status_id']; $s=(string)($_GET['status']??''); $all=fb_rows(); $n=0;
  if($s==='delete'){ $all=array_values(array_filter($all,function($x)use($id,&$n){ if((string)$x['id']===$id){$n++;return false;} return true; })); }
  elseif(in_array($s,['new','seen','fixed','declined'],true)){ foreach($all as &$x) if((string)$x['id']===$id){ $x['status']=$s; $x['updated']=gmdate('Y-m-d H:i:s'); $n++; } unset($x); }
  else fb_out(false,'fb_bad','bad status',400);
  fb_save_all($all); header('Content-Type: application/json'); echo json_encode(['updated'=>$n]); exit; }
if($_SERVER['REQUEST_METHOD']!=='POST') fb_out(false,'fb_method','Please use the feedback form.',405);
$is_tok=fb_tok_ok();
if(trim((string)($_POST['website']??''))!=='') fb_out(true); // honeypot
$el=(int)($_POST['elapsed']??0); if(!$is_tok && $el>0 && $el<2500) fb_out(true); // too fast = bot
$msg=trim(strip_tags((string)($_POST['message']??''))); if($msg===''||mb_strlen($msg)<3) fb_out(false,'fb_empty','Please write a message.',400); $msg=mb_substr($msg,0,3000);
$sg='/usr/share/site-content-guard/filter.php'; if(@is_readable($sg)) require_once $sg;
if(function_exists('aw_spam_content') && aw_spam_content($msg)) fb_out(false,'fb_spam','Please remove prohibited promotional content.',403);
$type=in_array($_POST['type']??'',['problem','suggestion','wrong_info','other'],true)?$_POST['type']:'other';
$email=trim((string)($_POST['email']??'')); if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190) $email='';
$url=mb_substr(trim((string)($_POST['url']??($_SERVER['HTTP_REFERER']??''))),0,500); $uh=strtolower((string)parse_url($url,PHP_URL_HOST)); if(!$url||!preg_match('#^https?://#i',$url)||preg_replace('/^www\./','',$uh)!==$site) $url='';
$lang=fb_norm_lang($_POST['lang']??'en');
$ip=hash('sha256',($C['salt']??'fb').'|'.($_SERVER['HTTP_CF_CONNECTING_IP']??$_SERVER['REMOTE_ADDR']??''));
$fh=fopen($store,'c+'); if(!$fh) fb_out(false,'fb_err','Sorry, please try again later.',500); flock($fh,LOCK_EX);
$now=time(); $n=0; $max=0; while(($ln=fgets($fh))!==false){ $x=json_decode($ln,true); if(!is_array($x)) continue; $max=max($max,(int)$x['id']); if(($x['ip_hash']??'')===$ip && strtotime($x['created'].' UTC')>$now-3600) $n++; }
if(!$is_tok && $n>=5){ flock($fh,LOCK_UN); fclose($fh); fb_out(false,'fb_rate','Sorry, please try again later.',429); }
$id=$max+1; $row=['id'=>$id,'created'=>gmdate('Y-m-d H:i:s',$now),'type'=>$type,'message'=>$msg,'email'=>$email,'url'=>$url,'lang'=>$lang,'ip_hash'=>$ip,'status'=>'new','updated'=>null];
fseek($fh,0,SEEK_END); fwrite($fh,json_encode($row,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)."\n"); fflush($fh); flock($fh,LOCK_UN); fclose($fh);
if(!empty($C['notify'])){ $to='support@'.$site; $cl=fn($x)=>str_replace(["\r","\n"],' ',(string)$x);
  $b="New visitor feedback on $site\n\nID: $id\nType: $type\nPage: ".($url?:'(not recorded)')."\nLanguage: $lang\nReporter email: ".($email?:'(not given)')."\nTime (UTC): ".gmdate('Y-m-d H:i:s',$now)."\n\nMessage:\n$msg\n\n--\nAutomatic notice from the site feedback form. Nothing was sent to the reporter.\nStored in private/site_feedback.jsonl on $site.\n";
  @mail($to,'=?UTF-8?B?'.base64_encode('['.$site.'] New visitor feedback #'.$id.' ('.$cl($type).')').'?=',$b,"From: Site feedback <$to>\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\nAuto-Submitted: auto-generated\r\nX-Auto-Response-Suppress: All"); }
fb_out(true);
