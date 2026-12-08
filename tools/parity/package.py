import ast
import base64
import json
from pathlib import Path
import sys

root = Path(__file__).resolve().parents[2]
tree = ast.parse((root / 'tools/data-readiness/schema-transaction.py').read_text())
protection = next(ast.literal_eval(n.value) for n in tree.body if isinstance(n, ast.Assign) and any(isinstance(t, ast.Name) and t.id == 'PROTECTION' for t in n.targets))
payload = dict(mode=sys.argv[1], protections=protection, scanner=(root / 'tools/parity/source-scan.php').read_text())
if payload['mode'] == 'SCHEMA_R2':
    payload.update(mode='RUNTIME', revision=2)
if payload['mode'] == 'DISCOVERY_R3':
    payload.update(mode='RUNTIME', revision=3, identity_only=True)
if payload['mode'] == 'COLLECTOR_R3':
    payload.update(mode='RUNTIME', revision=3, identity_only=False)
    discovery = json.loads((root / 'docs/parity/runtime-2.71.6.1-r3-a.json').read_text())
    assert discovery['reason'] == 'CORE_IDENTITY_DISCOVERY_ONLY' and discovery['task_private_removed'] and discovery['locks_released']
    payload['expected_state'] = discovery['state_after']
    payload['expected_component_fingerprint'] = discovery['component_fingerprint_after']
source = (root / 'tools/parity/inventory.py').read_text().split("if __name__ == '__main__':")[0] + '\n' + (root / 'tools/parity/transaction.py').read_text()
if payload['mode'] in ['COMBINED', 'RUNTIME']:
    files = {}
    for name in ['schema-cli.php', 'schema-contract.php', 'schema-attestor.php', 'schema-isolation.php']:
        data = (root / 'tools/data-readiness' / name).read_text()
        if name == 'schema-cli.php':
            if payload['mode'] == 'RUNTIME':
                begin = data.index("    foreach (['SHORTINIT' => true")
                end = data.index("    foreach (['enable_loading_object_cache_dropin'", begin)
                data = data[:begin] + "    define('SHORTINIT', true); define('WP_DISABLE_FATAL_ERROR_HANDLER', true);\n" + data[end:]
            insertion = (root / 'tools/parity/collect-configuration.php').read_text()[5:]
            assert data.count('    mysqli_close($db);') == 1
            data = data.replace('    mysqli_close($db);', insertion + '\n    mysqli_close($db);')
        files[name] = base64.b64encode(data.encode()).decode()
    for name in ([] if payload.get('revision', 0) >= 2 else ['diagnostic-guard.php', 'diagnostic-launcher.php']):
        files[name] = base64.b64encode((root / 'tools/parity' / name).read_bytes()).decode()
    files['manifest.json'] = base64.b64encode((root / 'docs/data/production-data-inventory.json').read_bytes()).decode()
    files['core.json'] = base64.b64encode((root / 'docs/data/minimal-bootstrap-source.json').read_bytes()).decode()
    if payload.get('revision') == 3 and not payload.get('identity_only'):
        files['core.json'] = base64.b64encode((root / 'docs/data/shortinit-policy-r3.json').read_bytes()).decode()
    if payload.get('revision') == 3:
        catalog = json.loads((root / 'docs/parity/core-identity-catalog-r3.json').read_text())
        files['catalog.json'] = base64.b64encode(json.dumps(catalog).encode()).decode()
        source += '\nCORE_IDENTITY_IDS = set(' + repr(sorted(catalog['files'])) + ')\n'
    deployed = json.loads((root / 'docs/data/deployed-source-8bba.json').read_text())['files']
    files['deployed.json'] = base64.b64encode(json.dumps(deployed).encode()).decode()
    payload['files'] = files
    source += '\n' + (root / 'tools/parity/final-verification.py').read_text()
    if payload['mode'] == 'RUNTIME':
        payload['private_prefix'] = 'raspitajse-task-2.71.6.1-r1-'
        if payload.get('revision') == 2:
            payload['private_prefix'] = 'raspitajse-task-2.71.6.1-r2-'
        if payload.get('revision') == 3:
            payload['private_prefix'] = 'raspitajse-task-2.71.6.1-r3-' + ('a-' if payload['identity_only'] else 'b-')
        payload['accepted_inventory'] = json.loads((root / 'docs/parity/staging-evidence.json').read_text())['inventory']
        source += '\n' + (root / 'tools/parity/resolver.py').read_text()
        source += '\n' + (root / 'tools/parity/verify-components.py').read_text()
        source += '\ndef inventory(root):\n    return verify_accepted_components(root, payload_runtime["accepted_inventory"])\n'
        source += '\npayload_runtime = json.loads(base64.b64decode("' + base64.b64encode(json.dumps(payload).encode()).decode() + '"))\n'
elif payload['mode'] != 'INVENTORY':
    raise ValueError('MODE_REJECTED')
encoded = base64.b64encode(json.dumps(payload).encode()).decode()
wrapper = "#!/usr/bin/env bash\nset -euo pipefail\nexec 3<&0\npython3 - <<'RS2716_PY'\n" + source + "\nrun_transaction(json.loads(base64.b64decode('" + encoded + "')))\nRS2716_PY\n"
Path(sys.argv[2]).write_text(wrapper, encoding='utf-8', newline='\n')
print('PASS: FOREGROUND_TRANSACTION_PACKAGED')
