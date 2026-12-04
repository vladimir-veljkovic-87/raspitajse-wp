#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
[[ -f /.dockerenv && $(ls /sys/class/net) == lo ]] || exit 1
for file in tools/data-readiness/{mu-token-scan,schema-cli,schema-isolation,test-schema-isolation}.php; do php -l "$file"; done
python3 tools/data-readiness/schema-transaction.py --self-test
python3 tools/data-readiness/test-mu-isolation.py
php tools/data-readiness/test-schema-isolation.php
bash -n tools/data-readiness/run-isolation-offline.sh
# Relevant real DB repeat validates the additional included-file gate, not fixtures/product journeys.
bash tools/data-readiness/run-schema-offline.sh
echo 'PASS: REVISED_SHORTINIT_MU_ISOLATION_SUITE'
