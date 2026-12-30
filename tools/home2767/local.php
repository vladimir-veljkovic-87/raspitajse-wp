<?php
if (PHP_SAPI !== 'cli' || glob('/sys/class/net/*') !== ['/sys/class/net/lo']
    || !is_file('/data/ready')) exit(2);
$_SERVER['REQUEST_URI']='/';
$_SERVER['HTTP_HOST']='127.0.0.1:8080';
$_SERVER['DOCUMENT_ROOT']='/data/www';
require '/data/www/wp-load.php';
require_once ABSPATH.'wp-admin/includes/plugin.php';
if (wp_get_environment_type() !== 'local' || home_url('/') !== 'http://127.0.0.1:8080/') exit(3);
$plugin = 'raspitajse-home/raspitajse-home.php';
$front = (int)get_option('page_on_front');
if (!$front || get_option('show_on_front') !== 'page' || get_post_status($front)!=='publish') exit(4);
$mode = $argv[1] ?? '';
if ($mode === 'enable') {
    if (!function_exists('Raspitajse\Search\localPage') || !\Raspitajse\Search\localPage()) exit(5);
    if (!is_plugin_active($plugin) && is_wp_error(activate_plugin($plugin))) exit(6);
} elseif ($mode === 'disable') {
    deactivate_plugins($plugin);
} else exit(7);
echo "Front $front preserved\n";
