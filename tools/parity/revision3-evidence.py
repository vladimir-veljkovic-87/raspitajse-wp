"""Derive configured activation without rewriting raw evidence or approval decisions."""
import copy
import hashlib
import json
from pathlib import Path
import drift

docs = Path(__file__).resolve().parents[2] / 'docs/parity'

def verify(e):
    value = copy.deepcopy(e)
    digest = value.pop('evidence_sha256')
    assert hashlib.sha256(drift.canonical(value).encode()).hexdigest() == digest

def build():
    a = drift.load(docs / 'runtime-2.71.6.1-r3-a.json')
    b = drift.load(docs / 'runtime-2.71.6.1-r3-b.json')
    for e in [a, b]:
        verify(e); verify(e['schema'])
        assert e['attestor_count'] == e['ssh_count'] == 1 and e['diagnostic_count'] == 0
        assert e['state_before'] == e['state_after']
        assert e['task_private_removed'] and e['locks_released'] and e['php_identity_unchanged']
        assert e['lock_order'] == ['CRON', 'RUNTIME'] and e['release_order'] == ['RUNTIME', 'CRON']
        assert e['deploy'] == e['production_access'] == 0
    assert a['state_after'] == b['state_before'] and a['inventory'] == b['inventory']
    assert a['schema']['extra_count'] == 13 and not a['schema']['database_connected']
    assert b['reason'] == 'COLLECTOR_PASS_PARITY_OPEN' and b['schema']['isolation']['verified_core_count'] == 58
    assert len(b['schema']['models']) == 17 and all(m['data_readiness_status'] == 'DATA_READINESS_CONFIRMED' for m in b['schema']['models'].values())
    assert b['schema']['sql'] == dict(read=144, mutating=0, unknown=0)
    assert b['schema']['parity_sql'] == dict(read=9, mutating=0, unknown=0)
    assert b['schema']['db_buckets_unchanged']
    assert b['discovery_state_match'] and b['discovery_component_match']
    configuration = b['configuration']
    active = set(configuration['active_plugins'])
    network = set(configuration['network_plugins'])
    activation = {}; known_entries = set()
    for c in b['inventory']['components']:
        if c['kind'] == 'plugin':
            known_entries.update(c['entry_ids'])
            activation[c['id']] = 'CONFIGURED_NETWORK_ACTIVE' if network.intersection(c['entry_ids']) else ('CONFIGURED_ACTIVE' if active.intersection(c['entry_ids']) else 'CONFIGURED_INACTIVE')
        elif c['kind'] == 'theme':
            activation[c['id']] = 'CONFIGURED_ACTIVE_THEME' if c['id'] in ['theme__'+configuration['stylesheet'], 'theme__'+configuration['template']] else 'CONFIGURED_INACTIVE_THEME'
        elif c['kind'] == 'core':
            activation[c['id']] = 'SHORTINIT_CORE_OBSERVED'
        else:
            activation[c['id']] = 'EXCLUDED_FROM_SHORTINIT'
    assert active.union(network).issubset(known_entries)
    derived = copy.deepcopy(b)
    derived['source_evidence_sha256'] = derived.pop('evidence_sha256')
    derived['activation'] = activation
    derived['activation_scope'] = 'CONFIGURED_ONLY_NOT_NORMAL_RUNTIME'
    derived['evidence_sha256'] = hashlib.sha256(drift.canonical(derived).encode()).hexdigest()
    result = drift.compare(drift.load(docs / 'candidate.json'), derived, drift.load(docs / 'decisions.json'))
    assert result['result'] == 'FAIL' and 'SCHEMA_GAP' not in result['errors'] and 'UNRESOLVED_OR_UNEXPECTED_WRITE' in result['errors']
    return derived, result

if __name__ == '__main__':
    derived, result = build()
    (docs / 'runtime-2.71.6.1-r3-derived.json').write_text(json.dumps(derived, sort_keys=True, indent=2)+'\n')
    (docs / 'runtime-2.71.6.1-r3-drift.json').write_text(json.dumps(result, sort_keys=True, indent=2)+'\n')
    (docs / 'runtime-2.71.6.1-r3-drift.md').write_text(drift.markdown(result))
    print('PASS: REVISION3_RAW_HASHES_BOTH_TRANSACTIONS_ALL17_CONFIGURED_ACTIVATION')
    print('DRIFT_RESULT=FAIL_PARENT_GATES_OPEN_SCHEMA_GAP_CLOSED')
