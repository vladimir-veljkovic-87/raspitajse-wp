"""Identity catalog from immutable accepted Git blobs, never an execution policy."""
import hashlib
import json
from pathlib import Path
import re
import subprocess
import sys
from inventory import CORE_ROOT, canonical

BASE = 'ba9a2d475bd255518641c94d5492ad5b2e0cf44b'

def catalog():
    rows = subprocess.check_output(['git', 'ls-tree', '-r', BASE], text=True).splitlines()
    entries = {}
    process = subprocess.Popen(['git', 'cat-file', '--batch'], stdin=subprocess.PIPE, stdout=subprocess.PIPE)
    try:
        for row in rows:
            metadata, path = row.split('\t', 1)
            if not (path.startswith(('wp-includes/', 'wp-admin/')) or path in CORE_ROOT):
                continue
            mode, kind, oid = metadata.split()
            assert mode == '100644' and kind == 'blob' and re.fullmatch(r'[A-Za-z0-9_./-]+', path)
            process.stdin.write((oid + '\n').encode()); process.stdin.flush()
            header = process.stdout.readline().split()
            data = process.stdout.read(int(header[2])); assert process.stdout.read(1) == b'\n'
            entries[path] = dict(raw_sha256=hashlib.sha256(data).hexdigest(), lf_sha256=hashlib.sha256(data.replace(b'\r\n', b'\n')).hexdigest())
    finally:
        process.stdin.close(); process.wait()
    assert len(entries) == 3337
    return dict(source_commit=BASE, wordpress_version='7.1.5', files=entries,
                fingerprint=hashlib.sha256(canonical({p: v['lf_sha256'] for p, v in entries.items()}).encode()).hexdigest())

if __name__ == '__main__':
    Path(sys.argv[1]).write_text(json.dumps(catalog(), sort_keys=True, indent=2) + '\n')
    print('PASS: VERSION_BOUND_CORE_IDENTITY_CATALOG')
