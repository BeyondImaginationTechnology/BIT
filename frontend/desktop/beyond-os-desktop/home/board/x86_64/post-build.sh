#!/bin/sh
set -eu
target=$(realpath "$1")
[ "$target" != / ] || exit 1
[ -d "$target/etc" ] && [ -d "$target/usr" ] || exit 1
# Our session owns display :0. The upstream default would start a second server.
rm -f "$target/etc/init.d/S40xorg"
# Normalize executable modes even when the checkout originated on Windows.
chmod 0755 "$target/etc/init.d/S00beyond-live-runtime" "$target/etc/init.d/S01beyond-splash" "$target/etc/init.d/S99beyond-home" "$target/etc/init.d/S99beyond-network"
chmod 0755 "$target/usr/bin/beyond-session" "$target/usr/bin/beyond-user-session" "$target/usr/bin/beyond-xorg" "$target/usr/bin/bit-install-home" "$target/usr/bin/bit-upgrade-home" "$target/usr/bin/beyond-network-dhcp" "$target/usr/bin/beyond-update"
chmod 0755 "$target/usr/bin/bit-set-admin-password" "$target/usr/bin/bit-admin-setup" "$target/usr/bin/bit-codex" "$target/usr/bin/beyond-desktop-watchdog" "$target/usr/bin/beyond-home-session"
if ! grep -Fq '# BIT OS Home local controls' "$target/etc/sudoers"; then
    chmod u+w "$target/etc/sudoers"
    cat >> "$target/etc/sudoers" <<'EOF'

# BIT OS Home local controls
home ALL=(root) NOPASSWD: /sbin/poweroff, /sbin/reboot, /usr/bin/bit-set-admin-password
EOF
fi
chmod 0440 "$target/etc/sudoers"
# The skeleton may use a symlink; remove it inside the target before writing.
rm -f "$target/etc/os-release"
cat > "$target/etc/os-release" <<'EOF'
NAME="Beyond OS Home Edition"
PRETTY_NAME="BIT OS Home v0.2 (Development Candidate)"
ID=beyond-os
VERSION="0.2 (Development Candidate)"
VERSION_ID="0.2"
BUILD_ID="home-0.2-dev.1"
HOME_URL="https://beyondimagination.co.technology/"
EOF
install -d -m 0755 "$target/usr/lib" "$target/home/home/Documents" "$target/home/home/Media"
install -d -m 0700 "$target/etc/NetworkManager/system-connections"
# NetworkManager writes the active DNS servers here, including on the live USB.
# Buildroot's /run/resolv.conf target does not exist in this image.
ln -snf /run/NetworkManager/resolv.conf "$target/etc/resolv.conf"
rm -f "$target/usr/lib/os-release"
cp "$target/etc/os-release" "$target/usr/lib/os-release"
printf '%s\n' 'Welcome to BIT OS Home v0.2.' 'This VM development image is built from upstream Linux components.' > "$target/home/home/Documents/Welcome.txt"
printf '%s\n' 'BIT OS Home v0.2 (Development Candidate)' > "$target/etc/issue"
printf '%s\n' 'BIT OS Home v0.2 (Development Candidate)' > "$target/etc/motd"
