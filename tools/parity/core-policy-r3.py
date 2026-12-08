"""Build only the reviewed 13-file conditional closure; never promote the catalog."""
import hashlib
import json
from pathlib import Path
import subprocess
from inventory import canonical

root = Path(__file__).resolve().parents[2]
docs = root / 'docs/parity'
catalog = json.loads((docs / 'core-identity-catalog-r3.json').read_text())
discovery = json.loads((docs / 'runtime-2.71.6.1-r3-a.json').read_text())
assert discovery['reason'] == 'CORE_IDENTITY_DISCOVERY_ONLY'
assert discovery['schema']['missing'] == [] and discovery['schema']['extra_count'] == 13
prefix = 'wp-includes/sodium_compat/'
# Reviewed include edges. An edge is not inferred from the discovered list.
edges = {
 'autoload.php': ('wp-includes/compat.php', "require ABSPATH . WPINC . '/sodium_compat/autoload.php';", 'sodium_crypto_box absent'),
 'autoload-php7.php': (prefix+'autoload.php', "require_once dirname(__FILE__) . '/autoload-php7.php';", 'PHP >= 7'),
 'src/Compat.php': (prefix+'autoload.php', "require_once dirname(__FILE__) . '/src/Compat.php';", 'Compat class absent'),
 'src/SodiumException.php': (prefix+'autoload.php', "require_once dirname(__FILE__) . '/src/SodiumException.php';", 'SodiumException class absent'),
 'lib/namespaced.php': (prefix+'autoload.php', "require_once dirname(__FILE__) . '/lib/namespaced.php';", 'PHP >= 5.3'),
 'lib/sodium_compat.php': (prefix+'autoload.php', "require_once dirname(__FILE__) . '/lib/sodium_compat.php';", 'PHP >= 5.3'),
 'lib/constants.php': (prefix+'lib/sodium_compat.php', "require_once dirname(__FILE__) . '/constants.php';", 'Sodium namespace CRYPTO_AUTH_BYTES absent'),
 'lib/php84compat_const.php': (prefix+'autoload.php', "require_once dirname(__FILE__) . '/lib/php84compat_const.php';", 'SODIUM_CRYPTO_AEAD_AEGIS128L_KEYBYTES absent'),
 'lib/php72compat_const.php': (prefix+'autoload.php', "require_once dirname(__FILE__) . '/lib/php72compat_const.php';", 'Sodium extension and SCALARMULT_BYTES absent'),
 'lib/php72compat.php': (prefix+'autoload.php', "require_once(dirname(__FILE__) . '/lib/php72compat.php');", 'Sodium extension absent'),
 'lib/php84compat.php': (prefix+'autoload.php', "require_once dirname(__FILE__) . '/lib/php84compat.php';", 'PHP < 8.4 or Sodium extension absent'),
 'lib/stream-xchacha20.php': (prefix+'autoload.php', "require_once(dirname(__FILE__) . '/lib/stream-xchacha20.php');", 'unconditional in compatibility autoload'),
 'lib/ristretto255.php': (prefix+'autoload.php', "require_once(dirname(__FILE__) . '/lib/ristretto255.php');", 'unconditional in compatibility autoload'),
}
observed = {e['core_relative_id']: e for e in discovery['schema']['extras']}
assert set(observed) == {prefix + name for name in edges}
proof = []
for name, (parent, anchor, condition) in sorted(edges.items()):
    path = prefix + name
    data = subprocess.check_output(['git', 'show', catalog['source_commit'] + ':' + path], cwd=root)
    hashes = dict(raw_sha256=hashlib.sha256(data).hexdigest(), lf_sha256=hashlib.sha256(data.replace(b'\r\n', b'\n')).hexdigest())
    assert hashes == catalog['files'][path]
    assert all(observed[path][k] == v for k, v in hashes.items())
    assert observed[path]['regular'] and observed[path]['non_symlink'] and observed[path]['source_match']
    parent_data = subprocess.check_output(['git', 'show', catalog['source_commit'] + ':' + parent], cwd=root)
    assert hashlib.sha256(parent_data.replace(b'\r\n', b'\n')).hexdigest() == catalog['files'][parent]['lf_sha256']
    lines = parent_data.decode().splitlines()
    locations = [i+1 for i, line in enumerate(lines) if anchor in line]
    assert locations
    proof.append(dict(core_relative_id=path, **hashes, parent=parent, lines=locations, condition=condition))
settings = subprocess.check_output(['git', 'show', catalog['source_commit'] + ':wp-settings.php'], cwd=root).decode()
assert settings.index("require ABSPATH . WPINC . '/compat.php';") < settings.index('if ( SHORTINIT )')
required = json.loads((root / 'docs/data/minimal-bootstrap-source.json').read_text())
assert len(required) == 45 and all(catalog['files'][p]['lf_sha256'] == h for p, h in required.items())
policy = dict(format=2, source_commit=catalog['source_commit'], condition='NATIVE_SODIUM_ABSENT_PHP8', required=required,
              conditional={p: catalog['files'][p]['lf_sha256'] for p in sorted(observed)})
(root / 'docs/data/shortinit-policy-r3.json').write_text(json.dumps(policy, sort_keys=True, indent=2)+'\n')
(docs / 'core-source-proof-r3.json').write_text(json.dumps(proof, sort_keys=True, indent=2)+'\n')
rows = ['# REVISION 3: source proof and policy', '',
 'All 13 discovery identities match raw and LF hashes of accepted Git source '+catalog['source_commit']+'.',
 'The include chain is wp-settings.php -> compat.php -> sodium_compat/autoload.php, before the SHORTINIT return.',
 'The fallback is entered when sodium_crypto_box is absent. Native extension status is captured before bootstrap for the final policy.',
 'No claim about absence of a system package follows from this PHP process observation.', '',
 'Policy: retain all 45 required files. Permit only the 13 reviewed conditional files, with exact hashes.',
 'For PHP 8.2/8.3 with native Sodium absent, all 13 are required. With native Sodium present, all 13 must be absent.',
 'Other PHP versions/conditions are rejected. Partial fallback sets and extra autoloaded classes are rejected.',
 'The complete 3,337-file catalog is identity-only and is not the execution allowlist.',
 'Compatibility files declare functions/classes/constants and autoloaders; crypto functions are not invoked by the inspected bootstrap edges.',
 'Recursive require_once edges return to the already included autoload file. No plugin, theme, drop-in or post-SHORTINIT include is approved.', '',
 '| Core relative ID | Include parent:line | Condition | Raw/LF SHA-256 |', '| --- | --- | --- | --- |']
rows += ['| '+r['core_relative_id']+' | '+r['parent']+':'+','.join(map(str,r['lines']))+' | '+r['condition']+' | '+r['lf_sha256']+' |' for r in proof]
(docs / 'core-source-proof-r3.md').write_text('\n'.join(rows)+'\n')
print('PASS: ALL13_SOURCE_HASH_AND_PRE_SHORTINIT_INCLUDE_EDGES')
