"""Exercise identity and startup overrides in a disposable target tree.
Usage: python3 tests/post-build-test.py [path-to-bash]
"""
import shutil
import subprocess
import sys
import tempfile
from pathlib import Path

root = Path(__file__).resolve().parents[1]
bash = sys.argv[1] if len(sys.argv) > 1 else "bash"
with tempfile.TemporaryDirectory(prefix="beyond-home-hook-") as temporary:
    target = Path(temporary)
    shutil.copytree(root / "overlay", target, dirs_exist_ok=True)
    (target / "usr/lib").mkdir(parents=True, exist_ok=True)
    (target / "etc/os-release").write_text('ID=old-system\n')
    (target / "usr/lib/os-release").write_text('ID=old-system\n')
    (target / "etc/sudoers").write_text('root ALL=(ALL) ALL\n')
    (target / "etc/init.d/S40xorg").write_text("legacy display startup\n")
    subprocess.run([bash, (root / "board/x86_64/post-build.sh").as_posix(),
                    target.as_posix()], check=True)
    identity = (target / "etc/os-release").read_text()
    assert 'ID=beyond-os\n' in identity
    assert 'PRETTY_NAME="BIT OS Home v0.2 (Development Candidate)"' in identity
    assert (target / "usr/lib/os-release").read_text() == identity
    assert not (target / "etc/init.d/S40xorg").exists()
    assert (target / "etc/init.d/S99beyond-home").exists()
    assert (target / "usr/bin/beyond-update").stat().st_mode & 0o111
    assert (target / "etc/beyond-home-release").read_text().startswith("VERSION=")
    assert (target / "etc/resolv.conf").is_symlink()
    assert (target / "etc/resolv.conf").readlink().as_posix() == "/run/NetworkManager/resolv.conf"
    assert "# BIT OS Home local controls" in (target / "etc/sudoers").read_text()
    assert (target / "home/home/Documents/Welcome.txt").exists()
    assert (target / "etc/issue").read_text().startswith("BIT OS Home v0.2")
print("PASS: target identity, single display startup, admin controls, DNS, and welcome document")
