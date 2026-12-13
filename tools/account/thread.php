<?php
// Separate requests because the vendor handlers terminate after emitting JSON.
if (PHP_SAPI !== 'cli' || !is_file('/tmp/rs2715-disposable')) { exit(2); }
define('DOING_AJAX', true);
require dirname(__DIR__).'/data-readiness/bootstrap.php';
wp_suspend_cache_invalidation(false);
require ABSPATH.'wp-content/plugins/wp-private-message/includes/class-private-message.php';
require ABSPATH.'wp-content/plugins/wp-private-message/includes/class-mixes.php';
require ABSPATH.'wp-content/mu-plugins/raspitajse-private.php';
function wp_private_message_get_option($key, $default = false) { return $default; }
// Simulate only the theme renderer and its read receipt.
class WP_Private_Message_Template_Loader {
    static function get_template_part($name,$args) {
        if ($name === 'reply-section') {
            update_post_meta($args['post']->ID,'_read_'.get_current_user_id(),'yes');
        }
        return 'fixture';
    }
}
[$message,$other,$recipient,$sender] = json_decode(file_get_contents('/tmp/rs-thread.json'),true);
$op = $argv[1];
wp_set_current_user($op === 'delete_message' ? $sender : $recipient);
$_POST = ['parent'=>$message,'message_id'=>$message,'message'=>'fixture',
    'nonce'=>wp_create_nonce('wp-private-message-'.($op === 'choose_message' ? 'choose' : 'delete').'-message-nonce'),
    'wp-private-message-reply-message-nonce'=>wp_create_nonce('wp-private-message-reply-message')];
remove_action('shutdown','wp_ob_end_flush_all',1);
ob_start();
register_shutdown_function(static function () use ($op,$message,$other,$recipient) {
    global $wpdb;
    $data = json_decode(ob_get_clean(),true);
    $ok = match ($op) {
        'choose_message' => get_post_meta($message,'_read_'.$recipient,true) === 'yes',
        'reply_message' => count(get_posts(['post_type'=>'private_message','post_parent'=>$message,'author'=>$recipient])) === 1,
        'delete_message' => !get_post($message) && !$wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $wpdb->posts WHERE post_type='private_message' AND (ID=%d OR post_parent=%d)",
            $message,$message)),
    };
    if (!$ok || empty($data['status']) || !get_post($other)) { fwrite(STDERR,"FAIL $op\n"); exit(1); }
    echo "PASS participant $op\n";
});
do_action('wp_ajax_wp_private_message_'.$op);
