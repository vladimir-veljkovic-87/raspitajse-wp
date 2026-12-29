<?php
// Local hook contract only. Never install this fixture in WordPress.
if (PHP_SAPI !== 'cli' || !is_file('/.dockerenv') || glob('/sys/class/net/*') !== ['/sys/class/net/lo']) exit(2);
define('ABSPATH', '/fresh/');
define('WPINC', 'wp-includes');
require ABSPATH.'wp-includes/plugin.php';
require ABSPATH.'wp-includes/class-wp-error.php';
foreach (['pre_wp_mail'=>false, 'pre_schedule_event'=>false,
    'action_scheduler_allow_async_request_runner'=>false,
    'pre_as_enqueue_async_action'=>0, 'pre_as_schedule_single_action'=>0,
    'pre_as_schedule_recurring_action'=>0, 'pre_as_schedule_cron_action'=>0,
    'automatic_updater_disabled'=>true, 'pre_http_request'=>new WP_Error('isolated')] as $hook=>$deny) {
    add_filter($hook,static fn()=>$deny,PHP_INT_MAX);
    $result=apply_filters($hook,null);
    if ($result!==$deny) exit(1);
    echo "PASS filter $hook\n";
}
// A callback registered later at the same priority can override the result.
add_filter('pre_wp_mail',static fn()=>null,PHP_INT_MAX);
if (apply_filters('pre_wp_mail',null)!==null) exit(1);
echo "PASS late override demonstrates need for independent transport boundary\n";
