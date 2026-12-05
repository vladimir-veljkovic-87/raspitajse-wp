"""No WordPress: final-process control branches with synthetic sanitized evidence."""
import base64
import json
from pathlib import Path
import tempfile
from types import SimpleNamespace
from unittest.mock import patch

base = Path(__file__).parent
ns = {'__name__': 'parity_final_test'}
exec((base / 'inventory.py').read_text().split("if __name__ == '__main__':")[0] + '\n' + (base / 'transaction.py').read_text() + '\n' + (base / 'final-verification.py').read_text(), ns)
for case in ['PASS', 'WP_SYMLINK', 'STATIC_REFUSAL', 'DIAGNOSTIC_FAIL', 'SCHEMA_FAIL', 'BAD_HASH', 'BAD_OUTPUT', 'SQL_WRITE', 'ISOLATION', 'TRANSPORT']:
    schema = dict(result='PASS', attestor_isolation_match=case != 'ISOLATION', sql=dict(read=4, mutating=int(case == 'SQL_WRITE'), unknown=0), parity_sql=dict(read=9, mutating=0, unknown=0), http=int(case == 'TRANSPORT'), mail=0, scheduler=0, payment=0)
    if case == 'SCHEMA_FAIL':
        schema['result'] = 'PARTIAL'
    schema['evidence_sha256'] = ns['sha'](ns['canonical'](schema).encode()) if case != 'BAD_HASH' else 'wrong'
    calls = []
    def run(args, **kwargs):
        calls.append(args)
        if '-l' in args:
            return SimpleNamespace(returncode=0, stdout=b'', stderr=b'')
        if any('diagnostic-launcher.php' in a for a in args):
            if case == 'DIAGNOSTIC_FAIL':
                return SimpleNamespace(returncode=1, stdout=b'', stderr=b'synthetic failure')
            return SimpleNamespace(returncode=91, stdout=b'PARITY_DIAGNOSTIC={"classification":"BOOTSTRAP_METADATA_WRITE","mutating":1}\n', stderr=b'')
        return SimpleNamespace(returncode=0, stdout=('untrusted' if case == 'BAD_OUTPUT' else 'RS_DATA_SCHEMA=' + json.dumps(schema)).encode(), stderr=b'')
    with tempfile.TemporaryDirectory() as private:
        report = dict(diagnostic_count=0, attestor_count=0)
        payload = dict(files={'schema-cli.php': base64.b64encode(b'<?php').decode()})
        error = None
        with patch('subprocess.run', side_effect=run), patch('shutil.which', return_value='/synthetic/wp'):
            ns['regular'] = lambda path: case != 'WP_SYMLINK'
            try:
                ns['final_verification'](payload, private, 'php', report, dict(diagnostic_allowed=case != 'STATIC_REFUSAL'))
            except ns['Boundary'] as e:
                error = str(e)
        assert report['attestor_count'] == 1
        if case in ['PASS', 'WP_SYMLINK', 'STATIC_REFUSAL', 'DIAGNOSTIC_FAIL', 'SCHEMA_FAIL']:
            assert error is None, error
        else:
            assert error is not None, case
        if case == 'WP_SYMLINK':
            assert report['diagnostic_count'] == 0
            assert report['write_diagnostic']['reason'] == 'WPCLI_ENTRYPOINT_NOT_REGULAR'
        if case == 'SCHEMA_FAIL':
            assert report['write_diagnostic']['classification'] == 'BOOTSTRAP_METADATA_WRITE'
        if case == 'DIAGNOSTIC_FAIL':
            assert report['schema']['result'] == 'PASS'
print('PASS: FINAL_DIAGNOSTIC_SCHEMA_INDEPENDENCE_AND_FAILURE_GATES')
