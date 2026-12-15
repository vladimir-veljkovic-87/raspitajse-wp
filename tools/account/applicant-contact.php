<?php
if (PHP_SAPI!=='cli' || !is_file('/tmp/rs2715-disposable') || !defined('ABSPATH')) exit(2);
require_once ABSPATH.'wp-content/mu-plugins/raspitajse-account-privacy.php';
require_once ABSPATH.'wp-content/mu-plugins/raspitajse-applicant-view.php';
require_once ABSPATH.'wp-content/mu-plugins/raspitajse-first-contact.php';
require_once ABSPATH.'wp-content/plugins/wp-job-board-pro-wc-paid-listings/inc/class-contact-package.php';

(function($app,$foreign,$employer,$candidate,$other) {
    wp_set_current_user($employer);
    $before=business_state();
    check_access(!Raspitajse_Account_Access::directory(),'no directory');
    check_access(rs_contact_recipient($app)===$candidate,'own applicant without directory');
    check_access(!rs_contact_recipient($foreign),'another job');
    check_access(!rs_directory_contact_allowed($other),'independent candidate');
    check_access($before===business_state(),'no contact quota or notification writes');
    $cv=fixture_post('job_package',$employer,['_job_package_user_id'=>$employer,
        '_job_package_package_type'=>'cv_package','_job_package_cv_number_of_cv'=>2]);
    check_access(Raspitajse_Account_Access::directory() && !rs_directory_contact_allowed($other),'CV alone');
    wp_update_post(['ID'=>$cv,'post_status'=>'draft']);
    $contact=fixture_post('job_package',$employer,['_job_package_user_id'=>$employer,
        '_job_package_package_type'=>'contact_package','_job_package_contact_number_of_cv'=>2]);
    check_access(!Raspitajse_Account_Access::directory() && !rs_directory_contact_allowed($other),'contact alone');
    wp_update_post(['ID'=>$contact,'post_status'=>'draft']);
    foreach ([$candidate,$employer] as $account) {
        foreach (['_rs_closing'=>1,'user_account_status'=>'denied'] as $key=>$value) {
            update_user_meta($account,$key,$value);
            check_access(!rs_contact_recipient($app),'inactive participant');
            delete_user_meta($account,$key);
        }
    }
    $profile=get_post_meta($app,'_applicant_candidate_id',true);
    update_post_meta($app,'_applicant_candidate_id',get_user_meta($other,'candidate_id',true));
    check_access(!rs_contact_recipient($app),'wrong applicant author');
    update_post_meta($app,'_applicant_candidate_id',$profile);
    check_access(rs_contact_recipient($app)===$candidate,'restored link');
    wp_set_current_user(0);
    check_access(!rs_contact_recipient($app),'guest');
    echo "PASS applicant contact without directory, ownership, binding and inactive accounts\n";
})($apps[1],$apps[2],$users['employer1'],$users['candidate1'],$users['candidate2']);
