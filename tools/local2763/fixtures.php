<?php
if(PHP_SAPI!=='cli'||is_file('/data/ready'))exit(1);
$_SERVER['HTTP_HOST']='127.0.0.1:8080';
$_SERVER['REQUEST_URI']='/';
$_SERVER['DOCUMENT_ROOT']='/data/www';
require '/data/www/wp-load.php';
WC_Install::create_tables();
WP_Job_Board_Pro_User::add_user_roles();
remove_action('user_register',['WP_Job_Board_Pro_User','registration_save'],10);
remove_action('save_post',['WP_Job_Board_Pro_User','auto_generate_user'],100);
$pw=json_decode(file_get_contents('/data/accounts'));
foreach(['employer'=>'poslodavac','candidate'=>'kandidat'] as $type=>$name){
    $user=wp_insert_user(['user_login'=>$name,'user_email'=>$name.'@example.invalid','display_name'=>ucfirst($name),'role'=>'wp_job_board_pro_'.$type,'user_pass'=>$pw[$type==='employer'?1:2]]);
    if(is_wp_error($user))exit(4);
    $profile=wp_insert_post(['post_title'=>ucfirst($name),'post_type'=>$type,'post_status'=>'publish','post_author'=>$user,'meta_input'=>['_'.$type.'_user_id'=>$user]]);
    if(!$profile)exit(5);
    update_user_meta($user,$type.'_id',$profile);
    if($type==='employer'){ $owner=$user;$company=$profile; }
    else update_post_meta($profile,'_candidate_email',$name.'@example.invalid');
}
wp_set_current_user($owner);
$group=wp_insert_term('Tehnika','job_listing_category');
$pos=wp_insert_term('Projektant','job_listing_category',['parent'=>$group['term_id']]);
foreach(['title','description','apply_type'] as $key)$fields[]=['type'=>'_job_'.$key,'show_in_submit_form'=>1,'label'=>$key];
update_option(WP_Job_Board_Pro_Fields_Manager::get_custom_fields_key('_job_'),$fields);
$job=wp_insert_post(['post_type'=>'job_listing','post_title'=>'Projektant u Beogradu','post_author'=>$owner,'post_status'=>'publish',
'post_content'=>'Ogledni oglas za lokalno testiranje. Rad na razvoju projekata u malom timu.',
'tax_input'=>['job_listing_category'=>[$pos['term_id']]],'meta_input'=>['_job_employer_posted_by'=>$company,'_job_apply_type'=>'internal','_job_filled'=>'0','_raspitajse_workers_needed'=>1]]);
if(!$job||get_post_status($job)!=='publish')exit(6);
wp_set_object_terms($job,[(int)$pos['term_id']],'job_listing_category');
wp_set_current_user(1);
$nav='<nav><a href="/">Početna</a> · <a href="/?post_type=job_listing&amp;p='.$job.'">Ogledni oglas</a>';
$pages=['pristup'=>'login','objavi'=>'submission','prijave'=>'job_applicants','poruke'=>'messages','user-dashboard'=>'user_dashboard','odjava'=>'logout'];
foreach($pages as $slug=>$tag)$nav.=' · <a href="/?pagename='.$slug.'">'.ucfirst($slug).'</a>';
$nav.='</nav>';
foreach(['pocetna'=>'']+$pages as $slug=>$tag){
    $body=$tag?'['.($tag==='messages'?'wp_private_message_dashboard':'wp_job_board_pro_'.$tag).']':'<h2>Raspitajse · lokalni razvoj</h2><p>Projektant u Beogradu — otvorite ogledni oglas ili se prijavite preko stranice Pristup.</p>';
    $page=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>ucfirst($slug),'post_name'=>$slug,'post_content'=>$nav."\n\n".$body]);
    if(!$page)exit(7);
    if(!$tag){update_option('page_on_front',$page);update_option('show_on_front','page');}
}
if(!wp_mail('test@example.invalid','Provera lokalne pošte','Poruka je zadržana u lokalnom sandučetu.'))exit(8);
