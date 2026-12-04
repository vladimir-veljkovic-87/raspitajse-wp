<?php
/** Parse stdin only; never include/eval scanned source. Emit identifiers, never literals. */
ini_set('display_errors', '0');
$out = ['ok' => false, 'reason' => 'UNKNOWN_MU_TOKEN_FAILURE'];
try {
    $source = stream_get_contents(STDIN, 131073);
    if (strlen($source) > 131072) { throw new RuntimeException('UNKNOWN_MU_SIZE'); }
    if (preg_match('/-----BEGIN .*PRIVATE KEY|(?:DB_PASSWORD|SMTP_PASS(?:WORD)?|AUTH_KEY|SECURE_AUTH_KEY)\s*[\x27\x22]?\s*[,=:]\s*[\x27\x22][^\x27\x22]+/i', $source)) {
        throw new RuntimeException('UNKNOWN_MU_SECRET');
    }
    // Production-location literals, including the production parent, are never accepted.
    if (preg_match('~/home/|public_html|DB_(?:HOST|USER|NAME)|(?:password|secret|api_key|access_token|client_secret|credential)\s*[\x27\x22]?\s*(?:=>|=|:|,)\s*[\x27\x22][^\x27\x22]+~i', $source)) {
        throw new RuntimeException('UNKNOWN_MU_PROTECTED_LITERAL');
    }
    $tokens = token_get_all($source, TOKEN_PARSE);
    $comments = ''; $flat = []; $functions = []; $hooks = [];
    foreach ($tokens as $token) {
        if (is_array($token)) {
            [$kind, $value] = $token;
            if (in_array($kind, [T_COMMENT, T_DOC_COMMENT], true)) { $comments .= $value . "\n"; }
            if (in_array($kind, [T_COMMENT, T_DOC_COMMENT], true)) {
                foreach (preg_split('/[^A-Za-z0-9+\/_=-]+/', $value) as $word) {
                    if (strlen($word) < 32) { continue; }
                    $entropy = 0.0;
                    foreach (count_chars($word, 1) as $count) { $p = $count / strlen($word); $entropy -= $p * log($p, 2); }
                    if ($entropy > 4.3 || preg_match('/^[a-f0-9]{32,}$/i', $word)) { throw new RuntimeException('UNKNOWN_MU_HIGH_ENTROPY'); }
                }
            }
            if (in_array($kind, [T_COMMENT, T_DOC_COMMENT, T_WHITESPACE], true)) { continue; }
            if (in_array($kind, [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true)) {
                $literal = trim($value, "'\"");
                // Encoded/obfuscated literals cannot be safely classified here.
                if (preg_match('/\\\\(?:x[0-9a-f]{2}|[0-7]{2,3}|u\{)/i', $literal)) { throw new RuntimeException('UNKNOWN_MU_ENCODED_LITERAL'); }
                foreach (preg_split('/[^A-Za-z0-9+\/_=-]+/', $literal) as $word) {
                    if (strlen($word) < 24) { continue; }
                    $entropy = 0.0;
                    foreach (count_chars($word, 1) as $count) { $p = $count / strlen($word); $entropy -= $p * log($p, 2); }
                    if ($entropy > 4.3 || preg_match('/^[a-f0-9]{32,}$/i', $word)) { throw new RuntimeException('UNKNOWN_MU_HIGH_ENTROPY'); }
                }
            }
        }
        $flat[] = $token;
    }
    if (!preg_match('/^[ \t\/*#]*Plugin Name:\s*([A-Za-z][A-Za-z0-9 _.-]{0,99})\s*$/mi', $comments, $header)) {
        throw new RuntimeException('UNKNOWN_MU_INVALID_HEADER');
    }
    $id = trim(preg_replace('/[^A-Za-z0-9_]+/', '_', trim($header[1])), '_');
    $version = 'NOT_DECLARED';
    if (preg_match('/^[ \t\/*#]*Version:\s*(.*?)\s*$/mi', $comments, $v)) {
        if (!preg_match('/^[0-9][A-Za-z0-9.+_-]{0,31}$/D', trim($v[1]))) { throw new RuntimeException('UNKNOWN_MU_INVALID_HEADER'); }
        $version = trim($v[1]);
    }
    foreach ($flat as $i => $token) {
        if (!is_array($token)) { continue; }
        if ($token[0] === T_FUNCTION) {
            $next = $flat[$i + 1] ?? null;
            if (is_array($next) && $next[0] === T_STRING) { $functions[] = $next[1]; }
        }
        if ($token[0] === T_STRING && in_array(strtolower($token[1]), ['add_action', 'add_filter'], true)) {
            $arg = $flat[$i + 2] ?? null;
            if (($flat[$i + 1] ?? '') !== '(' || !is_array($arg) || $arg[0] !== T_CONSTANT_ENCAPSED_STRING) {
                throw new RuntimeException('UNKNOWN_MU_DYNAMIC_HOOK');
            }
            $hook = substr($arg[1], 1, -1);
            if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,127}$/D', $hook)) { throw new RuntimeException('UNKNOWN_MU_IDENTIFIER'); }
            $hooks[] = $hook;
        }
    }
    foreach ($functions as $name) { if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,127}$/D', $name)) { throw new RuntimeException('UNKNOWN_MU_IDENTIFIER'); } }
    $functions = array_values(array_unique($functions)); sort($functions);
    $hooks = array_values(array_unique($hooks)); sort($hooks);
    $out = ['ok' => true, 'reason' => 'UNKNOWN_MU_HANDOFF_2_71_6', 'header_id' => $id, 'version' => $version,
        'functions' => $functions, 'hooks' => $hooks, 'secret_found' => false, 'high_entropy_found' => false, 'production_literal_found' => false];
} catch (Throwable $error) {
    if ($error instanceof RuntimeException && preg_match('/^UNKNOWN_MU_[A-Z_]+$/D', $error->getMessage())) { $out['reason'] = $error->getMessage(); }
}
echo json_encode($out, JSON_THROW_ON_ERROR) . "\n";
