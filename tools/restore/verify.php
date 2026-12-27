<?php
use Raspitajse_Communications_Employer_Job_Expiry_Notification as Notice;
use WP_Job_Board_Pro_Wc_Paid_Listings_Mixes as Paid;
if(getenv('PHASE')!=='restore'||!defined('ABSPATH')) exit(2);
$f=get_option('rs_restore_fixture');
proof(is_array($f));
extract($f,EXTR_SKIP);
[$owner,$employer]=$users[0];
[$author,$candidate]=$users[1];
if(PHP_SAPI==='cli'){
    proof(get_stylesheet()==='superio-child' && wp_get_environment_type()==='local');
    proof(Raspitajse_Account_Access::job(true,$job)===false);
    wp_set_current_user($owner);
    proof(Raspitajse_Account_Access::job(true,$job) && Raspitajse_Communications_Candidate_Application_Tracking::actor_can_manage($owner,$app));
    proof($times===array_map('wp_next_scheduled',$hooks));
    proof(Notice::read_state($job)['status']==='delivered' && Notice::read_state($job)['expiry_date']===$due);
    proof(get_post_type($alert)==='job_alert' && (int)get_post_field('post_author',$alert)===$author
        && (int)get_post_meta($alert,'_job_alert_candidate_id',true)===$candidate);
    proof((int)get_post_field('post_author',$job)===$owner && (int)get_post_meta($job,'_job_employer_posted_by',true)===$employer);
    proof((int)get_post_field('post_author',$app)===$author && (int)get_post_meta($app,'_applicant_job_id',true)===$job
        && (int)get_post_meta($app,'_applicant_candidate_id',true)===$candidate && get_post_meta($app,'_applicant_cv_file_id',true)===[$cv]);
    inspect_orders($records,$users);
    proof($oid===$records[0][0] && $product===$records[0][1]);
    $order=wc_get_order($oid);
    proof($order && !$order->is_paid() && $order->get_customer_id()===$owner && $order->has_status('pending'));
    proof(array_values($order->get_items())[0]->get_product_id()===$product);
    wp_set_current_user($owner);
    proof((int)get_post_meta($package,'_job_package_order_id',true)===$oid
        && (int)get_post_meta($package,'_job_package_product_id',true)===$product
        && (int)get_post_meta($package,'_job_package_user_id',true)===$owner && Paid::get_packages_by_user($owner,true));
    wp_set_current_user($users[3][0]);
    proof(!Paid::get_packages_by_user($users[3][0],true));
    proof(get_post_thumbnail_id($employer)===$logo && !get_attached_file($cv));
    file_put_contents('/tmp/dry/urls',json_encode([wp_get_attachment_url($logo),add_query_arg('object',$app,wp_get_attachment_url($cv))]));
    exit;
}
if($uri==='/login' && $_SERVER['REQUEST_METHOD']==='POST'){
    $i=(int)$_POST['actor'];
    $u=wp_signon(['user_login'=>'fixture'.$i,'user_password'=>$_POST['password'],'remember'=>false],false);
    proof(!is_wp_error($u) && $u->ID===$users[$i][0]);
    echo 'ok';
    exit;
}
if($uri==='/me'){
    echo (string)get_current_user_id();
    exit;
}
if(isset($_GET['rs_document'])) do_action('template_redirect');
http_response_code(404);
