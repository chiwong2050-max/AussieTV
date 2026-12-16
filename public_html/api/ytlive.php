<?php
// aussietv.app YouTube live resolver. Fixed 16 Dec 2026 (aussietv-fixes-20261216):
// YouTube now sends this server (EU) through its consent redirect and no longer puts the live
// video id in <link rel="canonical">, so the old parser always returned null.
// Now: send the SOCS consent cookie, read the id from currentVideoEndpoint / watchEndpoint,
// require a live flag, keep the old canonical method as a second try, cache results
// (live 10 min, not-live 3 min, fetch error 1 min) and time out after 8 s.
// If YouTube cannot be read at all, answer with the official channel live embed as a fallback.
// Undo: sudo bash /root/bk/aussietv-fixes-20261216/UNDO.sh
header('Content-Type: application/json'); header('Cache-Control: public, max-age=300'); header('X-Robots-Tag: noindex');
$ok=["UC30ditU5JI16o5NbFsHde_Q", "UC5BMIWZe9isJXLZZWPWvBlg", "UC5BMQOsAB8hKUyHu9KI6yig", "UC6ZFN9Tx6xh-skXCuRHCDpQ", "UC8IHAQMuiJdY6ALuhG7iU8Q", "UC8KUq_3hcN7p7rMFU1nFm1g", "UCCCPCZNChQdGa9EkATeye4g", "UCE2606prvXQc_noEqKxVJXA", "UCEJs1fTF3KszRJGxJY14VrA", "UCFxHplbcoJK9m70c4VyTIxg", "UCGCZAYq5Xxojl_tSXcVJhiQ", "UCIALMKvObZNtJ6AmdCLP7Lg", "UCIBaDdAbGlFDeS33shmlD0A", "UCIYLOcEUX6TbBo7HQVF2PKA", "UCJg9wBPyKMNA5sRDnvzmkdg", "UCLA_DiR1FfKNvjuUpBHmylQ", "UCNye-wNBqNL5ZzHSJj3l8Bg", "UCSrZ3UV4jOidv8ppoVuvW9Q", "UCT4Jg8h03dD0iN3Pb5L0PMA", "UCUdOoVWuWmgo1wByzcsyKDQ", "UCVFYikepF-avelvuIaQ_lHA", "UCZFMm1mMw0F81Z37aaEzTUA", "UC_gUM8rL-Lrg6O3adPW9K1g", "UCahpxixMCwoANAftn6IxkTg", "UCaxR-D8FjZ-2otbU0_Y2grg", "UCcQTRi69dsVYHN3exePtZ1A", "UCdTyuXgmJkG_O8_75eqej-w", "UCfiwzLy-8yKzIbsmZTzxDgw", "UChLtXXpo4Ge1ReTEboVvTDg", "UChlgI3UHCOnwUGzWzbJ3H5w", "UClLuu9p9zMmE4TDg8s2E2cQ", "UCoMdktPbSTixAyNGwb-UYkQ", "UCqYw-CTd1dU2yGI71sEyqNw", "UCuFFtHWoLl5fauMMD5Ww2jA", "UCvHDpsWKADrDia0c99X37vg", "UCvdwhh_fDyWccR42-rReZLw", "UCxcrzzhQDj5zKJbXfIscCtg"];
$c=$_GET['c']??''; if(!in_array($c,$ok,true)){http_response_code(400);echo '{"e":"bad"}';exit;}
$f=sys_get_temp_dir().'/atvyt2_'.$c;
if(is_file($f)){
  $j=json_decode((string)@file_get_contents($f),true);
  if(is_array($j)){ $age=time()-filemtime($f); $ttl=!empty($j['v'])?600:(!empty($j['err'])?60:180); if($age<$ttl){ unset($j['err']); echo json_encode($j); exit; } }
}
$h=false; $code=0;
if(function_exists('curl_init')){
  $ch=curl_init('https://www.youtube.com/channel/'.$c.'/live');
  curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_MAXREDIRS=>4,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>8,CURLOPT_ENCODING=>'',
    CURLOPT_USERAGENT=>'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36',
    CURLOPT_HTTPHEADER=>['Accept-Language: en'],CURLOPT_COOKIE=>'SOCS=CAI; CONSENT=YES+1']);
  $h=curl_exec($ch); $code=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE); curl_close($ch);
} else {
  $ctx=stream_context_create(['http'=>['timeout'=>8,'header'=>"User-Agent: Mozilla/5.0\r\nAccept-Language: en\r\nCookie: SOCS=CAI\r\n"]]);
  $h=@file_get_contents('https://www.youtube.com/channel/'.$c.'/live',false,$ctx);
}
$v=null; $err=false; $live=false;
if(!$h || $code>=400 || strpos($h,'consent.youtube.com/m?continue')!==false && strlen($h)<20000){ $err=true; }
else {
  $live = (strpos($h,'"isLive":true')!==false) || (strpos($h,'"isLiveNow":true')!==false);
  if($live){
    if(preg_match('#"currentVideoEndpoint":\{"clickTrackingParams":"[^"]*","commandMetadata":\{"webCommandMetadata":\{"url":"/watch\?v=([\w-]{11})"?#',$h,$m)) $v=$m[1];
    if(!$v && preg_match('#"currentVideoEndpoint":\{.{0,1500}?"watchEndpoint":\{"videoId":"([\w-]{11})"#s',$h,$m)) $v=$m[1];
    if(!$v && preg_match('#<link rel="canonical" href="https://www\.youtube\.com/watch\?v=([\w-]{11})"#',$h,$m)) $v=$m[1];
    if(!$v && preg_match('#<meta property="og:url" content="https://www\.youtube\.com/watch\?v=([\w-]{11})"#',$h,$m)) $v=$m[1];
  }
}
$o=['v'=>$v,'t'=>time()];
if($err){ $o['err']=true; $o['fallback']='https://www.youtube.com/embed/live_stream?channel='.$c; }
if(!empty($_GET['debug']) && $_GET['debug']==='1'){ $o['live']=$live; $o['http']=$code; $o['len']=$h?strlen($h):0; }
@file_put_contents($f, json_encode($o + ($err?['err'=>true]:[])), LOCK_EX);
echo json_encode($o);
