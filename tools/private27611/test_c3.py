"""Linux offline controller and failure injection. No PHP execution."""
import os
import signal
import tempfile
import unittest
from pathlib import Path

from candidate import build, CLOSED
from journal import Swap, digest, inventory, pin, supervise, worker

FIXTURE = b"ErrorDocument 403 \"Staging maintenance 27512\"\nRewriteEngine On\nRewriteRule ^ - [F,L]\n"
CUTS = ("intent", "rename", "sync-source", "sync-target", "done")


class Tests(unittest.TestCase):
    def test_hosted(self):
        from host import assemble, transfer
        def kill(event, step):
            if event == "rename" and step == 2:
                os.kill(os.getpid(), signal.SIGKILL)
        def fail():
            raise RuntimeError()
        for check, hook in [(lambda: None, kill), (fail, lambda *_: None)]:
            tx = self.create()
            token = tx.prepare(digest(FIXTURE))
            with self.assertRaises(RuntimeError):
                transfer(tx, token, check, hook)
            self.assertEqual(tx.load(token), (0, "restored"))
        tx = self.create()
        for p in sorted(tx.new.rglob("*"), reverse=True):
            p.rmdir() if p.is_dir() else p.unlink()
        with open("/input.tar", "rb") as stream:
            assemble(stream, tx.new)
        token = tx.prepare(digest(FIXTURE))
        transfer(tx, token, lambda: None)
        self.assertEqual(tx.load(token)[1], "closed")
        tx.execute(token, reverse=True)
        self.assertEqual(tx.load(token), (0, "restored"))

    def create(self, full=False):
        temp = tempfile.TemporaryDirectory(prefix="c3-", dir="/tmp")
        self.addCleanup(temp.cleanup)
        b = Path(temp.name)
        s = Swap(b)
        for path in (s.root, s.private, s.old, s.new):
            path.mkdir(mode=0o700)
        s.guard.write_bytes(FIXTURE)
        (b / "untouched").write_bytes(b"outside")
        for key in ("wp-config.php", "index.php", "wp-content/uploads/file"):
            p = s.root / key
            p.parent.mkdir(parents=True, exist_ok=True)
            p.write_bytes(b"old")
        if full:
            data = build(s.new)
            (b / "manifest").write_bytes(data)
        else:
            (s.new / "wp-config.php").write_bytes(CLOSED)
            (s.new / "index.php").write_bytes(b"candidate")
            (s.new / "wp-content").mkdir()
            (s.new / "wp-content/jobs").write_bytes(b"new")
        return s

    def restored(self, s, token):
        self.assertEqual(Swap(s.base).load(token), (0, "restored"))
        self.assertEqual(s.guard.read_bytes(), FIXTURE)
        self.assertEqual((s.base / "untouched").read_bytes(), b"outside")

    def test_closed_release(self):
        s = self.create(True)
        with self.assertRaises(RuntimeError):
            s.prepare()  # synthetic guard cannot meet real identity
        token = s.prepare(digest(FIXTURE))
        self.assertEqual(supervise(s.base, token, "-", -1), 0)
        self.assertEqual(s.load(token), (12, "closed"))
        self.assertEqual((s.root / "wp-config.php").read_bytes(), CLOSED)
        self.assertEqual(worker(s.base, token, True), 0)
        self.restored(s, token)
        print("PASS real candidate round trip", flush=True)

    def test_process_loss(self):
        for point in CUTS:
            for i in range(6):
                s = self.create()
                token = s.prepare(digest(FIXTURE))
                self.assertEqual(supervise(s.base, token, point, i), -signal.SIGKILL)
                self.restored(s, token)
                s = self.create()
                token = s.prepare(digest(FIXTURE))
                s.execute(token)
                self.assertEqual(worker(s.base, token, True, point, 6-i), -signal.SIGKILL)
                self.assertEqual(worker(s.base, token, True), 0)
                self.restored(s, token)
        print("PASS 30 forward crashes with automatic rollback + 30 recovery crashes", flush=True)

    def test_reviewed_old_descendants(self):
        s = self.create()
        reviewed = {}
        for i in range(12):
            p = s.root / f"wp-content/sub{i}/.htaccess"
            p.parent.mkdir()
            p.write_bytes(b"Require all denied\n")
            reviewed[str(p.relative_to(s.root))] = pin(p)
        for i in range(81):
            p = s.root / f"wp-content/uploads/primer {i} (č).txt"
            p.write_bytes(b"fixture")
            reviewed[str(p.relative_to(s.root))] = pin(p)
        with self.assertRaises(RuntimeError):
            s.prepare(digest(FIXTURE))
        with self.assertRaises(RuntimeError):
            s.prepare(digest(FIXTURE), dict(reviewed, **{next(iter(reviewed)): "0"*64}))
        nested = s.new / "wp-content/.htaccess"
        nested.write_bytes(b"Require all denied\n")
        with self.assertRaises(RuntimeError):
            s.prepare(digest(FIXTURE), reviewed)
        nested.unlink()
        token = s.prepare(digest(FIXTURE), reviewed)
        self.assertEqual(supervise(s.base, token, "rename", 5), -signal.SIGKILL)
        self.restored(s, token)
        self.assertTrue(all(pin(s.root / k) == v for k, v in reviewed.items()))
        print("PASS 12 + 81 exact original-only pins, unapproved changes denied")

    def test_refusal(self):
        for defect in ("cursor", "plan", "guard", "inode", "collision", "data", "symlink"):
            s = self.create()
            token = s.prepare(digest(FIXTURE))
            s.execute(token)
            if defect in ("cursor", "plan"):
                (s.private / defect).write_bytes(b"damaged")
            elif defect == "guard":
                s.guard.write_bytes(b"changed")
            elif defect == "inode":
                s.guard.rename(s.base / "removed")
                s.guard.write_bytes(FIXTURE)
            elif defect == "collision":
                (s.new / "index.php").write_text("foreign")
            elif defect == "data":
                (s.old / "wp-content/uploads/file").write_bytes(b"modified")
            else:
                (s.new / "foreign").symlink_to(s.base / "untouched")
            before = inventory(s.root)
            with self.assertRaises((RuntimeError, ValueError)):
                Swap(s.base).execute(token, True)
            self.assertEqual(inventory(s.root), before)
        s = self.create()
        token = s.prepare(digest(FIXTURE))
        with s.locked(), self.assertRaises(BlockingIOError):
            Swap(s.base).execute(token)
        with self.assertRaises(RuntimeError):
            s.execute("0"*64)
        s.execute(token, True)
        s.execute(token, True)
        self.restored(s, token)
        print("PASS corrupt state, identity, collision, drift, link, lock, pin, idempotency")


if __name__ == "__main__":
    os.umask(0o077)
    unittest.main(verbosity=2)
