<?php
require __DIR__ . '/../data-readiness/schema-isolation.php';
$dir = sys_get_temp_dir() . '/rs-r3-policy-' . bin2hex(random_bytes(8));
mkdir($dir); mkdir($dir . '/wp-includes');
$required = $dir . '/wp-settings.php'; $optional = $dir . '/wp-includes/conditional.php';
file_put_contents($required, '<?php'); file_put_contents($optional, '<?php /* optional */');
$policy = ['format' => 2, 'condition' => 'NATIVE_SODIUM_ABSENT_PHP8', 'required' => ['wp-settings.php' => hash_file('sha256', $required)], 'conditional' => ['wp-includes/conditional.php' => hash_file('sha256', $optional)]];
$check = static function ($expected, $files, $native, $phases = []) use ($dir, $policy) {
    $r = rs_schema_isolation_result($files, $dir, $policy, [], $dir . '/config.php', true, $phases, ['native_sodium' => $native, 'php_version_id' => 80300]);
    if ($r['predicate'] !== $expected) { throw new RuntimeException('POLICY_' . $expected); }
};
try {
    $check('PASS', [$required], true);
    $check('PASS', [$required, $optional], false);
    $check('CORE_SET_MISSING', [$optional], false);
    $check('CORE_SET_MISSING', [$required], false);
    $check('CORE_SET_EXTRA', [$required, $optional], true);
    $check('CORE_SET_EXTRA', [$required, $optional, $dir . '/wp-includes/unapproved.php'], false);
    $check('INCLUDED_COMPONENT_FORBIDDEN', [$required, $dir . '/wp-content/object-cache.php'], true);
    $check('POST_SHORTINIT_PHASE_OBSERVED', [$required], true, ['init' => 1]);
    file_put_contents($optional, 'modified');
    $check('CORE_HASH_MISMATCH', [$required, $optional], false);
    unlink($optional); symlink($required, $optional);
    $check('CORE_FILE_SYMLINK', [$required, $optional], false);
    echo "PASS: REQUIRED_CONDITIONAL_ABSENCE_BOTH_PATHS_UNKNOWN_BYTES_SYMLINK_COMPONENT\n";
} finally { unlink($optional); unlink($required); rmdir($dir . '/wp-includes'); rmdir($dir); }
