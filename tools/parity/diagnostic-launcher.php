<?php
ini_set('display_errors', '0'); ini_set('log_errors', '0'); ob_start();
set_error_handler(static fn() => true);
register_shutdown_function(static function () {
    while (ob_get_level()) { ob_end_clean(); }
    $d = $GLOBALS['parity_diag'] ?? ['classification' => 'UNRESOLVED_WRITE'];
    $d['mu_loaded'] = [];
    if (defined('ABSPATH')) {
        foreach (get_included_files() as $file) {
            if (str_starts_with($file, ABSPATH . 'wp-content/mu-plugins/')) {
                $id = basename($file);
                if (preg_match('/^[A-Za-z0-9_.-]+$/D', $id)) { $d['mu_loaded'][] = str_replace('.', '_', $id); }
            }
        }
    }
    $d['protection_wiring'] = [];
    foreach (['raspitajse_staging_cron_recovery_guard_is_active', 'raspitajse_staging_mail_safety_is_staging', 'raspitajse_staging_as_drop_guard_is_active'] as $fn) {
        $d['protection_wiring'][$fn] = function_exists($fn);
    }
    $d['registered_protection_callbacks'] = [];
    if (function_exists('has_filter')) {
        $d['hostinger_update_callbacks'] = [];
        foreach (['auto_update_plugin', 'auto_update_theme', 'auto_update_core', 'automatic_updater_disabled', 'allow_minor_auto_core_updates', 'allow_major_auto_core_updates'] as $hook) {
            foreach (($GLOBALS['wp_filter'][$hook]->callbacks ?? []) as $priority => $entries) {
                foreach ($entries as $entry) {
                    $callback = $entry['function'];
                    try {
                        $r = is_array($callback) ? new ReflectionMethod($callback[0], $callback[1]) : new ReflectionFunction($callback);
                        if (basename($r->getFileName()) === 'hostinger-auto-updates.php') { $d['hostinger_update_callbacks'][] = ['hook' => $hook, 'priority' => (int)$priority]; }
                    } catch (Throwable $error) { /* No callback execution or private values. */ }
                }
            }
        }
        foreach (['pre_as_enqueue_async_action' => 'raspitajse_staging_as_drop_guard_pre_async', 'pre_as_schedule_single_action' => 'raspitajse_staging_as_drop_guard_pre_single', 'shutdown' => 'raspitajse_staging_disable_action_scheduler_async_dispatch'] as $hook => $fn) {
            $priority = has_filter($hook, $fn);
            $d['registered_protection_callbacks'][$hook] = $priority === false ? 'NOT_REGISTERED_AT_DIAGNOSTIC_STOP' : (string)$priority;
        }
        foreach (['pre_wp_mail', 'wp_mail', 'phpmailer_init'] as $hook) {
            $d['registered_protection_callbacks'][$hook] = 'NOT_REGISTERED_AT_DIAGNOSTIC_STOP';
            foreach (($GLOBALS['wp_filter'][$hook]->callbacks ?? []) as $priority => $entries) {
                foreach ($entries as $entry) {
                    if ($entry['function'] instanceof Closure) {
                        $r = new ReflectionFunction($entry['function']);
                        if (basename($r->getFileName()) === 'raspitajse-staging-mail-safety.php') { $d['registered_protection_callbacks'][$hook] = (string)$priority; }
                    }
                }
            }
        }
    }
    echo 'PARITY_DIAGNOSTIC=' . json_encode($d, JSON_UNESCAPED_SLASHES) . "\n";
    // End here: later WordPress shutdown/queue callbacks must not run.
    exit;
});
set_exception_handler(static function ($error) { exit(91); });
$entry = $argv[1]; $argv = array_merge([$entry], array_slice($argv, 2)); $argc = count($argv);
$_SERVER['argv'] = $argv; $_SERVER['argc'] = $argc;
require $entry;
