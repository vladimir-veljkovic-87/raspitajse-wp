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
    def __init__(self, reason, evidence):
        super().__init__(reason)
        self.evidence = dict(evidence, predicate=reason)

def resolver_metadata(path, st, prefixes, depth, links):
    label = next((name for name, prefix in prefixes.items() if path.startswith(prefix)), None)
    if label is None:
        label = 'ALLOWLIST_ANCESTOR' if any(prefix.startswith(path.rstrip('/') + '/') for prefix in prefixes.values()) else 'OUTSIDE_ALLOWLIST'
    owner = 'ROOT' if st is not None and st.st_uid == 0 else ('CURRENT_ACCOUNT' if st is not None and st.st_uid == os.getuid() else 'OTHER')
    kind = 'UNAVAILABLE' if st is None else ('DIRECTORY' if stat.S_ISDIR(st.st_mode) else ('SYMLINK' if stat.S_ISLNK(st.st_mode) else ('REGULAR' if stat.S_ISREG(st.st_mode) else 'OTHER')))
    return dict(path_class=label, component_index=depth, owner_class=owner, type=kind,
                permission_bits=format(stat.S_IMODE(st.st_mode), '04o') if st is not None else '0000',
                sticky=bool(st.st_mode & stat.S_ISVTX) if st is not None else False,
                link_count=links, metadata_available=st is not None)

def resolve_executable(start, prefixes=None, owners=None):
    prefixes = EXECUTABLE_PREFIXES if prefixes is None else prefixes
    owners = {0} if owners is None else owners
    if not start or not os.path.isabs(start):
        raise ResolverError('PATH_UNAVAILABLE', resolver_metadata('', None, prefixes, 0, 0))
    pending = list(Path(os.path.abspath(start)).parts[1:])
    current = '/'
    links, seen, chain = 0, set(), []
    while pending:
        part = pending.pop(0)
        path = os.path.join(current, part)
        try:
            st = os.lstat(path)
        except OSError:
            raise ResolverError('PATH_UNAVAILABLE', resolver_metadata(path, None, prefixes, len(Path(path).parts) - 1, links)) from None
        metadata = resolver_metadata(path, st, prefixes, len(Path(path).parts) - 1, links)
        chain.append((path, st.st_dev, st.st_ino, st.st_mode, st.st_uid, st.st_gid, st.st_mtime_ns, st.st_ctime_ns))
        if stat.S_ISLNK(st.st_mode):
            links += 1
            state = (path, tuple(pending))
            if links > 16 or state in seen:
                raise ResolverError('LINK_LOOP', dict(metadata, link_count=links))
            seen.add(state)
            try:
                target = os.readlink(path)
            except OSError:
                raise ResolverError('IDENTITY_CHANGED', metadata) from None
            target = os.path.normpath(target if os.path.isabs(target) else os.path.join(current, target))
            pending = list(Path(target).parts[1:]) + pending
            current = '/'
            continue
        if pending:
            if not stat.S_ISDIR(st.st_mode):
                raise ResolverError('PARENT_NOT_DIRECTORY', metadata)
            if st.st_uid not in owners:
                raise ResolverError('PARENT_OWNER_NOT_ALLOWED', metadata)
            if st.st_mode & 0o020:
                raise ResolverError('PARENT_GROUP_WRITABLE', metadata)
            if st.st_mode & 0o002:
                raise ResolverError('PARENT_WORLD_WRITABLE', metadata)
        current = path
    path_class = next((label for label, prefix in prefixes.items() if current.startswith(prefix)), None)
    if path_class is None:
        raise ResolverError('OUTSIDE_ALLOWLIST', metadata)
    if not stat.S_ISREG(st.st_mode) or st.st_uid not in owners or st.st_mode & 0o022 or not st.st_mode & 0o111 or not os.access(current, os.X_OK):
        raise ResolverError('TARGET_UNSAFE', metadata)
    try:
        fd = os.open(current, os.O_RDONLY | os.O_NOFOLLOW)
    except OSError:
        raise ResolverError('PATH_UNAVAILABLE', metadata) from None
    with os.fdopen(fd, 'rb') as stream:
        f = os.fstat(stream.fileno())
        if (f.st_dev, f.st_ino, f.st_mode, f.st_uid, f.st_size, f.st_mtime_ns) != (st.st_dev, st.st_ino, st.st_mode, st.st_uid, st.st_size, st.st_mtime_ns):
            raise ResolverError('IDENTITY_CHANGED', metadata)
        digest = hashlib.sha256(stream.read()).hexdigest()
        if (os.fstat(stream.fileno()).st_size, os.fstat(stream.fileno()).st_mtime_ns, os.fstat(stream.fileno()).st_ctime_ns) != (f.st_size, f.st_mtime_ns, f.st_ctime_ns):
            raise ResolverError('IDENTITY_CHANGED', metadata)
    try:
        post = os.lstat(current)
    except OSError:
        raise ResolverError('IDENTITY_CHANGED', metadata) from None
    if os.path.realpath(start) != current or (post.st_dev, post.st_ino, post.st_mode, post.st_mtime_ns, post.st_ctime_ns) != (st.st_dev, st.st_ino, st.st_mode, st.st_mtime_ns, st.st_ctime_ns):
        raise ResolverError('IDENTITY_CHANGED', metadata)
    return dict(start=start, target=current, chain=chain,
                evidence=dict(metadata, path_class=path_class, link_count=links, sha256=digest, predicate='PASS', permissions_safe=True))

def recheck_executable(identity, prefixes=None, owners=None):
    observed = resolve_executable(identity['start'], prefixes, owners)
    if observed != identity:
        raise ResolverError('IDENTITY_CHANGED', observed['evidence'])

def select_php(candidates, report, prefixes=None, owners=None):
    """At most three metadata-only discoveries; never execute a rejected target."""
    report['php_candidates'] = []
    for candidate in list(dict.fromkeys(c for c in candidates if c))[:3]:
        index = len(report['php_candidates']) + 1
        try:
            proof = resolve_executable(candidate, prefixes, owners)
        except ResolverError as error:
            report['php_candidates'].append(dict(error.evidence, candidate_index=index))
            continue
        report['php_candidates'].append(dict(proof['evidence'], candidate_index=index))
        report['php_selected_candidate'] = index
        return proof
    return None
