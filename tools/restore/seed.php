<?php
use Raspitajse_Communications_Employer_Job_Expiry_Notification as Notice;
use WP_Job_Board_Pro_Wc_Paid_Listings_Mixes as Paid;
if(PHP_SAPI!=='cli'||getenv('PHASE')!=='capture'||!defined('ABSPATH')) exit(2);
foreach([0,1,3] as $i) wp_set_password(getenv('RS_TEST_NONCE'),$users[$i][0]);
[$owner,$employer]=$users[0];
[$author,$candidate]=$users[1];
wp_set_current_user($owner);
$job=wp_insert_post(['post_type'=>'job_listing','post_author'=>$owner,'post_status'=>'publish','post_title'=>'Example',
    'meta_input'=>['_job_employer_posted_by'=>$employer,'_job_apply_type'=>'internal']]);
$due=current_datetime()->modify('+1 day')->format('Y-m-d');
update_post_meta($job,'_job_expiry_date',$due);
$now=gmdate('Y-m-d H:i:s');
// Simulate historical confirmation without sending anything.
update_post_meta($job,Notice::META_STATE,['schema_version'=>1,'expiry_date'=>$due,'status'=>'delivered','attempt_count'=>1,
    'last_attempt_gmt'=>$now,'next_retry_gmt'=>'','delivered_at_gmt'=>$now,'failure_code'=>'']);
$product=wp_insert_post(['post_type'=>'product','post_title'=>'Local','post_status'=>'publish','meta_input'=>['_jobs_limit'=>3,'_jobs_duration'=>30]]);
wp_set_object_terms($product,'job_package','product_type');
$wc=wc_get_product($product);
proof($wc && $wc->is_type('job_package'));
$records=make_orders($users,$product);
inspect_orders($records,$users);
$oid=$records[0][0];
proof(!Paid::get_packages_by_user($owner,true) && !Paid::get_packages_by_user($users[3][0],true));
$package=Paid::create_user_package($owner,$product,$oid);
proof($package && Paid::get_packages_by_user($owner,true));
wp_set_current_user($author);
$alert=wp_insert_post(['post_type'=>'job_alert','post_author'=>$author,'post_status'=>'publish','post_title'=>'Example',
    'meta_input'=>['_job_alert_candidate_id'=>$candidate,'_job_alert_email_frequency'=>'daily','_job_alert_alert_query'=>['filter-title'=>'Example']]]);
require_once ABSPATH.'wp-admin/includes/file.php';
$tmp=tempnam('/tmp/dry','cv');
file_put_contents($tmp,bin2hex(random_bytes(32)));
$file=Raspitajse_Private::prepare(['name'=>'sample.txt','tmp_name'=>$tmp,'type'=>'text/plain','size'=>64,'error'=>0],'application',$candidate);
$result=wp_handle_sideload($file,['test_form'=>false]);
proof(isset($result['url']));
$cv=WP_Job_Board_Pro_Image::create_attachment($result['url'],0);
proof($cv && get_post_meta($cv,'_rs_document',true)[2]===$candidate);
$app=wp_insert_post(['post_type'=>'job_applicant','post_status'=>'publish','post_author'=>$author,'post_title'=>'Synthetic',
    'meta_input'=>['_applicant_job_id'=>$job,'_applicant_candidate_id'=>$candidate,'_applicant_cv_file_id'=>[$cv]]]);
proof($job && $app && $alert && $logo);
$hooks=['raspitajse_candidate_job_alert_evaluator',Notice::HOOK,'raspitajse_job_listing_expiry_evaluator'];
$times=array_map('wp_next_scheduled',$hooks);
proof(!in_array(false,$times,true));
add_option('rs_restore_fixture',compact('records','users','job','app','cv','logo','package','oid','product','alert','hooks','times','due'),'','no');
file_put_contents('/tmp/dry/versions',json_encode([$wp_version,WC_VERSION,PHP_VERSION,get_stylesheet(),wp_get_theme()->get('Version'),
    get_file_data(WP_PLUGIN_DIR.'/wp-job-board-pro/wp-job-board-pro.php',['v'=>'Version'])['v']]));
