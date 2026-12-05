"""Every revision-1 predicate survives sanitization and final cleanup evidence."""
import contextlib
import io
import json
import os
from pathlib import Path
import stat
import tempfile
from types import SimpleNamespace
from unittest.mock import patch
from resolver import resolve_executable, recheck_executable, select_php, ResolverError

base = Path(__file__).parent
ns = {'__name__': 'resolver_evidence_test'}
exec((base / 'inventory.py').read_text().split("if __name__ == '__main__':")[0] + '\n' + (base / 'transaction.py').read_text(), ns)
locks = ['/tmp/raspitajse-staging-owned-cron-runner.lock', '/tmp/raspitajse-staging-runtime.lock']
assert all(not os.path.lexists(p) for p in locks)
with tempfile.TemporaryDirectory(prefix='parity-parent-test-', dir='/root') as directory:
    root = Path(directory)
    (root / 'wp-content/mu-plugins').mkdir(parents=True)
    protected = root / 'wp-content/mu-plugins/protection.php'
    protected.write_text('<?php')
    (root / 'marker').write_text(ns['BASE'])
    parent = root / 'bin'
    parent.mkdir()
    target = parent / 'php'
    target.write_text('#!/bin/sh\nexit 99\n')
    target.chmod(0o755)
    prefixes = {'TEST_SYSTEM': directory + '/'}
    ns.update(ROOT=str(root), REPO=str(root), MARKER=str(root / 'marker'))
    ns['inventory'] = lambda root: dict(components=[], fingerprint='a' * 64)
    def output(args, **kwargs):
        if args[0] == 'ps': return 'python3\n'
        return ns['BASE'] if args[-2:] == ['rev-parse', 'HEAD'] else ''
    original_lstat = os.lstat
    proof = resolve_executable(str(target), prefixes)
    assert proof['evidence']['owner_class'] == 'ROOT'
    recheck_executable(proof, prefixes)
    cases = ['PARENT_NOT_DIRECTORY', 'PARENT_OWNER_NOT_ALLOWED', 'PARENT_GROUP_WRITABLE', 'PARENT_WORLD_WRITABLE',
             'PATH_UNAVAILABLE', 'TARGET_UNSAFE', 'OUTSIDE_ALLOWLIST', 'LINK_LOOP', 'IDENTITY_CHANGED', 'STICKY_WRITABLE', 'CURRENT_ACCOUNT_UNTRUSTED']
    for case in cases:
        parent.chmod(0o755)
        target.chmod(0o755)
        candidate = str(target)
        allowed = prefixes
        expected = {'STICKY_WRITABLE': 'PARENT_GROUP_WRITABLE', 'CURRENT_ACCOUNT_UNTRUSTED': 'PARENT_OWNER_NOT_ALLOWED'}.get(case, case)
        if case == 'PARENT_NOT_DIRECTORY': candidate += '/child'
        if case == 'PARENT_GROUP_WRITABLE': parent.chmod(0o775)
        if case == 'PARENT_WORLD_WRITABLE': parent.chmod(0o757)
        if case == 'STICKY_WRITABLE': parent.chmod(0o1777)
        if case == 'PATH_UNAVAILABLE': candidate = str(parent / 'absent')
        if case == 'TARGET_UNSAFE': target.chmod(0o777)
        if case == 'OUTSIDE_ALLOWLIST': allowed = {'UNRELATED': directory + '/other/'}
        if case == 'LINK_LOOP':
            loop = parent / 'loop'
            loop.symlink_to('loop')
            candidate = str(loop)
        def lstat(path, *args, **kwargs):
            st = original_lstat(path, *args, **kwargs)
            if str(path) == str(parent) and case in ['PARENT_OWNER_NOT_ALLOWED', 'CURRENT_ACCOUNT_UNTRUSTED']:
                return SimpleNamespace(**{name: (65432 if name == 'st_uid' else getattr(st, name)) for name in dir(st) if name.startswith('st_')})
            return st
        def select_for_test(candidates, report):
            if case == 'IDENTITY_CHANGED':
                identity = resolve_executable(candidate, allowed)
                target.write_text('modified without execution')
                try: recheck_executable(identity, allowed)
                except ResolverError as error:
                    report['php_candidates'] = [dict(error.evidence, candidate_index=1)]
                    return None
                raise AssertionError('TOCTOU_NOT_REJECTED')
            return select_php([candidate], report, allowed)
        ns['select_php'] = select_for_test
        stream = io.StringIO()
        with patch('os.lstat', side_effect=lstat), patch('os.getuid', return_value=65432 if case == 'CURRENT_ACCOUNT_UNTRUSTED' else 0), patch('subprocess.check_output', side_effect=output), patch('subprocess.run', side_effect=AssertionError('REJECTED_TARGET_EXECUTED')), contextlib.redirect_stdout(stream):
            ns['run_transaction'](dict(mode='RUNTIME', protections={'wp-content/mu-plugins/protection.php': ns['sha'](b'<?php')}))
        evidence = json.loads(stream.getvalue().split('=', 1)[1])['evidence']
        assert evidence['reason'] == 'PHP_EXECUTABLE_TRUST_UNRESOLVED', evidence
        rejected = evidence['php_candidates'][0]
        assert rejected['predicate'] == expected, (case, rejected)
        assert evidence['locks_released'] and evidence['task_private_removed']
        assert evidence['release_order'] == ['RUNTIME', 'CRON']
        assert directory not in json.dumps(evidence) and '65432' not in json.dumps(evidence)
        if case == 'CURRENT_ACCOUNT_UNTRUSTED': assert rejected['owner_class'] == 'CURRENT_ACCOUNT'
        if case == 'STICKY_WRITABLE': assert rejected['sticky'] is True
        for path in locks: os.unlink(path)
    parent.chmod(0o755)
    target.chmod(0o755)
    result = {}
    selected = select_php([str(parent / 'missing'), str(target)], result, prefixes)
    assert selected and result['php_selected_candidate'] == 2
    assert result['php_candidates'][0]['predicate'] == 'PATH_UNAVAILABLE'
    assert result['php_candidates'][1]['predicate'] == 'PASS'
    ns['select_php'] = lambda candidates, report: select_php([str(parent / 'missing'), str(target)], report, prefixes)
    ns['recheck_executable'] = lambda identity: recheck_executable(identity, prefixes)
    ns['final_verification'] = lambda payload, private, php, report, decision: report.update(reason='SYNTHETIC_FINAL_VERIFIED')
    invoked = []
    def invocation(args, **kwargs):
        invoked.append(args[0])
        assert args[0] == str(target), 'NONSELECTED_TARGET_EXECUTED'
        return SimpleNamespace(returncode=0, stdout=b'{"php_version":"8.2.36"}', stderr=b'')
    stream = io.StringIO()
    with patch('subprocess.check_output', side_effect=output), patch('subprocess.run', side_effect=invocation), patch('shutil.which', return_value=None), contextlib.redirect_stdout(stream):
        ns['run_transaction'](dict(mode='RUNTIME', protections={'wp-content/mu-plugins/protection.php': ns['sha'](b'<?php')}))
    evidence = json.loads(stream.getvalue().split('=', 1)[1])['evidence']
    assert evidence['reason'] == 'SYNTHETIC_FINAL_VERIFIED' and evidence['php_selected_candidate'] == 2, evidence
    assert invoked == [str(target)] and evidence['locks_released'] and evidence['task_private_removed']
    for path in locks: os.unlink(path)
    result = {}
    assert select_php([str(parent / str(i)) for i in range(4)], result, prefixes) is None
    assert len(result['php_candidates']) == 3
print('PASS: ALL_STRUCTURED_PARENT_PREDICATES_FINAL_EVIDENCE_AND_SAFE_SECOND_CANDIDATE')
