#!/usr/bin/env bash
set -euo pipefail
test -f /.dockerenv
test "$(ls /sys/class/net)" = lo
cd "$(dirname "$0")/../.."
export PYTHONDONTWRITEBYTECODE=1
python3 tools/parity/decision-package.py
python3 tools/parity/test-decision-package.py
python3 tools/parity/test.py
python3 tools/parity/test-revision3-evidence.py
python3 - <<'PY'
import ast
from pathlib import Path
for name in ['decision-package.py', 'test-decision-package.py']:
    ast.parse((Path('tools/parity') / name).read_text())
print('PASS: DECISION_PYTHON_SYNTAX')
PY
bash -n tools/parity/run-decision-offline.sh
git diff --check
python3 tools/parity/decision-package.py --launch >/dev/null && exit 1 || code=$?
test "$code" = 1
echo 'PASS: LOCAL_DECISION_PACKAGE_LAUNCH_GATE_NONZERO_NO_COLLECTOR'
