import os
from pathlib import Path
import tempfile
from resolver import resolve_executable, recheck_executable, ResolverError

with tempfile.TemporaryDirectory(prefix='parity-resolver-', dir='/root') as directory:
    root = Path(directory)
    target = root / 'wp.phar'
    target.write_text('#!/usr/bin/php\n<?php echo "synthetic";')
    target.chmod(0o755)
    prefixes = {'TEST_SYSTEM': directory + '/'}
    owners = {os.getuid()}
    for name, dest in [('wp', 'wp.phar'), ('second', 'wp'), ('absolute', str(root / 'second'))]:
        (root / name).symlink_to(dest)
    for name, count in [('wp.phar', 0), ('wp', 1), ('second', 2), ('absolute', 3)]:
        proof = resolve_executable(str(root / name), prefixes, owners)
        assert proof['evidence']['link_count'] == count
        recheck_executable(proof, prefixes, owners)
    for case in ['loop', 'unsafe', 'outside', 'directory', 'drift']:
        target.chmod(0o755)
        path = str(target)
        allowed = prefixes
        if case == 'loop':
            (root / 'loop').symlink_to('loop')
            path = str(root / 'loop')
        elif case == 'unsafe': target.chmod(0o777)
        elif case == 'outside': allowed = {'OTHER': directory + '/other/'}
        elif case == 'directory': path = directory
        try:
            proof = resolve_executable(path, allowed, owners)
            if case == 'drift':
                target.write_text('changed')
                recheck_executable(proof, prefixes, owners)
        except ResolverError:
            pass
        else:
            raise AssertionError(case)
print('PASS: CANONICAL_EXECUTABLE_DIRECT_MULTI_RELATIVE_LOOP_UNSAFE_OUTSIDE_TOCTOU')
