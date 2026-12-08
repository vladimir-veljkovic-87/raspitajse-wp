"""No SSH: fake runtime paths plus real local lock handles and cleanup."""
import contextlib
import fcntl
import io
import json
import os
from pathlib import Path
import tempfile
import unittest.mock as mock

base = Path(__file__).parent
ns = {'__name__': 'parity_test'}
exec(compile((base / 'inventory.py').read_text().split("if __name__ == '__main__':")[0] + '\n' + (base / 'transaction.py').read_text(), 'parity-tested-controller', 'exec'), ns)
locks = ['/tmp/raspitajse-staging-owned-cron-runner.lock', '/tmp/raspitajse-staging-runtime.lock']
assert all(not os.path.lexists(p) for p in locks)
for p in locks:
    Path(p).touch(mode=0o600)
try:
    with tempfile.TemporaryDirectory(prefix='parity-controller-') as directory:
        root = Path(directory)
        (root / 'wp-content/mu-plugins').mkdir(parents=True)
        (root / 'wp-content/mu-plugins/raspitajse-staging-mail-safety.php').write_text('<?php')
        (root / 'marker').write_text(ns['BASE'])
        ns.update(ROOT=str(root), REPO=str(root), MARKER=str(root / 'marker'))
        payload = dict(mode='INVENTORY', protections={'wp-content/mu-plugins/raspitajse-staging-mail-safety.php': ns['sha'](b'<?php')}, scanner=(base / 'source-scan.php').read_text())
        for broken in [None, 'MISSING_LOCK', 'UNSAFE_LOCK', 'MARKER', 'GIT', 'PROCESS', 'INVENTORY', 'TOCTOU', 'LOCK', 'DISCOVERY_STATE', 'DISCOVERY_COMPONENT']:
            payload.pop('expected_state', None)
            payload.pop('expected_component_fingerprint', None)
            if broken == 'DISCOVERY_STATE':
                payload['expected_state'] = {}
            if broken == 'DISCOVERY_COMPONENT':
                payload['expected_component_fingerprint'] = '0' * 64
            if broken in ['MISSING_LOCK', 'UNSAFE_LOCK']:
                os.unlink(locks[1])
            if broken == 'UNSAFE_LOCK':
                os.symlink(root / 'marker', locks[1])
            def output(args, **kwargs):
                if args[0] == 'ps':
                    return 'php\n' if broken == 'PROCESS' else 'python3\n'
                return ('wrong' if broken == 'GIT' else ns['BASE']) if args[-2:] == ['rev-parse', 'HEAD'] else ''
            calls = [0]
            def inventory(root):
                calls[0] += 1
                if broken == 'INVENTORY':
                    raise ValueError('private diagnostic')
                return dict(format=1, components=[], fingerprint=('b' if broken == 'TOCTOU' and calls[0] > 1 else 'a') * 64)
            ns['inventory'] = inventory
            (root / 'marker').write_text('wrong' if broken == 'MARKER' else ns['BASE'])
            before = set(Path('/tmp').glob('raspitajse-task-2.71.6-*'))
            held = open(locks[0], 'r+') if broken == 'LOCK' else None
            if held:
                fcntl.flock(held, fcntl.LOCK_EX | fcntl.LOCK_NB)
            try:
                stream = io.StringIO()
                with mock.patch('subprocess.check_output', side_effect=output), contextlib.redirect_stdout(stream):
                    ns['run_transaction'](payload)
                result = json.loads(stream.getvalue().split('=', 1)[1])['evidence']
                assert result['locks_released'] and result['task_private_removed'], result
                if broken in ['DISCOVERY_STATE', 'DISCOVERY_COMPONENT']:
                    assert result['reason'] == broken + '_MATCH_FAILED', result
                    assert result['attestor_count'] == result['diagnostic_count'] == 0
                assert (result['reason'] == 'INVENTORY_CAPTURED') == (broken in [None, 'MISSING_LOCK']), result
                assert set(Path('/tmp').glob('raspitajse-task-2.71.6-*')) == before
                if broken not in ['LOCK', 'UNSAFE_LOCK']:
                    assert result['release_order'] == ['RUNTIME', 'CRON']
                if broken == 'UNSAFE_LOCK':
                    assert result['release_order'] == ['CRON']
                    assert os.path.islink(locks[1])
            finally:
                if held:
                    fcntl.flock(held, fcntl.LOCK_UN)
                    held.close()
                if broken == 'UNSAFE_LOCK':
                    os.unlink(locks[1])
                    Path(locks[1]).touch(mode=0o600)
finally:
    for p in locks:
        os.unlink(p)
print('PASS: INVENTORY_TRANSACTION_LOCK_PREFLIGHT_TOCTOU_CLEANUP')
