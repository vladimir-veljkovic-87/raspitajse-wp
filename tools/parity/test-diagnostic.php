<?php
/** Execute the diagnostic filter only with synthetic statements; never connect to a DB. */
define('ABSPATH', '/home/u601262303/domains/raspitajse.com/public_html/public_html_stage/');
function wp_get_environment_type() { return 'staging'; }
// The production filter's realpath guard is tested separately by the scoped controller.
$source = file_get_contents(__DIR__ . '/diagnostic-guard.php');
$source = str_replace("realpath(ABSPATH) !== '/home/u601262303/domains/raspitajse.com/public_html/public_html_stage'", 'false', $source);
$path = '/tmp/parity-diagnostic-' . bin2hex(random_bytes(8)) . '.php';
file_put_contents($path, $source);
try {
    require $path;
    $GLOBALS['wpdb'] = (object)['options' => 'synthetic_options'];
    $fn = $GLOBALS['wp_filter']['query'][PHP_INT_MIN][0]['function'];
    foreach (['SELECT option_name FROM synthetic_options', "UPDATE synthetic_options SET option_value='PRIVATE' WHERE option_name='auto_update_plugins'"] as $sql) {
        try { $fn($sql); } catch (RuntimeException $e) { if ($e->getMessage() !== 'WRITE_BLOCKED_BEFORE_EXECUTION') { throw $e; } }
    }
    $d = $GLOBALS['parity_diag'];
    if ($d['read'] !== 1 || $d['mutating'] !== 1 || $d['classification'] !== 'BOOTSTRAP_METADATA_WRITE' || str_contains(json_encode($d), 'PRIVATE')) { throw new RuntimeException('DIAGNOSTIC_TEST'); }
    echo "PASS: DIAGNOSTIC_WRITE_BLOCKED_CLASSIFIED_NO_VALUES\n";
} finally { unlink($path); }
