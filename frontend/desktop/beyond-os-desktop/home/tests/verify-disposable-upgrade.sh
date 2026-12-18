#!/usr/bin/env bash
set -euo pipefail
fixture_dir=$(realpath "${1:?fixture directory required}")
case "$fixture_dir" in */test-fixtures) ;; *) exit 2 ;; esac
disk="$fixture_dir/simulated-dualboot.img"
[[ -f "$disk" ]] || exit 2
mount_dir=$(mktemp -d)
loop_device=$(sudo losetup --find --show --partscan "$disk")
cleanup() {
  for part in efi windows home; do sudo umount "$mount_dir/$part" 2>/dev/null || true; done
  sudo losetup -d "$loop_device" 2>/dev/null || true
  rmdir "$mount_dir"/{efi,windows,home} "$mount_dir" 2>/dev/null || true
}
trap cleanup EXIT
mkdir "$mount_dir"/{efi,windows,home}
sudo mount -o ro "${loop_device}p1" "$mount_dir/efi"
sudo mount -o ro "${loop_device}p3" "$mount_dir/windows"
sudo mount -o ro,noload "${loop_device}p4" "$mount_dir/home"
grep -Fxq 'MICROSOFT-EFI-SENTINEL' "$mount_dir/efi/EFI/Microsoft/Boot/bootmgfw.efi"
grep -Fxq 'WINDOWS-PARTITION-SENTINEL' "$mount_dir/windows/KEEP-WINDOWS.txt"
test -s "$mount_dir/efi/EFI/BITOS/Home/bzImage"
test -L "$mount_dir/home/usr/lib/dri/iris_dri.so"
sudo find "$mount_dir/home/home/home/Backups" -name system.tar.gz -size +0c | grep -q .
printf 'PASS: Windows and Microsoft EFI sentinels preserved; Home kernel, Iris and backup present\n'
