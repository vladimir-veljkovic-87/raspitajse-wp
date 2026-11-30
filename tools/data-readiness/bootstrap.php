<?php
/** Dedicated disposable runtime. Never reads any wp-config.php. */
if (PHP_SAPI !== 'cli' || getenv('RS2715_DISPOSABLE') !== 'yes' || !is_file('/tmp/rs2715-disposable')) {
    throw new RuntimeException('DISPOSABLE_RUNTIME_REQUIRED');
}
if (getenv('WP_ENVIRONMENT_TYPE') !== 'local' || getenv('RS2715_DB') !== 'rs2715') {
    throw new RuntimeException('ENVIRONMENT_REJECTED');
}
define('WP_ENVIRONMENT_TYPE', 'local');
define('ABSPATH', dirname(__DIR__, 2) . '/');
define('DB_NAME', 'rs2715');
define('DB_USER', 'root');
define('DB_PASSWORD', '');
define('DB_HOST', 'localhost:/tmp/rs2715-db.sock');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', '');
define('WP_CONTENT_DIR', '/tmp/rs2715-content');
define('WP_CONTENT_URL', 'http://example.invalid/content');
define('WP_HOME', 'http://example.invalid');
define('WP_SITEURL', 'http://example.invalid');
define('WP_INSTALLING', true);
define('DISABLE_WP_CRON', true);
define('AUTOMATIC_UPDATER_DISABLED', true);
define('WP_AUTO_UPDATE_CORE', false);
define('WP_HTTP_BLOCK_EXTERNAL', true);
define('WP_DEBUG', false);
$table_prefix = 'rs2715_';
$GLOBALS['rs2715_transports'] = ['http' => 0, 'mail' => 0, 'scheduler' => 0, 'payment' => 0];
$deny = static function ($kind) {
    $GLOBALS['rs2715_transports'][$kind]++;
    throw new RuntimeException('TRANSPORT_REJECTED');
};
foreach (['pre_http_request' => 'http', 'pre_wp_mail' => 'mail', 'pre_schedule_event' => 'scheduler'] as $hook => $kind) {
    $GLOBALS['wp_filter'][$hook][PHP_INT_MIN][] = ['function' => static fn() => $deny($kind), 'accepted_args' => 0];
}
require ABSPATH . 'wp-settings.php';
if (wp_get_environment_type() !== 'local' || $wpdb->dbname !== 'rs2715' || $wpdb->prefix !== 'rs2715_') {
    throw new RuntimeException('RUNTIME_IDENTITY_REJECTED');
}
if (($argv[1] ?? '') === 'install') {
    require ABSPATH . 'wp-admin/includes/upgrade.php';
    // Schema and minimal site defaults only: no install email, cron or remote actions.
    make_db_current_silent();
    populate_options();
    populate_roles();
    add_role('candidate', 'Synthetic candidate', ['read' => true]);
    add_role('employer', 'Synthetic employer', ['read' => true]);
    echo "PASS: DISPOSABLE_SCHEMA_INSTALLED\n";
    return;
}
foreach (['candidate', 'employer', 'job_listing', 'job_applicant', 'private_message', 'job_package', 'product'] as $type) {
    register_post_type($type, ['public' => false, 'supports' => []]);
}
register_post_status('expired', ['public' => false]);
register_taxonomy('job_listing_category', ['job_listing'], ['public' => false]);
require ABSPATH . 'wp-content/mu-plugins/raspitajse-candidate-desired-positions.php';
require ABSPATH . 'wp-content/plugins/raspitajse-communications/includes/class-candidate-application-tracking.php';
wp_suspend_cache_invalidation(true);
// Disposable loader deliberately leaves site-wide derived counters unchanged.
remove_action('user_register', 'wp_maybe_update_user_counts', 10);
