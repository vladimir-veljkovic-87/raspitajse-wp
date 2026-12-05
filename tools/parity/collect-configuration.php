<?php
/** Injected before closing the accepted isolated schema connection. Exact SELECTs only. */
$parityPrefix = $GLOBALS['table_prefix'];
if (!preg_match('/^[A-Za-z0-9_]+$/D', $parityPrefix)) { throw new RuntimeException('EVIDENCE_SANITIZATION_FAILED'); }
$parityCounts = ['read' => 0, 'mutating' => 0, 'unknown' => 0];
$parityRead = static function ($sql) use ($db, &$parityCounts) {
    $parityCounts['read']++;
    $result = mysqli_query($db, $sql);
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
};
$parityOptions = [];
foreach (['active_plugins', 'active_sitewide_plugins', 'stylesheet', 'template', 'woocommerce_custom_orders_table_enabled', 'siteurl', 'home', 'db_version'] as $name) {
    // Both identifier and option name come from fixed code, never runtime/user input.
    $rows = $parityRead("SELECT option_value FROM `{$parityPrefix}options` WHERE option_name='$name' LIMIT 1");
    $parityOptions[$name] = $rows[0]['option_value'] ?? '';
}
$parityPlugins = static function ($value, $network = false) {
    if ($value === '') { return []; }
    $parsed = unserialize($value, ['allowed_classes' => false]);
    if (!is_array($parsed)) { throw new RuntimeException('EVIDENCE_SANITIZATION_FAILED'); }
    $ids = [];
    foreach ($network ? array_keys($parsed) : $parsed as $entry) {
        if (!is_string($entry) || !preg_match('~^[A-Za-z0-9_.-]+(?:/[A-Za-z0-9_.-]+)*\.php$~D', $entry) || str_contains($entry, '..')) { throw new RuntimeException('EVIDENCE_SANITIZATION_FAILED'); }
        $ids[] = 'plugins__' . str_replace(['/', '.'], ['__', '_'], $entry);
    }
    sort($ids); return $ids;
};
$parityActive = $parityPlugins($parityOptions['active_plugins']);
$parityNetwork = $parityPlugins($parityOptions['active_sitewide_plugins'], true);
$parityTheme = static function ($name) { if (!preg_match('/^[A-Za-z0-9_-]+$/D', $name)) { throw new RuntimeException('EVIDENCE_SANITIZATION_FAILED'); } return $name; };
$parityDb = $parityRead('SELECT VERSION() AS version, @@character_set_database AS charset, @@collation_database AS collation, @@sql_mode AS sql_mode')[0];
$parityDbVersion = preg_replace('/[^A-Za-z0-9_.+-]/', '_', $parityDb['version']);
$parityFlag = static fn($name) => defined($name) && (bool)constant($name);
$normalFlags = [];
foreach (['WP_DEBUG', 'WP_DEBUG_LOG', 'WP_CACHE', 'DISABLE_WP_CRON', 'AUTOMATIC_UPDATER_DISABLED', 'WP_AUTO_UPDATE_CORE', 'WP_HTTP_BLOCK_EXTERNAL', 'WP_ACCESSIBLE_HOSTS'] as $name) {
    $normalFlags[$name] = defined($name) ? ((bool)constant($name) ? 'DEFINED_ENABLED' : 'DEFINED_DISABLED') : 'DEFAULT_NOT_DEFINED';
}
$parityConfig = [
    'environment' => wp_get_environment_type(), 'wp_version' => $GLOBALS['wp_version'], 'db_core_version' => $GLOBALS['wp_db_version'], 'db_runtime_version' => (int)$parityOptions['db_version'],
    'php_version' => PHP_VERSION, 'db_engine_version' => $parityDbVersion, 'db_charset' => $parityDb['charset'], 'db_collation' => $parityDb['collation'],
    'db_sql_mode' => $parityDb['sql_mode'] === '' ? [] : explode(',', $parityDb['sql_mode']),
    'active_plugins' => $parityActive, 'network_plugins' => $parityNetwork,
    'stylesheet' => $parityTheme($parityOptions['stylesheet']), 'template' => $parityTheme($parityOptions['template']),
    'hpos_authority' => $parityOptions['woocommerce_custom_orders_table_enabled'] === 'yes' ? 'HPOS_CONFIGURED' : ($parityOptions['woocommerce_custom_orders_table_enabled'] === 'no' ? 'LEGACY_CONFIGURED' : 'LEGACY_DEFAULT_OPTION_ABSENT'),
    'wpforms_edition' => in_array('plugins__wpforms-lite__wpforms_php', $parityActive, true) ? 'LITE_ACTIVE' : 'LITE_INSTALLED_NOT_ACTIVE',
    'site_environment_hash' => hash('sha256', $parityOptions['siteurl']), 'home_environment_hash' => hash('sha256', $parityOptions['home']),
    'debug' => $parityFlag('WP_DEBUG'), 'debug_log' => $parityFlag('WP_DEBUG_LOG'), 'cron_disabled' => $parityFlag('DISABLE_WP_CRON'),
    'updates_disabled' => $parityFlag('AUTOMATIC_UPDATER_DISABLED'), 'http_blocked' => $parityFlag('WP_HTTP_BLOCK_EXTERNAL'),
    'external_cache_loaded' => (bool)wp_using_ext_object_cache(), 'secret_db_wiring' => defined('DB_PASSWORD') && DB_PASSWORD !== '',
    'log_errors' => (bool)ini_get('log_errors'), 'display_errors' => (bool)ini_get('display_errors'),
    'uploads_writable' => is_writable(ABSPATH . 'wp-content/uploads'),
    'web_https_verified' => false, 'owned_runner_wiring_verified' => false, 'mail_wiring_verified' => false, 'monitoring_verified' => false,
    'normal_constant_configuration' => $normalFlags,
    'probe_isolation' => 'SHORTINIT_NO_COMPONENTS_NO_CACHE_NO_TRANSPORT',
    'cache_configuration' => $parityFlag('WP_CACHE') ? 'WP_CACHE_CONFIGURED_DROPIN_EXCLUDED_FROM_PROBE' : 'WP_CACHE_DISABLED_DROPIN_EXCLUDED_FROM_PROBE',
    'wpforms_storage' => 'LITE_OPTIONS_METADATA_NO_PRO_ENTRY_SUBSYSTEM',
    'web_https_configuration' => str_starts_with($parityOptions['home'], 'https://') && str_starts_with($parityOptions['siteurl'], 'https://'),
];
$e['parity_configuration'] = $parityConfig;
$e['parity_sql'] = $parityCounts;
unset($parityOptions, $parityDb);
