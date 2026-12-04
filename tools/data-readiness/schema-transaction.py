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
if 'classify' not in globals():
    import runpy
    from pathlib import Path
    _mu_module = runpy.run_path(str(Path(__file__).with_name('mu-classifier.py')))
    classify, MUBlocked = _mu_module['classify'], _mu_module['MUBlocked']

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

PREDICATES = ['staging_realpath_match', 'marker_regular', 'marker_match', 'server_head_match',
              'server_tree_clean', 'concurrent_process_absent', 'mu_inventory_match',
              'dropin_inventory_match', 'protection_fingerprint_match',
              'known_deployed_source_revalidated', 'unknown_component_absent', 'core_fingerprint_match']

def predicate(report, name, operation):
    try:
        passed = bool(operation())
    except Exception:
        report[name] = False
        report['failing_predicate'] = name.upper()
        raise Stop('PREFLIGHT_' + name.upper())
    report[name] = passed
    if not passed:
        report['failing_predicate'] = name.upper()
        raise Stop('PREFLIGHT_' + name.upper())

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

def attestation_reason(evidence, code, model_ids):
    if evidence.get('reason') == 'ATTESTOR_ISOLATION_BREACH':
        return 'ATTESTOR_ISOLATION_BREACH'
    if evidence.get('sql', {}).get('mutating', 0) or evidence.get('sql', {}).get('unknown', 0):
        return 'READ_ONLY_ATTESTOR_MUTATION_ATTEMPT'
    if any(evidence.get(name, 0) for name in ['http', 'mail', 'scheduler', 'payment']):
        return 'READ_ONLY_ATTESTOR_TRANSPORT_ATTEMPT'
    if evidence.get('result') != 'PASS':
        if evidence.get('reason') in ['DATA_SCHEMA_GAP_REMAINS', 'READ_ONLY_ATTESTOR_MUTATION_ATTEMPT', 'READ_ONLY_ATTESTOR_TRANSPORT_ATTEMPT', 'EVIDENCE_SANITIZATION_FAILED']:
            return evidence['reason']
        return 'EVIDENCE_SANITIZATION_FAILED'
    if code or evidence.get('reason') != 'PRODUCTION_DATA_READINESS_ATTESTED_PARITY_HANDOFF_RECORDED':
        return 'EVIDENCE_SANITIZATION_FAILED'
    if set(evidence.get('models', {})) != set(model_ids) or len(model_ids) != 17:
        return 'EVIDENCE_SANITIZATION_FAILED'
    if any(m.get('data_readiness_status') != 'DATA_READINESS_CONFIRMED' for m in evidence['models'].values()):
        return 'DATA_SCHEMA_GAP_REMAINS'
    if any(evidence.get(name) != 0 for name in ['http', 'mail', 'scheduler', 'payment']):
        return 'EVIDENCE_SANITIZATION_FAILED'
    if evidence.get('sql', {}).get('mutating') != 0 or evidence.get('sql', {}).get('unknown') != 0:
        return 'EVIDENCE_SANITIZATION_FAILED'
    if evidence.get('db_buckets_unchanged') is not True or evidence.get('db_bucket_fingerprint_before') != evidence.get('db_bucket_fingerprint_after'):
        return 'DATA_SCHEMA_GAP_REMAINS'
    if evidence.get('attestor_isolation_match') is not True or evidence.get('shortinit_active') is not True or evidence.get('included_component_count') != 0:
        return 'ATTESTOR_ISOLATION_BREACH'
    return 'PRODUCTION_DATA_READINESS_ATTESTED_MU_PARITY_HANDOFF_RECORDED'

def parse(out, err):
    try:
        lines = out.decode('utf-8').strip().splitlines()
        if err.strip() or len(lines) != 1 or not lines[0].startswith('RS_DATA_SCHEMA='):
            raise ValueError()
        result = json.loads(lines[0][15:])
        expected = result.pop('evidence_sha256')
        # PHP encodes empty associative arrays as []; preserve parsed representation.
        if not safe(result) or digest(canonical(result).encode()) != expected:
            raise ValueError()
        result['evidence_sha256'] = expected
        return result
    except (ValueError, KeyError, TypeError, AttributeError):
        raise Stop('EVIDENCE_SANITIZATION_FAILED')

def execute(ops):
    held = []
    reason = 'PREFLIGHT_CONTROLLER_START'
    phase = 'LOCKS_ACQUIRED'
    try:
        for name in ['CRON', 'RUNTIME']:
            ops['lock'](name)
            held.append(name)
        phase = 'CONTROLLER_PREFLIGHT'
        ops['preflight']()
        phase = 'TASK_PRIVATE_PREPARATION'
        ops['prepare']()
        phase = 'ATTESTOR_EXECUTION'
        reason = ops['attest']()
    except Stop as error:
        reason = str(error)
    except MUBlocked as error:
        reason = str(error)
    except Exception:
        reason = 'PREFLIGHT_' + phase
    finally:
        try:
            ops['postcheck']()
        except (Stop, MUBlocked) as error:
            reason = str(error)
        except Exception:
            reason = 'PREFLIGHT_POSTCHECK'
        try:
            ops['cleanup']()
        except Exception:
            reason = 'PREFLIGHT_TASK_PRIVATE_REMOVED'
        finally:
            for name in reversed(held):
                try:
                    ops['unlock'](name)
                except Exception:
                    reason = 'PREFLIGHT_LOCKS_RELEASED'
    return reason

def run(payload):
    state = {'fds': {}, 'private': None, 'marker': None, 'git': None, 'before': None}
    report = {'ssh_count': 1, 'attestor_count': 0, 'deploy': 0, 'production_access': 0,
              'attestor_started': False, 'locks_acquired': False,
              'mu_known_inventory_match': 'NOT_EVALUATED', 'mu_extra_count': 0,
              'mu_extra_classification': [], 'attestor_isolation_match': 'NOT_EVALUATED', 'mu_inventory_unchanged': 'NOT_EVALUATED',
              'blocked_mu_write_classification': 'UNRESOLVED_WRITE_ATTEMPT'}
    report.update({name: 'NOT_EVALUATED' for name in PREDICATES})
    def regular(path):
        return os.path.isfile(path) and not os.path.islink(path) and stat.S_ISREG(os.lstat(path).st_mode)
    def git(*args):
        return subprocess.check_output(['git', '-C', REPO, *args], stderr=subprocess.DEVNULL, text=True).strip()
    def lock(name):
        path = '/tmp/raspitajse-staging-' + ('owned-cron-runner' if name == 'CRON' else 'runtime') + '.lock'
        if not regular(path):
            raise Stop('PREFLIGHT_LOCK_REGULAR')
        fd = os.open(path, os.O_RDWR | os.O_NOFOLLOW)
        if not stat.S_ISREG(os.fstat(fd).st_mode) or os.fstat(fd).st_ino != os.stat(path, follow_symlinks=False).st_ino:
            os.close(fd)
            raise Stop('PREFLIGHT_LOCK_REGULAR')
        try:
            fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
        except BlockingIOError:
            os.close(fd)
            raise Stop('STAGING_LOCK_BUSY')
        state['fds'][name] = fd
        report.setdefault('lock_order', []).append(name)
        report['locks_acquired'] = len(state['fds']) == 2
    def unlock(name):
        fd = state['fds'].pop(name)
        fcntl.flock(fd, fcntl.LOCK_UN)
        os.close(fd)
        report.setdefault('release_order', []).append(name)
    def fingerprint(check=True):
        actual = {}
        for name, files, normalize in [('protection_fingerprint_match', PROTECTION, False),
                                       ('known_deployed_source_revalidated', payload['deployed'], True),
                                       ('core_fingerprint_match', payload['core'], True)]:
            def group():
                for path, expected in sorted(files.items()):
                    target = ROOT + '/' + path
                    ident = path.replace('/', '__').replace('.', '_').replace('-', '_')
                    if not regular(target) or os.path.realpath(target) != target:
                        report['failing_component_id'] = ident
                        report['component_regular'] = False
                        return False
                    data = open(target, 'rb').read()
                    observed = digest(data.replace(b'\r\n', b'\n') if normalize else data)
                    actual[ident] = digest(data)
                    if observed != expected:
                        report.update(failing_component_id=ident, component_regular=True,
                                      expected_sha256=expected, observed_sha256=observed)
                        return False
                return True
            predicate(report, name if check else 'post_' + name, group)
        return actual
    def preflight():
        predicate(report, 'staging_realpath_match', lambda: os.path.realpath(ROOT) == ROOT and not os.path.islink(ROOT))
        predicate(report, 'marker_regular', lambda: regular(MARKER))
        def marker_match():
            state['marker'] = open(MARKER, 'rb').read()
            return state['marker'].decode().strip() == BASE
        predicate(report, 'marker_match', marker_match)
        report['marker_before'] = BASE
        def head_match():
            state['git'] = git('rev-parse', 'HEAD')
            return state['git'] == BASE
        predicate(report, 'server_head_match', head_match)
        report['server_head_before'] = BASE
        predicate(report, 'server_tree_clean', lambda: not git('status', '--porcelain'))
        def process_absent():
            names = subprocess.check_output(['ps', '-u', str(os.getuid()), '-o', 'comm='], stderr=subprocess.DEVNULL, text=True).splitlines()
            return not any(re.fullmatch(r'git|rsync|wp|php[0-9.]*|deploy-staging|wp-cron', n.strip()) for n in names)
        predicate(report, 'concurrent_process_absent', process_absent)
        mu = ROOT + '/wp-content/mu-plugins'
        expected_mu = {os.path.basename(n) for n in PROTECTION if '/mu-plugins/' in n}
        observed_mu = set()
        def mu_inventory():
            observed_mu.update(os.listdir(mu))
            report['unknown_component_absent'] = not bool(observed_mu - expected_mu)
            return expected_mu <= observed_mu
        predicate(report, 'mu_known_inventory_match', mu_inventory)
        report['mu_inventory_match'] = observed_mu == expected_mu
        state['mu_names'] = sorted(observed_mu)
        state['mu_extras'] = sorted(observed_mu - expected_mu)
        report['mu_extra_count'] = len(state['mu_extras'])
        dropins = ['advanced-cache.php', 'db.php', 'db-error.php', 'install.php', 'maintenance.php', 'object-cache.php',
                   'php-error.php', 'fatal-error-handler.php', 'sunrise.php', 'blog-deleted.php', 'blog-inactive.php', 'blog-suspended.php']
        observed_dropins = {n for n in dropins if os.path.lexists(ROOT + '/wp-content/' + n)}
        predicate(report, 'unknown_dropin_absent', lambda: not (observed_dropins - {'object-cache.php'}))
        predicate(report, 'dropin_inventory_match', lambda: observed_dropins == {'object-cache.php'} and not os.path.lexists(ROOT + '/.maintenance'))
        state['before'] = fingerprint()
        report['file_sha256'] = state['before']
        report['file_fingerprint_before'] = digest(canonical(state['before']).encode())
        state['extra_before'] = scan_extras()
        report['mu_extra_classification'] = state['extra_before']
        report['accepted_runtime_evidence'] = '6abc8138afc9075989390c5450c199927e18bddc'
        report['environment_identity'] = 'staging'
        report['wp_identity'] = '7.1.5'
        report['db_identity'] = 61833
        report['marker_before'] = BASE
        report['server_head_before'] = state['git']
    def scan_extras():
        mu = ROOT + '/wp-content/mu-plugins'
        if sorted(os.listdir(mu)) != state['mu_names']:
            raise MUBlocked('UNKNOWN_MU_INVENTORY_CHANGED')
        ref = os.stat(mu + '/raspitajse-staging-mail-safety.php', follow_symlinks=False)
        reference = (ref.st_uid, ref.st_gid, stat.S_IMODE(ref.st_mode))
        result = []
        for name in state['mu_extras']:
            relative = 'wp-content/mu-plugins/' + name
            tracked = bool(git('ls-files', '--', relative))
            ignored = subprocess.run(['git', '-C', REPO, 'check-ignore', '--quiet', '--', relative], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL).returncode == 0
            item = classify(mu + '/' + name, reference, payload['scanner'], shutil.which('php') or 'php',
                            'TRACKED' if tracked else ('IGNORED' if ignored else 'UNTRACKED'))
            if not safe(item):
                raise MUBlocked('UNKNOWN_MU_SANITIZER')
            result.append(item)
        return result
    def prepare():
        private = tempfile.mkdtemp(prefix='raspitajse-task-2.71.5.6-', dir='/tmp')
        state['private'] = private
        os.chmod(private, 0o700)
        for name, encoded in payload['files'].items():
            if not re.fullmatch(r'[a-z-]+\.(php|json)', name):
                raise Stop('PREFLIGHT_PAYLOAD_NAME')
            fd = os.open(private + '/' + name, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
            with os.fdopen(fd, 'wb') as stream:
                stream.write(base64.b64decode(encoded))
        fd = os.open(private + '/deployed.json', os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
        with os.fdopen(fd, 'w') as stream:
            json.dump(payload['deployed'], stream)
    def attest():
        private = state['private']
        php = shutil.which('php')
        if not php:
            raise Stop('PREFLIGHT_PHP_AVAILABLE')
        for name in payload['files']:
            if name.endswith('.php'):
                p = subprocess.run([php, '-l', private + '/' + name], stdout=subprocess.PIPE, stderr=subprocess.PIPE)
                if p.returncode:
                    raise Stop('PREFLIGHT_PHP_LINT')
        state['php'] = php
        report['attestor_count'] += 1
        report['attestor_started'] = True
        # MySQL connection only; PHP HTTP/SMTP/process transports are disabled in this task process.
        disabled = 'mail,fsockopen,pfsockopen,stream_socket_client,curl_init,curl_exec,curl_multi_exec,socket_create,socket_connect,exec,shell_exec,system,passthru,popen,proc_open,pcntl_exec'
        args = [php, '-d', 'display_errors=0', '-d', 'log_errors=0', '-d', 'allow_url_fopen=0', '-d', 'disable_functions=' + disabled,
                private + '/schema-cli.php', 'staging', private + '/manifest.json', private + '/deployed.json', private + '/core.json']
        result = subprocess.run(args, stdout=subprocess.PIPE, stderr=subprocess.PIPE, cwd=REPO)
        report['attestor_exit'] = result.returncode
        report['attestor_stdout_sha256'] = digest(result.stdout)
        report['attestor_stderr_sha256'] = digest(result.stderr)
        report['schema_evidence'] = parse(result.stdout, result.stderr)
        report['valid_schema_evidence_count'] = 1
        e = report['schema_evidence']
        report['attestor_isolation_match'] = e.get('attestor_isolation_match', False)
        manifest = json.loads(base64.b64decode(payload['files']['manifest.json']))
        return attestation_reason(e, result.returncode, [item['id'] for item in manifest['datasets']])
    def postcheck():
        report['marker_unchanged'] = state['marker'] is not None and regular(MARKER) and open(MARKER, 'rb').read() == state['marker']
        report['git_unchanged'] = state['git'] is not None and git('rev-parse', 'HEAD') == state['git'] and not git('status', '--porcelain')
        if state['before'] is not None:
            after = fingerprint(False)
            report['file_fingerprint_after'] = digest(canonical(after).encode())
            report['files_unchanged'] = after == state['before']
            for name in ['marker_unchanged', 'git_unchanged', 'files_unchanged']:
                predicate(report, name, lambda n=name: report[n])
        if 'extra_before' in state:
            report['mu_inventory_unchanged'] = scan_extras() == state['extra_before']
            if not report['mu_inventory_unchanged']:
                raise Stop('UNKNOWN_MU_TOCTOU')
    def cleanup():
        private = state['private']
        if private:
            if os.path.dirname(private) != '/tmp' or not os.path.basename(private).startswith('raspitajse-task-2.71.5.6-') or os.path.islink(private):
                raise Stop('PREFLIGHT_CLEANUP_BOUNDARY')
            shutil.rmtree(private)
        report['task_private_removed'] = private is None or not os.path.lexists(private)
        if not report['task_private_removed']:
            raise Stop('PREFLIGHT_TASK_PRIVATE_REMOVED')
    report['reason'] = execute(dict(lock=lock, unlock=unlock, preflight=preflight, prepare=prepare, attest=attest, postcheck=postcheck, cleanup=cleanup))
    report['locks_released'] = not state['fds']
    if not safe(report):
        report = {'reason': 'EVIDENCE_SANITIZATION_FAILED', 'task_private_removed': report.get('task_private_removed', False), 'locks_released': not state['fds']}
    report['evidence_sha256'] = digest(canonical(report).encode())
    print('RS56_FINAL=' + canonical(report))

def self_test():
    model_ids = ['model_' + str(n) for n in range(17)]
    complete = dict(result='PASS', reason='PRODUCTION_DATA_READINESS_ATTESTED_PARITY_HANDOFF_RECORDED',
                    models={name: {'data_readiness_status': 'DATA_READINESS_CONFIRMED', 'parity_status': 'DIFFERENT_HANDOFF_2_71_6'} for name in model_ids},
                    sql={'read': 100, 'mutating': 0, 'unknown': 0}, http=0, mail=0, scheduler=0, payment=0,
                    attestor_isolation_match=True, shortinit_active=True, included_component_count=0,
                    db_buckets_unchanged=True, db_bucket_fingerprint_before='a' * 64, db_bucket_fingerprint_after='a' * 64)
    assert attestation_reason(complete, 0, model_ids) == 'PRODUCTION_DATA_READINESS_ATTESTED_MU_PARITY_HANDOFF_RECORDED'
    assert attestation_reason(dict(complete, included_component_count=1), 0, model_ids) == 'ATTESTOR_ISOLATION_BREACH'
    assert attestation_reason(complete, 1, model_ids) == 'EVIDENCE_SANITIZATION_FAILED'
    for name in ['models', 'sql', 'http']:
        invalid = dict(complete)
        del invalid[name]
        assert attestation_reason(invalid, 0, model_ids) == 'EVIDENCE_SANITIZATION_FAILED'
    invalid = dict(complete, sql={'mutating': 1, 'unknown': 0})
    assert attestation_reason(invalid, 0, model_ids) == 'READ_ONLY_ATTESTOR_MUTATION_ATTEMPT'
    for name in ['http', 'mail', 'scheduler', 'payment']:
        assert attestation_reason(dict(complete, **{name: 1}), 0, model_ids) == 'READ_ONLY_ATTESTOR_TRANSPORT_ATTEMPT'
    assert attestation_reason(dict(complete, db_buckets_unchanged=False), 0, model_ids) == 'DATA_SCHEMA_GAP_REMAINS'
    for name in PREDICATES:
        for mode in ['pass', 'false', 'exception']:
            report = {}
            def operation():
                if mode == 'exception':
                    raise ValueError('not emitted')
                return mode == 'pass'
            try:
                predicate(report, name, operation)
                assert mode == 'pass' and report[name] is True
            except Stop as error:
                assert mode != 'pass' and report[name] is False
                assert str(error) == 'PREFLIGHT_' + name.upper()
                assert report['failing_predicate'] == name.upper()
            assert safe(report)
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
    for broken in [None, 'LOCK_CRON', 'LOCK_RUNTIME', 'preflight', 'prepare', 'attest', 'postcheck', 'cleanup', 'UNLOCK_RUNTIME'] + PREDICATES:
        trace = []
        def event(name):
            trace.append(name)
            if name == broken:
                raise Stop('INJECTED')
            return 'PASS'
        ops = {name: (lambda n=name: event(n)) for name in ['preflight', 'prepare', 'attest', 'postcheck', 'cleanup']}
        if broken in PREDICATES:
            def preflight():
                for name in PREDICATES:
                    predicate({}, name, lambda n=name: n != broken)
            ops['preflight'] = preflight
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
        if broken in PREDICATES:
            assert reason == 'PREFLIGHT_' + broken.upper()
            assert 'attest' not in trace
    e = {'result': 'PASS'}
    e['evidence_sha256'] = digest(canonical(e).encode())
    line = ('RS_DATA_SCHEMA=' + canonical(e) + '\n').encode()
    assert parse(line, b'')['result'] == 'PASS'
    for out, err in [(b'', b''), (b'\xff', b''), (b'RS_DATA_SCHEMA=[]', b''), (line + line, b''), (line, b'error'), (line.replace(b'PASS', b'FAIL'), b'')]:
        try:
            parse(out, err)
            raise AssertionError('invalid evidence accepted')
        except Stop:
            pass
    print('PASS: SINGLE_TRANSACTION_CLEANUP_AND_EVIDENCE_BRANCHES')

if __name__ == '__main__' and sys.argv[1:] == ['--self-test']:
    self_test()
