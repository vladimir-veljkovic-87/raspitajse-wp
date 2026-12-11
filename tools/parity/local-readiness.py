"""Offline source identity check. This entry point cannot launch a runtime."""
import hashlib
import json
from pathlib import Path
import re
import sys

SOURCE_PATHS = (
    'wp-includes/class-wpdb.php',
    'tools/parity/diagnostic-guard.php',
    'tools/parity/diagnostic-launcher.php',
    'tools/parity/resolver.py',
    'tools/parity/package.py',
    'tools/parity/transaction.py',
    'tools/parity/pre-driver-boundary.php',
    'tools/parity/pre-driver-test-child.php',
    'tools/parity/test-pre-driver.py',
    'tools/parity/audit-wpdb-driver.php',
    'docs/parity/wpdb-driver-calls.json',
    'tools/parity/local-readiness.py',
    'tools/parity/test-local-readiness.py',
    'tools/parity/run-local-readiness-offline.sh',
)
BASELINE = '41e4d0c0f63f579c2e09819c9f0e5f0dd5ef02c9'
BLOCKERS = [
    'RUNTIME_PROHIBITED_BY_CURRENT_USER_SCOPE',
    'COMPLETE_HOST_MU_SOURCE_REVIEW_MISSING',
    'PRE_DRIVER_RUNTIME_INTEGRATION_NOT_ESTABLISHED',
    'PROCESS_NETWORK_FILESYSTEM_ISOLATION_NOT_ESTABLISHED',
    'STAGING_RUNTIME_PROTECTIONS_NOT_REVALIDATED',
]


def no_duplicates(pairs):
    result = {}
    for key, value in pairs:
        if key in result:
            raise ValueError('DUPLICATE_EVIDENCE')
        result[key] = value
    return result


def inspect_sources(root, evidence):
    """Validate only fixed public source paths, never config or a supplied path."""
    valid = (
        evidence.get('task') == '2.71.6.3'
        and evidence.get('baseline') == BASELINE
        and evidence.get('hash_scope') == 'LF_NORMALIZED_LOCAL_REVIEWED_SOURCE'
        and isinstance(evidence.get('sources'), dict)
        and set(evidence['sources']) == set(SOURCE_PATHS)
    )
    if not valid:
        raise ValueError('SOURCE_EVIDENCE_INVALID')
    for relative in SOURCE_PATHS:
        expected = evidence['sources'][relative]
        if not isinstance(expected, str) or not re.fullmatch('[0-9a-f]{64}', expected):
            raise ValueError('SOURCE_EVIDENCE_INVALID')
        path = root
        for part in Path(relative).parts:
            path = path / part
            if path.is_symlink():
                raise ValueError('SOURCE_TYPE_INVALID')
        if not path.is_file() or path.stat().st_size > 2_000_000:
            raise ValueError('SOURCE_TYPE_INVALID')
        actual = hashlib.sha256(path.read_bytes().replace(b'\r\n', b'\n')).hexdigest()
        if actual != expected:
            raise ValueError('SOURCE_IDENTITY_CHANGED')
    return {
        'local_source_identity': 'PASS',
        'source_count': len(SOURCE_PATHS),
        'boundary_scope': 'PINNED_OFFLINE_COPY_FAKE_DRIVER_ONLY',
        'runtime': 'BLOCKED',
        'blockers': list(BLOCKERS),
        'runtime_execution': 'NOT_PERFORMED',
        'runtime_counters': 'NOT_MEASURED',
    }


def main():
    root = Path(__file__).resolve().parents[2]
    evidence = root / 'docs/parity/source-boundary-2.71.6.3.json'
    try:
        data = json.loads(evidence.read_text(), object_pairs_hook=no_duplicates)
        if not isinstance(data, dict):
            raise ValueError('SOURCE_EVIDENCE_INVALID')
        result = inspect_sources(root, data)
    except (OSError, ValueError, TypeError, AttributeError):
        # Never emit exception content, caller paths or evidence values.
        result = {'local_source_identity': 'FAIL', 'runtime': 'BLOCKED',
                  'reason': 'SOURCE_PREFLIGHT_REJECTED',
                  'runtime_execution': 'NOT_PERFORMED',
                  'runtime_counters': 'NOT_MEASURED'}
    print(json.dumps(result, sort_keys=True))
    return 1


if __name__ == '__main__':
    sys.exit(main())
