<?php
if(!defined('DISABLE_WP_CRON') || !DISABLE_WP_CRON || !is_file('/tmp/rs2715-disposable')) exit(2);
function blocked_restore(){
    file_put_contents('/tmp/dry/blocked',current_filter().PHP_EOL,FILE_APPEND);
    throw new RuntimeException('unavailable');
}
foreach(['woocommerce_pre_payment_complete','woocommerce_payment_complete','woocommerce_before_pay_action',
    'woocommerce_checkout_order_processed','woocommerce_custom_orders_table_background_sync','pre_wp_mail','action_scheduler_run_queue','action_scheduler_before_execute',
    'raspitajse_candidate_job_alert_evaluator','raspitajse_candidate_job_alert_evaluator_continue',
    'raspitajse_employer_job_expiry_notice_evaluator','raspitajse_job_listing_expiry_evaluator'] as $event)
    $GLOBALS['wp_filter'][$event][PHP_INT_MIN][]=['function'=>'blocked_restore','accepted_args'=>0];
fixture_filter('action_scheduler_allow_async_request_runner',fn()=>false);
// No checkout notification dispatch during synthetic source construction.
if(getenv('PHASE')==='capture') fixture_filter('woocommerce_email_actions',fn()=>[]);
fixture_filter('woocommerce_available_payment_gateways',fn()=>[]);
fixture_filter('pre_schedule_event',fn($pre,$event)=>getenv('PHASE')==='capture' && in_array($event->hook,[
    'raspitajse_candidate_job_alert_evaluator','raspitajse_employer_job_expiry_notice_evaluator',
    'raspitajse_job_listing_expiry_evaluator'],true)?$pre:false,2);
if(getenv('PHASE')==='capture') fixture_filter('plugins_loaded',static function(){ WC_Install::create_tables(); });
function proof($condition){
    if(!$condition){
        $f=debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS,1)[0];
        file_put_contents('/tmp/dry/check',(string)$f['line']);
        exit(3);
    }
}
