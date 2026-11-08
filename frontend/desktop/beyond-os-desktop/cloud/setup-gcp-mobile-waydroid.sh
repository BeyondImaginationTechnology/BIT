#!/usr/bin/env bash
# =============================================================================
# BIT OS Mobile 0.1 — Native Mobile Linux (Wayland + Phosh) + Waydroid (GAPPS)
# Target Host: GCP VM `bit-os-core-test-a` (10.188.0.3, northamerica-northeast2-a)
#
# Usage on the GCP VM (`bit-os-core-test-a`):
#   sudo bash setup-gcp-mobile-waydroid.sh install    # 1. Install Phosh + Waydroid + GAPPS
#   sudo bash setup-gcp-mobile-waydroid.sh start      # 2. Switch :5900/:6080 to Mobile OS + Android
#   sudo bash setup-gcp-mobile-waydroid.sh certify    # 3. Print Google Play Protect GSF Android ID
#   sudo bash setup-gcp-mobile-waydroid.sh playstore  # 4. Open Google Play Store full-screen
# =============================================================================
set -euo pipefail

ACTION="${1:-all}"
MOBILE_USER="bitmobile"
MOBILE_RESOLUTION="${BEYOND_MOBILE_RES:-540x1170@60}"
VNC_HOST="127.0.0.1"
VNC_PORT="5900"
NOVNC_PORT="6080"

require_root() {
  if [[ "${EUID:-$(id -u)}" -ne 0 ]]; then
    echo "Run this script with sudo: sudo bash $0 $ACTION" >&2
    exit 1
  fi
}

install_stack() {
  require_root
  export DEBIAN_FRONTEND=noninteractive

  echo "[1/5] Installing kernel modules, Phosh (Wayland mobile shell), and WayVNC..."
  apt-get update -qq
  apt-get install -y --no-install-recommends \
    curl ca-certificates gnupg lsb-release \
    linux-modules-extra-"$(uname -r)" 2>/dev/null || true
  apt-get install -y --no-install-recommends \
    phoc phosh squeekboard wayvnc \
    novnc python3-websockify \
    dbus-x11 xwayland sqlite3 psmisc iproute2

  echo "[2/5] Loading Android Binder & Ashmem kernel modules..."
  modprobe binder_linux devices="binder,hwbinder,vndbinder" || true
  modprobe ashmem_linux || true
  cat >/etc/modules-load.d/bitos-waydroid.conf <<'EOF'
binder_linux
ashmem_linux
EOF
  cat >/etc/modprobe.d/bitos-binder.conf <<'EOF'
options binder_linux devices="binder,hwbinder,vndbinder"
EOF

  echo "[3/5] Installing Waydroid (LXC Android container runtime)..."
  if ! command -v waydroid >/dev/null 2>&1; then
    curl -fsSL https://repo.waydro.id | bash
    apt-get install -y waydroid
  fi

  echo "[4/5] Initializing Waydroid with official Google Play Services (GAPPS)..."
  if [[ ! -f /var/lib/waydroid/images/system.img ]]; then
    waydroid init -s GAPPS -f
  fi
  systemctl enable --now waydroid-container

  echo "[5/5] Configuring portrait mobile compositor (phoc ${MOBILE_RESOLUTION})..."
  id -u "$MOBILE_USER" >/dev/null 2>&1 || useradd -m -s /bin/bash -G video,render "$MOBILE_USER"
  mkdir -p /etc/phosh
  cat >/etc/phosh/phoc.ini <<EOF
[core]
xwayland=true

[output:HEADLESS-1]
mode=${MOBILE_RESOLUTION}
scale=1
EOF

  echo ""
  echo "✅ BIT OS Mobile (Wayland + Phosh + Waydroid GAPPS) installed."
}

start_session() {
  require_root

  echo "[1/4] Stopping any active desktop QEMU/X11 VNC listener on :${VNC_PORT}..."
  pkill -x "qemu-system-x86" 2>/dev/null || true
  pkill -f "qemu-system-x86_64.*-vnc" 2>/dev/null || true
  pkill -x "wayvnc" 2>/dev/null || true
  pkill -x "phoc" 2>/dev/null || true
  sleep 1

  echo "[2/4] Ensuring binder_linux and waydroid-container service are active..."
  modprobe binder_linux devices="binder,hwbinder,vndbinder" 2>/dev/null || true
  systemctl start waydroid-container

  MOBILE_UID=$(id -u "$MOBILE_USER")
  RUNTIME_DIR="/run/user/${MOBILE_UID}"
  mkdir -p "$RUNTIME_DIR"
  chown -R "${MOBILE_USER}:${MOBILE_USER}" "$RUNTIME_DIR"
  chmod 700 "$RUNTIME_DIR"

  echo "[3/4] Starting headless Phosh mobile shell + WayVNC (${VNC_HOST}:${VNC_PORT}) + Waydroid..."
  su - "$MOBILE_USER" -c "
    export XDG_RUNTIME_DIR=${RUNTIME_DIR}
    export WLR_BACKENDS=headless
    export WLR_LIBINPUT_NO_DEVICES=1
    export WLR_RENDERER=pixman
    export WAYLAND_DISPLAY=wayland-0
    nohup dbus-run-session -- sh -c '
      phoc -C /etc/phosh/phoc.ini -E phosh >/tmp/bitos-phosh.log 2>&1 &
      sleep 2
      wayvnc --output=HEADLESS-1 ${VNC_HOST} ${VNC_PORT} >/tmp/bitos-wayvnc.log 2>&1 &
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
    echo "⚠️  GSF database is still initializing. Wait 10 seconds after tapping Play Store, then run:" >&2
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
  certify)   certify_play_store ;;
  playstore) launch_play_store ;;
  *)
    echo "Usage: sudo bash $0 {all|install|start|certify|playstore}"
    exit 1
    ;;
esac
