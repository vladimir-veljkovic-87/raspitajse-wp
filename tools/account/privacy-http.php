<?php
if (PHP_SAPI !== 'cli-server' || !defined('RS_PRIVACY_FIXTURE') || !is_file('/tmp/rs2715-disposable')) exit;
foreach (['job_alert','candidate_alert','shop_order'] as $key) register_post_type($key,['public'=>false]);
$uid = get_current_user_id();
if ($path === '/privacy-form') {
    require $plugins.'wp-job-board-pro/includes/class-shortcodes.php';
    echo do_shortcode('[wp_job_board_pro_delete_profile]');
} elseif ($path === '/privacy-send') {
    add_filter('pre_wp_mail',static function ($result,$mail) {
        if (preg_match('/Broj zahteva: (\d+)\s+Kod: (\w+)/u',$mail['message'],$m)) {
            file_put_contents('/tmp/rs-confirm',json_encode([$m[1],$m[2]]));
        }
        return $result;
    },20,2);
    if (is_file('/tmp/rs-expire')) add_filter('user_request_key_expiration',static fn()=>-10);
    if (is_file('/tmp/rs-interrupt')) {
        add_filter('wp_insert_post_data',static function ($data) {
            if ($data['post_type']==='job_alert') $data['post_status']='publish';
            return $data;
        });
    }
    do_action('admin_post_rs_privacy');
} elseif ($path === '/privacy-legacy') {
    do_action('wp_ajax_wp_job_board_pro_ajax_delete_profile');
} elseif ($path === '/privacy-employee') {
    do_action('wjbp_ajax_wp_job_board_pro_ajax_employer_remove_employee');
} elseif ($path === '/privacy-resume') {
    do_action('admin_post_rs_privacy_resume');
} elseif ($uid === $users['admin']) {
    if ($path === '/privacy-admin') { do_action('admin_notices'); return; }
    if ($path === '/privacy-seed') {
        foreach (['candidate1','employer1'] as $name) {
            $actor = $users[$name];
            foreach (['job_alert'=>23,'shop_order'=>1,'job_package'=>1] as $type=>$count) {
                for ($i=0;$i<$count;$i++) {
                    $id = wp_insert_post(['post_type'=>$type,'post_status'=>'publish','post_author'=>$actor,
                        'post_title'=>$name.'-'.$i,'meta_input'=>['_customer_user'=>$actor,'_job_package_user_id'=>$actor,'_fixture_secret'=>'OMIT']]);
                    $ids[$name][$type][] = $id;
                }
            }
        }
        file_put_contents('/tmp/rs-fixtures',json_encode($ids));
        echo 'ready';
        return;
    }
    $ids = json_decode(file_get_contents('/tmp/rs-fixtures'),true);
    foreach ($ids as $name=>$types) {
        $actor = $users[$name];
        $type = substr($name,0,-1);
        if (Raspitajse_Account_Privacy::closed($actor)) {
            $key = '_'.$type.'_notifications';
            $prior = get_post_meta($profiles[$name],$key,true);
            WP_Job_Board_Pro_User_Notification::add_notification(['post_type'=>$type,'user_post_id'=>$profiles[$name]]);
            if ($prior !== get_post_meta($profiles[$name],$key,true)) throw new RuntimeException();
        }
        $state[$name] = [get_post_status($profiles[$name]),count(array_filter($types['job_alert'],static fn($id)=>get_post_status($id)==='publish')),
            count(WP_Session_Tokens::get_instance($actor)->get_all()),(bool)Raspitajse_Account_Privacy::closed($actor),
            wp_mail(get_userdata($actor)->user_email,'fixture','fixture'),get_userdata($actor)->display_name==='Closed account'];
        foreach (['shop_order','job_package'] as $type) {
            $id = $types[$type][0];
            $financial[] = [get_post($id),get_post_meta($id)];
        }
    }
    foreach (['candidate2','employer2'] as $name) $other[] = [get_userdata($users[$name])->data,get_post($profiles[$name]),get_post_meta($profiles[$name])];
    echo json_encode([$state, get_post_status($job),hash('sha256',serialize([$financial,$other]))]);
}
