"""Canonical executable resolver. Private identity never leaves the controller."""
import hashlib
import os
from pathlib import Path
import stat

EXECUTABLE_PREFIXES = {
    'SYSTEM_BIN': '/usr/bin/', 'LOCAL_SYSTEM_BIN': '/usr/local/bin/',
    'SYSTEM_SHARE': '/usr/share/', 'LOCAL_SYSTEM_SHARE': '/usr/local/share/',
    'HOST_PHP': '/opt/alt/', 'HOST_CLOUDLINUX': '/opt/cloudlinux/',
    'HOST_TOOLS': '/opt/hostinger/', 'HOST_WPCLI': '/opt/wp-cli/',
}

class ResolverError(Exception):
    pass

def resolve_executable(start, prefixes=None, owners=None):
    prefixes = EXECUTABLE_PREFIXES if prefixes is None else prefixes
    owners = {0} if owners is None else owners
    if not start or not os.path.isabs(start):
        raise ResolverError('EXECUTABLE_NOT_FOUND')
    pending = list(Path(os.path.abspath(start)).parts[1:])
    current = '/'
    links, seen, chain = 0, set(), []
    while pending:
        part = pending.pop(0)
        path = os.path.join(current, part)
        try:
            st = os.lstat(path)
        except OSError:
            raise ResolverError('EXECUTABLE_PATH_UNAVAILABLE') from None
        chain.append((path, st.st_dev, st.st_ino, st.st_mode, st.st_uid, st.st_gid, st.st_mtime_ns, st.st_ctime_ns))
        if stat.S_ISLNK(st.st_mode):
            links += 1
            state = (path, tuple(pending))
            if links > 16 or state in seen:
                raise ResolverError('EXECUTABLE_LINK_LOOP_OR_LIMIT')
            seen.add(state)
            target = os.readlink(path)
            target = os.path.normpath(target if os.path.isabs(target) else os.path.join(current, target))
            pending = list(Path(target).parts[1:]) + pending
            current = '/'
            continue
        sticky_system = stat.S_ISDIR(st.st_mode) and st.st_uid == 0 and st.st_mode & stat.S_ISVTX
        if pending and (not stat.S_ISDIR(st.st_mode) or st.st_uid not in owners or (st.st_mode & 0o022 and not sticky_system)):
            raise ResolverError('EXECUTABLE_PARENT_UNSAFE')
        current = path
    path_class = next((label for label, prefix in prefixes.items() if current.startswith(prefix)), None)
    if path_class is None:
        raise ResolverError('EXECUTABLE_OUTSIDE_ALLOWLIST')
    if not stat.S_ISREG(st.st_mode) or st.st_uid not in owners or st.st_mode & 0o022 or not st.st_mode & 0o111 or not os.access(current, os.X_OK):
        raise ResolverError('EXECUTABLE_TARGET_UNSAFE')
    fd = os.open(current, os.O_RDONLY | os.O_NOFOLLOW)
    with os.fdopen(fd, 'rb') as stream:
        f = os.fstat(stream.fileno())
        if (f.st_dev, f.st_ino, f.st_mode, f.st_uid, f.st_size, f.st_mtime_ns) != (st.st_dev, st.st_ino, st.st_mode, st.st_uid, st.st_size, st.st_mtime_ns):
            raise ResolverError('EXECUTABLE_TOCTOU')
        digest = hashlib.sha256(stream.read()).hexdigest()
        if (os.fstat(stream.fileno()).st_size, os.fstat(stream.fileno()).st_mtime_ns, os.fstat(stream.fileno()).st_ctime_ns) != (f.st_size, f.st_mtime_ns, f.st_ctime_ns):
            raise ResolverError('EXECUTABLE_TOCTOU')
    post = os.lstat(current)
    if os.path.realpath(start) != current or (post.st_dev, post.st_ino, post.st_mode, post.st_mtime_ns, post.st_ctime_ns) != (st.st_dev, st.st_ino, st.st_mode, st.st_mtime_ns, st.st_ctime_ns):
        raise ResolverError('EXECUTABLE_TOCTOU')
    return dict(start=start, target=current, chain=chain,
                evidence=dict(path_class=path_class, link_count=links, sha256=digest, owner_class='SYSTEM_ROOT', permissions_safe=True))

def recheck_executable(identity, prefixes=None, owners=None):
    if resolve_executable(identity['start'], prefixes, owners) != identity:
        raise ResolverError('EXECUTABLE_TOCTOU')
