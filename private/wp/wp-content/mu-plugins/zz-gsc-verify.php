<?php
// Google Search Console verification (homepage). Uses output buffer because the homepage is custom-rendered without wp_head.
if (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) === '/' && !is_admin()) {
  ob_start(function ($h) {
    if (stripos($h, 'google-site-verification') !== false) return $h;
    return preg_replace('/<head[^>]*>/i', '$0<meta name="google-site-verification" content="4BeRPWPRJS1g-b-Qahqa3-UGLgXT7NTCH6W0B0aK6Pw" />', $h, 1);
  });
}
