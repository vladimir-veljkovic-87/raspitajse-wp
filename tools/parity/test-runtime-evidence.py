"""Do not convert a shared executable gate failure into runtime attestation."""
import hashlib
from pathlib import Path
import drift

docs = Path(__file__).resolve().parents[2] / 'docs/parity'
e = drift.load(docs / 'runtime-2.71.6.1.json')
expected = e.pop('evidence_sha256')
assert hashlib.sha256(drift.canonical(e).encode()).hexdigest() == expected
e['evidence_sha256'] = expected
assert e['reason'] == 'PHP_EXECUTABLE_PARENT_UNSAFE'
assert e['attestor_count'] == e['diagnostic_count'] == 0
assert e['component_fingerprint_unchanged'] and e['marker_git_protections_unchanged']
assert e['locks_released'] and e['task_private_removed']
assert e['release_order'] == ['RUNTIME', 'CRON']
assert e['inventory'] == drift.load(docs / 'staging-evidence.json')['inventory']
r = drift.compare(drift.load(docs / 'candidate.json'), e, drift.load(docs / 'decisions.json'))
assert r['result'] == 'FAIL' and 'SCHEMA_GAP' in r['errors']
assert 'TOCTOU_OR_STATE_DRIFT' not in r['errors']
assert r == drift.load(docs / 'runtime-2.71.6.1-drift.json')
print('PASS: RUNTIME_GATE_FAILURE_EVIDENCE_INTEGRITY_NO_FALSE_ATTESTATION')
