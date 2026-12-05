<?php
// Static pretransfer gate: no scanned code is executed, required or evaluated.
ini_set('display_errors', '0');
$result = ['safe' => false, 'reason' => 'TOKEN_FAILURE'];
try {
    $source = stream_get_contents(STDIN, 131073);
    if (strlen($source) > 131072) { throw new RuntimeException('SIZE'); }
    if (preg_match('/-----BEGIN .*PRIVATE KEY|(?:password|secret|api[_-]?key|access[_-]?token|credential)\s*[\x27\x22]?\s*(?:=>|=|:|,)\s*[\x27\x22][^\x27\x22]+/i', $source)) { throw new RuntimeException('SECRET_PATTERN'); }
    if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}|\b(?:\d{1,3}\.){3}\d{1,3}\b/i', $source)) { throw new RuntimeException('PII_PATTERN'); }
    $tokens = token_get_all($source, TOKEN_PARSE); $functions = []; $calls = []; $encoded = 0;
    foreach ($tokens as $i => $t) {
        if (!is_array($t)) { continue; }
        if ($t[0] === T_STRING && preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,127}$/D', $t[1])) { $calls[] = $t[1]; }
        if (in_array($t[0], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
            if (preg_match('/\\\\(?:x[0-9a-f]{2}|[0-7]{2,3}|u\{)/i', $t[1])) { $encoded++; }
            foreach (preg_split('/[^A-Za-z0-9+\/_=-]+/', $t[1]) as $word) {
                if (strlen($word) < 32) { continue; }
                $entropy = 0.0;
                foreach (count_chars($word, 1) as $count) { $p = $count / strlen($word); $entropy -= $p * log($p, 2); }
                if ($entropy > 4.5 || preg_match('/^[a-f0-9]{32,}$/i', $word)) { throw new RuntimeException('HIGH_ENTROPY'); }
            }
        }
    }
    $calls = array_values(array_unique($calls)); sort($calls);
    $result = ['safe' => true, 'reason' => 'PRETRANSFER_SCAN_PASS', 'identifiers' => $calls, 'encoded_token_count' => $encoded];
} catch (Throwable $error) {
    if ($error instanceof RuntimeException && preg_match('/^[A-Z_]+$/D', $error->getMessage())) { $result['reason'] = $error->getMessage(); }
}
echo json_encode($result) . "\n";
