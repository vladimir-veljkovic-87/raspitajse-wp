<?php
use Raspitajse_Communications_Candidate_Job_Alert_Evaluator as Evaluator;
use Raspitajse_Communications_Candidate_Job_Alert_Delivery_Store as Ledger;
if (!defined('ABSPATH') || PHP_SAPI!=='cli' || !is_file('/tmp/rs2715-disposable')) exit(2);
if ($op==='prepare'){
    $race=alert_for(2,'Race',$start);
    file_put_contents('/tmp/actors',json_encode([$race,job_for('Race Match',$start)]));
    exit;
}
[$race,$raceJob]=json_decode(file_get_contents('/tmp/actors'),true);
if ($op==='winner' || $op==='loser'){
    process_alert($race,$at,$op==='winner'?'delivered':'raspitajse_cja_already_claimed');
    if($op==='winner') state_is($race,'delivered',[$raceJob]);
    else state_is($race,'snapshot',[]);
    exit;
}
if($op==='replay'){
    process_alert($race,$at,'already_completed');
    state_is($race,'delivered',[$raceJob]);
    wp_delete_post($race,true);
    exit;
}
if($op==='reject' || $op==='terminal'){
    $tag=$op==='reject'?'Retry':'Terminal';
    $id=alert_for(2,$tag,$start);
    $job=job_for("$tag Match",$start);
    if($op==='reject') file_put_contents('/tmp/retry',json_encode([$id,$job]));
    process_alert($id,$at,'retryable_failed');
    $state=state_is($id,'retryable_failed',[]);
    $due=shift_time($at,3600);
    verify_alert($state['attempt_count']===1 && $state['next_retry_gmt']===$due && Ledger::read_next_due($id)===$due);
    process_alert($id,shift_time($due,-1),'retry_not_due');
    if($op==='terminal'){
        process_alert($id,$due,'retryable_failed');
        $third=shift_time($due,21600);
        verify_alert(Ledger::read_next_due($id)===$third);
        process_alert($id,$third,'terminal_failed');
        $final=state_is($id,'terminal_failed',[]);
        verify_alert($final['attempt_count']===3);
        process_alert($id,$third,'already_completed');
        wp_delete_post($id,true);
    }
    exit;
}
if($op==='retry'){
    [$retry,$retryJob]=json_decode(file_get_contents('/tmp/retry'),true);
    process_alert($retry,shift_time($at,3600),'delivered');
    $state=state_is($retry,'delivered',[$retryJob]);
    verify_alert($state['attempt_count']===2);
    wp_delete_post($retry,true);
    exit;
}
if($op==='batch'){
    $when=gmdate('Y-m-d H:i:s',time()-300);
    $gone=alert_for(1,'Removed',$when);
    job_for('Removed Match',$when);
    verify_alert((bool)wp_delete_post($gone,true));
    $ids=[];
    for($n=0;$n<21;$n++){
        $actor=$n===0?1:2;
        if($n>0 && $n<20){
            $uid=wp_insert_user(['role'=>'wp_job_board_pro_candidate','user_login'=>'batch'.$n,
                'user_email'=>'batch'.$n.'@example.invalid','user_pass'=>wp_generate_password()]);
            verify_alert(!is_wp_error($uid));
            $profile=insert_fixture($uid,'candidate','Batch '.$n,$when,['_candidate_user_id'=>$uid]);
            update_user_meta($uid,'candidate_id',$profile);
            $actor=$n+10;
            $users[$actor]=[$uid,$profile];
        }
        $ids[]=alert_for($actor,'Batch'.$n.'Key',$when);
    }
    $jobs=[job_for('Batch0Key Match',$when),job_for('Batch20Key Match',$when)];
    file_put_contents('/tmp/batch',json_encode([$ids,$jobs]));
    exit;
}
verify_alert(in_array($op,['main','continue'],true));
[$ids,$jobs]=json_decode(file_get_contents('/tmp/batch'),true);
$main=$op==='main';
$target=$main?Evaluator::HOOK:Evaluator::CONTINUATION_HOOK;
verify_alert(count(events_for(Evaluator::HOOK))===1 && count(events_for($target))===1);
[$ts,$event]=events_for($target)[0];
verify_alert($main?$event['schedule']==='hourly':($event['schedule']===false && $event['args'][1]===$ids[19]));
// Advance only the chosen scheduled instance. Core performs recurrence and dispatch.
$args=$event['args'];
verify_alert(wp_unschedule_event($ts,$target,$args)===true);
$due=time()-1;
verify_alert($main?wp_schedule_event($due,'hourly',$target,$args):wp_schedule_single_event($due,$target,$args));
$ready=wp_get_ready_cron_jobs();
verify_alert(array_keys($ready)===[$due] && array_keys($ready[$due])===[$target] && count($ready[$due][$target])===1);
add_filter('pre_get_ready_cron_jobs',fn()=>$ready);
add_action('raspitajse_candidate_job_alert_evaluator_observation',function($r)use($ids,$jobs,$main,$due){
    verify_alert(wp_doing_cron() && !$r['errors'] && $r['continued']===$main);
    verify_alert(array_column($r['outcomes'],'alert_id')===($main?array_slice($ids,0,20):[$ids[20]]));
    verify_alert(count(events_for(Evaluator::HOOK))===1);
    if($main){
        verify_alert(wp_next_scheduled(Evaluator::HOOK)===$due+3600);
        file_put_contents('/tmp/next-hour',(string)($due+3600));
        verify_alert(count(events_for(Evaluator::CONTINUATION_HOOK))===1);
        verify_alert(abs(events_for(Evaluator::CONTINUATION_HOOK)[0][0]-time()-300)<3);
        verify_alert(Ledger::read_state($ids[20])===null);
    }else{
        verify_alert(!events_for(Evaluator::CONTINUATION_HOOK));
        verify_alert(wp_next_scheduled(Evaluator::HOOK)===(int)file_get_contents('/tmp/next-hour'));
    }
    state_is($ids[0],'delivered',[$jobs[0]]);
    foreach(array_slice($ids,1,19) as $id) state_is($id,'empty',[]);
    if(!$main) state_is($ids[20],'delivered',[$jobs[1]]);
    file_put_contents('/tmp/observed','1',FILE_APPEND);
});
require ABSPATH.'wp-cron.php';
