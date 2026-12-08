<?php
require_once __DIR__ . '/schema-contract.php';

/** Exact generated statement membership, not a permissive SELECT regex. */
final class RS_Schema_SQL {
    private array $statements = [];
    public array $counts = ['read' => 0, 'mutating' => 0, 'unknown' => 0];
    public function __construct(string $prefix) {
        if (!preg_match('/^[a-zA-Z0-9_]+$/D', $prefix)) { throw new RuntimeException('PREFIX_REJECTED'); }
        $this->statements['tables'] = 'SHOW TABLES';
        foreach (rs_schema_tables() as $table => $columns) {
            $name = $prefix . $table;
            $this->statements["columns:$table"] = "SHOW COLUMNS FROM `$name`";
            $this->statements["indexes:$table"] = "SHOW INDEX FROM `$name`";
            $this->statements["bucket:$table"] = self::bucketSQL("`$name`");
        }
        foreach (['candidate', 'employer', 'job_listing', 'job_applicant', 'private_message', 'job_package', 'attachment', 'wpforms'] as $type) {
            $this->statements["type:$type"] = self::bucketSQL("`{$prefix}posts`", "post_type='$type'");
        }
        foreach (['_candidate_', '_employer_', '_applicant_', '_job_', '_job_package_', '_raspitajse_', '_wp_attached_file'] as $key) {
            $escaped = str_replace('_', '\\_', $key);
            $this->statements["meta:$key"] = self::bucketSQL("`{$prefix}postmeta`", "meta_key LIKE '$escaped%'");
        }
        foreach (['raspitajse_', 'woocommerce_', 'wpforms_'] as $key) {
            $escaped = str_replace('_', '\\_', $key);
            $this->statements["option:$key"] = self::bucketSQL("`{$prefix}options`", "option_name LIKE '$escaped%'");
        }
        $this->statements['foreign_keys'] = 'SELECT TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL';
    }
    private static function bucketSQL(string $table, string $where = '1=1'): string {
        return "SELECT CASE WHEN COUNT(*)=0 THEN '0' WHEN COUNT(*)<10 THEN '1-9' WHEN COUNT(*)<100 THEN '10-99' ELSE '100+' END AS bucket FROM $table WHERE $where";
    }
    public function statement(string $id): string {
        return $this->statements[$id] ?? throw new RuntimeException('QUERY_ID_REJECTED');
    }
    public function check(string $sql): void {
        if (preg_match('/\b(INSERT|UPDATE|DELETE|REPLACE|CREATE|ALTER|DROP|TRUNCATE|GRANT|CALL)\b/i', $sql)) {
            $this->counts['mutating']++; throw new RuntimeException('READ_ONLY_ATTESTOR_MUTATION_ATTEMPT');
        }
        if (strpbrk($sql, ';#') !== false || str_contains($sql, '--') || str_contains($sql, '/*') || !in_array($sql, $this->statements, true)) {
            $this->counts['unknown']++; throw new RuntimeException('SQL_ALLOWLIST_REJECTED');
        }
        $this->counts['read']++;
    }
}
function rs_schema_canonical($value) {
    if (is_array($value)) {
        if (!array_is_list($value)) { ksort($value); }
        foreach ($value as &$item) { $item = rs_schema_canonical($item); }
    }
    return $value;
}
function rs_schema_json(array $value, array $coreIdentityIds = []): string {
    $validate = function ($v, $field = '') use (&$validate, $coreIdentityIds) {
        if ($field === 'core_relative_id') {
            if (is_string($v) && in_array($v, $coreIdentityIds, true)) { return; }
            throw new RuntimeException('EVIDENCE_SANITIZATION_FAILED');
        }
        if (is_bool($v) || is_int($v)) { return; }
        if (is_string($v) && preg_match('/^[A-Za-z0-9_.:+-]+$/D', $v) && !preg_match('/(?:\d{1,3}\.){3}\d{1,3}|^(?:pi_|cus_|sk_live_|pk_live_)/', $v)) { return; }
        if (is_array($v)) { foreach ($v as $key => $item) { if (is_string($key) && !preg_match('/^[A-Za-z0-9_]+$/D', $key)) { throw new RuntimeException('EVIDENCE_SANITIZATION_FAILED'); } $validate($item, $key); } return; }
        throw new RuntimeException('EVIDENCE_SANITIZATION_FAILED');
    };
    $validate($value);
    return json_encode(rs_schema_canonical($value), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}
function rs_schema_parse(string $output): array {
    $lines = array_values(array_filter(explode("\n", trim($output)), 'strlen'));
    if (count($lines) !== 1 || !str_starts_with($lines[0], 'RS_DATA_SCHEMA=')) { throw new RuntimeException('EVIDENCE_COUNT_REJECTED'); }
    $e = json_decode(substr($lines[0], 15), true, 512, JSON_THROW_ON_ERROR);
    $hash = $e['evidence_sha256'] ?? ''; unset($e['evidence_sha256']);
    if (hash('sha256', rs_schema_json($e)) !== $hash) { throw new RuntimeException('EVIDENCE_HASH_REJECTED'); }
    return $e;
}
function rs_schema_evaluate(array $observation, array $manifest, array $deployed): array {
    $models = [];
    $ids = array_column($manifest['datasets'], 'id'); sort($ids);
    $expected = array_keys(rs_schema_models()); sort($expected);
    if ($ids !== $expected) { throw new RuntimeException('MODEL_CONTRACT_REJECTED'); }
    foreach ($manifest['datasets'] as $item) {
        $id = $item['id']; $required = rs_schema_models()[$id]; $gaps = [];
        $optional = rs_schema_optional()[$id] ?? [];
        foreach (array_merge($required, $optional) as $table) {
            $t = $observation[$table] ?? ['present' => false];
            if (!$t['present']) { if (in_array($table, $required, true)) { $gaps[] = $table . ':ABSENT'; } continue; }
            foreach (rs_schema_tables()[$table] as $col) { if (!in_array($col, $t['columns'], true)) { $gaps[] = $table . ':COLUMN_MISSING'; } }
            if (!in_array('PRIMARY', array_column($t['indexes'], 'name'), true)) { $gaps[] = $table . ':PRIMARY_MISSING'; }
            $primary = array_values(array_column(array_filter($t['indexes'], static fn($i) => $i['name'] === 'PRIMARY'), 'column'));
            $expectedPrimary = ['term_relationships' => ['object_id', 'term_taxonomy_id'], 'wc_reserved_stock' => ['order_id', 'product_id'],
                'wpforms_analytics_forms' => ['form_id', 'period_date']][$table] ?? [rs_schema_tables()[$table][0]];
            if ($primary !== $expectedPrimary) { $gaps[] = $table . ':PRIMARY_COLUMNS_MISMATCH'; }
            $unique = [];
            foreach ($t['indexes'] as $index) { if ($index['unique']) { $unique[$index['name']][] = $index['column']; } }
            foreach (rs_schema_unique()[$table] ?? [] as $wanted) {
                $found = false; sort($wanted);
                foreach ($unique as $cols) { sort($cols); if ($cols === $wanted) { $found = true; } }
                if (!$found) { $gaps[] = $table . ':UNIQUE_MISSING'; }
            }
        }
        $candidate = []; $actual = []; $parity = 'MATCH';
        foreach ($item['evidence'] as $source) {
            $key = str_replace(['/', '.', '-'], '_', $source['path']);
            $candidate[$key] = $source['sha256_lf_normalized'];
            $actual[$key] = $deployed[$source['path']] ?? 'ABSENT';
            if ($actual[$key] === 'ABSENT') { $parity = 'ABSENT_HANDOFF_2_71_6'; }
            elseif ($actual[$key] !== $candidate[$key] && $parity === 'MATCH') { $parity = 'DIFFERENT_HANDOFF_2_71_6'; }
        }
        $models[$id] = ['candidate_source_hash' => $candidate, 'deployed_source_hash' => $actual,
            'runtime_schema_observation' => $required, 'optional_storage_observation' => $optional,
            'parity_status' => $parity, 'data_readiness_status' => $gaps ? 'UNVERIFIED_DATA_READINESS' : 'DATA_READINESS_CONFIRMED',
            'gaps' => array_values(array_unique($gaps)), 'lifecycle_retention_cleanup' => 'ACCEPTED_LOCAL_2_71_5_1',
            'logical_relations' => rs_schema_relations()[$id] ?? [], 'logical_relation_evidence' => 'SOURCE_CONTRACT_NOT_ROW_CONTENT'];
    }
    ksort($models); return $models;
}
function rs_schema_observe(callable $query, RS_Schema_SQL $gate, string $prefix, array $manifest, array $deployed): array {
    $read = static function ($id) use ($query, $gate) { $sql = $gate->statement($id); $gate->check($sql); return $query($sql); };
    $tableNames = array_map(static fn($r) => array_values($r)[0], $read('tables'));
    $schema = []; $before = [];
    foreach (rs_schema_tables() as $table => $required) {
        if (!in_array($prefix . $table, $tableNames, true)) { $schema[$table] = ['present' => false]; continue; }
        $columns = array_column($read("columns:$table"), 'Field'); sort($columns);
        $indexes = [];
        foreach ($read("indexes:$table") as $row) { $indexes[] = ['name' => $row['Key_name'], 'column' => $row['Column_name'], 'unique' => (int)$row['Non_unique'] === 0, 'sequence' => (int)$row['Seq_in_index']]; }
        usort($indexes, static fn($a, $b) => [$a['name'], $a['sequence']] <=> [$b['name'], $b['sequence']]);
        $schema[$table] = ['present' => true, 'columns' => $columns, 'indexes' => $indexes];
        $before[$table] = $read("bucket:$table")[0]['bucket'];
    }
    $relations = [];
    foreach ($read('foreign_keys') as $row) {
        $from = substr($row['TABLE_NAME'], strlen($prefix)); $to = substr($row['REFERENCED_TABLE_NAME'], strlen($prefix));
        if (isset($schema[$from], $schema[$to]) && str_starts_with($row['TABLE_NAME'], $prefix) && str_starts_with($row['REFERENCED_TABLE_NAME'], $prefix)) {
            $relations[] = ['table' => $from, 'column' => $row['COLUMN_NAME'], 'target' => $to, 'target_column' => $row['REFERENCED_COLUMN_NAME']];
        }
    }
    usort($relations, static fn($a, $b) => json_encode($a) <=> json_encode($b));
    $buckets = [];
    foreach (['candidate', 'employer', 'job_listing', 'job_applicant', 'private_message', 'job_package', 'attachment', 'wpforms'] as $type) {
        if ($schema['posts']['present']) { $buckets['type_' . $type] = $read("type:$type")[0]['bucket']; }
    }
    foreach (['_candidate_', '_employer_', '_applicant_', '_job_', '_job_package_', '_raspitajse_', '_wp_attached_file'] as $key) {
        if ($schema['postmeta']['present']) { $buckets['meta' . $key] = $read("meta:$key")[0]['bucket']; }
    }
    foreach (['raspitajse_', 'woocommerce_', 'wpforms_'] as $key) {
        if ($schema['options']['present']) { $buckets['option_' . $key] = $read("option:$key")[0]['bucket']; }
    }
    $after = []; foreach ($before as $table => $bucket) { $after[$table] = $read("bucket:$table")[0]['bucket']; }
    $models = rs_schema_evaluate($schema, $manifest, $deployed);
    $pass = $before === $after && !in_array('UNVERIFIED_DATA_READINESS', array_column($models, 'data_readiness_status'), true);
    return ['result' => $pass ? 'PASS' : 'PARTIAL', 'reason' => $pass ? 'PRODUCTION_DATA_READINESS_ATTESTED_PARITY_HANDOFF_RECORDED' : 'DATA_SCHEMA_GAP_REMAINS',
        'models' => $models, 'schema' => $schema, 'physical_relations' => $relations, 'namespace_buckets' => $buckets,
        'hpos_authority' => 'PARITY_HANDOFF_2_71_6', 'wpforms_edition' => 'PARITY_HANDOFF_2_71_6',
        'db_bucket_fingerprint_before' => hash('sha256', rs_schema_json($before)), 'db_bucket_fingerprint_after' => hash('sha256', rs_schema_json($after)),
        'db_buckets_unchanged' => $before === $after, 'sql' => $gate->counts, 'http' => 0, 'mail' => 0, 'scheduler' => 0, 'payment' => 0,
        'blocked_mu_write_classification' => 'UNRESOLVED_WRITE_ATTEMPT'];
}
