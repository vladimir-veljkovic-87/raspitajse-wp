<?php
require __DIR__ . '/schema-isolation.php';
$dir = sys_get_temp_dir() . '/rs27156-isolation-' . bin2hex(random_bytes(8));
mkdir($dir, 0700);
try {
    $settings = $dir . '/wp-settings.php';
    file_put_contents($settings, '<?php return false;');
    $core = ['wp-settings.php' => hash_file('sha256', $settings)];
    $check = static function ($expected, $files, $short = true, $phases = []) use ($dir, $core) {
        $result = rs_schema_isolation_result($files, $dir, $core, [__FILE__], $dir . '/config.php', $short, $phases);
        if ($result['predicate'] !== $expected || str_contains(json_encode($result), $dir) || str_contains(json_encode($result), 'secret-value')) { throw new RuntimeException('PREDICATE_OR_SANITIZER_' . $expected); }
        return $result;
    };
    $check('PASS', [$settings, __FILE__]);
    $check('SHORTINIT_FALSE', [$settings], false);
    foreach (['muplugins_loaded', 'plugins_loaded', 'setup_theme', 'after_setup_theme', 'init', 'wp_loaded'] as $phase) {
        $r = $check('POST_SHORTINIT_PHASE_OBSERVED', [$settings], true, [$phase => 1]);
        if ($r['phase_id'] !== $phase) { throw new RuntimeException('PHASE_ID'); }
    }
    $check('POST_SHORTINIT_PHASE_OBSERVED', [$settings], true, ['secret-value' => 1]);
    $check('UNEXPECTED_INCLUDED_PATH', ['/secret-value/private.php']);
    $check('TASK_OR_CONFIG_IDENTITY_MISMATCH', ['/secret-value/config.php']);
    $check('TASK_OR_CONFIG_IDENTITY_MISMATCH', [$dir . '/config.php']);
    $check('CORE_SET_MISSING', []);
    $check('CORE_SET_EXTRA', [$settings, $dir . '/wp-includes/secret-value.php']);
    $check('CORE_SET_EXTRA', [$settings, $settings]);
    $test = static fn($files, $short = true, $phases = []) => rs_schema_isolation($files, $dir, $core, [__FILE__], $dir . '/config.php', $short, $phases);
    if (!$test([$settings, __FILE__]) || $test([$settings], false) || $test([$settings], true, [1])) { throw new RuntimeException('SHORTINIT_GATE'); }
    foreach (['wp-content/mu-plugins/extra.php', 'wp-content/plugins/extra.php', 'wp-content/themes/extra.php', 'wp-content/object-cache.php', 'wp-includes/pluggable.php'] as $unexpected) {
        $check('INCLUDED_COMPONENT_FORBIDDEN', [$settings, $dir . '/' . $unexpected]);
        if ($test([$settings, $dir . '/' . $unexpected])) { throw new RuntimeException('ISOLATION_BREACH_ACCEPTED'); }
    }
    file_put_contents($settings, '<?php return true;');
    $check('CORE_HASH_MISMATCH', [$settings]);
    if ($test([$settings])) { throw new RuntimeException('CORE_HASH_DRIFT'); }
    unlink($settings);
    mkdir($settings);
    $check('CORE_FILE_NOT_REGULAR', [$settings]);
    rmdir($settings);
    symlink(__FILE__, $settings);
    $check('CORE_FILE_SYMLINK', [$settings]);
    echo "PASS: ALL_TEN_ISOLATION_PREDICATES_AND_SANITIZATION\n";
} finally {
    unlink($settings); rmdir($dir);
}
