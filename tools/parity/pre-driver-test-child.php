<?php
/** Synthetic driver process. Never load config, WP settings, plugins or a DB extension. */
ini_set('display_errors', '0'); ini_set('log_errors', '0');
set_exception_handler(static function () { echo "TEST_FAILURE\n"; exit(1); });
require __DIR__ . '/pre-driver-boundary.php';
function check_proof($ok): void { if (!$ok) { throw new RuntimeException('TEST_ASSERTION'); } }
class mysqli {} // Deliberately not the native extension.
function apply_filters($hook, $value) { return $value; }
define('WP_DEBUG', false); define('MYSQLI_REPORT_OFF', 0);
$source = file_get_contents(dirname(__DIR__, 2) . '/wp-includes/class-wpdb.php');
$mode = $argv[1] ?? '';
if ($mode === 'tamper') {
    try { parity_instrument_wpdb($source . "\n"); throw new RuntimeException('MISSED'); }
    catch (ParitySqlStop $e) { check_proof($e->getMessage() === 'SOURCE_IDENTITY_CHANGED'); }
    echo "PASS: SOURCE_TAMPER_REJECTED\n"; exit;
}
eval(parity_instrument_wpdb($source)); // Only pinned class declarations, not WP bootstrap.
class OfflineWpdb extends wpdb {
    public function __construct() { $this->dbh = new mysqli(); $this->ready = true; $this->check_current_query = false; }
    public function has_cap($cap) { return $cap !== 'set_charset'; }
    public function prepare($query, ...$args) { return $query; } // Charset test hits SET NAMES sink; no escaping.
}
$db = new OfflineWpdb();
if ($mode === 'read') {
    $db->query('SELECT @@SESSION.sql_mode');
    check_proof(ParitySqlBoundary::counters()['fake_sql_executions'] === 1);
    check_proof(ParitySqlBoundary::evidence() === null);
    echo "PASS: ORDINARY_READ_REACHED_FAKE_DRIVER\n"; exit;
}
$expected = 0;
try {
    switch ($mode) {
        case 'sql':
            $sql = json_decode(stream_get_contents(STDIN), true, 8, JSON_THROW_ON_ERROR);
            ParitySqlBoundary::dispatch(2353, 'mysqli_query', new mysqli(), $sql);
            break;
        case 'mode': $expected = 1; $db->set_sql_mode(); break;
        case 'names': $db->set_charset(new mysqli(), 'utf8mb4', ''); break;
        case 'charset': ParitySqlBoundary::dispatch(927, 'mysqli_set_charset', new mysqli(), 'utf8mb4'); break;
        case 'select': $db->select('SYNTHETIC'); break;
        case 'ping': $db->check_connection(false); break;
        case 'connect': $db->db_connect(false); break;
        case 'constructor': new wpdb('SYNTHETIC','SYNTHETIC','SYNTHETIC','SYNTHETIC'); break;
        case 'real-connect': ParitySqlBoundary::dispatch(1990, 'mysqli_real_connect'); break;
        case 'real-connect-suppressed': ParitySqlBoundary::dispatch(1993, 'mysqli_real_connect'); break;
        case 'next-result': ParitySqlBoundary::dispatch(1940, 'mysqli_next_result', new mysqli()); break;
        case 'unknown-frame': ParitySqlBoundary::dispatch(999999, 'PRIVATE_SENTINEL'); break;
        case 'shutdown': $db->query('UPDATE PRIVATE_SENTINEL SET secret=123'); break;
        default: throw new RuntimeException('UNKNOWN_TEST');
    }
    throw new RuntimeException('REJECTION_MISSING');
} catch (ParitySqlStop $error) {
    check_proof(ParitySqlBoundary::counters()['fake_sql_executions'] === $expected);
    $first = ParitySqlBoundary::evidence();
    check_proof($first !== null);
    $json = json_encode($first, JSON_THROW_ON_ERROR);
    check_proof(!str_contains($json, 'PRIVATE_SENTINEL') && !str_contains($json, 'secret') && !str_contains($json, 'SYNTHETIC'));
    check_proof(count($first) === 6);
    if ($mode === 'unknown-frame') { check_proof($first['component_id'] === 'UNKNOWN' && $first['line'] === 0 && $first['relative_source'] === 'REDACTED'); }
    // Catching the stop does not reopen this boundary, even for a safe read.
    try { ParitySqlBoundary::dispatch(951, 'mysqli_query', new mysqli(), 'SELECT @@SESSION.sql_mode'); throw new RuntimeException('LATCH_FAILED'); }
    catch (ParitySqlStop $again) { check_proof($again->getMessage() === 'PRE_DRIVER_LATCHED'); }
    $latchedCounters = ParitySqlBoundary::counters();
    foreach (ParitySqlBoundary::CALLS as $line=>$name) {
        try { ParitySqlBoundary::dispatch($line, $name); throw new RuntimeException('DRIVER_LATCH_FAILED'); }
        catch (ParitySqlStop $again) { check_proof($again->getMessage() === 'PRE_DRIVER_LATCHED'); }
    }
    check_proof(ParitySqlBoundary::counters() === $latchedCounters);
    check_proof(ParitySqlBoundary::evidence() === $first);
    register_shutdown_function(static function () use ($expected, $first) {
        try { ParitySqlBoundary::dispatch(2353, 'mysqli_query', new mysqli(), 'SELECT @@SESSION.sql_mode'); }
        catch (ParitySqlStop $stop) { /* Real PHP shutdown ran; SQL remains latched. */ }
        check_proof(ParitySqlBoundary::counters()['fake_sql_executions'] === $expected);
        check_proof(ParitySqlBoundary::evidence() === $first);
        echo 'PASS: REJECTION_AND_SHUTDOWN_LATCH ' . json_encode($first) . "\n";
    });
    exit(0); // Intentionally proves exit DOES execute registered shutdown functions.
}
