<?php
/* Plugin Name: AussieTV Where-to-watch, channel numbers, favourites & reminders. Remove this file to undo. Data: official broadcaster links (checked 29 Oct 2026); channel numbers from Wikipedia (CC BY-SA 4.0) and SBS Help Centre. */
if (!defined('ABSPATH')) exit;
const ATVW_CHECKED='29 October 2026';
function atvw_nets(){ return [
 'abc'=>['n'=>'ABC','owner'=>'Australian Broadcasting Corporation (public broadcaster)','app'=>'ABC iview','app_url'=>'https://iview.abc.net.au/','guide'=>'https://www.abc.net.au/tv/epg','guide_l'=>'ABC TV guide','signin'=>'ABC iview is free. Some features ask you to sign in with a free ABC account.','c'=>'#1a1a1a'],
 'sbs'=>['n'=>'SBS','owner'=>'Special Broadcasting Service (public broadcaster)','app'=>'SBS On Demand','app_url'=>'https://www.sbs.com.au/ondemand/','guide'=>'https://www.sbs.com.au/guide','guide_l'=>'SBS TV guide','signin'=>'SBS On Demand is free with a free SBS account.','c'=>'#0f4c81'],
 'seven'=>['n'=>'Seven','owner'=>'Seven West Media (commercial network)','app'=>'7plus','app_url'=>'https://7plus.com.au/','guide'=>'https://7plus.com.au/live-tv','guide_l'=>'7plus Live TV (shows what is on now and next)','signin'=>'7plus is free with a free 7plus account; it shows ads.','c'=>'#c8102e'],
 'nine'=>['n'=>'Nine','owner'=>'Nine Entertainment (commercial network)','app'=>'9Now','app_url'=>'https://www.9now.com.au/','guide'=>'https://tvguide.9now.com.au/guide/','guide_l'=>'Nine TV guide','signin'=>'9Now is free with a free 9Now account; it shows ads.','c'=>'#0a2c6b'],
 'ten'=>['n'=>'10','owner'=>'Paramount Australia (commercial network)','app'=>'10 (formerly 10 Play)','app_url'=>'https://10.com.au/','guide'=>'https://10.com.au/tv-guide','guide_l'=>'10 TV guide','signin'=>'10\'s streaming service is free with a free account; it shows ads.','c'=>'#0d0d0d'],
];}
/* lcn: region key => numbers (only verified regions). */
function atvw_channels(){ $M='metro'; $R='regional-vic-snsw-act'; return [
 'abc-tv'=>['abc','ABC TV','https://iview.abc.net.au/channel/abc1','General entertainment, news and Australian drama.',['national'=>'2, 20, 21']],
 'abc-kids-abc-family'=>['abc','ABC Kids / ABC Family','https://iview.abc.net.au/channel/abc4kids','ABC Kids by day (about 4am to 7:30pm), ABC Family in the evening.',['national'=>'22']],
 'abc-entertains'=>['abc','ABC Entertains','https://iview.abc.net.au/channel/abc2','Comedy, drama and entertainment from the ABC.',['national'=>'23']],
 'abc-news'=>['abc','ABC News channel','https://iview.abc.net.au/channel/news','24-hour news from the ABC.',['national'=>'24']],
 'sbs'=>['sbs','SBS','https://www.sbs.com.au/ondemand/live','SBS main channel: world news, documentaries, drama and sport.',['national'=>'3, 30']],
 'sbs2'=>['sbs','SBS2 (formerly SBS Viceland)','https://www.sbs.com.au/ondemand/live','Contemporary entertainment, drama, documentaries and sport. Renamed from SBS Viceland on 21 August 2026.',['national'=>'31']],
 'sbs-world-movies'=>['sbs','SBS World Movies','https://www.sbs.com.au/ondemand/live','Films from around the world.',['national'=>'32']],
 'sbs-food'=>['sbs','SBS Food','https://www.sbs.com.au/ondemand/live','Food and cooking, 24/7.',['national'=>'33']],
 'nitv'=>['sbs','NITV','https://www.sbs.com.au/ondemand/live','National Indigenous Television: First Nations stories and news.',['national'=>'34, 36']],
 'seven'=>['seven','Seven','https://7plus.com.au/live-tv','Seven\'s main channel.',[$M=>'7, 70, 71',$R=>'6, 60']],
 '7two'=>['seven','7two','https://7plus.com.au/live-tv','Seven\'s second channel.',[$M=>'72',$R=>'62']],
 '7mate'=>['seven','7mate','https://7plus.com.au/live-tv','Seven\'s sport and entertainment channel.',[$M=>'74',$R=>'64']],
 '7bravo'=>['seven','7Bravo','https://7plus.com.au/live-tv','Reality and true crime.',[$M=>'75',$R=>'65']],
 '7flix'=>['seven','7flix','https://7plus.com.au/live-tv','Movies and entertainment.',[$M=>'76',$R=>'66']],
 'nine'=>['nine','Nine','https://www.9now.com.au/live/channel-9','Nine\'s main channel (9HD). In regional VIC, southern NSW and the ACT it is carried by WIN.',[$M=>'9, 90, 91',$R=>'8, 80']],
 '9gem'=>['nine','9Gem','https://www.9now.com.au/live','Drama, movies and sport.',[$M=>'92, 95',$R=>'81']],
 '9go'=>['nine','9Go!','https://www.9now.com.au/live','Entertainment and kids\' shows.',[$M=>'93, 99',$R=>'82']],
 '9life'=>['nine','9Life','https://www.9now.com.au/live','Lifestyle and reality.',[$M=>'94',$R=>'83']],
 '9rush'=>['nine','9Rush','https://www.9now.com.au/live','Action, adventure and factual shows.',[$M=>'96']],
 'ten'=>['ten','10','https://10.com.au/live/ten','10\'s main channel.',[$M=>'1, 10, 15',$R=>'5, 50']],
 '10-comedy'=>['ten','10 Comedy','https://10.com.au/live/comedy','Comedy shows.',[$M=>'11',$R=>'52']],
 '10-drama'=>['ten','10 Drama','https://10.com.au/live/drama','Drama series.',[$M=>'12',$R=>'53']],
 'nickelodeon'=>['ten','Nickelodeon','https://10.com.au/live/nickelodeon','Kids\' shows (free-to-air on 10).',[$M=>'13',$R=>'54']],
];}
function atvw_regions(){ return [
 'sydney'=>['Sydney','metro'],'melbourne'=>['Melbourne','metro'],'brisbane'=>['Brisbane','metro'],'adelaide'=>['Adelaide','metro'],'perth'=>['Perth','metro'],
 'regional-vic-southern-nsw-act'=>['Regional Victoria, southern NSW and Canberra (ACT)','regional-vic-snsw-act'],
];}
function atvw_credit(){ return '<p class="atv-small">Channel numbers: <a href="https://en.wikipedia.org/wiki/List_of_digital_television_channels_in_Australia" rel="nofollow noopener">Wikipedia, "List of digital television channels in Australia"</a> (CC BY-SA 4.0) and the <a href="https://help.sbs.com.au/hc/en-au/articles/360002314435-How-can-I-find-SBS-channels-on-my-TV" rel="nofollow noopener">SBS Help Centre</a>, checked '.ATVW_CHECKED.'. Numbers can differ by transmitter or TV model. If a channel is missing, run a channel scan (auto-tune) on your TV. Tasmania uses different ABC and SBS numbers and isn\'t listed yet.</p>'; }
function atvw_css(){ return '.ww{display:flex;flex-direction:column;gap:10px;margin:14px 0}.wl{display:flex;align-items:center;gap:12px;background:#fff;border:1.5px solid #f1e2c2;border-radius:16px;padding:14px;text-decoration:none;color:var(--ink);box-shadow:0 4px 14px rgba(122,63,14,.07)}.wl b{display:block}.wl small{color:var(--muted)}.wl .ic{font-size:1.5rem}.wl:after{content:"↗";margin-left:auto;color:var(--sea);font-weight:800}
.hero2{background:#fff;border-radius:18px;padding:14px 16px;margin:10px 0;border-left:6px solid var(--sea);font-size:.95rem;line-height:1.45}.hero2 strong{color:var(--ochre-d)}
table.lcn{width:100%;border-collapse:collapse;background:#fff;border-radius:14px;overflow:hidden;font-size:.92rem}table.lcn th,table.lcn td{padding:9px 10px;border-bottom:1px solid #f3e6cc;text-align:left}table.lcn th{background:var(--sand2)}table.lcn td.num{font-weight:800;white-space:nowrap}
.favb{border:1.5px solid var(--wattle);background:#fff;border-radius:12px;padding:10px 14px;font-weight:700;font-size:.95rem}.favb[aria-pressed=true]{background:var(--wattle);color:#3a2a00}
.rem{background:#fff;border-radius:16px;padding:14px;margin:14px 0;border:1.5px dashed var(--wattle)}.rem .row{display:flex;gap:8px;flex-wrap:wrap}.rem input,.rem select{font:inherit;padding:10px;border-radius:10px;border:1.5px solid var(--sand2);flex:1;min-width:130px}
.chgrid{display:grid;grid-template-columns:1fr;gap:10px}@media(min-width:620px){.chgrid{grid-template-columns:1fr 1fr}}.crumbs{font-size:.85rem;margin:14px 2px 0}.page h1{font-size:1.4rem;margin-top:4px}'; }
function atvw_open($title,$desc,$canon,$ld,$on=''){
  ob_start(); echo atv_shell_open($title,$on); $h=ob_get_clean();
  $head='<link rel="canonical" href="'.esc_url($canon).'"><meta property="og:title" content="'.esc_attr($title).'"><meta property="og:description" content="'.esc_attr($desc).'"><meta property="og:url" content="'.esc_url($canon).'"><meta property="og:type" content="website"><meta property="og:site_name" content="Aussie TV"><style>'.atvw_css().'</style>';
  foreach((array)$ld as $j) $head.='<script type="application/ld+json">'.wp_json_encode($j,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>';
  $h=preg_replace('#<meta name="description" content="[^"]*">#','<meta name="description" content="'.esc_attr($desc).'">',$h,1);
  return str_replace('</head>',$head.'</head>',$h);
}
function atvw_crumbs($items){ $l=[];$i=1; foreach($items as $n=>$u) $l[]=['@type'=>'ListItem','position'=>$i++,'name'=>$n,'item'=>home_url($u)]; return ['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$l]; }
function atvw_js(){ return <<<'JS'
<script>
(()=>{const LS={g(k,d){try{return JSON.parse(localStorage.getItem(k))??d}catch(e){return d}},s(k,v){localStorage.setItem(k,JSON.stringify(v))}};
document.querySelectorAll(".favb").forEach(b=>{const id=b.dataset.f;const up=()=>{const on=LS.g("atv_later",[]).includes(id);b.setAttribute("aria-pressed",on);b.textContent=on?"★ In your favourites":"☆ Add to favourites"};up();
 b.onclick=()=>{let L=LS.g("atv_later",[]);L=L.includes(id)?L.filter(x=>x!==id):[...L,id];LS.s("atv_later",L);up()}});
const f=document.getElementById("remf"); if(f){const d=f.querySelector("[name=d]"),t=f.querySelector("[name=t]");const n=new Date();d.value=n.toISOString().slice(0,10);t.value="19:30";
 const pad=x=>String(x).padStart(2,"0"),z=dt=>dt.getUTCFullYear()+pad(dt.getUTCMonth()+1)+pad(dt.getUTCDate())+"T"+pad(dt.getUTCHours())+pad(dt.getUTCMinutes())+"00Z";
 const ev=()=>{const s=new Date(d.value+"T"+t.value);const e=new Date(s.getTime()+(+f.querySelector("[name=m]").value)*60000);const show=f.querySelector("[name=s]").value.trim();return{s,e,title:(show?show+" on ":"Watch ")+f.dataset.ch,desc:"Watch free: "+f.dataset.u+"\nReminder made on aussietv.app",u:f.dataset.u}};
 document.getElementById("rem-ics").onclick=()=>{const v=ev();if(isNaN(v.s))return;const esc=x=>x.replace(/[\\,;]/g,m=>"\\"+m).replace(/\n/g,"\\n");
  const ics=["BEGIN:VCALENDAR","VERSION:2.0","PRODID:-//aussietv.app//reminder//EN","BEGIN:VEVENT","UID:"+Date.now()+"@aussietv.app","DTSTAMP:"+z(new Date()),"DTSTART:"+z(v.s),"DTEND:"+z(v.e),"SUMMARY:"+esc(v.title),"DESCRIPTION:"+esc(v.desc),"URL:"+v.u,"BEGIN:VALARM","TRIGGER:-PT10M","ACTION:DISPLAY","DESCRIPTION:"+esc(v.title),"END:VALARM","END:VEVENT","END:VCALENDAR"].join("\r\n");
  const a=document.createElement("a");a.href=URL.createObjectURL(new Blob([ics],{type:"text/calendar"}));a.download="aussietv-reminder.ics";document.body.appendChild(a);a.click();a.remove()};
 document.getElementById("rem-g").onclick=()=>{const v=ev();if(isNaN(v.s))return;window.open("https://calendar.google.com/calendar/render?action=TEMPLATE&text="+encodeURIComponent(v.title)+"&dates="+z(v.s)+"/"+z(v.e)+"&details="+encodeURIComponent(v.desc),"_blank","noopener")};}
const fv=document.getElementById("favlist"); if(fv){const A=window.ATVF||[],L=LS.g("atv_later",[]),M=A.filter(c=>L.includes(c.id)),es=s=>String(s).replace(/[&<>"]/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c]));
 fv.innerHTML=M.length?M.map(c=>`<div class="wl"><span class="ic">${c.s==="radio"?"📻":c.s==="movies"?"🎬":"📺"}</span><span><b>${es(c.n)}</b><small>${es(c.b)}</small><br><a href="${es(c.u)}" target="_blank" rel="noopener nofollow">Open official ${c.s==="radio"?"player":"stream"} ↗</a>${c.w?` · <a href="${es(c.w)}">Where to watch</a>`:""}</span><button class="favb" aria-pressed="true" data-x="${es(c.id)}">★ Remove</button></div>`).join(""):'<p class="empty">No favourites yet. Tap ☆ on a <a href="/watch/">channel page</a> or ★ on any card on the <a href="/">home page</a>.</p>';
 fv.onclick=e=>{const b=e.target.closest("[data-x]");if(b){LS.s("atv_later",LS.g("atv_later",[]).filter(x=>x!==b.dataset.x));b.closest(".wl").remove()}}}
})();
</script>
JS; }
add_action('template_redirect',function(){
  $path=trim(parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH),'/'); $parts=explode('/',$path);
  if(!in_array($parts[0],['watch','channels','favourites'],true)) return;
  $N=atvw_nets(); $C=atvw_channels(); $R=atvw_regions(); $home=home_url('/'); $n=count($parts);
  $ok=($n===1)||($n===2&&(($parts[0]==='watch'&&isset($C[$parts[1]]))||($parts[0]==='channels'&&isset($R[$parts[1]])))); if(!$ok) return;
  global $wp_query; status_header(200); $wp_query->is_404=false; header('Cache-Control: public, max-age=300');
  if($parts[0]==='favourites' && count($parts)===1){
    $all=[]; foreach(function_exists('atv_channels')?atv_channels():[] as $r) $all[]=['id'=>$r['slug'],'n'=>$r['name'],'b'=>$r['broadcaster'],'u'=>$r['live_url'],'s'=>$r['section']];
    foreach($C as $k=>$c) $all[]=['id'=>'fta-'.$k,'n'=>$c[1],'b'=>$N[$c[0]]['n'].' · free-to-air','u'=>$c[2],'s'=>'tv','w'=>'/watch/'.$k.'/'];
    header('X-Robots-Tag: noindex, follow');
    echo str_replace('<head>','<head><meta name="robots" content="noindex,follow">',atvw_open('My favourites · Aussie TV','Your saved channels and stations on Aussie TV, stored only on this device.',home_url('/favourites/'),[],'fav'));
    echo '<article class="page"><h1>★ My favourites</h1><p class="atv-small">Saved on this device only. No account needed.</p><div class="ww" id="favlist"></div></article><script>window.ATVF='.wp_json_encode($all).';</script>'.atv_shell_close(atvw_js()); exit;
  }
  if($parts[0]==='watch' && count($parts)===1){
    $t='Where to watch Australian free-to-air TV online: ABC, SBS, 7, 9, 10 · Aussie TV';
    $d='Official free live streams, catch-up apps and TV guides for every main Australian free-to-air channel: ABC iview, SBS On Demand, 7plus, 9Now and 10.';
    $items=[]; $i=1; foreach($C as $k=>$c) $items[]=['@type'=>'ListItem','position'=>$i++,'url'=>home_url("/watch/$k/"),'name'=>$c[1]];
    echo atvw_open($t,$d,home_url('/watch/'),[['@context'=>'https://schema.org','@type'=>'ItemList','name'=>'Where to watch Australian free-to-air channels','itemListElement'=>$items],atvw_crumbs(['Home'=>'/','Where to watch'=>'/watch/'])],'watch');
    echo '<article class="page"><h1>Where to watch Aussie free-to-air TV online</h1><p>Every Australian free-to-air channel can be watched live and free on the network\'s own app or website. Pick a channel to get its official live stream, catch-up app and TV guide in one tap. Looking for channel numbers? See <a href="/channels/">free-to-air channel numbers by city</a>.</p>';
    foreach($N as $nk=>$n){ echo '<h2 class="cat">'.esc_html($n['n']).' · '.esc_html($n['app']).'</h2><div class="chgrid">';
      foreach($C as $k=>$c) if($c[0]===$nk) echo '<a class="wl" href="/watch/'.$k.'/"><span class="ic">📺</span><span><b>'.esc_html($c[1]).'</b><small>'.esc_html($c[3]).'</small></span></a>';
      echo '</div>'; }
    echo '<p class="atv-small">Links checked '.ATVW_CHECKED.'. Aussie TV is independent and not affiliated with any broadcaster or with the AusTV app.</p></article>'.atv_shell_close(atvw_js()); exit;
  }
  if($parts[0]==='watch' && count($parts)===2 && isset($C[$parts[1]])){
    $k=$parts[1]; $c=$C[$k]; $n=$N[$c[0]];
    $t='Watch '.$c[1].' live free online: stream, catch-up & TV guide · Aussie TV';
    $d='How to watch '.$c[1].' live and free in Australia: official live stream and catch-up on '.$n['app'].', the official TV guide, and the channel number.';
    $nums=[]; foreach($c[4] as $rk=>$v){ if($rk==='national') $nums[]='Nationwide (except Tasmania): <b>'.$v.'</b>'; elseif($rk==='metro') $nums[]='Sydney, Melbourne, Brisbane, Adelaide, Perth: <b>'.$v.'</b>'; else $nums[]='Regional VIC, southern NSW and ACT: <b>'.$v.'</b>'; }
    $ld=[['@context'=>'https://schema.org','@type'=>'TelevisionChannel','name'=>$c[1],'broadcastServiceTier'=>'Free-to-air','url'=>home_url("/watch/$k/"),'sameAs'=>$c[2],'broadcastChannelId'=>preg_replace('/,.*/','',reset($c[4]))],atvw_crumbs(['Home'=>'/','Where to watch'=>'/watch/',$c[1]=>"/watch/$k/"])];
    echo atvw_open($t,$d,home_url("/watch/$k/"),$ld,'watch');
    echo '<p class="crumbs"><a href="/watch/">← All channels</a></p><article class="page"><h1>Where to watch '.esc_html($c[1]).'</h1><p>'.esc_html($c[3]).' From '.esc_html($n['owner']).'. Free to watch in Australia.</p>
<p><button class="favb" data-f="fta-'.$k.'">☆ Add to favourites</button></p>
<div class="ww"><a class="wl" href="'.esc_url($c[2]).'" target="_blank" rel="noopener nofollow"><span class="ic">🔴</span><span><b>Watch live, free</b><small>Official live stream on '.esc_html($n['app']).'</small></span></a>
<a class="wl" href="'.esc_url($n['app_url']).'" target="_blank" rel="noopener nofollow"><span class="ic">⏪</span><span><b>Catch up on '.esc_html($n['app']).'</b><small>Official free catch-up app and website</small></span></a>
<a class="wl" href="'.esc_url($n['guide']).'" target="_blank" rel="noopener nofollow"><span class="ic">🗓️</span><span><b>What\'s on: official guide</b><small>'.esc_html($n['guide_l']).'</small></span></a></div>
<p class="atv-small">'.esc_html($n['signin']).' Live streams generally work only inside Australia.</p>
<h2>Channel number on your TV</h2><ul><li>'.implode('</li><li>',$nums).'</li></ul>'.atvw_credit().'
<form class="rem" id="remf" data-ch="'.esc_attr($c[1]).'" data-u="'.esc_attr($c[2]).'" onsubmit="return false"><h2 style="margin-top:0">⏰ Set yourself a reminder</h2><p class="atv-small">Check the time in the official guide above, then add it to your own calendar. Nothing is sent to us and there are no push alerts.</p>
<div class="row"><input name="s" placeholder="Show name (optional)" maxlength="80" aria-label="Show name"></div><div class="row" style="margin-top:8px"><input type="date" name="d" aria-label="Date"><input type="time" name="t" aria-label="Start time"><select name="m" aria-label="Length"><option value="30">30 min</option><option value="60" selected>1 hour</option><option value="90">1.5 hours</option><option value="120">2 hours</option><option value="180">3 hours</option></select></div>
<div class="btns"><button class="btn s" type="button" id="rem-ics">📅 Phone calendar (.ics)</button><button class="btn p" type="button" id="rem-g">Google Calendar</button></div></form>
<p class="atv-small">Links go to the official '.esc_html($n['n']).' websites and apps, checked '.ATVW_CHECKED.'. Aussie TV is independent and not affiliated with '.esc_html($n['n']).' or with the AusTV app.</p></article>'.atv_shell_close(atvw_js()); exit;
  }
  if($parts[0]==='channels' && (count($parts)===1 || (count($parts)===2 && isset($R[$parts[1]])))){
    $one=count($parts)===2?$parts[1]:null; $sel=$one?[$one=>$R[$one]]:$R;
    if($one){ $t='Free-to-air TV channel numbers in '.$R[$one][0].' · Aussie TV'; $d='Free-to-air TV channel numbers (LCNs) for ABC, SBS, Seven, Nine and 10 in '.$R[$one][0].', with links to watch each channel live online.'; $canon=home_url("/channels/$one/"); }
    else { $t='Australian free-to-air TV channel numbers by city and region · Aussie TV'; $d='Channel numbers for ABC, SBS, Seven, Nine and 10 in Sydney, Melbourne, Brisbane, Adelaide, Perth, regional Victoria, southern NSW and Canberra, with free live stream links.'; $canon=home_url('/channels/'); }
    $cr=['Home'=>'/','Channel numbers'=>'/channels/']; if($one) $cr[$R[$one][0]]="/channels/$one/";
    echo atvw_open($t,$d,$canon,[atvw_crumbs($cr)],'channels');
    echo '<article class="page"><h1>'.($one?'TV channel numbers: '.esc_html($R[$one][0]):'Free-to-air TV channel numbers by city and region').'</h1>';
    if(!$one){ echo '<p>Jump to: '; $a=[]; foreach($R as $rk=>$r) $a[]='<a href="/channels/'.$rk.'/">'.esc_html($r[0]).'</a>'; echo implode(' · ',$a).'</p>'; }
    foreach($sel as $rk=>$r){
      echo '<h2 class="cat" id="'.$rk.'">'.esc_html($r[0]).'</h2><table class="lcn"><tr><th>Channel</th><th>Number</th><th>Watch online</th></tr>';
      foreach($C as $k=>$c){ $v=$c[4]['national']??($c[4][$r[1]]??null); if(!$v) continue;
        echo '<tr><td>'.esc_html($c[1]).'</td><td class="num">'.esc_html($v).'</td><td><a href="/watch/'.$k.'/">Where to watch</a></td></tr>'; }
      echo '</table>';
      if($r[1]==='regional-vic-snsw-act') echo '<p class="atv-small">In this area Nine\'s channels are carried by WIN, Seven by Seven regional and 10 by 10 Regional.</p>';
    }
    echo '<p>Not listed yet: Tasmania, Queensland regions, northern NSW, regional SA and WA, and the NT. We only add an area once its numbers are confirmed from a public source.</p>'.atvw_credit().'</article>'.atv_shell_close(atvw_js()); exit;
  }
},4);
/* Sitemap provider */
add_action('init',function(){
  if(!function_exists('wp_register_sitemap_provider')||!class_exists('WP_Sitemaps_Provider')) return;
  if(!class_exists('ATVW_Sitemap')){ class ATVW_Sitemap extends WP_Sitemaps_Provider{ public function __construct(){ $this->name='atvwatch'; $this->object_type='atvwatch'; }
    public function get_url_list($page,$sub=''){ $u=[['loc'=>home_url('/watch/')],['loc'=>home_url('/channels/')]]; foreach(array_keys(atvw_channels()) as $k) $u[]=['loc'=>home_url("/watch/$k/")]; foreach(array_keys(atvw_regions()) as $k) $u[]=['loc'=>home_url("/channels/$k/")]; return $u; }
    public function get_max_num_pages($sub=''){ return 1; } } }
  wp_register_sitemap_provider('atvwatch',new ATVW_Sitemap());
});
