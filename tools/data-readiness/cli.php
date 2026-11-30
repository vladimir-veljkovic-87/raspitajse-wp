<?php
try {
    require __DIR__ . '/bootstrap.php';
    if (($argv[1] ?? '') === 'install') { exit(0); }
    $lock = fopen('/tmp/rs2715-cli.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) { throw new RuntimeException('LOCAL_LOCK_BUSY'); }
    require __DIR__ . '/fixture.php';
    $fixture = new RS2715_Fixture($argv[2] ?? '');
    $action = $argv[1] ?? '';
    if (!in_array($action, ['plan', 'import', 'verify', 'cleanup'], true)) { throw new RuntimeException('COMMAND_REJECTED'); }
    echo json_encode($fixture->$action(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
} catch (Throwable $error) {
    // Never emit SQL, row contents, paths or traces from DB/runtime exceptions.
    fwrite(STDERR, "FAIL: DATA_READINESS_COMMAND_REJECTED\n");
    exit(1);
}
