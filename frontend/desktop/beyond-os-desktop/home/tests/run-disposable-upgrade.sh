#!/usr/bin/env bash
set -euo pipefail

fixture_dir=$(realpath "${1:?fixture directory required}")
case "$fixture_dir" in */test-fixtures) ;; *) exit 2 ;; esac
usb="$fixture_dir/usb-upgrade-test.img"
disk="$fixture_dir/simulated-dualboot.img"
[[ -f "$usb" && -f "$disk" ]] || exit 2
mount_dir=$(mktemp -d)
loop_device=$(sudo losetup --find --show --partscan "$usb")
cleanup_mount() {
  sudo umount "$mount_dir" 2>/dev/null || true
  sudo losetup -d "$loop_device" 2>/dev/null || true
  rmdir "$mount_dir" 2>/dev/null || true
}
trap cleanup_mount EXIT
sudo mount "${loop_device}p1" "$mount_dir"
sudo sed -i 's/^set default="0"/set default="2"/' "$mount_dir/EFI/BOOT/grub.cfg"
grep -F 'set default="2"' "$mount_dir/EFI/BOOT/grub.cfg"
sudo umount "$mount_dir"
sudo mount "${loop_device}p2" "$mount_dir"
sudo install -m 0755 "$(dirname "$0")/../overlay/usr/bin/bit-upgrade-home" "$mount_dir/usr/bin/bit-upgrade-home"
sync
cleanup_mount
trap - EXIT

vars="$fixture_dir/OVMF_VARS-iris.fd"
cp /usr/share/OVMF/OVMF_VARS_4M.fd "$vars"
serial="$fixture_dir/updater-iris.sock"
log="$fixture_dir/updater-iris.log"
rm -f "$serial"
qemu-system-x86_64 -machine q35 -accel tcg -m 2048 -smp 2 \
  -drive if=pflash,format=raw,readonly=on,file=/usr/share/OVMF/OVMF_CODE_4M.fd \
  -drive if=pflash,format=raw,file="$vars" \
  -drive file="$disk",if=virtio,format=raw \
  -drive if=none,id=usb,file="$usb",format=raw,snapshot=on \
  -device qemu-xhci,id=xhci -device usb-storage,drive=usb,bootindex=1 \
  -serial "unix:$serial,server=on,wait=off" -display none -monitor none -no-reboot \
  > "$fixture_dir/qemu-updater-iris.log" 2>&1 &
qemu_pid=$!
trap 'kill "$qemu_pid" 2>/dev/null || true; wait "$qemu_pid" 2>/dev/null || true' EXIT
python3 "$(dirname "$0")/drive-simulated-upgrade.py" "$serial" "$log"
