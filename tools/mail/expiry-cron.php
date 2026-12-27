<?php
use Raspitajse_Communications_Job_Listing_Expiry as Expiry;
if (!defined('ABSPATH') || PHP_SAPI!=='cli' || !is_file('/tmp/rs2715-disposable')) exit(2);

if($op==='old'){
    $ids=[];
    foreach(range(1,3) as $i) $ids[]=due_job('Lease '.$i,$old);
    file_put_contents('/tmp/takeover',json_encode($ids));
    add_action('transition_post_status',function($new,$prev,$post)use($ids){
        if($post->ID===$ids[0] && $new==='expired') barrier('old');
    },10,3);
    $r=Expiry::run();
    verify_alert($r['expired']===1 && !$r['claim_released'] && $r['reason']==='claim_lost');
    exit;
}
$ids=json_decode(file_get_contents('/tmp/takeover'),true);
if($op==='new'){
    $data=json_decode(get_option(Expiry::CLAIM_OPTION),true);
    verify_alert($data['expires_at']>time());
    $data['expires_at']=time()-1;
    verify_alert(update_option(Expiry::CLAIM_OPTION,wp_json_encode($data)));
    add_action('transition_post_status',function($new,$prev,$post)use($ids,$data){
        if($post->ID===$ids[1] && $new==='expired'){
            $lease=get_option(Expiry::CLAIM_OPTION);
            verify_alert(json_decode($lease,true)['token']!==$data['token']);
            file_put_contents('/tmp/owner-hash',hash('sha256',$lease));
            barrier('new');
        }
    },10,3);
    check_run(2);
    exit;
}
if($op==='owner'){
    verify_alert(hash('sha256',get_option(Expiry::CLAIM_OPTION))===file_get_contents('/tmp/owner-hash'));
    verify_alert(array_map('get_post_status',$ids)===['expired','expired','publish']);
    exit;
}
if($op==='released'){
    verify_alert(!get_option(Expiry::CLAIM_OPTION) && array_map('get_post_status',$ids)===array_fill(0,3,'expired'));
    exit;
}
if($op==='cron'){
    verify_alert($when===$scheduled);
    $active=due_job('ExpiryKey Match',$future);
    $gone=due_job('ExpiryKey Old',$old);
    $alert=alert_for(1,'ExpiryKey',gmdate('Y-m-d H:i:s',time()-300));
    file_put_contents('/tmp/link',json_encode([$active,$gone,$alert]));
    verify_alert(wp_unschedule_event($when,Expiry::HOOK)===true);
    $due=time()-1;
    verify_alert(wp_schedule_event($due,'hourly',Expiry::HOOK));
    $ready=wp_get_ready_cron_jobs();
    verify_alert(array_keys($ready)===[$due] && array_keys($ready[$due])===[Expiry::HOOK] && count($ready[$due][Expiry::HOOK])===1);
    add_filter('pre_get_ready_cron_jobs',fn()=>$ready);
    add_action('raspitajse_job_listing_expiry_evaluator_observation',function($r)use($due,$gone,$active){
        verify_alert(wp_doing_cron() && $r['claim_acquired'] && $r['claim_released'] && !$r['failed']);
        verify_alert($r['selected']===1 && $r['expired']===1 && get_post_status($gone)==='expired' && get_post_status($active)==='publish');
        verify_alert(count(events_for(Expiry::HOOK))===1 && wp_next_scheduled(Expiry::HOOK)===$due+3600);
        observed_count(Expiry::HOOK,'expired',1);
        file_put_contents('/tmp/expiry-observed',(string)($due+3600));
    });
    require ABSPATH.'wp-cron.php';
    exit;
}
verify_alert(in_array($op,['alert','repeat'],true) && $when===(int)file_get_contents('/tmp/expiry-observed'));
[$active,$gone,$alert]=json_decode(file_get_contents('/tmp/link'),true);
verify_alert(get_post_status($gone)==='expired' && get_post_status($active)==='publish');
process_alert($alert,gmdate('Y-m-d H:i:s'),$op==='alert'?'delivered':'already_completed');
state_is($alert,'delivered',[$active]);
if($op==='repeat') wp_delete_post($alert,true);
verify_alert(unchanged($protected)===$hash);
