<?php
if(PHP_SAPI!=='cli'||glob('/sys/class/net/*')!==['/sys/class/net/lo'])exit(2);
$_SERVER['REQUEST_URI']='/';
$_SERVER['HTTP_HOST']='127.0.0.1:8080';
$_SERVER['DOCUMENT_ROOT']='/data/www';
require '/data/www/wp-load.php';
foreach(['urednik','poslodavac','kandidat'] as $i=>$login){
 $user=get_user_by('login',$login);
 if(!$user||!wp_check_password(json_decode(file_get_contents('/data/accounts'))[$i],$user->user_pass))exit(3);
}
foreach(['post'=>'Sačuvano 2763','job_listing'=>'Projektant u Beogradu','attachment'=>'lokalno2763'] as $type=>$name){
 $id=$wpdb->get_var($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE post_type=%s AND post_title=%s",$type,$name));
 if(!$id||($type==='attachment'&&!is_file(get_attached_file($id))))exit(4);
}
if(!glob('/box/*.json')||!DISABLE_WP_CRON||wp_using_ext_object_cache()||!is_wp_error(wp_remote_get('https://example.invalid')))exit(5);
echo "PASS restored accounts, post, job, upload, mailbox and isolation\n";
