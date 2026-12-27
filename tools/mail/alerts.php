<?php
// Synthetic sender-policy label only. The bootstrap still requires the local Docker socket.
use Raspitajse_Communications_Candidate_Job_Alert_Evaluator as Evaluator;
use Raspitajse_Communications_Candidate_Job_Alert_Delivery_Service as Delivery;
use Raspitajse_Communications_Candidate_Job_Alert_Delivery_Store as Ledger;
use Raspitajse_Communications_Candidate_Job_Alert_Schedule_Policy as Calendar;

if (PHP_SAPI !== 'cli' || !is_file('/.dockerenv') || getcwd()!=='/fresh'
    || glob('/sys/class/net/*')!==['/sys/class/net/lo'] || !is_file('/tmp/rs2715-disposable')
    || ini_get('sendmail_path')!=='/tmp/mail-test/deny') exit(2);
set_exception_handler(function($e){fwrite(STDERR,'FAIL '.get_class($e).' '.basename($e->getFile()).' line '.$e->getLine()."\n");exit(1);});
function verify_alert($ok) {
    if (!$ok) {fwrite(STDERR,'FAIL line '.debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS,1)[0]['line']."\n");exit(1);}
}
$_SERVER['HTTP_HOST']='127.0.0.1:18731';
$_SERVER['REQUEST_URI']='/';
$_SERVER['REQUEST_METHOD']='GET';
$_SERVER['DOCUMENT_ROOT']='/tmp/rs-www';
$_SERVER['SCRIPT_NAME']='/index.php';
require '/tmp/alert-local.php';
define('RASPITAJSE_PRIVATE_DIR','/tmp/rs-documents');
define('DISALLOW_FILE_MODS',true);
define('RASPITAJSE_COMMUNICATIONS_TRANSPORT_ENABLED',true);
define('SMTP_HOST','127.0.0.1');
define('SMTP_PORT',18732);
define('SMTP_USER','fixture');
define('SMTP_PASS',bin2hex(random_bytes(16)));
function fixture($hook,$fn,$args=1) {
    $GLOBALS['wp_filter'][$hook][10][]=['function'=>$fn,'accepted_args'=>$args];
}
fixture('pre_option_template',fn()=>'superio');
fixture('pre_option_stylesheet',fn()=>'superio-child');
fixture('pre_option_active_plugins',fn()=>['cmb2/init.php','woocommerce/woocommerce.php',
    'wp-job-board-pro/wp-job-board-pro.php','wp-private-message/wp-private-message.php',
    'wp-job-board-pro-wc-paid-listings/wp-job-board-pro-wc-paid-listings.php',
    'raspitajse-communications/raspitajse-communications.php']);
fixture('pre_http_request',fn()=>new WP_Error('offline'));
$expiryTest=str_starts_with($argv[1],'expiry-');
$noticeTest=str_starts_with($argv[1],'notice-');
if($expiryTest || $noticeTest || str_starts_with($argv[1],'health-')) fixture('wp_mail',static function($args){
    file_put_contents('/tmp/expiry-mails','1',FILE_APPEND);
    return $args;
});
fixture('pre_schedule_event',fn($pre,$event)=>class_exists(Evaluator::class,false) && in_array($event->hook,
    $noticeTest?[Raspitajse_Communications_Employer_Job_Expiry_Notification::HOOK]:($expiryTest?[Raspitajse_Communications_Job_Listing_Expiry::HOOK]:[Evaluator::HOOK,Evaluator::CONTINUATION_HOOK]),true)?$pre:false,2);
fixture('wp_job_board_pro_get_settings',fn()=>[
    'job_alert_notice_subject'=>'Čas {{alert_title}}',
    'job_alert_notice_content'=>'{{alert_title}} {{job_data}} {{newest_job_title}} {{newest_job_url}}',
]);
fixture('pre_option_job_entry_template',fn()=>'{{job_title}} {{job_url}}');
require ABSPATH.'wp-settings.php';
verify_alert(DB_NAME==='rs2715' && DB_HOST==='localhost:/tmp/rs2715-db.sock' && get_stylesheet()==='superio-child');
verify_alert(is_callable(['WP_Job_Board_Pro_Job_Alert','send_job_alert_notice']));
verify_alert(false===has_action('wp_job_board_pro_email_daily_notices',['WP_Job_Board_Pro_Job_Alert','send_job_alert_notice']));
verify_alert(has_action('init',[Evaluator::class,'ensure_schedule'])===20);
foreach ([Evaluator::HOOK,Evaluator::CONTINUATION_HOOK] as $hook) verify_alert(has_action($hook,[Evaluator::class,'run'])===10);
add_action('phpmailer_init',function($m){
    verify_alert($m->Mailer==='smtp' && $m->Host===SMTP_HOST && $m->Port===SMTP_PORT && $m->SMTPSecure==='tls');
},PHP_INT_MAX);
$users=json_decode(file_get_contents('/tmp/mobile-users'),true);
remove_action('user_register',['WP_Job_Board_Pro_User','registration_save'],10);
remove_action('save_post',['WP_Job_Board_Pro_User','auto_generate_user'],100);
function insert_fixture($owner,$type,$title,$when,$meta=[],$status='publish'){
    $id=wp_insert_post(['post_type'=>$type,'post_author'=>$owner,'post_title'=>$title,
        'post_status'=>$status,'post_date_gmt'=>$when,'post_date'=>get_date_from_gmt($when),'meta_input'=>$meta],true);
    verify_alert(!is_wp_error($id) && get_post_status($id)===$status);
    return $id;
}
function alert_for($actor,$tag,$when,$freq='daily'){
    global $users;
    return insert_fixture($users[$actor][0],'job_alert',$tag,$when,[
        '_job_alert_candidate_id'=>$users[$actor][1],'_job_alert_email_frequency'=>$freq,
        '_job_alert_alert_query'=>['filter-title'=>$tag]]);
}
function job_for($tag,$time,$status='publish',$expired=false){
    global $users;
    $meta=['_job_employer_posted_by'=>$users[0][1],'_job_filled'=>'0','_job_apply_type'=>'internal'];
    if ($expired) $meta['_job_expiry_date']='2001-01-01';
    return insert_fixture($users[0][0],'job_listing',$tag,$time,$meta,$status);
}
function process_alert($id,$when,$expected){
    $r=Delivery::process($id,['Raspitajse_Communications_Candidate_Job_Alert_Query_Adapter','eligible_jobs'],
        ['Raspitajse_Communications_Candidate_Job_Alert_Mailer','send'],['now_gmt'=>$when]);
    $status=is_wp_error($r)?$r->get_error_code():$r['status'];
    if($status!==$expected) {
        fwrite(STDERR,'unexpected '.sanitize_key($status).' '.sanitize_key(Ledger::read_state($id)['failure_category']??'')."\n");
        exit(1);
    }
}
function state_is($id,$status,$jobs){
    $state=Ledger::read_state($id);
    verify_alert($state['outcome']===$status && Ledger::delivered_job_ids($id)===$jobs);
    return $state;
}
function observed_count($hook,$metric,$expected){
    global $wpdb;
    $json=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM $wpdb->options WHERE option_name=%s",'rs_health_'.$hook));
    $row=json_decode($json,true);
    verify_alert($row['state']==='ok' && $row['counts'][$metric]===$expected && $row['at']===$row['success']);
}
function events_for($hook){
    $rows=[];
    foreach (_get_cron_array() as $ts=>$hooks) foreach ($hooks[$hook]??[] as $entry) $rows[]=[$ts,$entry];
    return $rows;
}
$op=$argv[1];
if (str_starts_with($op,'health-')) {
    require __DIR__.'/health.php';
    exit;
}
if ($noticeTest) {
    require __DIR__.'/notices.php';
    exit;
}
if ($expiryTest) {
    require __DIR__.'/expiry.php';
    exit;
}
// Each invocation has already run WordPress init. It must preserve one occurrence.
verify_alert(did_action('init')===1 && count(events_for(Evaluator::HOOK))===1);
$scheduled=wp_next_scheduled(Evaluator::HOOK);
if($op==='daily'){
    verify_alert(abs($scheduled-time()-300)<10);
    file_put_contents('/tmp/first-scheduled',(string)$scheduled);
}elseif($op!=='continue'){
    verify_alert($scheduled===(int)file_get_contents('/tmp/first-scheduled'));
}
$start='2024-01-09 08:00:00';
$at='2024-01-09 09:00:00';
$freqs=['daily'=>'2024-01-09 23:00:00','weekly'=>'2024-01-14 23:00:00',
    'fortnightly'=>'2024-01-21 23:00:00','monthly'=>'2024-01-31 23:00:00'];
verify_alert(Calendar::current_frequencies()===array_keys($freqs));
function shift_time($t,$seconds){return gmdate('Y-m-d H:i:s',strtotime($t.' UTC')+$seconds);}
if(isset($freqs[$op])){
    $tag='Alert'.$op;
    $due=$freqs[$op];
    $id=alert_for(1,$tag,$start,$op);
    job_for("$tag Old",shift_time($start,-1));
    $first=job_for("$tag First",$start);
    $last=job_for("$tag Last",shift_time($at,-1));
    $next=job_for("$tag Next",$at);
    $edge=job_for("$tag Edge",shift_time($due,-1));
    $deferred=job_for("$tag Deferred",$due);
    job_for("$tag Draft",$start,'draft');
    job_for("$tag Expired",$start,'publish',true);
    job_for('Unrelated Vacancy',$start);
    process_alert($id,$at,'delivered');
    state_is($id,'delivered',[$first,$last]);
    verify_alert(Ledger::read_next_due($id)===$due);
    process_alert($id,$at,'already_completed');
    process_alert($id,shift_time($due,-1),'already_completed');
    process_alert($id,$due,'delivered');
    state_is($id,'delivered',[$first,$last,$next,$edge]);
    process_alert($id,$due,'already_completed');
    process_alert($id,Ledger::read_next_due($id),'delivered');
    $jobs=[$first,$last,$next,$edge,$deferred];
    state_is($id,'delivered',$jobs);
    process_alert($id,Ledger::read_next_due($id),'empty');
    state_is($id,'empty',$jobs);
    wp_delete_post($id,true);
    process_alert($id,$at,'raspitajse_cja_alert_missing');
    $empty=alert_for(1,'NoMatchingVacancy',$start,$op);
    process_alert($empty,$at,'empty');
    state_is($empty,'empty',[]);
    verify_alert(Ledger::read_next_due($empty)===$due);
    wp_delete_post($empty,true);
    exit;
}
require __DIR__.'/alert-workers.php';
