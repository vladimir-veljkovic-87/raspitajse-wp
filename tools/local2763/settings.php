<?php
if (!is_file('/.dockerenv') || glob('/sys/class/net/*')!==['/sys/class/net/lo']) exit(1);
$keys=json_decode(file_get_contents('/data/keys'));
foreach (['AUTH_KEY','SECURE_AUTH_KEY','LOGGED_IN_KEY','NONCE_KEY','AUTH_SALT','SECURE_AUTH_SALT','LOGGED_IN_SALT','NONCE_SALT'] as $i=>$name) define($name,$keys[$i]);
define('DB_USER','localwp');
define('DB_PASSWORD',$keys[8]);
unset($keys);
define('DB_NAME','localwp');
define('DB_HOST','localhost:/sql/mysql.sock');
define('DB_CHARSET','utf8mb4');
define('DB_COLLATE','');
$table_prefix='wp_';
define('WP_HOME','http://127.0.0.1:8080');
define('WP_SITEURL',WP_HOME);
define('WP_ENVIRONMENT_TYPE','local');
define('RASPITAJSE_PRIVATE_DIR','/data/private');
define('DISABLE_WP_CRON',true);
define('AUTOMATIC_UPDATER_DISABLED',true);
define('WP_AUTO_UPDATE_CORE',false);
define('DISALLOW_FILE_MODS',true);
define('WP_HTTP_BLOCK_EXTERNAL',true);
define('WP_DEBUG',false);
function local2763($hook,$callback){
    $GLOBALS['wp_filter'][$hook][PHP_INT_MAX][]=['function'=>$callback,'accepted_args'=>2];
}
local2763('pre_wp_mail',static function($unused,$mail){
    $name='/box/'.sprintf('%.6f',microtime(true)).bin2hex(random_bytes(5));
    return file_put_contents($name,json_encode(['subject'=>$mail['subject'],'message'=>$mail['message']]))!==false && rename($name,$name.'.json');
});
local2763('pre_http_request',fn()=>new WP_Error('offline'));
foreach(['pre_schedule_event','action_scheduler_allow_async_request_runner','woocommerce_webhook_should_deliver'] as $hook) local2763($hook,fn()=>false);
foreach(['pre_as_enqueue_async_action','pre_as_schedule_single_action','pre_as_schedule_recurring_action','pre_as_schedule_cron_action'] as $hook) local2763($hook,fn()=>0);
local2763('woocommerce_available_payment_gateways',fn()=>[]);
local2763('wp_job_board_pro_get_settings',fn()=>['cv_file_types'=>['pdf'],'apply_job_with_percent_resume'=>0,
'candidate_restrict_type'=>'view_contact_info','candidate_restrict_contact_info'=>'register_employer_contact_with_package',
'candidate_apply_job_cv_required'=>'on','location_multiple_fields'=>'no']);
local2763('wp_private_message_get_option_message_dashboard_page_id',fn()=>get_page_by_path('poruke')->ID);
require ABSPATH.'wp-settings.php';
