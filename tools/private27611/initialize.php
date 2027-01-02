<?php
// Private CLI only. The web-facing closed configuration stays untouched.
function ensure27611($ok, $code) {
    if (!$ok) { fwrite(STDOUT,"STOP $code\n"); exit($code); }
}
ensure27611(PHP_SAPI === 'cli' && PHP_MAJOR_VERSION===8 && (PHP_MINOR_VERSION===2 || (__DIR__==='/d' && PHP_MINOR_VERSION===3)), 10);
$lab=__DIR__==='/d' && glob('/sys/class/net/*')===['/sys/class/net/lo'];
$base='/home/u601262303/deploy-tools/27611/runtime';
ensure27611($lab || (__DIR__===$base && realpath($base)===$base && time()<1798906920),11);
$root=$lab?'/www':'/home/u601262303/domains/raspitajse.com/public_html/public_html_stage';
$priv=$lab?'/private':$base;
ensure27611(getcwd()===$root && realpath($root)===$root,12);
ensure27611(file_get_contents($root.'/wp-config.php')==="<?php\nhttp_response_code(403);\nexit;\n",13);
if (!$lab) {
    ensure27611(hash_file('sha256',$root.'/.htaccess')==='de624218611dfa0133e4c6b100f4bab351a06d599d295caff168780508cbad18',14);
}
foreach (['advanced-cache.php','db.php','object-cache.php','sunrise.php','maintenance.php'] as $p) {
    ensure27611(!file_exists("wp-content/$p") && !is_link("wp-content/$p"),15);
}
ensure27611(!ini_get('allow_url_fopen') && !ini_get('auto_prepend_file') && !ini_get('auto_append_file')
    && !ini_get('session.auto_start') && ini_get('sendmail_path')==='/bin/false',16);
foreach (['mail','fsockopen','pfsockopen','stream_socket_client','curl_exec','curl_multi_exec','socket_connect',
    'socket_sendto','stream_socket_sendto','exec','system','passthru','shell_exec','proc_open','popen'] as $fn)
    ensure27611(!function_exists($fn),17);
umask(0077);
function save27611($name,$data) {
    $f=fopen($name,'xb');
    ensure27611($f && fwrite($f,$data)===strlen($data) && fflush($f) && fsync($f),18);
    fclose($f);
}
$payload=json_decode(stream_get_contents(STDIN),true,8,JSON_THROW_ON_ERROR);
ensure27611(is_string($payload['password']) && strlen($payload['password'])>=8,19);
$db=$payload['database'];
ensure27611($lab ? $db==='synthetic' : hash('sha256',$db)==='8c24cb2f59198d38b0de015cbe05ea7737be668af4278834162fc0a74294e7cc',20);
$origin='https://stage.raspitajse.com';
$cfg=['WP_ENVIRONMENT_TYPE'=>'staging','RS_PRIVATE_PREVIEW'=>true,'WP_HOME'=>$origin,'WP_SITEURL'=>$origin,
 'DISALLOW_FILE_MODS'=>true,'DISALLOW_FILE_EDIT'=>true,'DISABLE_WP_CRON'=>true,'AUTOMATIC_UPDATER_DISABLED'=>true,
 'WP_AUTO_UPDATE_CORE'=>false,'WP_HTTP_BLOCK_EXTERNAL'=>true,'WP_CACHE'=>false,'FORCE_SSL_ADMIN'=>true,
 'DISALLOW_UNFILTERED_HTML'=>true,'DB_NAME'=>$db,'DB_USER'=>$db,'DB_PASSWORD'=>$payload['password'],
 'DB_HOST'=>$lab?'localhost:/sql/mysql.sock':'localhost','DB_CHARSET'=>'utf8mb4','WP_TEMP_DIR'=>$priv.'/docs'];
unset($payload);
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$conn=new mysqli('localhost',$db,$cfg['DB_PASSWORD'],$db,0,$lab?'/sql/mysql.sock':null);
$row=$conn->query("SELECT DATABASE(),SUBSTRING_INDEX(CURRENT_USER(),'@',1),(SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE())")->fetch_row();
ensure27611($row[0]===$db && $row[1]===$db && intval($row[2])===0,21);
$conn->close();
foreach(['AUTH','SECURE_AUTH','LOGGED_IN','NONCE'] as $prefix)
    foreach(['KEY','SALT'] as $suffix) $cfg[$prefix.'_'.$suffix]=bin2hex(random_bytes(48));
$pw=bin2hex(random_bytes(24));
save27611($priv.'/login',$pw);
save27611($priv.'/runtime.json',json_encode($cfg,JSON_THROW_ON_ERROR));
foreach($cfg as $key=>$value) define($key,$value);
unset($cfg);
$table_prefix='demo_';
define('ABSPATH',$root.'/');
define('WP_INSTALLING',true);
$_SERVER['HTTP_HOST']='stage.raspitajse.com';
$_SERVER['HTTPS']='on';
$_SERVER['SERVER_PORT']='443';
$_SERVER['REQUEST_URI']='/';
$_SERVER['SCRIPT_NAME']='/index.php';
foreach(['pre_wp_mail','pre_schedule_event','pre_schedule_single_event','pre_reschedule_event','flush_rewrite_rules_hard',
    'wp_is_application_passwords_available','action_scheduler_allow_async_request_runner'] as $hook) {
    $GLOBALS['wp_filter'][$hook][PHP_INT_MAX][]=['function'=>static fn()=>false,'accepted_args'=>0];
}
$GLOBALS['wp_filter']['pre_http_request'][PHP_INT_MAX][]=['function'=>static fn()=>new WP_Error('offline'),'accepted_args'=>0];
$GLOBALS['wp_filter']['upload_dir'][PHP_INT_MAX][]=['function'=>static function($u) use ($priv) {
    $u['basedir']=$priv.'/docs'; $u['path']=$u['basedir'].$u['subdir']; return $u;
},'accepted_args'=>1];
require ABSPATH.'wp-settings.php';
require_once ABSPATH.'wp-admin/includes/upgrade.php';
ensure27611(wp_get_environment_type()==='staging' && !is_blog_installed() && !wp_using_ext_object_cache()
    && function_exists('rs_private_denied') && !apply_filters('flush_rewrite_rules_hard',true)
    && !apply_filters('pre_wp_mail',null,[]) && is_wp_error(apply_filters('pre_http_request',false,[],$origin)),22);
echo "PREINSTALL_OK\n";
wp_install('Raspitajse demo','operator','office@example.invalid',false,'',$pw);
unset($pw);
wp_installing(false);
update_option('template','demo');
update_option('stylesheet','demo');
update_option('timezone_string','Europe/Belgrade');
update_option('blog_public',0);
update_option('users_can_register',0);
function insert27611($type,$title,$slug,$body='') {
    $id=wp_insert_post(['post_type'=>$type,'post_status'=>'publish','post_name'=>$slug,
        'post_title'=>$title,'post_content'=>$body],true);
    ensure27611(!is_wp_error($id) && $id>0,23);
    return $id;
}
$home=insert27611('page','Početna','pocetna');
$jobs=insert27611('page','Poslovi','poslovi');
update_option('page_on_front',$home);
update_option('show_on_front','page');
require __DIR__.'/data.php';
for($i=0;$i<50;$i++) {
    [$title,$text,$city,,,$end]=details764($i,current_time('Y-m-d'));
    $id=insert27611('job_listing',$title,'primer-'.($i+1),$text);
    ensure27611(update_post_meta($id,'_job_expiry_date',$end) && !is_wp_error(wp_set_object_terms($id,$city,'job_listing_location')),24);
}
$modules=['raspitajse-job-search/raspitajse-job-search.php','raspitajse-home/raspitajse-home.php'];
update_option('active_plugins',$modules);
ensure27611(get_option('active_plugins')===$modules && (int)wp_count_posts('job_listing')->publish===50
    && user_can(get_user_by('login','operator'),'manage_options') && count_users()['total_users']==1
    && !get_option('blog_public') && !get_option('users_can_register') && !_get_cron_array(),25);
save27611($priv.'/pages.json',json_encode(['RS_PREVIEW_HOME_ID'=>$home,'RS_PREVIEW_JOBS_ID'=>$jobs]));
echo "INSTALLED_50_ADMIN_1_CRON_0\n";
