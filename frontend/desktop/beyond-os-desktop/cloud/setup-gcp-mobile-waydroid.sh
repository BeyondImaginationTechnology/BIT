#!/usr/bin/env bash
# =============================================================================
# BIT OS Mobile 0.1 — Native Mobile Linux (Wayland + Phosh) + Waydroid (GAPPS)
# Target Host: GCP VM `bit-os-core-test-a` (10.188.0.3, northamerica-northeast2-a)
#
# Usage on the GCP VM (`bit-os-core-test-a`):
#   sudo bash setup-gcp-mobile-waydroid.sh install    # 1. Install Phosh + Waydroid + GAPPS + Switcher
#   sudo bash setup-gcp-mobile-waydroid.sh start      # 2. Switch :5900/:6080 to Mobile OS + Android
#   sudo bash setup-gcp-mobile-waydroid.sh certify    # 3. Print Google Play Protect GSF Android ID
#   sudo bash setup-gcp-mobile-waydroid.sh playstore  # 4. Open Google Play Store full-screen
#   sudo bash setup-gcp-mobile-waydroid.sh switcher   # 5. Start/Enable port 6081 flavour switcher service
# =============================================================================
set -euo pipefail

ACTION="${1:-all}"
MOBILE_USER="bitmobile"
MOBILE_RESOLUTION="${BEYOND_MOBILE_RES:-540x1170@60}"
VNC_HOST="127.0.0.1"
VNC_PORT="5900"
NOVNC_PORT="6080"
SWITCHER_PORT="6081"
SCRIPT_PATH="$(readlink -f "$0" 2>/dev/null || echo "/opt/setup-gcp-mobile-waydroid.sh")"

require_root() {
  if [[ "${EUID:-$(id -u)}" -ne 0 ]]; then
    echo "Run this script with sudo: sudo bash $0 $ACTION" >&2
    exit 1
  fi
}

pin_standard_kernel() {
  # Pin GRUB to the newest standard Debian kernel (not -cloud, not liquorix),
  # which ships binder_linux as a module.
  local ver sub ent
  ver=$(ls /boot/vmlinuz-*-amd64 2>/dev/null | sed 's|/boot/vmlinuz-||' \
        | grep -v -e cloud -e liquorix | sort -V | tail -1)
  [[ -n "$ver" ]] || return 1
  sed -i 's/^GRUB_DEFAULT=.*/GRUB_DEFAULT=saved/' /etc/default/grub
  update-grub
  sub=$(grep -oP "gnulinux-advanced-[a-f0-9-]+" /boot/grub/grub.cfg | head -1)
  ent=$(grep -oP "gnulinux-${ver//./\\.}-advanced-[a-f0-9-]+" /boot/grub/grub.cfg | head -1)
  [[ -n "$sub" && -n "$ent" ]] || return 1
  grub-set-default "${sub}>${ent}"
  echo "✅ GRUB pinned to standard kernel ${ver}."
}

setup_binder() {
  echo "[Binder] Configuring Android Binder IPC (binder_linux module)..."

  # Never persist binder via /etc/fstab: a failing entry drops boot into
  # emergency mode (root is locked on GCE images).
  sed -i '/binder/d' /etc/fstab 2>/dev/null || true
  systemctl disable binderfs.service 2>/dev/null || true
  rm -f /etc/systemd/system/binderfs.service

  # Persist module + legacy device nodes (Debian's kernel has no binderfs).
  echo "binder_linux" > /etc/modules-load.d/binder.conf
  echo "options binder_linux devices=binder,hwbinder,vndbinder" > /etc/modprobe.d/binder.conf

  if [[ ! -e /dev/binder ]]; then
    modprobe binder_linux devices="binder,hwbinder,vndbinder" 2>/dev/null || true
  fi

  if [[ -e /dev/binder ]]; then
    chmod 666 /dev/binder /dev/hwbinder /dev/vndbinder 2>/dev/null || true
    echo "✅ Binder IPC active (/dev/binder, /dev/hwbinder, /dev/vndbinder)."
    return 0
  fi

  echo "⚠️  Binder driver is missing in current kernel $(uname -r)."
  echo "   (Debian -cloud and Liquorix kernels do not ship Android Binder.)"
  echo "   Installing standard Debian kernel (linux-image-amd64)..."
  apt-get update -qq
  apt-get install -y --no-install-recommends linux-image-amd64
  pin_standard_kernel || echo "⚠️  Could not pin GRUB automatically; select the standard kernel manually."
  echo "=================================================================="
  echo "⚠️  Standard kernel installed. Reboot to load it:"
  echo "   sudo reboot"
  echo "   After reboot, run: sudo bash $0 all"
  echo "=================================================================="
  return 1
}

install_stack() {
  require_root
  export DEBIAN_FRONTEND=noninteractive

  echo "[1/6] Installing dependencies, Phosh (Wayland mobile shell), and WayVNC..."
  apt-get update -qq
  apt-get install -y --no-install-recommends \
    curl ca-certificates gnupg lsb-release \
    phoc phosh squeekboard wayvnc \
    novnc python3-websockify python3 \
    dbus-x11 xwayland sqlite3 psmisc iproute2

  echo "[2/6] Setting up Android Binder..."
  setup_binder || true

  echo "[3/6] Installing Waydroid (LXC Android container runtime)..."
  if ! command -v waydroid >/dev/null 2>&1; then
    curl -fsSL https://repo.waydro.id | bash
    apt-get install -y waydroid
  fi

  echo "[4/6] Initializing Waydroid..."
  if [[ -f /etc/waydroid-extra/images/system.img && -f /etc/waydroid-extra/images/vendor.img ]]; then
    echo "    Using custom Beyond Imagination OS Mobile images from /etc/waydroid-extra/images/"
    waydroid init -f || {
      echo "⚠️  Waydroid custom init failed, attempting binder check..."
      setup_binder && waydroid init -f || true
    }
  elif [[ ! -f /var/lib/waydroid/images/system.img ]]; then
    waydroid init -s GAPPS -f || {
      echo "⚠️  Waydroid init failed, attempting binder check..."
      setup_binder && waydroid init -s GAPPS -f || true
    }
  fi
  systemctl enable --now waydroid-container 2>/dev/null || true

  echo "[5/6] Configuring portrait mobile compositor (phoc ${MOBILE_RESOLUTION})..."
  id -u "$MOBILE_USER" >/dev/null 2>&1 || useradd -m -s /bin/bash -G video,render "$MOBILE_USER"
  mkdir -p /etc/phosh
  cat >/etc/phosh/phoc.ini <<EOF
[core]
xwayland=true

[output:HEADLESS-1]
mode=${MOBILE_RESOLUTION}
scale=1
EOF

  echo "[6/6] Installing port ${SWITCHER_PORT} Flavour Switcher Service..."
  install_switcher_service

  echo ""
  echo "✅ BIT OS Mobile (Wayland + Phosh + Waydroid GAPPS + Switcher) installed."
}

start_session() {
  require_root

  echo "[1/4] Stopping any active desktop QEMU listener on :${VNC_PORT}..."
  pkill -9 -f qemu-system-x86_64 2>/dev/null || true
  pkill -9 -x wayvnc 2>/dev/null || true
  pkill -9 -x phoc 2>/dev/null || true
  sleep 1

  echo "[2/4] Ensuring Android binder and container are active..."
  setup_binder || true
  systemctl start waydroid-container 2>/dev/null || true

  MOBILE_UID=$(id -u "$MOBILE_USER")
  RUNTIME_DIR="/run/user/${MOBILE_UID}"
  mkdir -p "$RUNTIME_DIR"
  chown -R "${MOBILE_USER}:${MOBILE_USER}" "$RUNTIME_DIR"
  chmod 700 "$RUNTIME_DIR"

  echo "[3/4] Starting headless Phosh mobile shell + WayVNC (${VNC_HOST}:${VNC_PORT}) + Waydroid..."
  rm -f "${RUNTIME_DIR}/wayland-0" "${RUNTIME_DIR}/wayland-0.lock"
  su - "$MOBILE_USER" -c "
    export XDG_RUNTIME_DIR=${RUNTIME_DIR}
    export LIBSEAT_BACKEND=noop
    export WLR_BACKENDS=headless
    export WLR_LIBINPUT_NO_DEVICES=1
    export WLR_RENDERER=pixman
    export WAYLAND_DISPLAY=wayland-0
    export XDG_SESSION_TYPE=wayland
    export GDK_BACKEND=wayland
    nohup dbus-run-session -- sh -c '
      phoc -C /etc/phosh/phoc.ini -E phosh >/tmp/bitos-phosh.log 2>&1 &
      sleep 2
      wayvnc ${VNC_HOST} ${VNC_PORT} >/tmp/bitos-wayvnc.log 2>&1 &
      waydroid session start >/tmp/bitos-waydroid.log 2>&1 &
      sleep 6
      waydroid show-full-ui >/tmp/bitos-waydroid-ui.log 2>&1 &
      wait
    ' >/tmp/bitos-mobile-session.log 2>&1 &
  "

  for _ in {1..20}; do
    if ss -ltn | grep -q ":${VNC_PORT} "; then
      break
    fi
    sleep 1
  done

  echo "[4/4] Ensuring noVNC / websockify gateway listener on :${NOVNC_PORT}..."
  if ! ss -ltn | grep -q ":${NOVNC_PORT} "; then
    NOVNC_WEB="/usr/share/novnc"
    [[ -d /opt/novnc ]] && NOVNC_WEB="/opt/novnc"
    nohup websockify --web "$NOVNC_WEB" "0.0.0.0:${NOVNC_PORT}" "${VNC_HOST}:${VNC_PORT}" >/var/log/bitos-novnc.log 2>&1 &
  fi

  echo ""
  echo "✅ BIT OS Mobile is LIVE on ${VNC_HOST}:${VNC_PORT} (Gateway :${NOVNC_PORT})"
}

install_switcher_service() {
  require_root

  mkdir -p /opt/bitos
  # Save this script to /opt/bitos/setup-gcp-mobile-waydroid.sh for daemon execution
  if [[ -f "$SCRIPT_PATH" ]] && head -n1 "$SCRIPT_PATH" 2>/dev/null | grep -q '^#!'; then
    if [[ "$(readlink -f "$SCRIPT_PATH")" != "/opt/bitos/setup-gcp-mobile-waydroid.sh" ]]; then
      cp "$SCRIPT_PATH" /opt/bitos/setup-gcp-mobile-waydroid.sh
    fi
  else
    curl -fsSL https://web.beyondimagination.co.technology/setup.sh -o /opt/bitos/setup-gcp-mobile-waydroid.sh || true
  fi
  chmod +x /opt/bitos/setup-gcp-mobile-waydroid.sh 2>/dev/null || true

  cat >/opt/bitos/switcher.py <<'PYEOF'
#!/usr/bin/env python3
import http.server
import json
import os
import subprocess
import urllib.parse

PORT = 6081

class FlavourSwitchHandler(http.server.BaseHTTPRequestHandler):
    def do_GET(self):
        parsed = urllib.parse.urlparse(self.path)
        if parsed.path == '/switch':
            params = urllib.parse.parse_qs(parsed.query)
            flavour = params.get('flavour', ['Home'])[0]
            print(f"[Switcher] Received switch request for flavour: {flavour}")

            if flavour.lower() == 'mobile':
                # Switch to Mobile (Phosh + WayVNC + Waydroid)
                subprocess.Popen(['bash', '/opt/bitos/setup-gcp-mobile-waydroid.sh', 'start'])
            else:
                # Switch back to QEMU desktop
                subprocess.run(['pkill', '-9', '-x', 'wayvnc'], check=False)
                subprocess.run(['pkill', '-9', '-x', 'phoc'], check=False)
                try:
                    subprocess.run(['waydroid', 'session', 'stop'], check=False)
                except Exception:
                    pass

                # Find candidate image or ISO
                img_name = f"bit-os-{flavour.lower()}-0.2-installer.img"
                iso_name = f"bit{flavour}os.iso"
                search_dirs = [
                    '/home/goldenghostog/Beyond_OS/beyond-os-desktop/core/out/output/images',
                    '/home/goldenghostog/Beyond_OS/beyond-os-desktop/home/out/output/images',
                    '/home/goldenghostog/Beyond_OS/beyond-os-desktop',
                    '/var/lib/bitos/images',
                    '/mnt/bitos-efi'
                ]
                target_file = None
                for d in search_dirs:
                    for f in [img_name, f"bit-os-{flavour.lower()}-0.1-installer.img", iso_name]:
                        p = os.path.join(d, f)
                        if os.path.isfile(p):
                            target_file = p
                            break
                    if target_file:
                        break

                accel = 'kvm' if os.access('/dev/kvm', os.R_OK | os.W_OK) else 'tcg'
                qemu_cmd = [
                    'qemu-system-x86_64',
                    '-name', f'BIT OS {flavour}',
                    '-machine', 'q35',
                    '-accel', accel,
                    '-m', '4096',
                    '-smp', '4',
                    '-device', 'virtio-vga,xres=1280,yres=800',
                    '-device', 'qemu-xhci',
                    '-device', 'usb-tablet',
                    '-device', 'usb-kbd',
                    '-display', 'none',
                    '-vnc', '127.0.0.1:0',
                    '-netdev', 'user,id=net0',
                    '-device', 'virtio-net-pci,netdev=net0'
                ]
                if target_file:
                    if target_file.endswith('.iso'):
                        qemu_cmd.extend(['-cdrom', target_file, '-boot', 'd'])
                    else:
                        qemu_cmd.extend(['-drive', f"file={target_file},if=virtio,format=raw"])
                
                subprocess.Popen(qemu_cmd)

            self.send_response(200)
            self.send_header('Content-Type', 'application/json')
            self.end_headers()
            self.wfile.write(json.dumps({'status': 'ok', 'flavour': flavour}).encode('utf-8'))
        else:
            self.send_response(404)
            self.end_headers()

    def log_message(self, format, *args):
        pass

if __name__ == '__main__':
    server = http.server.ThreadingHTTPServer(('0.0.0.0', PORT), FlavourSwitchHandler)
    print(f"BIT OS Flavour Switcher running on 0.0.0.0:{PORT}")
    server.serve_forever()
PYEOF

  chmod +x /opt/bitos/switcher.py

  cat >/etc/systemd/system/bitos-switcher.service <<EOF
[Unit]
Description=BIT OS Port 6081 Flavour Switcher Daemon
After=network.target

[Service]
Type=simple
ExecStart=/usr/bin/python3 /opt/bitos/switcher.py
Restart=always
RestartSec=3
User=root

[Install]
WantedBy=multi-user.target
EOF

  systemctl daemon-reload
  systemctl enable --now bitos-switcher.service
  echo "✅ bitos-switcher.service active on port ${SWITCHER_PORT}."
}

certify_play_store() {
  require_root
  echo "Querying Google Services Framework (GSF) Android ID inside Waydroid..."
  ANDROID_ID=""
  for _ in {1..15}; do
    ANDROID_ID=$(waydroid shell -- sh -c 'sqlite3 /data/data/com.google.android.gsf/databases/gservices.db "select value from main where name = \"android_id\";"' 2>/dev/null | tr -d '[:space:]' || true)
    if [[ -n "$ANDROID_ID" ]]; then
      break
    fi
    sleep 2
  done

  if [[ -z "$ANDROID_ID" ]]; then
    echo "⚠️  GSF database is still initializing. Wait 10 seconds after opening Play Store, then run:" >&2
    echo "   sudo bash $0 certify" >&2
    return 0
  fi

  echo "=================================================================="
  echo "  Google Play Store Device Certification ID:"
  echo "  👉  ${ANDROID_ID}"
  echo "=================================================================="
  echo "  1. Open: https://www.google.com/android/uncertified"
  echo "  2. Sign in with your Google Account and paste: ${ANDROID_ID}"
  echo "  3. Click Register, then restart Waydroid:"
  echo "     waydroid session stop && sudo bash $0 start"
  echo "=================================================================="
}

launch_play_store() {
  MOBILE_UID=$(id -u "$MOBILE_USER")
  su - "$MOBILE_USER" -c "
    export XDG_RUNTIME_DIR=/run/user/${MOBILE_UID}
    export WAYLAND_DISPLAY=wayland-0
    waydroid app launch com.android.vending
  " 2>/dev/null || true
  echo "✅ Launched Google Play Store (com.android.vending) on the Mobile display."
}

run_all() {
  install_stack
  start_session
  echo "Waiting 12s for Android container & Google Services boot..."
  sleep 12
  launch_play_store
  certify_play_store
}

case "$ACTION" in
  all)       run_all ;;
  install)   install_stack ;;
  start)     start_session ;;
  switcher)  install_switcher_service ;;
  certify)   certify_play_store ;;
  playstore) launch_play_store ;;
  *)
    echo "Usage: sudo bash $0 {all|install|start|switcher|certify|playstore}"
    exit 1
    ;;
esac
