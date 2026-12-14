<?php
defined('ABSPATH') || exit;
if (!class_exists('Raspitajse_Document_Forms')) {
    require get_template_directory().'/wp-private-message/reply-message-form.php';
    return;
}
if (!Raspitajse_Private::participant($parent,true)) return;
?>
<div class="reply-message-form-wrapper">
<form id="reply-message-form" class="reply-message-form" method="post" enctype="multipart/form-data"
      action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-rs-private>
    <textarea name="message" class="form-control" required aria-label="<?php esc_attr_e('Poruka','superio-child'); ?>" placeholder="<?php esc_attr_e('Write your message...', 'superio'); ?>"></textarea>
    <?php Raspitajse_Document_Forms::control('message'); ?>
    <p role="alert" class="text-danger"></p>
    <?php wp_nonce_field('wp-private-message-reply-message','wp-private-message-reply-message-nonce'); ?>
    <input type="hidden" name="parent" value="<?php echo esc_attr($parent); ?>">
    <input type="hidden" name="action" value="wp_private_message_reply_message">
    <button type="submit" class="button btn btn-theme reply-message-btn"><?php esc_html_e('Send','superio'); ?></button>
</form>
</div>
