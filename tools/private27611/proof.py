"""Linux simulation only. No operator-supplied destinations or real website."""
import ctypes
import hashlib
import os
from pathlib import Path
import re
import stat
import tempfile
import unittest

EXPECTED = "0fbc36ca43f475dba3f3a9bef6d32a010d7239971542845faec37bbe0fe5eff6"
DENY = ".htaccess"
rename = ctypes.CDLL(None, use_errno=True).renameat2
rename.argtypes = [ctypes.c_int, ctypes.c_char_p, ctypes.c_int, ctypes.c_char_p, ctypes.c_uint]


def require(condition):
    if not condition:
        raise RuntimeError("halt: invariant failed")


def manifest():
    raw = Path("/manifest").read_bytes()
    require(hashlib.sha256(raw).hexdigest() == EXPECTED)
    entries = {}
    for line in raw.decode().splitlines():
        digest, name = line.split("  ./")
        require(re.fullmatch("[0-9a-f]{64}", digest) and name not in entries)
        require(all(part not in ("", ".", "..") for part in name.split("/")))
        entries[name] = digest
    require(len(entries) == 3342)
    del entries["wp-config.php"]  # lab bootstrap, never transferred
    print("PASS manifest 3342, layout 3341", flush=True)
    return entries


def identity(path):
    s = path.lstat()
    require(stat.S_ISDIR(s.st_mode) or (stat.S_ISREG(s.st_mode) and s.st_nlink == 1))
    return s.st_dev, s.st_ino, s.st_mode, s.st_uid, s.st_gid


def fingerprint(path):
    key = identity(path)
    if path.is_dir():
        return key
    return key, path.stat().st_mtime_ns, hashlib.sha256(path.read_bytes()).digest()


def tree(directory, guard=None):
    result = {}
    def visit(folder):
        for path in folder.iterdir():
            if path == guard:
                continue
            require(path.name != DENY and path.name not in (".user.ini", "php.ini"))
            require(re.fullmatch(r"[A-Za-z0-9_.+-]+", path.name))
            require(path.lstat().st_dev == directory.stat().st_dev)
            result[path.relative_to(directory)] = fingerprint(path)
            if path.is_dir():
                visit(path)
    visit(directory)
    return result


class Trial:
    def __init__(self, base):
        self.parent = base / "model"
        self.root = self.parent / "fixed"
        self.vault = base / "private"
        self.old = self.vault / "old"
        self.new = self.vault / "new"
        for directory in (self.parent, self.root, self.vault, self.old, self.new):
            directory.mkdir(mode=0o700)
        self.guard = self.root / DENY
        self.guard.write_bytes(b"synthetic 27512 deny all\n")
        self.pre = self.parent / "parent-sentinel"
        self.pre.write_bytes(b"parent")
        self.db = [self.vault / name for name in ("source.db", "candidate.db")]
        for path in self.db:
            path.write_text(path.name)
        for name in ("index.php", "wp-admin/old", "wp-content/uploads/example", "wp-config.php",
                     ".marker", "wp-includes/version.php"):
            f = self.root / name
            f.parent.mkdir(parents=True, exist_ok=True)
            f.write_bytes(b"old fixture")
        for name, digest in ITEMS.items():
            f = self.new / name
            f.parent.mkdir(parents=True, exist_ok=True)
            f.write_text(digest)  # placeholders, not PHP or private files
        self.pins = {p: fingerprint(p) for p in (self.parent, self.root, self.vault,
                     self.old, self.new, self.guard, self.pre, *self.db)}
        self.original = {p.name:fingerprint(p) for p in self.root.iterdir() if p != self.guard}
        self.candidate = {p.name:fingerprint(p) for p in self.new.iterdir()}
        self.contents = tree(self.new)
        self.old_contents = tree(self.root,self.guard)
        self.opened = False  # separate, initially closed simulated entry gate

    def boundary(self):
        for path, pin in self.pins.items():
            require(fingerprint(path) == pin)
        require(set(self.parent.iterdir()) == {self.pre,self.root})
        require(not self.opened)
        old_live, new_live = [], []
        for src, ref, live in [(self.old,self.original,old_live),(self.new,self.candidate,new_live)]:
            require({p.name for p in src.iterdir()} <= ref.keys())
            for name, pin in ref.items():
                p = src / name
                if not os.path.lexists(p):
                    live.append(name)
                    p = self.root / name
                require(fingerprint(p) == pin)
        require(not (old_live and new_live))
        require({p.name for p in self.root.iterdir()} == {DENY,*old_live,*new_live})
        return old_live, new_live

    def move(self, src, dest, name):
        self.boundary()
        require(name != DENY and '/' not in name and name not in ('.','..'))
        flags = os.O_DIRECTORY | os.O_NOFOLLOW | os.O_RDONLY
        a = os.open(src, flags)
        try:
            b = os.open(dest, flags)
            try:
                for fd,path in [(a,src),(b,dest)]:
                    require(os.fstat(fd).st_ino == self.pins[path][1])
                key = os.fsencode(name)
                if rename(a,key,b,key,1) != 0:  # RENAME_NOREPLACE
                    raise OSError(ctypes.get_errno(), "refused")
                os.fsync(a)
                os.fsync(b)
            finally:
                os.close(b)
        finally:
            os.close(a)
        self.boundary()

    def steps(self):
        self.boundary()
        require(tree(self.new) == self.contents)
        require(tree(self.root,self.guard) == self.old_contents)
        for name in self.original:
            self.move(self.root,self.old,name)
            yield
        require(tree(self.old) == self.old_contents)
        for name in self.candidate:
            self.move(self.new,self.root,name)
            yield
        require(tree(self.root,self.guard) == self.contents)
        yield from self.restore()

    def restore(self):
        self.opened = False
        original_live, live = self.boundary()
        active = tree(self.root,self.guard)
        for src,expected,visible in [(self.new,self.contents,live),(self.old,self.old_contents,original_live)]:
            actual = tree(src)
            if visible:
                require(not (actual.keys() & active.keys()))
                actual.update(active)
            require(actual == expected)
        for name in live:
            self.move(self.root,self.new,name)
            yield
        for name in self.original:
            if (self.old / name).exists():
                self.move(self.old,self.root,name)
                yield
        require(self.boundary() == (list(self.original),[]))
        require(tree(self.new) == self.contents)
        require({p.relative_to(self.root):fingerprint(p) for p in self.root.rglob("*")
                 if p != self.guard} == self.old_contents)


class Proof(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory(dir="/tmp")
        self.addCleanup(tmp.cleanup)
        self.t = Trial(Path(tmp.name))

    def test_interruptions(self):
        t = self.t
        total = 2*(len(t.original)+len(t.candidate))
        for stop in range(total+1):
            child = os.fork()
            if not child:
                try:
                    if stop == 0:
                        os._exit(91)
                    for i,_ in enumerate(t.steps(),1):
                        if i == stop:
                            os._exit(91)
                except Exception:
                    os._exit(92)
                os._exit(93)
            self.assertEqual(os.waitstatus_to_exitcode(os.waitpid(child,0)[1]),91)
            list(t.restore())
        self.assertEqual(len(list(t.steps())),total)
        print("PASS interruptions including start:", total+1)

    def test_close(self):
        t = self.t
        steps = t.steps()
        for _ in range(len(t.original)+len(t.candidate)):
            next(steps)
        t.opened = True  # simulated loss of secondary restriction only
        with self.assertRaises(RuntimeError):
            t.boundary()
        list(t.restore())
        self.assertFalse(t.opened)

    def test_nested_drift(self):
        t = self.t
        extra = t.root/'wp-content'/'unexpected'
        extra.touch()
        with self.assertRaises(RuntimeError):
            next(t.steps())
        self.assertFalse(list(t.old.iterdir()))
        extra.unlink()
        steps = t.steps()
        for _ in t.original:
            next(steps)
        (t.old/'wp-admin'/'old').write_bytes(b'unexpected')
        with self.assertRaises(RuntimeError):
            list(t.restore())
        self.assertEqual(list(t.root.iterdir()),[t.guard])

    def test_refusals(self):
        t = self.t
        for name in ('..','../fixed','a/b',DENY):
            with self.assertRaises(RuntimeError):
                t.move(t.root,t.old,name)
        for path in (t.new/'unexpected', t.old/'index.php', t.root/'unplanned'):
            path.touch()
            with self.assertRaises(RuntimeError):
                t.boundary()
            path.unlink()
        for name in ('bad\nname','bad name','.user.ini',DENY):
            p=t.new/'wp-content'/name
            p.touch()
            with self.assertRaises(RuntimeError):
                next(t.steps())
            p.unlink()
        p=t.new/'wp-content'/'link'
        p.symlink_to(t.pre)
        with self.assertRaises(RuntimeError):
            next(t.steps())
        p.unlink()
        os.link(t.guard,p)
        with self.assertRaises(RuntimeError):
            t.boundary()
        p.unlink()
        for path in (t.root,t.guard,t.root/'index.php',t.new/'wp-admin'):
            other=t.vault/'held'
            path.rename(other)
            if other.is_dir():
                path.mkdir()
            else:
                path.write_bytes(other.read_bytes())
            with self.assertRaises(RuntimeError):
                t.boundary()
            path.rmdir() if path.is_dir() else path.unlink()
            other.rename(path)
        t.boundary()


if __name__ == '__main__':
    require(__debug__ and __file__ == '/proof.py' and os.listdir('/sys/class/net') == ['lo'])
    ITEMS = manifest()
    unittest.main(verbosity=2)
