from pathlib import Path
import tempfile

base = Path(__file__).parent
ns = {'__name__': 'verification_test'}
exec((base / 'inventory.py').read_text().split("if __name__ == '__main__':")[0] + '\n' + (base / 'transaction.py').read_text() + '\n' + (base / 'verify-components.py').read_text(), ns)
with tempfile.TemporaryDirectory() as directory:
    root = Path(directory)
    for name in ['plugins', 'themes', 'mu-plugins']:
        (root / 'wp-content' / name).mkdir(parents=True)
    target = root / 'wp-content/mu-plugins/owned.php'
    target.write_text('<?php exit(99);')
    accepted = dict(fingerprint='accepted', components=[dict(id='mu__owned_php', kind='mu', file_count=1, fingerprint=ns['tree_digest']([target], root))])
    assert ns['verify_accepted_components'](root, accepted) == accepted
    for case in ['change', 'add', 'missing', 'dropin']:
        target.write_text('<?php exit(99);')
        extra = None
        if case == 'change': target.write_text('changed')
        if case == 'missing': target.unlink()
        if case in ['add', 'dropin']:
            extra = root / ('wp-content/mu-plugins/new.php' if case == 'add' else 'wp-content/db.php')
            extra.write_text('not executed')
        try:
            ns['verify_accepted_components'](root, accepted)
        except ns['Boundary'] as error:
            assert str(error) == 'COMPONENT_DRIFT'
        else:
            raise AssertionError(case)
        if extra: extra.unlink()
print('PASS: ACCEPTED_FINGERPRINT_RECHECK_WITHOUT_METADATA_REINVENTORY')
