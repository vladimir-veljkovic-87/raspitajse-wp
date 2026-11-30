<?php
require_once __DIR__ . '/dataset.php';
require_once __DIR__ . '/privacy.php';

final class RS2715_Fixture {
    const OWNER = 'rs2715:v1';
    const LEDGER = 'rs2715_fixture_ledger_v1';
    private array $graph;
    public function __construct(string $namespace) {
        if ($namespace !== 'rs2715' || wp_get_environment_type() !== 'local' || DB_NAME !== 'rs2715' || DB_HOST !== 'localhost:/tmp/rs2715-db.sock') {
            throw new RuntimeException('ENVIRONMENT_OR_NAMESPACE_REJECTED');
        }
        $this->graph = rs2715_dataset();
        rs2715_privacy(json_encode($this->graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
    public function plan(): array {
        $counts = [];
        foreach ($this->graph as $node) {
            $type = $node['fields']['post_type'] ?? $node['kind'];
            $counts[$type] = ($counts[$type] ?? 0) + 1;
        }
        ksort($counts);
        return ['dataset' => self::OWNER, 'seed' => 2715, 'counts' => $counts, 'file_mode' => 'no-file'];
    }
    /** Entire disposable DB, including non-task rows. Never used on staging. */
    public function rows(): array {
        global $wpdb;
        $result = [];
        foreach ($wpdb->get_results('SHOW TABLE STATUS', ARRAY_A) as $table) {
            $name = $table['Name'];
            if (!preg_match('/^rs2715_[a-z_]+$/D', $name) || $table['Engine'] !== 'InnoDB') {
                throw new RuntimeException('TRANSACTIONAL_SCHEMA_REQUIRED');
            }
            $keys = $wpdb->get_results("SHOW KEYS FROM `$name` WHERE Key_name = 'PRIMARY'", ARRAY_A);
            $cols = array_column($keys, 'Column_name');
            if (!$cols) { throw new RuntimeException('PRIMARY_KEY_REQUIRED'); }
            foreach ($wpdb->get_results("SELECT * FROM `$name`", ARRAY_A) as $row) {
                $pk = array_intersect_key($row, array_flip($cols));
                $key = json_encode($pk);
                $result[$name][$key] = ['pk' => $pk, 'hash' => hash('sha256', json_encode($row))];
            }
            $result[$name] = $result[$name] ?? [];
            ksort($result[$name]);
        }
        ksort($result);
        return $result;
    }
    public function fingerprint(): string { return hash('sha256', json_encode($this->rows())); }
    private function resolve($value, array $ids) {
        if (is_array($value)) { return array_map(fn($v) => $this->resolve($v, $ids), $value); }
        if (is_string($value) && str_starts_with($value, '@')) {
            return $ids[substr($value, 1)] ?? throw new RuntimeException('UNRESOLVED_RELATION');
        }
        return $value;
    }
    private function ok($result): int {
        if (is_wp_error($result) || !$result) { throw new RuntimeException('API_INSERT_FAILED'); }
        return (int) $result;
    }
    public function import(int $failAfter = 0): array {
        global $wpdb;
        if (get_option(self::LEDGER, false) !== false) { return $this->verify(); }
        $before = $this->rows();
        $wpdb->query('START TRANSACTION');
        try {
            $ids = [];
            foreach ($this->graph as $key => $node) {
                $kind = $node['kind'];
                if ($kind === 'user') {
                    if (username_exists($key)) { throw new RuntimeException('NATURAL_KEY_COLLISION'); }
                    $id = $this->ok(wp_insert_user(['user_login' => $key, 'user_pass' => wp_generate_password(40), 'user_email' => "$key@example.invalid", 'display_name' => $key, 'user_registered' => '2026-01-01 00:00:00', 'role' => $node['fields']['role']]));
                    // Accounts cannot authenticate. No credential is exported or retained.
                    $wpdb->update($wpdb->users, ['user_pass' => '*'], ['ID' => $id]);
                } elseif ($kind === 'term') {
                    if (term_exists($key, 'job_listing_category')) { throw new RuntimeException('NATURAL_KEY_COLLISION'); }
                    $term = wp_insert_term($key, 'job_listing_category', ['slug' => $key, 'parent' => $this->resolve($node['fields']['parent'], $ids)]);
                    $id = $this->ok(is_wp_error($term) ? $term : $term['term_id']);
                } else {
                    if ($wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_name=%s", $key))) { throw new RuntimeException('NATURAL_KEY_COLLISION'); }
                    $fields = $this->resolve($node['fields'], $ids);
                    $id = $this->ok(wp_insert_post($fields + ['post_name' => $key, 'post_title' => $key, 'post_content' => str_repeat('Izmišljeni primer ČćŽšĐ — ', 12), 'post_date' => '2026-01-01 00:00:00', 'post_date_gmt' => '2026-01-01 00:00:00', 'guid' => "http://example.invalid/$key"], true));
                    // Core clears a pending slug without an authenticated publisher.
                    // This offline data loader has no authenticated administrator.
                    $wpdb->update($wpdb->posts, ['post_name' => $key], ['ID' => $id]);
                    wp_cache_delete($id, 'posts');
                }
                $ids[$key] = $id;
                $metaKind = $kind === 'term' ? 'term' : ($kind === 'user' ? 'user' : 'post');
                add_metadata($metaKind, $id, '_rs2715_owner', self::OWNER, true);
                add_metadata($metaKind, $id, '_rs2715_key', $key, true);
                if ($failAfter > 0 && count($ids) === $failAfter) { throw new RuntimeException('INJECTED_FAILURE'); }
            }
            foreach ($this->graph as $key => $node) {
                $kind = $node['kind'];
                foreach ($node['meta'] as $meta => $value) {
                    update_metadata($kind === 'user' ? 'user' : ($kind === 'term' ? 'term' : 'post'), $ids[$key], $meta, $this->resolve($value, $ids));
                }
            }
            $after = $this->rows();
            $owned = [];
            foreach ($before as $table => $rows) {
                foreach ($rows as $key => $row) {
                    if (($after[$table][$key] ?? null) !== $row) { throw new RuntimeException('NON_TASK_MUTATION'); }
                }
                $owned[$table] = array_diff_key($after[$table], $rows);
            }
            $ledger = ['owner' => self::OWNER, 'ids' => $ids, 'owned' => $owned, 'before' => hash('sha256', json_encode($before))];
            if (!add_option(self::LEDGER, $ledger, '', false)) { throw new RuntimeException('LEDGER_COLLISION'); }
            $this->verify();
            if ($wpdb->last_error) { throw new RuntimeException('DATABASE_ERROR'); }
            $wpdb->query('COMMIT');
            return $this->plan();
        } catch (Throwable $error) {
            $wpdb->query('ROLLBACK');
            wp_cache_flush();
            if ($this->rows() !== $before) { throw new RuntimeException('ROLLBACK_FAILED'); }
            throw $error;
        }
    }
    public function verify(): array {
        global $wpdb;
        $ledger = get_option(self::LEDGER, false);
        if (!is_array($ledger) || ($ledger['owner'] ?? '') !== self::OWNER || array_keys($ledger['ids']) !== array_keys($this->graph)) { throw new RuntimeException('LEDGER_REJECTED'); }
        $ids = $ledger['ids'];
        $seen = [];
        foreach ($this->graph as $key => $node) {
            $id = $ids[$key];
            $kind = $node['kind'];
            $metaKind = $kind === 'user' ? 'user' : ($kind === 'term' ? 'term' : 'post');
            if (isset($seen["$kind:$id"]) || !str_starts_with($key, 'rs2715-') || get_metadata($metaKind, $id, '_rs2715_owner', true) !== self::OWNER || get_metadata($metaKind, $id, '_rs2715_key', true) !== $key) { throw new RuntimeException('OWNERSHIP_REJECTED'); }
            $seen["$kind:$id"] = true;
            $object = $kind === 'user' ? get_userdata($id) : ($kind === 'term' ? get_term($id) : get_post($id));
            if (!$object || is_wp_error($object)) { throw new RuntimeException('ORPHAN_OBJECT'); }
            $natural = $kind === 'user' ? $object->user_login : ($kind === 'term' ? $object->slug : $object->post_name);
            if ($natural !== $key) { throw new RuntimeException('NAMESPACE_REJECTED_' . strtoupper(str_replace('-', '_', $key))); }
            foreach ($this->resolve($node['fields'], $ids) as $field => $value) {
                if ($field === 'role') {
                    if ($object->roles !== [$value]) { throw new RuntimeException('ROLE_MISMATCH'); }
                } elseif ((string) $object->$field !== (string) $value) { throw new RuntimeException('RELATION_OR_STATUS_MISMATCH'); }
            }
            foreach ($node['meta'] as $field => $value) {
                if (get_metadata($metaKind, $id, $field, true) != $this->resolve($value, $ids)) { throw new RuntimeException('META_RELATION_MISMATCH'); }
            }
            if ($kind === 'post' && $object->post_type === 'candidate' && Raspitajse_Candidate_Desired_Positions::get_ids($id) != $this->resolve($node['meta']['_raspitajse_candidate_desired_position_ids'], $ids)) { throw new RuntimeException('OWNED_DESIRED_POSITIONS_MISMATCH'); }
            if ($kind === 'post' && $object->post_type === 'job_applicant') {
                if (Raspitajse_Communications_Candidate_Application_Tracking::read_status($id) !== $node['meta']['_raspitajse_application_status'] || is_wp_error(Raspitajse_Communications_Candidate_Application_Tracking::application_context($id))) {
                    throw new RuntimeException('OWNED_APPLICATION_CONTEXT_MISMATCH');
                }
            }
            // Export only synthetic display fields; WP password hashes are never exported.
            $payload = $kind === 'user' ? [$object->user_login, $object->user_email, $object->display_name] : ($kind === 'term' ? [$object->name, $object->slug] : [$object->post_title, $object->post_content, $object->guid]);
            rs2715_privacy(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            rs2715_privacy(json_encode(get_metadata($metaKind, $id), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        }
        $rows = $this->rows();
        foreach ($ledger['owned'] as $table => $owned) {
            $suffix = substr($table, strlen($wpdb->prefix));
            $parents = ['posts' => ['post', 'ID'], 'postmeta' => ['post', 'post_id'], 'users' => ['user', 'ID'], 'usermeta' => ['user', 'user_id'], 'terms' => ['term', 'term_id'], 'term_taxonomy' => ['term', 'term_id'], 'termmeta' => ['term', 'term_id']];
            if ($owned && !isset($parents[$suffix])) { throw new RuntimeException('UNCLASSIFIED_INSERT'); }
            foreach ($owned as $pk => $row) {
                if (($rows[$table][$pk] ?? null) !== $row) { throw new RuntimeException('OWNED_ROW_CORRUPTION'); }
                [$parentKind, $parentColumn] = $parents[$suffix];
                $pkColumn = array_key_first($row['pk']);
                if (!preg_match('/^[a-zA-Z_]+$/D', $pkColumn)) { throw new RuntimeException('PRIMARY_KEY_REJECTED'); }
                $parentId = (int) $wpdb->get_var($wpdb->prepare("SELECT `$parentColumn` FROM `$table` WHERE `$pkColumn`=%d", $row['pk'][$pkColumn]));
                if (!isset($seen["$parentKind:$parentId"])) { throw new RuntimeException('NON_TASK_CHILD_ROW_REJECTED'); }
                unset($rows[$table][$pk]);
            }
        }
        $ledgerId = $wpdb->get_var($wpdb->prepare("SELECT option_id FROM {$wpdb->options} WHERE option_name=%s", self::LEDGER));
        unset($rows[$wpdb->options][json_encode(['option_id' => (string) $ledgerId])]);
        if (hash('sha256', json_encode($rows)) !== $ledger['before']) { throw new RuntimeException('NON_TASK_FINGERPRINT_MISMATCH'); }
        return $this->plan();
    }
    public function cleanup(): array {
        global $wpdb;
        $wpdb->query('START TRANSACTION');
        try {
            $this->verify();
            $ledger = get_option(self::LEDGER);
            // All child rows were hash-verified and bound to marker-bearing parents.
            $order = ['term_relationships', 'postmeta', 'usermeta', 'termmeta', 'term_taxonomy', 'posts', 'terms', 'users'];
            foreach ($ledger['owned'] as $table => $rows) {
                if ($rows && !in_array(substr($table, strlen($wpdb->prefix)), $order, true)) { throw new RuntimeException('CLEANUP_TABLE_REJECTED_' . strtoupper($table)); }
            }
            foreach ($order as $suffix) {
                $table = $wpdb->prefix . $suffix;
                foreach ($ledger['owned'][$table] ?? [] as $row) {
                    if ($wpdb->delete($table, $row['pk']) !== 1) { throw new RuntimeException('CLEANUP_COUNT_MISMATCH'); }
                }
            }
            delete_option(self::LEDGER);
            if ($this->fingerprint() !== $ledger['before']) { throw new RuntimeException('CLEANUP_FINGERPRINT_MISMATCH'); }
            $wpdb->query('COMMIT');
            wp_cache_flush();
            return ['cleanup' => 'PASS', 'fingerprint_equal' => true];
        } catch (Throwable $error) {
            $wpdb->query('ROLLBACK');
            wp_cache_flush();
            throw $error;
        }
    }
}
