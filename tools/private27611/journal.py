"""Linux offline C3 transaction. No CLI accepting live paths or site credentials."""
import fcntl
import subprocess
import sys
import json
import re
import os
import tempfile
from contextlib import contextmanager
from hashlib import sha256
from pathlib import Path

from proof import DENY, fingerprint, identity, rename, require, tree

FLAGS = os.O_DIRECTORY | os.O_RDONLY | os.O_NOFOLLOW
GUARD_SHA = "de624218611dfa0133e4c6b100f4bab351a06d599d295caff168780508cbad18"


def digest(data):
    return sha256(data).hexdigest()


def encode(data):
    return json.dumps(data, sort_keys=True, separators=(",", ":")).encode()


def pin(p):
    return digest(repr(fingerprint(p)).encode())


def inventory(folder, original_exceptions=None):
    """Only pre-reviewed, pinned original descendants may depart from strict naming."""
    if not original_exceptions:
        return {str(k): digest(repr(v).encode()) for k, v in tree(folder, folder / DENY).items()}
    result = {}
    device = identity(folder)[0]

    def visit(directory):
        for path in directory.iterdir():
            if path == folder / DENY:
                continue
            name = path.name
            key = str(path.relative_to(folder))
            require(identity(path)[0] == device)
            require(not any(ord(c) < 32 or ord(c) == 127 for c in name))
            require(name.lower() not in (".user.ini", "php.ini"))
            value = pin(path)
            if name.lower() == DENY or not re.fullmatch(r"[A-Za-z0-9_.+-]+", name):
                require(directory != folder and original_exceptions.get(key) == value)
                if name.lower() == DENY:
                    require(path.is_file())
            result[key] = value
            if path.is_dir():
                visit(path)

    visit(folder)
    return result


def publish(directory, name, value):
    raw = encode(value)
    fd, tmp = tempfile.mkstemp(dir=directory, prefix=".pending-")
    with os.fdopen(fd, "wb") as out:
        out.write(raw)
        out.flush()
        os.fsync(fd)
    os.replace(tmp, directory / name)
    sync(directory)
    return digest(raw)


def sync(directory):
    fd = os.open(directory, FLAGS)
    try:
        os.fsync(fd)
    finally:
        os.close(fd)


def checked_read(p):
    identity(p)
    require(p.is_file() and p.stat().st_mode & 0o777 == 0o600)
    return p.read_bytes()


class Swap:
    def __init__(self, base):
        require(base.parent == Path("/tmp") and base.name.startswith("c3-"))
        require(base.resolve(strict=True) == base)
        self.base = base
        self.root = base / "fixed"
        self.private = base / "private"
        self.old = self.private / "old"
        self.new = self.private / "new"
        self.guard = self.root / DENY
        self.volumes = [self.root, self.old, self.new]

    @contextmanager
    def locked(self):
        fd = os.open(self.base, FLAGS)
        try:
            fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
            yield
        finally:
            os.close(fd)

    def pins(self):
        paths = [self.base, self.private, *self.volumes, self.guard]
        require(len({identity(p)[0] for p in paths}) == 1)
        require(self.guard.is_file() and self.private.stat().st_mode & 0o777 == 0o700)
        require(not any(os.path.lexists(d / DENY) for d in (self.old, self.new)))
        return [pin(p) for p in paths]

    def prepare(self, approved_guard=GUARD_SHA, reviewed=None):
        with self.locked():
            pins = self.pins()
            require(digest(self.guard.read_bytes()) == approved_guard)
            require(set(self.private.iterdir()) == {self.old, self.new})
            require(not list(self.old.iterdir()))
            reviewed = dict(reviewed or {})
            original = inventory(self.root, reviewed)
            require(all("/" in k and original.get(k) == v for k, v in reviewed.items()))
            plan = dict(pins=pins, original=original, reviewed=reviewed,
                        candidate=inventory(self.new))
            require(plan["original"] and plan["candidate"])
            for directory in (*self.volumes, self.private, self.base):
                sync(directory)
            token = publish(self.private, "plan", plan)
            self.record(token, 0, 0, "ready")
            return token

    def record(self, token, start, end, phase):
        body = [token, start, end, phase]
        publish(self.private, "cursor", [body, digest(encode(body))])

    def load(self, token):
        identity(self.private)
        raw = checked_read(self.private / "plan")
        require(digest(raw) == token)
        self.plan = json.loads(raw)
        require(self.pins() == self.plan["pins"])
        self.steps = []
        # Config departs last and arrives first, also in reverse.
        for key, src, dst in (("original", 0, 1), ("candidate", 2, 0)):
            names = [n for n in self.plan[key] if "/" not in n]
            require("wp-config.php" in names)
            names.remove("wp-config.php")
            names.insert(len(names) if src == 0 else 0, "wp-config.php")
            self.steps.extend((src, dst, n) for n in names)
        body, checksum = json.loads(checked_read(self.private / "cursor"))
        require(digest(encode(body)) == checksum and body[0] == token)
        _, a, b, phase = body
        require(0 <= min(a, b) <= max(a, b) <= len(self.steps))
        require((a == b and phase in ("ready", "done", "closed", "restored"))
                or (abs(a-b) == 1 and phase == "intent"))
        actual = [inventory(p, self.plan["reviewed"] if p != self.new else None)
                  for p in self.volumes]
        matches = [i for i in {a, b} if actual == self.layout(i)]
        require(len(matches) == 1)
        return matches[0], phase

    def layout(self, index):
        state = [{}, {}, {}]
        for i, (src, dst, name) in enumerate(self.steps):
            ref = self.plan["original" if src == 0 else "candidate"]
            for key, value in ref.items():
                if key.split("/", 1)[0] == name:
                    state[dst if i < index else src][key] = value
        return state

    def check(self, index):
        require(self.pins() == self.plan["pins"])
        for folder, expected in zip(self.volumes, self.layout(index)):
            names = {n for n in expected if "/" not in n}
            require(set(os.listdir(folder)) == names | ({DENY} if folder == self.root else set()))
            require(all(pin(folder / n) == expected[n] for n in names))

    def move(self, token, a, b, hook):
        self.check(a)
        src, dst, name = self.steps[min(a, b)]
        if b < a:
            src, dst = dst, src
        self.record(token, a, b, "intent")
        hook("intent", a)
        self.check(a)
        s, d = self.volumes[src], self.volumes[dst]
        first = os.open(s, FLAGS)
        try:
            second = os.open(d, FLAGS)
            try:
                for fd, path in ((first, s), (second, d)):
                    require(os.path.samestat(os.fstat(fd), path.lstat()))
                self.check(a)
                key = os.fsencode(name)
                if rename(first, key, second, key, 1) != 0:
                    raise OSError("exclusive rename failed")
                hook("rename", a)
                os.fsync(first)
                hook("sync-source", a)
                os.fsync(second)
                hook("sync-target", a)
            finally:
                os.close(second)
        finally:
            os.close(first)
        self.check(b)
        self.record(token, b, b, "done")
        hook("done", a)

    def execute(self, token, reverse=False, hook=lambda *_: None):
        with self.locked():
            index, phase = self.load(token)
            require(reverse or (index == 0 and phase == "ready"))
            for path in self.volumes:
                sync(path)
            goal = 0 if reverse else len(self.steps)
            while index != goal:
                nxt = index - 1 if reverse else index + 1
                self.move(token, index, nxt, hook)
                index = nxt
            require(self.load(token)[0] == goal)
            self.record(token, goal, goal, "restored" if reverse else "closed")


def worker(base, token, reverse=False, point="-", index=-1):
    return subprocess.run([sys.executable, "-B", str(Path(__file__).resolve()), "worker",
                           str(base), token, str(int(reverse)), point, str(index)],
                          check=False).returncode


def supervise(base, token, point="-", index=-1):
    rc = worker(base, token, False, point, index)
    if rc:
        require(worker(base, token, True) == 0)
    return rc


if __name__ == "__main__":
    import signal
    os.umask(0o077)
    require(sys.argv[1:2] == ["worker"])
    _, _, base, token, reverse, point, index = sys.argv

    def interrupt(event, step):
        if event == point and step == int(index):
            os.kill(os.getpid(), signal.SIGKILL)

    Swap(Path(base)).execute(token, bool(int(reverse)), interrupt)
