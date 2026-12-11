<?php
/** Offline-only interception of the pinned wpdb class. No native driver adapter. */
final class ParitySqlStop extends RuntimeException {}
final class ParitySqlBoundary {
    public const SOURCE_HASH = 'e15403e90032dd0508811301505e491d4212de5152581a98f51b744a1a3903bd';
    public const CALLS = [
        927=>'mysqli_set_charset', 935=>'mysqli_query', 951=>'mysqli_query',
        957=>'mysqli_fetch_array', 985=>'mysqli_query', 1197=>'mysqli_select_db',
        1277=>'mysqli_real_escape_string', 1803=>'mysqli_error', 1930=>'mysqli_free_result',
        1939=>'mysqli_more_results', 1940=>'mysqli_next_result', 1966=>'mysqli_report',
        1968=>'mysqli_init', 1990=>'mysqli_real_connect', 1993=>'mysqli_real_connect',
        2126=>'mysqli_query', 2273=>'mysqli_errno', 2293=>'mysqli_error',
        2311=>'mysqli_affected_rows', 2315=>'mysqli_insert_id', 2324=>'mysqli_fetch_object',
        2353=>'mysqli_query', 3728=>'mysqli_character_set_name', 3941=>'mysqli_num_fields',
        3944=>'mysqli_fetch_field', 4020=>'mysqli_error', 4021=>'mysqli_connect_errno',
        4022=>'mysqli_connect_error', 4054=>'mysqli_close', 4219=>'mysqli_get_server_info',
    ];
    private static bool $stopped = false;
    private static ?array $first = null;
    private static int $reads = 0;
    private static int $auxiliary = 0;

    public static function evidence(): ?array { return self::$first; }
    public static function counters(): array {
        return ['fake_sql_executions'=>self::$reads, 'fake_auxiliary_calls'=>self::$auxiliary];
    }
    private static function deny(string $operation, int $line, bool $known): never {
        self::$stopped = true;
        if (self::$first === null) {
            self::$first = [
                'operation_class'=>$operation, 'table_class'=>'UNKNOWN',
                'component_id'=>$known ? 'WORDPRESS_WPDB' : 'UNKNOWN',
                'component_sha256'=>$known ? self::SOURCE_HASH : 'UNAVAILABLE',
                'relative_source'=>$known ? 'wp-includes/class-wpdb.php' : 'REDACTED',
                'line'=>$known ? $line : 0,
            ];
        }
        throw new ParitySqlStop('PRE_DRIVER_REJECTED');
    }
    public static function dispatch($line, $name, ...$args) {
        if (self::$stopped) { throw new ParitySqlStop('PRE_DRIVER_LATCHED'); }
        $known = is_int($line) && isset(self::CALLS[$line]) && self::CALLS[$line] === $name;
        if (!$known) { self::deny('UNKNOWN', 0, false); }
        if ($name === 'mysqli_query') {
            $sql = $args[1] ?? null;
            // Complete finite grammar, not a SQL parser or keyword-based permission.
            // Source: wpdb::set_sql_mode, line 951. Also reviewed at generic query sink.
            if (count($args) === 2 && is_string($sql) && strlen($sql) <= 128
                && in_array($line, [951, 2353], true)
                && preg_match('/\A[ \t\r\n]*SELECT[ \t\r\n]+@@SESSION\.sql_mode[ \t\r\n]*\z/iD', $sql)) {
                self::$reads++;
                return true; // Fake read driver only; never a synthetic write success.
            }
            $op = 'UNKNOWN';
            if (is_string($sql) && preg_match('/\A[ \t\r\n]*(SELECT|INSERT|UPDATE|DELETE|REPLACE|ALTER|CREATE|DROP|TRUNCATE|SET|DO)\b/i', $sql, $m)) {
                $op = strtoupper($m[1]);
            }
            self::deny($op, $line, true);
        }
        // No connection/session mutation, escaping, pending-result processing or
        // hidden driver I/O is allowed. Fake inspection helpers below are finite.
        $fake = [
            'mysqli_fetch_array'=>['STRICT_TRANS_TABLES'],
            'mysqli_errno'=>0, 'mysqli_error'=>'', 'mysqli_more_results'=>false,
            'mysqli_free_result'=>true, 'mysqli_report'=>null,
        ];
        if (!array_key_exists($name, $fake)) { self::deny('DRIVER_EFFECT', $line, true); }
        self::$auxiliary++;
        return $fake[$name];
    }
}

function parity_instrument_wpdb(string $source): string {
    if (PHP_SAPI !== 'cli' || extension_loaded('mysqli')) {
        throw new ParitySqlStop('OFFLINE_ONLY');
    }
    // Exceptions must never retain argument payloads. Outer process must also
    // suppress/capture errors; this is not a general-purpose output sandbox.
    ini_set('zend.exception_ignore_args', '1');
    if (ini_get('zend.exception_ignore_args') !== '1') { throw new ParitySqlStop('ARGUMENT_CAPTURE_UNSAFE'); }
    $source = str_replace("\r\n", "\n", $source);
    if (!hash_equals(ParitySqlBoundary::SOURCE_HASH, hash('sha256', $source))) {
        throw new ParitySqlStop('SOURCE_IDENTITY_CHANGED');
    }
    $tokens = token_get_all($source, TOKEN_PARSE);
    $seen = []; $output = ''; $pending = null;
    foreach ($tokens as $i=>$token) {
        if (is_array($token)) {
            [$kind, $text, $line] = $token;
            if ($kind === T_OPEN_TAG) { continue; }
            if ($kind === T_STRING && str_starts_with($text, 'mysqli_')) {
                $j = $i + 1;
                while (is_array($tokens[$j] ?? null) && in_array($tokens[$j][0], [T_WHITESPACE,T_COMMENT,T_DOC_COMMENT], true)) { $j++; }
                if (($tokens[$j] ?? null) === '(') {
                    if (isset($seen[$line]) || (ParitySqlBoundary::CALLS[$line] ?? null) !== $text) {
                        throw new ParitySqlStop('DRIVER_CALL_COVERAGE_CHANGED');
                    }
                    $seen[$line] = $text; $pending = [$line, $text];
                    $output .= '\\ParitySqlBoundary::dispatch';
                    continue;
                }
            }
            $output .= $text;
        } else {
            if ($pending !== null && $token === '(') {
                $output .= '(' . $pending[0] . ", '" . $pending[1] . "', ";
                $pending = null;
            } else { $output .= $token; }
        }
    }
    if ($seen !== ParitySqlBoundary::CALLS || $pending !== null) {
        throw new ParitySqlStop('DRIVER_CALL_COVERAGE_CHANGED');
    }
    return $output;
}
