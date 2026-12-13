<?php
// Only synthetic data in the disposable socket-only test environment.
if (PHP_SAPI !== 'cli' || !is_file('/tmp/rs2715-disposable')) { exit(2); }
define('DOING_AJAX', true);
set_exception_handler(static function ($e) {
    fwrite(STDERR, get_class($e).' '.basename($e->getFile()).' '.$e->getLine()."\n");
    exit(1);
});
require dirname(__DIR__) . '/data-readiness/bootstrap.php';
wp_suspend_cache_invalidation(false);
remove_action('shutdown', 'wp_ob_end_flush_all', 1);
define('WP_JOB_BOARD_PRO_CANDIDATE_PREFIX', '_candidate_');
define('WP_JOB_BOARD_PRO_EMPLOYER_PREFIX', '_employer_');
[, $type, $case] = $argv;
function verify_auth($ok) { if (!$ok) { throw new RuntimeException('CHECK_FAILED'); } }
// Test doubles for optional form configuration, language mapping and mail templates.
function wp_job_board_pro_get_option($key, $default = false) {
    return $GLOBALS['case'] === 'approval' && str_ends_with($key, 's_requires_approval')
        && $key !== 'resumes_requires_approval' ? 'admin_approve' : $default;
}
class WP_Job_Board_Pro_Recaptcha { static function is_recaptcha_enabled() { return false; } }
class WP_Job_Board_Pro_Mixes {
    static function get_lang_post_id($id) { return $id; }
    static function random_key() { return wp_generate_password(); }
}
class WP_Job_Board_Pro_Email {
    static function render_email_vars(...$args) { return 'fixture'; }
    static function wp_mail(...$args) { return true; }
}
function cmb2_get_metabox($id, $post) {
    return new class {
        function nonce() { return 'fixture_nonce'; }
        function prop($key) { return [['id' => '_'.$GLOBALS['type'].'_title', 'type'=>'text', 'attributes' => ['required'=>true]]]; }
    };
}
require ABSPATH . 'wp-content/plugins/wp-job-board-pro/includes/class-user.php';
WP_Job_Board_Pro_User::add_user_roles();
if (!str_starts_with($case, 'old-')) { require ABSPATH . 'wp-content/mu-plugins/raspitajse-account-auth.php'; }
update_option('users_can_register', 1);
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_HOST'] = 'example.invalid';
$_SERVER['REQUEST_URI'] = '/';
remove_all_filters('pre_wp_mail');
$sent = 0;
add_filter('pre_wp_mail', function () use (&$sent) { ++$sent; return true; });
$key = null;
add_action('retrieve_password_key', function ($login, $value) use (&$key) { $key = $value; }, 10, 2);
$role = 'wp_job_board_pro_'.$type;
$password = 'Ab9'.bin2hex(random_bytes(10));
$email = $type.'@example.test';
function counts() {
    global $wpdb;
    return [(int)$wpdb->get_var("SELECT COUNT(*) FROM $wpdb->users"),
        (int)$wpdb->get_var("SELECT COUNT(*) FROM $wpdb->posts WHERE post_type IN ('candidate','employer')")];
}
class ResponseEnd extends Exception {}
add_filter('wp_die_ajax_handler', static fn() => static function () { throw new ResponseEnd(); });
function request_auth($route, $post) {
    $_POST = $_REQUEST = wp_slash($post);
    ob_start();
    try { do_action('wjbp_ajax_wp_job_board_pro_ajax_'.$route); }
    catch (ResponseEnd $done) { return json_decode(ob_get_clean(), true, 8, JSON_THROW_ON_ERROR); }
    throw new RuntimeException('NO_RESPONSE');
}
if ($case === 'lifecycle') {
    $user = get_user_by('email', $email);
    $id = $user->ID;
    $password = 'Aa9'.bin2hex(random_bytes(12));
    wp_set_password($password, $id);
    $login = ['username'=>$email, 'password'=>$password, 'security_login'=>wp_create_nonce('ajax-login-nonce')];
    $reset = ['user_login'=>$email, 'security_lostpassword'=>wp_create_nonce('ajax-lostpassword-nonce')];
    $wrong = request_auth('login', array_replace($login, ['password'=>'incorrect']));
    verify_auth(!$wrong['status'] && !get_current_user_id());
    verify_auth(request_auth('login', array_replace($login, ['username'=>'missing@example.test'])) === $wrong);
    verify_auth(!request_auth('login', array_replace($login, ['security_login'=>'']))['status']);
    verify_auth(!request_auth('forgotpass', array_replace($reset, ['security_lostpassword'=>'']))['status']);
    $unknown = request_auth('forgotpass', array_replace($reset, ['user_login'=>'missing@example.test']));
    foreach (['pending', 'denied'] as $status) {
        update_user_meta($id, 'user_account_status', $status);
        verify_auth(request_auth('login', $login) === $wrong && !get_current_user_id());
        verify_auth(request_auth('forgotpass', $reset) === $unknown);
    }
    update_user_meta($id, 'user_account_status', 'approved');
    verify_auth($sent === 0 && $unknown['status'] && request_auth('forgotpass', $reset) === $unknown);
    verify_auth($sent === 1 && $key && wp_check_password($password, get_userdata($id)->user_pass));
    $name = $user->user_login;
    verify_auth(is_wp_error(check_password_reset_key('invalid', $name)));
    add_filter('password_reset_expiration', '__return_zero');
    add_filter('password_reset_expiration', $expire = static fn() => -10, 20);
    verify_auth(check_password_reset_key($key, $name)->get_error_code() === 'expired_key');
    remove_filter('password_reset_expiration', $expire, 20);
    remove_filter('password_reset_expiration', '__return_zero');
    $verified = check_password_reset_key($key, $name);
    verify_auth($verified instanceof WP_User && $verified->ID === $id);
    $new = 'Bb8'.bin2hex(random_bytes(12));
    reset_password($verified, $new);
    verify_auth(is_wp_error(check_password_reset_key($key, $name)));
    verify_auth(!wp_check_password($password, get_userdata($id)->user_pass));
    $dest = home_url('/'.$type.'/');
    $filter = 'wp_job_board_pro_after_login_page'.($type === 'candidate' ? '_candidate' : '').'_url';
    verify_auth(apply_filters($filter, $dest) === $dest);
    foreach (['https://elsewhere.invalid/', '//elsewhere.invalid/', ''] as $bad) {
        verify_auth(apply_filters($filter, $bad) === home_url('/'));
    }
    $ok = request_auth('login', array_replace($login, ['password'=>$new]));
    verify_auth($ok['status'] && $ok['role'] === $role && get_current_user_id() === $id);
    echo 'OK'; exit;
}
// Vendor handlers terminate with die. Validate their actual JSON and persisted state at shutdown.
$before = counts();
$extended = in_array($case, ['extended','approval','required','phone','array','conflict','badtype'], true);
$prefix = $extended ? "_{$type}_" : '';
$route = $extended ? 'registernew' : 'register';
if (!in_array($case, ['simple','duplicate'], true)) { $email = $case.$email; }
$post = ['action'=>'wp_job_board_pro_ajax_'.$route, $prefix.'email'=>$email,
    $prefix.'password'=>$password, $prefix.'confirmpassword'=>$password];
if ($extended) {
    $post += ['post_type'=>$type, 'fixture_nonce'=>wp_create_nonce('fixture_nonce'), $prefix.'title'=>'Fixture'];
} else {
    $post += ['role'=>$role, 'security_register_'.$type=>wp_create_nonce("ajax-register-$type-nonce")];
}
if (in_array($case, ['invalid','old-role'], true)) {
    $post['role'] = 'unsupported';
    $post['security_register_candidate'] = wp_create_nonce('ajax-register-candidate-nonce');
}
if ($case === 'missing') { unset($post['password']); }
if ($case === 'nonce') { unset($post['security_register_'.$type]); }
if ($case === 'required') { unset($post[$prefix.'title']); }
if ($case === 'array') { $post[$prefix.'title'] = ['unexpected']; }
if ($case === 'conflict') { $post['role'] = 'wp_job_board_pro_'.($type === 'candidate' ? 'employer' : 'candidate'); }
if ($case === 'badtype') { $post['post_type'] = 'unsupported'; }
if ($case === 'mismatch') { $post['confirmpassword'] = 'different'; }
if ($case === 'phone') { $post[$prefix.'phone'] = 'invalid'; }
if (in_array($case, ['old-login','old-recovery'], true)) {
    $account = get_user_by('email', 'old-role'.$type.'@example.test');
    $hash = $account->user_pass;
    if ($case === 'old-login') {
        update_user_meta($account->ID, 'user_account_status', 'denied');
        $route = 'login';
        $post = ['username'=>$account->user_email, 'password'=>'incorrect'];
    } else {
        update_user_meta($account->ID, 'user_account_status', 'approved');
        $route = 'forgotpass';
        $post = ['user_login'=>$account->user_email, 'security_lostpassword'=>wp_create_nonce('ajax-lostpassword-nonce')];
    }
}
$_POST = $_REQUEST = wp_slash($post);
ob_start();
register_shutdown_function(function () use ($case, $email, $role, $type, $before) {
    global $account, $hash;
    $response = json_decode(ob_get_clean(), true);
    if (!isset($response['status'])) { fwrite(STDERR, "NO_STATUS\n"); exit(1); }
    if ($case === 'old-login') {
        verify_auth(!$response['status'] && str_contains($response['msg'], 'denied'));
    } elseif ($case === 'old-recovery') {
        verify_auth(get_userdata($account->ID)->user_pass !== $hash);
    } elseif (in_array($case, ['simple','extended','approval','old-role'], true)) {
        $user = get_user_by('email', $email);
        $kind = $case === 'old-role' ? 'candidate' : $type;
        verify_auth($response['status'] && $user->roles === ['wp_job_board_pro_'.$kind]);
        $profile = get_post(get_user_meta($user->ID, $kind.'_id', true));
        verify_auth($profile && $profile->post_type === $kind && (int)$profile->post_author === $user->ID);
        verify_auth(counts() === [$before[0]+1, $before[1]+1]);
        verify_auth($response['redirect'] === ($case !== 'approval'));
        verify_auth(WP_Job_Board_Pro_User::get_user_status($user->ID) === ($case === 'approval' ? 'pending' : 'approved'));
    } else {
        verify_auth(!$response['status'] && counts() === $before);
    }
    echo 'OK';
});
try { do_action('wjbp_ajax_wp_job_board_pro_ajax_'.$route); } catch (ResponseEnd $done) { exit; }
