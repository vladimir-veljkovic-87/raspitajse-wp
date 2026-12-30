<?php
// Standalone, disposable CLI only. No installed site's configuration is loaded.
if (PHP_SAPI !== 'cli' || __DIR__ !== '/kit' || glob('/sys/class/net/*') !== ['/sys/class/net/lo']) exit(2);
$mode = $argv[1];
$stage = 'https://stage.raspitajse.com';
$origin = $mode === 'local' ? 'https://example.invalid' : $stage;
define('WP_HOME', $mode === 'wrong' ? 'https://other.invalid' : $origin);
define('WP_SITEURL', $mode==='wrongsite'?'https://other.invalid':$origin);
define('WP_ENVIRONMENT_TYPE', in_array($mode,['production','local'],true) ? $mode : 'staging');
define('ABSPATH','/www/');
define('WP_INSTALLING',$mode==='install');
define('DISABLE_WP_CRON',true);
define('AUTOMATIC_UPDATER_DISABLED',true);
define('WP_HTTP_BLOCK_EXTERNAL',true);
define('DISALLOW_FILE_MODS',true);
define('DB_NAME','synthetic');
define('DB_USER','root');
define('DB_PASSWORD','');
define('DB_HOST','localhost:/sql/mysql.sock');
define('DB_CHARSET','utf8mb4');
$table_prefix='test_';
$_SERVER['HTTP_HOST']=$mode==='host'?'other.invalid':parse_url($origin,PHP_URL_HOST);
$_SERVER['HTTPS']=$mode==='http'?'off':'on';
$_SERVER['SERVER_PORT']=$mode==='http'?80:443;
$_SERVER['REQUEST_METHOD']='GET';
$_SERVER['REQUEST_URI']='/';
if ($mode!=='install') {
    [$home,$jobs]=json_decode(file_get_contents('/tmp/pages'),true);
    if ($mode!=='missing') define('RS_PRIVATE_PREVIEW',$mode==='stringflag'?'true':$mode!=='disabled');
    define('RS_PREVIEW_HOME_ID',$mode==='badfront'?$jobs:$home);
    if ($mode!=='missingid') define('RS_PREVIEW_JOBS_ID',match ($mode) {
        'badjobs'=>999999, 'swapped'=>$home, default=>$jobs
    });
    if (($argv[2]??'')==='list') {
        $_GET=['page_id'=>(string)$jobs]+json_decode($argv[3]??'[]',true);
        $_SERVER['REQUEST_URI']='/?'.http_build_query($_GET);
    }
}
require ABSPATH.'wp-settings.php';
add_filter('pre_wp_mail','__return_false');
add_filter('pre_http_request',static fn()=>new WP_Error('offline'));
add_filter('pre_schedule_event','__return_false');
register_post_type('job_listing',['public'=>true,'rewrite'=>false]);
register_taxonomy('job_listing_location','job_listing',['public'=>true,'rewrite'=>false]);
if ($mode==='install') {
    require_once ABSPATH.'wp-admin/includes/upgrade.php';
    if (is_blog_installed()) exit(3);
    wp_install('Demo','fixture','demo@example.invalid',false,'',bin2hex(random_bytes(32)));
    wp_installing(false);
    update_option('timezone_string','Europe/Belgrade');
    $insert = static function ($type,$title,$slug,$content='') {
        $id=wp_insert_post(['post_type'=>$type,'post_status'=>'publish','post_title'=>$title,
            'post_name'=>$slug,'post_content'=>$content,'post_date'=>'2026-06-01 12:00:00']);
        if (!$id) exit(4);
        return $id;
    };
    $home=$insert('page','Početna','pocetna');
    $jobs=$insert('page','Poslovi','poslovi');
    update_option('show_on_front','page');
    update_option('page_on_front',$home);
    update_option('rs_jobs_local_page',$jobs);
    file_put_contents('/tmp/pages',json_encode([$home,$jobs]));
    $rows=[
        ['Kuvar','Split','Priprema dnevnog menija u hotelskoj kuhinji.'],
        ['Recepcioner','Pula','Prijem gostiju i vođenje evidencije rezervacija.'],
        ['Pekar','Rijeka','Priprema peciva za jutarnju smenu.'],
        ['Baštovan','Zadar','Održavanje zelenih površina u kampu.'],
        ['Pomoćni kuvar','Pula','Priprema namirnica za tim kuhinje.'],
        ['Čuvar plaže','Budva','Nadzor plaže i pomoć kupačima.'],
        ['Sobarica','Split','Priprema soba za dolazak gostiju.'],
        ['Vodič','Zadar','Vođenje pešačkih tura kroz grad.'],
        ['Конобар','Budva','Posluživanje gostiju u restoranu.'],
        ['Prodavac','Rijeka','Rad u prodavnici na obali.'],
        ['Radnik u vešeraju','Pula','Priprema i slaganje hotelskog rublja.'],
        ['Recepcioner','Split','Prijem gostiju u malom hotelu uz more.'],
    ];
    $demo=[];
    foreach ($rows as $i=>[$title,$city,$description]) {
        $id=$insert('job_listing',$title.' – '.$city,'demo-'.$i,$description);
        if (is_wp_error(wp_set_object_terms($id,$city,'job_listing_location'))) exit(5);
        $demo[$id]=[$title,$city,$description];
    }
    file_put_contents('/tmp/demo',json_encode($demo));
    exit;
}
require_once WP_CONTENT_DIR.'/mu-plugins/raspitajse-job-seo.php';
if ($mode!=='nojobs') require WP_PLUGIN_DIR.'/raspitajse-job-search/raspitajse-job-search.php';
if ($mode!=='nohome') require WP_PLUGIN_DIR.'/raspitajse-home/raspitajse-home.php';
if (in_array($mode,['slug','protected'],true)) {
    $post=get_post($jobs);
    if ($mode==='slug') $post->post_name='another-page';
    else $post->post_password='synthetic';
    wp_cache_set($jobs,$post,'posts');
}
wp();
add_action('template_redirect',static function(){echo 'NO_PREVIEW';exit;},3);
do_action('template_redirect');
echo 'NO_PREVIEW';
