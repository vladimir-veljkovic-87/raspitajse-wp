<?php
/** Pure inclusion diagnostics; never includes supplied paths or reads configuration. */
function rs_schema_isolation_result(array $included, string $root, array $core, array $taskFiles, string $config, bool $shortinit, array $phases, array $conditions = []): array {
    $fail = static fn($reason, $details = []) => ['pass' => false, 'predicate' => $reason] + $details;
    $opaque = static fn($file) => 'component_' . hash('sha256', $file);
    $coreId = static fn($file) => str_replace(['/', '.', '-'], '_', $file);
    if (!$shortinit) { return $fail('SHORTINIT_FALSE'); }
    $required = array_keys($core); $forbiddenConditional = [];
    if (($core['format'] ?? null) === 2) {
        if (($core['condition'] ?? '') !== 'NATIVE_SODIUM_ABSENT_PHP8' || !is_bool($conditions['native_sodium'] ?? null) || ($conditions['php_version_id'] ?? 0) < 80200 || $conditions['php_version_id'] >= 80400) {
            return $fail('CORE_CONDITION_UNPROVEN');
        }
        $required = array_keys($core['required']);
        if (!$conditions['native_sodium']) { $required = array_merge($required, array_keys($core['conditional'])); }
        else { $forbiddenConditional = array_keys($core['conditional']); }
        $core = $core['required'] + $core['conditional'];
    }
    foreach ($core as $id => $digest) {
        if (!is_string($id) || !preg_match('~^(?:wp-includes/[A-Za-z0-9_./-]+|wp-settings\.php)$~D', $id) || str_contains($id, '..') || !is_string($digest) || !preg_match('/^[a-f0-9]{64}$/D', $digest)) {
            return $fail('UNEXPECTED_INCLUDED_PATH', ['category' => 'INVALID_CORE_MANIFEST', 'count' => 1, 'component_id' => $opaque((string)$id)]);
        }
    }
    $phaseIds = ['muplugins_loaded', 'plugins_loaded', 'setup_theme', 'after_setup_theme', 'init', 'wp_loaded'];
    foreach ($phases as $key => $count) {
        if ($count) {
            $phase = is_int($key) ? ($phaseIds[$key] ?? 'UNMAPPED_PHASE') : (in_array($key, $phaseIds, true) ? $key : 'UNMAPPED_PHASE');
            return $fail('POST_SHORTINIT_PHASE_OBSERVED', ['phase_id' => $phase]);
        }
    }
    $seen = []; $extra = [];
    foreach ($included as $file) {
        if (in_array($file, $taskFiles, true) || $file === $config) {
            if (!is_file($file) || is_link($file) || realpath($file) !== $file) {
                return $fail('TASK_OR_CONFIG_IDENTITY_MISMATCH', ['category' => $file === $config ? 'CONFIG' : 'TASK', 'count' => 1, 'component_id' => $opaque($file)]);
            }
            continue;
        }
        if (basename($file) === basename($config) || in_array(basename($file), array_map('basename', $taskFiles), true)) {
            return $fail('TASK_OR_CONFIG_IDENTITY_MISMATCH', ['category' => 'TASK_OR_CONFIG', 'count' => 1, 'component_id' => $opaque($file)]);
        }
        if (!str_starts_with($file, $root . '/')) {
            return $fail('UNEXPECTED_INCLUDED_PATH', ['category' => 'OUTSIDE_ROOT', 'count' => 1, 'component_id' => $opaque($file)]);
        }
        $relative = substr($file, strlen($root) + 1);
        if (in_array($relative, $forbiddenConditional, true)) { return $fail('CORE_SET_EXTRA', ['category' => 'CONDITION_NOT_SATISFIED', 'core_id' => $coreId($relative)]); }
        if (str_starts_with($relative, 'wp-content/') || in_array($relative, ['wp-includes/pluggable.php', 'wp-includes/http.php', 'wp-includes/cron.php'], true)) {
            return $fail('INCLUDED_COMPONENT_FORBIDDEN', ['category' => 'COMPONENT_OR_POST_SHORTINIT', 'count' => 1, 'component_id' => $opaque($file)]);
        }
        if (!isset($core[$relative])) {
            if (str_starts_with($relative, 'wp-includes/') || $relative === 'wp-settings.php') { $extra[] = $opaque($file); continue; }
            return $fail('UNEXPECTED_INCLUDED_PATH', ['category' => 'UNAPPROVED_ROOT_FILE', 'count' => 1, 'component_id' => $opaque($file)]);
        }
        if (!preg_match('~^(?:wp-includes/[A-Za-z0-9_./-]+|wp-settings\.php)$~D', $relative) || str_contains($relative, '..')) {
            return $fail('UNEXPECTED_INCLUDED_PATH', ['category' => 'INVALID_CORE_ID', 'count' => 1, 'component_id' => $opaque($file)]);
        }
        if (is_link($file) || (file_exists($file) && realpath($file) !== $file)) { return $fail('CORE_FILE_SYMLINK', ['core_id' => $coreId($relative)]); }
        if (!is_file($file)) { return $fail('CORE_FILE_NOT_REGULAR', ['core_id' => $coreId($relative)]); }
        $actual = hash('sha256', str_replace("\r\n", "\n", file_get_contents($file)));
        if ($actual !== $core[$relative]) { return $fail('CORE_HASH_MISMATCH', ['core_id' => $coreId($relative), 'expected_sha256' => $core[$relative], 'actual_sha256' => $actual]); }
        $seen[] = $relative;
    }
    if ($extra) { sort($extra); return $fail('CORE_SET_EXTRA', ['category' => 'UNAPPROVED_CORE', 'count' => count($extra), 'extra' => $extra]); }
    $wanted = $required; sort($wanted); sort($seen);
    $missing = array_values(array_diff($wanted, $seen));
    if ($missing) { return $fail('CORE_SET_MISSING', ['count' => count($missing), 'missing' => array_map($coreId, $missing)]); }
    if ($seen !== $wanted) { return $fail('CORE_SET_EXTRA', ['category' => 'DUPLICATE_CORE', 'count' => count($seen) - count($wanted)]); }
    return ['pass' => true, 'predicate' => 'PASS', 'verified_core_count' => count($seen)];
}

function rs_schema_isolation(array $included, string $root, array $core, array $taskFiles, string $config, bool $shortinit, array $phases): bool {
    return rs_schema_isolation_result($included, $root, $core, $taskFiles, $config, $shortinit, $phases)['pass'];
}

/** Identity-only discovery. Catalog membership authorizes a name/hash, never execution. */
function rs_schema_discover_core(array $included, string $root, array $core, array $catalog, array $taskFiles, string $config, bool $shortinit, array $phases): array {
    $isolation = rs_schema_isolation_result($included, $root, $core, $taskFiles, $config, $shortinit, $phases);
    if (!in_array($isolation['predicate'], ['PASS', 'CORE_SET_EXTRA', 'CORE_SET_MISSING'], true)) {
        return ['result' => 'FAIL', 'reason' => 'ISOLATION_' . $isolation['predicate'], 'isolation' => $isolation];
    }
    $seen = []; $extras = []; $unresolved = false;
    foreach ($included as $file) {
        if (in_array($file, $taskFiles, true) || $file === $config) { continue; }
        $id = substr($file, strlen($root) + 1);
        $seen[] = $id;
        if (isset($core[$id])) { continue; }
        if (!isset($catalog[$id])) {
            $extras[] = ['category' => 'UNKNOWN_CORE', 'component_id' => 'component_' . hash('sha256', $file), 'count' => 1];
            $unresolved = true; continue;
        }
        $regular = is_file($file); $nonSymlink = !is_link($file) && realpath($file) === $file;
        $entry = ['core_relative_id' => $id, 'regular' => $regular, 'non_symlink' => $nonSymlink];
        if ($regular && $nonSymlink) {
            $bytes = file_get_contents($file);
            $entry['raw_sha256'] = hash('sha256', $bytes);
            $entry['lf_sha256'] = hash('sha256', str_replace("\r\n", "\n", $bytes));
            $entry['source_match'] = $entry['lf_sha256'] === $catalog[$id]['lf_sha256'];
        } else { $entry['source_match'] = false; }
        $unresolved = $unresolved || !$entry['source_match'];
        $extras[] = $entry;
    }
    usort($extras, static fn($a, $b) => strcmp($a['core_relative_id'] ?? $a['component_id'], $b['core_relative_id'] ?? $b['component_id']));
    $missing = array_values(array_diff(array_keys($core), $seen)); sort($missing);
    return ['result' => 'PARTIAL', 'reason' => $unresolved ? 'CORE_IDENTITY_OR_PROVENANCE_UNRESOLVED' : 'CORE_IDENTITY_DISCOVERY_ONLY',
        'isolation_pass' => false, 'schema_pass' => false, 'extras' => $extras, 'extra_count' => count($extras),
        'missing' => array_map(static fn($id) => ['core_relative_id' => $id], $missing)];
}
