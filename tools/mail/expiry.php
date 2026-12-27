<?php
use Raspitajse_Communications_Job_Listing_Expiry as Expiry;
if (!defined('ABSPATH') || PHP_SAPI!=='cli' || !is_file('/tmp/rs2715-disposable')) exit(2);

$op=substr($op,7);
verify_alert(did_action('init')===1 && has_action('init',[Expiry::class,'ensure_schedule'])===20);
verify_alert(has_action(Expiry::HOOK,[Expiry::class,'run'])===10);
verify_alert(count(events_for(Expiry::HOOK))===1);
[$when,$entry]=events_for(Expiry::HOOK)[0];
verify_alert($entry['schedule']==='hourly' && $entry['interval']===3600);
foreach(['Candidate'=>['send_candidate_expiring_notice','check_for_expired_candidates'],
         'Job_Listing'=>['send_employer_expiring_notice','check_for_expired_jobs']] as $kind=>[$notice,$check]){
    foreach(['send_admin_expiring_notice',$notice,$check] as $method){
        $cb=['WP_Job_Board_Pro_'.$kind,$method];
        $hook=$method===$check?'wp_job_board_pro_check_for_expired_jobs':'wp_job_board_pro_email_daily_notices';
        verify_alert(is_callable($cb) && false===has_action($hook,$cb));
    }
}
function due_job($title,$date,$status='publish'){
    global $users;
    return insert_fixture($users[0][0],'job_listing',$title,gmdate('Y-m-d H:i:s',time()-120),
        ['_job_employer_posted_by'=>$users[0][1],'_job_expiry_date'=>$date],$status);
}
function check_run($count,$skips=0){
    $r=Expiry::run();
    verify_alert($r['claim_acquired'] && $r['claim_released'] && !$r['failed']);
    verify_alert($r['selected']===$count+$skips && $r['expired']===$count && $r['skipped']===$skips);
    verify_alert(get_option(Expiry::CLAIM_OPTION)===false);
}
function unchanged($ids){
    global $wpdb;
    $out=[];
    foreach ($ids as $id) {
        $out[]=$wpdb->get_row($wpdb->prepare("SELECT * FROM $wpdb->posts WHERE ID=%d",$id),ARRAY_A);
        $out[]=$wpdb->get_results($wpdb->prepare("SELECT * FROM $wpdb->postmeta WHERE post_id=%d ORDER BY meta_id",$id),ARRAY_A);
    }
    return hash('sha256',serialize($out));
}
function barrier($name){
    touch('/tmp/'.$name);
    $until=microtime(true)+15;
    while(!is_file('/tmp/go-'.$name)){
        verify_alert(microtime(true)<$until);
        usleep(10000);
    }
}
$old='2000-01-01';
$future='2099-12-31';
if($op==='seed'){
    verify_alert(abs($when-time()-300)<10);
    $control=(int)file_get_contents('/tmp/seo-job');
    update_post_meta($control,'_job_expiry_date',$future);
    $protected=[$control];
    foreach([1,2] as $actor){
        $profile=$users[$actor][1];
        update_post_meta($profile,WP_JOB_BOARD_PRO_CANDIDATE_PREFIX.'expiry_date',$old);
        verify_alert(apply_filters('wp-job-board-pro-calculate-candidate-expiry',30,$profile)===0);
        $protected[]=$profile;
    }
    $protected[]=$users[0][1];
    $protected[]=due_job('Unrelated sentinel',$future);
    file_put_contents('/tmp/expiry-seed',json_encode([$when,$protected,unchanged($protected)]));
    exit;
}
[$scheduled,$protected,$hash]=json_decode(file_get_contents('/tmp/expiry-seed'),true);
verify_alert($hash===unchanged($protected));
if($op==='dates'){
    verify_alert($scheduled===$when && wp_timezone_string()==='Europe/Belgrade');
    // Choose the opposite calendar date without replacing the PHP or database clock.
    foreach(['Europe/Belgrade',gmdate('G')<12?'Etc/GMT+12':'Pacific/Kiritimati'] as $index=>$zone){
        $tz=fn()=>$zone;
        add_filter('pre_option_timezone_string',$tz);
        $today=current_datetime();
        if($index) verify_alert($today->format('Y-m-d')!==gmdate('Y-m-d'));
        $y=$today->modify('-1 day')->format('Y-m-d');
        $t=$today->format('Y-m-d');
        $n=$today->modify('+1 day')->format('Y-m-d');
        $expired=due_job('Yesterday',$y);
        $keep=[due_job('Today',$t),due_job('Tomorrow',$n),due_job('Malformed','bad'),
            due_job('Impossible','2001-02-30'),due_job('Draft',$y,'draft'),due_job('Already',$y,'expired')];
        $missing=due_job('No date',$old);
        delete_post_meta($missing,'_job_expiry_date');
        $keep[]=$missing;
        $renewed=due_job('Renewed',$y);
        update_post_meta($renewed,'_job_expiry_date',$n);
        $keep[]=$renewed;
        $before=unchanged($keep);
        $r=Expiry::run();
        verify_alert($r['expired']===1 && !$r['failed'] && get_post_status($expired)==='expired');
        verify_alert(unchanged($keep)===$before);
        foreach($keep as $id) wp_delete_post($id,true);
        remove_filter('pre_option_timezone_string',$tz);
    }
    exit;
}
if($op==='batch'){
    $bad=[];
    for($j=0;$j<50;$j++) $bad[]=due_job('Invalid '.$j,'1999-02-30');
    $before=unchanged($bad);
    $ids=[];
    for($j=0;$j<51;$j++) $ids[]=due_job('Backlog '.$j,$old);
    foreach([50,1,0] as $round=>$count){
        check_run($count);
        foreach($ids as $j=>$id) verify_alert(get_post_status($id)===($round===0 && $j===50?'publish':'expired'));
    }
    verify_alert(unchanged($bad)===$before);
    foreach($bad as $id) wp_delete_post($id,true);
    exit;
}
if($op==='prime'){
    verify_alert(false===get_option(Expiry::CLAIM_OPTION));
    barrier('primed');
    $r=Expiry::run();
    verify_alert(!$r['claim_acquired'] && $r['reason']==='active_claim' && !$r['expired']);
    exit;
}
if($op==='hold' || $op==='renew-hold'){
    $first=due_job('First selected',$old);
    $second=due_job('Second selected',$old);
    verify_alert(get_post_meta($second,'_job_expiry_date',true)===$old);
    file_put_contents('/tmp/selected',(string)$second);
    add_action('transition_post_status',function($new,$previous,$post)use($first,$op){
        if($post->ID===$first && $new==='expired') barrier($op);
    },10,3);
    if($op==='hold') check_run(2);
    else check_run(1,1);
    exit;
}
if($op==='renew'){
    $id=(int)file_get_contents('/tmp/selected');
    verify_alert(get_post_status($id)==='publish' && update_post_meta($id,'_job_expiry_date',$future));
    exit;
}
if($op==='verify'){
    $id=(int)file_get_contents('/tmp/selected');
    verify_alert(get_post_status($id)==='publish' && get_post_meta($id,'_job_expiry_date',true)===$future);
    check_run(0);
    exit;
}
if(str_starts_with($op,'race-')){
    require __DIR__.'/expiry-race.php';
    exit;
}
require __DIR__.'/expiry-cron.php';
