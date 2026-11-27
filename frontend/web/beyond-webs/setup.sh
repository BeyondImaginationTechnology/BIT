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
MOBILE_RESOLUTION="${BEYOND_MOBILE_RES:-540x1170@60Hz}"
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

  echo "[4/6] Initializing Waydroid with official Google Play Services (GAPPS)..."
  if [[ ! -f /var/lib/waydroid/images/system.img ]]; then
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

  echo "[3/4] Installing clean mobile session scripts and starting compositor..."
  cat >/opt/run-mobile-session.sh <<'RUN_EOF'
#!/bin/bash
export XDG_RUNTIME_DIR=/tmp/bitmobile-runtime
export LIBSEAT_BACKEND=noop
export WLR_BACKENDS=headless
export WLR_LIBINPUT_NO_DEVICES=1
export WLR_RENDERER=pixman
export WAYLAND_DISPLAY=wayland-0

exec dbus-run-session -- bash -c '
  phoc -C /etc/phosh/phoc.ini >/tmp/bitos-phoc.log 2>&1 &
  PHOC_PID=$!

  for i in $(seq 1 25); do
    if [ -S "$XDG_RUNTIME_DIR/$WAYLAND_DISPLAY" ]; then
      break
    fi
    sleep 0.2
  done

  wayvnc --render-cursor 127.0.0.1 5900 >/tmp/bitos-wayvnc.log 2>&1 &
  WAYVNC_PID=$!

  (
    sleep 1
    waydroid show-full-ui >/tmp/bitos-waydroid-ui.log 2>&1 &
    for j in $(seq 1 40); do
      if grep -q "Android with user 0 is ready" /tmp/bitos-waydroid-ui.log 2>/dev/null; then
        break
      fi
      sleep 1
    done

    sleep 2
    waydroid show-full-ui >/dev/null 2>&1 &

    for k in $(seq 1 20); do
      if waydroid shell svc power stayon true 2>/dev/null; then
        waydroid shell settings put system screen_off_timeout 2147483647 2>/dev/null || true
        waydroid shell settings put global stay_on_while_plugged_in 3 2>/dev/null || true
        waydroid shell input keyevent KEYCODE_WAKEUP 2>/dev/null || true
        waydroid shell input keyevent 82 2>/dev/null || true
        break
      fi
      sleep 1
    done

    while true; do
      sleep 30
      waydroid shell svc power stayon true 2>/dev/null || true
      waydroid shell input keyevent KEYCODE_WAKEUP 2>/dev/null || true
    done
  ) &

  wait $PHOC_PID
'
RUN_EOF
  chmod 0755 /opt/run-mobile-session.sh

  cat >/opt/start-bitos-mobile.sh <<'START_EOF'
#!/bin/bash
pkill -f qemu-system-x86_64 2>/dev/null || true
pkill -x phosh 2>/dev/null || true
pkill -x wayvnc 2>/dev/null || true
pkill -x phoc 2>/dev/null || true
sleep 0.5

modprobe binder_linux devices=binder,hwbinder,vndbinder 2>/dev/null || true
chmod 666 /dev/binder* 2>/dev/null || true
systemctl start waydroid-container 2>/dev/null || true

id -u bitmobile >/dev/null 2>&1 || useradd -m -s /bin/bash -G video,render bitmobile
mkdir -p /tmp/bitmobile-runtime/pulse /etc/phosh && touch /tmp/bitmobile-runtime/pulse/native
chown -R bitmobile:bitmobile /tmp/bitmobile-runtime
chmod 700 /tmp/bitmobile-runtime

cat > /etc/phosh/phoc.ini <<EOF
[core]
xwayland=true

[output:HEADLESS-1]
mode=540x1170@60Hz
scale=1
EOF

exec su - bitmobile -s /bin/bash /opt/run-mobile-session.sh
START_EOF
  chmod 0755 /opt/start-bitos-mobile.sh

  systemctl restart bitos-mobile.service 2>/dev/null || exec /opt/start-bitos-mobile.sh &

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
    curl -fsSL https://host.beyondimagination.co.technology/setup.sh -o /opt/bitos/setup-gcp-mobile-waydroid.sh || true
  fi
  chmod +x /opt/bitos/setup-gcp-mobile-waydroid.sh 2>/dev/null || true

  cat >/opt/flavour-service.py <<'PYEOF'
#!/usr/bin/env python3
import http.server
import json
import os
import subprocess
import time
import urllib.parse

PORT = 6081
ISO_DIR = "/opt/bit-os-isos"
KERNEL_DIR = "/opt/bit-os-kernels"
QEMU_LOG = "/var/log/bitos-qemu.log"
OVMF_CODE = "/usr/share/OVMF/OVMF_CODE_4M.fd"
OVMF_VARS_TMP = "/tmp/home-novnc-vars.fd"
OVMF_VARS_SRC = "/usr/share/OVMF/OVMF_VARS_4M.fd"

FLAVOUR_MAP = {
    "home": "bitHomeos.iso",
    "gaming": "bitGamingos.iso",
    "creator": "bitCreatoros.iso",
    "academy": "bitAcademyos.iso",
    "cyber": "bitCyberos.iso",
    "core": "bitCoreos.iso",
    "sentinel": "bitSentinelos.iso",
}

def port_5900_listening():
    try:
        return ":5900 " in subprocess.check_output(["ss", "-ltn"]).decode()
    except Exception:
        return False

def get_running_flavour():
    try:
        if subprocess.call(["pgrep", "-x", "wayvnc"], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL) == 0:
            return "mobile"
    except Exception:
        pass
    try:
        out = subprocess.check_output(["pgrep", "-a", "-f", "qemu-system-x86_64"]).decode()
        for f in ["gaming", "creator", "academy", "cyber", "core", "sentinel", "home"]:
            if f"-name BIT OS {f.capitalize()}" in out or f"bit{f.capitalize()}os.iso" in out or f"bzImage-{f}" in out:
                return f
    except Exception:
        pass
    return ""

def launch_flavour(flavour):
    flavour_key = flavour.lower()
    current = get_running_flavour()
    if flavour_key == "mobile":
        if current == "mobile" and port_5900_listening():
            return {"status": "already_running", "flavour": "mobile"}
        subprocess.call(["pkill", "-f", "qemu-system-x86_64"])
        time.sleep(0.5)
        subprocess.call(["systemctl", "start", "bitos-mobile.service"])
        for _ in range(20):
            if port_5900_listening():
                break
            time.sleep(0.5)
        return {"status": "started", "flavour": "mobile"}

    iso_file = FLAVOUR_MAP.get(flavour_key, "bitHomeos.iso")
    iso_path = os.path.join(ISO_DIR, iso_file)
    if not os.path.exists(iso_path):
        iso_path = os.path.join(ISO_DIR, "bitHomeos.iso")
    if current == flavour_key and port_5900_listening():
        return {"status": "already_running", "flavour": flavour_key, "iso": iso_path}

    subprocess.call(["systemctl", "stop", "bitos-mobile.service"])
    subprocess.call(["pkill", "-9", "-x", "wayvnc"])
    subprocess.call(["pkill", "-9", "-x", "phoc"])
    subprocess.call(["pkill", "-f", "qemu-system-x86_64"])
    time.sleep(1.0)
    if os.path.exists("/tmp/home-novnc-monitor.sock"):
        try:
            os.remove("/tmp/home-novnc-monitor.sock")
        except Exception:
            pass

    kernel_path = os.path.join(KERNEL_DIR, f"bzImage-{flavour_key}")
    if os.path.exists(kernel_path):
        cmd = [
            "qemu-system-x86_64", "-name", f"BIT OS {flavour.capitalize()}",
            "-machine", "q35,accel=kvm", "-cpu", "host", "-smp", "6", "-m", "12288",
            "-kernel", kernel_path, "-append", "root=/dev/sr0 rootwait quiet loglevel=0 vt.global_cursor_default=0",
            "-cdrom", iso_path, "-audiodev", "none,id=snd0", "-device", "intel-hda",
            "-device", "hda-duplex,audiodev=snd0", "-device", "virtio-vga,xres=1280,yres=800",
            "-display", "none", "-vnc", "127.0.0.1:0,lossy=on", "-netdev", "user,id=n0",
            "-device", "virtio-net-pci,netdev=n0", "-device", "qemu-xhci",
            "-device", "usb-tablet", "-device", "usb-kbd",
            "-monitor", "unix:/tmp/home-novnc-monitor.sock,server,nowait"
        ]
    else:
        subprocess.call(["cp", "-f", OVMF_VARS_SRC, OVMF_VARS_TMP])
        cmd = [
            "qemu-system-x86_64", "-name", f"BIT OS {flavour.capitalize()}",
            "-machine", "q35,accel=kvm", "-cpu", "host", "-smp", "6", "-m", "12288",
            "-drive", f"if=pflash,format=raw,readonly=on,file={OVMF_CODE}",
            "-drive", f"if=pflash,format=raw,file={OVMF_VARS_TMP}", "-boot", "order=d",
            "-cdrom", iso_path, "-audiodev", "none,id=snd0", "-device", "intel-hda",
            "-device", "hda-duplex,audiodev=snd0", "-device", "virtio-vga,xres=1280,yres=800",
            "-display", "none", "-vnc", "127.0.0.1:0,lossy=on", "-netdev", "user,id=n0",
            "-device", "virtio-net-pci,netdev=n0", "-device", "qemu-xhci",
            "-device", "usb-tablet", "-device", "usb-kbd",
            "-monitor", "unix:/tmp/home-novnc-monitor.sock,server,nowait"
        ]
    with open(QEMU_LOG, "w") as log_file:
        subprocess.Popen(cmd, stdout=log_file, stderr=subprocess.STDOUT)
    for _ in range(15):
        if port_5900_listening():
            break
        time.sleep(0.2)
    return {"status": "started", "flavour": flavour_key, "iso": iso_path, "direct_boot": os.path.exists(kernel_path)}

class ReusableServer(http.server.ThreadingHTTPServer):
    allow_reuse_address = True

class FlavourSwitchHandler(http.server.BaseHTTPRequestHandler):
    def do_GET(self):
        parsed = urllib.parse.urlparse(self.path)
        if parsed.path == '/health':
            self.send_response(200)
            self.send_header('Content-Type', 'application/json')
            self.end_headers()
            self.wfile.write(json.dumps({'ok': True, 'current': get_running_flavour()}).encode('utf-8'))
        elif parsed.path == '/switch':
            params = urllib.parse.parse_qs(parsed.query)
            flavour = params.get('flavour', ['Home'])[0]
            res = launch_flavour(flavour)
            self.send_response(200)
            self.send_header('Content-Type', 'application/json')
            self.end_headers()
            self.wfile.write(json.dumps(res).encode('utf-8'))
        else:
            self.send_response(404)
            self.end_headers()

    def log_message(self, format, *args):
        pass

if __name__ == '__main__':
    server = ReusableServer(('0.0.0.0', PORT), FlavourSwitchHandler)
    print(f"BIT OS Flavour Switcher running on 0.0.0.0:{PORT}")
    server.serve_forever()
PYEOF

  chmod +x /opt/flavour-service.py
  systemctl disable --now bitos-switcher.service 2>/dev/null || true
  rm -f /etc/systemd/system/bitos-switcher.service

  cat >/etc/systemd/system/bitos-flavour-switcher.service <<EOF
[Unit]
Description=BIT OS Port 6081 Flavour Switcher Daemon
After=network.target

[Service]
Type=simple
ExecStart=/usr/bin/python3 /opt/flavour-service.py
Restart=always
RestartSec=2
User=root

[Install]
WantedBy=multi-user.target
EOF

  systemctl daemon-reload
  systemctl enable --now bitos-flavour-switcher.service
  echo "✅ bitos-flavour-switcher.service active on port ${SWITCHER_PORT}."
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
