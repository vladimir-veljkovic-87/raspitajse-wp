"""Linux offline controller and failure injection. No PHP execution."""
import os
import signal
import tempfile
import unittest
from pathlib import Path

from candidate import build, CLOSED
from journal import Swap, digest, inventory, supervise, worker

FIXTURE = b"ErrorDocument 403 \"Staging maintenance 27512\"\nRewriteEngine On\nRewriteRule ^ - [F,L]\n"
CUTS = ("intent", "rename", "sync-source", "sync-target", "done")


class Tests(unittest.TestCase):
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
