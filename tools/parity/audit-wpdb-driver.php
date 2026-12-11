<?php
/** Static, hash-bound callsite manifest. No evaluated WordPress code. */
require __DIR__ . '/pre-driver-boundary.php';
$source = str_replace("\r\n", "\n", file_get_contents(dirname(__DIR__, 2) . '/wp-includes/class-wpdb.php'));
parity_instrument_wpdb($source); // Verifies exact token call coverage, does not evaluate it.
$method = ''; $awaitName = false; $rows = [];
$effects = ['mysqli_report','mysqli_init','mysqli_real_connect','mysqli_set_charset','mysqli_select_db','mysqli_next_result','mysqli_close'];
foreach (token_get_all($source, TOKEN_PARSE) as $token) {
    if (!is_array($token)) { continue; }
    [$kind, $text, $line] = $token;
    if ($kind === T_FUNCTION) { $awaitName = true; }
    elseif ($awaitName && $kind === T_STRING) { $method = $text; $awaitName = false; }
    if ($kind === T_STRING && (ParitySqlBoundary::CALLS[$line] ?? null) === $text) {
        $rows[] = ['line'=>$line, 'method'=>$method, 'driver'=>$text,
            'effect_class'=>$text === 'mysqli_query' ? 'SQL_EXECUTION' : (in_array($text, $effects, true) ? 'CONNECTION_SESSION_OR_DRIVER_STATE' : 'RESULT_OR_HANDLE_HELPER'),
            'query_filter_path'=>$text === 'mysqli_query' ? ($method === '_do_query' ? 'ORDINARY_QUERY_SINK' : 'BYPASSES_QUERY_FILTER') : 'NOT_SQL_QUERY_FILTER',
            'offline_boundary'=>'INTERCEPTED_BEFORE_FAKE_DRIVER'];
    }
}
if (count($rows) !== count(ParitySqlBoundary::CALLS)) { throw new RuntimeException('AUDIT_COVERAGE_MISMATCH'); }
echo json_encode(['source_id'=>'wp-includes/class-wpdb.php', 'source_sha256'=>ParitySqlBoundary::SOURCE_HASH,
    'hash_scope'=>'LF_NORMALIZED', 'callsites'=>$rows, 'runtime'=>'BLOCKED'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
