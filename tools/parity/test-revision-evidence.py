"""Revision evidence preserves historical failures and separates observed hooks from schema."""
import hashlib
from pathlib import Path
import drift

docs = Path(__file__).resolve().parents[2] / 'docs/parity'
e = drift.load(docs / 'runtime-2.71.6.1-r1.json')
expected = e.pop('evidence_sha256')
assert hashlib.sha256(drift.canonical(e).encode()).hexdigest() == expected
e['evidence_sha256'] = expected
assert [r['predicate'] for r in e['php_candidates']] == ['PARENT_OWNER_NOT_ALLOWED', 'PATH_UNAVAILABLE', 'PASS']
assert e['php_candidates'][0]['owner_class'] == 'CURRENT_ACCOUNT'
assert e['php_selected_candidate'] == 3
assert e['php_executable']['owner_class'] == 'ROOT' and e['wp_cli_resolver']['predicate'] == 'PASS'
assert e['php_identity_unchanged'] and e['wp_cli_identity_unchanged']
assert e['attestor_count'] == e['diagnostic_count'] == 1
assert e['schema']['reason'] == 'ATTESTOR_ISOLATION_BREACH'
assert e['schema']['sql'] == dict(read=0, mutating=0, unknown=0)
assert e['configuration'] == {}
assert len(e['write_diagnostic']['mu_loaded']) == 7
assert e['write_diagnostic']['classification'] == 'UNRESOLVED_WRITE'
assert e['write_diagnostic']['read'] == 1
assert all(e['write_diagnostic'][k] == 0 for k in ['mutating', 'unknown', 'http', 'mail', 'scheduler', 'payment'])
assert e['component_fingerprint_unchanged'] and e['marker_git_protections_unchanged']
assert e['locks_released'] and e['task_private_removed'] and e['release_order'] == ['RUNTIME', 'CRON']
assert e['inventory'] == drift.load(docs / 'staging-evidence.json')['inventory']
r = drift.compare(drift.load(docs / 'candidate.json'), e, drift.load(docs / 'decisions.json'))
assert r['result'] == 'FAIL' and 'SCHEMA_GAP' in r['errors'] and 'UNRESOLVED_OR_UNEXPECTED_WRITE' in r['errors']
assert r == drift.load(docs / 'runtime-2.71.6.1-r1-drift.json')
assert drift.load(docs / 'runtime-2.71.6.1.json')['reason'] == 'PHP_EXECUTABLE_PARENT_UNSAFE'
print('PASS: REVISION_TRUST_HOOKS_SCHEMA_GAP_AND_IMMUTABLE_PRIOR_EVIDENCE')
