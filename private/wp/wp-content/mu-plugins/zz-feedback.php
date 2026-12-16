<?php
/* Plugin Name: Site Feedback (zz-feedback) – visitor problem reports & suggestions. No emails. */
if (!defined('ABSPATH')) exit;
define('FB_VER','1.0');
function fb_table(){ global $wpdb; return $wpdb->base_prefix.'site_feedback'; }
function fb_install(){
  global $wpdb; if (get_site_option('fb_db_ver')===FB_VER) return;
  require_once ABSPATH.'wp-admin/includes/upgrade.php';
  dbDelta("CREATE TABLE ".fb_table()." (
 id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
 blog_id bigint(20) unsigned NOT NULL DEFAULT 1,
 created datetime NOT NULL,
 type varchar(20) NOT NULL,
 message text NOT NULL,
 email varchar(190) NOT NULL DEFAULT '',
 url varchar(500) NOT NULL DEFAULT '',
 lang varchar(10) NOT NULL DEFAULT '',
 ip_hash char(64) NOT NULL DEFAULT '',
 status varchar(10) NOT NULL DEFAULT 'new',
 updated datetime NULL,
 PRIMARY KEY  (id),
 KEY status (status),
 KEY ip_created (ip_hash,created)
) ".$wpdb->get_charset_collate().";");
  update_site_option('fb_db_ver',FB_VER);
}
add_action('init','fb_install',1);
function fb_lang(){
  $u=$_SERVER['REQUEST_URI']??'';
  if (function_exists('pll_current_language')){ $l=pll_current_language('slug'); if($l) return substr($l,0,2); }
  if (preg_match('#^/(es|zh|cn)(/|$)#',$u,$m)) return $m[1]==='cn'?'zh':$m[1];
  return substr(determine_locale(),0,2);
}
function fb_t($k,$l=null){
  $l=$l?:fb_lang();
  static $S=[
   'zh'=>['Feedback'=>'意见反馈','Report a problem or suggestion'=>'报告问题或提出建议','Type'=>'类型','Problem'=>'问题','Suggestion'=>'建议','Wrong info'=>'信息有误','Other'=>'其他','Message'=>'内容','Your email (optional, only if you want a reply)'=>'您的邮箱（可选，仅在需要回复时填写）','Send'=>'发送','Cancel'=>'取消','Thank you! Your feedback was received.'=>'谢谢！我们已收到您的反馈。','Sorry, please try again later.'=>'抱歉，请稍后再试。','Please write a message.'=>'请填写内容。','Please don\'t include private details like passwords or card numbers.'=>'请勿填写密码、银行卡号等私人信息。'],
   'es'=>['Feedback'=>'Comentarios','Report a problem or suggestion'=>'Informar un problema o sugerencia','Type'=>'Tipo','Problem'=>'Problema','Suggestion'=>'Sugerencia','Wrong info'=>'Información incorrecta','Other'=>'Otro','Message'=>'Mensaje','Your email (optional, only if you want a reply)'=>'Tu correo (opcional, solo si quieres respuesta)','Send'=>'Enviar','Cancel'=>'Cancelar','Thank you! Your feedback was received.'=>'¡Gracias! Recibimos tus comentarios.','Sorry, please try again later.'=>'Lo sentimos, inténtalo más tarde.','Please write a message.'=>'Escribe un mensaje.','Please don\'t include private details like passwords or card numbers.'=>'No incluyas datos privados como contraseñas o números de tarjeta.'],
  ];
  return $S[$l][$k] ?? $k;
}
function fb_coming_soon(){ return file_exists(WPMU_PLUGIN_DIR.'/zz-coming-soon.php') || get_option('fb_private'); }
function fb_visible(){ if (is_admin()) return false; return !fb_coming_soon() || current_user_can('manage_options'); }
function fb_ts_keys(){ $k=get_option('cfturnstile_key'); $s=get_option('cfturnstile_secret'); return ($k&&$s)?[$k,$s]:null; }
function fb_iphash(){ return hash('sha256', wp_salt('auth').'|'.($_SERVER['HTTP_CF_CONNECTING_IP']??$_SERVER['REMOTE_ADDR']??'')); }
function fb_token_ok($r){
  $t=(string)$r->get_header('x_fb_token'); $h=(string)get_site_option('fb_token_hash');
  return $t!=='' && $h!=='' && hash_equals($h, hash('sha256',$t));
}

add_action('wp_footer', function(){
  if (!fb_visible()) return;
  $ts=fb_ts_keys(); $T='fb_t';
  $types=['problem'=>'Problem','suggestion'=>'Suggestion','wrong_info'=>'Wrong info','other'=>'Other'];
  ?>
<style>
#fb-btn{position:fixed;left:12px;bottom:12px;z-index:9990;background:#1f3b57;color:#fff;border:0;border-radius:20px;padding:8px 14px;font:600 13px/1.2 system-ui,sans-serif;box-shadow:0 2px 8px rgba(0,0,0,.25);cursor:pointer;opacity:.9}
#fb-btn:hover{opacity:1}
#fb-foot{text-align:center;font:13px system-ui,sans-serif;padding:8px 0 56px}
#fb-foot a{color:inherit;text-decoration:underline;cursor:pointer}
#fb-dlg{border:0;border-radius:12px;padding:0;width:min(440px,94vw);max-height:90vh;box-shadow:0 10px 40px rgba(0,0,0,.35)}
#fb-dlg::backdrop{background:rgba(0,0,0,.45)}
#fb-dlg form{padding:18px;font:15px/1.4 system-ui,sans-serif;color:#222;display:grid;gap:10px}
#fb-dlg h2{margin:0;font-size:18px}
#fb-dlg select,#fb-dlg textarea,#fb-dlg input[type=email]{width:100%;box-sizing:border-box;padding:9px;border:1px solid #bbb;border-radius:8px;font:inherit}
#fb-dlg textarea{min-height:110px}
#fb-dlg .fb-hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
#fb-dlg .fb-row{display:flex;gap:8px;justify-content:flex-end}
#fb-dlg button{padding:9px 16px;border-radius:8px;border:1px solid #1f3b57;font:600 14px system-ui;cursor:pointer}
#fb-dlg .fb-send{background:#1f3b57;color:#fff}
#fb-dlg .fb-cancel{background:#fff;color:#1f3b57}
#fb-dlg small{color:#666}
#fb-msg{font-weight:600}
@media print{#fb-btn,#fb-foot{display:none}}
</style>
<div id="fb-foot"><a role="button" tabindex="0" data-fb-open><?php echo esc_html($T('Report a problem or suggestion')); ?></a></div>
<button id="fb-btn" type="button" data-fb-open aria-haspopup="dialog">💬 <?php echo esc_html($T('Feedback')); ?></button>
<dialog id="fb-dlg" aria-labelledby="fb-h"><form id="fb-form" novalidate>
<h2 id="fb-h"><?php echo esc_html($T('Report a problem or suggestion')); ?></h2>
<label><?php echo esc_html($T('Type')); ?><select name="type"><?php foreach($types as $k=>$v) echo '<option value="'.esc_attr($k).'">'.esc_html($T($v)).'</option>'; ?></select></label>
<label><?php echo esc_html($T('Message')); ?><textarea name="message" maxlength="3000" required></textarea></label>
<small><?php echo esc_html($T('Please don\'t include private details like passwords or card numbers.')); ?></small>
<label><?php echo esc_html($T('Your email (optional, only if you want a reply)')); ?><input type="email" name="email" maxlength="190" autocomplete="email"></label>
<div class="fb-hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
<input type="hidden" name="url"><input type="hidden" name="lang" value="<?php echo esc_attr(fb_lang()); ?>">
<?php if ($ts): ?><div class="cf-turnstile" data-sitekey="<?php echo esc_attr($ts[0]); ?>" data-size="flexible"></div><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script><?php endif; ?>
<div id="fb-msg" role="status" aria-live="polite"></div>
<div class="fb-row"><button type="button" class="fb-cancel"><?php echo esc_html($T('Cancel')); ?></button><button type="submit" class="fb-send"><?php echo esc_html($T('Send')); ?></button></div>
</form></dialog>
<script>
(function(){var d=document.getElementById('fb-dlg'),f=document.getElementById('fb-form'),m=document.getElementById('fb-msg'),t0=0;
var api=<?php echo wp_json_encode(esc_url_raw(rest_url('fb/v1/submit'))); ?>,nonce=<?php echo wp_json_encode(is_user_logged_in()?wp_create_nonce('wp_rest'):''); ?>;
var L=<?php echo wp_json_encode(['ok'=>$T('Thank you! Your feedback was received.'),'err'=>$T('Sorry, please try again later.'),'empty'=>$T('Please write a message.')]); ?>;
function open(){m.textContent='';f.url.value=location.href;t0=Date.now();if(d.showModal)d.showModal();else d.setAttribute('open','');}
document.querySelectorAll('[data-fb-open]').forEach(function(b){b.addEventListener('click',open);b.addEventListener('keydown',function(e){if(e.key==='Enter')open();});});
f.querySelector('.fb-cancel').onclick=function(){d.close();};
f.onsubmit=function(e){e.preventDefault();if(!f.message.value.trim()){m.textContent=L.empty;return;}
var fd=new FormData(f);fd.append('elapsed',Date.now()-t0);var h={};if(nonce)h['X-WP-Nonce']=nonce;
f.querySelector('.fb-send').disabled=true;
fetch(api,{method:'POST',body:fd,headers:h,credentials:'same-origin'}).then(function(r){return r.json().then(function(j){return [r.ok,j];});}).then(function(x){
 if(x[0]){m.textContent=L.ok;f.reset();setTimeout(function(){d.close();},1800);}else{m.textContent=(x[1]&&x[1].message)||L.err;}
}).catch(function(){m.textContent=L.err;}).finally(function(){f.querySelector('.fb-send').disabled=false;if(window.turnstile)try{turnstile.reset();}catch(e){}});};
})();
</script>
<?php
}, 99);

add_action('rest_api_init', function(){
  register_rest_route('fb/v1','/submit',['methods'=>'POST','permission_callback'=>'__return_true','callback'=>function($r){
    $is_tok=fb_token_ok($r);
    if (fb_coming_soon() && !current_user_can('manage_options') && !$is_tok) return new WP_Error('fb_closed','Not available yet.',['status'=>403]);
    if (trim((string)$r['website'])!=='') return ['ok'=>true]; // honeypot: silently drop
    // Too-fast is no longer silently dropped: real messages are saved. Honeypot still drops above.
    $l=in_array($r['lang'],['zh','es'],true)?$r['lang']:'en';
    $msg=trim(wp_strip_all_tags((string)$r['message']));
    if ($msg===''||mb_strlen($msg)<3) return new WP_Error('fb_empty',fb_t('Please write a message.',$l),['status'=>400]);
    $msg=mb_substr($msg,0,3000);
    $type=in_array($r['type'],['problem','suggestion','wrong_info','other'],true)?$r['type']:'other';
    $email=sanitize_email((string)$r['email']); if(!is_email($email)) $email='';
    $url=esc_url_raw(mb_substr((string)$r['url'],0,500));
    $home=wp_parse_url(home_url(),PHP_URL_HOST); if($url && wp_parse_url($url,PHP_URL_HOST)!==$home) $url='';
    global $wpdb; $ip=fb_iphash();
    if (!$is_tok){
      $n=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM ".fb_table()." WHERE ip_hash=%s AND created>%s",$ip,gmdate('Y-m-d H:i:s',time()-3600)));
      if ($n>=5) return new WP_Error('fb_rate',fb_t('Sorry, please try again later.',$l),['status'=>429]);
      if (($ts=fb_ts_keys())){
        $v=wp_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify',['timeout'=>8,'body'=>['secret'=>$ts[1],'response'=>(string)$r['cf-turnstile-response']]]);
        $j=json_decode(wp_remote_retrieve_body($v),true);
        if (empty($j['success'])) return new WP_Error('fb_ts',fb_t('Sorry, please try again later.',$l),['status'=>400]);
      }
    }
    $wpdb->insert(fb_table(),['blog_id'=>get_current_blog_id(),'created'=>gmdate('Y-m-d H:i:s'),'type'=>$type,'message'=>$msg,'email'=>$email,'url'=>$url,'lang'=>$l,'ip_hash'=>$ip,'status'=>'new']);
    return ['ok'=>true,'id'=>(int)$wpdb->insert_id];
  }]);
  register_rest_route('fb/v1','/list',['methods'=>'GET','permission_callback'=>'fb_token_ok','callback'=>function($r){
    global $wpdb; $st=(string)$r['status']; $where='1=1'; $a=[];
    if ($st && $st!=='all'){ $where='status=%s'; $a[]=$st; }
    $lim=min(500,max(1,(int)($r['limit']?:200)));
    $sql="SELECT id,blog_id,created,type,message,email,url,lang,status,updated FROM ".fb_table()." WHERE $where ORDER BY id DESC LIMIT $lim";
    $rows=$a?$wpdb->get_results($wpdb->prepare($sql,$a),ARRAY_A):$wpdb->get_results($sql,ARRAY_A);
    $c=$wpdb->get_results("SELECT status,COUNT(*) n FROM ".fb_table()." GROUP BY status",OBJECT_K);
    return ['site'=>wp_parse_url(network_home_url(),PHP_URL_HOST),'counts'=>array_map(function($x){return (int)$x->n;},$c),'entries'=>$rows];
  }]);
  register_rest_route('fb/v1','/status',['methods'=>'POST','permission_callback'=>'fb_token_ok','callback'=>function($r){
    global $wpdb; $id=(int)$r['id']; $s=(string)$r['status'];
    if ($s==='delete'){ return ['deleted'=>(int)$wpdb->delete(fb_table(),['id'=>$id])]; }
    if (!in_array($s,['new','seen','fixed','declined'],true)) return new WP_Error('fb_bad','bad status',['status'=>400]);
    return ['updated'=>(int)$wpdb->update(fb_table(),['status'=>$s,'updated'=>gmdate('Y-m-d H:i:s')],['id'=>$id])];
  }]);
});

function fb_admin_page(){
  if (!current_user_can('manage_options')) return;
  global $wpdb; $tb=fb_table();
  if (!empty($_POST['fb_id']) && check_admin_referer('fb_status')){
    $s=sanitize_key($_POST['fb_status']);
    if (in_array($s,['new','seen','fixed','declined'],true)) $wpdb->update($tb,['status'=>$s,'updated'=>gmdate('Y-m-d H:i:s')],['id'=>(int)$_POST['fb_id']]);
  }
  $f=sanitize_key($_GET['st']??'');
  $where=is_network_admin()?'1=1':$wpdb->prepare('blog_id=%d',get_current_blog_id());
  if ($f) $where.=$wpdb->prepare(' AND status=%s',$f);
  $rows=$wpdb->get_results("SELECT * FROM $tb WHERE $where ORDER BY id DESC LIMIT 300");
  echo '<div class="wrap"><h1>Visitor feedback</h1><p>Filter: ';
  foreach([''=>'All','new'=>'New','seen'=>'Seen','fixed'=>'Fixed','declined'=>'Declined'] as $k=>$v) echo '<a href="'.esc_url(add_query_arg('st',$k)).'">'.esc_html($v).'</a> | ';
  echo '</p><table class="widefat striped"><thead><tr><th>#</th><th>Date (UTC)</th><th>Type</th><th>Message</th><th>Email</th><th>Page</th><th>Status</th></tr></thead><tbody>';
  if (!$rows) echo '<tr><td colspan="7">No feedback yet.</td></tr>';
  foreach($rows as $x){
    echo '<tr><td>'.(int)$x->id.(is_multisite()?' <small>(blog '.(int)$x->blog_id.')</small>':'').'</td><td>'.esc_html($x->created).'</td><td>'.esc_html($x->type).'</td><td style="max-width:420px;white-space:pre-wrap">'.esc_html($x->message).'</td><td>'.esc_html($x->email).'</td><td>'.($x->url?'<a href="'.esc_url($x->url).'" target="_blank">open</a>':'').'</td><td><form method="post">';
    wp_nonce_field('fb_status');
    echo '<input type="hidden" name="fb_id" value="'.(int)$x->id.'"><select name="fb_status" onchange="this.form.submit()">';
    foreach(['new','seen','fixed','declined'] as $s) echo '<option'.selected($x->status,$s,false).'>'.$s.'</option>';
    echo '</select></form></td></tr>';
  }
  echo '</tbody></table></div>';
}
add_action('admin_menu', function(){
  global $wpdb; $n=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM ".fb_table()." WHERE status='new' AND blog_id=%d",get_current_blog_id()));
  add_menu_page('Visitor feedback','Feedback'.($n?' <span class="awaiting-mod">'.$n.'</span>':''),'manage_options','fb-feedback','fb_admin_page','dashicons-format-chat',80);
});
add_action('network_admin_menu', function(){ add_menu_page('Visitor feedback','Feedback','manage_network_options','fb-feedback','fb_admin_page','dashicons-format-chat',80); });
