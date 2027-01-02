"""One-window closed transfer only. Invoked via deployment/deploy-staging.sh."""
import fcntl
import os
from pathlib import Path
import re
import signal
import subprocess
import sys
import tarfile
import time

from candidate import CLOSED, STYLE
from journal import Swap, digest, pin, sync, GUARD_SHA
from proof import DENY, identity, require

HOME = Path("/home/u601262303")
ROOT = HOME / "domains/raspitajse.com/public_html/public_html_stage"
BASE = HOME / "deploy-tools/27611"
MARKER = HOME / "deploy-state/raspitajse-staging.commit"
SOURCE = "fc1edfb54c24fb7240ef904d1fb888a2e8744614"
OLD = "4340255ac3909ee3f3f83de864244e881c87f09c"
EXPECTED = "fb1bc2984633978ab0c035457c8da4c5c846db1c7702fe1c99a32a07a5a37cd3"
END = 1798872840
PATHS = ("wp-includes wp-admin wp-settings.php wp-load.php wp-blog-header.php "
         "index.php wp-login.php wp-content/mu-plugins/raspitajse-job-seo.php "
         "tools/private27610/guard.php tools/private27610/detail.php").split()
PATHS += ["wp-content/plugins/raspitajse-home/" + n for n in
          "coast.svg home.css raspitajse-home.php screen.php".split()]
PATHS += ["wp-content/plugins/raspitajse-job-search/" + n for n in
          "Preview.php Search.php WordPressReader.php jobs.css raspitajse-job-search.php view.php".split()]


def assemble(stream, target):
    files = {"wp-content/themes/demo/style.css": STYLE, "wp-config.php": CLOSED}
    with tarfile.open(fileobj=stream, mode="r|") as archive:
        for entry in archive:
            if entry.isdir():
                continue
            key = {"tools/private27610/guard.php": "wp-content/mu-plugins/guard.php",
                   "tools/private27610/detail.php": "wp-content/themes/demo/index.php"}.get(
                       entry.name, entry.name)
            require(entry.isreg() and key not in files)
            require(all(re.fullmatch(r"[A-Za-z0-9_.+-]+", n) and n not in (".", "..")
                        for n in key.split("/")))
            files[key] = archive.extractfile(entry).read()
    require(len(files) == 3342)
    require(digest("".join(f"{digest(files[k])}  ./{k}\n" for k in sorted(files)).encode()) == EXPECTED)
    for key, data in files.items():
        p = target / key
        p.parent.mkdir(parents=True, exist_ok=True)
        with p.open("xb") as f:
            f.write(data)
            f.flush()
            os.fchmod(f.fileno(), 0o600 if key == "wp-config.php" else 0o644)
            os.fsync(f.fileno())
        require(p.read_bytes() == data)
    for directory, _, _ in os.walk(target, topdown=False):
        if Path(directory) != target:
            os.chmod(directory, 0o755)
        sync(Path(directory))


def gate():
    require(time.time() < END)
    for p in (ROOT, BASE, MARKER):
        require(p.resolve(strict=True) == p and identity(p)[3] == os.getuid())
    require(identity(ROOT)[:2] == (2052, 308879935))
    require(identity(ROOT / DENY)[:2] == (2052, 307355036))
    require(digest((ROOT / DENY).read_bytes()) == GUARD_SHA)
    require(MARKER.read_text().strip() == OLD)
    for fd, name, ino in [(8, "owned-cron-runner", 308196999), (9, "runtime", 308184029)]:
        p = Path(f"/tmp/raspitajse-staging-{name}.lock")
        require(identity(p)[:2] == (2052, ino) and identity(p)[3] == os.getuid())
        require(os.path.samestat(p.lstat(), os.fstat(fd)))
        fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)


def current():
    def run(cmd):
        return digest(subprocess.check_output(cmd, cwd=ROOT))
    return [run(["find", ".", "-xdev", "-printf",
                 r"%p\0%y\0%m\0%U\0%G\0%s\0%T@\0%C@\0%i\0%n\0"]),
            run(["find", ".", "-xdev", "-type", "f", "-exec", "sha256sum", "-bz", "--", "{}", "+"])]


class Hosted(Swap):
    def __init__(self):
        gate()
        self.base = BASE
        self.root = ROOT
        self.private = BASE / "private"
        self.old = self.private / "old"
        self.new = self.private / "new"
        self.guard = self.root / DENY
        self.volumes = [self.root, self.old, self.new]


def reviewed(root):
    items = {}
    for folder, directories, files in os.walk(root):
        for name in directories + files:
            if name.lower() == DENY or not re.fullmatch(r"[A-Za-z0-9_.+-]+", name):
                p = Path(folder) / name
                if p != root / DENY:
                    items[str(p.relative_to(root))] = pin(p)
    require(sum(k.endswith("/.htaccess") for k in items) == 12 and len(items) == 93)
    return items


def transfer(tx, token, check, inject=lambda *_: None):
    pid = os.fork()
    if not pid:
        for sig in (signal.SIGHUP, signal.SIGTERM, signal.SIGINT):
            signal.signal(sig, signal.SIG_DFL)
        try:
            tx.execute(token, hook=inject)
            check()
        except BaseException:
            os._exit(2)
        os._exit(0)
    _, status = os.waitpid(pid, 0)
    if status:
        tx.execute(token, reverse=True)
        print("RESTORED", flush=True)
        raise RuntimeError("transfer failed")


def main():
    os.umask(0o077)
    mode = sys.argv[1]
    tx = Hosted()
    for sig in (signal.SIGHUP, signal.SIGTERM, signal.SIGINT):
        signal.signal(sig, signal.SIG_IGN)
    if mode == "restore":
        tx.execute(sys.argv[2], reverse=True)
        print("RESTORED")
        return
    require(mode in ("stage", "apply"))
    baseline = sys.argv[2:4]
    require(current() == baseline)
    if mode == "stage":
        for p in (tx.private, tx.old, tx.new):
            p.mkdir(mode=0o700)
        with subprocess.Popen(["git", "archive", SOURCE, "--", *PATHS], stdout=subprocess.PIPE) as proc:
            assemble(proc.stdout, tx.new)
            proc.stdout.read()
            require(proc.wait() == 0)
        print("CANDIDATE_OK", flush=True)
        token = tx.prepare(reviewed=reviewed(ROOT))
        require(current() == baseline and tx.load(token) == (0, "ready"))
        require(len(tx.plan["original"]) == 31263 + 4388 - 2)
        print("READY", token, len(tx.steps), flush=True)
    else:
        token = sys.argv[4]
        require(tx.load(token) == (0, "ready"))
        require(time.time() < END - 600)
        gate()
        transfer(tx, token, gate)
        print("CLOSED", EXPECTED, flush=True)


if __name__ == "__main__":
    try:
        main()
    except BaseException as exc:
        import traceback
        print("HALT", type(exc).__name__, [x.lineno for x in traceback.extract_tb(exc.__traceback__)])
        sys.exit(1)
