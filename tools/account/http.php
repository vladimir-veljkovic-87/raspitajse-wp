<?php
// Never expose this fixture router to a site or a host network.
if (PHP_SAPI !== 'cli-server' || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1'
    || $_SERVER['DOCUMENT_ROOT'] !== '/tmp/rs-www' || !is_file('/.dockerenv')
    || glob('/sys/class/net/*') !== ['/sys/class/net/lo'] || !is_file('/tmp/rs-http.json')) exit;
set_exception_handler(static function ($e) {
    http_response_code(500);
    echo get_class($e).' '.basename($e->getFile()).' '.$e->getLine();
});
define('DOING_AJAX',true);
require '/tmp/rs-http-bootstrap.php';
wp_suspend_cache_invalidation(false);
remove_all_filters('pre_wp_mail');
add_filter('pre_wp_mail',static function () { file_put_contents('/tmp/rs-mails','1',FILE_APPEND); return true; });
define('RASPITAJSE_PRIVATE_DIR',is_file('/tmp/rs-off') ? '/tmp/rs-www' : '/tmp/rs-documents');
define('WP_PRIVATE_MESSAGE_PLUGIN_DIR',ABSPATH.'wp-content/plugins/wp-private-message/');
foreach (['candidate','employer','job_listing','applicant','wc_paid_listings'] as $t) {
    define('WP_JOB_BOARD_PRO_'.strtoupper($t).'_PREFIX','_'.(['job_listing'=>'job','wc_paid_listings'=>'job_package'][$t] ?? $t).'_');
}
[$users,$profiles,$job,$thread] = json_decode(file_get_contents('/tmp/rs-http.json'),true);
function wp_job_board_pro_get_option($key,$default=false) {
    if (in_array($key,['employee_view_dashboard','employee_view_applications','employee_edit_job'],true)) return 'on';
    return ['cv_file_types'=>['pdf','doc','docx'],'apply_job_with_percent_resume'=>0,'candidate_restrict_type'=>'view'][$key] ?? $default;
}
function wp_private_message_get_option($key,$default=false) { return $default; }
function superio_private_message_user_id() { return get_current_user_id(); }
function superio_private_message_user_avarta($id) {}
function cmb2_get_metabox_form(...$args) { return ''; }
class WP_Job_Board_Pro_Candidate_Meta {
    static function get_instance($id) { return new self(); }
    function get_custom_meta_field($key) { return ['allow_types'=>['pdf','doc','docx']]; }
    function get_post_meta($key) { return get_post_meta($GLOBALS['profiles']['candidate1'],'_candidate_'.$key,true); }
}
class WP_Job_Board_Pro_Mixes {
    static function custom_pagination2($args) {}
    static function get_lang_post_id($id) { return $id; }
    static function get_full_current_url() { return home_url('/cv'); }
}
class WP_Job_Board_Pro_Recaptcha { static function is_recaptcha_enabled() { return false; } }
class WP_Job_Board_Pro_Email {
    static function render_email_vars($args,...$rest) { return $args['cv_file_url'] ?? 'fixture'; }
    static function wp_mail($to,$subject,$body,...$rest) { return wp_mail($to,$subject,$body); }
}
$plugins = ABSPATH.'wp-content/plugins/';
foreach (['user','job_listing','candidate','image','ajax','applicant','employer','user-notification'] as $class) {
    require $plugins.'wp-job-board-pro/includes/class-'.$class.'.php';
}
require $plugins.'wp-job-board-pro-wc-paid-listings/inc/class-mixes.php';
require $plugins.'raspitajse-commerce/includes/class-raspitajse-free-job-access-policy.php';
foreach (['private-message','mixes','template-loader'] as $class) require WP_PRIVATE_MESSAGE_PLUGIN_DIR.'includes/class-'.$class.'.php';
foreach (['account-access','private','private-forms','account-privacy'] as $mu) require ABSPATH.'wp-content/mu-plugins/raspitajse-'.$mu.'.php';
add_filter('template_directory',static fn()=>ABSPATH.'wp-content/themes/superio');
add_filter('stylesheet_directory',static fn()=>ABSPATH.'wp-content/themes/superio-child');
add_filter('upload_size_limit',static fn()=>65536);
$path = wp_parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if (str_starts_with($path,'/team')) {
    define('RS_TEAM_FIXTURE',true);
    wp_set_current_user(wp_validate_auth_cookie('', 'logged_in') ?: 0);
    require __DIR__.'/team-http.php';
    exit;
}
if (str_starts_with($path,'/content/')) {
    $file = realpath(WP_CONTENT_DIR.substr($path,8));
    if ($file && str_starts_with($file,WP_CONTENT_DIR.'/uploads/') && is_file($file)) {
        readfile($file);
    } else {
        http_response_code(404);
    }
    exit;
}
if ($path === '/session' && isset($users[$_POST['fixture'] ?? ''])) {
    $uid = $users[$_POST['fixture']];
    setcookie(LOGGED_IN_COOKIE,wp_generate_auth_cookie($uid,time()+300,'logged_in'),0,'/');
    exit;
}
wp_set_current_user(wp_validate_auth_cookie($_COOKIE[LOGGED_IN_COOKIE] ?? '', 'logged_in') ?: 0);
if (isset($_GET['rs_document'])) { do_action('template_redirect'); exit; }
if (!is_user_logged_in()) { http_response_code(403); exit; }
if (str_starts_with($path,'/privacy')) {
    define('RS_PRIVACY_FIXTURE',true);
    require __DIR__.'/privacy-http.php';
    exit;
}
switch ($path) {
    case '/fixture-package':
        if (get_current_user_id() !== $users['employer2']) exit;
        $pkg = (int) @file_get_contents('/tmp/rs-pkg');
        if (!$pkg) {
            $pkg = wp_insert_post(['post_type'=>'job_package','post_status'=>'publish','post_author'=>$users['employer2'],
                'post_title'=>'synthetic','meta_input'=>['_job_package_user_id'=>$users['employer2'],
                '_job_package_package_type'=>'cv_package','_job_package_cv_number_of_cv'=>1,'_job_package_cv_package_expiry_time'=>5]]);
            file_put_contents('/tmp/rs-pkg',$pkg);
        } elseif (isset($_POST['expire'])) {
            wp_update_post(['ID'=>$pkg,'post_date'=>gmdate('Y-m-d H:i:s',time()-10*DAY_IN_SECONDS),'edit_date'=>true]);
        }
        echo (int)get_post_meta($pkg,'_job_package_cv_viewed_count_nb',true);
        break;
    case '/cv':
        $post_id = $profiles['candidate1'];
        $metaboxes_form = [];
        require get_template_directory().'/template-jobs/misc/resume-form.php';
        break;
    case '/apply':
        $post = get_post($job);
        require get_template_directory().'/template-jobs/single-job_listing/apply-internal-form.php';
        break;
    case '/thread':
        echo WP_Private_Message_Template_Loader::get_template_part('reply-message-form',['parent'=>$thread]);
        foreach (get_posts(['post_type'=>'private_message','post_parent'=>$thread]) as $reply) {
            echo WP_Private_Message_Template_Loader::get_template_part('reply-item',['rpost'=>$reply]);
        }
        break;
    case '/wp-admin/admin-post.php':
        if (($_POST['action'] ?? '') !== 'rs_private_cv') exit;
        do_action('admin_post_rs_private_cv'); break;
    case '/wp-admin/admin-ajax.php':
        if (($_POST['action'] ?? '') !== 'wp_private_message_reply_message') exit;
        do_action('wp_ajax_wp_private_message_reply_message'); break;
    case '/apply-submit':
        if (($_POST['action'] ?? '') !== 'wp_job_board_pro_ajax_apply_internal') exit;
        add_action('wp-job-board-pro-after-internal-apply-email-send',static function ($args) {
            file_put_contents('/tmp/rs-issued',$args['cv_file_url']);
        });
        do_action('wjbp_ajax_wp_job_board_pro_ajax_apply_internal'); break;
    case '/photo':
        require_once ABSPATH.'wp-admin/includes/file.php';
        $wp_job_board_pro_uploading_file = '_candidate_logo';
        $result = wp_handle_upload($_FILES['photo'],['test_form'=>false]);
        echo isset($result['url']) ? $result['url'] : ''; break;
    default: http_response_code(404);
}
