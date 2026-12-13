# Multi-edition installation audit

## Intended first set

Core, Gaming, Creator, and Home need separate Linux root partitions and may
share one EFI System Partition. An existing Home root partition must not be
selected as the target of another edition. The installer has a separate,
explicit whole-disk erase mode; that mode is unsuitable for adding an edition
beside Windows or another BIT OS installation.

| Edition | Build source | Installed EFI directory | Current evidence |
| --- | --- | --- | --- |
| Core | core/ | EFI/BITOS/Core | Historical QEMU installation matrix passed; this source patch has not been rebuilt. |
| Gaming | core/ with BEYOND_FLAVOUR=gaming | EFI/BITOS/Gaming | Image and installer media were built; installed boot is unverified. |
| Creator | core/ with BEYOND_FLAVOUR=creator | EFI/BITOS/Creator | Source image was built; installer media and boot are unverified. |
| Home | home/ | EFI/BITOS/Home | Older build reached a physical desktop through manual GRUB commands; this source patch has not been rebuilt. |

The EFI paths above are source changes. They prevent new installations of one
edition from overwriting the loader, kernel, and menu of another edition on a
shared EFI partition. Existing legacy EFI/BITOS files and UEFI entries are not
migrated automatically.

## Required validation before a multi-edition physical install

1. Build each edition in a separate Linux build directory. Record source
   revision, Buildroot configuration, kernel configuration, and SHA-256 hashes.
2. For each new image, boot the ISO and USB installer in UEFI QEMU with a
   disposable target disk. Check the GRUB menu, input, desktop, network, and
   shutdown. Creator and Gaming need their own runtime feature checks.
3. Create a disposable GPT disk with one EFI partition, a Windows-like data
   partition marker, and four empty Linux partitions. Install each edition
   through selected-partition mode. After every installation, boot all editions
   already present without installer media and verify their root PARTUUIDs.
   Confirm the EFI contents outside the selected edition directory are
   unchanged.
4. Verify NVRAM boot entries, boot order, and the ability to select each
   edition. Test a missing or corrupt edition configuration without modifying
   the other entries.
5. On the Dell, first inspect available partition space, EFI free space,
   Secure Boot state, Windows boot, and BitLocker recovery readiness. Measure
   Home input latency and inspect X.Org, kernel, CPU, and memory logs before
   assuming the source changes resolve the reported freezes.

Sentinel and Cyber are later validation targets. Their installation paths must
pass the same coexistence matrix before joining the physical setup.

## Local audit limits

This Windows workspace has no WSL distribution, QEMU/OVMF build environment, or
fresh installer images. Syntax and source checks can run locally; image,
installation, graphics, and hardware behavior require a Linux test host and
disposable disks.
