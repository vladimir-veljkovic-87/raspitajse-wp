<?php
// Closed unless both the directory challenge and private release match.
ini_set('display_errors','0');
$priv='/home/u601262303/deploy-tools/27611/runtime';
function rs27611_stop() {
    http_response_code(403);
    header('Cache-Control: private, no-store');
    exit;
}
if (__DIR__!=='/home/u601262303/domains/raspitajse.com/public_html/public_html_stage'
    || PHP_SAPI==='cli' || PHP_VERSION_ID<80200 || PHP_VERSION_ID>=80300
    || ($_SERVER['HTTPS']??'')!=='on' || ($_SERVER['HTTP_HOST']??'')!=='stage.raspitajse.com'
    || ($_SERVER['REMOTE_USER']??'')!=='preview' || ($_SERVER['PHP_AUTH_USER']??'')!=='preview'
    || ini_get('session.auto_start') || ini_get('auto_prepend_file') || ini_get('auto_append_file')
    || realpath($priv)!==$priv) rs27611_stop();
$access=$priv.'/@SLOT@';
ini_set('error_log',$access.'/errors');
ini_set('session.save_path',$priv.'/sessions');
if (ini_get('error_log')!==$access.'/errors' || ini_get('session.save_path')!==$priv.'/sessions'
    || !is_file($access.'/enabled')
    || !hash_equals('@PIN@',hash('sha256',$_SERVER['PHP_AUTH_PW']??''))
    || !hash_equals('@RULES@',hash_file('sha256',__DIR__.'/.htaccess')?:'')) rs27611_stop();
unset($_SERVER['HTTP_AUTHORIZATION'],$_SERVER['PHP_AUTH_PW'],$_SERVER['PHP_AUTH_USER'],$_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
$path=explode('?',$_SERVER['REQUEST_URI']??'',2)[0];
if (!in_array($path,['/','/index.php','/wp-login.php','/wp-admin/','/wp-admin/index.php','/wp-admin/admin-ajax.php',
    '/wp-admin/load-styles.php','/wp-admin/load-scripts.php'],true)
    || !in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD','POST'],true)
    || ($_SERVER['REQUEST_METHOD']==='POST' && !in_array($path,['/wp-login.php','/wp-admin/admin-ajax.php'],true))
    || !empty($_FILES) || isset($_GET['rest_route']) || (int)($_SERVER['CONTENT_LENGTH']??0)>65536) rs27611_stop();
if ($path==='/wp-login.php' && !in_array($_REQUEST['action']??'login',['login','logout'],true)) rs27611_stop();
foreach(['advanced-cache.php','object-cache.php','sunrise.php','db.php','maintenance.php'] as $drop) {
    $file=__DIR__.'/wp-content/'.$drop;
    if(file_exists($file)||is_link($file)) rs27611_stop();
}
foreach (['runtime.json'=>'@CFG@','pages.json'=>'@PAGES@'] as $file=>$pin) {
    if(!hash_equals($pin,hash_file('sha256',$priv.'/'.$file)?:'')) rs27611_stop();
}
if(!hash_equals('@MU@',hash_file('sha256',__DIR__.'/wp-content/mu-plugins/guard.php')?:'')) rs27611_stop();
$cfg=json_decode(file_get_contents($priv.'/runtime.json'),true,512,JSON_THROW_ON_ERROR);
$cfg+=json_decode(file_get_contents($priv.'/pages.json'),true,512,JSON_THROW_ON_ERROR);
if(hash('sha256',$cfg['DB_NAME'])!=='8c24cb2f59198d38b0de015cbe05ea7737be668af4278834162fc0a74294e7cc'
    || $cfg['DB_HOST']!=='localhost' || $cfg['DB_USER']!==$cfg['DB_NAME']
    || $cfg['WP_ENVIRONMENT_TYPE']!=='staging' || $cfg['WP_CACHE']!==false
    || !$cfg['DISABLE_WP_CRON'] || !$cfg['WP_HTTP_BLOCK_EXTERNAL'] || !$cfg['DISALLOW_FILE_MODS']
    || !$cfg['AUTOMATIC_UPDATER_DISABLED'] || $cfg['WP_HOME']!=='https://stage.raspitajse.com'
    || $cfg['WP_SITEURL']!==$cfg['WP_HOME']) rs27611_stop();
foreach($cfg as $key=>$value) define($key,$value);
unset($cfg,$value,$key);
define('CONCATENATE_SCRIPTS',false);
define('DONOTCACHEPAGE',true);
define('DONOTCACHEOBJECT',true);
$table_prefix='demo_';
if(!defined('ABSPATH')) define('ABSPATH',__DIR__.'/');
foreach(['pre_wp_mail','pre_schedule_event','pre_schedule_single_event','pre_reschedule_event','flush_rewrite_rules_hard',
    'wp_is_application_passwords_available','action_scheduler_allow_async_request_runner'] as $hook)
    $GLOBALS['wp_filter'][$hook][PHP_INT_MAX][]=['function'=>static fn()=>false,'accepted_args'=>0];
$GLOBALS['wp_filter']['pre_http_request'][PHP_INT_MAX][]=['function'=>static fn()=>new WP_Error('offline'),'accepted_args'=>0];
$GLOBALS['wp_filter']['upload_dir'][PHP_INT_MAX][]=['function'=>static function($u) use ($priv) {
    $u['basedir']=$priv.'/docs'; $u['path']=$u['basedir'].$u['subdir']; return $u;
},'accepted_args'=>1];
require ABSPATH.'wp-settings.php';
