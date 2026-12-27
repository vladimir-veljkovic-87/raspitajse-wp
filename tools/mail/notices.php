<?php
use Raspitajse_Communications_Employer_Job_Expiry_Notification as Notice;
if (!defined('ABSPATH') || PHP_SAPI!=='cli' || !is_file('/tmp/rs2715-disposable')) exit(2);
$op=substr($op,7);
verify_alert(did_action('init')===1 && has_action(Notice::HOOK,[Notice::class,'run'])===10);
verify_alert(count(events_for(Notice::HOOK))===1);
[$at,$event]=events_for(Notice::HOOK)[0];
verify_alert($event['schedule']==='hourly' && $event['interval']===3600);
foreach(['Job_Listing'=>'employer','Candidate'=>'candidate'] as $kind=>$role){
    foreach(['admin',$role] as $target){
        $cb=['WP_Job_Board_Pro_'.$kind,'send_'.$target.'_expiring_notice'];
        verify_alert(is_callable($cb) && false===has_action('wp_job_board_pro_email_daily_notices',$cb));
    }
}
function remember_notice($name,$data){
    file_put_contents('/tmp/n-'.$name,json_encode($data));
}
function recall_notice($name){
    return json_decode(file_get_contents('/tmp/n-'.$name),true);
}
function notice_job($name,$date,$owner=0,$status='publish'){
    global $users;
    $id=insert_fixture($users[$owner][0],'job_listing','Notice'.$name,gmdate('Y-m-d H:i:s',time()-60),
        ['_job_employer_posted_by'=>$users[$owner][1],'_job_expiry_date'=>$date],$status);
    if(!$date) delete_post_meta($id,'_job_expiry_date');
    return $id;
}
function locked_notice($id,$date){
    global $wpdb;
    $key=Notice::CLAIM_PREFIX.substr(hash('sha256',$id.'|'.$date),0,24);
    return (bool)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $wpdb->options WHERE option_name=%s",$key));
}
function inspect_notice($id,$date,$status='delivered',$count=1,$held=false){
    wp_cache_delete($id,'post_meta');
    $s=Notice::read_state($id);
    verify_alert(locked_notice($id,$date)===$held);
    if(!$status){ verify_alert($s===null); return; }
    verify_alert(is_array($s) && $s['expiry_date']===$date && $s['status']===$status && $s['attempt_count']===$count);
    verify_alert((bool)$s['delivered_at_gmt']===($status==='delivered'));
    verify_alert($s['failure_code']===($status==='failed'?'transport_rejected':''));
    $delay=$status==='in_flight'?600:($status==='failed'?[1=>900,2=>3600,3=>0][$count]:0);
    verify_alert($delay?strtotime($s['next_retry_gmt'])-strtotime($s['last_attempt_gmt'])===$delay:$s['next_retry_gmt']==='');
}
function notice_run($sent){
    $r=Notice::run();
    verify_alert(!$r['failed'] && $r['selected']<=50 && $r['delivered']===$sent);
    return $r;
}
function make_retry_due($id){
    $s=Notice::read_state($id);
    $s['next_retry_gmt']=gmdate('Y-m-d H:i:s',time()-2);
    update_post_meta($id,Notice::META_STATE,$s);
}
$west='Etc/GMT+12';
$east='Etc/GMT-12';
$zone=in_array($op,['later','outside'],true)?$east:$west;
add_filter('pre_option_timezone_string',fn()=>$zone);
$day=fn($offset)=>current_datetime()->modify("$offset day")->format('Y-m-d');
$date=$day(1);
remember_notice('date',wp_date(get_option('date_format'),current_datetime()->modify('+1 day')->getTimestamp()));
if($op==='seed'){
    verify_alert(abs($at-time()-300)<10);
    update_post_meta($users[3][1],'_employer_email','profile3@example.invalid');
    remember_notice('local',[$day(0),gmdate('Y-m-d')]);
    $ids=[notice_job('Alpha',$date),notice_job('Beta',$date,3)];
    $controls=[];
    foreach([$day(0),$day(-1),$day(2),'','invalid','2000-02-30'] as $i=>$d) $controls[]=notice_job('Control'.$i,$d);
    foreach(['draft','expired'] as $st) $controls[]=notice_job($st,$date,0,$st);
    $renew=notice_job('Renew',$date);
    update_post_meta($renew,'_job_expiry_date',$day(2));
    remember_notice('seed',[$at,$ids,$controls,$renew,$date]);
    exit;
}
[$first,$ids,$controls,$renew,$initial]=recall_notice('seed');
if($op==='cron'){
    verify_alert($first===$at && wp_unschedule_event($at,Notice::HOOK));
    $due=time()-1;
    verify_alert(wp_schedule_event($due,'hourly',Notice::HOOK));
    $ready=wp_get_ready_cron_jobs();
    verify_alert(array_keys($ready)===[$due] && array_keys($ready[$due])===[Notice::HOOK] && count($ready[$due][Notice::HOOK])===1);
    add_filter('pre_get_ready_cron_jobs',fn()=>$ready);
    add_action(Notice::HOOK.'_observation',function($r)use($ids,$controls,$renew,$date,$due){
        verify_alert(wp_doing_cron() && $r['delivered']===2 && $r['selected']===2 && !$r['failed']);
        foreach($ids as $id) inspect_notice($id,$date);
        foreach([...$controls,$renew] as $id) inspect_notice($id,$date,null);
        verify_alert(wp_next_scheduled(Notice::HOOK)===$due+3600);
        observed_count(Notice::HOOK,'delivered',2);
        remember_notice('next',$due+3600);
    });
    require ABSPATH.'wp-cron.php';
    exit;
}
verify_alert($at===recall_notice('next'));
if($op==='repeat'){
    notice_run(0);
    foreach($ids as $id) inspect_notice($id,$date);
    foreach($controls as $id) wp_delete_post($id,true);
    update_post_meta($ids[0],'_job_expiry_date',$day(2));
    exit;
}
if($op==='later'){
    [$local,$utc]=recall_notice('local');
    verify_alert($day(0)===$initial && ($day(0)!==gmdate('Y-m-d') || $local!==$utc));
    notice_run(2);
    foreach([$ids[0],$renew] as $id) inspect_notice($id,$date);
    notice_run(0);
    foreach([...$ids,$renew] as $id) wp_delete_post($id,true);
    exit;
}
require __DIR__.'/notice-workers.php';
