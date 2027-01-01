"""Two independent offline containers sharing only a disposable local volume."""
from pathlib import Path
import os
import signal
import sys

from candidate import build, CLOSED
from journal import Swap, digest, require
from test_c3 import FIXTURE
from journal import worker

os.umask(0o077)
base = Path("/tmp/c3-restart")
if sys.argv[1:] == ["start"]:
    base.mkdir()
    s = Swap(base)
    for d in (s.root, s.private, s.old, s.new):
        d.mkdir()
    s.guard.write_bytes(FIXTURE)
    for p in ("wp-config.php", "index.php"):
        (s.root / p).write_bytes(b"original")
    rows = build(s.new)
    require((s.new / "wp-config.php").read_bytes() == CLOSED)
    token = s.prepare(digest(FIXTURE))
    require(worker(base, token, False, "rename", 5) == -signal.SIGKILL)
    print("TOKEN", token)
    print("ROWS", rows.hex())
else:
    s = Swap(base)
    require(len(sys.argv) == 2)
    s.execute(sys.argv[1], True)
    require(s.load(sys.argv[1]) == (0, "restored"))
    require((s.root / "wp-config.php").read_bytes() == b"original")
    print("PASS fresh container recovered after rename before fsync")
