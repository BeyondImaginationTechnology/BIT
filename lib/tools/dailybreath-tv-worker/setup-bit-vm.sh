#!/usr/bin/env bash
# ==============================================================================
# BIT Dedicated Linux VM Bootstrapper for Daily Breath TV Worker
# Installs Blender, Node.js 20, FFmpeg, Xvfb, and configures a daily systemd
# timer at 20:00 America/Vancouver so the user's laptop never needs to be on.
# ==============================================================================
set -euo pipefail

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
ENV_FILE="/etc/dailybreath-tv-worker.env"

echo "[1/5] Installing system packages (FFmpeg, Xvfb, OpenGL/EGL, Chromium dependencies)..."
sudo apt-get update
sudo apt-get install -y \
  curl xz-utils git python3 ffmpeg xvfb \
  libegl1 libgl1 libgomp1 libxi6 libxkbcommon0 libxrender1 libxxf86vm1 libxfixes3 \
  libnss3 libatk1.0-0 libatk-bridge2.0-0 libcups2 libdrm2 libxcomposite1 libxdamage1 libxrandr2 libgbm1

if ! command -v node >/dev/null 2>&1; then
  echo "[2/5] Installing Node.js 20 LTS..."
  curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
  sudo apt-get install -y nodejs
fi

if ! command -v blender >/dev/null 2>&1; then
  echo "[3/5] Installing Blender Headless..."
  sudo mkdir -p /opt/blender
  BLENDER_URL="https://download.blender.org/release/Blender5.2/blender-5.2.2-linux-x64.tar.xz"
  if ! curl -fsSL "$BLENDER_URL" -o /tmp/blender.tar.xz; then
    BLENDER_URL="https://download.blender.org/release/Blender4.2/blender-4.2.3-linux-x64.tar.xz"
    curl -fsSL "$BLENDER_URL" -o /tmp/blender.tar.xz
  fi
  sudo tar -xJf /tmp/blender.tar.xz -C /opt/blender --strip-components=1
  sudo ln -sf /opt/blender/blender /usr/local/bin/blender
  rm -f /tmp/blender.tar.xz
fi

echo "[4/5] Installing Remotion dependencies..."
cd "$REPO_ROOT/lib/tools/daily-stencil-video"
npm ci

echo "[5/5] Configuring systemd service and daily timer..."
if [ ! -f "$ENV_FILE" ]; then
  sudo tee "$ENV_FILE" >/dev/null <<'EOF'
# Populate your worker bearer token and optional YouTube OAuth credentials:
DAILYBREATH_WORKER_TOKEN=replace-with-private-worker-token
DAILYBREATH_BASE_URL=https://beyondimagination.co.technology
YOUTUBE_CLIENT_ID=
YOUTUBE_CLIENT_SECRET=
YOUTUBE_REFRESH_TOKEN=
EOF
  sudo chmod 600 "$ENV_FILE"
  echo "Created $ENV_FILE (update DAILYBREATH_WORKER_TOKEN before starting timer)."
fi

sudo tee /etc/systemd/system/dailybreath-tv-worker.service >/dev/null <<EOF
[Unit]
Description=Daily Breath TV Render & Upload Worker (BIT VM)
After=network-online.target
Wants=network-online.target

[Service]
Type=oneshot
WorkingDirectory=$REPO_ROOT
EnvironmentFile=$ENV_FILE
ExecStart=/usr/bin/python3 $REPO_ROOT/lib/tools/dailybreath-tv-worker/run-vm-worker.py
StandardOutput=journal
StandardError=journal
EOF

sudo tee /etc/systemd/system/dailybreath-tv-worker.timer >/dev/null <<'EOF'
[Unit]
Description=Run Daily Breath TV Worker daily at 20:00 America/Vancouver

[Timer]
OnCalendar=*-*-* 20:00:00 America/Vancouver
Persistent=true

[Install]
WantedBy=timers.target
EOF

sudo systemctl daemon-reload
sudo systemctl enable --now dailybreath-tv-worker.timer
echo "✅ BIT VM Daily Breath TV Worker timer installed and enabled!"
