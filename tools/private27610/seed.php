<?php
if (PHP_SAPI!=='cli' || __DIR__!=='/kit' || glob('/sys/class/net/*')!==['/sys/class/net/lo']) exit(2);
define('WP_INSTALLING',true);
$_SERVER['HTTP_HOST']='stage.raspitajse.com';
$_SERVER['HTTPS']='on';
$_SERVER['REQUEST_URI']='/';
require '/www/wp-load.php';
require_once ABSPATH.'wp-admin/includes/upgrade.php';
if (is_blog_installed()) exit(3);
$pw=bin2hex(random_bytes(24));
wp_install('Raspitajse demo','operator','office@example.invalid',false,'',$pw);
wp_installing(false);
file_put_contents('/private/login',$pw);
wp_create_user('reader',bin2hex(random_bytes(24)),'reader@example.invalid');
update_option('template','demo');
update_option('stylesheet','demo');
update_option('timezone_string','Europe/Belgrade');
update_option('blog_public',0);
update_option('users_can_register',0);
function insert_demo($type,$title,$slug,$body='') {
    $id=wp_insert_post(['post_type'=>$type,'post_status'=>'publish','post_name'=>$slug,
        'post_title'=>$title,'post_content'=>$body],true);
    if(is_wp_error($id)) exit(4);
    return $id;
}
$home=insert_demo('page','Početna','pocetna');
$jobs=insert_demo('page','Poslovi','poslovi');
update_option('page_on_front',$home);
update_option('show_on_front','page');
require '/demo-data.php';
for($i=0;$i<50;$i++){
    [$title,$text,$city,,,$end]=details764($i,current_time('Y-m-d'));
    $id=insert_demo('job_listing',$title,'primer-'.($i+1),$text);
    update_post_meta($id,'_job_expiry_date',$end);
    if(is_wp_error(wp_set_object_terms($id,$city,'job_listing_location'))) exit(5);
}
update_option('active_plugins',['raspitajse-job-search/raspitajse-job-search.php','raspitajse-home/raspitajse-home.php']);
file_put_contents('/private/pages',json_encode(['RS_PREVIEW_HOME_ID'=>$home,'RS_PREVIEW_JOBS_ID'=>$jobs]));
if(wp_mail('demo@example.invalid','demo','demo')!==false
   || !is_wp_error(wp_remote_get('https://example.invalid/'))
   || wp_schedule_single_event(time()+60,'demo_no_run')!==false
   || wp_next_scheduled('demo_no_run') || function_exists('mail') || function_exists('fsockopen')
   || wp_is_file_mod_allowed('plugin') || wp_using_ext_object_cache()) exit(7);
echo 'PASS mail denied, HTTP denied, scheduling denied, file mods disabled'.PHP_EOL;
