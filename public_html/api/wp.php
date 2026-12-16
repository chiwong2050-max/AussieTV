<?php
// Fall-through: only the feedback REST route is served by the archived WordPress install.
if(!preg_match('#^/wp-json/fb/v1/submit/?(\?.*)?$#',$_SERVER['REQUEST_URI'])){http_response_code(404);exit;}
define('WP_USE_THEMES',false);
chdir(dirname(__DIR__,2).'/private/wp'); require './wp-blog-header.php';
