<?php
/* Plugin Name: AW Open Graph URL and site name – ensures every public page has og:url (matching its canonical) and og:site_name. Remove this file to undo. */
if (!defined('ABSPATH')) exit;
add_action('template_redirect', function () {
  if (is_admin() || wp_doing_ajax() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST)) return;
  $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
  $fallback = esc_url(home_url($path ?: '/'));
  ob_start(function ($html) use ($fallback) {
    if (stripos($html, '<html') === false || stripos($html, '</head>') === false) return $html;
    $canon = '';
    if (preg_match('#<link\b[^>]*\brel=["\']canonical["\'][^>]*>#i', $html, $m) && preg_match('#\bhref=["\']([^"\']*)["\']#i', $m[0], $hm)) $canon = html_entity_decode($hm[1], ENT_QUOTES, 'UTF-8');
    if ($canon === '') $canon = $fallback;
    $c = esc_attr($canon);
    if (preg_match('#<meta\b[^>]*\bproperty=["\']og:url["\'][^>]*>#i', $html)) {
      $html = preg_replace_callback('#<meta\b[^>]*\bproperty=["\']og:url["\'][^>]*>#i', function ($m) use ($c) {
        return preg_replace_callback('#\bcontent=(["\'])[^"\']*\1#i', function () use ($c) { return 'content="'.$c.'"'; }, $m[0], 1);
      }, $html, 1);
    }
    $add = '';
    if (!preg_match('#<meta\b[^>]*\bproperty=["\']og:url["\']#i', $html)) $add .= '<meta property="og:url" content="'.$c.'">';
    if (!preg_match('#<meta\b[^>]*\bproperty=["\']og:site_name["\']#i', $html)) $add .= '<meta property="og:site_name" content="Aussie TV">';
    if ($add !== '') $html = preg_replace_callback('#</head>#i', function () use ($add) { return $add.'</head>'; }, $html, 1);
    return $html;
  });
}, 0);
