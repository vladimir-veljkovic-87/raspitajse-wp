"""Disposable rehearsal only. No host inputs, credentials or deployment mode."""
import hashlib
import os
from pathlib import Path
from tempfile import TemporaryDirectory

if not Path('/.dockerenv').exists() or os.listdir('/sys/class/net') != ['lo'] or not __debug__:
    raise SystemExit('require isolated Docker and assertions')

def stamp(p):
    s = p.lstat()
    assert p.is_file() and not p.is_symlink() and s.st_nlink == 1
    return (s.st_dev, s.st_ino, s.st_uid, s.st_mode, hashlib.sha256(p.read_bytes()).digest())

def rehearse(case):
    with TemporaryDirectory() as root:
        base = Path(root)
        web = base / 'web'
        safe = base / 'private'
        web.mkdir()
        safe.mkdir(mode=0o700)
        deny = web / '.htaccess'
        deny.write_text('RewriteEngine On\nRewriteRule ^ - [F,L]\n')
        block = stamp(deny)
        paths = [web / 'wp-content/plugins/litespeed-cache/litespeed-cache.php',
                 web / 'wp-content/object-cache.php']
        for p in paths:
            p.parent.mkdir(parents=True, exist_ok=True)
            p.write_text('synthetic ' + p.name)
            p.chmod(0o644)
        originals = {p: stamp(p) for p in paths}
        if case == 'symlink':
            paths[0].unlink()
            paths[0].symlink_to(deny)
        if case == 'collision':
            (safe / paths[0].name).write_text('occupied')
        moved = []
        outcome = 'refused'
        try:
            for p in paths:
                assert stamp(deny) == block and stamp(p) == originals[p]
                saved = safe / p.name
                assert not os.path.lexists(saved)
                p.rename(saved)  # single process, private synthetic workspace
                moved.append((p, saved))
                assert stamp(saved) == originals[p]
                if case == 'interrupt':
                    raise InterruptedError
            if case == 'regenerated':
                paths[1].write_text('unexpected')
            assert not any(os.path.lexists(p) for p in paths)
            outcome = 'quarantined'
        except (AssertionError, InterruptedError):
            pass
        assert (outcome == 'quarantined') == (case == 'normal')
        for p, saved in reversed(moved):
            assert stamp(deny) == block and stamp(saved) == originals[p]
            if os.path.lexists(p):
                assert case == 'regenerated' and p.read_text() == 'unexpected'
                outcome = 'hold'
                break
            saved.rename(p)
            assert stamp(p) == originals[p]
        if case == 'regenerated':
            assert outcome == 'hold' and len(list(safe.iterdir())) == 2
        elif case == 'symlink':
            assert not moved and paths[0].is_symlink()
        else:
            assert all(stamp(p) == originals[p] for p in paths)
        assert stamp(deny) == block
        print('PASS', case, outcome, 'web deny preserved')

for scenario in ('normal','interrupt','symlink','collision','regenerated'):
    rehearse(scenario)
