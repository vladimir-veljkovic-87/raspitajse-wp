<?php
/** One authorized diagnostic: throw before writes, retain classes/callsites only. */
$GLOBALS['parity_diag'] = ['read' => 0, 'mutating' => 0, 'unknown' => 0, 'http' => 0, 'mail' => 0, 'scheduler' => 0, 'payment' => 0, 'classification' => 'UNRESOLVED_WRITE'];
function parity_add($hook, $fn) {
    if (function_exists('add_filter')) { add_filter($hook, $fn, PHP_INT_MIN); }
    else { $GLOBALS['wp_filter'][$hook][PHP_INT_MIN][] = ['function' => $fn, 'accepted_args' => 1]; }
}
foreach (['DISABLE_WP_CRON' => true, 'AUTOMATIC_UPDATER_DISABLED' => true, 'WP_AUTO_UPDATE_CORE' => false, 'WP_HTTP_BLOCK_EXTERNAL' => true, 'LITESPEED_OC_FAILURE' => true] as $name => $value) {
    if (!defined($name)) { define($name, $value); }
    if (constant($name) !== $value) { throw new RuntimeException('PRELOAD_CONFLICT'); }
}
parity_add('enable_loading_object_cache_dropin', static fn() => false);
parity_add('enable_loading_advanced_cache_dropin', static fn() => false);
parity_add('pre_option_cron', static fn() => []);
parity_add('pre_option_elementor_safe_mode', static fn() => '0');
parity_add('muplugins_loaded', static function () { throw new RuntimeException('DIAGNOSTIC_MU_BOUNDARY'); });
foreach (['pre_http_request' => 'http', 'pre_wp_mail' => 'mail', 'phpmailer_init' => 'mail', 'pre_schedule_event' => 'scheduler', 'pre_reschedule_event' => 'scheduler', 'pre_clear_scheduled_hook' => 'scheduler', 'pre_unschedule_event' => 'scheduler', 'action_scheduler_before_execute' => 'scheduler', 'action_scheduler_run_queue' => 'scheduler', 'woocommerce_payment_complete' => 'payment'] as $hook => $kind) {
    parity_add($hook, static function () use ($kind) { $GLOBALS['parity_diag'][$kind]++; throw new RuntimeException('TRANSPORT_BLOCKED'); });
}
parity_add('query', static function ($query) {
    if (wp_get_environment_type() !== 'staging' || realpath(ABSPATH) !== '/home/u601262303/domains/raspitajse.com/public_html/public_html_stage') { throw new RuntimeException('SCOPE_REJECTED'); }
    $q = ltrim($query);
    if (preg_match('/^(INSERT|UPDATE|DELETE|REPLACE|ALTER|CREATE|DROP|TRUNCATE)\b/i', $q, $match)) {
        $d = &$GLOBALS['parity_diag']; $d['mutating']++; $d['operation'] = strtoupper($match[1]);
        $d['table_class'] = str_contains($q, $GLOBALS['wpdb']->options) ? 'OPTIONS' : 'OTHER';
        $normalized = preg_replace('/\x27(?:[^\x27\\\\]|\\\\.)*\x27|\x22(?:[^\x22\\\\]|\\\\.)*\x22/s', '?', $q);
        $normalized = preg_replace('/\b[0-9]+\b/', '?', $normalized);
        $d['normalized_statement_sha256'] = hash('sha256', $normalized);
        $calls = []; $d['callsites'] = [];
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            $fn = $frame['function'] ?? 'UNKNOWN';
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $fn)) { $calls[] = $fn; }
            $file = $frame['file'] ?? '';
            if (str_starts_with($file, ABSPATH)) {
                $relative = substr($file, strlen(ABSPATH));
                if (preg_match('~^[A-Za-z0-9_./-]+$~D', $relative)) { $d['callsites'][] = ['component' => str_replace(['/', '.', '-'], '_', $relative), 'line' => (int)($frame['line'] ?? 0)]; }
            }
        }
        $d['functions'] = array_values(array_unique($calls));
        if (array_intersect($calls, ['wp_schedule_event', 'wp_schedule_single_event', 'wp_unschedule_event', 'set_transient', 'set_site_transient'])) { $d['classification'] = 'CACHE_OR_CRON_WRITE'; }
        elseif (array_intersect($calls, ['dbDelta', 'wp_upgrade', 'maybe_upgrade'])) { $d['classification'] = 'VENDOR_SCHEMA_MIGRATION_WRITE'; }
        elseif ($d['table_class'] === 'OPTIONS' && preg_match('/(?:_transient_|_site_transient_|auto_update_|db_version|can_compress_scripts|hostinger_)/', $q)) { $d['classification'] = 'BOOTSTRAP_METADATA_WRITE'; }
        elseif ($d['table_class'] === 'OTHER') { $d['classification'] = 'BUSINESS_DATA_WRITE'; }
        throw new RuntimeException('WRITE_BLOCKED_BEFORE_EXECUTION');
    }
    if (!preg_match('/^(SELECT|SHOW|DESCRIBE)\b/i', $q) || preg_match('/\b(OUTFILE|DUMPFILE|LOAD_FILE|SLEEP|BENCHMARK|GET_LOCK)\b/i', $q)) {
        $GLOBALS['parity_diag']['unknown']++; throw new RuntimeException('UNKNOWN_SQL_BLOCKED');
    }
    $GLOBALS['parity_diag']['read']++; return $query;
});
