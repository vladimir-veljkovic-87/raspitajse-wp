"""Revalidate accepted fingerprints; do not rediscover metadata or transfer source."""
def verify_accepted_components(root, accepted):
    root = Path(root)
    expected_names = {'plugin': set(), 'theme': set(), 'mu': set(), 'dropin': set()}
    for record in accepted['components']:
        kind = record['kind']
        if kind == 'core':
            paths = []
            for name in ['wp-admin', 'wp-includes'] + CORE_ROOT:
                path = root / name
                if path.exists():
                    paths.extend(files_under(path))
        else:
            name = record['id'].split('__', 1)[1]
            if kind in ['mu', 'dropin'] and name.endswith('_php'):
                name = name[:-4] + '.php'
            directory = {'plugin': 'plugins', 'theme': 'themes', 'mu': 'mu-plugins', 'dropin': ''}[kind]
            path = root / 'wp-content' / directory / name
            expected_names[kind].add(name)
            if not path.exists():
                raise Boundary('COMPONENT_DRIFT')
            paths = files_under(path)
        if len(paths) != record['file_count'] or tree_digest(paths, root) != record['fingerprint']:
            raise Boundary('COMPONENT_DRIFT')
    for kind, directory in [('plugin', 'plugins'), ('theme', 'themes'), ('mu', 'mu-plugins')]:
        actual = {p.name for p in (root / 'wp-content' / directory).iterdir() if not (kind != 'mu' and p.name == 'index.php')}
        if actual != expected_names[kind]:
            raise Boundary('COMPONENT_DRIFT')
    actual_dropins = {name for name in DROPINS if os.path.lexists(root / 'wp-content' / name)}
    if actual_dropins != expected_names['dropin']:
        raise Boundary('COMPONENT_DRIFT')
    return accepted
