#!/usr/bin/env bash
set -Eeuo pipefail
# Offline/read-only interface: branch previous-sha head-sha repo target marker manifest.
# Remote parity uses the already-fetched origin ref; this command never fetches.
[[ $# == 7 ]] || { echo 'FAIL arguments: branch previous head repo target marker manifest' >&2; exit 2; }
export GIT_OPTIONAL_LOCKS=0
python3 - "$@" <<'PY'
import hashlib, os, re, stat, subprocess, sys
from pathlib import Path

def require(ok, code):
    if not ok:
        raise RuntimeError(code)

def safe(p):
    require(p.is_absolute(), 'absolute_path_required')
    for part in (p, *p.parents):
        require(not part.is_symlink(), 'symlink')
    if p.exists():
        require(p.is_file() or p.is_dir(), 'special_file')

def digest(data):
    return hashlib.sha256(data).hexdigest()

def inventory(p):
    safe(p)
    if not p.exists():
        return None
    if p.is_file():
        return digest(p.read_bytes())
    result = {}
    for entry in sorted(p.rglob('*')):
        safe(entry)
        result[str(entry.relative_to(p))] = digest(entry.read_bytes()) if entry.is_file() else 'directory'
    return result

try:
    branch, previous, head, repo_arg, target_arg, marker_arg, manifest_arg = sys.argv[1:]
    repo, target, marker, manifest = map(Path, (repo_arg, target_arg, marker_arg, manifest_arg))
    expected = '/home/u601262303/domains/raspitajse.com/public_html/public_html_stage'
    for p in (repo, target, marker, manifest):
        safe(p)
    require(str(target) == expected and str(target.resolve()) == expected, 'target_identity')
    require(repo.is_dir() and target.is_dir(), 'missing_root')
    require(branch.startswith('feature/') or branch == 'staging', 'branch')
    require(all(re.fullmatch('[0-9a-f]{40}', s) for s in (previous, head)), 'sha')
    def git(*args):
        return subprocess.check_output(['git', '--no-optional-locks', '-C', str(repo), *args], stderr=subprocess.DEVNULL)
    require(git('rev-parse', 'HEAD').strip().decode() == head, 'head')
    require(git('branch', '--show-current').strip().decode() == branch, 'checkout_branch')
    require(git('rev-parse', 'refs/remotes/origin/' + branch).strip().decode() == head, 'remote_ref')
    require(not git('status', '--porcelain=v1', '--untracked-files=all'), 'dirty_checkout')
    git('cat-file', '-e', previous + '^{commit}')
    require(marker.is_file() and manifest.is_file(), 'state_file_type')
    require(marker.read_bytes() == (head + '\n').encode(), 'marker')
    packages = ['wp-admin', 'wp-includes', 'wp-content/plugins/wpforms-lite']
    roots = 'index.php license.txt readme.html wp-activate.php wp-blog-header.php wp-comments-post.php wp-cron.php wp-links-opml.php wp-load.php wp-login.php wp-mail.php wp-settings.php wp-signup.php wp-trackback.php xmlrpc.php'.split()
    owned = ['wp-content/themes/superio-child', 'wp-content/themes/superio', 'wp-content/plugins/apus-framework', 'wp-content/plugins/revslider', 'wp-content/plugins/wp-job-board-pro', 'wp-content/plugins/wp-job-board-pro-wc-paid-listings', 'wp-content/plugins/raspitajse-communications', 'wp-content/plugins/raspitajse-commerce', 'wp-content/mu-plugins']
    retired = ['wp-content/plugins/hostinger-ai-assistant', 'wp-content/plugins/hostinger-easy-onboarding', 'wp-content/plugins/google-analytics-for-wordpress']
    def under(p, root):
        return p == root or p.startswith(root + '/')
    changed = [os.fsdecode(p) for p in git('diff', '--name-only', '--no-renames', '-z', previous, head).split(b'\0') if p]
    selected = [p for p in changed if any(under(p, r) for r in owned)
                and not under(p, 'wp-content/mu-plugins/tests')]
    comm = 'wp-content/plugins/raspitajse-communications'
    paths = sorted(set(packages + roots + selected + [comm] + retired))
    observed = [repo / p for p in paths] + [target / p for p in paths] + [marker, manifest]
    before = [inventory(p) for p in observed]
    # Validate raw source bytes and inventory against commit blobs, including
    # ignored files which ordinary git status intentionally omits.
    for rel in packages + roots + selected + [comm]:
        expected_files = {}
        for record in git('ls-tree', '-r', '-z', head, '--', rel).split(b'\0'):
            if not record:
                continue
            meta, name = record.split(b'\t', 1)
            mode, kind, oid = meta.split()
            require(mode in (b'100644', b'100755') and kind == b'blob', 'source_entry_type')
            expected_files[os.fsdecode(name)] = oid.decode()
        p = repo / rel
        actual = [q for q in p.rglob('*') if q.is_file()] if p.is_dir() else ([p] if p.is_file() else [])
        require({str(q.relative_to(repo)) for q in actual} == set(expected_files), 'source_inventory')
        for q in actual:
            data = q.read_bytes()
            oid = hashlib.sha1(b'blob ' + str(len(data)).encode() + b'\0' + data).hexdigest()
            require(oid == expected_files[str(q.relative_to(repo))], 'source_blob_bytes')
    for rel in packages + roots + selected + [comm]:
        require(inventory(repo / rel) == inventory(target / rel), 'parity:' + repr(rel))
    for rel in packages + [comm]:
        require((repo / rel).is_dir(), 'missing_package')
    for rel in roots:
        require((repo / rel).is_file(), 'missing_core_root')
    for rel in retired:
        if git('ls-tree', '-r', '--name-only', previous, '--', rel) and not git('ls-tree', '-r', '--name-only', head, '--', rel):
            require(not (target / rel).exists(), 'retired_root')
    for base in (repo, target):
        version = (base / 'wp-includes/version.php').read_bytes()
        require(re.search(rb"\$wp_version\s*=\s*'7\.1\.5'\s*;", version) is not None, 'core_version')
    # Match GNU sha256sum's escaped filename records used by deploy-staging.sh.
    records = []
    for p in sorted((repo / comm).rglob('*'), key=lambda p: os.fsencode(str(p.relative_to(repo / comm)))):
        if p.is_file():
            name = b'./' + os.fsencode(str(p.relative_to(repo / comm)))
            escaped = b'\\' in name or b'\n' in name
            name = name.replace(b'\\', b'\\\\').replace(b'\n', b'\\n')
            records.append((b'\\' if escaped else b'') + digest(p.read_bytes()).encode() + b'  ' + name + b'\n')
    tree_hash = digest(b''.join(records))
    expected_manifest = ('format=1\ncommit=' + head + '\ncommunications_sha256=' + tree_hash + '\n').encode()
    require(manifest.read_bytes() == expected_manifest, 'communications_manifest')
    require(before == [inventory(p) for p in observed], 'read_only_fingerprint')
    require(not git('status', '--porcelain=v1', '--untracked-files=all'), 'checkout_changed')
    print('OWNED_CHANGED_COUNT=' + str(len(selected)))
    print('READ_ONLY_FINGERPRINT=PASS')
    print('PASS verify-staging-release ' + previous + '--' + head)
except (RuntimeError, OSError, subprocess.CalledProcessError) as exc:
    print('FAIL verify-staging-release ' + str(exc), file=sys.stderr)
    sys.exit(1)
PY
