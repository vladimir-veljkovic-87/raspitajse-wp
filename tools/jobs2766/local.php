<?php
if (PHP_SAPI !== 'cli' || glob('/sys/class/net/*') !== ['/sys/class/net/lo']
    || !is_file('/data/ready')) exit(2);
$_SERVER['REQUEST_URI']='/';
$_SERVER['HTTP_HOST']='127.0.0.1:8080';
$_SERVER['DOCUMENT_ROOT']='/data/www';
require '/data/www/wp-load.php';
require_once ABSPATH.'wp-admin/includes/plugin.php';
if (wp_get_environment_type() !== 'local' || home_url('/') !== 'http://127.0.0.1:8080/') exit(3);
$plugin = 'raspitajse-job-search/raspitajse-job-search.php';
$id = (int)get_option('rs_jobs_local_page');
$fallback = '<a href="/?post_type=job_listing">Otvori arhivu poslova</a>';
if ($id && (get_post_field('post_name',$id) !== 'poslovi'
    || get_post_field('post_content',$id,'raw') !== $fallback
    || get_post_meta($id,'_rs2766',true) !== 'local')) exit(4);
switch ($argv[1] ?? '') {
case 'enable':
    if (!$id) {
        if (get_page_by_path('poslovi') || is_plugin_active($plugin) ||
            !str_contains(get_post_field('post_content',get_option('page_on_front'),'raw'),'<nav>')) exit(5);
        $id = wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_name'=>'poslovi',
            'post_title'=>'Poslovi','post_content'=>$fallback,'meta_input'=>['_rs2766'=>'local']],true);
        if (is_wp_error($id) || !add_option('rs_jobs_local_page',$id)) exit(6);
    }
    if (is_wp_error(activate_plugin($plugin))) exit(7);
    break;
case 'disable':
    if (!$id) exit(8);
    deactivate_plugins($plugin);
    break;
case 'test':
    if (!is_file('/tmp/trial764') || !$id) exit(9);
    require __DIR__.'/integration.php';
    break;
default: exit(10);
}
echo "PAGE $id\n";
