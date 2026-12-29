<?php
if (PHP_SAPI!=='cli-server' || glob('/sys/class/net/*')!==['/sys/class/net/lo'] || !is_file('/tmp/rs2715-disposable')) exit;
$uri=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if ($uri==='/setup' && !file_exists('/tmp/position')) {
    require '/fresh/wp-load.php';
    $group=wp_insert_term('Test group','job_listing_category');
    $pos=wp_insert_term('Test position','job_listing_category',['parent'=>$group['term_id']]);
    $fields=[];
    foreach (['title','description','apply_type'] as $key) {
        $fields[]=['type'=>'_job_'.$key,'show_in_submit_form'=>1,'label'=>$key];
    }
    update_option(WP_Job_Board_Pro_Fields_Manager::get_custom_fields_key('_job_'),$fields);
    file_put_contents('/tmp/position',$pos['term_id']);
    exit;
}
if ($uri==='/tokens') {
    require '/fresh/wp-load.php';
    $ids=json_decode(file_get_contents('/tmp/mobile-users'),true);
    if (get_current_user_id()!==$ids[3][0]) exit;
    wp_send_json(['rs_binding'=>wp_create_nonce('rs-contact-'.intval($_GET['app']).'-'.intval($_GET['to'])),
        'wp-private-message-send-message-nonce'=>wp_create_nonce('wp-private-message-send-message')]);
}
if ($uri==='/session') {
    require '/fresh/wp-load.php';
    $ids=json_decode(file_get_contents('/tmp/mobile-users'),true);
    $users=[$ids[0][0],$ids[1][0],$ids[3][0],(int)file_get_contents('/tmp/admin')];
    wp_set_auth_cookie($users[(int)$_GET['actor']]);
    exit;
}
if (!in_array($uri,['/','/wp-admin/','/wp-admin/index.php','/wp-admin/admin.php','/wp-admin/admin-ajax.php'],true)) {http_response_code(404);exit;}
return false;
