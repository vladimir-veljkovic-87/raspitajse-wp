"""Verify archived evidence hashes and reject the incomplete real package."""
import hashlib
import json
from pathlib import Path
import drift

root = Path(__file__).resolve().parents[2]
docs = root / 'docs/parity'
for name in ['first-transaction.json', 'staging-evidence.json']:
    e = drift.load(docs / name)
    expected = e.pop('evidence_sha256')
    assert hashlib.sha256(drift.canonical(e).encode()).hexdigest() == expected, name
e = drift.load(docs / 'staging-evidence.json')
assert e['attestor_count'] == e['diagnostic_count'] == 0
assert e['task_private_removed'] and e['locks_released'] and e['marker_git_protections_unchanged']
r = drift.compare(drift.load(docs / 'candidate.json'), e, drift.load(docs / 'decisions.json'))
archived = drift.load(docs / 'drift-result.json')
assert r['result'] == 'FAIL' and set(archived['errors']) <= set(r['errors'])
assert 'SCHEMA_GAP' in r['errors'] and 'UNRESOLVED_OR_UNEXPECTED_WRITE' in r['errors']
print('PASS: ARCHIVED_EVIDENCE_HASHES_AND_INCOMPLETE_PACKAGE_REJECTED')
