<?php
if ( PHP_SAPI !== 'cli' || ! is_file('/tmp/rs2715-disposable') ) { exit(2); }
ob_start();
require __DIR__.'/access.php';
require $plugins.'wp-private-message/includes/class-private-message.php';
require $plugins.'wp-private-message/includes/class-mixes.php';
require $plugins.'wp-job-board-pro/includes/class-image.php';
require ABSPATH.'wp-content/mu-plugins/raspitajse-private.php';
require __DIR__.'/applicant-contact.php';
require_once ABSPATH.'wp-admin/includes/file.php';
use Raspitajse_Private as Privacy;
use WP_Private_Message_Message as Messages;
$_SERVER['DOCUMENT_ROOT'] = ABSPATH;
define('RASPITAJSE_PRIVATE_DIR','/tmp/rs-documents');
wp_set_current_user($users['candidate1']);
$file = ['name'=>'PRIVATE-source.txt','type'=>'text/plain','size'=>16,'error'=>0];
$wp_job_board_pro_uploading_file = '_candidate_cv_attachment';
check_access(!empty(apply_filters('wp_handle_upload_prefilter',$file)['error']), 'missing storage');
mkdir(RASPITAJSE_PRIVATE_DIR,0700);
check_access(!empty(Privacy::prepare(array_replace($file,['name'=>'bad.php']),'cv',1)['error']), 'bad type');
check_access(!empty(Privacy::prepare(array_replace($file,['size'=>wp_max_upload_size()+1]),'cv',1)['error']), 'oversize');
function document_fixture($scope,$object) {
    global $file;
    $input = $file;
    $input['tmp_name'] = tempnam('/tmp','source');
    file_put_contents($input['tmp_name'],'PRIVATE-'.$scope);
    $input['size'] = filesize($input['tmp_name']);
    if ($scope === 'message') {
        $GLOBALS['wp_job_board_pro_uploading_file'] = '';
        add_filter('wp_handle_upload_prefilter',$filter = Privacy::message_filter($object),PHP_INT_MAX);
    }
    $input = $scope === 'application' ? Privacy::prepare($input,$scope,$object) : apply_filters('wp_handle_upload_prefilter',$input);
    if (isset($filter)) { remove_filter('wp_handle_upload_prefilter',$filter,PHP_INT_MAX); }
    $result = wp_handle_sideload($input,['test_form'=>false]);
    check_access(isset($result['url']) && !str_contains($result['url'],'source'), 'upload '.$scope);
    $id = WP_Job_Board_Pro_Image::create_attachment($result['url'],$scope==='message'?$object:0);
    check_access(get_post_meta($id,'_rs_document',true)[2] === $object, 'bound '.$scope);
    check_access(!get_attached_file($id) && !file_exists(wp_upload_dir()['path'].'/'.$input['name'])
        && !file_exists(wp_upload_dir()['basedir'].'/rs-protected/'.$input['name']), 'private only');
    return $id;
}
function private_denied($call) {
    $mail = $GLOBALS['rs2715_transports']['mail'];
    $caught = false;
    $body = denied_access(static function () use ($call,&$caught) {
        try { $call(); } catch (AccessStop $error) { $caught = true; }
    });
    check_access($caught && $body === '' && $mail === $GLOBALS['rs2715_transports']['mail'], 'private denial');
}
function download_check($id,$context,$expected) {
    if (!$expected) { private_denied(fn()=>Privacy::download($id,$context)); return; }
    ob_start();
    Privacy::download($id,$context);
    check_access(ob_get_clean() === 'PRIVATE-'.$expected, 'bytes '.$expected);
}
$message = fixture_post('private_message',$users['candidate1'],['_sender'=>$users['candidate1'],'_recipient'=>$users['employer1']]);
$other = fixture_post('private_message',$users['candidate2'],['_sender'=>$users['candidate2'],'_recipient'=>$users['employer2']]);
$c = $profiles['candidate1'];
$cv = document_fixture('cv',$c);
$appfile = document_fixture('application',$c);
$emailfile = document_fixture('application',$c);
$msgfile = document_fixture('message',$message);
check_access(str_contains(wp_get_attachment_url($msgfile),'object='.$message),'message context');
update_post_meta($c,'_candidate_cv_attachment',[$cv=>wp_get_attachment_url($cv),$appfile=>wp_get_attachment_url($appfile)]);
update_post_meta($apps[1],'_applicant_cv_file_id',[$appfile]);
$wp_job_board_pro_uploading_file = '_candidate_logo';
$image = ['name'=>'photo.png','type'=>'image/png','size'=>128,'error'=>0];
check_access(apply_filters('wp_handle_upload_prefilter',$image)===$image && wp_upload_dir()['path']!==RASPITAJSE_PRIVATE_DIR,'public photo');
echo "PASS private storage, type, size, no static copy and public image routing\n";
foreach ($users as $name=>$uid) {
    wp_set_current_user($uid);
    $member = in_array($name,['candidate1','employer1'],true);
    $list = wp_list_pluck(Messages::get_list_messages([])->posts,'ID');
    check_access(in_array($message,$list,true)===$member && in_array($other,$list,true)===in_array($name,['candidate2','employer2'],true), 'thread list '.$name);
    download_check($cv,0,$name==='candidate1'?'cv':false);
    download_check($appfile,$apps[1],$member?'application':false);
    download_check($msgfile,$message,$member?'message':false);
    download_check($msgfile,$other,false);
    $_POST = ['message_id'=>$message,'parent'=>$message];
    foreach (['choose_message','reply_message','replied_loadmore','delete_message'] as $op) {
        $hook = 'wp_ajax_wp_private_message_'.$op;
        if (!$member) { private_denied(fn()=>do_action($hook)); }
        else { check_access(Privacy::participant($message,true),'member'); }
    }
    if (!$member) {
        $_GET = ['file_id'=>$appfile,'download_key'=>base64_encode('download-file-'.$appfile)];
        private_denied(fn()=>do_action('wjbp_ajax_wp_job_board_pro_ajax_download_cv'));
    }
    echo "PASS $name list, participant, CV, application and message bytes/denials\n";
}
wp_set_current_user($users['employer1']);
download_check($appfile,$apps[2],false);
download_check($emailfile,0,false);
wp_set_current_user($users['candidate1']);
do_action('wp-job-board-pro-after-apply-email-send',['job'=>get_post($jobs[1]),'cv_file_url'=>home_url('/?file_id='.$emailfile)]);
wp_set_current_user($users['employer1']);
download_check($emailfile,0,'application');
wp_set_current_user($users['employer2']);
download_check($emailfile,0,false);
echo "PASS simulated email application hook and actual job ownership\n";
$pkg = fixture_post('job_package',get_current_user_id(),['_job_package_user_id'=>get_current_user_id(),
    '_job_package_package_type'=>'cv_package','_job_package_cv_number_of_cv'=>1,'_job_package_cv_package_expiry_time'=>5]);
download_check($appfile,0,false);
download_check($msgfile,$message,false);
$visible = apply_filters('wp-job-board-pro-get-display-candidate-cv_attachment',get_post_meta($c,'_candidate_cv_attachment',true),$c);
check_access(array_keys($visible)===[$cv],'visible CV only');
download_check($cv,0,'cv');
check_access((int)get_post_meta($pkg,'_job_package_cv_viewed_count_nb',true)===1,'quota');
download_check($cv,0,'cv');
wp_update_post(['ID'=>$pkg,'post_date'=>gmdate('Y-m-d H:i:s',time()-10*DAY_IN_SECONDS),'edit_date'=>true]);
download_check($cv,0,false);
echo "PASS package scope, quota and expiry\n";
wp_set_current_user($users['candidate1']);
$_POST = ['current__candidate_cv_attachment'=>[wp_get_attachment_url($cv)]];
do_action('wp-job-board-pro-process-resume-before-change',$c);
check_access($_POST['current__candidate_cv_attachment']===[$cv],'profile URL resolution');
wp_set_current_user($users['candidate2']);
private_denied(fn()=>do_action('wp-job-board-pro-process-resume-before-change',$profiles['candidate2']));
$_POST = ['apply_cv_id'=>$cv];
private_denied(fn()=>do_action('wjbp_ajax_wp_job_board_pro_ajax_apply_internal'));
$_GET = ['post_id'=>$c];
private_denied(fn()=>do_action('wjbp_ajax_wp_job_board_pro_ajax_download_resume_cv'));
wp_set_current_user($users['candidate1']);
require $plugins.'wp-job-board-pro/includes/class-mpdf.php';
remove_action('wjbp_ajax_wp_job_board_pro_ajax_download_resume_cv',['WP_Job_Board_Pro_Candidate','process_download_resume_cv']);
do_action('wjbp_ajax_wp_job_board_pro_ajax_download_resume_cv');
check_access(str_starts_with(WP_Job_Board_Pro_Mpdf::mpdf_getcachedir(),RASPITAJSE_PRIVATE_DIR.'/'),'private PDF cache');
echo "PASS resume routing, profile URL and foreign CV rejection\n";
file_put_contents('/tmp/rs-thread.json',wp_json_encode([$message,$other,$users['employer1'],$users['candidate1']]));
$httpJob = fixture_post('job_listing',$users['employer1'],['_job_employer_posted_by'=>$profiles['employer1']]);
$httpThread = fixture_post('private_message',$users['candidate1'],['_sender'=>$users['candidate1'],'_recipient'=>$users['employer1']]);
file_put_contents('/tmp/rs-http.json',wp_json_encode([$users,$profiles,$httpJob,$httpThread]));
ob_end_flush();
wp_set_current_user($users['admin']);
if (!defined('WP_ADMIN')) { define('WP_ADMIN',true); }
$_REQUEST = $_GET = ['application_id'=>$apps[1],'file_id'=>$appfile,
    '_wpnonce'=>wp_create_nonce('rs_application_document_'.$apps[1].'_'.$appfile)];
remove_action('shutdown','wp_ob_end_flush_all',1);
ob_start();
register_shutdown_function(static function () {
    check_access(ob_get_clean()==='PRIVATE-application','admin bytes');
    echo "PASS dedicated admin application download\n";
});
do_action('admin_post_rs_application_document');
