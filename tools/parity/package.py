import ast
import base64
import json
from pathlib import Path
import sys

root = Path(__file__).resolve().parents[2]
tree = ast.parse((root / 'tools/data-readiness/schema-transaction.py').read_text())
protection = next(ast.literal_eval(n.value) for n in tree.body if isinstance(n, ast.Assign) and any(isinstance(t, ast.Name) and t.id == 'PROTECTION' for t in n.targets))
payload = dict(mode=sys.argv[1], protections=protection, scanner=(root / 'tools/parity/source-scan.php').read_text())
source = (root / 'tools/parity/inventory.py').read_text().split("if __name__ == '__main__':")[0] + '\n' + (root / 'tools/parity/transaction.py').read_text()
if payload['mode'] == 'COMBINED':
    files = {}
    for name in ['schema-cli.php', 'schema-contract.php', 'schema-attestor.php', 'schema-isolation.php']:
        data = (root / 'tools/data-readiness' / name).read_text()
        if name == 'schema-cli.php':
            insertion = (root / 'tools/parity/collect-configuration.php').read_text()[5:]
            assert data.count('    mysqli_close($db);') == 1
            data = data.replace('    mysqli_close($db);', insertion + '\n    mysqli_close($db);')
        files[name] = base64.b64encode(data.encode()).decode()
    for name in ['diagnostic-guard.php', 'diagnostic-launcher.php']:
        files[name] = base64.b64encode((root / 'tools/parity' / name).read_bytes()).decode()
    files['manifest.json'] = base64.b64encode((root / 'docs/data/production-data-inventory.json').read_bytes()).decode()
    files['core.json'] = base64.b64encode((root / 'docs/data/minimal-bootstrap-source.json').read_bytes()).decode()
    deployed = json.loads((root / 'docs/data/deployed-source-8bba.json').read_text())['files']
    files['deployed.json'] = base64.b64encode(json.dumps(deployed).encode()).decode()
    payload['files'] = files
    source += '\n' + (root / 'tools/parity/final-verification.py').read_text()
elif payload['mode'] != 'INVENTORY':
    raise ValueError('MODE_REJECTED')
encoded = base64.b64encode(json.dumps(payload).encode()).decode()
wrapper = "#!/usr/bin/env bash\nset -euo pipefail\nexec 3<&0\npython3 - <<'RS2716_PY'\n" + source + "\nrun_transaction(json.loads(base64.b64decode('" + encoded + "')))\nRS2716_PY\n"
Path(sys.argv[2]).write_text(wrapper, encoding='utf-8', newline='\n')
print('PASS: FOREGROUND_TRANSACTION_PACKAGED')
