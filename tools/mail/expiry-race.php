<?php
use Raspitajse_Communications_Job_Listing_Expiry as Expiry;
if (!defined('ABSPATH') || PHP_SAPI!=='cli' || !is_file('/tmp/rs2715-disposable')) exit(2);
[, $mode, $step]=explode('-',$op);
$path='/tmp/race-'.$mode;
$conn=$wpdb->get_var('SELECT CONNECTION_ID()');
function save_term($id,$date){
    $field=(object)['data_to_save'=>['post_ID'=>$id,'_job_expiry_date'=>$date]];
    verify_alert(false!==has_action('cmb2_save_field__job_expiry_date',['WP_Job_Board_Pro_Post_Type_Job_Listing','save_expiry_date']));
    do_action('cmb2_save_field__job_expiry_date',true,'updated',$field);
    verify_alert(get_post_meta($id,'_job_expiry_date',true)===$date);
}
if($step==='start'){
    $id=due_job('Guard '.$mode,$old);
    file_put_contents($path,json_encode([$id,$conn]));
}else{
    [$id,$other]=json_decode(file_get_contents($path),true);
    verify_alert($conn!==$other);
}
add_action('transition_post_status',function($new,$prev,$post)use($id,$path){
    if($post->ID===$id && $new==='expired' && $prev==='publish') file_put_contents($path.'.events','1',FILE_APPEND);
},1,3);
add_action('post_updated',function($post_id,$after,$before)use($id,$path){
    if($post_id===$id && $before->post_status==='publish' && $after->post_status==='expired'){
        verify_alert(get_post_status($id)==='expired');
        file_put_contents($path.'.updated','1',FILE_APPEND);
    }
},10,3);
if($step==='start'){
    $hit=false;
    add_filter('query',function($sql)use(&$hit,$wpdb,$mode){
        if(!$hit && preg_match('/^UPDATE +`?'.preg_quote($wpdb->posts,'/').'`?\s/i',$sql) && str_contains($sql,'expired')){
            $hit=true;
            barrier('write-'.$mode);
            if($mode==='error') return ''; // wpdb::query returns false.
        }
        return $sql;
    },PHP_INT_MAX);
    $r=Expiry::run();
    verify_alert($hit && $r['claim_acquired'] && $r['selected']===1);
    if($mode==='baseline'){
        verify_alert($r['expired']===1 && $r['claim_released']);
        exit;
    }
    if($mode==='renew') verify_alert(get_post_meta($id,'_job_expiry_date',true)===$future);
    if($mode==='withdraw') verify_alert(get_post_status($id)==='draft');
    verify_alert($r['claim_released']===($mode!=='lease'));
    verify_alert($r['expired']===(int)($mode==='first') && $r['failed']===(int)($mode==='error'));
    verify_alert($r['skipped']===(int)in_array($mode,['renew','withdraw','lease'],true));
    exit;
}
if($step==='change'){
    verify_alert(get_post_status($id)==='publish' && get_post_meta($id,'_job_expiry_date',true)===$old);
    verify_alert(get_option(Expiry::CLAIM_OPTION)!==false);
    if(in_array($mode,['baseline','renew'],true)){
        save_term($id,$future);
        verify_alert($wpdb->get_var($wpdb->prepare("SELECT meta_value FROM $wpdb->postmeta WHERE post_id=%d AND meta_key='_job_expiry_date'",$id))===$future);
    }elseif($mode==='withdraw'){
        verify_alert(wp_update_post(['ID'=>$id,'post_status'=>'draft','post_title'=>'Withdrawn'])===$id);
    }elseif($mode==='lease'){
        $lease=wp_json_encode(['token'=>wp_generate_uuid4(),'expires_at'=>time()+600]);
        verify_alert(update_option(Expiry::CLAIM_OPTION,$lease));
        file_put_contents($path.'.owner',hash('sha256',$lease));
    }else{
        $second=Expiry::run();
        verify_alert(!$second['claim_acquired'] && $second['reason']==='active_claim');
    }
    exit;
}
verify_alert($step==='verify');
$expired=in_array($mode,['first','baseline'],true);
$status=$expired?'expired':($mode==='withdraw'?'draft':'publish');
$term=in_array($mode,['renew','baseline'],true)?$future:$old;
verify_alert(get_post_status($id)===$status && get_post_meta($id,'_job_expiry_date',true)===$term);
verify_alert(get_post($id)->post_title===($mode==='withdraw'?'Withdrawn':'Guard '.$mode));
$lease=get_option(Expiry::CLAIM_OPTION);
if($mode==='lease'){
    verify_alert(hash('sha256',$lease)===file_get_contents($path.'.owner'));
    verify_alert(delete_option(Expiry::CLAIM_OPTION));
}else verify_alert($lease===false);
if($mode==='first'){
    save_term($id,$future);
    verify_alert(get_post_status($id)==='expired');
    check_run(0);
}
foreach(['.events','.updated'] as $suffix){
    verify_alert($expired?file_get_contents($path.$suffix)==='1':!file_exists($path.$suffix));
}
verify_alert(unchanged($protected)===$hash);
wp_delete_post($id,true);
