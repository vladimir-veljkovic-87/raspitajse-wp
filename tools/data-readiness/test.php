<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/fixture.php';
function check(bool $ok, string $label): void {
    if (!$ok) { throw new RuntimeException($label); }
    echo "PASS: $label\n";
}
function rejects(callable $fn, string $label): void {
    try { $fn(); } catch (RuntimeException $error) { echo "PASS: $label\n"; return; }
    throw new RuntimeException($label);
}
try {
    $fixture = new RS2715_Fixture('rs2715');
    rs2715_privacy(file_get_contents(__DIR__ . '/dataset.php'));
    rejects(fn() => new RS2715_Fixture('other'), 'WRONG_NAMESPACE_REJECTED');
    rs2715_privacy('rs2715-candidate@example.invalid http://example.invalid/no-file ČćŽšĐ');
    foreach (['192.168.2.1', '8.8.8.8', '2001:db8::1', 'a@example.com', 'Authorization: Bearer sample', 'sk_live_sample', 'pi_123456789', '/home/person/file', 'C:\\Users\\person', 'https://real.example.org/'] as $bad) {
        rejects(fn() => rs2715_privacy($bad), 'PII_SECRET_REJECTED');
    }
    // A non-task sentinel must survive every import/rollback/cleanup unchanged.
    $sentinel = wp_insert_post(['post_type' => 'post', 'post_status' => 'draft', 'post_title' => 'unrelated-local-sentinel']);
    add_post_meta($sentinel, 'unrelated', 'untouched');
    wp_cache_flush();
    $before = $fixture->fingerprint();
    echo "PRE_IMPORT_SHA256: $before\n";
    echo json_encode($fixture->plan(), JSON_UNESCAPED_SLASHES) . "\n";
    for ($run = 1; $run <= 2; $run++) {
        rejects(fn() => $fixture->import(19), "INJECTED_FAILURE_$run");
        check($fixture->fingerprint() === $before, "ROLLBACK_FINGERPRINT_$run");
        $fixture->import();
        $fixture->verify();
        $imported = $fixture->fingerprint();
        $fixture->import();
        check($fixture->fingerprint() === $imported, "SECOND_IMPORT_IDEMPOTENT_$run");
        $ledger = get_option(RS2715_Fixture::LEDGER);
        $id = $ledger['ids']['rs2715-candidate-1'];
        update_post_meta($id, '_rs2715_owner', 'other');
        $corrupt = $fixture->fingerprint();
        rejects(fn() => $fixture->cleanup(), "WRONG_OWNER_CLEANUP_REJECTED_$run");
        check($fixture->fingerprint() === $corrupt, "REJECTED_CLEANUP_NO_CHANGE_$run");
        update_post_meta($id, '_rs2715_owner', RS2715_Fixture::OWNER);
        $changed = $ledger;
        $changed['ids']['rs2715-candidate-1'] = $sentinel;
        update_option(RS2715_Fixture::LEDGER, $changed, false);
        rejects(fn() => $fixture->cleanup(), "NON_TASK_CLEANUP_REJECTED_$run");
        check(get_post($sentinel)->post_title === 'unrelated-local-sentinel', "SENTINEL_PRESERVED_$run");
        update_option(RS2715_Fixture::LEDGER, $ledger, false);
        $application = $ledger['ids']['rs2715-application-1-submitted'];
        $old = get_post_meta($application, '_applicant_job_id', true);
        update_post_meta($application, '_applicant_job_id', 999999);
        rejects(fn() => $fixture->verify(), "CORRUPT_RELATION_REJECTED_$run");
        update_post_meta($application, '_applicant_job_id', $old);
        update_post_meta($sentinel, 'unrelated', 'changed-only-by-negative-test');
        rejects(fn() => $fixture->verify(), "NON_TASK_DRIFT_REJECTED_$run");
        update_post_meta($sentinel, 'unrelated', 'untouched');
        add_post_meta($id, '_rs2715_bad', 'mail@real.example.com');
        rejects(fn() => $fixture->verify(), "GENERATED_EXPORT_PII_REJECTED_$run");
        delete_post_meta($id, '_rs2715_bad');
        $fixture->verify();
        $fixture->cleanup();
        check($fixture->fingerprint() === $before, "CLEANUP_FINGERPRINT_$run");
        echo "POST_CLEANUP_SHA256: " . $fixture->fingerprint() . "\n";
    }
    check(array_sum($GLOBALS['rs2715_transports']) === 0, 'HTTP_MAIL_SCHEDULER_PAYMENT_ATTEMPTS_ZERO');
    echo "PASS: TWO_REAL_WORDPRESS_MARIADB_ROUNDS\n";
} catch (Throwable $error) {
    // Development labels only: never print SQL/row values or arbitrary exceptions.
    $label = $error->getMessage();
    fwrite(STDERR, 'FAIL: ' . (preg_match('/^[A-Z0-9_]+$/D', $label) ? $label : 'HARNESS_EXCEPTION') . "\n");
    exit(1);
}
