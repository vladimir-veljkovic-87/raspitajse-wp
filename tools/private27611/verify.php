<?php
// Synthetic installation verification, outside the web tree, after DDL revocation.
if(PHP_SAPI!=='cli' || !in_array(__DIR__,['/d','/home/u601262303/deploy-tools/27611/runtime'],true)) exit(1);
$priv=__DIR__==='/d'?'/private':__DIR__;
if(getcwd()!==($priv==='/private'?'/www':'/home/u601262303/domains/raspitajse.com/public_html/public_html_stage')) exit(2);
if($priv!=='/private' && (PHP_VERSION_ID<80200 || PHP_VERSION_ID>=80300 || time()>=1798906920
    || hash_file('sha256','.htaccess')!=='de624218611dfa0133e4c6b100f4bab351a06d599d295caff168780508cbad18')) exit(3);
foreach(['advanced-cache.php','object-cache.php','sunrise.php','db.php'] as $drop)
    if(file_exists('wp-content/'.$drop)||is_link('wp-content/'.$drop)) exit(4);
foreach(['mail','curl_exec','stream_socket_client','fsockopen','socket_connect','exec','proc_open'] as $fn)
    if(function_exists($fn)) exit(5);
if(ini_get('allow_url_fopen') || ini_get('sendmail_path')!=='/bin/false') exit(6);
$cfg=json_decode(file_get_contents($priv.'/runtime.json'),true,512,JSON_THROW_ON_ERROR);
if($priv!=='/private' && (hash('sha256',$cfg['DB_NAME'])!=='8c24cb2f59198d38b0de015cbe05ea7737be668af4278834162fc0a74294e7cc' || $cfg['DB_HOST']!=='localhost' || $cfg['DB_USER']!==$cfg['DB_NAME'])) exit(7);
$cfg+=json_decode(file_get_contents($priv.'/pages.json'),true,512,JSON_THROW_ON_ERROR);
foreach($cfg as $key=>$value) define($key,$value);
unset($cfg);
$table_prefix='demo_';
define('ABSPATH',getcwd().'/');
$_SERVER['HTTP_HOST']='stage.raspitajse.com';
$_SERVER['HTTPS']='on';
$_SERVER['SERVER_PORT']='443';
$_SERVER['REQUEST_URI']='/';
$_SERVER['SCRIPT_NAME']='/index.php';
foreach(['pre_wp_mail','pre_schedule_event','pre_schedule_single_event','pre_reschedule_event','flush_rewrite_rules_hard'] as $hook)
    $GLOBALS['wp_filter'][$hook][PHP_INT_MAX][]=['function'=>static fn()=>false,'accepted_args'=>0];
$GLOBALS['wp_filter']['pre_http_request'][PHP_INT_MAX][]=['function'=>static fn()=>new WP_Error('offline'),'accepted_args'=>0];
$GLOBALS['wp_filter']['upload_dir'][PHP_INT_MAX][]=['function'=>static function($u) use ($priv) {
    $u['basedir']=$priv.'/docs'; $u['path']=$u['basedir'].$u['subdir']; return $u;
},'accepted_args'=>1];
require ABSPATH.'wp-settings.php';
$admin=get_user_by('login','operator');
if(wp_get_environment_type()!=='staging' || !function_exists('rs_private_denied') || wp_using_ext_object_cache()
   || !user_can($admin,'manage_options') || !wp_check_password(file_get_contents($priv.'/login'),$admin->user_pass,$admin->ID)
   || (int)wp_count_posts('job_listing')->publish!==50 || _get_cron_array()
   || (int)get_option('page_on_front')!==RS_PREVIEW_HOME_ID || get_post_status(RS_PREVIEW_JOBS_ID)!=='publish'
   || !in_array(WP_PLUGIN_DIR.'/raspitajse-home/raspitajse-home.php',get_included_files(),true)
   || !in_array(WP_PLUGIN_DIR.'/raspitajse-job-search/raspitajse-job-search.php',get_included_files(),true)) exit(8);
echo "STAGING_MODULES_ADMIN_HASH_50_OK\n";
