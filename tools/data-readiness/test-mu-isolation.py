#!/usr/bin/env python3
import os
from pathlib import Path
import runpy
import stat
import tempfile
import subprocess

base = Path(__file__).parent
module = runpy.run_path(str(base / 'mu-classifier.py'))
classify, Blocked = module['classify'], module['MUBlocked']
scanner = (base / 'mu-token-scan.php').read_text()
source = b'''<?php
/**
 * Plugin Name: Isolated Test
 * Version: 1.0
 */
function sample_guard() { return true; }
add_filter('sample_hook', 'sample_guard');
'''
def reject(fn, reason):
    try:
        fn()
        raise AssertionError('accepted: ' + reason)
    except Blocked as error:
        assert str(error) == reason, (str(error), reason)

with tempfile.TemporaryDirectory(prefix='rs27156-classifier-') as folder:
    root = Path(folder)
    p = root / 'extra.php'
    p.write_bytes(source)
    p.chmod(0o600)
    s = p.stat()
    ref = (s.st_uid, s.st_gid, stat.S_IMODE(s.st_mode))
    call = lambda path=p: classify(str(path), ref, scanner, 'php', 'UNTRACKED')
    assert [call(path) for path in []] == []
    one = call()
    assert one['ok'] and one['hooks'] == ['sample_hook'] and one['functions'] == ['sample_guard']
    q = root / 'another.php'; q.write_bytes(source); q.chmod(0o600)
    assert len([call(path) for path in [p, q]]) == 2
    p.chmod(0o666); reject(call, 'UNKNOWN_MU_WRITABLE'); p.chmod(0o600)
    p.chmod(0o640); reject(call, 'UNKNOWN_MU_OWNER_PERMISSION'); p.chmod(0o600)
    link = root / 'linked.php'; link.symlink_to(p); reject(lambda: call(link), 'UNKNOWN_MU_REGULAR_FILE')
    directory = root / 'directory.php'; directory.mkdir(); reject(lambda: call(directory), 'UNKNOWN_MU_REGULAR_FILE')
    nonphp = root / 'extra.txt'; nonphp.write_bytes(source); reject(lambda: call(nonphp), 'UNKNOWN_MU_FILENAME')
    p.write_bytes(b'x' * 131073); reject(call, 'UNKNOWN_MU_SIZE')
    p.write_bytes(source + b"define('DB_PASSWORD', 'dummy-secret');"); reject(call, 'UNKNOWN_MU_SECRET')
    p.write_bytes(source + b"$value='abCD1234efGH5678ijKL9012mnOP3456qrST';"); reject(call, 'UNKNOWN_MU_HIGH_ENTROPY')
    p.write_bytes(source + b"// abCD1234efGH5678ijKL9012mnOP3456qrST"); reject(call, 'UNKNOWN_MU_HIGH_ENTROPY')
    p.write_bytes(source + b"define('API_KEY', 'dummy');"); reject(call, 'UNKNOWN_MU_PROTECTED_LITERAL')
    p.write_bytes(source + b"$value='/home/example/public_html/data';"); reject(call, 'UNKNOWN_MU_PROTECTED_LITERAL')
    p.write_bytes(b'<?php function sample() {}'); reject(call, 'UNKNOWN_MU_INVALID_HEADER')
    p.write_bytes(source.replace(b'Isolated Test', b'user@example.invalid')); reject(call, 'UNKNOWN_MU_INVALID_HEADER')
    p.write_bytes(source + b'???'); reject(call, 'UNKNOWN_MU_TOKEN_FAILURE')
    p.write_bytes(source)
    real_run = subprocess.run
    def changed(*args, **kwargs):
        result = real_run(*args, **kwargs)
        p.write_bytes(source + b'\n')
        return result
    subprocess.run = changed
    try:
        reject(call, 'UNKNOWN_MU_TOCTOU')
    finally:
        subprocess.run = real_run
assert not os.path.exists(folder)
print('PASS: MU_CLASSIFIER_BOUNDARIES_SECRET_HEADER_TOCTOU_CLEANUP')
