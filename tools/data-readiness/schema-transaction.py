#!/usr/bin/env python3
"""Single foreground staging transaction; self-test never opens SSH or a database."""
import base64
import fcntl
import hashlib
import json
import os
import re
import shutil
import stat
import subprocess
import sys
import tempfile

ROOT = '/home/u601262303/domains/raspitajse.com/public_html/public_html_stage'
REPO = '/home/u601262303/repo/raspitajse-wp'
MARKER = '/home/u601262303/deploy-state/raspitajse-staging.commit'
BASE = '8bba193a0c81813dc9d4c022f0fbe2b05f9640da'
PROTECTION = {
 'wp-content/mu-plugins/elementor-safe-mode.php': 'cd9d7895d440e7105c476080d0c671ba52016f35bc5ec953dd8781f03029eaa9',
 'wp-content/mu-plugins/hostinger-auto-updates.php': '675bbe629bf844ca4d27e3793406a12cf95802c1f36e150fd87dff5cf83b9b8b',
 'wp-content/mu-plugins/raspitajse-candidate-desired-positions.php': '65a225ce0fee2b5e72f1e35fb339fba847f9b022059445591db939b8c5f8b493',
 'wp-content/mu-plugins/raspitajse-staging-action-scheduler-drop-guard.php': 'd2aa95755a299df70fc7d3c95af50bb252551be83c8ec440a7b70b49292e23a7',
 'wp-content/mu-plugins/raspitajse-staging-cron-recovery-guard.php': '521b79ebb60ef4dc2b5f33a41e6b3c654fd80d5aa91c787536ffd51b8d7fa6ec',
 'wp-content/mu-plugins/raspitajse-staging-mail-safety.php': 'cf1acae6dbbeb69adb5d3bb3a06bb14d7f45631d543d8d1df49f36088290d5c0',
 'wp-content/object-cache.php': '0888d468ece84dda092719550658a2e870f440def2e57fbbedd681cb06abe9f1',
 'wp-content/plugins/litespeed-cache/src/object-cache.cls.php': '7a4afa6233aa84514b9354afe6a1057585f8a89e0b0c626834908917aa7c0376',
 'wp-content/plugins/litespeed-cache/src/object-cache-wp.cls.php': 'e30e1fceaee05f06ba085fe65a1c32c6324448c621a3bbe892434bfbfc7b25bd',
 'wp-content/plugins/litespeed-cache/src/object.lib.php': '5073b49631e0c7e00b0bb614b3e20f4245ed7c9c805bfcd81ebf5f2fd755331f',
}

class Stop(Exception):
    pass

def safe(value):
    if isinstance(value, (bool, int)):
        return True
    if isinstance(value, str):
        return bool(re.fullmatch(r'[A-Za-z0-9_.:+-]+', value)) and not re.search(r'(?:\d{1,3}\.){3}\d{1,3}|^(?:pi_|cus_|sk_live_|pk_live_)', value)
    if isinstance(value, list):
        return all(safe(v) for v in value)
    if isinstance(value, dict):
        return all(isinstance(k, str) and re.fullmatch(r'[A-Za-z0-9_]+', k) and safe(v) for k, v in value.items())
    return False

def canonical(value):
    return json.dumps(value, sort_keys=True, separators=(',', ':'), ensure_ascii=False)

def digest(value):
    return hashlib.sha256(value).hexdigest()

def parse(out, err):
    lines = out.decode('utf-8').strip().splitlines()
    if err.strip() or len(lines) != 1 or not lines[0].startswith('RS_DATA_SCHEMA='):
        raise Stop('EVIDENCE_SANITIZATION_FAILED')
    try:
        result = json.loads(lines[0][15:])
        expected = result.pop('evidence_sha256')
        # PHP encodes empty associative arrays as []; preserve parsed representation.
        if not safe(result) or digest(canonical(result).encode()) != expected:
            raise ValueError()
        result['evidence_sha256'] = expected
        return result
    except (ValueError, KeyError, TypeError):
        raise Stop('EVIDENCE_SANITIZATION_FAILED')

def execute(ops):
    held = []
    reason = 'SERVER_PREFLIGHT_MISMATCH'
    try:
        for name in ['CRON', 'RUNTIME']:
            ops['lock'](name)
            held.append(name)
        ops['preflight']()
        ops['prepare']()
        reason = ops['attest']()
    except Stop as error:
        reason = str(error)
    except Exception:
        reason = 'SERVER_PREFLIGHT_MISMATCH'
    finally:
        try:
            ops['postcheck']()
        except Exception:
            reason = 'SERVER_PREFLIGHT_MISMATCH'
        try:
            ops['cleanup']()
        except Exception:
            reason = 'SERVER_PREFLIGHT_MISMATCH'
        finally:
            for name in reversed(held):
                try:
                    ops['unlock'](name)
                except Exception:
                    reason = 'SERVER_PREFLIGHT_MISMATCH'
    return reason

def run(payload):
    state = {'fds': {}, 'private': None, 'marker': None, 'git': None, 'before': None}
    report = {'ssh_count': 1, 'attestor_count': 0, 'deploy': 0, 'production_access': 0,
              'blocked_mu_write_classification': 'UNRESOLVED_WRITE_ATTEMPT'}
    def regular(path):
        return os.path.isfile(path) and not os.path.islink(path) and stat.S_ISREG(os.lstat(path).st_mode)
    def git(*args):
        return subprocess.check_output(['git', '-C', REPO, *args], stderr=subprocess.DEVNULL, text=True).strip()
    def lock(name):
        path = '/tmp/raspitajse-staging-' + ('owned-cron-runner' if name == 'CRON' else 'runtime') + '.lock'
        if not regular(path):
            raise Stop('SERVER_PREFLIGHT_MISMATCH')
        fd = os.open(path, os.O_RDWR | os.O_NOFOLLOW)
        if not stat.S_ISREG(os.fstat(fd).st_mode) or os.fstat(fd).st_ino != os.stat(path, follow_symlinks=False).st_ino:
            os.close(fd)
            raise Stop('SERVER_PREFLIGHT_MISMATCH')
        try:
            fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
        except BlockingIOError:
            os.close(fd)
            raise Stop('STAGING_LOCK_BUSY')
        state['fds'][name] = fd
        report.setdefault('lock_order', []).append(name)
    def unlock(name):
        fd = state['fds'].pop(name)
        fcntl.flock(fd, fcntl.LOCK_UN)
        os.close(fd)
        report.setdefault('release_order', []).append(name)
    def fingerprint():
        actual = {}
        for path in sorted(set(PROTECTION) | set(payload['deployed']) | set(payload['core'])):
            target = ROOT + '/' + path
            if not regular(target) or os.path.realpath(target) != target:
                raise Stop('SERVER_PREFLIGHT_MISMATCH')
            data = open(target, 'rb').read()
            if path in PROTECTION and digest(data) != PROTECTION[path]:
                raise Stop('SERVER_PREFLIGHT_MISMATCH')
            normalized = digest(data.replace(b'\r\n', b'\n'))
            if path in payload['deployed'] and normalized != payload['deployed'][path]:
                raise Stop('SERVER_PREFLIGHT_MISMATCH')
            if path in payload['core'] and normalized != payload['core'][path]:
                raise Stop('SERVER_PREFLIGHT_MISMATCH')
            actual[path.replace('/', '__').replace('.', '_').replace('-', '_')] = digest(data)
        return actual
    def preflight():
        if os.path.realpath(ROOT) != ROOT or not regular(MARKER):
            raise Stop('SERVER_PREFLIGHT_MISMATCH')
        state['marker'] = open(MARKER, 'rb').read()
        if state['marker'].decode().strip() != BASE:
            raise Stop('STAGING_MARKER_CHANGED')
        state['git'] = git('rev-parse', 'HEAD')
        if state['git'] != BASE or git('status', '--porcelain'):
            raise Stop('SERVER_PREFLIGHT_MISMATCH')
        names = subprocess.check_output(['ps', '-u', str(os.getuid()), '-o', 'comm='], text=True).splitlines()
        if any(n.strip() in ['git', 'rsync', 'wp', 'php', 'php8.2', 'php8.3', 'deploy-staging', 'wp-cron'] for n in names):
            raise Stop('SERVER_PREFLIGHT_MISMATCH')
        mu = ROOT + '/wp-content/mu-plugins'
        if sorted(n for n in os.listdir(mu) if n.endswith('.php')) != sorted(os.path.basename(n) for n in PROTECTION if '/mu-plugins/' in n):
            raise Stop('SERVER_PREFLIGHT_MISMATCH')
        if any(os.path.lexists(ROOT + '/' + n) for n in ['.maintenance', 'wp-content/db.php', 'wp-content/sunrise.php', 'wp-content/advanced-cache.php']):
            raise Stop('SERVER_PREFLIGHT_MISMATCH')
        state['before'] = fingerprint()
        report['file_sha256'] = state['before']
        report['file_fingerprint_before'] = digest(canonical(state['before']).encode())
        report['accepted_runtime_evidence'] = '6abc8138afc9075989390c5450c199927e18bddc'
        report['environment_identity'] = 'staging'
        report['wp_identity'] = '7.1.5'
        report['db_identity'] = 61833
        report['marker_before'] = BASE
        report['server_head_before'] = state['git']
    def prepare():
        private = tempfile.mkdtemp(prefix='raspitajse-task-2.71.5.4-', dir='/tmp')
        state['private'] = private
        os.chmod(private, 0o700)
        for name, encoded in payload['files'].items():
            if not re.fullmatch(r'[a-z-]+\.(php|json)', name):
                raise Stop('SERVER_PREFLIGHT_MISMATCH')
            fd = os.open(private + '/' + name, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
            with os.fdopen(fd, 'wb') as stream:
                stream.write(base64.b64decode(encoded))
        with open(private + '/deployed.json', 'x') as stream:
            json.dump(payload['deployed'], stream)
    def attest():
        private = state['private']
        php = shutil.which('php')
        if not php:
            raise Stop('SERVER_PREFLIGHT_MISMATCH')
        for name in payload['files']:
            if name.endswith('.php'):
                p = subprocess.run([php, '-l', private + '/' + name], stdout=subprocess.PIPE, stderr=subprocess.PIPE)
                if p.returncode:
                    raise Stop('SERVER_PREFLIGHT_MISMATCH')
        state['php'] = php
        report['attestor_count'] += 1
        # MySQL connection only; PHP HTTP/SMTP/process transports are disabled in this task process.
        disabled = 'mail,fsockopen,pfsockopen,stream_socket_client,curl_init,curl_exec,curl_multi_exec,socket_create,socket_connect,exec,shell_exec,system,passthru,popen,proc_open,pcntl_exec'
        args = [php, '-d', 'display_errors=0', '-d', 'log_errors=0', '-d', 'allow_url_fopen=0', '-d', 'disable_functions=' + disabled,
                private + '/schema-cli.php', 'staging', private + '/manifest.json', private + '/deployed.json']
        result = subprocess.run(args, stdout=subprocess.PIPE, stderr=subprocess.PIPE, cwd=REPO)
        report['attestor_exit'] = result.returncode
        report['attestor_stdout_sha256'] = digest(result.stdout)
        report['attestor_stderr_sha256'] = digest(result.stderr)
        report['schema_evidence'] = parse(result.stdout, result.stderr)
        e = report['schema_evidence']
        if e.get('sql', {}).get('mutating', 0) or e.get('sql', {}).get('unknown', 0):
            return 'READ_ONLY_ATTESTOR_MUTATION_ATTEMPT'
        if result.returncode and e['result'] == 'PASS':
            return 'EVIDENCE_SANITIZATION_FAILED'
        return e['reason']
    def postcheck():
        report['marker_unchanged'] = state['marker'] is not None and regular(MARKER) and open(MARKER, 'rb').read() == state['marker']
        report['git_unchanged'] = state['git'] is not None and git('rev-parse', 'HEAD') == state['git'] and not git('status', '--porcelain')
        if state['before'] is not None:
            after = fingerprint()
            report['file_fingerprint_after'] = digest(canonical(after).encode())
            report['files_unchanged'] = after == state['before']
            if not all(report[n] for n in ['marker_unchanged', 'git_unchanged', 'files_unchanged']):
                raise Stop('SERVER_PREFLIGHT_MISMATCH')
    def cleanup():
        private = state['private']
        if private:
            if os.path.dirname(private) != '/tmp' or not os.path.basename(private).startswith('raspitajse-task-2.71.5.4-') or os.path.islink(private):
                raise Stop('SERVER_PREFLIGHT_MISMATCH')
            shutil.rmtree(private)
        report['task_private_removed'] = private is None or not os.path.lexists(private)
        if not report['task_private_removed']:
            raise Stop('SERVER_PREFLIGHT_MISMATCH')
    report['reason'] = execute(dict(lock=lock, unlock=unlock, preflight=preflight, prepare=prepare, attest=attest, postcheck=postcheck, cleanup=cleanup))
    report['locks_released'] = not state['fds']
    if not safe(report):
        report = {'reason': 'EVIDENCE_SANITIZATION_FAILED', 'task_private_removed': report.get('task_private_removed', False), 'locks_released': not state['fds']}
    report['evidence_sha256'] = digest(canonical(report).encode())
    print('RS54_FINAL=' + canonical(report))

def self_test():
    with tempfile.TemporaryDirectory(prefix='rs27154-lock-test-') as private:
        path = private + '/lock'
        with open(path, 'x') as first, open(path, 'r') as second:
            fcntl.flock(first, fcntl.LOCK_EX | fcntl.LOCK_NB)
            try:
                fcntl.flock(second, fcntl.LOCK_EX | fcntl.LOCK_NB)
                raise AssertionError('busy lock accepted')
            except BlockingIOError:
                pass
            fcntl.flock(first, fcntl.LOCK_UN)
            fcntl.flock(second, fcntl.LOCK_EX | fcntl.LOCK_NB)
            fcntl.flock(second, fcntl.LOCK_UN)
    assert not os.path.exists(private)
    for broken in [None, 'LOCK_CRON', 'LOCK_RUNTIME', 'preflight', 'prepare', 'attest', 'postcheck', 'cleanup', 'UNLOCK_RUNTIME']:
        trace = []
        def event(name):
            trace.append(name)
            if name == broken:
                raise Stop('INJECTED')
            return 'PASS'
        ops = {name: (lambda n=name: event(n)) for name in ['preflight', 'prepare', 'attest', 'postcheck', 'cleanup']}
        ops['lock'] = lambda name: event('LOCK_' + name)
        ops['unlock'] = lambda name: event('UNLOCK_' + name)
        reason = execute(ops)
        released = [n for n in trace if n.startswith('UNLOCK_')]
        expected = [] if broken == 'LOCK_CRON' else (['UNLOCK_CRON'] if broken == 'LOCK_RUNTIME' else ['UNLOCK_RUNTIME', 'UNLOCK_CRON'])
        assert released == expected
        assert 'cleanup' in trace
        if released:
            assert trace.index('cleanup') < trace.index(released[0])
        assert (reason == 'PASS') == (broken is None)
    e = {'result': 'PASS'}
    e['evidence_sha256'] = digest(canonical(e).encode())
    line = ('RS_DATA_SCHEMA=' + canonical(e) + '\n').encode()
    assert parse(line, b'')['result'] == 'PASS'
    for out, err in [(b'', b''), (line + line, b''), (line, b'error'), (line.replace(b'PASS', b'FAIL'), b'')]:
        try:
            parse(out, err)
            raise AssertionError('invalid evidence accepted')
        except Stop:
            pass
    print('PASS: SINGLE_TRANSACTION_CLEANUP_AND_EVIDENCE_BRANCHES')

if __name__ == '__main__' and sys.argv[1:] == ['--self-test']:
    self_test()
