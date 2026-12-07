"""Revision 2: exact schema predicate survives; no diagnostic even if requested."""
import base64
import json
from pathlib import Path
import tempfile
from types import SimpleNamespace
from unittest.mock import patch

base = Path(__file__).parent
ns = {'__name__': 'revision2_test'}
exec((base / 'inventory.py').read_text().split("if __name__ == '__main__':")[0] + '\n' + (base / 'transaction.py').read_text() + '\n' + (base / 'final-verification.py').read_text(), ns)
digest = 'e2515b44d580fcd159b33e009cafbeaec744b25d89add2be3130f48e2928728a'
proof = dict(target='/synthetic/php', evidence=dict(path_class='HOST_PHP', sha256=digest))
ns['resolve_executable'] = lambda path: proof
ns['recheck_executable'] = lambda identity: None
for predicate in ['SHORTINIT_FALSE', 'POST_SHORTINIT_PHASE_OBSERVED', 'UNEXPECTED_INCLUDED_PATH', 'INCLUDED_COMPONENT_FORBIDDEN', 'CORE_FILE_NOT_REGULAR', 'CORE_FILE_SYMLINK', 'CORE_HASH_MISMATCH', 'CORE_SET_MISSING', 'CORE_SET_EXTRA', 'TASK_OR_CONFIG_IDENTITY_MISMATCH', 'PASS']:
    passed = predicate == 'PASS'
    schema = dict(result='PASS' if passed else 'PARTIAL', reason='PASS' if passed else 'ISOLATION_' + predicate,
                  isolation=dict(pass_=passed, predicate=predicate), attestor_isolation_match=passed,
                  sql=dict(read=0, mutating=0, unknown=0))
    schema['evidence_sha256'] = ns['sha'](ns['canonical'](schema).encode())
    calls = []
    def run(args, **kwargs):
        calls.append(args)
        if '-l' in args:
            return SimpleNamespace(returncode=0, stdout=b'', stderr=b'')
        assert any('schema-cli.php' in arg for arg in args)
        return SimpleNamespace(returncode=0 if passed else 1, stdout=('RS_DATA_SCHEMA=' + json.dumps(schema)).encode(), stderr=b'')
    with tempfile.TemporaryDirectory() as private, patch('subprocess.run', side_effect=run), patch('shutil.which', side_effect=AssertionError('WPCLI_DISCOVERY_FORBIDDEN')):
        report = dict(diagnostic_count=0, attestor_count=0)
        ns['final_verification'](dict(mode='RUNTIME', revision=2, files={'schema-cli.php': base64.b64encode(b'<?php').decode()}), private, '/synthetic/php', report, dict(diagnostic_allowed=True))
        assert report['diagnostic_count'] == 0 and report['attestor_count'] == 1
        assert report['reason'] == ('COLLECTOR_PASS_PARITY_OPEN' if passed else 'ISOLATION_' + predicate)
        assert report['schema']['isolation']['predicate'] == predicate
        assert report['write_diagnostic']['classification'] == 'UNRESOLVED_WRITE'
        assert len([call for call in calls if '-l' not in call]) == 1
print('PASS: REVISION2_SINGLE_COLLECTOR_EXACT_PREDICATE_NO_DIAGNOSTIC')
