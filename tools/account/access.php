<?php
if ( PHP_SAPI !== 'cli' || ! is_file('/tmp/rs2715-disposable') ) { exit(2); }
define('DOING_AJAX', true);
set_exception_handler(static function ($error) {
    fwrite(STDERR, get_class($error).' '.basename($error->getFile()).' '.$error->getLine()."\n");
    exit(1);
});
require dirname(__DIR__) . '/data-readiness/bootstrap.php';
wp_suspend_cache_invalidation(false);
define('WP_JOB_BOARD_PRO_APPLICANT_PREFIX', '_applicant_');
define('WP_JOB_BOARD_PRO_CANDIDATE_PREFIX', '_candidate_');
define('WP_JOB_BOARD_PRO_EMPLOYER_PREFIX', '_employer_');
define('WP_JOB_BOARD_PRO_JOB_LISTING_PREFIX', '_job_');
define('WP_JOB_BOARD_PRO_WC_PAID_LISTINGS_PREFIX', '_job_package_');
$pages['candidate_restrict_type'] = 'view';
class WP_Job_Board_Pro_Mixes { static function get_lang_post_id($id) { return $id; } }
function wp_job_board_pro_get_option($key, $default = false) { return $GLOBALS['pages'][$key] ?? $default; }
function cmb2_get_metabox(...$args) {
    return new class {
        function nonce() { return 'access_fixture'; }
        function save_fields(...$args) {}
    };
}
function check_access($ok, $label) {
    if (!$ok) { fwrite(STDERR, 'FAIL '.$label."\n"); exit(1); }
}
function fixture_post($type, $user, $meta = []) {
    $id = wp_insert_post(['post_type'=>$type, 'post_author'=>$user, 'post_status'=>'publish',
        'post_title'=>'PRIVATE-'.$type, 'meta_input'=>$meta]);
    check_access($id > 0, 'fixture');
    return $id;
}
function business_state() {
    global $wpdb;
    return [$wpdb->get_results("SELECT ID,post_title,post_content,post_status,post_author FROM $wpdb->posts ORDER BY ID", ARRAY_A),
        $wpdb->get_results("SELECT * FROM $wpdb->postmeta ORDER BY meta_id", ARRAY_A)];
}
class AccessStop extends Exception {}
add_filter('wp_die_ajax_handler', static fn() => static function () { throw new AccessStop(); });
function denied_access($call) {
    $before = business_state();
    ob_start();
    try { $call(); } catch (AccessStop $stop) {}
    $body = ob_get_clean();
    check_access(!str_contains($body, 'PRIVATE-') && $before === business_state(), 'denial');
    return $body;
}
$plugins = ABSPATH.'wp-content/plugins/';
foreach (['user','job_listing','abstract-form','edit-form','shortcodes','candidate'] as $file) {
    require $plugins.'wp-job-board-pro/includes/class-'.$file.'.php';
}
require $plugins.'wp-job-board-pro-wc-paid-listings/inc/class-mixes.php';
require $plugins.'raspitajse-commerce/includes/class-raspitajse-free-job-access-policy.php';
require ABSPATH.'wp-content/mu-plugins/raspitajse-account-access.php';
WP_Job_Board_Pro_User::add_user_roles();
remove_action('user_register', ['WP_Job_Board_Pro_User','registration_save'], 10);
remove_action('save_post', ['WP_Job_Board_Pro_User','auto_generate_user'], 100);
use Raspitajse_Communications_Candidate_Application_Tracking as Tracking;
Tracking::boot();
add_filter('raspitajse_application_status_notification_transport', '__return_true');
foreach (['candidate','employer'] as $type) {
    foreach ([1,2] as $n) {
        $name = $type.$n;
        $uid = wp_insert_user(['user_login'=>$name.'access','user_pass'=>wp_generate_password(),
            'user_email'=>$name.'@example.invalid','role'=>'wp_job_board_pro_'.$type]);
        check_access(!is_wp_error($uid), 'user');
        $users[$name] = $uid;
        $profiles[$name] = fixture_post($type,$uid,['_'.$type.'_user_id'=>$uid]);
        update_user_meta($uid,$type.'_id',$profiles[$name]);
    }
}
$users['admin'] = wp_insert_user(['user_login'=>'accessadmin','user_pass'=>wp_generate_password(),'role'=>'administrator']);
$users['guest'] = 0;
foreach ([1,2] as $n) {
    $jobs[$n] = fixture_post('job_listing',$users['employer'.$n],['_job_employer_posted_by'=>$profiles['employer'.$n]]);
    $apps[$n] = fixture_post('job_applicant',$users['candidate'.$n],[
        '_applicant_job_id'=>$jobs[$n], '_applicant_candidate_id'=>$profiles['candidate'.$n]]);
}
$pages['candidates_page_id'] = fixture_post('page',$users['admin']);
$pages['user_dashboard_page_id'] = fixture_post('page',$users['admin']);
class WP_Job_Board_Pro_Template_Loader {
    static function get_template_part($template, $args = []) {
        return match ($template) {
            'misc/employer-dashboard', 'misc/candidate-dashboard' => 'panel-'.$args['user_id'],
            'misc/profile-form' => 'profile-'.$args['post_id'],
             'submission/my-jobs' => 'PRIVATE-my_jobs',
            'misc/job-applicants' => 'jobs-'.implode(',', $args['job_ids']),
            'misc/jobs-applied' => 'apps-'.implode(',', $args['applicants']->posts),
            default => 'unexpected-template',
        };
    }
}
add_filter('cmb2_meta_boxes', static fn()=>['_candidate_front'=>[], '_employer_front'=>[]]);
foreach (['candidates','jobs'] as $tag) {
    add_shortcode('wp_job_board_pro_'.$tag, static fn() => 'PRIVATE-'.$tag);
}
function menu_access() {
    $item = (object)['ID'=>2186,'object'=>'page','object_id'=>$GLOBALS['pages']['candidates_page_id']];
    $raw = apply_filters('wp_get_nav_menu_items',[$item],null,[]);
    $rendered = apply_filters('wp_nav_menu_objects',[$item],null);
    check_access($raw === $rendered, 'menu filters disagree');
    return count($rendered) === 1;
}
function status_request($app, $valid=true) {
    $_POST = ['application_id'=>$app,'nonce'=>$valid ? wp_create_nonce('raspitajse-application-status-'.$app) : '',
        'status'=>'under_review','expected_status'=>'submitted'];
    do_action('wp_ajax_'.Tracking::AJAX_ACTION);
}
class AccessRedirect extends Exception {}
add_filter('wp_redirect', static function ($url) { throw new AccessRedirect($url); });
function visit_access_page($id) {
    global $wp_query;
    $wp_query = new WP_Query();
    $wp_query->is_page = true;
    $wp_query->queried_object = get_post($id);
    $wp_query->queried_object_id = $id;
    try { Raspitajse_Account_Access::redirect(); }
    catch (AccessRedirect $r) { return $r->getMessage(); }
    catch (AccessStop $stop) { return 'denied'; }
    return 'allowed';
}
foreach ($users as $name=>$uid) {
    wp_set_current_user($uid);
    $candidate = str_starts_with($name,'candidate');
    $employer = str_starts_with($name,'employer');
    $admin = $name === 'admin';
    $before = business_state();
    $expected = $admin ? 'allowed' : ($uid ? home_url('/user-dashboard/') : 'denied');
    check_access(visit_access_page($pages['candidates_page_id']) === $expected, 'redirect '.$name);
    check_access(visit_access_page($pages['user_dashboard_page_id']) === ($uid ? 'allowed' : 'denied'), 'no loop');
    $_GET['user_id'] = $users['candidate2'];
    $n = (int)substr($name,-1);
    $expected = [
        'user_dashboard'=>$uid ? 'panel-'.($admin ? $users['candidate2'] : $uid) : '',
        'change_profile'=>isset($profiles[$name]) ? 'profile-'.$profiles[$name] : '',
        'my_jobs'=>$employer ? 'PRIVATE-my_jobs' : '',
        'job_applicants'=>$employer ? 'jobs-'.$jobs[$n] : '',
        'my_applied'=>$candidate ? 'apps-'.$apps[$n] : '',
        'candidates'=>$admin ? 'PRIVATE-candidates' : '',
        'jobs'=>'PRIVATE-jobs',
    ];
    foreach ($expected as $tag=>$response) {
        check_access(do_shortcode('[wp_job_board_pro_'.$tag.']') === $response, $name.' '.$tag);
    }
    unset($_GET['user_id']);
    $directory = apply_filters('wp-job-board-pro-candidate-query-args', ['post_type'=>'candidate','view_user_id'=>$users['employer1']], []);
    check_access((bool)get_posts($directory) === $admin, 'directory without package');
    check_access(menu_access() === $admin, 'menu');
    check_access($before === business_state(), 'read only');
    foreach ([1,2] as $n) {
        $owner = $name === 'employer'.$n;
        check_access(WP_Job_Board_Pro_User::is_employer_can_edit_job($jobs[$n]) === ($owner||$admin), 'job '.$name);
        check_access(!is_wp_error(Tracking::candidate_view_model($apps[$n],$uid)) === ($name === 'candidate'.$n), 'app read');
        if (!$owner && !$admin) {
            $body = denied_access(fn()=>status_request($apps[$n]));
            check_access(json_decode($body,true)['success'] === false, 'app denied');
        }
    }
    echo "PASS $name panel, profile, jobs, applications, public listing, directory\n";
}
foreach (['candidate','employer'] as $type) {
    wp_set_current_user($users[$type.'1']);
    $own = $profiles[$type.'1'];
    $other = $profiles[$type.'2'];
    $prefix = '_'.$type.'_';
    $_POST = ['submit-cmb-profile'=>1,$prefix.'post_type'=>$type,$prefix.'title'=>'updated',
        $prefix.'description'=>'description','access_fixture'=>'invalid'];
    $save = ['WP_Job_Board_Pro_User','process_change_profile'];
    denied_access($save);
    $_POST['access_fixture'] = wp_create_nonce('access_fixture');
    update_user_meta(get_current_user_id(),$type.'_id',$other);
    denied_access($save);
    check_access(do_shortcode('[wp_job_board_pro_change_profile]') === '', 'foreign profile display');
    update_user_meta(get_current_user_id(),$type.'_id',$own);
    update_user_meta(get_current_user_id(),'user_account_status','denied');
    denied_access($save);
    check_access(!Raspitajse_Account_Access::allowed('user_dashboard'), 'revoked account');
    delete_user_meta(get_current_user_id(),'user_account_status');
    $save();
    check_access(get_post($own)->post_title === 'updated' && get_post($other)->post_title === 'PRIVATE-'.$type, 'profile update');
    echo "PASS $type profile edit, nonce and inconsistent ownership\n";
}
wp_set_current_user($users['employer1']);
$_POST = ['submit-cmb-job_listing'=>1,'_job_post_type'=>'job_listing','_job_title'=>'edited',
    '_job_description'=>'description','access_fixture'=>wp_create_nonce('access_fixture')];
$_REQUEST = ['job_id'=>$jobs[2]];
denied_access(fn()=>(new WP_Job_Board_Pro_Edit_Form())->submit_process());
$_REQUEST = ['job_id'=>$jobs[1]];
$_POST['access_fixture'] = 'invalid';
denied_access(fn()=>(new WP_Job_Board_Pro_Edit_Form())->submit_process());
$_POST['access_fixture'] = wp_create_nonce('access_fixture');
(new WP_Job_Board_Pro_Edit_Form())->submit_process();
check_access(get_post($jobs[1])->post_title === 'edited' && get_post($jobs[2])->post_title === 'PRIVATE-job_listing','job edit');
denied_access(fn()=>status_request($apps[1],false));
check_access(!Tracking::actor_can_manage($users['admin'],$apps[2]), 'forged administrator');
foreach ([1=>'employer1',2=>'admin'] as $n=>$name) {
    wp_set_current_user($users[$name]);
    ob_start();
    try { status_request($apps[$n]); } catch (AccessStop $stop) {}
    $response = json_decode(ob_get_clean(),true);
    check_access($response['success'] && Tracking::read_status($apps[$n]) === 'under_review', 'status '.$name);
    if ($n === 1) { check_access(Tracking::read_status($apps[2]) === 'submitted', 'foreign unchanged'); }
}
echo "PASS job edit and application AJAX owner/admin scope\n";
wp_set_current_user($users['employer1']);
$package = fixture_post('job_package',get_current_user_id(),['_job_package_user_id'=>get_current_user_id(),
    '_job_package_package_type'=>'cv_package','_job_package_cv_number_of_cv'=>2, '_job_package_cv_package_expiry_time'=>5]);
foreach (['active'=>true,'expired'=>false] as $state=>$ok) {
    if (!$ok) { wp_update_post(['ID'=>$package,'post_date'=>gmdate('Y-m-d H:i:s',time()-10*DAY_IN_SECONDS),'edit_date'=>true]); }
    $before = business_state();
    check_access(visit_access_page($pages['candidates_page_id']) === ($ok ? 'allowed' : home_url('/user-dashboard/')), 'package redirect');
    $args = apply_filters('wp-job-board-pro-candidate-query-args',['post_type'=>'candidate'], []);
    check_access((bool)get_posts($args) === $ok && menu_access() === $ok, 'directory '.$state);
    check_access(apply_filters('wp-job-board-pro-check-view-candidate-detail',true,get_post($profiles['candidate2'])) === $ok, 'detail');
    wp_set_current_user($users['employer2']);
    check_access(!menu_access() && !Raspitajse_Account_Access::directory(), 'foreign package');
    wp_set_current_user($users['employer1']);
    check_access($before === business_state(), 'read state');
    echo "PASS package $state and menu 2186\n";
}
