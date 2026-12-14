<?php
/** Plugin Name: Raspitajse account privacy */
defined('ABSPATH') || exit;

final class Raspitajse_Account_Privacy {
    const EXPORT = 'export_personal_data';
    const CLOSE = 'remove_personal_data';

    static function closed($id) {
        return $id && get_user_meta($id,'_rs_closing',true);
    }

    static function eligible($user) {
        if (!$user || !$user->ID || count($user->roles) !== 1 || is_super_admin($user->ID)
            || array_diff(array_keys(array_filter($user->caps)), $user->roles)) return false;
        foreach (['manage_options','delete_users','edit_users','manage_woocommerce','promote_users','install_plugins','edit_others_posts'] as $cap) {
            if (user_can($user,$cap)) return false;
        }
        return ['wp_job_board_pro_candidate'=>'candidate','wp_job_board_pro_employer'=>'employer'][reset($user->roles)] ?? false;
    }

    static function form() {
        if (!self::eligible(wp_get_current_user()) || self::closed(get_current_user_id())) return '';
        ob_start();
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="rs_privacy">
            <?php wp_nonce_field('rs_privacy'); ?>
            <p><?php esc_html_e('Kod za potvrdu stiže na adresu naloga. Zatvaranje ukida pristup i povlači profil i oglase. Zajednički i finansijski zapisi se čuvaju.', 'raspitajse'); ?></p>
            <select name="kind">
                <option value="export_personal_data"><?php esc_html_e('Izvoz podataka','raspitajse'); ?></option>
                <option value="remove_personal_data"><?php esc_html_e('Zatvaranje naloga','raspitajse'); ?></option>
            </select>
            <button name="step" value="request"><?php esc_html_e('Pošalji kod','raspitajse'); ?></button>
            <label><?php esc_html_e('Broj zahteva','raspitajse'); ?><input name="request_id" type="number" min="1"></label>
            <label><?php esc_html_e('Kod iz poruke','raspitajse'); ?><input name="code" autocomplete="one-time-code"></label>
            <button name="step" value="confirm"><?php esc_html_e('Potvrdi izabranu radnju','raspitajse'); ?></button>
        </form>
        <?php
        return ob_get_clean();
    }

    static function deny() {
        wp_die(esc_html__('Zahtev nije važeći.', 'raspitajse'), '', ['response'=>403]);
    }

    static function handle() {
        nocache_headers();
        $user = wp_get_current_user();
        $type = self::eligible($user);
        $kind = $_POST['kind'] ?? '';
        if (!$type || self::closed($user->ID) || !wp_verify_nonce($_POST['_wpnonce'] ?? '', 'rs_privacy')
            || !in_array($kind,[self::EXPORT,self::CLOSE],true)) self::deny();
        $profile = Raspitajse_Account_Access::profile($type);
        if (!$profile) self::deny();
        $binding = ['rs_owner'=>$user->ID,'type'=>$type,'profile'=>$profile];
        if (($_POST['step'] ?? '') === 'request') {
            $id = wp_create_user_request($user->user_email,$kind,$binding);
            // Only renew an expired request belonging to this exact account and profile.
            if (is_wp_error($id) && $id->get_error_code() === 'duplicate_request') {
                $matches = get_posts(['post_type'=>'user_request','post_status'=>'request-pending',
                    'author'=>$user->ID,'name'=>$kind,'title'=>$user->user_email,'posts_per_page'=>2]);
                $prior = count($matches) === 1 ? wp_get_user_request($matches[0]->ID) : false;
                if ($prior && $prior->request_data === $binding
                    && time() > $prior->modified_timestamp + (int)apply_filters('user_request_key_expiration',DAY_IN_SECONDS)) {
                    $id = $prior->ID;
                }
            }
            if (is_wp_error($id)) {
                wp_die(esc_html__('Proverite postojeći zahtev ili se obratite podršci.', 'raspitajse'),'', ['response'=>409]);
            }
            if (is_wp_error(wp_send_user_request($id))) {
                wp_update_post(['ID'=>$id,'post_status'=>'request-failed']);
                self::deny();
            }
            wp_die(esc_html__('Kod je poslat. Vratite se na stranicu privatnosti i potvrdite isti izbor.', 'raspitajse'),'', ['response'=>200,'back_link'=>true]);
        }
        $id = absint($_POST['request_id'] ?? 0);
        $request = wp_get_user_request($id);
        $code = $_POST['code'] ?? '';
        if (($_POST['step'] ?? '') !== 'confirm' || !$request || !is_string($code)
            || $request->status !== 'request-pending' || $request->action_name !== $kind
            || (int)$request->user_id !== $user->ID || $request->email !== $user->user_email
            || $request->request_data !== $binding || true !== wp_validate_user_request_key($id,trim($code))) self::deny();
        if ($kind === self::CLOSE) do_action('wp-job-board-pro-before-delete-profile',$user->ID,$user);
        // Only one concurrent confirmation may consume this particular hashed key.
        global $wpdb;
        if (1 !== $wpdb->update($wpdb->posts,['post_status'=>'request-confirmed','post_password'=>''],
            ['ID'=>$id,'post_type'=>'user_request','post_status'=>'request-pending','post_author'=>$user->ID,
             'post_password'=>$request->confirm_key,'post_title'=>$user->user_email,'post_name'=>$kind])) self::deny();
        clean_post_cache($id);
        update_post_meta($id,'_wp_user_request_confirmed_timestamp',time());
        if (!update_post_meta($id,'_rs_verified',$user->ID)) self::deny();
        if ($kind === self::EXPORT) {
            $json = wp_json_encode(self::export($user,$type,$profile));
            if (!$json || !self::complete($id)) self::deny();
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="account.json"');
            header('Cache-Control: private, no-store, max-age=0');
            header('X-Content-Type-Options: nosniff');
            echo $json;
            exit;
        }
        self::finish($id);
    }

    static function complete($id) {
        return wp_update_post(['ID'=>$id,'post_status'=>'request-completed'])
            && get_post_status($id) === 'request-completed';
    }

    // Keyset pagination stays stable when preceding items change status during withdrawal.
    static function records($uid,$profile) {
        global $wpdb;
        $last = 0;
        do {
            $ids = $wpdb->get_col($wpdb->prepare(
                "SELECT ID FROM $wpdb->posts WHERE ID > %d AND
                ((post_author=%d AND post_type IN ('job_listing','private_message','job_alert','candidate_alert','attachment'))
                 OR (post_type IN ('job_applicant','job_package','shop_order') AND EXISTS
                  (SELECT 1 FROM $wpdb->postmeta m WHERE m.post_id=ID AND
                  ((m.meta_key='_applicant_candidate_id' AND m.meta_value=%s)
                  OR (m.meta_key IN ('_job_package_user_id','_customer_user') AND m.meta_value=%s)))))
                ORDER BY ID LIMIT 20",$last,$uid,(string)$profile,(string)$uid));
            if ($wpdb->last_error) throw new RuntimeException('privacy_read_failed');
            foreach ($ids as $id) {
                $last = (int)$id;
                $p = get_post($last);
                if ($p) yield $p;
            }
        } while (count($ids) === 20);
    }

    static function export($user,$type,$profile) {
        $out = ['account'=>['email'=>$user->user_email,'display'=>$user->display_name,'role'=>$type,
                'first_name'=>$user->first_name,'last_name'=>$user->last_name,'registered'=>$user->user_registered],
            'profile'=>['title'=>get_post_field('post_title',$profile,'raw'),
                'phone'=>get_post_meta($profile,'_'.$type.'_phone',true)],'items'=>[]];
        foreach (self::records($user->ID,$profile) as $p) {
            $id = $p->ID;
            $row = ['type'=>$p->post_type,'date'=>$p->post_date_gmt];
            switch ($p->post_type) {
                case 'job_listing':
                    if ($type !== 'employer' || !Raspitajse_Account_Access::job(true,$id)) continue 2;
                    $row['title'] = $p->post_title;
                    break;
                case 'private_message':
                    if (!Raspitajse_Private::participant($id)) continue 2;
                    $row['text'] = $p->post_content;
                    break;
                case 'attachment':
                    $meta = get_post_meta($id,'_rs_document',true);
                    if (!$meta || $meta[3] !== $user->ID) continue 2;
                    if ($meta[1] === 'message') {
                        if (!Raspitajse_Private::participant($meta[2]) || $p->post_parent !== $meta[2]) continue 2;
                    } elseif ($meta[2] !== $profile || !in_array($meta[1],['cv','application'],true)) continue 2;
                    $row['scope'] = $meta[1];
                    $row['format'] = $p->post_mime_type;
                    break;
                case 'job_applicant':
                    if ($type !== 'candidate' || (int)get_post_meta($id,'_applicant_candidate_id',true) !== $profile) continue 2;
                    if ((int)$p->post_author === $user->ID) $row['message'] = get_post_meta($id,'_applicant_message',true);
                    break;
                case 'job_package':
                    if ((int)get_post_meta($id,'_job_package_user_id',true) !== $user->ID) continue 2;
                    $row['package'] = get_post_meta($id,'_job_package_package_type',true);
                    break;
                case 'shop_order':
                    if (function_exists('wc_get_orders') || (int)get_post_meta($id,'_customer_user',true) !== $user->ID) continue 2;
                    $row['status'] = $p->post_status;
                    break;
                default:
                    $row['title'] = $p->post_title;
            }
            $out['items'][] = $row;
        }
        if (function_exists('wc_get_orders')) {
            $page = 1;
            do {
                $orders = wc_get_orders(['customer_id'=>$user->ID,'limit'=>20,'page'=>$page++,'orderby'=>'ID','order'=>'ASC']);
                foreach ($orders as $order) {
                    if ((int)$order->get_customer_id() === $user->ID) {
                        $out['items'][] = ['type'=>'shop_order','status'=>$order->get_status(),'total'=>$order->get_total(),'currency'=>$order->get_currency()];
                    }
                }
            } while (count($orders) === 20);
        }
        return $out;
    }

    static function finish($id) {
        $r = wp_get_user_request($id);
        if (!$r || $r->action_name !== self::CLOSE || $r->status !== 'request-confirmed'
            || (int)get_post_meta($id,'_rs_verified',true) !== (int)$r->user_id) self::deny();
        $uid = (int)$r->user_id;
        $u = get_userdata($uid);
        $type = self::eligible($u);
        $profile = (int)$r->request_data['profile'];
        if (!$type || $type !== $r->request_data['type'] || $u->user_email !== $r->email
            || $r->request_data['rs_owner'] !== $uid
            || !$profile || get_post_type($profile) !== $type || (int)get_user_meta($uid,$type.'_id',true) !== $profile
            || (int)get_post_meta($profile,'_'.$type.'_user_id',true) !== $uid) self::deny();
        update_user_meta($uid,'_rs_closing',$id);
        if ((int)get_user_meta($uid,'_rs_closing',true) !== $id) self::deny();
        WP_Session_Tokens::get_instance($uid)->destroy_all();
        WP_Application_Passwords::delete_all_application_passwords($uid);
        if (get_current_user_id() === $uid) wp_clear_auth_cookie();
        update_user_meta($uid,'user_account_status','denied');
        $ok = get_user_meta($uid,'user_account_status',true) === 'denied'
            && !WP_Session_Tokens::get_instance($uid)->get_all()
            && !WP_Application_Passwords::get_user_application_passwords($uid);
        foreach (self::records($uid,$profile) as $p) {
            if (!in_array($p->post_type,['job_listing','candidate_alert','job_alert'],true)
                || in_array($p->post_status,['draft','trash','expired'],true)) continue;
            $owner = (int)get_post_meta($p->ID,'_job_employer_posted_by',true);
            if ($p->post_type === 'job_listing' && ($type !== 'employer' || ($owner && $owner !== $profile))) {
                $ok = false;
                continue;
            }
            if (!wp_update_post(['ID'=>$p->ID,'post_status'=>'draft']) || get_post_status($p->ID) !== 'draft') $ok = false;
        }
        // Keep the linked identity for financial reconciliation and shared records.
        if (!wp_update_post(['ID'=>$profile,'post_status'=>'draft','post_title'=>'Closed account','post_name'=>'closed-'.$profile])
            || get_post_status($profile) !== 'draft') $ok = false;
        if (is_wp_error(wp_update_user(['ID'=>$uid,'display_name'=>'Closed account','nickname'=>'Closed account']))
            || get_userdata($uid)->display_name !== 'Closed account') $ok = false;
        if (!$ok || !self::complete($id)) {
            wp_die(esc_html__('Zatvaranje nije završeno. Obratite se podršci.', 'raspitajse'),'', ['response'=>503]);
        }
        wp_die(esc_html__('Nalog je zatvoren. Trajno brisanje zadržanih podataka zahteva zasebnu odluku.', 'raspitajse'),'', ['response'=>200]);
    }
}

use Raspitajse_Account_Privacy as RP;
add_action('admin_post_rs_privacy',[RP::class,'handle']);
add_action('admin_notices',static function () {
    if (!current_user_can('manage_options')) return;
    $pending = get_posts(['post_type'=>'user_request','post_status'=>'request-confirmed','meta_key'=>'_rs_verified',
        'name'=>RP::CLOSE,'posts_per_page'=>10]);
    foreach ($pending as $r) {
        echo '<form class="notice notice-warning" method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        wp_nonce_field('rs_resume_'.$r->ID);
        printf('<input type="hidden" name="action" value="rs_privacy_resume"><input type="hidden" name="request_id" value="%d"><button>%s #%d</button></form>',
            $r->ID,esc_html__('Nastavi potvrđeno zatvaranje','raspitajse'),$r->ID);
    }
});
add_action('admin_post_rs_privacy_resume',static function () {
    $id = absint($_POST['request_id'] ?? 0);
    if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['_wpnonce'] ?? '', 'rs_resume_'.$id)) RP::deny();
    RP::finish($id);
});
add_filter('user_request_action_email_content',static function ($content,$data) {
    $r = $data['request'];
    if (empty($r->request_data['rs_owner'])) return $content;
    return sprintf(__("###DESCRIPTION###\nBroj zahteva: %d\nKod: %s",'raspitajse'),$r->ID,$r->confirm_key);
},10,2);
add_filter('pre_do_shortcode_tag',static function ($html,$tag) {
    return $html === false && $tag === 'wp_job_board_pro_delete_profile' ? RP::form() : $html;
},PHP_INT_MAX,2);
add_action('wp_ajax_wp_job_board_pro_ajax_delete_profile',[RP::class,'deny'],-100);
add_action('wjbp_ajax_wp_job_board_pro_ajax_employer_remove_employee',[RP::class,'deny'],-100);
add_filter('send_auth_cookies',static fn($ok,$expire,$expiration,$id)=>RP::closed($id) ? false : $ok,PHP_INT_MAX,4);
add_filter('authenticate',static fn($u)=>$u instanceof WP_User && RP::closed($u->ID) ? new WP_Error('closed',__('Pristup nije dozvoljen.', 'raspitajse')) : $u,PHP_INT_MAX);
add_filter('determine_current_user',static fn($id)=>RP::closed($id) ? 0 : $id,PHP_INT_MAX);
add_filter('allow_password_reset',static fn($ok,$id)=>RP::closed($id) ? false : $ok,PHP_INT_MAX,2);
foreach (['add_post_metadata','update_post_metadata'] as $hook) {
    add_filter($hook,static function ($result,$profile,$key) {
        if (!in_array($key,['_candidate_notifications','_employer_notifications'],true)) return $result;
        $uid = (int)get_post_meta($profile,str_replace('_notifications','_user_id',$key),true);
        return RP::closed($uid) ? false : $result;
    },10,3);
}
foreach (['wp_ajax_','wp_ajax_nopriv_'] as $prefix) {
    add_action($prefix.'wp_private_message_send_message',static function () {
        if (RP::closed(absint($_POST['recipient'] ?? 0))) RP::deny();
    },-100);
}
add_action('wp-private-message-before-reply-message',static function () {
    $thread = absint($_POST['parent'] ?? 0);
    foreach (['_sender','_recipient'] as $key) {
        if (RP::closed((int)get_post_meta($thread,$key,true))) RP::deny();
    }
},-100);
add_filter('pre_wp_mail',static function ($result,$args) {
    foreach ((array)$args['to'] as $to) {
        foreach (explode(',',$to) as $address) {
            $u = get_user_by('email',trim(preg_replace('/^.*<([^>]+)>$/','$1',trim($address))));
            if ($u && RP::closed($u->ID)) return false;
        }
    }
    return $result;
},PHP_INT_MAX,2);
