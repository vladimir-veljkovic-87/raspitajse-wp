<?php
// Installer template. Resolve ephemeral configuration outside the web tree.
$cfg=json_decode(file_get_contents('/private/runtime'),true,512,JSON_THROW_ON_ERROR);
foreach ($cfg as $name=>$value) define($name,$value);
unset($cfg);
$table_prefix='demo_';
if (PHP_SAPI==='cli-server') {
    $_SERVER['HTTPS']='on';
    $_SERVER['SERVER_PORT']='443';
}
if (!defined('ABSPATH')) define('ABSPATH',__DIR__.'/');
require_once ABSPATH.'wp-settings.php';
