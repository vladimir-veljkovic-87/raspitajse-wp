<?php
if (PHP_SAPI !== 'cli' || !is_file('/.dockerenv') || glob('/sys/class/net/*') !== ['/sys/class/net/lo']) exit(2);
if (ini_get('allow_url_fopen')) exit(1);
foreach (explode(',',ini_get('disable_functions')) as $fn) {
    if (function_exists($fn)) exit(1);
}
foreach (['mail','fsockopen','stream_socket_client','curl_exec','proc_open'] as $fn) {
    if (function_exists($fn)) exit(1);
    try {
        $fn();
        exit(1);
    } catch (Error $e) {
        if (!str_contains($e->getMessage(),'undefined function')) exit(1);
    }
}
echo "PASS five unavailable local transports, no request issued\n";
