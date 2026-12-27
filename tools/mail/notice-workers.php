<?php
use Raspitajse_Communications_Employer_Job_Expiry_Notification as Notice;
if (!defined('ABSPATH') || PHP_SAPI!=='cli' || !is_file('/tmp/rs2715-disposable')) exit(2);
if($op==='batch'){
    $jobs=[];
    for($i=0;$i<51;$i++) $jobs[]=notice_job('Batch'.$i,$date);
    notice_run(50);
    foreach($jobs as $i=>$id) inspect_notice($id,$date,$i===50?null:'delivered');
    remember_notice('jobs',$jobs);
    exit;
}
if($op==='last'){
    notice_run(1);
    foreach(recall_notice('jobs') as $id) inspect_notice($id,$date);
    notice_run(0);
    exit;
}
$conn=$wpdb->get_var('SELECT CONNECTION_ID()');
if($op==='stale'){
    $id=notice_job('Parallel',$date,3);
    remember_notice('parallel',[$id,$conn]);
    $paused=false;
    add_filter('query',function($sql)use(&$paused){
        if(!$paused && str_starts_with($sql,'INSERT') && str_contains($sql,Notice::CLAIM_PREFIX)){
            $paused=true;
            touch('/tmp/n-ready');
            $end=microtime(true)+20;
            while(!file_exists('/tmp/n-release')){
                verify_alert(microtime(true)<$end);
                usleep(10000);
            }
        }
        return $sql;
    });
    notice_run(0);
    verify_alert($paused);
    inspect_notice($id,$date);
    exit;
}
if(in_array($op,['winner','check','replay'],true)){
    [$id,$other]=recall_notice('parallel');
    verify_alert($conn!==$other);
    if($op==='winner'){
        remember_notice('winner',$conn);
        notice_run(1);
    }elseif($op==='check'){
        verify_alert($conn!==recall_notice('winner'));
        inspect_notice($id,$date,'in_flight',1,true);
        $conflict=Notice::acquire_claim($id,$date);
        verify_alert(is_wp_error($conflict) && $conflict->get_error_code()==='raspitajse_job_expiry_notice_already_claimed');
        notice_run(0);
        inspect_notice($id,$date,'in_flight',1,true);
        exit;
    }else notice_run(0);
    inspect_notice($id,$date);
    exit;
}
if($op==='unknown'){
    $id=notice_job('Unknown',$date);
    // Accepted by the sink, but the application never gets a return value.
    add_action('wp_mail_succeeded',function(){ throw new RuntimeException('lost result'); });
    $r=Notice::run();
    verify_alert($r['failed']===1 && !$r['delivered']);
    inspect_notice($id,$date,'in_flight');
    notice_run(0);
    inspect_notice($id,$date,'in_flight');
    exit;
}
if($op==='reject'){
    $id=notice_job('Retry',$date);
    remember_notice('retry',$id);
    verify_alert(notice_run(0)['retryable_failed']===1);
    inspect_notice($id,$date,'failed');
    exit;
}
if($op==='early' || $op==='recover'){
    $id=recall_notice('retry');
    if($op==='recover') make_retry_due($id);
    notice_run((int)($op==='recover'));
    if($op==='recover') inspect_notice($id,$date,'delivered',2);
    else inspect_notice($id,$date,'failed');
    exit;
}
if($op==='terminal'){
    $id=notice_job('Limit',$date);
    foreach([1,2,3] as $i){
        if($i>1) make_retry_due($id);
        $r=notice_run(0);
        verify_alert($r[$i===3?'terminal':'retryable_failed']===1);
        inspect_notice($id,$date,'failed',$i);
    }
    notice_run(0);
    inspect_notice($id,$date,'failed',3);
    exit;
}
if($op==='window'){
    $id=notice_job('Window',$date);
    remember_notice('window',$id);
    notice_run(0);
    inspect_notice($id,$date,'failed');
    make_retry_due($id);
    exit;
}
verify_alert($op==='outside' && $day(0)===$initial);
$id=recall_notice('window');
verify_alert(notice_run(0)['selected']===0);
verify_alert(Notice::read_state($id)['attempt_count']===1 && !locked_notice($id,$initial));
