<?php
/**
 * Plugin Name: AussieTV Core
 * Description: Directory of official, free, legal TV, radio and free-movie links (link-out only), Aussie-themed PWA with personalisation, watch-later, web push and opt-in email digest.
 * Version: 0.2.0
 */
if (!defined('ABSPATH')) exit;
define('ATV_VER','0.2.0');
define('ATV_DIR',__DIR__);

function atv_table($n='channels'){ global $wpdb; return $wpdb->prefix.'atv_'.$n; }

/* ---------- Install / upgrade ---------- */
register_activation_hook(__FILE__,'atv_install');
add_action('init',function(){ if(get_option('atv_db')!==ATV_VER) atv_install(); elseif(file_exists(ATV_DIR.'/seed.json') && (int)get_option('atv_seed_mt')!==filemtime(ATV_DIR.'/seed.json')) atv_import_seed(); },1);
function atv_install(){
  global $wpdb; require_once ABSPATH.'wp-admin/includes/upgrade.php';
  $c=$wpdb->get_charset_collate(); $t=atv_table();
  dbDelta("CREATE TABLE $t (
    id int unsigned NOT NULL AUTO_INCREMENT,
    slug varchar(80) NOT NULL,
    section varchar(16) NOT NULL DEFAULT 'tv',
    name varchar(160) NOT NULL,
    broadcaster varchar(120) NOT NULL DEFAULT '',
    country varchar(64) NOT NULL DEFAULT '',
    cc varchar(4) NOT NULL DEFAULT '',
    language varchar(64) NOT NULL DEFAULT '',
    category varchar(40) NOT NULL DEFAULT '',
    live_url varchar(255) NOT NULL,
    platform varchar(40) NOT NULL DEFAULT 'official site',
    logo_url varchar(255) NOT NULL DEFAULT '',
    logo_licensed tinyint(1) NOT NULL DEFAULT 0,
    badge varchar(8) NOT NULL DEFAULT '',
    badge_color varchar(16) NOT NULL DEFAULT '#8a4b16',
    needs_signin tinyint(1) NOT NULL DEFAULT 0,
    geo_note varchar(160) NOT NULL DEFAULT '',
    state_funded tinyint(1) NOT NULL DEFAULT 0,
    funding_note varchar(160) NOT NULL DEFAULT '',
    descr text NULL,
    credit varchar(255) NOT NULL DEFAULT '',
    family tinyint(1) NOT NULL DEFAULT 0,
    year smallint NOT NULL DEFAULT 0,
    verified tinyint(1) NOT NULL DEFAULT 0,
    verified_at datetime NULL,
    added_at datetime NULL,
    active tinyint(1) NOT NULL DEFAULT 1,
    sort int NOT NULL DEFAULT 100,
    last_status smallint NOT NULL DEFAULT 0,
    last_checked datetime NULL,
    fail_count tinyint unsigned NOT NULL DEFAULT 0,
    PRIMARY KEY  (id), UNIQUE KEY slug (slug), KEY section (section), KEY last_checked (last_checked)
  ) $c;");
  dbDelta("CREATE TABLE ".atv_table('push')." (
    id int unsigned NOT NULL AUTO_INCREMENT,
    endpoint varchar(600) NOT NULL,
    ephash char(40) NOT NULL,
    prefs text NULL,
    user_id bigint unsigned NOT NULL DEFAULT 0,
    created datetime NULL,
    last_sent datetime NULL,
    fails tinyint unsigned NOT NULL DEFAULT 0,
    PRIMARY KEY  (id), UNIQUE KEY ephash (ephash)
  ) $c;");
  dbDelta("CREATE TABLE ".atv_table('subs')." (
    id int unsigned NOT NULL AUTO_INCREMENT,
    email varchar(190) NOT NULL,
    prefs text NULL,
    token char(40) NOT NULL,
    confirmed tinyint(1) NOT NULL DEFAULT 0,
    confirm_sent tinyint(1) NOT NULL DEFAULT 0,
    created datetime NULL,
    confirmed_at datetime NULL,
    last_digest datetime NULL,
    PRIMARY KEY  (id), UNIQUE KEY email (email), KEY token (token)
  ) $c;");
  dbDelta("CREATE TABLE ".atv_table('msgs')." (
    id int unsigned NOT NULL AUTO_INCREMENT,
    name varchar(120) NOT NULL DEFAULT '',
    email varchar(190) NOT NULL DEFAULT '',
    topic varchar(40) NOT NULL DEFAULT '',
    body text NULL,
    created datetime NULL,
    PRIMARY KEY  (id)
  ) $c;");
  atv_import_seed();
  wp_clear_scheduled_hook('atv_linkcheck');
  if(!wp_next_scheduled('atv_linkcheck_batch')) wp_schedule_event(time()+600,'hourly','atv_linkcheck_batch');
  if(!wp_next_scheduled('atv_push_daily')) wp_schedule_event(time()+3600,'daily','atv_push_daily');
  if(!wp_next_scheduled('atv_digest_weekly')) wp_schedule_event(time()+7200,'weekly','atv_digest_weekly');
  foreach(['about'=>'About Aussie TV','privacy'=>'Privacy policy','contact'=>'Contact us','credits'=>'Credits & legal','account'=>'Your account','alerts'=>'Alerts'] as $slug=>$title)
    if(!get_page_by_path($slug)) wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>$title,'post_name'=>$slug,'post_content'=>'[aussietv_page '.$slug.']']);
  if(!get_option('atv_vapid')) atv_vapid_generate();
  add_option('atv_push_enabled',1); add_option('atv_email_enabled',0);
  update_option('atv_db',ATV_VER);
}
register_deactivation_hook(__FILE__,function(){ foreach(['atv_linkcheck','atv_linkcheck_batch','atv_push_daily','atv_digest_weekly'] as $h) wp_clear_scheduled_hook($h); });

/* Seed import: seed.json ships with the plugin; only verified official links (see credits). */
function atv_import_seed(){
  global $wpdb; $t=atv_table(); $f=ATV_DIR.'/seed.json'; if(!file_exists($f)) return;
  $rows=json_decode(file_get_contents($f),true); if(!$rows) return;
  update_option('atv_seed_mt',filemtime($f)); $sig=md5_file($f); if(get_option('atv_seed_sig')===$sig) return;
  $now=current_time('mysql',1); $first=!get_option('atv_seed_sig'); $new=0;
  foreach($rows as $r){
    $ex=$wpdb->get_row($wpdb->prepare("SELECT id,added_at FROM $t WHERE slug=%s",$r['slug']));
    $r['verified']=1; $r['active']=1; $r['last_status']=$r['last_status']??200;
    if($ex){ unset($r['verified_at']); $wpdb->update($t,$r,['id'=>$ex->id]); }
    else { $r['added_at']=$first?gmdate('Y-m-d H:i:s',time()-30*86400):$now; $r['last_checked']=$r['verified_at']; $wpdb->insert($t,$r); $new++; }
  }
  update_option('atv_seed_sig',$sig); update_option('atv_seed_new',$new);
}

function atv_channels(){ global $wpdb; return $wpdb->get_results("SELECT * FROM ".atv_table()." WHERE active=1 AND verified=1 AND fail_count<3 ORDER BY sort,name", ARRAY_A); }

/* ---------- Link checker: hourly batches, every entry re-checked about weekly ---------- */
add_action('atv_linkcheck_batch','atv_run_linkcheck');
function atv_check_one($c){
  global $wpdb; $t=atv_table();
  $r=wp_remote_get($c->live_url,['timeout'=>20,'redirection'=>5,'user-agent'=>'Mozilla/5.0 (compatible; AussieTV-linkcheck; +https://aussietv.app/credits/)','limit_response_size'=>65536]);
  $code=is_wp_error($r)?0:(int)wp_remote_retrieve_response_code($r);
  $ok=($code>=200&&$code<400)||in_array($code,[403,405,406,429],true); // bot protection is not a dead link
  $fc=$ok?0:min(255,$c->fail_count+1);
  $wpdb->update($t,['last_status'=>$code,'last_checked'=>current_time('mysql',1),'fail_count'=>$fc],['id'=>$c->id]);
  return $ok;
}
function atv_run_linkcheck($all=false){
  global $wpdb; $t=atv_table();
  $lim=$all?1000:40;
  $rows=$wpdb->get_results("SELECT id,name,live_url,fail_count FROM $t WHERE active=1 ".($all?'':"AND (last_checked IS NULL OR last_checked < UTC_TIMESTAMP() - INTERVAL 6 DAY)")." ORDER BY last_checked ASC LIMIT $lim");
  $start=time();
  foreach($rows as $c){ atv_check_one($c); usleep(300000); if(time()-$start>240) break; }
  update_option('atv_linkcheck_bad',$wpdb->get_col("SELECT CONCAT(name,' (',last_status,')') FROM $t WHERE active=1 AND fail_count>0"),false);
  update_option('atv_linkcheck_at',time(),false);
}
add_action('admin_notices',function(){
  $bad=get_option('atv_linkcheck_bad',[]);
  if($bad && current_user_can('manage_options')) echo '<div class="notice notice-error"><p><strong>AussieTV link check:</strong> '.count($bad).' link(s) failing: '.esc_html(implode(', ',array_slice($bad,0,15))).(count($bad)>15?' …':'').'. <a href="'.esc_url(admin_url('tools.php?page=aussietv&fail=1')).'">Review</a></p></div>';
});

/* ---------- Self-hosted VAPID web push (payload-less "tickle"; SW fetches the notice) ---------- */
function atv_b64u($s){ return rtrim(strtr(base64_encode($s),'+/','-_'),'='); }
function atv_vapid_generate(){
  $k=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,'curve_name'=>'prime256v1']); if(!$k) return;
  openssl_pkey_export($k,$pem); $d=openssl_pkey_get_details($k);
  $pub="\x04".str_pad($d['ec']['x'],32,"\0",STR_PAD_LEFT).str_pad($d['ec']['y'],32,"\0",STR_PAD_LEFT);
  update_option('atv_vapid',['pem'=>$pem,'pub'=>atv_b64u($pub)],false);
}
function atv_vapid_pub(){ $v=get_option('atv_vapid'); return $v['pub']??''; }
function atv_der2raw($der){ // ECDSA DER -> r||s (64 bytes)
  $o=3; $o+=0; $p=2; $lr=ord($der[$p+1]); $r=substr($der,$p+2,$lr); $p=$p+2+$lr; $ls=ord($der[$p+1]); $s=substr($der,$p+2,$ls);
  $r=str_pad(ltrim($r,"\0"),32,"\0",STR_PAD_LEFT); $s=str_pad(ltrim($s,"\0"),32,"\0",STR_PAD_LEFT); return $r.$s;
}
function atv_push_send($endpoint){
  $v=get_option('atv_vapid'); if(!$v) return 0;
  $u=wp_parse_url($endpoint); if(empty($u['scheme'])||$u['scheme']!=='https') return 0;
  $aud=$u['scheme'].'://'.$u['host'];
  $h=atv_b64u(json_encode(['typ'=>'JWT','alg'=>'ES256'])); $c=atv_b64u(json_encode(['aud'=>$aud,'exp'=>time()+43200,'sub'=>'https://aussietv.app/contact/']));
  $key=openssl_pkey_get_private($v['pem']); if(!openssl_sign("$h.$c",$der,$key,OPENSSL_ALGO_SHA256)) return 0;
  $jwt="$h.$c.".atv_b64u(atv_der2raw($der));
  $r=wp_remote_post($endpoint,['timeout'=>15,'headers'=>['Authorization'=>"vapid t=$jwt, k={$v['pub']}",'TTL'=>'86400','Urgency'=>'low','Content-Length'=>'0'],'body'=>'']);
  return is_wp_error($r)?0:(int)wp_remote_retrieve_response_code($r);
}
/* Daily: only devices whose interests match something added in the last 24h get one alert. */
add_action('atv_push_daily','atv_push_run');
function atv_new_since($since){ global $wpdb; return $wpdb->get_results($wpdb->prepare("SELECT slug,name,section,cc,category,language FROM ".atv_table()." WHERE active=1 AND fail_count<3 AND added_at>%s ORDER BY added_at DESC LIMIT 50",$since),ARRAY_A); }
function atv_match($rows,$prefs){
  $p=is_array($prefs)?$prefs:json_decode((string)$prefs,true); if(!$p) return $rows;
  $cats=$p['cats']??[]; $ccs=$p['ccs']??[]; $langs=$p['langs']??[];
  if(!$cats&&!$ccs&&!$langs) return $rows;
  return array_values(array_filter($rows,function($r)use($cats,$ccs,$langs){ return in_array($r['category'],$cats,true)||in_array($r['cc'],$ccs,true)||in_array($r['language'],$langs,true); }));
}
function atv_push_run(){
  if(!get_option('atv_push_enabled')) return; global $wpdb; $pt=atv_table('push');
  $new=atv_new_since(gmdate('Y-m-d H:i:s',time()-86400)); if(!$new) return;
  foreach($wpdb->get_results("SELECT * FROM $pt WHERE fails<5 LIMIT 2000") as $s){
    if(!atv_match($new,$s->prefs)) continue;
    $code=atv_push_send($s->endpoint);
    if($code==404||$code==410) $wpdb->delete($pt,['id'=>$s->id]);
    elseif($code>=200&&$code<300) $wpdb->update($pt,['last_sent'=>current_time('mysql',1),'fails'=>0],['id'=>$s->id]);
    else $wpdb->update($pt,['fails'=>$s->fails+1],['id'=>$s->id]);
  }
}

/* ---------- Weekly email digest (double opt-in; sending is OFF until SMTP is configured) ---------- */
function atv_email_ready(){ return (bool)get_option('atv_email_enabled') && (defined('WPMS_ON')||is_plugin_active_safe('wp-mail-smtp/wp_mail_smtp.php')); }
function is_plugin_active_safe($p){ return in_array($p,(array)get_option('active_plugins',[]),true); }
function atv_send_confirm($sub){
  if(!atv_email_ready()) return false; // queued: confirm_sent stays 0 until sending is enabled
  $url=home_url('/alerts/?confirm='.$sub->token);
  $ok=wp_mail($sub->email,'Confirm your Aussie TV weekly digest',"G'day!\n\nSomeone (hopefully you) asked for the Aussie TV weekly digest of new free channels, stations and films.\n\nConfirm here: $url\n\nIf this wasn't you, ignore this email and nothing more will be sent.\n\nAussie TV — https://aussietv.app");
  if($ok){ global $wpdb; $wpdb->update(atv_table('subs'),['confirm_sent'=>1],['id'=>$sub->id]); } return $ok;
}
add_action('atv_digest_weekly','atv_digest_run');
function atv_digest_run(){
  if(!atv_email_ready()) return; global $wpdb; $st=atv_table('subs');
  foreach($wpdb->get_results("SELECT * FROM $st WHERE confirmed=0 AND confirm_sent=0 LIMIT 200") as $s) atv_send_confirm($s);
  $new=atv_new_since(gmdate('Y-m-d H:i:s',time()-7*86400)); if(!$new) return;
  foreach($wpdb->get_results("SELECT * FROM $st WHERE confirmed=1 LIMIT 2000") as $s){
    $m=atv_match($new,$s->prefs); if(!$m) continue;
    $unsub=home_url('/alerts/?unsub='.$s->token); $lines='';
    foreach(array_slice($m,0,20) as $r) $lines.="• {$r['name']} ({$r['section']})\n";
    $body="New this week on Aussie TV, picked for your interests:\n\n$lines\nBrowse: ".home_url('/')."\n\nUnsubscribe in one click: $unsub\n";
    wp_mail($s->email,'Aussie TV: new free picks this week',$body,['List-Unsubscribe: <'.$unsub.'>','List-Unsubscribe-Post: List-Unsubscribe=One-Click']);
    $wpdb->update($st,['last_digest'=>current_time('mysql',1)],['id'=>$s->id]);
  }
}

/* ---------- REST: sync, push, digest ---------- */
add_action('rest_api_init',function(){
  register_rest_route('atv/v1','/me',['methods'=>['GET','POST'],'permission_callback'=>function(){return is_user_logged_in();},'callback'=>function($req){
    $u=get_current_user_id();
    if($req->get_method()==='POST'){
      $p=$req->get_json_params();
      if(isset($p['prefs'])) update_user_meta($u,'atv_prefs',wp_json_encode(atv_clean_prefs($p['prefs'])));
      if(isset($p['later'])) update_user_meta($u,'atv_later',wp_json_encode(array_slice(array_values(array_filter(array_map('sanitize_key',(array)$p['later']))),0,500)));
    }
    return ['prefs'=>json_decode(get_user_meta($u,'atv_prefs',true)?:'null'),'later'=>json_decode(get_user_meta($u,'atv_later',true)?:'[]')];
  }]);
  register_rest_route('atv/v1','/push',['methods'=>'POST','permission_callback'=>'__return_true','callback'=>function($req){
    global $wpdb; $p=$req->get_json_params(); $ep=esc_url_raw($p['endpoint']??'');
    if(!$ep||strpos($ep,'https://')!==0||strlen($ep)>600) return new WP_Error('bad','Bad subscription',['status'=>400]);
    $h=sha1($ep); $pt=atv_table('push');
    if(!empty($p['remove'])){ $wpdb->delete($pt,['ephash'=>$h]); return ['ok'=>true]; }
    $prefs=wp_json_encode(atv_clean_prefs($p['prefs']??[]));
    $wpdb->query($wpdb->prepare("INSERT INTO $pt (endpoint,ephash,prefs,user_id,created) VALUES (%s,%s,%s,%d,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE prefs=VALUES(prefs)",$ep,$h,$prefs,get_current_user_id()));
    return ['ok'=>true];
  }]);
  register_rest_route('atv/v1','/notice',['methods'=>'POST','permission_callback'=>'__return_true','callback'=>function($req){
    global $wpdb; $ep=(string)($req->get_json_params()['endpoint']??'');
    $prefs=$ep?$wpdb->get_var($wpdb->prepare("SELECT prefs FROM ".atv_table('push')." WHERE ephash=%s",sha1($ep))):null;
    $m=atv_match(atv_new_since(gmdate('Y-m-d H:i:s',time()-86400*2)),$prefs);
    if(!$m) return ['title'=>'Aussie TV','body'=>'New free channels and stations have been added.','url'=>home_url('/?new=1')];
    $names=implode(', ',array_slice(array_column($m,'name'),0,3));
    return ['title'=>count($m).' new for you on Aussie TV','body'=>$names.(count($m)>3?' and more':''),'url'=>home_url('/?new=1')];
  }]);
  register_rest_route('atv/v1','/digest',['methods'=>'POST','permission_callback'=>'__return_true','callback'=>function($req){
    global $wpdb; $p=$req->get_json_params(); $e=sanitize_email($p['email']??'');
    if(!empty($p['website'])) return ['ok'=>true]; // honeypot
    if(!is_email($e)) return new WP_Error('bad','Please enter a valid email address.',['status'=>400]);
    $st=atv_table('subs'); $prefs=wp_json_encode(atv_clean_prefs($p['prefs']??[]));
    $ex=$wpdb->get_row($wpdb->prepare("SELECT * FROM $st WHERE email=%s",$e));
    if(!$ex){ $wpdb->insert($st,['email'=>$e,'prefs'=>$prefs,'token'=>sha1(wp_generate_password(32,true,true).$e),'created'=>current_time('mysql',1)]); $ex=$wpdb->get_row($wpdb->prepare("SELECT * FROM $st WHERE email=%s",$e)); }
    else $wpdb->update($st,['prefs'=>$prefs],['id'=>$ex->id]);
    $sent=$ex->confirmed?false:atv_send_confirm($ex);
    return ['ok'=>true,'message'=>$ex->confirmed?'You are already subscribed.':($sent?'Check your inbox for a confirmation link.':'Thanks! Your request is saved. Email sending is not switched on yet; we will send one confirmation link when it is, and nothing else until you confirm.')];
  }]);
});
function atv_clean_prefs($p){ $o=[]; foreach(['cats','ccs','langs','secs'] as $k) $o[$k]=array_slice(array_values(array_filter(array_map(function($x){return substr(sanitize_text_field($x),0,40);},(array)($p[$k]??[])))),0,60); return $o; }

/* Accounts: free, no email sent on sign-up. */
add_filter('wp_send_new_user_notification_to_user','__return_false');
add_filter('wp_send_new_user_notification_to_admin','__return_false');

/* ---------- Static pages (original text) ---------- */
add_shortcode('aussietv_credits',function(){ return atv_page_body('credits'); });
add_shortcode('aussietv_page',function($a){ return atv_page_body($a[0]??''); });
function atv_counts(){ global $wpdb; $r=$wpdb->get_results("SELECT section,COUNT(*) n,COUNT(DISTINCT cc) c FROM ".atv_table()." WHERE active=1 AND fail_count<3 GROUP BY section",OBJECT_K); return $r; }
function atv_page_body($p){
  $mail='hello'.'@'.'aussietv.app';
  switch($p){
  case 'about':
    $c=atv_counts(); $tv=$c['tv']->n??0; $ra=$c['radio']->n??0; $mv=$c['movies']->n??0;
    return "<p>Aussie TV is a free, independent directory that points you to <strong>official, free and legal</strong> places to watch live TV, listen to radio and stream free films on your phone or tablet. Think of it as a well-organised remote control for the open web, with an Australian accent.</p>
<h2>What's in it</h2><ul><li><strong>TV</strong> — $tv official live pages and official broadcaster YouTube live channels from Australia and around the world.</li><li><strong>Radio</strong> — $ra station players and streams, checked to live on the station's own website, starting with ABC and SBS.</li><li><strong>Free movies</strong> — $mv entries: free ad-supported services available in Australia, studio-owned channels and silent-era public-domain films with the archive credited.</li></ul>
<h2>How we choose links</h2><ul><li>Every link goes to the broadcaster, station, studio, service or archive that owns or lawfully distributes it. We never host, re-stream or embed video.</li><li>Each link is checked for a working response and official ownership before it is listed, and re-checked automatically about once a week. Broken links are hidden.</li><li>No unofficial re-uploads, no pirate streams, and no adult, gambling, weapons, hate or shock content.</li><li>Nothing autoplays. Tapping a card opens the official site in your browser or app.</li></ul>
<h2>Who runs it</h2><p>Aussie TV is a small independent project based in Australia. We are not affiliated with any broadcaster listed. Logos and names belong to their owners and are used only to identify the service. Spotted a broken or wrong link? <a href='/contact/'>Tell us</a>.</p>";
  case 'privacy':
    return "<p><em>Last updated: ".date_i18n('j F Y')."</em></p>
<p>This policy explains what Aussie TV (aussietv.app) collects and why. Short version: by default your choices stay on your own device.</p>
<h2>On your device (no account needed)</h2><ul><li>Your interests (categories, countries, languages), your Watch later list, family-mode and data-saver settings are stored in your browser's local storage. They are not sent to us unless you create an account.</li><li>Clear them any time from your browser settings, or with <em>Reset</em> in the interests picker.</li></ul>
<h2>If you create a free account</h2><ul><li>We store a username, a password (hashed by WordPress) and, if you give one, an email address, plus your interests and Watch later list so they sync across devices.</li><li>We do not send sign-up emails. You can ask us to delete your account through the <a href='/contact/'>contact page</a>.</li></ul>
<h2>Alerts (opt-in only)</h2><ul><li><strong>Push notifications</strong>: if you turn them on, your browser gives us a push address (an anonymous URL from your browser vendor such as Google, Apple or Mozilla) which we store with your interests. Alerts carry no personal content; at most one a day, only when something matching your interests is added. Turn them off in Alerts or in your browser.</li><li><strong>Weekly email digest</strong>: double opt-in. We store your email and interests; nothing is sent until you click the confirmation link, and every email has a one-click unsubscribe that deletes your address.</li></ul>
<h2>Contact form</h2><p>Messages you send (name, email, message) are stored on our server so we can reply, and deleted when no longer needed.</p>
<h2>Server logs and cookies</h2><p>Our web server keeps standard access logs (IP address, browser, pages requested) for security and troubleshooting, kept for a limited time. Our site is delivered through Cloudflare, which processes requests to protect and speed up the site. We do not use analytics or tracking cookies today. Logged-in users get the standard WordPress login cookie.</p>
<h2>Advertising</h2><p>We may show ads in future to cover running costs. If we do, ads may be served by Google, which uses cookies to serve ads based on your visits to this and other sites. You can opt out of personalised advertising at <a href='https://www.google.com/settings/ads' rel='nofollow noopener'>Google Ads Settings</a> or <a href='https://www.aboutads.info' rel='nofollow noopener'>aboutads.info</a>. We will update this policy and ask for consent where required before any ads go live.</p>
<h2>Links to other sites</h2><p>Every listing opens another organisation's site or app, which has its own privacy policy and terms. Some require sign-in or are limited to certain countries.</p>
<h2>Children</h2><p>Aussie TV is a general-audience directory. We don't knowingly collect personal information from children under 13.</p>
<h2>Your rights</h2><p>Under the Australian Privacy Principles you can ask to access, correct or delete information we hold about you. Use the <a href='/contact/'>contact page</a>.</p>";
  case 'contact':
    return atv_contact_form()."<p>We read every message. For broken links, include the channel name. We can't help with problems inside broadcasters' own apps — please contact them directly.</p><h2>What to contact us about</h2><ul><li><strong>Broken or wrong link:</strong> a channel, stream or film that no longer plays, or opens somewhere it shouldn't. Include the channel name and the page address if you can.</li><li><strong>Suggest a channel:</strong> a free, official TV or radio service you think belongs in the guide. Send its name and official website.</li><li><strong>Rights or removal request:</strong> if you own a listed service or its rights, tell us which listing and what you would like changed or removed.</li></ul>";
  case 'credits':
    return "<p>Aussie TV is a link directory. We don't host, re-stream or embed any video or audio. Every listing opens the official website, app or channel of the organisation that owns or lawfully distributes it. Channel names and logos are trademarks of their owners, used only to identify them.</p>
<h2>Sources</h2><ul><li>TV and radio links were collected from broadcasters' own websites and their verified YouTube channels, then checked one by one.</li><li>Radio discovery used the community <a href='https://www.radio-browser.info/' rel='nofollow noopener'>Radio Browser</a> database (public domain/ODbL data). Only stations whose player page is on the station's own website are listed.</li><li>Public-domain films link to the <a href='https://archive.org/' rel='nofollow noopener'>Internet Archive</a>. Each listing credits the collection and the original year; films are pre-1929 and in the public domain in the United States. Availability in other countries may differ.</li><li>Free ad-supported services (Tubi, Plex, Pluto TV and others) are listed because they operate officially in Australia; their catalogues change, and some titles may be region-locked.</li></ul>
<h2>Descriptions</h2><p>Short descriptions are written by Aussie TV from public facts (owner, country, language and type of service). They aren't copied from broadcasters.</p>
<h2>Something wrong?</h2><p>If you own a listed service and want a change or removal, <a href='/contact/'>contact us</a> and we'll act quickly.</p>";
  case 'account': return atv_account_page();
  case 'alerts': return atv_alerts_page();
  } return '';
}
function atv_contact_form(){
  global $wpdb; $msg='';
  if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['atv_contact'])){
    if(!wp_verify_nonce($_POST['_n']??'','atv_contact')) $msg='Session expired, please try again.';
    elseif(!empty($_POST['website'])) $msg='Thanks, your message has been received.';
    else {
      $body=sanitize_textarea_field(wp_unslash($_POST['body']??'')); $em=sanitize_email($_POST['email']??'');
      if(strlen($body)<5) $msg='Please write a short message.';
      elseif($em && !is_email($em)) $msg='That email address looks wrong.';
      else { $wpdb->insert(atv_table('msgs'),['name'=>sanitize_text_field(wp_unslash($_POST['name']??'')),'email'=>$em,'topic'=>sanitize_key($_POST['topic']??''),'body'=>substr($body,0,5000),'created'=>current_time('mysql',1)]); $msg='Thanks! Your message has been received.'; }
    }
  }
  return ($msg?'<p class="atv-note">'.esc_html($msg).'</p>':'').'<form method="post" class="atv-form"><input type="hidden" name="atv_contact" value="1">'.wp_nonce_field('atv_contact','_n',true,false).'
<label>Your name<input name="name" maxlength="120"></label><label>Email (so we can reply)<input type="email" name="email" maxlength="190"></label>
<label>Topic<select name="topic"><option value="broken">Broken or wrong link</option><option value="suggest">Suggest a channel</option><option value="owner">I own a listed service</option><option value="privacy">Privacy / delete my data</option><option value="other">Something else</option></select></label>
<label>Message<textarea name="body" rows="6" required maxlength="5000"></textarea></label><input name="website" class="hp" tabindex="-1" autocomplete="off"><button class="atv-btn">Send message</button></form>';
}
function atv_account_page(){
  $msg='';
  if(is_user_logged_in()){
    $u=wp_get_current_user();
    return '<p>Signed in as <strong>'.esc_html($u->user_login).'</strong>. Your interests and Watch later list sync across your devices.</p><p><a class="atv-btn" href="/">Back to the guide</a> <a class="atv-btn ghost" href="'.esc_url(wp_logout_url(home_url('/'))).'">Sign out</a></p>';
  }
  if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['atv_acct'])){
    if(!wp_verify_nonce($_POST['_n']??'','atv_acct')||!empty($_POST['website'])) $msg='Please try again.';
    else {
      $user=sanitize_user(wp_unslash($_POST['user']??''),true); $pass=(string)wp_unslash($_POST['pass']??'');
      if($_POST['atv_acct']==='signup'){
        $em=sanitize_email($_POST['email']??'');
        if(strlen($user)<3) $msg='Choose a username of at least 3 letters.';
        elseif(strlen($pass)<10) $msg='Use a password of at least 10 characters.';
        elseif(username_exists($user)) $msg='That username is taken.';
        elseif($em && (!is_email($em)||email_exists($em))) $msg='That email can\'t be used.';
        else { $id=wp_insert_user(['user_login'=>$user,'user_pass'=>$pass,'user_email'=>$em,'role'=>'subscriber','show_admin_bar_front'=>'false']);
          if(is_wp_error($id)) $msg=$id->get_error_message(); else { wp_set_auth_cookie($id,true,is_ssl()); wp_safe_redirect(home_url('/?synced=1')); exit; } }
      } else {
        $r=wp_signon(['user_login'=>$user,'user_password'=>$pass,'remember'=>true],is_ssl());
        if(is_wp_error($r)) $msg='Wrong username or password.'; else { wp_safe_redirect(home_url('/?synced=1')); exit; }
      }
    }
  }
  $n=wp_nonce_field('atv_acct','_n',true,false);
  return ($msg?'<p class="atv-note">'.esc_html($msg).'</p>':'').'<p>An account is optional. It just syncs your interests and Watch later list between your phone and tablet. No emails are sent when you sign up, and email is optional.</p>
<div class="atv-cols"><form method="post" class="atv-form"><h2>Sign in</h2><input type="hidden" name="atv_acct" value="login">'.$n.'<label>Username<input name="user" required autocomplete="username"></label><label>Password<input type="password" name="pass" required autocomplete="current-password"></label><input name="website" class="hp" tabindex="-1" autocomplete="off"><button class="atv-btn">Sign in</button></form>
<form method="post" class="atv-form"><h2>Create a free account</h2><input type="hidden" name="atv_acct" value="signup">'.$n.'<label>Username<input name="user" required minlength="3" autocomplete="username"></label><label>Password (10+ characters)<input type="password" name="pass" required minlength="10" autocomplete="new-password"></label><label>Email (optional, for password resets)<input type="email" name="email"></label><input name="website" class="hp" tabindex="-1" autocomplete="off"><button class="atv-btn">Create account</button></form></div>';
}
function atv_alerts_page(){
  global $wpdb; $st=atv_table('subs'); $note='';
  if(!empty($_GET['confirm'])){ $t=sanitize_key($_GET['confirm']); $n=$wpdb->query($wpdb->prepare("UPDATE $st SET confirmed=1,confirmed_at=UTC_TIMESTAMP() WHERE token=%s",$t)); $note=$n!==false&&$n>0?'Confirmed! You\'ll get the weekly digest.':'That link has expired or was already used.'; }
  if(!empty($_GET['unsub'])){ $t=sanitize_key($_GET['unsub']); $wpdb->delete($st,['token'=>$t]); $note='You\'re unsubscribed and your email address has been deleted.'; }
  $ready=atv_email_ready();
  return ($note?'<p class="atv-note">'.esc_html($note).'</p>':'').'<p>Alerts are off unless you turn them on. Both use the interests you picked, so you only hear about things you care about.</p>
<h2>Push notifications</h2><p>At most one alert a day, only when new channels, stations or films match your interests. Works on Android, desktop and on iPhone/iPad once Aussie TV is added to the Home Screen.</p><p><button class="atv-btn" id="atv-push-on">Turn on push alerts</button> <button class="atv-btn ghost" id="atv-push-off">Turn off</button></p><p class="atv-small" id="atv-push-st"></p>
<h2>Weekly email digest</h2><p>Double opt-in: we send one confirmation link, and nothing else until you click it. Every digest has a one-click unsubscribe.'.($ready?'':' <em>Email sending isn\'t switched on yet; sign-ups are saved and confirmation links will go out once it is.</em>').'</p>
<form id="atv-digest" class="atv-form"><label>Email<input type="email" name="email" required></label><input name="website" class="hp" tabindex="-1" autocomplete="off"><button class="atv-btn">Subscribe</button><p class="atv-small" id="atv-digest-st"></p></form>';
}

function atv_icon_svg(){ return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><rect width="512" height="512" rx="104" fill="#b5651d"/><circle cx="380" cy="140" r="70" fill="#f4c430"/><rect x="96" y="190" width="320" height="210" rx="28" fill="#fff8e7"/><path d="M226 250v90l78-45z" fill="#b5651d"/><path d="M0 430q128-40 256 0t256 0v82H0z" fill="#1e88a8"/></svg>'; }

function atv_css(){ return <<<CSS
:root{--ochre:#b5651d;--ochre-d:#7a3f0e;--gold:#f4c430;--wattle:#e8b923;--sand:#fff8e7;--sand2:#f6e7c8;--sea:#1e88a8;--ink:#2a1a0e;--muted:#6b5643}
*{box-sizing:border-box}html{-webkit-text-size-adjust:100%}body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--sand);color:var(--ink);padding-bottom:env(safe-area-inset-bottom)}
a{color:var(--ochre-d)}
.top{background:linear-gradient(135deg,var(--ochre) 0%,#c97a2b 60%,var(--wattle) 100%);color:#fff;padding:18px 16px 54px;position:relative;overflow:hidden}
.top:after{content:"";position:absolute;left:-10%;right:-10%;bottom:-30px;height:60px;background:var(--sand);border-radius:50% 50% 0 0}
.top .sun{position:absolute;right:-20px;top:-20px;width:120px;height:120px;border-radius:50%;background:radial-gradient(circle,var(--gold) 0 45%,rgba(244,196,48,.25) 46% 70%,transparent 71%)}
.brand{display:flex;align-items:center;gap:10px;position:relative;z-index:1}.brand svg{width:40px;height:40px}
.brand h1{font-size:1.45rem;margin:0;letter-spacing:.2px}.brand small{display:block;font-weight:500;opacity:.92;font-size:.85rem}
.wrap{max-width:980px;margin:0 auto;padding:0 14px}
.search{position:relative;margin:-30px auto 6px;z-index:2}.search input{width:100%;font-size:1.05rem;padding:14px 16px 14px 44px;border-radius:14px;border:2px solid var(--sand2);background:#fff;box-shadow:0 4px 16px rgba(122,63,14,.12)}
.search:before{content:"🔎";position:absolute;left:14px;top:13px;font-size:1.1rem}
.chips{display:flex;gap:8px;overflow-x:auto;padding:10px 0 4px;scrollbar-width:none}.chips::-webkit-scrollbar{display:none}
.chip{flex:0 0 auto;border:0;background:#fff;border:1.5px solid var(--sand2);color:var(--ink);padding:8px 12px;border-radius:999px;font-size:.9rem}
.chip[aria-pressed=true]{background:var(--ochre);border-color:var(--ochre);color:#fff}
h2.cat{font-size:1.1rem;margin:20px 2px 10px;display:flex;align-items:center;gap:8px}h2.cat:after{content:"";flex:1;height:2px;background:linear-gradient(90deg,var(--wattle),transparent)}
.grid{display:grid;grid-template-columns:repeat(2,1fr);gap:12px}@media(min-width:620px){.grid{grid-template-columns:repeat(3,1fr)}}@media(min-width:900px){.grid{grid-template-columns:repeat(4,1fr)}}
.tile{position:relative;display:flex;flex-direction:column;gap:8px;min-height:132px;background:#fff;border-radius:18px;padding:14px;text-decoration:none;color:var(--ink);box-shadow:0 2px 0 var(--sand2),0 6px 18px rgba(122,63,14,.08);border:1.5px solid #f1e2c2;-webkit-tap-highlight-color:transparent}
.tile:active{transform:scale(.98)}
.badge{width:52px;height:52px;border-radius:14px;color:#fff;display:grid;place-items:center;font-weight:800;font-size:.95rem;letter-spacing:.3px}
.tile .n{font-weight:700;font-size:.98rem;line-height:1.2}.tile .m{font-size:.78rem;color:var(--muted)}
.tags{display:flex;flex-wrap:wrap;gap:4px}.tag{font-size:.68rem;padding:2px 7px;border-radius:999px;background:var(--sand2);color:var(--ochre-d)}.tag.sf{background:#e7eef3;color:#264a5e}.tag.si{background:#fff1c2;color:#7a5a00}
.fav{position:absolute;top:8px;right:8px;border:0;background:none;font-size:1.35rem;padding:6px;line-height:1;color:#d9c49b}.fav[aria-pressed=true]{color:#e8a200}
.skip-link{position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden}
.skip-link:focus{position:fixed;left:8px;top:8px;width:auto;height:auto;padding:10px 16px;background:#fff;color:#2a1a0e;border:2px solid var(--ochre);border-radius:10px;font:600 1rem/1.2 system-ui,sans-serif;text-decoration:none;z-index:100000}
.watch{margin-top:auto;font-size:.82rem;font-weight:700;color:var(--sea)}
.empty{padding:24px;text-align:center;color:var(--muted)}
.note{background:#fff;border-left:5px solid var(--wattle);border-radius:12px;padding:12px 14px;margin:18px 0;font-size:.88rem;color:var(--muted)}
footer{margin:30px 0 0;padding:22px 16px 40px;background:var(--ochre-d);color:#f8e9cf;font-size:.85rem;text-align:center}footer a{color:var(--gold)}
.wave{height:18px;background:radial-gradient(circle at 10px -4px,transparent 12px,var(--sea) 13px) repeat-x;background-size:20px 18px;opacity:.85}
.sheet{position:fixed;inset:auto 0 0 0;background:#fff;border-radius:22px 22px 0 0;padding:20px 18px calc(20px + env(safe-area-inset-bottom));box-shadow:0 -10px 40px rgba(0,0,0,.25);z-index:50;max-width:620px;margin:0 auto;transform:translateY(110%);transition:transform .25s}
.sheet.open{transform:none}.sheet h3{margin:0 0 8px}.sheet p{margin:6px 0;color:var(--muted);font-size:.92rem}
.btns{display:flex;gap:10px;margin-top:14px}.btn{flex:1;border:0;border-radius:12px;padding:13px;font-size:1rem;font-weight:700}.btn.p{background:var(--ochre);color:#fff}.btn.s{background:var(--sand2);color:var(--ink)}
.shade{position:fixed;inset:0;background:rgba(0,0,0,.35);z-index:40;display:none}.shade.open{display:block}
.install{display:none;align-items:center;gap:10px;background:#fff;border:1.5px dashed var(--wattle);border-radius:14px;padding:10px 12px;margin:12px 0;font-size:.88rem}.install.show{display:flex}.install button{margin-left:auto;border:0;background:var(--sea);color:#fff;border-radius:10px;padding:8px 12px;font-weight:700}
.page{background:#fff;border-radius:18px;padding:18px;margin:18px 0;line-height:1.55}
CSS; }
function atv_css2(){ return <<<CSS
.nav{display:flex;gap:6px;overflow-x:auto;position:relative;z-index:1;margin-top:12px;scrollbar-width:none}.nav a{flex:0 0 auto;color:#fff;text-decoration:none;font-weight:600;font-size:.9rem;padding:6px 11px;border-radius:999px;background:rgba(255,255,255,.18)}.nav a.on{background:#fff;color:var(--ochre-d)}
.tabs{display:flex;gap:6px;margin:8px 0 2px}.tab{flex:1;border:0;border-radius:12px;padding:11px 6px;font-weight:700;font-size:.95rem;background:#fff;border:1.5px solid var(--sand2);color:var(--ink)}.tab[aria-selected=true]{background:var(--sea);border-color:var(--sea);color:#fff}
.filters{display:flex;gap:8px;align-items:center;margin-top:8px}.filters select{flex:1;font-size:.95rem;padding:10px;border-radius:12px;border:1.5px solid var(--sand2);background:#fff;color:var(--ink)}
.tog{display:flex;align-items:center;gap:6px;font-size:.82rem;color:var(--muted);white-space:nowrap}.tog input{width:18px;height:18px;accent-color:var(--ochre)}
.tile .d{font-size:.8rem;color:#4b3a2b;line-height:1.35}.tile .cr{font-size:.7rem;color:var(--muted)}
.more{display:block;margin:14px auto;border:0;background:var(--sand2);border-radius:12px;padding:12px 20px;font-weight:700;color:var(--ink)}
.atv-form{display:flex;flex-direction:column;gap:10px;margin:10px 0}.atv-form label{display:flex;flex-direction:column;gap:4px;font-weight:600;font-size:.9rem}.atv-form input,.atv-form select,.atv-form textarea{font:inherit;padding:11px;border-radius:10px;border:1.5px solid var(--sand2)}
.atv-btn{display:inline-block;border:0;border-radius:12px;padding:12px 16px;background:var(--ochre);color:#fff;font-weight:700;font-size:1rem;text-decoration:none}.atv-btn.ghost{background:var(--sand2);color:var(--ink)}
.atv-note{background:#eef7e9;border-left:5px solid #5a9b3c;padding:10px 12px;border-radius:10px}.atv-small{font-size:.85rem;color:var(--muted)}.hp{position:absolute;left:-9999px;width:1px;height:1px}
.atv-cols{display:grid;gap:16px}@media(min-width:700px){.atv-cols{grid-template-columns:1fr 1fr}}
.pick h4{margin:14px 0 6px;font-size:.95rem}.pick .chips{flex-wrap:wrap;overflow:visible}.sheet.tall{max-height:88vh;overflow:auto}
.foryou{background:linear-gradient(180deg,#fff3d6,transparent);border-radius:18px;padding:2px 10px 10px;margin-top:8px}
.page h2{font-size:1.1rem;margin-top:22px}
CSS; }

function atv_shell_open($title,$on='',$canon='',$desc=''){
  $desc=$desc?:'Aussie TV: an Australian-made directory of official, free and legal live TV, radio and free movies from around the world. Link-out only, nothing autoplays.';
  $nav=['/'=>['TV','tv'],'/?s=radio'=>['Radio','radio'],'/?s=movies'=>['Free movies','movies'],'/watch/'=>['Where to watch','watch'],'/channels/'=>['Channel numbers','channels'],'/favourites/'=>['★ Favourites','fav'],'/faq/'=>['FAQ','faq'],'/about/'=>['About','about']];
  if(!$canon){ $path=wp_parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH); $canon=home_url($path?:'/'); } $canon=esc_url($canon);
  $h='<!doctype html><html lang="en-AU"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><title>'.esc_html($title).'</title>
<meta name="description" content="'.esc_attr($desc).'">
<link rel="canonical" href="'.$canon.'"><meta property="og:url" content="'.$canon.'"><meta property="og:site_name" content="Aussie TV">
<meta name="theme-color" content="#b5651d"><link rel="manifest" href="/?atv_manifest=1"><link rel="icon" href="/?atv_icon=1"><link rel="apple-touch-icon" href="/?atv_icon=1"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="Aussie TV">
<style>'.atv_css().atv_css2().'</style></head><body><a class="skip-link" href="#main">Skip to content</a><header class="top"><div class="sun"></div><div class="wrap"><div class="brand">'.atv_icon_svg().'<div><h1>Aussie TV</h1><small>Free &amp; legal TV, radio and movies — on the go</small></div></div><nav class="nav">';
  foreach($nav as $u=>$x) $h.='<a href="'.$u.'" data-sec="'.$x[1].'"'.($on===$x[1]?' class="on"':'').'>'.$x[0].'</a>';
  return $h.'</nav></div></header><main id="main" class="wrap">';
}
function atv_shell_close($js=''){
  $u=is_user_logged_in()?'<a href="/account/">Your account</a>':'<a href="/account/">Sign in / sync</a>';
  return '</main><div class="wave"></div><footer><p><a href="/about/">About</a> · <a href="/credits/">Credits &amp; legal</a> · <a href="/privacy/">Privacy</a> · <a href="/terms/">Terms</a> · <a href="/disclaimer/">Disclaimer</a> · <a href="/contact/">Contact</a> · <a href="/alerts/">Alerts</a> · <a href="/cards/">Free Cards</a> · '.$u.'</p><p>Aussie TV links only to official, free and legal sources. We don\'t host or embed video. Names and logos belong to their owners.</p><p>Made in Australia 🦘</p></footer>'.$js.'</body></html>';
}

function atv_breadcrumb_ld($items){
  $l=[]; $i=1; foreach($items as $n=>$u) $l[]=['@type'=>'ListItem','position'=>$i++,'name'=>$n,'item'=>home_url($u)];
  return ['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$l];
}

add_action('template_redirect',function(){
  $pages=['about','privacy','contact','credits','account','alerts'];
  if(is_page($pages)){
    $p=get_queried_object(); $slug=$p->post_name; status_header(200); nocache_headers();
    $body=atv_page_body($slug); $title=get_the_title($p); $canon=home_url('/'.$slug.'/');
    $descs=['contact'=>'Contact Aussie TV to report a broken or wrong link, suggest a channel, or send a rights or removal request. We read every message.'];
    $h=atv_shell_open($title.' · Aussie TV',$slug,$canon,$descs[$slug]??'');
    $ld=atv_breadcrumb_ld(['Home'=>'/',$title=>'/'.$slug.'/']);
    $h=str_replace('</head>','<script type="application/ld+json">'.wp_json_encode($ld,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script></head>',$h);
    echo $h.'<article class="page"><h1>'.esc_html($title).'</h1>'.$body.'</article>'.atv_shell_close(atv_common_js(false)); exit;
  }
  if(!is_front_page()&&!is_home()) return;
  if(!empty($_GET['p'])||!empty($_GET['page_id'])) return;
  $rows=atv_channels(); $data=[]; $cut=time()-14*86400;
  foreach($rows as $r){ $data[]=['id'=>$r['slug'],'s'=>$r['section'],'n'=>$r['name'],'b'=>$r['broadcaster'],'co'=>$r['country'],'cc'=>$r['cc'],'l'=>$r['language'],'c'=>$r['category'],'u'=>$r['live_url'],'p'=>$r['platform'],'bd'=>$r['badge'],'bc'=>$r['badge_color'],'si'=>(int)$r['needs_signin'],'g'=>$r['geo_note'],'sf'=>(int)$r['state_funded'],'fn'=>$r['funding_note'],'d'=>$r['descr'],'cr'=>$r['credit'],'f'=>(int)$r['family'],'y'=>(int)$r['year'],'nw'=>(int)(strtotime($r['added_at'].' UTC')>$cut)]; }
  status_header(200); nocache_headers();
  ob_start(); echo atv_shell_open('Aussie TV: free guide to official Australian TV & radio streams','tv',home_url('/')); $hh=ob_get_clean(); $hh=preg_replace('#<meta name="description" content="[^"]*">#','<meta name="description" content="Free guide to official Australian TV and radio streams (ABC iview, SBS, 7plus, 9Now, 10) plus movies. No paid plan. Not affiliated with the AusTV app."><script type="application/ld+json">'.wp_json_encode(['@context'=>'https://schema.org','@type'=>'WebSite','name'=>'Aussie TV','alternateName'=>'aussietv.app','url'=>home_url('/'),'description'=>'Free, independent guide to official Australian TV and radio streams and public-domain movies. Not affiliated with the AusTV app (austv.io).','isAccessibleForFree'=>true],JSON_UNESCAPED_SLASHES).'</script>',$hh,1); echo $hh;
  echo '<div class="hero2" style="background:#fff;border-radius:16px;padding:14px 16px;margin:0 0 44px;line-height:1.5;font-size:.95rem;box-shadow:0 2px 10px rgba(0,0,0,.06);position:relative;z-index:1"><strong>Aussie TV is a free guide to official streams.</strong> Every link opens the broadcaster\'s own free live stream, radio player or catch-up app: ABC iview, SBS On Demand, 7plus, 9Now, 10 and more, plus public-domain films. No paid plan, no account needed. <a href="/watch/">Where to watch each channel</a> · <a href="/channels/">Channel numbers</a><br><span style="display:block;margin-top:6px;font-size:.8rem;opacity:.75">Aussie TV (aussietv.app) is independent and is not affiliated with the AusTV app (austv.io) or with any broadcaster.</span></div><div class="search"><input id="q" type="search" placeholder="Search channels, stations, films, countries…" aria-label="Search"></div>
<div class="tabs" role="tablist"><button class="tab" role="tab" data-s="tv">📺 TV</button><button class="tab" role="tab" data-s="radio">📻 Radio</button><button class="tab" role="tab" data-s="movies">🎬 Movies</button><button class="tab" role="tab" data-s="later">★</button></div>
<div class="filters"><select id="cc" aria-label="Country"></select><label class="tog"><input type="checkbox" id="fam"> Family mode</label></div>
<div class="chips" id="chips"></div>
<div class="install" id="inst"><span>📲 Add Aussie TV to your Home Screen for one-tap access.</span><button id="instb">Add</button></div>
<div id="foryou"></div><div id="list"></div>
<p class="note">Every card opens the broadcaster\'s own site or app — nothing plays here and nothing autoplays. Some services need a free sign-in or only work in certain countries; that\'s shown on the card. <a href="#" id="editint">Edit your interests</a></p>
<div class="shade" id="shade"></div>
<div class="sheet" id="dw" role="dialog" aria-modal="true"><h3>Heads up: streaming uses data</h3><p>Live TV can use about 1–3 GB per hour on mobile data; radio about 50–100 MB per hour. On Wi-Fi? No worries.</p><div class="btns"><button class="btn s" id="dwc">Cancel</button><button class="btn p" id="dwo">Open stream</button></div><p><label class="tog"><input type="checkbox" id="dwn"> Don\'t show again</label></p></div>
<div class="sheet tall pick" id="ip" role="dialog" aria-modal="true"><h3>G\'day! What do you like?</h3><p>Pick a few and we\'ll put the best matches first. Saved on this device only (sync is optional).</p><h4>Categories</h4><div class="chips" id="ipc"></div><h4>Countries</h4><div class="chips" id="ipcc"></div><h4>Languages</h4><div class="chips" id="ipl"></div><div class="btns"><button class="btn s" id="ipx">Skip</button><button class="btn p" id="ipok">Save</button></div><p class="atv-small"><a href="/account/">Create a free account</a> to sync across devices.</p></div>';
  echo atv_shell_close('<script>window.ATV='.wp_json_encode(['ch'=>$data,'li'=>is_user_logged_in(),'rn'=>wp_create_nonce('wp_rest')]).';</script>'.atv_common_js(true)); exit;
},20);

function atv_common_js($home){
  $vp=esc_js(atv_vapid_pub()); $rn=is_user_logged_in()?wp_create_nonce('wp_rest'):'';
  return '<script>
const VAPID="'.$vp.'",RN="'.$rn.'";
const LS={g(k,d){try{var v=localStorage.getItem(k);if(v!==null)return JSON.parse(v)??d}catch(e){}try{var m=document.cookie.match(new RegExp("(?:^|; )"+k+"=([^;]*)"));if(m)return JSON.parse(decodeURIComponent(m[1]))??d}catch(e){}return d},s(k,v){var j=JSON.stringify(v);try{localStorage.setItem(k,j)}catch(e){}try{if(j.length<3000)document.cookie=k+"="+encodeURIComponent(j)+"; path=/; max-age=31536000; SameSite=Lax"}catch(e){}}};
if("serviceWorker" in navigator) navigator.serviceWorker.register("/?atv_sw=1",{scope:"/"}).catch(()=>{});
function b64u(s){s=s.replace(/-/g,"+").replace(/_/g,"/");s+="===".slice((s.length+3)%4);const r=atob(s);return Uint8Array.from(r,c=>c.charCodeAt(0));}
async function pushOn(st){
  if(!("serviceWorker" in navigator)||!("PushManager" in window)){st("Push isn\'t supported in this browser. On iPhone/iPad, add Aussie TV to your Home Screen first.");return}
  const p=await Notification.requestPermission(); if(p!=="granted"){st("Notifications are blocked for this site in your browser settings.");return}
  const reg=await navigator.serviceWorker.ready; const sub=await reg.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:b64u(VAPID)});
  const r=await fetch("/wp-json/atv/v1/push",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({endpoint:sub.endpoint,prefs:LS.g("atv_prefs",{})})});
  st(r.ok?"Push alerts are on. At most one a day, only for new things matching your interests.":"Couldn\'t save, please try again.");
}
async function pushOff(st){ try{const reg=await navigator.serviceWorker.ready;const sub=await reg.pushManager.getSubscription(); if(sub){await fetch("/wp-json/atv/v1/push",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({endpoint:sub.endpoint,remove:1})});await sub.unsubscribe();} st("Push alerts are off.")}catch(e){st("Push alerts are off.")} }
const po=document.getElementById("atv-push-on"); if(po){const st=t=>document.getElementById("atv-push-st").textContent=t; po.onclick=()=>pushOn(st).catch(e=>st("Couldn\'t turn on alerts: "+e.message)); document.getElementById("atv-push-off").onclick=()=>pushOff(st);}
const df=document.getElementById("atv-digest"); if(df) df.onsubmit=async e=>{e.preventDefault();const f=new FormData(df);const r=await fetch("/wp-json/atv/v1/digest",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({email:f.get("email"),website:f.get("website"),prefs:LS.g("atv_prefs",{})})});const j=await r.json();document.getElementById("atv-digest-st").textContent=j.message||"Please check the address and try again.";};
</script>'.($home?'<script>'.file_get_contents(ATV_DIR.'/app.js').'</script>':'');
}

/* ---------- PWA ---------- */
add_action('init',function(){
  if(isset($_GET['atv_manifest'])){ header('Content-Type: application/manifest+json'); echo wp_json_encode(['name'=>'Aussie TV','short_name'=>'Aussie TV','description'=>'Free & legal live TV, radio and movies — official links only','start_url'=>'/?source=pwa','scope'=>'/','display'=>'standalone','background_color'=>'#fff8e7','theme_color'=>'#b5651d','icons'=>[['src'=>'/?atv_icon=1','sizes'=>'any','type'=>'image/svg+xml','purpose'=>'any maskable']]]); exit; }
  if(isset($_GET['atv_icon'])){ header('Content-Type: image/svg+xml'); header('Cache-Control: public, max-age=604800'); echo atv_icon_svg(); exit; }
  if(isset($_GET['atv_sw'])){ header('Content-Type: application/javascript'); header('Service-Worker-Allowed: /'); header('Cache-Control: no-cache'); echo <<<'JS'
const C='atv-v2';
self.addEventListener('install',e=>{e.waitUntil(caches.open(C).then(c=>c.addAll(['/','/?atv_icon=1'])).catch(()=>{}));self.skipWaiting();});
self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x!==C).map(x=>caches.delete(x)))).then(()=>self.clients.claim()));});
self.addEventListener('fetch',e=>{const r=e.request;if(r.method!=='GET'||new URL(r.url).origin!==location.origin||r.url.includes('/wp-'))return;
 if(r.mode==='navigate'){e.respondWith(fetch(r).then(res=>{const cp=res.clone();caches.open(C).then(c=>c.put(r,cp));return res}).catch(()=>caches.match(r).then(m=>m||caches.match('/'))));}});
self.addEventListener('push',e=>{e.waitUntil(self.registration.pushManager.getSubscription().then(s=>fetch('/wp-json/atv/v1/notice',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({endpoint:s?s.endpoint:''})})).then(r=>r.json()).catch(()=>({title:'Aussie TV',body:'New free channels have been added.',url:'/?new=1'})).then(n=>self.registration.showNotification(n.title,{body:n.body,icon:'/?atv_icon=1',badge:'/?atv_icon=1',data:{url:n.url}})));});
self.addEventListener('notificationclick',e=>{e.notification.close();e.waitUntil(clients.openWindow(e.notification.data&&e.notification.data.url||'/'));});
JS;
  exit; }
});

/* ---------- Admin ---------- */
add_action('admin_menu',function(){ add_management_page('AussieTV directory','AussieTV directory','manage_options','aussietv','atv_admin'); });
function atv_admin(){
  global $wpdb; $t=atv_table();
  if(isset($_POST['atv_save'])&&check_admin_referer('atv_admin')){
    update_option('atv_push_enabled',empty($_POST['push'])?0:1); update_option('atv_email_enabled',empty($_POST['email'])?0:1);
    if(!empty($_POST['check'])) atv_run_linkcheck(false);
    echo '<div class="notice notice-success"><p>Saved.</p></div>';
  }
  $c=atv_counts(); $push=$wpdb->get_var("SELECT COUNT(*) FROM ".atv_table('push')); $subs=$wpdb->get_row("SELECT COUNT(*) n,SUM(confirmed) c FROM ".atv_table('subs'));
  echo '<div class="wrap"><h1>AussieTV directory</h1><p>';
  foreach($c as $s=>$o) echo esc_html("$s: {$o->n} entries / {$o->c} countries")."<br>";
  echo 'Push subscribers: '.(int)$push.' · Digest sign-ups: '.(int)$subs->n.' (confirmed '.(int)$subs->c.')<br>Last link-check batch: '.esc_html(($x=get_option('atv_linkcheck_at'))?wp_date('j M Y H:i',$x):'never').'</p>';
  echo '<form method="post">'.wp_nonce_field('atv_admin','_wpnonce',true,false).'<input type="hidden" name="atv_save" value="1"><p><label><input type="checkbox" name="push" '.checked(get_option('atv_push_enabled'),1,false).'> Send daily push alerts (only when new matching entries exist)</label></p><p><label><input type="checkbox" name="email" '.checked(get_option('atv_email_enabled'),1,false).'> Enable email (confirmations + weekly digest). Requires WP Mail SMTP configured; '.(is_plugin_active_safe('wp-mail-smtp/wp_mail_smtp.php')?'WP Mail SMTP is active.':'<strong>WP Mail SMTP is not active, so nothing will send.</strong>').'</label></p><p><label><input type="checkbox" name="check"> Run a link-check batch now</label></p><p><button class="button button-primary">Save</button></p></form>';
  $w=isset($_GET['fail'])?'WHERE fail_count>0':''; $rows=$wpdb->get_results("SELECT section,name,country,category,live_url,last_status,fail_count,last_checked FROM $t $w ORDER BY section,country,name LIMIT 1000");
  echo '<h2>'.($w?'Failing links':'All entries').'</h2><table class="widefat striped"><tr><th>Section</th><th>Name</th><th>Country</th><th>Category</th><th>Status</th><th>Fails</th><th>Checked</th></tr>';
  foreach($rows as $r) echo '<tr><td>'.esc_html($r->section).'</td><td><a href="'.esc_url($r->live_url).'" target="_blank" rel="noopener">'.esc_html($r->name).'</a></td><td>'.esc_html($r->country).'</td><td>'.esc_html($r->category).'</td><td>'.(int)$r->last_status.'</td><td>'.(int)$r->fail_count.'</td><td>'.esc_html($r->last_checked).'</td></tr>';
  echo '</table><h2>Contact messages</h2><table class="widefat striped"><tr><th>When</th><th>Name</th><th>Email</th><th>Topic</th><th>Message</th></tr>';
  foreach($wpdb->get_results("SELECT * FROM ".atv_table('msgs')." ORDER BY id DESC LIMIT 50") as $m) echo '<tr><td>'.esc_html($m->created).'</td><td>'.esc_html($m->name).'</td><td>'.esc_html($m->email).'</td><td>'.esc_html($m->topic).'</td><td>'.esc_html($m->body).'</td></tr>';
  echo '</table></div>';
}
