"""Bounded static classification only. Never executes the scanned PHP."""
import hashlib
import json
import os
import re
import stat
import subprocess

class MUBlocked(Exception):
    pass

def classify(path, reference, scanner, php, git_status):
    name = os.path.basename(path)
    if not re.fullmatch(r'[A-Za-z0-9_.-]+\.php', name):
        raise MUBlocked('UNKNOWN_MU_FILENAME')
    before = os.lstat(path)
    if not stat.S_ISREG(before.st_mode) or stat.S_ISLNK(before.st_mode):
        raise MUBlocked('UNKNOWN_MU_REGULAR_FILE')
    if before.st_mode & 0o022:
        raise MUBlocked('UNKNOWN_MU_WRITABLE')
    if (before.st_uid, before.st_gid, stat.S_IMODE(before.st_mode)) != reference:
        raise MUBlocked('UNKNOWN_MU_OWNER_PERMISSION')
    if not 0 < before.st_size <= 131072:
        raise MUBlocked('UNKNOWN_MU_SIZE')
    fd = os.open(path, os.O_RDONLY | os.O_NOFOLLOW)
    with os.fdopen(fd, 'rb') as stream:
        opened = os.fstat(stream.fileno())
        if (opened.st_dev, opened.st_ino) != (before.st_dev, before.st_ino):
            raise MUBlocked('UNKNOWN_MU_TOCTOU')
        data = stream.read(131073)
    if not scanner.startswith('<?php'):
        raise MUBlocked('UNKNOWN_MU_TOKEN_FAILURE')
    result = subprocess.run([php, '-d', 'display_errors=0', '-d', 'log_errors=0', '-r', scanner[5:].lstrip()],
                            input=data, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    after = os.lstat(path)
    fields = lambda s: (s.st_dev, s.st_ino, s.st_size, s.st_mtime_ns, s.st_ctime_ns, s.st_mode, s.st_uid, s.st_gid)
    if fields(before) != fields(after) or len(data) != before.st_size:
        raise MUBlocked('UNKNOWN_MU_TOCTOU')
    if result.returncode or result.stderr:
        raise MUBlocked('UNKNOWN_MU_TOKEN_FAILURE')
    try:
        parsed = json.loads(result.stdout)
    except (ValueError, TypeError):
        raise MUBlocked('UNKNOWN_MU_TOKEN_FAILURE')
    if parsed.get('ok') is not True:
        reason = parsed.get('reason', '')
        raise MUBlocked(reason if re.fullmatch(r'UNKNOWN_MU_[A-Z_]+', reason) else 'UNKNOWN_MU_TOKEN_FAILURE')
    return dict(parsed, component_id='wp_content__mu_plugins__' + name.replace('.', '_').replace('-', '_'),
                sha256=hashlib.sha256(data).hexdigest(), size_bucket='LE_4K' if len(data) <= 4096 else ('LE_32K' if len(data) <= 32768 else 'LE_128K'),
                owner_permission_equivalent=True, group_world_writable=False, git_status=git_status)
