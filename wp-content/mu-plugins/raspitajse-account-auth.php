<?php
/** Plugin Name: Raspitajse public account forms */
namespace Raspitajse\Account;

defined('ABSPATH') || exit;

function field($name) {
    return isset($_POST[$name]) && is_string($_POST[$name]) ? wp_unslash($_POST[$name]) : '';
}

function reject() {
    wp_send_json(['status' => false, 'msg' => esc_html__('Please fill all form fields', 'wp-job-board-pro')]);
}

function verify_request($action, $key) {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !wp_verify_nonce(field($key), $action)) {
        wp_send_json(['status' => false, 'msg' => esc_html__('Security check failed, this could be because of your browser cache. Please clear the cache and check it again.', 'wp-job-board-pro')]);
    }
}

function captcha() {
    if (\WP_Job_Board_Pro_Recaptcha::is_recaptcha_enabled()
        && !\WP_Job_Board_Pro_Recaptcha::is_recaptcha_valid(sanitize_text_field(field('g-recaptcha-response')))) {
        wp_send_json(['status' => false, 'msg' => esc_html__('Captcha is not valid', 'wp-job-board-pro')]);
    }
}

// Run before vendor insertion. Leave registration policy, profile creation and approval to WPJB.
function registration() {
    $extended = current_action() === 'wjbp_ajax_wp_job_board_pro_ajax_registernew';
    $roles = ['candidate' => 'wp_job_board_pro_candidate', 'employer' => 'wp_job_board_pro_employer'];
    $type = $extended ? field('post_type') : array_search(field('role'), $roles, true);
    if (!isset($roles[$type]) || (isset($_POST['role']) && field('role') !== $roles[$type])
        || (isset($_POST['post_type']) && field('post_type') !== $type)) {
        reject();
    }
    $prefix = '';
    if ($extended) {
        $prefix = $type === 'candidate' ? WP_JOB_BOARD_PRO_CANDIDATE_PREFIX : WP_JOB_BOARD_PRO_EMPLOYER_PREFIX;
        $box = cmb2_get_metabox($prefix . 'register_fields', 0);
        if (!$box) { reject(); }
        verify_request($box->nonce(), $box->nonce());
        foreach ($box->prop('fields') as $definition) {
            if (empty($definition['attributes']['required']) && empty($definition['required'])) { continue; }
            $id = $definition['id'];
            $values = $_POST[$id] ?? '';
            if (is_array($values) && empty($definition['repeatable']) && empty($definition['attributes']['multiple'])
                && in_array($definition['type'] ?? '', ['text', 'text_email', 'textarea', 'radio'], true)) {
                reject();
            }
            if (!is_array($values)) { $values = [$values]; }
            if (!array_filter($values, static fn($v) => is_string($v) && trim(sanitize_text_field($v)) !== '')) {
                reject();
            }
        }
    } else {
        verify_request("ajax-register-$type-nonce", "security_register_$type");
    }
    foreach (['email', 'password', 'confirmpassword'] as $key) {
        if (trim(field($prefix . $key)) === '') { reject(); }
    }
    if (field($prefix . 'password') !== field($prefix . 'confirmpassword')) { reject(); }
    foreach (['phone', "_{$type}_phone"] as $key) {
        if (isset($_POST[$key]) && $_POST[$key] !== '' && !preg_match('/^\+?[0-9][0-9 ()-]*[0-9]$/D', field($key))) {
            reject();
        }
    }
    // registration_save uses this value to decide whether approval is required.
    $_REQUEST['action'] = $extended ? 'wp_job_board_pro_ajax_registernew' : 'wp_job_board_pro_ajax_register';
}

function login() {
    verify_request('ajax-login-nonce', 'security_login');
    captcha();
    $login = trim(field('username'));
    $password = field('password');
    if ($login !== '' && $password !== '') {
        $user = wp_signon(['user_login' => $login, 'user_password' => $password,
            'remember' => isset($_POST['remember'])], is_ssl());
        if ($user instanceof \WP_User) {
            wp_set_current_user($user->ID);
            wp_send_json(['status' => true, 'msg' => esc_html__('Signin successful, redirecting...', 'wp-job-board-pro'),
                'role' => \WP_Job_Board_Pro_User::is_employer($user->ID) ? 'wp_job_board_pro_employer' : 'wp_job_board_pro_candidate']);
        }
    }
    wp_send_json(['status' => false, 'msg' => esc_html__('Wrong username or password. Please try again!!!', 'wp-job-board-pro')]);
}

function recovery() {
    verify_request('ajax-lostpassword-nonce', 'security_lostpassword');
    captcha();
    $account = trim(field('user_login'));
    if ($account === '') { reject(); }
    do_action('wp-job-board-pro-process-forgot-password', $_POST);
    $user = get_user_by(is_email($account) ? 'email' : 'login', $account);
    if ($user && \WP_Job_Board_Pro_User::get_user_status($user->ID) === 'approved') {
        retrieve_password($user->user_login);
    }
    wp_send_json(['status' => true, 'msg' => esc_html__('Ako nalog postoji i oporavak je dozvoljen, proverite e-poštu za dalja uputstva.', 'raspitajse')]);
}

function local_destination($url) {
    $fallback = home_url('/');
    if (!is_string($url) || !$url || str_contains($url, '\\') || str_starts_with($url, '//')) { return $fallback; }
    $safe = wp_validate_redirect($url, $fallback);
    $parts = wp_parse_url($safe);
    $home = wp_parse_url($fallback);
    if (!$parts || isset($parts['user']) || isset($parts['pass'])) { return $fallback; }
    if (isset($parts['host']) && ($parts['port'] ?? null) !== ($home['port'] ?? null)) { return $fallback; }
    foreach (['host', 'scheme', 'port'] as $key) {
        if (isset($parts[$key]) && $parts[$key] !== ($home[$key] ?? null)) { return $fallback; }
    }
    return $safe;
}

foreach (['register' => 'registration', 'registernew' => 'registration', 'login' => 'login', 'forgotpass' => 'recovery'] as $route => $handler) {
    add_action('wjbp_ajax_wp_job_board_pro_ajax_' . $route, __NAMESPACE__ . '\\' . $handler, 1);
}
foreach (['login', 'register'] as $route) {
    foreach (['', '_candidate'] as $suffix) {
        add_filter("wp_job_board_pro_after_{$route}_page{$suffix}_url", __NAMESPACE__ . '\\local_destination', PHP_INT_MAX);
    }
}
