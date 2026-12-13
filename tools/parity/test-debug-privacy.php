<?php
// CLI only. Capture only this process's synthetic output in disposable storage.
if (PHP_SAPI !== 'cli') { exit(2); }
$root = dirname(__DIR__, 2);
require $root . '/tools/data-readiness/privacy.php';
require $root . '/wp-content/plugins/raspitajse-communications/tests/private-message-notifications-harness.php';
function sanitize_email($value) { return $value; }
function wp_json_encode($value, $flags) { return json_encode($value, $flags | JSON_THROW_ON_ERROR); }
function get_the_title($id) { return 22 === $id ? 'EMPLOYER_FIXTURE' : 'TITLE_FIXTURE_81'; }
function get_the_date($format, $id) { return '2030-01-01'; }
function ensure_privacy($ok, $label) {
    if (!$ok) { fwrite(STDERR, "Unexpected result: $label\n"); exit(1); }
}
function capture_privacy($callback) {
    $path = tempnam(sys_get_temp_dir(), 'dp-');
    ensure_privacy($path && ini_set('error_log', $path) !== false, 'private capture');
    try {
        ensure_privacy(error_log("CAPTURE_START"), "capture start");
        $callback();
        ensure_privacy(error_log("CAPTURE_END"), "capture end");
        $raw = file_get_contents($path);
        ensure_privacy(is_string($raw), "capture read");
        $lines = explode("\n", str_replace("\r\n", "\n", $raw));
        ensure_privacy(array_pop($lines) === "", "complete record");
        $lines = preg_replace("/^\\[[0-9]{2}-[A-Za-z]{3}-[0-9]{4} [0-9:]{8} [A-Za-z_+0-9\\/:-]+\\] /", "", $lines);
        ensure_privacy(array_shift($lines) === "CAPTURE_START" && array_pop($lines) === "CAPTURE_END", "capture controls");
        ensure_privacy(!in_array('', $lines, true), 'unexpected blank record');
        return implode("\n", $lines);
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
ensure_privacy($diagnostic === '[Raspitajse Communications] SMTP transport skipped: missing SMTP_PORT.', 'SMTP positive control');
require $root . '/wp-content/mu-plugins/raspitajse-staging-mail-safety.php';
$mail = ['to' => $markers['mail'], 'subject' => 'fixture', 'message' => $markers['payload'],
    'headers' => ['Authorization: Bearer '.$markers['auth'], 'Cookie: sid='.$markers['cookie'],
        'X-Phone: '.$markers['phone'], 'X-Secret: '.$markers['password']]];
$blocked = capture_privacy(fn() => ensure_privacy(apply_filters('pre_wp_mail', null, $mail) === false, 'block'));
ensure_privacy($blocked === '[Raspitajse staging mail safety] Email blocked: RASPITAJSE_STAGING_MAIL_TO is missing or invalid.', 'block positive control');
foreach ($markers as $marker) {
    ensure_privacy(!str_contains($diagnostic.$blocked, $marker), 'constant diagnostics');
}
echo "PASS missing SMTP setting and missing staging recipient diagnostics\n";
define('RASPITAJSE_STAGING_MAIL_TO', 'sink@example.test');
$mail['attachments'] = ['ATTACHMENT_FIXTURE'];
$expectedHeaders = $mail['headers'];
$mail['headers'] = array_merge($expectedHeaders, ['To: to@example.test', 'Cc: cc@example.test', 'Bcc: bcc@example.test']);
$failures = [];
ob_start();
$redirect = capture_privacy(function () use ($mail, $expectedHeaders) {
    $GLOBALS['test_hooks']['wp_mail'][PHP_INT_MIN][0][0]($mail);
    $rewritten = $GLOBALS['test_hooks']['wp_mail'][PHP_INT_MAX][0][0](['subject' => 'changed']);
    ensure_privacy($rewritten['to'] === RASPITAJSE_STAGING_MAIL_TO
        && $rewritten['subject'] === '[STAGING] fixture'
        && $rewritten['headers'] === $expectedHeaders
        && $rewritten['message'] === $mail['message']
        && $rewritten['attachments'] === $mail['attachments'], 'redirect behavior');
});
if (ob_get_clean() !== '' || $redirect !== '[Raspitajse staging mail safety] Redirecting email.') {
    $failures[] = 'redirect';
}
// Extract the named declaration only. Inline HTML and interpolated strings are tokens.
$tokens = token_get_all(file_get_contents($root . '/wp-content/themes/superio-child/functions.php'));
$fragment = '';
$depth = 0;
foreach ($tokens as $i => $token) {
    if ($fragment === '') {
        if (!is_array($token) || $token[0] !== T_FUNCTION
            || ($tokens[$i+2][1] ?? '') !== 'my_custom_page_callback') { continue; }
    }
    $fragment .= is_array($token) ? $token[1] : $token;
    if ($token === '{' || (is_array($token) && in_array($token[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) { ++$depth; }
    if ($token === '}' && --$depth === 0) { break; }
}
ensure_privacy($fragment !== '' && $depth === 0, 'callback boundary');
eval($fragment);
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['job_id' => '701'];
foreach (['with_employer' => 22, 'without_employer' => 0] as $case => $employer) {
    $GLOBALS['test_meta'][701] = ['_job_apply_email' => $markers['mail'], '_job_address' => $markers['phone'],
        '_job_salary' => $markers['payload'], '_job_expiry_date' => '2031-01-01', '_job_employer_posted_by' => $employer];
    ob_start();
    $theme = capture_privacy('my_custom_page_callback');
    $html = ob_get_clean();
    $expected = ($employer ? '<p>Employer Name: EMPLOYER_FIXTURE</p>' : '')
        . '<p>Job Title: TITLE_FIXTURE_81</p><p>Employer Name: ' . ($employer ? 'EMPLOYER_FIXTURE' : '') . '</p>';
    $form = strpos($html, '<form method="POST">');
    if ($theme !== '' || $form === false || trim(substr($html, 0, $form)) !== $expected) {
        $failures[] = $case;
    }
}
foreach ($failures as $case) { fwrite(STDERR, "FAIL privacy $case\n"); }
ensure_privacy(!$failures, 'privacy regressions');
echo "PASS fixed redirect and both job branches\n";
