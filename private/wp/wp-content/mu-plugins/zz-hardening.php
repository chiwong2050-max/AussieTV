<?php
/* Plugin Name: AussieTV Hardening */
if (!defined('ABSPATH')) exit;
if (!defined('DISALLOW_FILE_EDIT')) define('DISALLOW_FILE_EDIT', true);
add_filter('xmlrpc_enabled', '__return_false');
add_filter('wp_headers', function($h){ unset($h['X-Pingback']); return $h; });
remove_action('wp_head', 'wp_generator'); add_filter('the_generator', '__return_empty_string');
remove_action('wp_head','rsd_link'); remove_action('wp_head','wlwmanifest_link');
add_action('init', function(){ if (!is_admin() && isset($_GET['author'])) { wp_safe_redirect(home_url('/'), 301); exit; } });
add_filter('rest_endpoints', function($e){ if (!is_user_logged_in()) { unset($e['/wp/v2/users'], $e['/wp/v2/users/(?P<id>[\d]+)']); } return $e; });
add_filter('login_errors', function(){ return 'Login failed.'; });
add_action('send_headers', function(){
  header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: SAMEORIGIN');
  header('Referrer-Policy: strict-origin-when-cross-origin'); header('Permissions-Policy: camera=(), microphone=(), geolocation=(self)');
});
