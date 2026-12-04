<?php
require __DIR__ . '/schema-attestor.php';
function check($ok, $id) { if (!$ok) { throw new RuntimeException($id); } }
function rejects(callable $fn) { try { $fn(); } catch (Throwable $e) { return; } throw new RuntimeException('REJECTION_MISSING'); }
$manifest = json_decode(file_get_contents(__DIR__ . '/../../docs/data/production-data-inventory.json'), true);
$deployed = [];
foreach ($manifest['datasets'] as $item) { foreach ($item['evidence'] as $s) { $deployed[$s['path']] = $s['sha256_lf_normalized']; } }
$schema = [];
foreach (rs_schema_tables() as $table => $cols) {
    $pk = ['term_relationships' => ['object_id', 'term_taxonomy_id'], 'wc_reserved_stock' => ['order_id', 'product_id'], 'wpforms_analytics_forms' => ['form_id', 'period_date']][$table] ?? [$cols[0]];
    $ix = []; foreach ($pk as $i => $col) { $ix[] = ['name' => 'PRIMARY', 'column' => $col, 'unique' => true, 'sequence' => $i + 1]; }
    foreach (rs_schema_unique()[$table] ?? [] as $n => $unique) { foreach ($unique as $i => $col) { $ix[] = ['name' => 'unique_' . $n, 'column' => $col, 'unique' => true, 'sequence' => $i + 1]; } }
    $schema[$table] = ['present' => true, 'columns' => $cols, 'indexes' => $ix];
}
$models = rs_schema_evaluate($schema, $manifest, $deployed);
check(count($models) === 17 && array_keys($models) === array_keys(rs_schema_canonical(rs_schema_models())), 'ALL17');
foreach ($models as $id => $model) {
    check($model['data_readiness_status'] === 'DATA_READINESS_CONFIRMED', 'COMPLETE');
    foreach (['table', 'column', 'index'] as $missing) {
        $bad = $schema; $table = rs_schema_models()[$id][0];
        if ($missing === 'table') { unset($bad[$table]); }
        if ($missing === 'column') { $bad[$table]['columns'] = []; }
        if ($missing === 'index') { $bad[$table]['indexes'] = []; }
        check(rs_schema_evaluate($bad, $manifest, $deployed)[$id]['data_readiness_status'] === 'UNVERIFIED_DATA_READINESS', 'NEGATIVE_' . $id);
    }
}
$diff = array_fill_keys(array_keys($deployed), str_repeat('a', 64));
foreach (rs_schema_evaluate($schema, $manifest, $diff) as $model) { check($model['parity_status'] === 'DIFFERENT_HANDOFF_2_71_6' && $model['data_readiness_status'] === 'DATA_READINESS_CONFIRMED', 'PARITY_INDEPENDENT'); }
foreach (rs_schema_evaluate($schema, $manifest, []) as $model) { check($model['parity_status'] === 'ABSENT_HANDOFF_2_71_6', 'SOURCE_ABSENT'); }
$bad = $schema; $bad['options']['indexes'] = [$bad['options']['indexes'][0]];
check(rs_schema_evaluate($bad, $manifest, $deployed)['options']['data_readiness_status'] === 'UNVERIFIED_DATA_READINESS', 'UNIQUE_MISSING');
$badManifest = $manifest; $badManifest['datasets'][] = $manifest['datasets'][0];
rejects(fn() => rs_schema_evaluate($schema, $badManifest, $deployed));
$g = new RS_Schema_SQL('rs27154_');
$g->check($g->statement('tables'));
foreach (['UPDATE x SET y=1', 'DELETE FROM x', 'SELECT 1', 'SHOW TABLES;', 'SHOW TABLES; SELECT 1', 'SHOW /*x*/ TABLES', 'SHOW TABLES --comment', 'SET NAMES utf8mb4', 'WITH x AS (SELECT 1) SELECT * FROM x', 'SELECT SLEEP(1)', 'SELECT 1 INTO OUTFILE x'] as $sql) { rejects(fn() => $g->check($sql)); }
foreach (['person@example.invalid', '/home/private', '192.0.2.1', 'password=private', 'Bearer private', 'pi_1234', "line\nvalue"] as $pii) { rejects(fn() => rs_schema_json(['value' => $pii])); }
check(rs_schema_json(['b' => 1, 'a' => 2]) === rs_schema_json(['a' => 2, 'b' => 1]), 'DETERMINISM');
$e = ['result' => 'PASS']; $e['evidence_sha256'] = hash('sha256', rs_schema_json($e));
$line = 'RS_DATA_SCHEMA=' . rs_schema_json($e) . "\n";
check(rs_schema_parse($line)['result'] === 'PASS', 'PARSE');
foreach (['', $line . $line, 'noise' . $line, 'RS_DATA_SCHEMA={bad}', str_replace('PASS', 'FAIL', $line)] as $bad) { rejects(fn() => rs_schema_parse($bad)); }
echo "PASS: ALL17_SCHEMA_GAPS_PARITY_SQL_SANITIZER_EVIDENCE\n";
if (($argv[1] ?? '') === 'prepare-db') {
    check(is_file('/.dockerenv') && is_file('/tmp/rs27154/disposable'), 'LOCAL_ONLY');
    $db = new mysqli('localhost', 'root', '', 'rs27154', 0, '/tmp/rs27154/db.sock');
    foreach (rs_schema_tables() as $table => $columns) {
        $defs = array_map(static fn($col) => "`$col` varchar(120) NOT NULL DEFAULT ''", $columns);
        $pk = array_column(array_filter($schema[$table]['indexes'], static fn($i) => $i['name'] === 'PRIMARY'), 'column');
        $defs[] = 'PRIMARY KEY (`' . implode('`,`', $pk) . '`)';
        foreach (rs_schema_unique()[$table] ?? [] as $i => $cols) { $defs[] = 'UNIQUE KEY `u' . $i . '` (`' . implode('`,`', $cols) . '`)'; }
        $db->query('CREATE TABLE `rs27154_' . $table . '` (' . implode(',', $defs) . ')');
    }
    // Synthetic values must never occur in attestor output.
    $db->query("INSERT INTO rs27154_users (ID,user_login,user_email) VALUES ('1','PRIVATE_SENTINEL','never-output@example.invalid')");
    file_put_contents('/tmp/rs27154/deployed.json', json_encode($deployed));
    echo "PASS: ISOLATED_REAL_SCHEMA_CREATED\n";
}
if (($argv[1] ?? '') === 'verify-db') {
    $out = file_get_contents('/tmp/rs27154/evidence'); $e = rs_schema_parse($out);
    check($e['result'] === 'PASS' && count($e['models']) === 17, 'REAL_SCHEMA');
    check($e['sql']['mutating'] === 0 && $e['sql']['unknown'] === 0 && $e['sql']['read'] > 100, 'READ_ONLY');
    check(!str_contains($out, 'PRIVATE_SENTINEL') && !str_contains($out, '@') && !str_contains($out, 'rs27154_'), 'REAL_PRIVACY');
    check($e['db_buckets_unchanged'], 'STATE');
    echo "PASS: REAL_DB_SHORTINIT_NO_COMPONENTS_READ_ONLY\n";
}
