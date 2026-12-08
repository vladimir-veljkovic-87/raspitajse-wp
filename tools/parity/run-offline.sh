#!/usr/bin/env bash
set -euo pipefail
test -f /.dockerenv
test "${PARITY_DISPOSABLE_CHECKOUT:-}" = 1
python3 tools/parity/test.py
python3 tools/parity/test-transaction.py
python3 tools/parity/test-handshake.py
python3 tools/parity/test-final.py
python3 tools/parity/test-resolver.py
python3 tools/parity/test-resolver-diagnostics.py
python3 tools/parity/test-verify-components.py
python3 tools/parity/test-evidence.py
python3 tools/parity/test-runtime-evidence.py
python3 tools/parity/test-revision-evidence.py
python3 tools/parity/test-revision2-evidence.py
python3 tools/parity/test-revision3-evidence.py
php tools/parity/test-diagnostic.php
php tools/data-readiness/test-schema-isolation.php
php tools/parity/test-core-discovery.php
php tools/parity/test-core-policy.php
python3 tools/parity/test-isolation-revision2.py
for file in tools/parity/*.php; do php -l "$file"; done
private=$(mktemp -d /tmp/raspitajse-parity-offline.XXXXXXXX)
trap 'rm -f -- "$private/combined.sh"; rmdir -- "$private"' EXIT
python3 tools/parity/package.py COMBINED "$private/combined.sh"
bash -n "$private/combined.sh"
bash -n tools/parity/run-offline.sh
python3 tools/parity/test-collector.py
bash tools/data-readiness/run-schema-offline.sh
echo 'PASS: PARITY_RELEVANT_OFFLINE_SUITE'
