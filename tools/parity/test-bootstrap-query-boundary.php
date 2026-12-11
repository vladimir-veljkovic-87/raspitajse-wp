<?php
/** Offline regression proof only: php -n; no WP bootstrap or database extension. */
if (extension_loaded('mysqli')) {
    throw new RuntimeException('REQUIRES_NO_DATABASE_EXTENSION');
}
$GLOBALS['boundary_proof'] = ['driver_calls' => 0, 'query_filter_calls' => 0, 'mode_filter_calls' => 0];
function mysqli_query($connection, $statement) {
    // Never retain/print statement data and never open a connection.
    $GLOBALS['boundary_proof']['driver_calls']++;
    return true;
}
function mysqli_fetch_array($result) { return ['STRICT_TRANS_TABLES']; }
function apply_filters($hook, $value) {
    if ($hook === 'query') {
        $GLOBALS['boundary_proof']['query_filter_calls']++;
        throw new RuntimeException('QUERY_FILTER_BLOCKED');
    }
    if ($hook === 'incompatible_sql_modes') {
        $GLOBALS['boundary_proof']['mode_filter_calls']++;
    }
    return $value;
}
require dirname(__DIR__, 2) . '/wp-includes/class-wpdb.php';
class BoundaryProofDatabase extends wpdb {
    public function __construct() { /* No parent constructor or connection. */ }
}
$db = new BoundaryProofDatabase();
$db->set_sql_mode();
if ($GLOBALS['boundary_proof'] !== ['driver_calls' => 2, 'query_filter_calls' => 0, 'mode_filter_calls' => 1]) {
    throw new RuntimeException('SOURCE_BOUNDARY_PROOF_CHANGED');
}
echo "PASS: LOCAL_DRIVER_STUB_CALLS_2_QUERY_FILTER_CALLS_0_NO_DB_CONNECTION\n";
