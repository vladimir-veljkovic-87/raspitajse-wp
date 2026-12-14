<?php
defined('ABSPATH') || exit;
if (!class_exists('Raspitajse_Private')) {
    require get_template_directory().'/wp-private-message/reply-item.php';
    return;
}
if (!Raspitajse_Private::participant($rpost->ID)) return;
$id = get_post_meta($rpost->ID,'_rs_reply_document',true);
$meta = $id ? get_post_meta($id,'_rs_document',true) : null;
ob_start();
require get_template_directory().'/wp-private-message/reply-item.php';
$item = ob_get_clean();
if ($meta && $meta[1] === 'message' && $meta[2] === $rpost->ID && $meta[3] === (int)$rpost->post_author
    && (int)get_post_field('post_parent',$id) === $rpost->ID) {
    $link = sprintf('<a href="%s">%s</a>',esc_url(wp_get_attachment_url($id)),esc_html__('Preuzmi prilog','raspitajse'));
    $item = str_replace('</li>', $link.'</li>', $item);
}
echo $item;
