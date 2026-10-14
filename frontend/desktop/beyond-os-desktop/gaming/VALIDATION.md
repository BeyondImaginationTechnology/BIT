# Gaming 0.1 source-image validation

Validated on 2026-10-07 from the GCP build VM `bit-os-core-test-a`.

| Check | Result |
| --- | --- |
| Build profile | `gaming` |
| Kernel image | `bzImage`, 6.4 MiB |
| Root filesystem | `rootfs.ext2`, 512 MiB |
| Root filesystem label | `BEYOND_GAMING` |
| Gaming executable | `/usr/bin/beyond-gaming` exists and is executable in the target filesystem |
| OS identity | `Beyond Imagination OS Gaming Edition`, `BIT OS Gaming v0.1 (Development Preview)` |
| Build identifier | `gaming-0.1-dev.1` |

The generated `SHA256SUMS` manifest:

```text
b5d74817b5e88fa7b9465304db5a64fe25a70e6cf0edbbeb8ac633b467afb8aa  bzImage
1c3e5b26111b1ac46f1064c4a409fb5413d024570853e57155ca847573b56333  rootfs.ext2
```

The source-image build completed successfully.

## Gaming 0.1 installer media validation

Validated on 2026-10-14 from the GCP build VM `bit-os-core-test-a`.

| Media | Size | Status |
| --- | --- | --- |
| `bitGamingos.iso` | 82.8 MiB | UEFI live & installer ISO |
| `bit-os-gaming-0.1-installer.img` | 2.03 GiB | GPT partition table USB image |
| `bitGamingos.iso.gz` | 41 MiB | Gzip compressed (-1) candidate |
| `bit-os-gaming-0.1-installer.img.gz` | 58 MiB | Gzip compressed (-1) candidate |

The release candidate `SHA256SUMS`:

```text
49e9958125551926d833cf3cdb215ba1103cacf7a2f72507a813cfe220d58fbe  bitGamingos.iso.gz
3f366b25279899ec7482b650697cc93c20734126d3138b5f1e3530145560525e  bit-os-gaming-0.1-installer.img.gz
```

Installer media compression, integrity check (`gzip -t`), and checksum validation passed.

