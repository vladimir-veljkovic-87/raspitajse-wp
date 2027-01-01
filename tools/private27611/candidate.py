"""Assemble closed C3 code from the pinned Git archive. Never run WordPress."""
from hashlib import sha256
from pathlib import Path
import tarfile
from proof import manifest, require

KIT = Path(__file__).parent
# No real config or database. Keep wp-load from searching above the fixed root.
CLOSED = b"<?php\nhttp_response_code(403);\nexit;\n"
STYLE = b"/*\nTheme Name: Private Demo\nVersion: 1.0\n*/\n"


def build(target):
    expected = manifest()
    files = {}
    with tarfile.open("/input.tar", "r:") as archive:
        for entry in archive:
            if entry.isdir():
                continue
            name = entry.name
            if name == "tools/private27610/guard.php":
                name = "wp-content/mu-plugins/guard.php"
            elif name == "tools/private27610/detail.php":
                name = "wp-content/themes/demo/index.php"
            require(entry.isreg() and name in expected and name not in files)
            files[name] = archive.extractfile(entry).read()
    files["wp-content/themes/demo/style.css"] = STYLE
    require(files.keys() == expected.keys())
    for name, data in files.items():
        require(sha256(data).hexdigest() == expected[name])
    files["wp-config.php"] = CLOSED
    rows = bytearray()
    for name in sorted(files):
        p = target / name
        p.parent.mkdir(parents=True, exist_ok=True)
        with p.open("xb") as out:
            out.write(files[name])
        p.chmod(0o644)
        rows.extend(f"{sha256(p.read_bytes()).hexdigest()}  ./{name}\n".encode())
    digest = sha256(rows).hexdigest()
    print("CLOSED_C3", len(files), digest, flush=True)
    require(digest == (KIT / "hosting.sha256").read_text().split()[0])
    return rows
