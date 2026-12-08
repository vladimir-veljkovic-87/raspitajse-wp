"""Real local SHORTINIT failures must preserve predicates before DB connection."""
import hashlib
import json
from pathlib import Path
import subprocess

assert Path('/.dockerenv').is_file() and Path('/tmp/rs27154/disposable').is_file()
manifest = json.loads(Path('docs/data/minimal-bootstrap-source.json').read_text())
for expected in ['CORE_SET_MISSING', 'CORE_SET_EXTRA', 'CORE_HASH_MISMATCH']:
    altered = dict(manifest)
    if expected == 'CORE_SET_MISSING':
        altered['wp-includes/unused-local-test.php'] = '0' * 64
    elif expected == 'CORE_SET_EXTRA':
        del altered['wp-includes/version.php']
    else:
        altered['wp-includes/version.php'] = '0' * 64
    path = Path('/tmp/rs27154/rejected-core.json')
    path.write_text(json.dumps(altered))
    result = subprocess.run(['php', '-d', 'display_errors=0', '-d', 'log_errors=0', 'tools/data-readiness/schema-cli.php', 'local-test', 'docs/data/production-data-inventory.json', '/tmp/rs27154/deployed.json', str(path)], capture_output=True, text=True)
    assert result.returncode == 1 and not result.stderr, expected
    assert result.stdout.count('RS_DATA_SCHEMA=') == 1
    evidence = json.loads(result.stdout.removeprefix('RS_DATA_SCHEMA='))
    assert evidence['reason'] == 'ISOLATION_' + expected, evidence
    assert evidence['isolation']['predicate'] == expected
    assert evidence['database_connected'] is False
    assert evidence['sql'] == dict(read=0, mutating=0, unknown=0)
    digest = evidence.pop('evidence_sha256')
    assert hashlib.sha256(json.dumps(evidence, sort_keys=True, separators=(',', ':')).encode()).hexdigest() == digest
print('PASS: REAL_SHORTINIT_PRE_DB_EXACT_MISSING_EXTRA_HASH_RECORDS')
result = subprocess.run(['php', 'tools/data-readiness/schema-cli.php', 'local-test', '/nonexistent', '/nonexistent', 'docs/data/minimal-bootstrap-source.json', 'identity-only', 'docs/parity/core-identity-catalog-r3.json'], capture_output=True, text=True)
assert result.returncode == 0 and not result.stderr
evidence = json.loads(result.stdout.removeprefix('RS_DATA_SCHEMA='))
assert evidence['reason'] == 'CORE_IDENTITY_DISCOVERY_ONLY', evidence
assert evidence['database_connected'] is False and evidence['sql'] == dict(read=0, mutating=0, unknown=0)
assert evidence['isolation_pass'] is False and evidence['schema_pass'] is False
print('PASS: REAL_IDENTITY_ONLY_NO_DB_NO_CONFIG_COLLECTION')
