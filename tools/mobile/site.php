<?php
if (!is_file('/.dockerenv') || !is_file('/tmp/rs2715-disposable') || glob('/sys/class/net/*') !== ['/sys/class/net/lo']
    || !in_array(PHP_SAPI,['cli','cli-server'],true)) exit;
require '/tmp/local.php';
register_shutdown_function(static function(){
    $e=error_get_last();
    if ($e && $e['type']===E_ERROR) file_put_contents('/tmp/fatal',basename($e['file']).':'.$e['line']."\n",FILE_APPEND);
});
define('WP_USE_THEMES',true);
define('RASPITAJSE_PRIVATE_DIR','/tmp/rs-documents');
define('DISALLOW_FILE_MODS',true);
$_SERVER['HTTP_HOST'] = '127.0.0.1:18731';
$_SERVER['DOCUMENT_ROOT'] = '/tmp/rs-www';
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/',PHP_URL_PATH);
if ($uri==='/wp-admin/admin-ajax.php') define('DOING_AJAX',true);
if (preg_match('~^/(wp-includes|wp-content/(plugins|themes|mu-plugins|uploads))/[a-zA-Z0-9_./-]+\.(js|css|woff2?|ttf|svg|png|jpg|gif|webp)$~i',$uri,$m) && !str_contains($uri,'..')) {
    $file = ABSPATH.ltrim($uri,'/');
    if (str_starts_with($uri,'/wp-content/')) $file = WP_CONTENT_DIR.substr($uri,11);
    if (!is_file($file)) { http_response_code(404); exit; }
    header('Content-Type: '.(['js'=>'application/javascript','css'=>'text/css','svg'=>'image/svg+xml'][$m[3]] ?? 'application/octet-stream'));
    readfile($file); exit;
}
function fixture_filter($hook,$fn,$n=1) {
    $GLOBALS['wp_filter'][$hook][10][] = ['function'=>$fn,'accepted_args'=>$n];
}
fixture_filter('pre_option_template',fn()=>'superio');
if (is_file('/tmp/seo-mode')) fixture_filter('pre_option_posts_per_page',fn()=>6);

fixture_filter('pre_option_stylesheet',fn()=>'superio-child');
fixture_filter('pre_option_active_plugins',fn()=>['cmb2/init.php','woocommerce/woocommerce.php',
    'wp-job-board-pro/wp-job-board-pro.php','wp-private-message/wp-private-message.php',
    'wp-job-board-pro-wc-paid-listings/wp-job-board-pro-wc-paid-listings.php',
    ...(is_file('/tmp/seo-mode')?['all-in-one-seo-pack/all_in_one_seo_pack.php']:[])]);
fixture_filter('pre_http_request',fn()=>new WP_Error('offline'));
fixture_filter('pre_wp_mail',function(){file_put_contents('/tmp/mail-count','1',FILE_APPEND);return true;});
fixture_filter('pre_schedule_event',fn()=>false);
if (PHP_SAPI==='cli' && !isset($argv[1])) fixture_filter('plugins_loaded',static function(){ WC_Install::create_tables(); });
fixture_filter('superio_get_jobs_layout_sidebar',fn()=>'main');
if (isset($_GET['fixture-native'])) fixture_filter('superio_get_jobs_layout_type',fn()=>'fullwidth');
fixture_filter('superio_get_jobs_show_offcanvas_filter',fn()=>true);
fixture_filter('wp_job_board_pro_get_settings',fn()=>['cv_file_types'=>['pdf'],'apply_job_with_percent_resume'=>0,
    'candidate_restrict_type'=>'view_contact_info','candidate_restrict_contact_info'=>'register_employer_contact_with_package',
    'location_multiple_fields'=>'no','candidate_apply_job_cv_required'=>'on','number_jobs_per_page'=>is_file('/tmp/seo-mode')?6:12]);
$_SERVER['SCRIPT_NAME'] = '/index.php';
require ABSPATH.'wp-settings.php';
add_filter('wp_private_message_get_option_message_dashboard_page_id',fn()=>get_page_by_path('poruke')->ID);
require_once ABSPATH.'wp-content/plugins/raspitajse-commerce/includes/class-raspitajse-free-job-access-policy.php';
require_once ABSPATH.'wp-content/plugins/raspitajse-communications/includes/class-candidate-application-tracking.php';
if (is_file('/tmp/mobile-users') && ! (PHP_SAPI==='cli' && ($argv[1]??'')==='seo')) Raspitajse_Free_Job_Access_Policy::activate();
if (PHP_SAPI==='cli') {
    if (($argv[1]??'')==='seo') require __DIR__.'/seo.php';
    if (isset($argv[1])) require __DIR__.'/packages.php';
    update_option('timezone_string','Europe/Belgrade');
    WP_Job_Board_Pro_User::add_user_roles();
    remove_action('user_register',['WP_Job_Board_Pro_User','registration_save'],10);
    remove_action('save_post',['WP_Job_Board_Pro_User','auto_generate_user'],100);
    foreach (['employer','candidate','candidate','employer','candidate'] as $i=>$type) {
        $name = $type==='candidate' ? 'Kandidat '.$i.' '.str_repeat('Test',14) : 'Studio '.$i;
        $uid = wp_insert_user(['display_name'=>$name,'user_login'=>'fixture'.$i,'user_email'=>'fixture'.$i.'@example.invalid',
            'role'=>'wp_job_board_pro_'.$type,'user_pass'=>wp_generate_password()]);
        $profile = wp_insert_post(['post_title'=>$name,'post_type'=>$type,'post_status'=>'publish',
            'post_author'=>$uid,'meta_input'=>['_'.$type.'_user_id'=>$uid]]);
        update_user_meta($uid,$type.'_id',$profile);
        if ($type==='candidate') update_post_meta($profile,'_candidate_email','fixture'.$i.'@example.invalid');
        $users[] = [$uid,$profile];
    }
    // Deterministic 144px local employer mark, independent of GD and external URLs.
    $chunk=static fn($tag,$bytes)=>pack('N',strlen($bytes)).$tag.$bytes.pack('N',crc32($tag.$bytes));
    $pixels='';
    for ($y=0;$y<144;$y++) {
        $pixels.="\0";
        for ($x=0;$x<144;$x++) {
            $bar=$y<=108 && (($x>=30 && $x<52 && $y>=76) || ($x>=61 && $x<83 && $y>=52) || ($x>=92 && $x<114 && $y>=28));
            $pixels.=$bar?"\xff\xff\xff":pack('CCC',12,76+intdiv($x,3),155+intdiv($y,3));
        }
    }
    $png="\x89PNG\r\n\x1a\n".$chunk('IHDR',pack('NNCCCCC',144,144,8,2,0,0,0)).$chunk('IDAT',gzcompress($pixels)).$chunk('IEND','');
    $upload=wp_upload_bits('studio.png',null,$png);
    if ($upload['error']) exit(1);
    $logo=wp_insert_attachment(['post_title'=>'Studio','post_mime_type'=>'image/png','post_status'=>'inherit'],$upload['file']);
    wp_update_attachment_metadata($logo,['width'=>144,'height'=>144,'file'=>_wp_relative_upload_path($upload['file']),'sizes'=>[]]);
    set_post_thumbnail($users[0][1],$logo);
    $pages=['user-dashboard'=>'wp_job_board_pro_user_dashboard','prijave'=>'wp_job_board_pro_job_applicants','poruke'=>'wp_private_message_dashboard'];
    foreach ($pages as $slug=>$tag) {
        $nav='<nav><a href="/?pagename=prijave">Prijave</a> · <a href="/?pagename=poruke">Poruke</a></nav>';
        wp_insert_post(['post_type'=>'page','post_name'=>$slug,'post_title'=>ucfirst($slug),'post_status'=>'publish',
            'post_content'=>$nav."\n\n[".$tag."]"]);
    }
    for ($i=0;$i<10;$i++) {
        $title = ($i<2?'Inženjer':'Projektant').' '.($i%2?'Novi Sad':'Beograd').' '.$i.' '.str_repeat('Razvoj',12);
        $id = wp_insert_post(['post_type'=>'job_listing','post_author'=>$users[0][0],'post_status'=>'publish',
            'post_title'=>$title,'post_content'=>str_repeat('<p>Razvoj lokalnih aplikacija i saradnja sa timom.</p>',20),
            'meta_input'=>['_job_employer_posted_by'=>$users[0][1],'_job_apply_type'=>'internal','_job_filled'=>'0']]);
        wp_set_object_terms($id,$i%2?'Novi Sad':'Beograd','job_listing_location');
        if (!$i) {
            file_put_contents('/tmp/seo-job',(string)$id);
            update_post_meta($id,'_job_map_location_properties',['city'=>'Beograd','country_code'=>'rs']);
            update_post_meta($id,'_job_expiry_date',current_datetime()->format('Y-m-d'));
        }
    }
    update_option('sidebars_widgets',['jobs-filter-sidebar'=>['job_filter_widget-2'],'array_version'=>3]);
    $widget = ['button_text'=>'Pretraži','title'=>'Filteri','sort'=>'title,location'];
    foreach (WP_Job_Board_Pro_Job_Filter::get_fields() as $key=>$field) $widget['hide_'.$key] = !in_array($key,['title','location']);
    update_option('widget_job_filter_widget',[2=>$widget,'_multiwidget'=>1]);
    file_put_contents('/tmp/mobile-users',json_encode($users));
    exit;
}
$users = json_decode(file_get_contents('/tmp/mobile-users'),true);
if ($uri==='/session') {
    $idx = (int)($_GET['actor'] ?? 0);
    if (in_array($idx,[1,2,3,4,5])) wp_set_auth_cookie($users[$idx===4?0:($idx===5?4:$idx)][0]);
    exit;
}
if ($uri==='/wp-admin/admin-ajax.php') {
    $action=$_POST['action']??'';
    if (!in_array($action,['wp_private_message_send_message','wp_private_message_choose_message','wp_private_message_reply_message'],true)
        || (!is_user_logged_in() && $action!=='wp_private_message_send_message')) {
        http_response_code(403); exit;
    }
    do_action((is_user_logged_in()?'wp_ajax_':'wp_ajax_nopriv_').$action);
    exit;
}
if ($uri==='/counts') {
    global $wpdb;
    $threads=(int)$wpdb->get_var("SELECT COUNT(*) FROM $wpdb->posts WHERE post_type='private_message' AND post_parent=0");
    $messages=(int)$wpdb->get_var("SELECT COUNT(*) FROM $wpdb->posts WHERE post_type='private_message'");
    $notices=0;
    foreach ($users as $i=>[$uid,$profile]) {
        $items=get_post_meta($profile,in_array($i,[1,2,4])?'_candidate_notifications':'_employer_notifications',true);
        if (is_array($items)) $notices+=count($items);
    }
    $quota=(int)$wpdb->get_var("SELECT COUNT(*) FROM $wpdb->postmeta WHERE meta_key IN ('_job_package_cv_viewed_count','_job_package_cv_viewed_count_nb','_job_package_contact_viewed_count','_job_package_package_count') AND meta_value NOT IN ('','0')");
    $mail=is_file('/tmp/mail-count')?filesize('/tmp/mail-count'):0;
    $unrelated=$users[4][0];
    wp_send_json(compact('threads','messages','notices','mail','quota','unrelated'));
}
if ($uri==='/verify') {
    $uid=get_current_user_id();
    $profile=(int)get_user_meta($uid,'candidate_id',true);
    $apps=get_posts(['post_type'=>'job_applicant','post_status'=>'publish','numberposts'=>-1,
        'meta_key'=>'_applicant_candidate_id','meta_value'=>$profile]);
    $ok=false;
    if ($profile && count($apps)===1) {
        $app=$apps[0];
        $job=(int)get_post_meta($app->ID,'_applicant_job_id',true);
        $files=(array)get_post_meta($app->ID,'_applicant_cv_file_id',true);
        $meta=get_post_meta((int)reset($files),'_rs_document',true);
        $ok=count($files)===1 && $app->post_author==(string)$uid && get_post_field('post_name',$job)===($_GET['job']??'')
            && $meta && $meta[1]==='application' && $meta[2]===$profile && $meta[3]===$uid
            && hash_file('sha256',RASPITAJSE_PRIVATE_DIR.'/'.$meta[0])===($_GET['digest']??'');
        if (is_dir(WP_CONTENT_DIR.'/uploads')) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(WP_CONTENT_DIR.'/uploads',FilesystemIterator::SKIP_DOTS)) as $f) {
                if ($f->isFile() && hash_file('sha256',$f->getPathname())===($_GET['digest']??'')) $ok=false;
            }
        }
    }
    wp_send_json(['count'=>count($apps),'bound'=>(bool)$ok]);
}
wp();
require ABSPATH.'wp-includes/template-loader.php';
