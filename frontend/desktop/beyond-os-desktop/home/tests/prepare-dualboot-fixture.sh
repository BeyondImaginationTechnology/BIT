#!/usr/bin/env bash
# Create a disposable QEMU-only disk with EFI, Windows-like, and Home partitions.
set -euo pipefail

fixture_dir=$(realpath -m "${1:?fixture directory required}")
root_image=$(realpath "${2:?Home rootfs.ext2 required}")
case "$fixture_dir" in
  */test-fixtures) ;;
  *) echo 'Fixture directory must end in /test-fixtures' >&2; exit 1 ;;
esac
[[ -f "$root_image" ]] || { echo 'Home root image is missing' >&2; exit 1; }
mkdir -p "$fixture_dir"
disk_image="$fixture_dir/simulated-dualboot.img"
[[ ! -e "$disk_image" ]] || { echo 'Fixture already exists; refusing to overwrite it' >&2; exit 1; }
qemu-img create -f raw "$disk_image" 16G
loop_device=$(sudo /sbin/losetup --find --show --partscan "$disk_image")
cleanup() {
  sudo umount "$fixture_dir/efi" "$fixture_dir/windows" "$fixture_dir/home" 2>/dev/null || true
  sudo /sbin/losetup -d "$loop_device" 2>/dev/null || true
}
trap cleanup EXIT

cat <<'PARTITIONS' | sudo /sbin/sfdisk --wipe always "$loop_device"
label: gpt
size=256M, type=c12a7328-f81f-11d2-ba4b-00a0c93ec93b, name="EFI"
size=128M, type=e3c9e316-0b5c-4db8-817d-f92df00215ae, name="Microsoft reserved"
size=2048M, type=ebd0a0a2-b9e5-4433-87c0-68b6b72699c7, name="Windows sentinel"
type=0fc63daf-8483-4772-8e79-3d69d8477de4, name="BIT OS Home"
PARTITIONS
sudo /sbin/blockdev --rereadpt "$loop_device" || true
sudo /usr/bin/udevadm settle
efi="${loop_device}p1"
windows="${loop_device}p3"
home="${loop_device}p4"
for part in "$efi" "$windows" "$home"; do [[ -b "$part" ]] || { echo "Missing $part" >&2; exit 1; }; done
sudo /sbin/mkfs.vfat -F 32 -n EFI_TEST "$efi"
sudo /sbin/mkfs.vfat -F 32 -n WIN_TEST "$windows"
sudo dd if="$root_image" of="$home" bs=16M conv=fsync status=none
sudo /sbin/e2fsck -pf "$home" || [[ $? -eq 1 ]]
sudo /sbin/resize2fs "$home"

mkdir -p "$fixture_dir/efi" "$fixture_dir/windows" "$fixture_dir/home"
sudo mount "$efi" "$fixture_dir/efi"
sudo mkdir -p "$fixture_dir/efi/EFI/Microsoft/Boot" "$fixture_dir/efi/EFI/BITOS/Home"
printf 'MICROSOFT-EFI-SENTINEL\n' | sudo tee "$fixture_dir/efi/EFI/Microsoft/Boot/bootmgfw.efi" >/dev/null
printf 'OLD-HOME-EFI-SENTINEL\n' | sudo tee "$fixture_dir/efi/EFI/BITOS/Home/grub.cfg" >/dev/null
sudo umount "$fixture_dir/efi"
sudo mount "$windows" "$fixture_dir/windows"
printf 'WINDOWS-PARTITION-SENTINEL\n' | sudo tee "$fixture_dir/windows/KEEP-WINDOWS.txt" >/dev/null
sudo umount "$fixture_dir/windows"
sudo mount -o ro "$home" "$fixture_dir/home"
grep -Fq 'NAME="Beyond OS Home Edition"' "$fixture_dir/home/etc/os-release"
sudo umount "$fixture_dir/home"
sudo sync
printf 'Prepared %s with EFI p1, Microsoft reserved p2, Windows data p3, Home p4.\n' "$disk_image"
