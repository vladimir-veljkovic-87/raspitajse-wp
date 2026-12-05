"""Deterministic software inventory. No WordPress bootstrap or configuration reads."""
import hashlib
import json
import os
from pathlib import Path
import re
import stat

DROPINS = ['object-cache.php', 'advanced-cache.php', 'db.php', 'sunrise.php', 'db-error.php', 'install.php',
           'maintenance.php', 'php-error.php', 'fatal-error-handler.php', 'blog-deleted.php', 'blog-inactive.php', 'blog-suspended.php']
CORE_ROOT = ['index.php', 'license.txt', 'readme.html', 'wp-activate.php', 'wp-blog-header.php', 'wp-comments-post.php',
             'wp-cron.php', 'wp-links-opml.php', 'wp-load.php', 'wp-login.php', 'wp-mail.php', 'wp-settings.php', 'wp-signup.php', 'wp-trackback.php', 'xmlrpc.php']
def canonical(value):
    return json.dumps(value, sort_keys=True, separators=(',', ':'), ensure_ascii=True)
def sha(data):
    return hashlib.sha256(data).hexdigest()
def identifier(text):
    text = re.sub(r'<[^>]*>', '', text).strip()
    if '@' in text or '://' in text or not re.fullmatch(r'[A-Za-z0-9 _.,+()/-]{1,160}', text):
        return 'REVIEW_REQUIRED'
    return re.sub(r'[^A-Za-z0-9_.+-]', '_', text)
def header(path, key):
    text = path.read_bytes()[:8192].decode('utf-8', 'replace')
    m = re.search(r'^[ \t/*#@]*' + re.escape(key) + r':\s*([^\r\n]*)', text, re.M | re.I)
    return identifier(m.group(1)) if m else 'NOT_DECLARED'
def files_under(path):
    if path.is_symlink():
        raise ValueError('COMPONENT_SYMLINK')
    if path.is_file():
        return [path]
    result = []
    for parent, dirs, files in os.walk(path, followlinks=False):
        for name in dirs + files:
            if (Path(parent) / name).is_symlink():
                raise ValueError('COMPONENT_SYMLINK')
        result.extend(Path(parent) / name for name in files)
    if len(result) > 60000:
        raise ValueError('COMPONENT_SIZE_LIMIT')
    return sorted(result)
def file_digest(path):
    # Software files only. Hash-only handling does not emit file content or values.
    return sha(path.read_bytes().replace(b'\r\n', b'\n'))
def tree_digest(files, root):
    return sha(canonical({str(p.relative_to(root)).replace('\\', '/'): file_digest(p) for p in files}).encode())
def inventory(root):
    root = Path(root)
    components = []
    def component(kind, path, entries, ident=None):
        files = files_under(path)
        record = dict(id=ident or kind + '__' + path.name.replace('.', '_'), kind=kind,
                      fingerprint=tree_digest(files, root), file_count=len(files),
                      version='NOT_DECLARED', license='NOT_DECLARED', maintainer='NOT_DECLARED',
                      requires_wp='NOT_DECLARED', requires_php='NOT_DECLARED', parent='NOT_DECLARED',
                      entry_ids=[], activation='UNKNOWN')
        if entries:
            entry = entries[0]
            for field, key in [('version', 'Version'), ('license', 'License'), ('maintainer', 'Author'),
                               ('requires_wp', 'Requires at least'), ('requires_php', 'Requires PHP'), ('parent', 'Template')]:
                record[field] = header(entry, key)
            record['entry_ids'] = [str(p.relative_to(root / 'wp-content')).replace('\\', '/').replace('/', '__').replace('.', '_') for p in entries]
        record['source'] = 'REPOSITORY_CUSTOM' if 'raspitajse' in record['id'] or path.name == 'superio-child' else 'VENDOR_PACKAGE'
        record['owner'] = 'SITE_OPERATOR'
        record['support_channel'] = 'PROJECT_REPOSITORY' if record['source'] == 'REPOSITORY_CUSTOM' else 'VENDOR_OR_WORDPRESS_ORG_REVIEW'
        record['license_evidence'] = 'HEADER_DECLARATION' if record['license'] != 'NOT_DECLARED' else 'VERIFY_ENTITLEMENT_BEFORE_LAUNCH'
        record['rollback'] = 'PINNED_SOURCE_AND_GUARDED_RELEASE_RESTORE'
        components.append(record)
    for kind, directory in [('plugin', 'plugins'), ('theme', 'themes')]:
        parent = root / 'wp-content' / directory
        if not parent.is_dir():
            continue
        for path in sorted(parent.iterdir()):
            if path.name == 'index.php':
                continue
            if kind == 'theme':
                entries = [path / 'style.css'] if (path / 'style.css').is_file() else []
            else:
                choices = [path] if path.is_file() and path.suffix == '.php' else (sorted(path.glob('*.php')) if path.is_dir() else [])
                entries = [p for p in choices if header(p, 'Plugin Name') != 'NOT_DECLARED']
            component(kind, path, entries)
    mu = root / 'wp-content/mu-plugins'
    if mu.is_dir():
        for path in sorted(mu.iterdir()):
            entries = [path] if path.is_file() and path.suffix == '.php' else sorted(path.rglob('*.php'))
            component('mu', path, entries)
    for name in DROPINS:
        path = root / 'wp-content' / name
        if path.exists() or path.is_symlink():
            component('dropin', path, [path])
    core_files = []
    for name in ['wp-admin', 'wp-includes'] + CORE_ROOT:
        path = root / name
        if path.exists():
            core_files.extend(files_under(path))
    text = (root / 'wp-includes/version.php').read_text()
    version = re.search(r"\$wp_version\s*=\s*'([^']+)'", text).group(1)
    db_version = int(re.search(r'\$wp_db_version\s*=\s*(\d+)', text).group(1))
    components.append(dict(id='wordpress_core', kind='core', fingerprint=tree_digest(core_files, root), file_count=len(core_files),
        version=identifier(version), db_version=db_version, license='GPL_2_or_later', license_evidence='CORE_LICENSE_FILE',
        source='WORDPRESS_ORG', owner='SITE_OPERATOR', maintainer='WordPress', support_channel='WORDPRESS_ORG',
        rollback='GUARDED_IMMUTABLE_RELEASE_RESTORE', activation='BOOTSTRAP_CORE', entry_ids=[], requires_php='VERIFY_VERSION_HEADER', requires_wp='SELF', parent='NOT_APPLICABLE'))
    components.sort(key=lambda c: c['id'])
    if len({c['id'] for c in components}) != len(components):
        raise ValueError('DUPLICATE_COMPONENT')
    return {'format': 1, 'components': components, 'fingerprint': sha(canonical(components).encode())}

if __name__ == '__main__':
    import sys
    result = inventory(Path(__file__).resolve().parents[2])
    Path(sys.argv[1]).write_text(json.dumps(result, indent=2, sort_keys=True) + '\n')
    print('PASS: CANDIDATE_COMPONENT_INVENTORY')
