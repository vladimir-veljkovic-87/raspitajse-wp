"""Immutable revision 2 evidence: precise blocker, no connection and no retry."""
import hashlib
from pathlib import Path
import drift

docs = Path(__file__).resolve().parents[2] / 'docs/parity'
e = drift.load(docs / 'runtime-2.71.6.1-r2.json')
digest = e.pop('evidence_sha256')
assert hashlib.sha256(drift.canonical(e).encode()).hexdigest() == digest
e['evidence_sha256'] = digest
s = dict(e['schema'])
digest = s.pop('evidence_sha256')
assert hashlib.sha256(drift.canonical(s).encode()).hexdigest() == digest
assert e['reason'] == s['reason'] == 'ISOLATION_CORE_SET_EXTRA'
assert s['isolation']['predicate'] == 'CORE_SET_EXTRA'
assert s['isolation']['category'] == 'UNAPPROVED_CORE'
assert s['isolation']['count'] == len(s['isolation']['extra']) == 13
assert all(x.startswith('component_') and len(x) == 74 for x in s['isolation']['extra'])
assert s['database_connected'] is False and s['sql'] == dict(read=0, mutating=0, unknown=0)
assert e['ssh_count'] == e['attestor_count'] == 1 and e['diagnostic_count'] == 0
assert e['write_diagnostic'] == dict(classification='UNRESOLVED_WRITE', reason='NOT_RUN_REVISION2')
assert e['php_identity_unchanged'] and e['php_executable']['sha256'] == 'e2515b44d580fcd159b33e009cafbeaec744b25d89add2be3130f48e2928728a'
assert e['state_before'] == e['state_after']
assert e['component_fingerprint_unchanged'] and e['marker_git_protections_unchanged']
assert e['task_private_removed'] and e['locks_released']
assert e['lock_order'] == ['CRON', 'RUNTIME'] and e['release_order'] == ['RUNTIME', 'CRON']
assert e['deploy'] == e['production_access'] == 0
assert e['inventory'] == drift.load(docs / 'staging-evidence.json')['inventory']
result = drift.compare(drift.load(docs / 'candidate.json'), e, drift.load(docs / 'decisions.json'))
assert result == drift.load(docs / 'runtime-2.71.6.1-r2-drift.json')
assert result['result'] == 'FAIL' and 'SCHEMA_GAP' in result['errors']
assert drift.load(docs / 'runtime-2.71.6.1-r1.json')['schema']['reason'] == 'ATTESTOR_ISOLATION_BREACH'
print('PASS: REVISION2_HASHES_PRE_DB_BLOCKER_NO_RETRY_INVARIANTS_AND_PRIOR_EVIDENCE')
