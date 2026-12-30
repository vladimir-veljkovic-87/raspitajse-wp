<?php
$path=rawurldecode(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)??'');
if (str_contains($path,'..') || str_contains($path,'\\') || preg_match('~(?:/\\.|wp-cron|xmlrpc|wp-config|/uploads/.*\\.php|/wp-content/.*\\.php|/wp-includes/.*\\.php)~i',$path)) {
    http_response_code(403); exit;
}
if (is_file('/data/www'.$path) || is_dir('/data/www'.$path)) return false;
require '/data/www/index.php';
