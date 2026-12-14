#!/usr/bin/env python3
"""Drive the Home updater only inside the disposable QEMU dual-boot fixture."""
import socket
import sys
import time
from pathlib import Path

serial_path = Path(sys.argv[1])
log_path = Path(sys.argv[2])
deadline = time.monotonic() + 600
sock = socket.socket(socket.AF_UNIX, socket.SOCK_STREAM)
while True:
    try:
        sock.connect(str(serial_path))
        break
    except (FileNotFoundError, ConnectionRefusedError):
        if time.monotonic() > deadline:
            raise SystemExit("QEMU serial socket did not become available")
        time.sleep(0.5)

sock.settimeout(1)
buffer = ""
stage = 0
completed = False
prompts = (
    ("Installed Home partition", "/dev/vda4\n"),
    ("EFI System Partition on /dev/vda", "/dev/vda1\n"),
    ("Type exactly UPDATE /dev/vda4", "UPDATE /dev/vda4\n"),
)
with log_path.open("w", encoding="utf-8") as log:
    while time.monotonic() < deadline:
        try:
            chunk = sock.recv(65536)
        except socket.timeout:
            continue
        if not chunk:
            break
        decoded = chunk.decode("utf-8", "replace")
        log.write(decoded)
        log.flush()
        buffer = (buffer + decoded)[-30000:]
        if "Home update stopped:" in buffer or "Kernel panic" in buffer:
            raise SystemExit("Updater failed; inspect serial log")
        if stage < len(prompts) and prompts[stage][0] in buffer:
            sock.sendall(prompts[stage][1].encode())
            stage += 1
            buffer = ""
        if "Home system refresh complete." in buffer:
            print("SIMULATED_UPGRADE_PASS")
            completed = True
            break
    else:
        raise SystemExit("Timed out waiting for updater completion")
if not completed:
    raise SystemExit(f"Updater stopped before completion (stage {stage})")
