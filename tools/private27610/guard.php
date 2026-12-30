<?php
/** Plugin Name: Private synthetic preview controls
 * Version: 1.0
 */
defined('ABSPATH') || exit;
if (wp_get_environment_type() !== 'staging' || !defined('RS_PRIVATE_PREVIEW') || RS_PRIVATE_PREVIEW !== true
    || WP_HOME !== 'https://stage.raspitajse.com' || WP_SITEURL !== WP_HOME || !is_ssl()
    || ($_SERVER['HTTP_HOST'] ?? '') !== 'stage.raspitajse.com'
    || !DISALLOW_FILE_MODS || !DISABLE_WP_CRON || !AUTOMATIC_UPDATER_DISABLED
    || !WP_HTTP_BLOCK_EXTERNAL || wp_using_ext_object_cache()) {
    http_response_code(403);
    exit;
}
foreach (['object-cache.php','advanced-cache.php','db.php','sunrise.php'] as $file) {
    if (file_exists(WP_CONTENT_DIR.'/'.$file)) {
        http_response_code(503);
        exit;
    }
}
function rs_private_denied($type) {
    error_log('preview-denied-'.$type);
    return false;
}
add_filter('pre_wp_mail',static fn()=>rs_private_denied('mail'),PHP_INT_MAX);
add_filter('pre_http_request',static function(){
    rs_private_denied('http');
    return new WP_Error('offline');
},PHP_INT_MAX);
foreach (['pre_schedule_event','pre_reschedule_event','pre_schedule_single_event',
          'wp_is_application_passwords_available',
          'woocommerce_webhook_should_deliver','action_scheduler_allow_async_request_runner'] as $hook) {
    add_filter($hook,'__return_false',PHP_INT_MAX);
}
add_filter('automatic_updater_disabled','__return_true');
add_filter('woocommerce_available_payment_gateways','__return_empty_array');
add_filter('pre_option_show_avatars',static fn()=>'0');
add_filter('get_avatar_url',static fn()=>includes_url('images/blank.gif'));
add_filter('pre_option_default_ping_status',static fn()=>'closed');
add_filter('pre_option_default_pingback_flag',static fn()=>'0');
add_filter('wp_resource_hints','__return_empty_array');
add_action('init',static function(){
    register_post_type('job_listing',['public'=>true,'rewrite'=>false,'supports'=>['title','editor']]);
    register_taxonomy('job_listing_location','job_listing',['public'=>true,'rewrite'=>false]);
    remove_action('wp_head','print_emoji_detection_script',7);
    remove_action('admin_print_scripts','print_emoji_detection_script');
    remove_action('login_head','wp_resource_hints',8);
});
add_action('wp_dashboard_setup',static function(){
    remove_meta_box('dashboard_primary','dashboard','side');
    remove_meta_box('dashboard_site_health','dashboard','normal');
});
