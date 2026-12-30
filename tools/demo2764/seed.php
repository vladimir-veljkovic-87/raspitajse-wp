<?php
if(PHP_SAPI!=='cli'||!is_file('/data/ready')||glob('/sys/class/net/*')!==['/sys/class/net/lo'])exit(2);
require __DIR__.'/data.php';
function must($ok,$label){
 if(!$ok||($ok instanceof WP_Error)){fwrite(STDERR,"STOP $label\n");exit(3);}
}
$mode=$argv[1]??'';
$trial=is_file('/tmp/trial764');
must($trial||in_array($mode,['apply','check','finish'],true),'mode');
$_SERVER['HTTP_HOST']='127.0.0.1:8080';
$_SERVER['REQUEST_URI']='/';
$_SERVER['DOCUMENT_ROOT']='/data/www';
require '/data/www/wp-load.php';
must(wp_get_environment_type()==='local'&&DISABLE_WP_CRON&&WP_HTTP_BLOCK_EXTERNAL&&DB_NAME==='localwp'&&home_url()==='http://127.0.0.1:8080'&&!wp_using_ext_object_cache(),'target');
must($wpdb->get_var("SELECT GET_LOCK('rs764',0)")==1,'lock');
function marked($id,$key){
 must($id,'insert '.$key);
 must(add_post_meta($id,'_rs764',$key,true),'mark '.$key);
 return $id;
}
function term764($tax,$name,$parent=0){
 $slug='rs764-'.sanitize_title($name);
 $t=get_term_by('slug',$slug,$tax);
 if($t){must(get_term_meta($t->term_id,'_rs764',true)===$slug&&$t->name===$name&&$t->parent===$parent,'term collision');return $t->term_id;}
 must(!term_exists($name,$tax,$parent),'existing term');
 $t=wp_insert_term($name,$tax,compact('slug','parent'));
 must($t,'term');
 add_term_meta($t['term_id'],'_rs764',$slug,true);
 return (int)$t['term_id'];
}
function seal764($id){
 global $wpdb;
 return hash('sha256',serialize([$wpdb->get_row("SELECT * FROM wp_posts WHERE ID=$id"),
 $wpdb->get_results("SELECT meta_key,meta_value FROM wp_postmeta WHERE post_id=$id ORDER BY meta_id"),
 $wpdb->get_results("SELECT * FROM wp_term_relationships WHERE object_id=$id ORDER BY term_taxonomy_id")]));
}
$file='/data/rs764.json';
if(!is_file($file)){
 must(in_array($mode,['apply','interrupt'])&&!get_option('rs764_ids'),'credentials');
 umask(0077);
 $f=fopen($file,'x');must($f,'private file');
 fwrite($f,json_encode(['day'=>gmdate('Y-m-d'),'key'=>bin2hex(random_bytes(32))]));fclose($f);
 umask(0022);
}
$cfg=json_decode(file_get_contents($file),true);
$ids=get_option('rs764_ids',[]);
function save764(){
 global $wpdb,$ids;
 must(update_option('rs764_ids',$ids,false),'ledger');
 must($wpdb->query('COMMIT')!==false,'commit');
}
for($i=0;$i<120;$i++){
 [$type,$name,$login]=actor764($i);
 $email=$login.'@example.invalid';
 if(isset($ids[$login])){
  [$uid,$profile]=$ids[$login];
  must(get_user_meta($uid,'_rs764',true)===$login&&get_post_meta($profile,'_rs764',true)===$login&&
   (int)get_user_meta($uid,$type.'_id',true)===$profile&&(int)get_post_field('post_author',$profile)===$uid&&
   (int)get_post_meta($profile,'_'.$type.'_user_id',true)===$uid&&get_userdata($uid)->user_login===$login&&get_the_title($profile)===$name,'changed profile '.$i);
  continue;
 }
 must($mode!=='check'&&!username_exists($login)&&!email_exists($email)&&!get_page_by_path($login,OBJECT,$type),'account collision '.$i);
 $wpdb->query('START TRANSACTION');
 $_POST['role']='wp_job_board_pro_'.$type;
 $uid=wp_insert_user(['user_login'=>$login,'display_name'=>$name,'user_email'=>$email,'role'=>'wp_job_board_pro_'.$type,
 'user_pass'=>hash_hmac('sha256',$login,$cfg['key'])]);
 must($uid,'user');
 add_user_meta($uid,'_rs764',$login,true);
 unset($_POST['role']);
 $auto=(int)get_user_meta($uid,$type.'_id',true);
 must(!$auto||((int)get_post_field('post_author',$auto)===$uid&&get_post_type($auto)===$type),'unexpected auto profile');
 $initials=implode('',array_map(fn($s)=>mb_substr($s,0,1),explode(' ',$name)));
 $meta=['_'.$type.'_user_id'=>$uid,'_'.$type.'_email'=>$email,'_'.$type.'_show_profile'=>$i<20?'show':'hide'];
 $profile=marked(wp_insert_post(['ID'=>$auto,'post_author'=>$uid,'post_type'=>$type,'post_name'=>$login,'post_title'=>$name,'post_status'=>'publish',
 'post_content'=>$initials.' · '.($i<20?$markets[$i][3].', '.$markets[$i][1]:'Sezonski rad, oblast: '.$roles[$i%10][0]).' · Demo','meta_input'=>$meta],true),$login);
 update_user_meta($uid,$type.'_id',$profile);
 $ids[$login]=[$uid,$profile];
 save764();
 if($mode==='interrupt'&&$i===10){echo "INTERRUPTED 11\n";exit(75);}
}
must(120==(int)$wpdb->get_var("SELECT COUNT(*) FROM wp_posts p JOIN wp_users u ON u.ID=p.post_author WHERE p.post_type IN ('employer','candidate') AND u.user_login LIKE 'rs764%'"),'extra profile');
echo "PASS accounts 20+100\n";
for($i=0;$i<50;$i++){
 $key='rs764-job-'.($i+1);
 [$uid,$company]=$ids[actor764($i%20)[2]];
 [$title,$body,$city,$sector,$position,$end,$pay,$shift]=details764($i,$cfg['day']);
 if(isset($ids[$key])){
  [$id,$seal]=$ids[$key];
  must(get_post_meta($id,'_rs764',true)===$key&&get_post_status($id)==='publish'&&(int)get_post_field('post_author',$id)===$uid&&
   (int)get_post_meta($id,'_job_employer_posted_by',true)===$company&&get_the_title($id)===$title&&get_post_field('post_content',$id,'raw')===$body,'changed job '.$i);
  continue;
 }
 must($mode!=='check'&&!get_page_by_path($key,OBJECT,'job_listing'),'job collision');
 wp_set_current_user($uid);
 $wpdb->query('START TRANSACTION');
 $pos=term764('job_listing_category',$position,term764('job_listing_category',$sector));
 $loc=term764('job_listing_location',$city);
 $type=term764('job_listing_type',$markets[$i%20][2]==='Srbija'?'Sezonski rad':'Rad u inostranstvu');
 $meta=['_job_employer_posted_by'=>$company,'_job_apply_type'=>'internal','_job_filled'=>'0','_raspitajse_workers_needed'=>1+$i%5,
 '_job_expiry_date'=>$end,'_job_application_deadline_date'=>$end,'_job_address'=>$city,'_job_map_location_properties'=>['city'=>$city,'country_code'=>['rs','hr','ba','mk'][array_search($markets[$i%20][2],['Srbija','Hrvatska','BiH','Severna Makedonija'])]],
 '_job_salary_type'=>'monthly','_rs764_eur'=>$pay,'_rs764_shift'=>$shift];
 $tax=['job_listing_category'=>[$pos],'job_listing_location'=>[$loc],'job_listing_type'=>[$type]];
 $id=marked(wp_insert_post(['post_author'=>$uid,'post_type'=>'job_listing','post_name'=>$key,'post_title'=>$title,'post_content'=>$body,
 'post_status'=>'draft','tax_input'=>$tax,'meta_input'=>$meta],true),$key);
 foreach($tax as $t=>$ts)must(wp_set_object_terms($id,$ts,$t),'taxonomy');
 must(wp_update_post(['ID'=>$id,'post_status'=>'publish'],true),'publish');
 must(get_post_status($id)==='publish','publication '.$i.' '.sanitize_key(get_post_meta($id,'_raspitajse_job_publication_block_reason',true)));
 $ids[$key]=[$id,seal764($id)];
 save764();
}
must(count($ids)===170,'ledger size');
echo "PASS jobs 50\n";
foreach([1,2] as $n){
 $job=$ids["rs764-job-$n"][0];
 [$owner]=$ids[actor764($n-1)[2]];
 [$c,$profile]=$ids[actor764($n+19)[2]];
 $app=$wpdb->get_col("SELECT p.ID FROM wp_posts p JOIN wp_postmeta m ON p.ID=m.post_id WHERE p.post_type='job_applicant' AND p.post_author=$c AND m.meta_key='_applicant_job_id' AND m.meta_value='$job'");
 $thread=$wpdb->get_col("SELECT p.ID FROM wp_posts p JOIN wp_postmeta m ON p.ID=m.post_id WHERE p.post_type='private_message' AND p.post_author=$owner AND p.post_parent=0 AND m.meta_key='_recipient' AND m.meta_value='$c'");
 $stage=0;
 if($app){
  must(count($app)===1&&(int)get_post_meta($app[0],'_applicant_candidate_id',true)===$profile,'application');
  $docs=(array)get_post_meta($app[0],'_applicant_cv_file_id',true);
  $doc=(int)reset($docs);
  $private=get_post_meta($doc,'_rs_document',true);
  must($doc&&$private&&is_file('/data/private/'.$private[0]),'document');
  $stage=1;
 }
 $links=[$job,$owner,$c];
 if($stage)$links=array_merge($links,[$app[0],$doc]);
 if($thread){
  must($stage===1&&count($thread)===1&&get_post_field('post_title',$thread[0])==="Dogovor o sezoni $n",'thread conflict');
  $stage=2;$links[]=$thread[0];
  $reply=$wpdb->get_col("SELECT ID FROM wp_posts WHERE post_type='private_message' AND post_parent=$thread[0] AND post_author=$c");
  if($reply){$stage=3;$links[]=$reply[0];}
 }
 $record=get_option("rs764_flow_$n");
 if($record)must($stage===3&&$record===$links,'changed conversation');
 if($mode==='finish'&&!$record){must($stage===3,'not complete');add_option("rs764_flow_$n",$links,'',false);}
 echo "FLOW $n $job $stage\n";
}
if($trial&&$mode==='cleanup'){
 $before=$wpdb->get_var("SELECT COUNT(*) FROM wp_posts WHERE post_type='job_listing'");
 foreach([50,49,48] as $n){
  [$id,$seal]=$ids["rs764-job-$n"];
  wp_set_current_user(get_post_field('post_author',$id));
  must(seal764($id)===$seal,'initial seal');
  if($n===49)wp_update_post(['ID'=>$id,'post_content'=>'Synthetic manual edit']);
  if($n===48)must(wp_insert_post(['post_title'=>'Synthetic owner reference','post_parent'=>$id,'post_type'=>'post','post_status'=>'draft']),'reference');
  $ref=$wpdb->get_var("SELECT COUNT(*) FROM wp_posts WHERE post_parent=$id")+
    $wpdb->get_var("SELECT COUNT(*) FROM wp_postmeta WHERE meta_value='$id' AND post_id!=$id")+
    $wpdb->get_var("SELECT COUNT(*) FROM wp_comments WHERE comment_post_ID=$id");
  if(seal764($id)===$seal&&!$ref&&$n===50)must(wp_delete_post($id,true),'trial delete');
  must((bool)get_post($id)===($n!==50),'preservation');
 }
 must($before-1==$wpdb->get_var("SELECT COUNT(*) FROM wp_posts WHERE post_type='job_listing'"),'delete count');
 echo "PASS trial removed 1 preserved edit + reference\n";
}
