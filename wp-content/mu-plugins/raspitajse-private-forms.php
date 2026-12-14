<?php
/** Plugin Name: Raspitajse private document forms */
defined('ABSPATH') || exit;

use Raspitajse_Account_Access as Access;
use Raspitajse_Private as Privacy;

final class Raspitajse_Document_Forms {
    public static function fail() {
        wp_send_json(['status'=>false, 'msg'=>__('Dokument nije sačuvan. Proverite format, veličinu i dostupnost privatnog skladišta.', 'raspitajse')],
            doing_action('wp_ajax_wp_private_message_reply_message') ? 200 : 400);
    }

    public static function types($scope) {
        $types = $scope === 'cv' ? WP_Job_Board_Pro_Image::get_allowed_mime_types('_candidate_cv_attachment')
            : ['pdf'=>'application/pdf','doc'=>'application/msword','docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        return array_filter(array_intersect_key($types, array_flip(['pdf','doc','docx','txt','rtf','odt'])));
    }

    public static function control($scope) {
        $accept = '.' . implode(',.', array_keys(self::types($scope)));
        ?>
        <label><?php esc_html_e('Priloži dokument', 'raspitajse'); ?>
        <input type="file" name="<?php echo $scope === 'cv' ? '_candidate_cv_attachment' : 'document'; ?>"
            accept="<?php echo esc_attr($accept); ?>" <?php if ($scope === 'cv') echo 'required'; ?>></label>
        <?php
    }

    public static function upload($scope, $object) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $file = $_FILES[$scope === 'cv' ? '_candidate_cv_attachment' : 'document'] ?? [];
        $types = self::types($scope);
        if (!$types || empty($file['tmp_name']) || !is_string($file['tmp_name']) || !empty($file['error'])
            || !wp_check_filetype($file['name'],$types)['ext']
            || !is_uploaded_file($file['tmp_name']) || !Privacy::root()) {
            self::fail();
        }
        if ($scope === 'pending_reply') {
            // No read permission until WP Private Message assigns the final reply ID.
            add_filter('wp_handle_upload_prefilter', static function ($incoming) use ($object) {
                return empty($incoming['error']) ? Privacy::prepare($incoming,'pending_reply',$object) : $incoming;
            }, PHP_INT_MAX);
        }
        $result = wp_handle_upload($file, ['test_form'=>false,'mimes'=>$types]);
        if (empty($result['file']) || !str_starts_with($result['file'], 'rs-protected/')) {
            self::fail();
        }
        $id = wp_insert_attachment(['post_title'=>'Document','post_mime_type'=>$result['type'],
            'post_status'=>'inherit','post_author'=>get_current_user_id()], $result['file'], $object);
        $meta = $id ? get_post_meta($id,'_rs_document',true) : null;
        if (!$meta || $meta !== [basename($result['file']),$scope,$object,get_current_user_id()]) {
            self::fail();
        }
        return $id;
    }
}

use Raspitajse_Document_Forms as Forms;

add_action('wp-job-board-pro-resume-form-status', static function ($status,$candidate) {
    if (!$candidate || Access::profile('candidate') !== (int)$candidate) return;
    foreach ((array)get_post_meta($candidate,'_candidate_cv_attachment',true) as $id=>$url) {
        $meta = get_post_meta($id,'_rs_document',true);
        if ($meta && $meta[1] === 'cv' && $meta[2] === (int)$candidate && $meta[3] === get_current_user_id()) {
            printf('<a href="%s">%s</a>',esc_url(wp_get_attachment_url($id)),esc_html__('Preuzmi CV','raspitajse'));
        }
    }
    ?>
    <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="rs_private_cv">
        <?php wp_nonce_field('rs_private_cv_'.$candidate); Forms::control('cv'); ?>
        <button type="submit"><?php esc_html_e('Dodaj CV','raspitajse'); ?></button>
    </form>
    <?php
},10,2);

add_action('admin_post_rs_private_cv', static function () {
    $candidate = Access::profile('candidate');
    if (!$candidate || !wp_verify_nonce($_POST['_wpnonce'] ?? '', 'rs_private_cv_'.$candidate)) Access::deny();
    $id = Forms::upload('cv',$candidate);
    $old = get_post_meta($candidate,'_candidate_cv_attachment',true);
    $files = $old ?: [];
    if (!is_array($files)) Forms::fail();
    $files[$id] = wp_get_attachment_url($id);
    if (!update_post_meta($candidate,'_candidate_cv_attachment',$files,$old)) Forms::fail();
    wp_safe_redirect(wp_get_referer() ?: home_url('/user-dashboard/'),303);
    exit;
});

// The vendor fires this after nonce and participant checks, before inserting the reply.
add_action('wp-private-message-before-reply-message', static function () {
    if (!isset($_FILES['document']) || $_FILES['document']['error'] === UPLOAD_ERR_NO_FILE) return;
    $parent = (int)$_POST['parent'];
    if (!Privacy::participant($parent,true)) Access::deny();
    $id = Forms::upload('pending_reply',$parent);
    add_action('wp-private-message-after-reply-message', static function ($reply,$thread,$author) use ($id,$parent) {
        $meta = get_post_meta($id,'_rs_document',true);
        if ((int)$thread !== $parent || (int)get_post_field('post_parent',$reply) !== $parent
            || (int)get_post_field('post_author',$reply) !== $author || $author !== $meta[3]
            || !Privacy::participant($reply)) Forms::fail();
        $meta[1] = 'message';
        $meta[2] = $reply;
        if (!wp_update_post(['ID'=>$id,'post_parent'=>$reply]) || !add_post_meta($reply,'_rs_reply_document',$id,true)
            || !update_post_meta($id,'_rs_document',$meta)) Forms::fail();
    },-100,3);
});

add_action('wp_enqueue_scripts', static function () {
    if (is_user_logged_in()) wp_enqueue_script('rs-private-reply',plugins_url('rs-private-reply.js',__FILE__),[], '2.72.4.2',true);
});

// Verify the final application binding before its notification is composed.
add_filter('wp-job-board-pro-email-content-args-internal-apply', static function ($args,$app) {
    if (empty($_FILES['cv_file']['name']) && empty($_POST['apply_cv_id'])) return $args;
    $candidate = Access::profile('candidate');
    $ids = get_post_meta($app,'_applicant_cv_file_id',true);
    if (!$candidate || !$ids || (int)get_post_meta($app,'_applicant_candidate_id',true) !== $candidate
        || (int)get_post_meta($app,'_applicant_job_id',true) !== (int)$args['job']->ID) Forms::fail();
    $links = [];
    foreach ((array)$ids as $id) {
        $meta = get_post_meta($id,'_rs_document',true);
        if (!$meta || $meta[2] !== $candidate || $meta[3] !== get_current_user_id()
            || !in_array($meta[1],['application','cv'],true)) Forms::fail();
        $links[] = add_query_arg('object',$app,wp_get_attachment_url($id));
    }
    $args['cv_file_url'] = implode(', ', $links);
    return $args;
},10,2);
