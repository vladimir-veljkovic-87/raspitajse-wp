"""Closed-world, read-only drift comparison. Decisions must be explicit inputs."""
import hashlib
import json
from pathlib import Path
import re
import sys

CONFIG_FIELDS = {'environment', 'wp_version', 'db_core_version', 'db_runtime_version', 'php_version', 'db_engine_version', 'db_charset', 'db_collation', 'db_sql_mode',
                 'hpos_authority', 'wpforms_edition', 'debug', 'debug_log', 'cron_disabled', 'updates_disabled', 'http_blocked',
                 'external_cache_loaded', 'secret_db_wiring', 'active_plugins', 'network_plugins', 'stylesheet', 'template',
                 'site_environment_hash', 'home_environment_hash', 'log_errors', 'display_errors', 'uploads_writable',
                 'web_https_verified', 'owned_runner_wiring_verified', 'mail_wiring_verified', 'monitoring_verified',
                 'normal_constant_configuration', 'probe_isolation', 'cache_configuration', 'wpforms_storage', 'web_https_configuration'}
def canonical(v):
    return json.dumps(v, sort_keys=True, separators=(',', ':'))
def no_duplicates(pairs):
    result = {}
    for k, v in pairs:
        if k in result:
            raise ValueError('DUPLICATE_EVIDENCE')
        result[k] = v
    return result
def load(path):
    return json.loads(Path(path).read_text(), object_pairs_hook=no_duplicates)
def safe(v, field='', activation_ids=frozenset()):
    if isinstance(v, (bool, int)):
        return True
    if isinstance(v, str):
        return bool(re.fullmatch(r'[A-Za-z0-9_.:+-]+', v)) and not re.search(r'@|://|^(?:sk_live_|pk_live_|pi_|cus_)|(?:password|secret|token):', v, re.I)
    if isinstance(v, list):
        return all(safe(x, activation_ids=activation_ids) for x in v)
    if isinstance(v, dict):
        if field == 'activation':
            return all(k in activation_ids and safe(x) for k, x in v.items())
        return all(re.fullmatch(r'[A-Za-z0-9_]+', k) and not re.search(r'password|private_key|license_key|api_key|credential', k, re.I) and safe(x, k, activation_ids) for k, x in v.items())
    return False
def compare(candidate, evidence, decisions):
    if not safe(candidate) or not safe(evidence.get('inventory', {})) or not safe(decisions):
        raise ValueError('SECRET_OR_UNSAFE_VALUE')
    activation_ids = {c['id'] for c in candidate['components']} | {c['id'] for c in evidence['inventory']['components']}
    if not safe(evidence, activation_ids=activation_ids):
        raise ValueError('SECRET_OR_UNSAFE_VALUE')
    known = {c['id']: c for c in candidate['components']}
    if len(known) != len(candidate['components']):
        raise ValueError('DUPLICATE_COMPONENT')
    actual = {c['id']: c for c in evidence['inventory']['components']}
    if len(actual) != len(evidence['inventory']['components']):
        raise ValueError('DUPLICATE_COMPONENT')
    approvals = {d['id']: d for d in decisions['components']}
    if len(approvals) != len(decisions['components']):
        raise ValueError('DUPLICATE_DECISION')
    errors = []
    matrix = []
    for ident in sorted(set(known) | set(actual)):
        old, new, decision = known.get(ident), actual.get(ident), approvals.get(ident)
        if decision is None:
            errors.append('UNKNOWN_COMPONENT:' + ident)
            continue
        required = ['owner', 'risk', 'action', 'phase', 'status', 'candidate_fingerprint', 'deployed_fingerprint', 'activation', 'candidate_version', 'deployed_version']
        if any(k not in decision for k in required):
            errors.append('INCOMPLETE_DECISION:' + ident)
            continue
        if decision['status'] == 'BLOCKED_UNKNOWN':
            errors.append('BLOCKED_UNKNOWN:' + ident)
        if (old or {}).get('fingerprint', 'ABSENT') != decision['candidate_fingerprint'] or (new or {}).get('fingerprint', 'ABSENT') != decision['deployed_fingerprint']:
            errors.append('UNAPPROVED_DRIFT:' + ident)
        if decision['status'] not in ['MATCH', 'APPROVED_DIFFERENCE', 'REMEDIATE_BEFORE_LAUNCH', 'REMOVE_BEFORE_LAUNCH', 'BLOCKED_UNKNOWN']:
            errors.append('INVALID_DECISION:' + ident)
        if (old or {}).get('version', 'ABSENT') != decision['candidate_version'] or (new or {}).get('version', 'ABSENT') != decision['deployed_version']:
            errors.append('VENDOR_VERSION_DRIFT:' + ident)
        if decision.get('safety') is True and (not old or not new or old['fingerprint'] != new['fingerprint']):
            errors.append('SAFETY_DRIFT:' + ident)
        activation = evidence.get('activation', {}).get(ident, 'UNKNOWN')
        if activation == 'UNKNOWN' or activation != decision['activation']:
            errors.append('ACTIVATION:' + ident)
        matrix.append(dict(id=ident, status=decision['status'], activation=activation, owner=decision['owner'], risk=decision['risk'], action=decision['action']))
    configs = evidence.get('configuration', {})
    if set(configs) - CONFIG_FIELDS:
        errors.append('UNKNOWN_CONFIGURATION_FIELD')
    allowed = {d['id']: d for d in decisions['configuration']}
    if len(allowed) != len(decisions['configuration']):
        raise ValueError('DUPLICATE_CONFIG_DECISION')
    if set(allowed) - CONFIG_FIELDS:
        errors.append('UNKNOWN_CONFIGURATION_DECISION')
    for name in sorted(CONFIG_FIELDS):
        item = allowed.get(name)
        if name not in configs or item is None:
            errors.append('UNCLASSIFIED_CONFIG:' + name)
        elif item.get('observed') != configs[name] or not all(k in item for k in ['owner', 'reason', 'phase', 'verify', 'rollback', 'class']):
            errors.append('CONFIG_DRIFT:' + name)
        elif item['class'] not in ['EXPECTED_ENVIRONMENT_DIFFERENCE', 'APPROVED_TEMPORARY_DIFFERENCE', 'REMEDIATE_BEFORE_LAUNCH']:
            errors.append('INVALID_CONFIG_DECISION:' + name)
    if evidence.get('write_diagnostic', {}).get('classification') in [None, 'UNRESOLVED_WRITE', 'BUSINESS_DATA_WRITE', 'VENDOR_SCHEMA_MIGRATION_WRITE']:
        errors.append('UNRESOLVED_OR_UNEXPECTED_WRITE')
    models = evidence.get('schema', {}).get('models', {})
    if len(models) != 17 or any(m.get('data_readiness_status') != 'DATA_READINESS_CONFIRMED' for m in models.values()):
        errors.append('SCHEMA_GAP')
    if evidence.get('component_fingerprint_unchanged') is not True or evidence.get('marker_git_protections_unchanged') is not True:
        errors.append('TOCTOU_OR_STATE_DRIFT')
    return dict(result='PASS' if not errors else 'FAIL', errors=errors, components=matrix,
                fingerprint=hashlib.sha256(canonical(evidence).encode()).hexdigest())
def markdown(result):
    rows = ['# Vendor and configuration drift', '', 'Result: ' + result['result'], '', '| Component | Status | Activation | Owner | Action |', '| --- | --- | --- | --- | --- |']
    rows += ['| ' + ' | '.join(c[k] for k in ['id', 'status', 'activation', 'owner', 'action']) + ' |' for c in result['components']]
    rows += ['', 'Errors:'] + ['- ' + e for e in result['errors']]
    return '\n'.join(rows) + '\n'
if __name__ == '__main__':
    result = compare(load(sys.argv[1]), load(sys.argv[2]), load(sys.argv[3]))
    Path(sys.argv[4] + '.json').write_text(json.dumps(result, sort_keys=True, indent=2) + '\n')
    Path(sys.argv[4] + '.md').write_text(markdown(result))
    print('DRIFT_RESULT=' + result['result'])
    sys.exit(0 if result['result'] == 'PASS' else 1)
