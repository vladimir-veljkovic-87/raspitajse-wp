<?php
/** Minimal SHORTINIT: no wpdb constructor, no persistent cache, no MU/plugins/themes. */
require_once __DIR__ . '/schema-attestor.php';
require_once __DIR__ . '/schema-isolation.php';
ini_set('display_errors', '0');
ini_set('log_errors', '0');
ob_start();
$completed = false;
$stage = 'START';
$gate = null;
$isolationEvidence = null;
$nativeSodiumAtEntry = extension_loaded('sodium') && function_exists('sodium_crypto_box');
register_shutdown_function(static function () use (&$completed, &$stage, &$gate) {
    if ($completed) { return; }
    while (ob_get_level()) { ob_end_clean(); }
    $e = ['result' => 'PARTIAL', 'reason' => 'DATA_SCHEMA_GAP_REMAINS', 'phase' => $stage,
        'sql' => $gate ? $gate->counts : ['read' => 0, 'mutating' => 0, 'unknown' => 0]];
    $e['evidence_sha256'] = hash('sha256', rs_schema_json($e));
    echo 'RS_DATA_SCHEMA=' . rs_schema_json($e) . "\n";
});
set_error_handler(static function ($code, $message) {
    // Configs may repeat these already enforced constants. Never emit the warning text.
    if (preg_match('/^Constant (SHORTINIT|WP_CONTENT_DIR|WP_DISABLE_FATAL_ERROR_HANDLER|DISABLE_WP_CRON|AUTOMATIC_UPDATER_DISABLED|WP_AUTO_UPDATE_CORE|WP_HTTP_BLOCK_EXTERNAL|WP_DEBUG|WP_DEBUG_LOG) already defined$/D', $message)) { return true; }
    if (error_reporting() & $code) { throw new RuntimeException('PHP_ERROR'); } return true;
});
try {
    $local = ($argv[1] ?? '') === 'local-test';
    if ($local && (!is_file('/.dockerenv') || !is_file('/tmp/rs27154/disposable'))) { throw new RuntimeException('LOCAL_BOUNDARY'); }
    if (!$local && ($argv[1] ?? '') !== 'staging') { throw new RuntimeException('MODE_REJECTED'); }
    $root = $local ? dirname(__DIR__, 2) : '/home/u601262303/domains/raspitajse.com/public_html/public_html_stage';
    if (realpath($root) !== $root || is_link($root)) { throw new RuntimeException('PATH_REJECTED'); }
    foreach (['.maintenance', 'wp-content/db.php', 'wp-content/sunrise.php', 'wp-content/advanced-cache.php'] as $relative) {
        if (file_exists($root . '/' . $relative) || is_link($root . '/' . $relative)) { throw new RuntimeException('DROPIN_REJECTED'); }
    }
    define('ABSPATH', $root . '/');
    define('WP_CONTENT_DIR', $root . '/wp-content');
    foreach (['SHORTINIT' => true, 'WP_DISABLE_FATAL_ERROR_HANDLER' => true, 'DISABLE_WP_CRON' => true,
        'AUTOMATIC_UPDATER_DISABLED' => true, 'WP_AUTO_UPDATE_CORE' => false, 'WP_HTTP_BLOCK_EXTERNAL' => true,
        'WP_DEBUG' => false, 'WP_DEBUG_LOG' => false] as $name => $value) { define($name, $value); }
    foreach (['enable_loading_object_cache_dropin', 'enable_loading_advanced_cache_dropin', 'enable_wp_debug_mode_checks'] as $hook) {
        $GLOBALS['wp_filter'][$hook][PHP_INT_MIN][] = ['function' => static fn() => false, 'accepted_args' => 0];
    }
    require_once ABSPATH . 'wp-includes/class-wpdb.php';
    final class RS_Deferred_DB extends wpdb {
        public function __construct() { $this->ready = false; $this->show_errors = false; }
        public function query($query) { throw new RuntimeException('UNEXPECTED_BOOTSTRAP_SQL'); }
        public function db_connect($allow_bail = true) { throw new RuntimeException('UNEXPECTED_BOOTSTRAP_CONNECT'); }
        public function init_charset() {}
        public function set_prefix($prefix, $set_table_names = true) {
            if (is_multisite()) { throw new RuntimeException('MULTISITE_REJECTED'); }
            return parent::set_prefix($prefix, $set_table_names);
        }
        public function connectReadOnly(): mysqli {
            $parts = $this->parse_db_host(DB_HOST);
            if (!$parts) { throw new RuntimeException('HOST_REJECTED'); }
            [$host, $port, $socket, $ipv6] = $parts;
            if ($ipv6 && extension_loaded('mysqlnd')) { $host = '[' . $host . ']'; }
            // No init command, session SET, parent constructor, reconnect, or multi-query.
            $db = mysqli_init();
            mysqli_options($db, MYSQLI_OPT_CONNECT_TIMEOUT, 10);
            if (!mysqli_real_connect($db, $host, DB_USER, DB_PASSWORD, DB_NAME, $port, $socket, 0)) { throw new RuntimeException('CONNECT_FAILED'); }
            return $db;
        }
    }
    $GLOBALS['wpdb'] = new RS_Deferred_DB();
    $stage = 'SHORTINIT';
    if ($local) {
        require '/tmp/rs27154/config.php';
        require ABSPATH . 'wp-settings.php';
    } else {
        // Only PHP consumes configuration in memory; no config contents are inspected or emitted.
        $config = $root . '/wp-config.php';
        if (!is_file($config) || is_link($config) || realpath($config) !== $config) {
            $isolationEvidence = ['pass' => false, 'predicate' => 'TASK_OR_CONFIG_IDENTITY_MISMATCH', 'category' => 'CONFIG', 'count' => 1, 'component_id' => 'component_' . hash('sha256', $config)];
            throw new RuntimeException('CONFIG_BOUNDARY');
        }
        require $config;
    }
    if (!function_exists('wp_get_environment_type') || wp_get_environment_type() !== ($local ? 'local' : 'staging') || is_multisite()) { throw new RuntimeException('ENVIRONMENT_REJECTED'); }
    if (!($GLOBALS['wpdb'] instanceof RS_Deferred_DB) || wp_using_ext_object_cache()) { throw new RuntimeException('BOOTSTRAP_BOUNDARY'); }
    if ($local) {
        $core = [];
        foreach (get_included_files() as $file) {
            if (str_starts_with($file, ABSPATH . 'wp-includes/') || $file === ABSPATH . 'wp-settings.php') {
                $core[substr($file, strlen(ABSPATH))] = hash('sha256', str_replace("\r\n", "\n", file_get_contents($file)));
            }
        }
        ksort($core);
        file_put_contents('/tmp/rs27154/core.json', json_encode($core, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    }
    $coreManifest = json_decode(file_get_contents($argv[4]), true, 512, JSON_THROW_ON_ERROR);
    $taskFiles = array_map(static fn($name) => __DIR__ . '/' . $name, ['schema-cli.php', 'schema-attestor.php', 'schema-contract.php', 'schema-isolation.php']);
    if (($argv[5] ?? '') === 'identity-only') {
        $catalog = json_decode(file_get_contents($argv[6]), true, 512, JSON_THROW_ON_ERROR);
        $e = rs_schema_discover_core(get_included_files(), $root, $coreManifest, $catalog['files'], $taskFiles,
            $local ? '/tmp/rs27154/config.php' : $root . '/wp-config.php', SHORTINIT === true,
            array_map('did_action', ['muplugins_loaded', 'plugins_loaded', 'setup_theme', 'after_setup_theme', 'init', 'wp_loaded']));
        $e['database_connected'] = false;
        $e['sql'] = ['read' => 0, 'mutating' => 0, 'unknown' => 0];
        $e['evidence_sha256'] = hash('sha256', rs_schema_json($e, array_keys($catalog['files'])));
        while (ob_get_level()) { ob_end_clean(); }
        $completed = true;
        echo 'RS_DATA_SCHEMA=' . rs_schema_json($e, array_keys($catalog['files'])) . "\n";
        exit(0);
    }
    $isolationEvidence = rs_schema_isolation_result(get_included_files(), $root, $coreManifest, $taskFiles,
        $local ? '/tmp/rs27154/config.php' : $root . '/wp-config.php', SHORTINIT === true,
        array_map('did_action', ['muplugins_loaded', 'plugins_loaded', 'setup_theme', 'after_setup_theme', 'init', 'wp_loaded']),
        ['native_sodium' => $nativeSodiumAtEntry, 'php_version_id' => PHP_VERSION_ID]);
    $isolation = $isolationEvidence['pass'];
    if (!$isolation) { throw new RuntimeException('ISOLATION_' . $isolationEvidence['predicate']); }
    $stage = 'SCHEMA';
    $gate = new RS_Schema_SQL($GLOBALS['table_prefix']);
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = $GLOBALS['wpdb']->connectReadOnly();
    $manifest = json_decode(file_get_contents($argv[2]), true, 512, JSON_THROW_ON_ERROR);
    $deployed = json_decode(file_get_contents($argv[3]), true, 512, JSON_THROW_ON_ERROR);
    $e = rs_schema_observe(static function ($sql) use ($db) {
        $result = mysqli_query($db, $sql);
        if (!($result instanceof mysqli_result)) { throw new RuntimeException('RESULT_REJECTED'); }
        return mysqli_fetch_all($result, MYSQLI_ASSOC);
    }, $gate, $GLOBALS['table_prefix'], $manifest, $deployed);
    mysqli_close($db);
    $e['minimal_bootstrap'] = 'SHORTINIT_DEFERRED_DB_NO_COMPONENTS';
    $e['environment'] = $local ? 'local' : 'staging';
    $e['attestor_isolation_match'] = $isolation;
    $e['isolation'] = $isolationEvidence;
    $e['shortinit_active'] = SHORTINIT === true;
    $e['included_component_count'] = 0;
    $e['evidence_sha256'] = hash('sha256', rs_schema_json($e));
    $encoded = rs_schema_json($e);
    while (ob_get_level()) { ob_end_clean(); }
    $completed = true;
    echo 'RS_DATA_SCHEMA=' . $encoded . "\n";
} catch (Throwable $error) {
    while (ob_get_level()) { ob_end_clean(); }
    $reason = in_array($error->getMessage(), ['ATTESTOR_ISOLATION_BREACH', 'READ_ONLY_ATTESTOR_MUTATION_ATTEMPT', 'EVIDENCE_SANITIZATION_FAILED'], true) ? $error->getMessage() : 'DATA_SCHEMA_GAP_REMAINS';
    $e = ['result' => $reason === 'DATA_SCHEMA_GAP_REMAINS' ? 'PARTIAL' : 'FAIL', 'reason' => $reason, 'phase' => $stage,
        'error_class' => get_class($error), 'sql' => $gate ? $gate->counts : ['read' => 0, 'mutating' => 0, 'unknown' => 0]];
    if ($isolationEvidence !== null && !$isolationEvidence['pass']) {
        $e['result'] = 'PARTIAL';
        $e['reason'] = 'ISOLATION_' . $isolationEvidence['predicate'];
        $e['isolation'] = $isolationEvidence;
        $e['database_connected'] = false;
    }
    $e['evidence_sha256'] = hash('sha256', rs_schema_json($e));
    $completed = true;
    echo 'RS_DATA_SCHEMA=' . rs_schema_json($e) . "\n";
    exit(1);
}
