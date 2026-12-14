<?php
if (!defined('RS_TEAM_FIXTURE') || PHP_SAPI !== 'cli-server' || !is_file('/tmp/rs2715-disposable')) exit;
define('WP_JOB_BOARD_PRO_PLUGIN_DIR',$plugins.'wp-job-board-pro/');
foreach (['query','shortcodes','template-loader'] as $class) require WP_JOB_BOARD_PRO_PLUGIN_DIR.'includes/class-'.$class.'.php';
require ABSPATH.'wp-content/mu-plugins/raspitajse-team.php';
add_filter('wp-job-board-pro-theme-folder-name',static fn()=>'template-jobs');
add_filter('pre_get_avatar',static fn()=>'<span></span>');
$company = $profiles['employer1'];
$uid = get_current_user_id();
if ($path === '/team-seed' && $uid === $users['admin']) {
    remove_action('user_register',['WP_Job_Board_Pro_User','registration_save'],10);
    $password = wp_generate_password(24,false);
    foreach (['first','second'] as $key) {
        $staff[$key] = wp_insert_user(['user_login'=>'team'.$key,'user_pass'=>$password,
            'user_email'=>'team'.$key.'@example.invalid','role'=>'wp_job_board_pro_employee']);
        add_post_meta($company,'_employer_employees',$staff[$key]);
        add_user_meta($staff[$key],'employee_employer_id',$company);
    }
    $staff['conversation'] = wp_insert_post(['post_type'=>'private_message','post_status'=>'publish',
        'post_title'=>'fixture','post_author'=>$staff['first'],'meta_input'=>['_sender'=>$staff['first'],'_recipient'=>$users['candidate2']]]);
    wp_insert_post(['post_type'=>'shop_order','post_title'=>'fixture','post_author'=>$users['employer1'],
        'post_status'=>'publish','meta_input'=>['_customer_user'=>$users['employer1']]]);
    file_put_contents('/tmp/rs-team',json_encode([$staff,$password]));
    echo json_encode([$staff['first'],$staff['second'],$users['employer1'],$users['admin']]);
    return;
}
[$staff,$password] = json_decode(file_get_contents('/tmp/rs-team'),true);
$first = $staff['first'];
if ($path === '/team-login') {
    $key = $_POST['actor'];
    if (!in_array($key,['first','second'],true)) exit;
    $user = wp_signon(['user_login'=>'team'.$key,'user_password'=>$password],false);
    if (!is_wp_error($user) && $user->ID === $staff[$key]) {
        echo LOGGED_IN_COOKIE;
    }
    return;
}
if ($path === '/team-form') {
    echo do_shortcode('[wp_job_board_pro_employer_employees]');
} elseif ($path === '/team-access') {
    echo json_encode([(bool)$uid,current_user_can('read'),Raspitajse_Account_Access::allowed('job_applicants'),
        WP_Job_Board_Pro_User::is_employee_can_edit_job($job,$uid),
        Raspitajse_Private::participant($staff['conversation']),WP_Job_Board_Pro_User::is_employee($uid)]);
} elseif ($path === '/team-remove') {
    if (is_file('/tmp/rs-break')) {
        add_filter('query',static function ($sql) use ($wpdb) {
            if (str_starts_with($sql,"DELETE FROM `$wpdb->usermeta`") && str_contains($sql,'employee_employer_id')) {
                file_put_contents('/tmp/rs-rollback','1');
                return '';
            }
            return $sql;
        });
    }
    if (($_POST['action'] ?? '') !== 'rs_team_remove') exit;
    do_action($uid ? 'admin_post_rs_team_remove' : 'admin_post_nopriv_rs_team_remove');
} elseif ($path === '/team-old') {
    $_POST['nonce'] = wp_create_nonce('wp-job-board-pro-employer-remove-employee-nonce');
    do_action('wjbp_ajax_wp_job_board_pro_ajax_employer_remove_employee');
} elseif ($uid === $users['admin']) {
    if ($path === '/team-conflict') add_post_meta($company,'_employer_user_id',$users['employer2']);
    if ($path === '/team-resolve') delete_post_meta($company,'_employer_user_id',$users['employer2']);
    if ($path === '/team-protect') get_userdata($first)->add_cap('manage_options');
    if ($path === '/team-restore') get_userdata($first)->remove_cap('manage_options');
    if ($path === '/team-ambiguous') add_post_meta($profiles['employer2'],'_employer_employees',$first);
    if ($path === '/team-fix') delete_post_meta($profiles['employer2'],'_employer_employees',$first);
    if ($path === '/team-renew') {
        add_post_meta($company,'_employer_employees',$first);
        add_user_meta($first,'employee_employer_id',$company);
    }
    $state = [$wpdb->get_results("SELECT * FROM $wpdb->posts ORDER BY ID"),
        $wpdb->get_results("SELECT * FROM $wpdb->postmeta WHERE meta_key!='_employer_employees' ORDER BY meta_id"),
        $wpdb->get_results("SELECT * FROM $wpdb->usermeta WHERE meta_key NOT IN ('employee_employer_id','session_tokens') ORDER BY umeta_id"),
        $wpdb->get_results("SELECT * FROM $wpdb->users ORDER BY ID")];
    echo json_encode([hash('sha256',serialize($state)),get_post_meta($company,'_employer_employees',false),
        get_user_meta($first,'employee_employer_id',false),get_user_meta($staff['second'],'employee_employer_id',false)]);
}
