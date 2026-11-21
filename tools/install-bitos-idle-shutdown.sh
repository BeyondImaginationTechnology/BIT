#!/usr/bin/env bash
set -euo pipefail

# Installs a systemd idle-shutdown watchdog on the BIT OS Compute Engine host
# (bit-os-core-test-a) so the VM automatically powers off (TERMINATED, $0/hr
# compute cost) when no browser desktop, SSH session, or OS build is active.

cat >/usr/local/sbin/bitos-idle-shutdown.sh <<'EOF'
#!/usr/bin/env bash
set -euo pipefail

BOOT_GRACE_SECONDS="${BOOT_GRACE_SECONDS:-900}"   # 15 min grace after boot
MAX_IDLE_CHECKS="${MAX_IDLE_CHECKS:-3}"           # 3 x 5 min = 15 min idle
STATE_FILE="/run/bitos-idle-count"

uptime_sec="$(awk '{print int($1)}' /proc/uptime)"
if (( uptime_sec < BOOT_GRACE_SECONDS )); then
  echo 0 > "${STATE_FILE}"
  exit 0
fi

reset_active() {
  local reason="$1"
  if [[ -f "${STATE_FILE}" ]] && [[ "$(cat "${STATE_FILE}" 2>/dev/null || echo 0)" != "0" ]]; then
    logger -t bitos-idle-shutdown "Activity detected (${reason}); resetting idle counter."
  fi
  echo 0 > "${STATE_FILE}"
  exit 0
}

# 1. Active noVNC browser desktop WebSocket/HTTP connections (:6080)
if [[ -n "$(ss -tnH state established '( sport = :6080 )' 2>/dev/null)" ]]; then
  reset_active "noVNC :6080 client connected"
fi

# 2. Direct non-loopback VNC connections (:5900)
if [[ -n "$(ss -tnH state established '( sport = :5900 and dst != 127.0.0.1 )' 2>/dev/null)" ]]; then
  reset_active "direct VNC :5900 client connected"
fi

# 3. Active SSH connections (:22) or logged-in TTY sessions
if [[ -n "$(ss -tnH state established '( sport = :22 )' 2>/dev/null)" ]] || [[ -n "$(who 2>/dev/null)" ]]; then
  reset_active "SSH or local user session active"
fi

# 4. Active OS / ISO build or validation processes
if pgrep -f 'build\.sh|uefi-validation' >/dev/null 2>&1 || \
   pgrep -x 'make|ninja|cargo|gcc|g++|cc1|cc1plus|clang|ld|xorriso|mksquashfs|rsync' >/dev/null 2>&1; then
  reset_active "build/validation process running"
fi

count=0
if [[ -f "${STATE_FILE}" ]]; then
  count="$(cat "${STATE_FILE}" 2>/dev/null || echo 0)"
fi
count=$(( count + 1 ))
echo "${count}" > "${STATE_FILE}"

logger -t bitos-idle-shutdown "Idle check ${count}/${MAX_IDLE_CHECKS} (no :6080 browser, SSH, or build activity)."

if (( count >= MAX_IDLE_CHECKS )); then
  logger -t bitos-idle-shutdown "Idle threshold reached (${count}/${MAX_IDLE_CHECKS}); shutting down VM to save GCP compute costs."
  rm -f "${STATE_FILE}"
  /sbin/shutdown -h now "Auto-shutdown: VM idle with no active desktop, SSH, or build sessions."
fi
EOF

chmod 0755 /usr/local/sbin/bitos-idle-shutdown.sh

cat >/etc/systemd/system/bitos-idle-shutdown.service <<'EOF'
[Unit]
Description=BIT OS Idle Auto-Shutdown Check
After=network.target

[Service]
Type=oneshot
ExecStart=/usr/local/sbin/bitos-idle-shutdown.sh
EOF

cat >/etc/systemd/system/bitos-idle-shutdown.timer <<'EOF'
[Unit]
Description=Check every 5 minutes and power off BIT OS VM when idle

[Timer]
OnBootSec=5min
OnUnitActiveSec=5min
AccuracySec=30s
Unit=bitos-idle-shutdown.service

[Install]
WantedBy=timers.target
EOF

systemctl daemon-reload
systemctl enable --now bitos-idle-shutdown.timer
systemctl status bitos-idle-shutdown.timer --no-pager
