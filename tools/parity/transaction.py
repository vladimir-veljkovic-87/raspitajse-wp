"""Bounded foreground inventory transaction; all output except private transfer is sanitized."""
import base64
import fcntl
import hashlib
import json
import os
from pathlib import Path
import re
import shutil
import stat
import subprocess
import tempfile

ROOT = '/home/u601262303/domains/raspitajse.com/public_html/public_html_stage'
REPO = '/home/u601262303/repo/raspitajse-wp'
MARKER = '/home/u601262303/deploy-state/raspitajse-staging.commit'
BASE = '8bba193a0c81813dc9d4c022f0fbe2b05f9640da'
class Boundary(Exception):
    pass
def safe(value, field=''):
    if isinstance(value, (bool, int)):
        return True
    if isinstance(value, str):
        if field == 'core_relative_id':
            return value in globals().get('CORE_IDENTITY_IDS', set())
        if field in ['version', 'php_version', 'requires_wp', 'requires_php'] and re.fullmatch(r'[A-Za-z0-9_.+-]+', value):
            return True
        return bool(re.fullmatch(r'[A-Za-z0-9_.:+-]+', value)) and not re.search(r'(?:\d{1,3}\.){3}\d{1,3}|^(?:sk_live_|pk_live_|pi_|cus_)', value)
    if isinstance(value, list):
        return all(safe(v) for v in value)
    if isinstance(value, dict):
        return all(re.fullmatch(r'[A-Za-z0-9_]+', k) and safe(v, k) for k, v in value.items())
    return False
def regular(path):
    return os.path.isfile(path) and not os.path.islink(path) and stat.S_ISREG(os.lstat(path).st_mode)
def run_transaction(payload):
    held = []
    private = None
    baseline = None
    before = None
    transfers = {}
    report = dict(reason='UNKNOWN_COMPONENT_REMAINS', phase='LOCKS', mode=payload['mode'], ssh_count=1,
                  deploy=0, production_access=0, attestor_count=0, diagnostic_count=0)
    def git(*args):
        return subprocess.check_output(['git', '-C', REPO, *args], stderr=subprocess.DEVNULL, text=True).strip()
    def require(name, value):
        report[name] = bool(value)
        if not value:
            report['failing_predicate'] = name.upper()
            if name.startswith('discovery_'):
                raise Boundary(name.upper() + '_FAILED')
            raise Boundary('STAGING_MARKER_CHANGED' if name == 'marker_match' else 'UNKNOWN_COMPONENT_REMAINS')
    def state():
        require('staging_realpath_match', os.path.realpath(ROOT) == ROOT and not os.path.islink(ROOT))
        require('marker_regular', regular(MARKER))
        marker = Path(MARKER).read_bytes()
        require('marker_match', marker.decode().strip() == BASE)
        head = git('rev-parse', 'HEAD')
        require('server_head_match', head == BASE)
        require('server_tree_clean', not git('status', '--porcelain'))
        protections = {}
        for relative, expected in sorted(payload['protections'].items()):
            path = ROOT + '/' + relative
            require('protection_regular', regular(path) and os.path.realpath(path) == path)
            actual = sha(Path(path).read_bytes())
            require('protection_hash_match', actual == expected)
            protections[relative.replace('/', '__').replace('.', '_').replace('-', '_')] = actual
        return dict(marker_sha256=sha(marker), head=head, protections=protections)
    try:
        for label, suffix in [('CRON', 'owned-cron-runner'), ('RUNTIME', 'runtime')]:
            path = '/tmp/raspitajse-staging-' + suffix + '.lock'
            require('lock_path_safe', not os.path.lexists(path) or regular(path))
            fd = os.open(path, os.O_RDWR | os.O_CREAT | os.O_NOFOLLOW, 0o600)
            if not stat.S_ISREG(os.fstat(fd).st_mode) or os.fstat(fd).st_ino != os.stat(path, follow_symlinks=False).st_ino:
                os.close(fd)
                raise Boundary('UNKNOWN_COMPONENT_REMAINS')
            try:
                fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
            except BlockingIOError:
                os.close(fd)
                raise Boundary('STAGING_LOCK_BUSY')
            held.append((label, fd))
            report.setdefault('lock_order', []).append(label)
        report['phase'] = 'PREFLIGHT'
        baseline = state()
        if 'expected_state' in payload:
            require('discovery_state_match', baseline == payload['expected_state'])
        names = subprocess.check_output(['ps', '-u', str(os.getuid()), '-o', 'comm='], stderr=subprocess.DEVNULL, text=True).splitlines()
        require('concurrent_process_absent', not any(re.fullmatch(r'git|rsync|wp|php[0-9.]*|wp-cron|deploy-staging', n.strip()) for n in names))
        private = tempfile.mkdtemp(prefix=payload.get('private_prefix', 'raspitajse-task-2.71.6-'), dir='/tmp')
        os.chmod(private, 0o700)
        report['phase'] = 'COMPONENT_INVENTORY'
        before = inventory(ROOT)
        if 'expected_component_fingerprint' in payload:
            require('discovery_component_match', before['fingerprint'] == payload['expected_component_fingerprint'])
        report['inventory'] = before
        report['state_before'] = baseline
        report['runtime'] = {}
        php = shutil.which('php')
        if payload.get('mode') == 'RUNTIME':
            report['phase'] = 'PHP_METADATA_DISCOVERY'
            if payload.get('revision', 0) >= 2:
                php_proof = resolve_executable('/opt/alt/php82/usr/bin/php')
                report['php_executable'] = php_proof['evidence']
                if php_proof['evidence']['path_class'] != 'HOST_PHP' or php_proof['evidence']['sha256'] != 'e2515b44d580fcd159b33e009cafbeaec744b25d89add2be3130f48e2928728a':
                    raise Boundary('PHP_IDENTITY_CHANGED')
            else:
                php_proof = select_php([php, '/usr/bin/php', '/usr/local/bin/php', '/opt/alt/php82/usr/bin/php'], report)
            if php_proof is None:
                raise Boundary('PHP_EXECUTABLE_TRUST_UNRESOLVED')
            recheck_executable(php_proof)
            php = php_proof['target']
            report['php_executable'] = php_proof['evidence']
        require('php_available', bool(php))
        p = subprocess.run([php, '-r', 'echo json_encode(["php_version"=>PHP_VERSION,"mysqli"=>extension_loaded("mysqli"),"openssl"=>extension_loaded("openssl"),"curl"=>extension_loaded("curl"),"mbstring"=>extension_loaded("mbstring"),"normal_ini_log_errors"=>(bool)ini_get("log_errors"),"normal_ini_display_errors"=>(bool)ini_get("display_errors")]);'], stdout=subprocess.PIPE, stderr=subprocess.PIPE)
        require('php_capabilities_valid', p.returncode == 0 and not p.stderr)
        if payload.get('mode') == 'RUNTIME':
            recheck_executable(php_proof)
        report['runtime'] = json.loads(p.stdout)
        wp = shutil.which('wp')
        report['runtime']['wp_cli_present'] = bool(wp)
        if payload.get('mode') != 'RUNTIME' and wp and regular(wp):
            report['runtime']['wp_cli_sha256'] = sha(Path(wp).read_bytes())
        if payload['mode'] == 'RUNTIME':
            runner = REPO + '/tools/raspitajse-staging-owned-cron-runner.sh'
            report['owned_runner'] = dict(file_regular=regular(runner), schedule_status='CRONTAB_UNAVAILABLE')
            if regular(runner):
                report['owned_runner']['sha256'] = sha(Path(runner).read_bytes())
            if shutil.which('crontab'):
                cron = subprocess.run(['crontab', '-l'], stdout=subprocess.PIPE, stderr=subprocess.PIPE)
                lines = cron.stdout.decode('utf-8', 'replace').splitlines() if cron.returncode == 0 else []
                count = sum(runner in line and not line.lstrip().startswith('#') for line in lines)
                report['owned_runner'].update(schedule_status='OWNED_ENTRY_PRESENT' if count else 'OWNED_ENTRY_ABSENT', entry_count=count)
        report['filesystem'] = {}
        for label, relative in [('uploads', 'wp-content/uploads'), ('content', 'wp-content'), ('mu', 'wp-content/mu-plugins')]:
            target = ROOT + '/' + relative
            present = os.path.isdir(target) and not os.path.islink(target)
            report['filesystem'][label] = dict(present=present, writable=os.access(target, os.W_OK) if present else False,
                group_world_writable=bool(os.stat(target).st_mode & 0o022) if present else False)
        ht = Path(ROOT) / '.htaccess'
        report['web'] = dict(htaccess_regular=regular(str(ht)), http_probe_performed=False)
        if regular(str(ht)):
            data = ht.read_bytes()
            report['web'].update(htaccess_sha256=sha(data), rewrite_rules=b'RewriteRule' in data, https_rule=b'HTTPS' in data,
                                 header_directives=b'Header ' in data)
        if payload['mode'] in ['INVENTORY', 'COMBINED']:
            report['phase'] = 'MU_STATIC_SCAN'
            known = {os.path.basename(p) for p in payload['protections'] if '/mu-plugins/' in p}
            extras = sorted(set(os.listdir(ROOT + '/wp-content/mu-plugins')) - known)
            report['extras'] = []
            ref = os.stat(ROOT + '/wp-content/mu-plugins/raspitajse-staging-mail-safety.php')
            for name in extras:
                item = dict(id='mu__' + identifier(name).replace('.', '_'), scan='NOT_SCANNED')
                path = ROOT + '/wp-content/mu-plugins/' + name
                item['regular'] = regular(path) and os.path.realpath(path) == path
                report['extras'].append(item)
                if not item['regular'] or not re.fullmatch(r'[A-Za-z0-9_.-]+\.php', name):
                    item['scan'] = 'FILE_TYPE_REJECTED'
                    continue
                st = os.stat(path, follow_symlinks=False)
                item.update(size_bucket='LE_4K' if st.st_size <= 4096 else ('LE_32K' if st.st_size <= 32768 else 'LE_128K'),
                            permissions_equivalent=(st.st_uid, st.st_gid, stat.S_IMODE(st.st_mode)) == (ref.st_uid, ref.st_gid, stat.S_IMODE(ref.st_mode)),
                            writable=bool(st.st_mode & 0o022))
                if st.st_size > 131072 or item['writable'] or not item['permissions_equivalent']:
                    item['scan'] = 'PERMISSION_OR_SIZE_REJECTED'
                    continue
                fd = os.open(path, os.O_RDONLY | os.O_NOFOLLOW)
                with os.fdopen(fd, 'rb') as stream:
                    require('extra_descriptor_identity', os.fstat(stream.fileno()).st_ino == st.st_ino)
                    data = stream.read(131073)
                item['sha256'] = sha(data)
                relative = 'wp-content/mu-plugins/' + name
                item['git_status'] = 'TRACKED' if git('ls-files', '--', relative) else ('IGNORED' if subprocess.run(['git', '-C', REPO, 'check-ignore', '-q', '--', relative], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL).returncode == 0 else 'UNTRACKED')
                p = subprocess.run([php, '-d', 'display_errors=0', '-d', 'log_errors=0', '-r', payload['scanner'][5:]], input=data, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
                require('scanner_exit_valid', p.returncode == 0 and not p.stderr)
                scan = json.loads(p.stdout)
                require('scanner_evidence_safe', safe(scan))
                item['scan'] = scan['reason']
                item['static'] = scan
                if scan.get('safe') is True:
                    transfers[item['id']] = base64.b64encode(data).decode()
                require('extra_toctou_unchanged', os.stat(path).st_mtime_ns == st.st_mtime_ns and sha(Path(path).read_bytes()) == item['sha256'])
            report['reason'] = 'INVENTORY_CAPTURED'
            if payload['mode'] == 'COMBINED':
                require('inventory_evidence_safe', safe(report))
                report['phase'] = 'LOCAL_ANALYSIS'
                print('PARITY_PHASE=' + json.dumps(dict(evidence=report, private_sources=transfers), sort_keys=True, separators=(',', ':')), flush=True)
                transfers = {}
                with os.fdopen(3, 'r') as channel:
                    decision = json.loads(channel.readline(1048576))
                require('decision_bound_to_inventory', decision.get('fingerprint') == before['fingerprint'])
                require('analysis_decision_valid', decision.get('continue_schema') is True)
                require('inventory_after_analysis_unchanged', inventory(ROOT) == before)
                report['local_analysis'] = decision.get('classifications', [])
                require('analysis_evidence_safe', safe(report['local_analysis']))
                report['phase'] = 'FINAL_VERIFICATION'
                final_verification(payload, private, php, report, decision)
        else:
            report['phase'] = 'FINAL_VERIFICATION'
            final_verification(payload, private, php, report, dict(diagnostic_allowed=payload.get('revision', 0) < 2))
        report['phase'] = 'POSTCHECK'
        after = inventory(ROOT)
        report['component_fingerprint_before'] = before['fingerprint']
        report['component_fingerprint_after'] = after['fingerprint']
        require('component_fingerprint_unchanged', before == after)
    except Boundary as error:
        report['reason'] = str(error)
    except Exception as error:
        report['reason'] = 'UNKNOWN_COMPONENT_REMAINS'
        report['error_class'] = type(error).__name__
        if type(error).__name__ == 'ResolverError':
            report['reason'] = str(error)
            report['resolver_rejection'] = error.evidence
    finally:
        if before is not None and 'component_fingerprint_after' not in report:
            try:
                after = inventory(ROOT)
                report['component_fingerprint_before'] = before['fingerprint']
                report['component_fingerprint_after'] = after['fingerprint']
                require('component_fingerprint_unchanged', before == after)
            except Exception:
                report['component_postcheck_failed'] = True
                report['reason'] = 'READ_ONLY_BOUNDARY_BREACH'
        if baseline is not None:
            try:
                post = state()
                report['state_after'] = post
                require('marker_git_protections_unchanged', post == baseline)
            except Exception:
                report['reason'] = 'READ_ONLY_BOUNDARY_BREACH'
        if private:
            if os.path.dirname(private) == '/tmp' and os.path.basename(private).startswith(payload.get('private_prefix', 'raspitajse-task-2.71.6-')) and not os.path.islink(private):
                shutil.rmtree(private)
            else:
                report['reason'] = 'READ_ONLY_BOUNDARY_BREACH'
        report['task_private_removed'] = private is None or not os.path.lexists(private)
        for label, fd in reversed(held):
            fcntl.flock(fd, fcntl.LOCK_UN)
            os.close(fd)
            report.setdefault('release_order', []).append(label)
        report['locks_released'] = True
    if not safe(report):
        report = dict(reason='EVIDENCE_SANITIZATION_FAILED', task_private_removed=report['task_private_removed'], locks_released=report['locks_released'])
        transfers = {}
    report['evidence_sha256'] = sha(canonical(report).encode())
    # The caller stores private_sources directly into its private directory, never prints them.
    print('PARITY_RESULT=' + json.dumps(dict(evidence=report, private_sources=transfers), sort_keys=True, separators=(',', ':')))
