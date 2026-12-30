<?php
if(PHP_SAPI!=='cli'||is_file('/data/ready'))exit(1);
define('ABSPATH','/data/www/');
define('WP_INSTALLING',true);
$_SERVER['HTTP_HOST']='127.0.0.1:8080';
$_SERVER['REQUEST_URI']='/';
$_SERVER['DOCUMENT_ROOT']='/data/www';
require '/data/wp-config.php';
require_once ABSPATH.'wp-admin/includes/upgrade.php';
$pw=json_decode(file_get_contents('/data/accounts'));
if(is_blog_installed())exit(2);
wp_install('Raspitajse lokalno','urednik','admin@example.invalid',false,'',$pw[0]);
wp_installing(false);
update_option('timezone_string','Europe/Belgrade');
update_option('template','superio');
update_option('stylesheet','superio-child');
$plugins=['cmb2/init.php','woocommerce/woocommerce.php','wp-job-board-pro/wp-job-board-pro.php','wp-private-message/wp-private-message.php','wp-job-board-pro-wc-paid-listings/wp-job-board-pro-wc-paid-listings.php','raspitajse-communications/raspitajse-communications.php','raspitajse-commerce/raspitajse-commerce.php'];
foreach($plugins as $p) if(!is_file(WP_PLUGIN_DIR.'/'.$p))exit(3);
update_option('active_plugins',$plugins);
