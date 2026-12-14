<?php
/** Plugin Name: Raspitajse application review */
defined('ABSPATH') || exit;

use Raspitajse_Communications_Candidate_Application_Tracking as Tracking;
use Raspitajse_Account_Access as Access;

// Superio can replace the employer's job list with a requested job ID.
function rs_review_job_allowed($id) {
    if (!is_scalar($id) || !ctype_digit((string)$id) || !(int)$id || !Access::allowed('job_applicants')) return false;
    $actor = WP_Job_Board_Pro_User::get_user_id();
    return $actor && (int)get_post_field('post_author',(int)$id) === (int)$actor
        && get_post_type((int)$id) === 'job_listing'
        && (WP_Job_Board_Pro_User::is_employee() || Access::job(true,(int)$id));
}
add_filter('pre_do_shortcode_tag',static function ($value,$tag) {
    if ($tag === 'wp_job_board_pro_job_applicants' && !empty($_GET['job_id']) && !rs_review_job_allowed($_GET['job_id'])) {
        return '';
    }
    return $value;
},PHP_INT_MAX,2);
foreach (['applicants_pagination','show_applicants','show_approved_applicants','show_rejected_applicants'] as $route) {
    add_action('wjbp_ajax_wp_job_board_pro_ajax_'.$route,static function () {
        if (!rs_review_job_allowed($_POST['job_id'] ?? null)) Access::deny();
    },-100);
}

add_action('wp_job_board_pro_after_applicant_content',static function ($id) {
    if (!class_exists(Tracking::class) || !Access::profile('employer') || !Tracking::actor_can_manage(get_current_user_id(),$id)) return;
    $context = Tracking::application_context($id);
    if (is_wp_error($context) || get_post_status($id)!=='publish') return;
    $candidate = $context['candidate_id'];
    $owner = (int)WP_Job_Board_Pro_User::get_user_by_candidate_id($candidate);
    if (!$owner || (int)get_post_field('post_author',$id)!==$owner) return;
    $heading = wp_unique_id('rs-review-');
    ?>
    <div class="rs-review">
        <button class="btn btn-theme rs-review-open" type="button" aria-haspopup="dialog"><?php esc_html_e('Pregled prijave','raspitajse'); ?></button>
        <dialog aria-labelledby="<?php echo esc_attr($heading); ?>">
            <form method="dialog"><button type="submit" class="btn btn-default"><?php esc_html_e('Zatvori','raspitajse'); ?></button></form>
            <h3 id="<?php echo esc_attr($heading); ?>"><?php echo esc_html(get_the_title($id)); ?></h3>
            <p><?php echo esc_html(get_the_title($context['job_id'])); ?></p>
            <p><?php echo esc_html(get_post_meta($id,'_applicant_message',true)); ?></p>
            <?php foreach ((array)get_post_meta($id,'_applicant_cv_file_id',true) as $file) {
                $meta = get_post_meta((int)$file,'_rs_document',true);
                if (!$meta || $meta[2] !== $candidate || $meta[3] !== $owner || !in_array($meta[1],['cv','application'],true)) continue;
                $url = wp_get_attachment_url((int)$file);
                if ($url) printf('<a class="btn btn-theme" href="%s">%s</a>',esc_url(add_query_arg('object',$id,$url)),esc_html__('Preuzmi CV','raspitajse'));
            } ?>
            <?php do_action('rs_application_contact',$id); ?>
        </dialog>
    </div>
    <?php
});
