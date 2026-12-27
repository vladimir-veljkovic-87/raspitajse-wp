<?php
use Raspitajse_Scheduler_Health as Health;
use Raspitajse_Communications_Candidate_Job_Alert_Evaluator as Alerts;
use Raspitajse_Communications_Job_Listing_Expiry as Expiry;
use Raspitajse_Communications_Employer_Job_Expiry_Notification as Notice;
if (!defined('ABSPATH') || PHP_SAPI!=='cli' || !is_file('/tmp/rs2715-disposable')) exit(2);
$jobs=[Alerts::HOOK,Alerts::CONTINUATION_HOOK,Notice::HOOK,Expiry::HOOK];
function health_row($hook){
    global $wpdb;
    $r=$wpdb->get_row($wpdb->prepare("SELECT option_value,autoload FROM $wpdb->options WHERE option_name=%s",'rs_health_'.$hook));
    verify_alert($r && $r->autoload==='no' && strlen($r->option_value)<512 && !str_contains($r->option_value,'PRIVATE'));
    $value=json_decode($r->option_value,true);
    verify_alert(array_keys($value)===['at','success','state','counts']);
    return $value;
}
$observe=Expiry::HOOK.'_observation';
$empty=['selected'=>0,'skipped'=>0,'expired'=>0,'failed'=>0,'claim_acquired'=>true,'claim_released'=>true];
$error=array_replace($empty,['failed'=>1,'reason'=>'PRIVATE']);
if($op==='health-writer'){
    $paused=false;
    add_filter('query',function($sql)use(&$paused){
        if(!$paused && str_starts_with($sql,'UPDATE') && str_contains($sql,'rs_health_')){
            $paused=true;
            touch('/tmp/health-ready');
            $until=microtime(true)+15;
            while(!file_exists('/tmp/go-health')){
                verify_alert(microtime(true)<$until);
                usleep(10000);
            }
        }
        return $sql;
    });
    do_action($observe,$empty);
    verify_alert($paused);
    exit;
}
if($op==='health-error'){
    do_action($observe,$error);
    exit;
}
if($op==='health-race'){
    $r=health_row(Expiry::HOOK);
    verify_alert($r['state']==='error' && $r['success']>0 && $r['success']<$r['at']);
    exit;
}
require_once ABSPATH.'wp-admin/includes/plugin.php';
global $submenu,$admin_page_hooks;
$submenu=[];
$admin_page_hooks=['tools.php'=>'tools'];
$deny=static function(){
    return static function($message,$title,$args){
        throw new RuntimeException('denied',$args['response']);
    };
};
add_filter('wp_die_handler',$deny);
foreach([0,$users[0][0],$users[1][0]] as $uid){
    wp_set_current_user($uid);
    Health::menu();
    verify_alert(!$submenu && !current_user_can('manage_options'));
    try {
        Health::render();
        verify_alert(false);
    }catch(RuntimeException $e){
        verify_alert($e->getCode()===403);
    }
}
remove_filter('wp_die_handler',$deny);
$admin=wp_insert_user(['user_login'=>'monitorfixture','user_pass'=>wp_generate_password(),'role'=>'administrator']);
verify_alert(!is_wp_error($admin));
wp_set_current_user($admin);
Health::menu();
verify_alert(current_user_can('manage_options') && count($submenu['tools.php'])===1);
function screen_health(){
    global $jobs;
    $actions=array_map('did_action',$jobs);
    $before=_get_cron_array();
    $writes=0;
    $audit=function($sql)use(&$writes){
        if(preg_match('/^\s*(UPDATE|INSERT|REPLACE|DELETE)/i',$sql)) $writes++;
        return $sql;
    };
    add_filter('query',$audit);
    ob_start();
    Health::render();
    $html=ob_get_clean();
    remove_filter('query',$audit);
    verify_alert(!$writes && $before===_get_cron_array() && $actions===array_map('did_action',$jobs));
    verify_alert(str_contains($html,wp_timezone_string()) && !str_contains($html,'PRIVATE') && !str_contains($html,'<form'));
    return $html;
}
if($op==='health-real'){
    foreach($jobs as $hook) verify_alert(health_row($hook)['success']>0);
    verify_alert(health_row(Alerts::HOOK)['counts']['processed']===20);
    verify_alert(health_row(Alerts::CONTINUATION_HOOK)['counts']['processed']===1);
    verify_alert(health_row(Notice::HOOK)['state']==='empty');
    verify_alert(health_row(Expiry::HOOK)['state']==='empty');
    verify_alert(str_contains(screen_health(),'Obrađeno: 20'));
}
foreach($jobs as $hook) delete_option('rs_health_'.$hook);
verify_alert(substr_count(screen_health(),'Nema dokaza')===4);
$at=wp_next_scheduled(Alerts::HOOK);
verify_alert($at && wp_unschedule_event($at,Alerts::HOOK));
verify_alert(str_contains(screen_health(),'Nedostaje satni raspored'));
verify_alert(wp_schedule_event(time()-1000,'hourly',Alerts::HOOK));
verify_alert(str_contains(screen_health(),'Termin kasni'));
do_action($observe,$empty);
verify_alert(str_contains(screen_health(),'Uspešno bez dospelih'));
$success=health_row(Expiry::HOOK)['success'];
do_action($observe,array_replace($empty,['reason'=>'active_claim','claim_acquired'=>false,'claim_released'=>false]));
verify_alert(str_contains(screen_health(),'Preskok zbog zaključavanja'));
do_action($observe,$error);
verify_alert(health_row(Expiry::HOOK)['success']===$success && str_contains(screen_health(),'Greška pri obradi'));
do_action($observe,$empty);
verify_alert(health_row(Expiry::HOOK)['state']==='empty');
for($i=0;$i<60;$i++){
    do_action(Alerts::HOOK.'_observation',['processed'=>1,'errors'=>0,'outcomes'=>[
        ['alert_id'=>987654321,'outcome'=>'PRIVATE','message'=>str_repeat('PRIVATE',500)]],
        'email'=>'PRIVATE','token'=>'PRIVATE']);
}
$a=health_row(Alerts::HOOK);
$stale=$a;
$stale['at']-=4600*1000000;
$key='rs_health_'.Alerts::HOOK;
$wpdb->update($wpdb->options,['option_value'=>wp_json_encode($stale)],['option_name'=>$key]);
verify_alert(str_contains(screen_health(),'Nema prolaza više od 75 minuta'));
$wpdb->update($wpdb->options,['option_value'=>wp_json_encode($a)],['option_name'=>$key]);
verify_alert($a['state']==='error' && $a['counts']===['processed'=>1,'errors'=>1,'delivered'=>0,'locked'=>0]);
do_action(Alerts::HOOK.'_observation',['processed'=>987654321,'errors'=>0]);
verify_alert(health_row(Alerts::HOOK)===$a);
screen_health();
$attempted=false;
$fault=function($sql)use(&$attempted){
    if(str_contains($sql,'rs_health_')){
        $attempted=true;
        throw new RuntimeException('isolated');
    }
    return $sql;
};
add_filter('query',$fault);
add_filter('pre_option_timezone_string',fn()=>'Etc/GMT-12');
$result=Notice::run();
remove_filter('query',$fault);
verify_alert($attempted && !$result['failed'] && !$result['delivered']);
delete_option('rs_health_'.Expiry::HOOK);
do_action($observe,$error);
verify_alert(health_row(Expiry::HOOK)['success']===0);
