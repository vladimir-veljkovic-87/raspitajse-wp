#!/usr/bin/env bash
set -euo pipefail
test -f /.dockerenv
test "$(ls /sys/class/net)" = lo
cd "$(dirname "$0")/../.."
export PYTHONDONTWRITEBYTECODE=1
python3 tools/parity/test-local-readiness.py
php -n tools/parity/test-bootstrap-query-boundary.php
python3 tools/parity/test-decision-package.py
python3 tools/parity/test.py
python3 tools/parity/test-revision3-evidence.py
python3 tools/parity/test-transaction.py
python3 tools/parity/test-resolver-diagnostics.py
python3 tools/parity/test-final.py
php -n -l tools/parity/test-bootstrap-query-boundary.php
python3 - <<'PY'
import ast
import json
from pathlib import Path
import subprocess
for name in ['local-readiness.py', 'test-local-readiness.py']:
    ast.parse((Path('tools/parity') / name).read_text())
result = subprocess.run(['python3', 'tools/parity/local-readiness.py'], capture_output=True, text=True)
assert result.returncode == 1 and not result.stderr
evidence = json.loads(result.stdout)
assert evidence['local_source_identity'] == 'PASS'
assert evidence['runtime'] == 'BLOCKED'
assert evidence['runtime_counters'] == 'NOT_MEASURED'
assert evidence['runtime_execution'] == 'NOT_PERFORMED'
print('PASS: SOURCE_IDENTITY_MATCH_RUNTIME_REMAINS_BLOCKED')
PY
bash -n tools/parity/run-local-readiness-offline.sh
echo 'PASS: LOCAL_READINESS_OFFLINE_ONLY'