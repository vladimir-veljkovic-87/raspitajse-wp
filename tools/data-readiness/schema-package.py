#!/usr/bin/env python3
"""Build LF-only foreground stdin controller locally; never initiates SSH."""
import base64
import hashlib
import json
from pathlib import Path
import sys

root = Path(__file__).resolve().parents[2]
core = json.loads((root / 'docs/data/minimal-bootstrap-source.json').read_text())
for name, expected in core.items():
    assert hashlib.sha256((root / name).read_bytes().replace(b'\r\n', b'\n')).hexdigest() == expected, 'Core manifest drift'
files = {}
for name in ['schema-cli.php', 'schema-contract.php', 'schema-attestor.php', 'schema-isolation.php']:
    files[name] = base64.b64encode((root / 'tools/data-readiness' / name).read_bytes().replace(b'\r\n', b'\n')).decode()
files['manifest.json'] = base64.b64encode((root / 'docs/data/production-data-inventory.json').read_bytes()).decode()
files['core.json'] = base64.b64encode(json.dumps(core).encode()).decode()
payload = {'files': files, 'core': core,
           'scanner': (root / 'tools/data-readiness/mu-token-scan.php').read_text(),
           'deployed': json.loads((root / 'docs/data/deployed-source-8bba.json').read_text())['files']}
source = (root / 'tools/data-readiness/mu-classifier.py').read_text() + '\n' + (root / 'tools/data-readiness/schema-transaction.py').read_text()
encoded = base64.b64encode(json.dumps(payload, sort_keys=True).encode()).decode()
wrapper = "#!/usr/bin/env bash\nset -euo pipefail\npython3 - <<'RS27154_PY'\n" + source + "\nrun(json.loads(base64.b64decode('" + encoded + "')))\nRS27154_PY\n"
Path(sys.argv[1]).write_text(wrapper, encoding='utf-8', newline='\n')
print('PASS: SINGLE_FOREGROUND_CONTROLLER_PACKAGED')
