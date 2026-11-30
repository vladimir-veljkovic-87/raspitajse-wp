<?php
/** Lint only synthetic payloads, never runtime/configuration dumps. */
function rs2715_privacy(string $text): void {
    $patterns = [
        '/\b(?:\d{1,3}\.){3}\d{1,3}\b/',
        '/\b(?:[a-f0-9]{0,4}:){2,}[a-f0-9:]+\b/i',
        '/[a-z0-9._%+\-]+@(?!example\.invalid\b)[a-z0-9.\-]+\.[a-z]{2,}/i',
        '/(?:https?:\/\/)(?!example\.invalid(?:[\/\s"\x27]|$))[a-z0-9.-]+/i',
        '/\b(?:authorization\s*:|bearer\s+|sk_live_|pk_live_|pi_[a-z0-9]{8,}|cus_[a-z0-9]{8,}|AKIA[A-Z0-9]{16}|-----BEGIN .*PRIVATE KEY)/i',
        '/(?:^|[\s"\x27])(?:[a-z]:[\\\\\/]|\/(?:home|var|etc|Users|tmp|root)\/)/i',
    ];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $text)) {
            throw new RuntimeException('PII_OR_SECRET_PAYLOAD_REJECTED');
        }
    }
}
