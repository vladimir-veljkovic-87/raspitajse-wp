<?php
// CLI only. Capture only this process's synthetic output in disposable storage.
if (PHP_SAPI !== 'cli') { exit(2); }
$root = dirname(__DIR__, 2);
require $root . '/tools/data-readiness/privacy.php';
require $root . '/wp-content/plugins/raspitajse-communications/tests/private-message-notifications-harness.php';
function sanitize_email($value) { return $value; }
function wp_json_encode($value, $flags) { return json_encode($value, $flags | JSON_THROW_ON_ERROR); }
function get_the_title($id) { return 'TITLE_FIXTURE_81'; }
function get_the_date($format, $id) { return '2030-01-01'; }
function ensure_privacy($ok, $label) {
    if (!$ok) { fwrite(STDERR, "Unexpected result: $label\n"); exit(1); }
}
function capture_privacy($callback) {
    $path = tempnam(sys_get_temp_dir(), 'dp-');
    ensure_privacy($path && ini_set('error_log', $path) !== false, 'private capture');
    try {
        $callback();
        return file_get_contents($path);
    } finally {
        ini_restore('error_log');
        unlink($path);
    }
}
$markers = ['mail' => 'probe@example.test', 'phone' => '+12025550172',
    'auth' => 'AUTH_FIXTURE_81', 'cookie' => 'COOKIE_FIXTURE_81',
    'password' => 'SECRET_FIXTURE_81', 'payload' => 'BODY_FIXTURE_81'];
foreach ([$markers['mail'], 'Authorization: Bearer ' . $markers['auth']] as $bad) {
    try { rs2715_privacy($bad); throw new LogicException('fixture filter unexpectedly allowed input'); }
    catch (RuntimeException $e) { ensure_privacy($e->getMessage() === 'PII_OR_SECRET_PAYLOAD_REJECTED', 'fixture rejection'); }
}
test_reset();
test_seed_initial(701, 11, 22);
$GLOBALS['test_posts'][701]->post_content = implode(' ', $markers);
$GLOBALS['test_fail_next'] = true;
do_action('wp-private-message-after-add-message', 701, 22, 11);
$events = $GLOBALS['test_observations'];
ensure_privacy(count($events) === 1 && array_keys($events[0]) === ['kind', 'result']
    && $events[0]['result'] === 'owned_delivery_failed', 'diagnostic shape');
foreach ($markers as $marker) {
    ensure_privacy(!str_contains(json_encode($events), $marker), 'observation');
}
echo "PASS fixture rejection and private-message observation\n";
define('SMTP_HOST', $markers['password']);
$diagnostic = capture_privacy(fn() => Raspitajse_Communications_Transport::configure_phpmailer((object)$markers));
ensure_privacy(str_contains($diagnostic, 'SMTP transport skipped: missing SMTP_PORT.'), 'SMTP positive control');
require $root . '/wp-content/mu-plugins/raspitajse-staging-mail-safety.php';
$mail = ['to' => $markers['mail'], 'subject' => 'fixture', 'message' => $markers['payload'],
    'headers' => ['Authorization: Bearer '.$markers['auth'], 'Cookie: sid='.$markers['cookie'],
        'X-Phone: '.$markers['phone'], 'X-Secret: '.$markers['password']]];
$blocked = capture_privacy(fn() => ensure_privacy(apply_filters('pre_wp_mail', null, $mail) === false, 'block'));
ensure_privacy(str_contains($blocked, 'Email blocked:'), 'block positive control');
foreach ($markers as $marker) {
    ensure_privacy(!str_contains($diagnostic.$blocked, $marker), 'constant diagnostics');
}
echo "PASS missing SMTP setting and missing staging recipient diagnostics\n";
define('RASPITAJSE_STAGING_MAIL_TO', 'sink@example.test');
$redirect = capture_privacy(function () use ($mail) {
    $GLOBALS['test_hooks']['wp_mail'][PHP_INT_MIN][0][0]($mail);
    $rewritten = $GLOBALS['test_hooks']['wp_mail'][PHP_INT_MAX][0][0]($mail);
    ensure_privacy($rewritten['to'] === RASPITAJSE_STAGING_MAIL_TO, 'redirect');
});
ensure_privacy(str_contains($redirect, 'Redirecting email.'), 'redirect positive control');
foreach ($markers as $key => $marker) {
    echo 'MU redirect ', $key, str_contains($redirect, $marker) ? " EXPOSED\n" : " ABSENT\n";
}
// Load only the tracked admin callback, never theme bootstrap or transport settings.
$lines = file($root . '/wp-content/themes/superio-child/functions.php');
$fragment = implode('', array_slice($lines, 53, 60));
ensure_privacy(str_starts_with($fragment, 'function my_custom_page_callback() {')
    && str_ends_with(trim($fragment), '}'), 'callback boundary');
$tmp = tempnam(sys_get_temp_dir(), 'callback-');
try {
    file_put_contents($tmp, "<?php\n".$fragment);
    require $tmp;
} finally { unlink($tmp); }
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['job_id' => '701'];
$GLOBALS['test_meta'][701] = ['_job_apply_email' => $markers['mail'], '_job_address' => $markers['phone'],
    '_job_salary' => $markers['payload'], '_job_employer_posted_by' => 22];
ob_start();
$theme = capture_privacy('my_custom_page_callback');
ob_end_clean();
ensure_privacy(str_contains($theme, 'Job ID from POST: 701'), 'theme positive control');
foreach (['mail', 'phone', 'payload'] as $key) {
    echo 'Theme ', $key, str_contains($theme, $markers[$key]) ? " EXPOSED\n" : " ABSENT\n";
}
echo "Diagnostic complete. EXPOSED is a privacy finding, never a redaction pass.\n";
