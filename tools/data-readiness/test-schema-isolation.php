<?php
require __DIR__ . '/schema-isolation.php';
$dir = sys_get_temp_dir() . '/rs27156-isolation-' . bin2hex(random_bytes(8));
mkdir($dir, 0700);
try {
    $settings = $dir . '/wp-settings.php';
    file_put_contents($settings, '<?php return false;');
    $core = ['wp-settings.php' => hash_file('sha256', $settings)];
    $test = static fn($files, $short = true, $phases = []) => rs_schema_isolation($files, $dir, $core, [__FILE__], $dir . '/config.php', $short, $phases);
    if (!$test([$settings, __FILE__]) || $test([$settings], false) || $test([$settings], true, [1])) { throw new RuntimeException('SHORTINIT_GATE'); }
    foreach (['wp-content/mu-plugins/extra.php', 'wp-content/plugins/extra.php', 'wp-content/themes/extra.php', 'wp-content/object-cache.php', 'wp-includes/pluggable.php'] as $unexpected) {
        if ($test([$settings, $dir . '/' . $unexpected])) { throw new RuntimeException('ISOLATION_BREACH_ACCEPTED'); }
    }
    file_put_contents($settings, '<?php return true;');
    if ($test([$settings])) { throw new RuntimeException('CORE_HASH_DRIFT'); }
    echo "PASS: ALLOWLISTED_SETTINGS_SHORTINIT_AND_COMPONENT_EXCLUSION\n";
} finally {
    unlink($settings); rmdir($dir);
}
