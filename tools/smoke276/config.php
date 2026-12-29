<?php
if (PHP_SAPI !== 'cli-server' || glob('/sys/class/net/*') !== ['/sys/class/net/lo'] || !is_file('/tmp/rs2715-disposable')) exit;
require '/tmp/local.php';
define('DISALLOW_FILE_MODS',true);
define('RASPITAJSE_PRIVATE_DIR','/tmp/rs-documents');
function smoke_filter($name,$fn) {
    $GLOBALS['wp_filter'][$name][PHP_INT_MIN][]=['function'=>$fn,'accepted_args'=>1];
}
smoke_filter('pre_http_request',fn()=>new WP_Error('offline'));
smoke_filter('pre_wp_mail',function(){file_put_contents('/tmp/mail-count','1',FILE_APPEND);return true;});
smoke_filter('pre_schedule_event',function(){file_put_contents('/tmp/schedules','1',FILE_APPEND);return false;});
smoke_filter('action_scheduler_allow_async_request_runner',fn()=>false);
smoke_filter('pre_option_template',fn()=>'superio');
smoke_filter('pre_option_stylesheet',fn()=>'superio-child');
smoke_filter('pre_option_active_plugins',fn()=>['cmb2/init.php','woocommerce/woocommerce.php',
    'wp-job-board-pro/wp-job-board-pro.php','wp-private-message/wp-private-message.php',
    'wp-job-board-pro-wc-paid-listings/wp-job-board-pro-wc-paid-listings.php',
    'raspitajse-communications/raspitajse-communications.php','raspitajse-commerce/raspitajse-commerce.php']);
smoke_filter('wp_job_board_pro_get_settings',fn()=>['cv_file_types'=>['pdf'],'apply_job_with_percent_resume'=>0,
    'candidate_restrict_type'=>'view_contact_info','candidate_restrict_contact_info'=>'register_employer_contact_with_package',
    'candidate_apply_job_cv_required'=>'on','location_multiple_fields'=>'no']);
smoke_filter('wp_private_message_get_option_message_dashboard_page_id',fn()=>get_page_by_path('poruke')->ID);
require ABSPATH.'wp-settings.php';
if (wp_get_environment_type()!=='local' || wp_using_ext_object_cache() || get_stylesheet()!=='superio-child'
    || get_template()!=='superio' || !function_exists('rs_contact_recipient')) throw new Exception('identity');
foreach (get_option('active_plugins') as $plugin) {
    if (!in_array(realpath(WP_PLUGIN_DIR.'/'.$plugin),get_included_files(),true)) throw new Exception('missing plugin');
}
