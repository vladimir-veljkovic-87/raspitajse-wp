<?php
ini_set('display_errors', '0'); ini_set('log_errors', '0'); ob_start();
set_error_handler(static fn() => true);
register_shutdown_function(static function () {
    while (ob_get_level()) { ob_end_clean(); }
    $d = $GLOBALS['parity_diag'] ?? ['classification' => 'UNRESOLVED_WRITE'];
    echo 'PARITY_DIAGNOSTIC=' . json_encode($d, JSON_UNESCAPED_SLASHES) . "\n";
});
set_exception_handler(static function ($error) { exit(91); });
$entry = $argv[1]; $argv = array_merge([$entry], array_slice($argv, 2)); $argc = count($argv);
$_SERVER['argv'] = $argv; $_SERVER['argc'] = $argc;
require $entry;
