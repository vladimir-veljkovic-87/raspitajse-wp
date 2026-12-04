<?php
/** Pure inclusion check; never includes a supplied path. */
function rs_schema_isolation(array $included, string $root, array $core, array $taskFiles, string $config, bool $shortinit, array $phases): bool {
    if (!$shortinit || array_filter($phases)) { return false; }
    $seen = [];
    foreach ($included as $file) {
        if (in_array($file, $taskFiles, true) || $file === $config) { continue; }
        if (!str_starts_with($file, $root . '/')) { return false; }
        $relative = substr($file, strlen($root) + 1);
        if (!isset($core[$relative]) || !is_file($file) || is_link($file)) { return false; }
        if (hash('sha256', str_replace("\r\n", "\n", file_get_contents($file))) !== $core[$relative]) { return false; }
        $seen[] = $relative;
    }
    $wanted = array_keys($core); sort($wanted); sort($seen);
    return $seen === $wanted;
}
