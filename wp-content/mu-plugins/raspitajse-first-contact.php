<?php
/** Plugin Name: Raspitajse application contact */
defined('ABSPATH') || exit;

use Raspitajse_Account_Access as Access;
use Raspitajse_Communications_Candidate_Application_Tracking as Tracking;
use WP_Job_Board_Pro_Candidate as Candidate;
use WP_Job_Board_Pro_Wc_Paid_Listings_Contact_Package as Contact;
use WP_Job_Board_Pro_Wc_Paid_Listings_Mixes as Packages;

function rs_contact_recipient($id) {
    $uid = get_current_user_id();
    if (!$uid || !$id || !class_exists(Tracking::class) || !class_exists('WP_Private_Message_Message')
        || !Access::profile('employer')
        || get_post_type($id)!=='job_applicant' || get_post_status($id)!=='publish'
        || !Tracking::actor_can_manage($uid,$id)) return 0;
    $app = Tracking::application_context($id);
    if (is_wp_error($app) || !rs_review_job_allowed($app['job_id'])
        || (int)get_post_field('post_author',$app['job_id'])!==$uid
        || get_post_status($app['job_id'])!=='publish') return 0;
    $profile = get_post($app['candidate_id']);
    $to = (int)get_post_field('post_author',$id);
    if (!$profile || $profile->post_type!=='candidate' || $profile->post_status!=='publish'
        || !$to || $to===$uid || (int)$profile->post_author!==$to
        || (int)WP_Job_Board_Pro_User::get_user_by_candidate_id($profile->ID)!==$to
        || (int)WP_Job_Board_Pro_User::get_candidate_by_user_id($to)!==$profile->ID
        || WP_Job_Board_Pro_User::get_user_status($to)!=='approved'
        || !class_exists('Raspitajse_Account_Privacy')
        || Raspitajse_Account_Privacy::closed($to) || Raspitajse_Account_Privacy::closed($uid)) return 0;
    return $to;
}

// Direct outreach has no application binding. Require both actual grants and vendor privacy checks.
function rs_directory_contact_allowed($to) {
    $uid=get_current_user_id();
    if (!$uid || !$to || !Access::profile('employer') || !class_exists(Contact::class)
        || !class_exists(Packages::class) || !class_exists('Raspitajse_Account_Privacy')
        || Raspitajse_Account_Privacy::closed($uid) || Raspitajse_Account_Privacy::closed($to)
        || WP_Job_Board_Pro_User::get_user_status($to)!=='approved') return false;
    $id=(int)WP_Job_Board_Pro_User::get_candidate_by_user_id($to);
    if (!$id || !Access::directory($id) || !Packages::get_contact_packages_by_user($uid,true,$id)) return false;
    $profile=get_post($id);
    if (!$profile || $profile->post_type!=='candidate' || $profile->post_status!=='publish'
        || (int)$profile->post_author!==$to || (int)WP_Job_Board_Pro_User::get_user_by_candidate_id($id)!==$to) return false;

    // WPJB reads the candidate from the global post when applying detail restrictions.
    global $post;
    $saved = $post;
    try {
        $post = $profile;
        return Candidate::check_view_candidate_detail() && Candidate::check_restrict_view_contact_info($profile)
            && Candidate::get_display_email($profile) && Contact::check_user_can_contact_candidate($profile);
    } finally {
        $post = $saved;
    }
}

function rs_contact_thread($to) {
    $uid = get_current_user_id();
    $threads = get_posts(['post_type'=>'private_message','post_status'=>'publish','post_parent'=>0,
        'numberposts'=>1,'fields'=>'ids','meta_query'=>['relation'=>'OR',
            [['key'=>'_sender','value'=>$uid],['key'=>'_recipient','value'=>$to]],
            [['key'=>'_sender','value'=>$to],['key'=>'_recipient','value'=>$uid]],
        ]]);
    return $threads[0] ?? 0;
}

add_action('rs_application_contact',static function ($id) {
    $to = rs_contact_recipient($id);
    if (!$to) {
        if (Access::profile('employer') && Tracking::actor_can_manage(get_current_user_id(),$id)) {
            $app = Tracking::application_context($id);
            if (is_wp_error($app) || (int)get_post_field('post_author',$app['job_id'])!==get_current_user_id()) return;
            $reason = __('Prva poruka za ovu prijavu trenutno nije dostupna.', 'raspitajse');
            printf('<p class="rs-contact-note" role="note">%s</p>',esc_html($reason));
        }
        return;
    }
    $thread = rs_contact_thread($to);
    if ($thread) {
        $page = wp_private_message_get_option('message_dashboard_page_id');
        if ($page && Raspitajse_Private::participant($thread,true) && get_permalink($page)) {
            printf('<a class="btn btn-default rs-thread" href="%s">%s</a>',
                esc_url(add_query_arg('id',$thread,get_permalink($page))),esc_html__('Otvori razgovor','raspitajse'));
        }
        return;
    }
    ?>
    <details class="rs-compose">
        <summary><?php esc_html_e('Pošalji poruku','raspitajse'); ?></summary>
        <form method="post" class="send-message-form" id="<?php echo esc_attr(wp_unique_id('rs-contact-')); ?>" aria-live="polite">
            <label><?php esc_html_e('Naslov','raspitajse'); ?><input name="subject" required class="form-control"></label>
            <label><?php esc_html_e('Poruka','raspitajse'); ?><textarea name="message" required class="form-control"></textarea></label>
            <input type="hidden" name="action" value="wp_private_message_send_message">
            <input type="hidden" name="rs_application" value="<?php echo (int)$id; ?>">
            <input type="hidden" name="recipient" value="<?php echo (int)$to; ?>">
            <input type="hidden" name="rs_binding" value="<?php echo esc_attr(wp_create_nonce("rs-contact-$id-$to")); ?>">
            <input type="hidden" name="wp-private-message-send-message-nonce" value="<?php echo esc_attr(wp_create_nonce('wp-private-message-send-message')); ?>">
            <button class="btn btn-theme send-message-btn" type="submit"><?php esc_html_e('Pošalji','raspitajse'); ?></button>
        </form>
    </details>
    <?php
});

add_action('wp-job-board-pro-before-process-send-contact',static function($type,$data){
    if ($type!=='candidate') return;
    $profile=(int)$data['post_id'];
    $to=(int)WP_Job_Board_Pro_User::get_user_by_candidate_id($profile);
    if (!rs_directory_contact_allowed($to) || (int)WP_Job_Board_Pro_User::get_candidate_by_user_id($to)!==$profile) Access::deny();
},-110,2);

foreach (['wp_ajax_', 'wp_ajax_nopriv_'] as $prefix) {
    add_action($prefix.'wp_private_message_send_message', static function () {
        if (!isset($_POST['rs_application']) && !isset($_POST['rs_binding'])) {
            $raw=$_POST['recipient']??'';
            if (!is_string($raw) || (string)(int)$raw!==$raw || (int)$raw<1) Access::deny();
            $to=(int)$raw;
            if (class_exists('WP_Job_Board_Pro_User') && (WP_Job_Board_Pro_User::is_candidate($to)
                || WP_Job_Board_Pro_User::get_candidate_by_user_id($to)) && !rs_directory_contact_allowed($to)) Access::deny();
            return;
        }
        $raw = $_POST['rs_application'] ?? '';
        $id = is_string($raw) && ctype_digit($raw) ? (int)$raw : 0;
        $to = rs_contact_recipient($id);
        $nonce=$_POST['wp-private-message-send-message-nonce']??null;
        if (!$to || !is_string($nonce) || !wp_verify_nonce($nonce,'wp-private-message-send-message')
            || ($_POST['recipient'] ?? '')!==(string)$to || !is_string($_POST['rs_binding'] ?? null)
            || !wp_verify_nonce($_POST['rs_binding'],"rs-contact-$id-$to")) Access::deny();
        if (rs_contact_thread($to)) {
            wp_send_json(['status'=>false,'msg'=>__('Razgovor već postoji. Otvorite Poruke.','raspitajse')]);
        }
    },-110);
}
