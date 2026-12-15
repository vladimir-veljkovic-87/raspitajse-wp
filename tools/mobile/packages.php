<?php
// CLI only, following site.php's disposable database and network checks.
if (PHP_SAPI!=='cli' || !defined('ABSPATH') || !is_file('/tmp/mobile-users') || !is_file('/tmp/rs2715-disposable')
    || glob('/sys/class/net/*')!==['/sys/class/net/lo']) exit(1);
use WP_Job_Board_Pro_Wc_Paid_Listings_Mixes as Paid;
$op=$argv[1];
$uid=json_decode(file_get_contents('/tmp/mobile-users'),true)[0][0];
wp_set_current_user($uid);
if (preg_match('/^(close|restore)([12])$/D',$op,$parts)) {
    $candidate=json_decode(file_get_contents('/tmp/mobile-users'),true)[(int)$parts[2]][0];
    if ($parts[1]==='close') update_user_meta($candidate,'_rs_closing',1);
    else delete_user_meta($candidate,'_rs_closing');
    exit;
}
$types=[
    'job'=>['job_package','create_user_package',['_jobs_limit'=>3,'_jobs_duration'=>30]],
    'contact'=>['contact_package','create_user_contact_package',['_contact_number_of_cv'=>2,'_contact_package_expiry_time'=>5]],
    'package'=>['cv_package','create_user_cv_package',['_cv_number_of_cv'=>2,'_cv_package_expiry_time'=>5]],
];
$plans=['basic'=>[], 'gold'=>['job'], 'platinum'=>['job','package','contact'],
    'diamond-base'=>['job'], 'diamond-extended'=>['job','package','contact']];
if (!isset($types[$op]) && !isset($plans[$op]) && !in_array($op,['expired','none'],true)) exit(1);
$ids=get_posts(['post_type'=>'job_package','post_status'=>'publish','fields'=>'ids','numberposts'=>-1]);
foreach ($ids as $id) {
    if ((int)get_post_meta($id,'_job_package_user_id',true)!==$uid || !wp_update_post(['ID'=>$id,'post_status'=>'draft'])) exit(2);
}
$grants=$plans[$op]??($op==='none'?[]:[$op==='expired'?'package':$op]);
foreach ($grants as $grant) {
    [$type,$method,$meta]=$types[$grant];
    $product=wp_insert_post(['post_type'=>'product','post_title'=>'Local '.$type,'post_status'=>'publish','meta_input'=>$meta]);
    if (!$product || is_wp_error(wp_set_object_terms($product,$type,'product_type'))) exit(4);
    $wc=wc_get_product($product);
    if (!$wc || !$wc->is_type($type)) exit(5);
    $id=Paid::$method($uid,$product,0);
    if (!$id || (int)get_post_meta($id,'_job_package_product_id',true)!==$product
        || get_post_meta($id,'_job_package_package_type',true)!==$type
        || (int)get_post_meta($id,'_job_package_user_id',true)!==$uid) exit(6);
    if ($op==='expired' && !wp_update_post(['ID'=>$id,'post_date'=>gmdate('Y-m-d H:i:s',time()-10*DAY_IN_SECONDS),'edit_date'=>true])) exit(7);
}
if ((bool)Raspitajse_Account_Access::directory()!==($op!=='expired' && in_array('package',$grants,true))) exit(8);
if ((bool)Paid::get_contact_packages_by_user($uid,true)!==in_array('contact',$grants,true)) exit(9);
if ((bool)Paid::get_packages_by_user($uid,true)!==in_array('job',$grants,true)) exit(10);
if (wp_job_board_pro_get_option('candidate_restrict_contact_info')!=='register_employer') exit(11);
echo "verified $op\n";
exit;
