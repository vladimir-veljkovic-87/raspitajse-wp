<?php
if (!defined('ABSPATH') || wp_get_environment_type()!=='local' || !is_file('/tmp/rs2715-disposable')) exit;
function trace_event($code) { file_put_contents('/tmp/events',$code."\n",FILE_APPEND); }
if ($event==='hooks') {
    if (class_exists('Raspitajse_Communications_Transport',false)!==($mode!=='absent')) exit;
    if ($mode!=='absent' && Raspitajse_Communications_Transport::is_enabled()!==($mode==='enabled')) exit;
    $hooks=[];
    foreach (['wp_mail','wp_mail_from','wp_mail_from_name','phpmailer_init','pre_wp_mail'] as $hook) {
        foreach ($GLOBALS['wp_filter'][$hook]->callbacks as $prio=>$callbacks) {
            foreach ($callbacks as $cb) {
                $fn=$cb['function'];
                $r=is_array($fn)?new ReflectionMethod(...$fn):new ReflectionFunction($fn);
                $hooks[$hook][]=[$prio,basename($r->getFileName()),$r->getName()];
            }
        }
    }
    wp_send_json($hooks);
}
add_filter('wp_mail',function($a){ trace_event('attempt'); return $a; },PHP_INT_MAX);
add_action('phpmailer_init',function($m){
    if ($m->Mailer!=='smtp' || $m->Host!=='127.0.0.1' || $m->Port!==SMTP_PORT ||
        !$m->SMTPAuth || $m->SMTPSecure!=='tls') exit;
    trace_event('smtp');
},PHP_INT_MAX);
add_action('wp_mail_failed',fn($e)=>trace_event(in_array($e->get_error_code(),['smtp_unconfigured','wp_mail_failed'],true)
    ? $e->get_error_code() : 'unexpected_error'));
add_action('wp_mail_succeeded',fn()=>trace_event('accepted'));
if (in_array($event,['candidate','employer'],true)) {
    $password='Aa9'.bin2hex(random_bytes(12));
    $_POST=$_REQUEST=wp_slash(['action'=>'wp_job_board_pro_ajax_register','role'=>'wp_job_board_pro_'.$event,
        'email'=>$mode.$event.'@example.invalid','password'=>$password,'confirmpassword'=>$password,
        'security_register_'.$event=>wp_create_nonce("ajax-register-$event-nonce")]);
    do_action('wjbp_ajax_wp_job_board_pro_ajax_register');
    exit;
}
if ($event==='recovery') {
    wp_send_json(retrieve_password($mode.'candidate@example.invalid')===true);
}
if ($event==='reject-reset') {
    $reset=retrieve_password($mode.'candidate@example.invalid');
    wp_send_json(is_wp_error($reset) && $reset->get_error_code()==='retrieve_password_email_failure');
}
if ($event==='apply') {
    $actor=['enabled'=>1,'disabled'=>2,'absent'=>4][$mode];
    wp_set_current_user($users[$actor][0]);
    $_POST=$_REQUEST=['action'=>'wp_job_board_pro_ajax_apply_internal','job_id'=>file_get_contents('/tmp/seo-job'),'message'=>'Čćžšđ',
        'nonce'=>wp_create_nonce('wp-job-board-pro-apply-internal-nonce')];
    do_action('wjbp_ajax_wp_job_board_pro_ajax_apply_internal');
    exit;
}
if ($event==='verify') {
    $actor=['enabled'=>1,'disabled'=>2,'absent'=>4][$mode];
    wp_set_current_user($users[$actor][0]);
    $_GET=['job'=>get_post_field('post_name',(int)file_get_contents('/tmp/seo-job')),
        'digest'=>hash('sha256',"%PDF-1.4\n% fixture\n%%EOF\n")];
    $uri='/verify';
    return;
}
if ($event==='suppressed') add_filter('pre_wp_mail','__return_false',1);
$send=fn($headers=[])=>wp_mail('probe@example.invalid','Proba čćžšđ','Čćžšđ '.home_url(),$headers);
if ($event==='sequence') {
    wp_send_json([$send(['From: Test <test@example.invalid>','Reply-To: reply@example.invalid']),$send()]);
}
wp_send_json($send());
