<?php
require __DIR__ . '/../data-readiness/schema-isolation.php';
require __DIR__ . '/../data-readiness/schema-attestor.php';
$dir = sys_get_temp_dir() . '/rs-r3-' . bin2hex(random_bytes(8));
mkdir($dir); mkdir($dir . '/wp-includes');
$known = $dir . '/wp-includes/known.php';
file_put_contents($known, '<?php /* synthetic */');
$catalog = ['wp-includes/known.php' => ['lf_sha256' => hash_file('sha256', $known)]];
$run = static fn($files, $phases = []) => rs_schema_discover_core($files, $dir, [], $catalog, [], $dir . '/config.php', true, $phases);
$assert = static function ($value) { if (!$value) { throw new RuntimeException('DISCOVERY_TEST_FAILED'); } };
try {
    $r = $run([$known]);
    $assert($r['reason'] === 'CORE_IDENTITY_DISCOVERY_ONLY' && !$r['isolation_pass'] && !$r['schema_pass']);
    $assert($r['extras'][0]['source_match']);
    rs_schema_json($r, array_keys($catalog));
    $r = $run([$dir . '/wp-includes/private-secret.php']);
    $assert($r['reason'] === 'CORE_IDENTITY_OR_PROVENANCE_UNRESOLVED');
    $assert(!str_contains(rs_schema_json($r), 'private-secret'));
    $r = $run([$known, $dir . '/wp-content/plugins/private.php']);
    $assert($r['result'] === 'FAIL' && $r['reason'] === 'ISOLATION_INCLUDED_COMPONENT_FORBIDDEN');
    $assert($run([$known], ['init' => 1])['result'] === 'FAIL');
    $assert($run(['/outside/private.php'])['result'] === 'FAIL');
    file_put_contents($known, 'changed');
    $assert($run([$known])['reason'] === 'CORE_IDENTITY_OR_PROVENANCE_UNRESOLVED');
    unlink($known); symlink(__FILE__, $known);
    $r = $run([$known]);
    $assert(!$r['extras'][0]['non_symlink'] && !isset($r['extras'][0]['raw_sha256']));
    foreach (['wp-includes/unknown.php', '/absolute/private', 'https://private.invalid'] as $bad) {
        try { rs_schema_json(['core_relative_id' => $bad], array_keys($catalog)); throw new LogicException('ACCEPTED'); }
        catch (RuntimeException $e) { $assert($e->getMessage() === 'EVIDENCE_SANITIZATION_FAILED'); }
    }
    echo "PASS: IDENTITY_DISCOVERY_KNOWN_UNKNOWN_SYMLINK_HASH_LIFECYCLE_COMPONENT_SANITIZER\n";
} finally { unlink($known); rmdir($dir . '/wp-includes'); rmdir($dir); }
