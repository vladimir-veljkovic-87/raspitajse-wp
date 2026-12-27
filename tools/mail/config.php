<?php
if (!is_file('/tmp/rs2715-disposable') || PHP_SAPI!=='cli-server' || glob('/sys/class/net/*')!==['/sys/class/net/lo']
    || ini_get('sendmail_path')!=='/tmp/mail-test/deny') exit;
define('DOING_AJAX',true);
[$mode,$event]=explode('/',trim($uri,'/'));
$extra=$mode==='absent'?[]:['raspitajse-communications/raspitajse-communications.php'];
define('RASPITAJSE_COMMUNICATIONS_TRANSPORT_ENABLED',$mode==='enabled');
define('SMTP_FROM','system@example.invalid');
define('SMTP_HOST','127.0.0.1');
define('SMTP_PORT',$event==='offline'?18733:18732);
define('SMTP_USER','fixture');
if ($event!=='missing') define('SMTP_PASS',bin2hex(random_bytes(12)));
fixture_filter('pre_option_users_can_register',fn()=>1);
fixture_filter('pre_option_admin_email',fn()=>'admin@example.invalid');
fixture_filter('pre_option_blogname',fn()=>'Čačak');
$templates=[];
foreach (['user_register_auto_approve'=>'Nalog','internal_apply_job_notice'=>'Prijava','applied_job_thanks_notice'=>'Potvrda'] as $key=>$kind) {
    $templates[$key.'_subject']=$kind.' čćžšđ';
    $templates[$key.'_content']='Čćžšđ {{website_url}}'.($kind==='Prijava'?' {{cv_file_url}}':'');
}
