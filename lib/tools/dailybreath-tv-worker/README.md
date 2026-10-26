# The Day Breath — Cloud VM & Local TV Worker

The Daily Breath TV worker renders and publishes the three daily faith readings (**Bible** with Chris in Blender 5.2, plus **Tanakh** and **Quran** in Remotion) and uploads them to Beyond TV (`beyondimagination.co.technology`) and YouTube.

To ensure **your laptop never needs to be turned on**, the worker now supports two cloud VM execution modes in addition to local Windows execution:

---

## Option 1: GitHub Actions Cloud VM (Zero-Maintenance, $0/month)

A scheduled GitHub Actions workflow ([`.github/workflows/dailybreath-tv-worker.yml`](file:///c:/Users/Greg/Documents/BIT/.github/workflows/dailybreath-tv-worker.yml)) automatically spins up an Ubuntu Cloud VM every day at **8:00 PM Pacific (`03:00 UTC`)**, installs headless Blender 5.2 (`xvfb` + OpenGL/EGL), Node.js 20, FFmpeg, and Remotion, renders all three traditions, and uploads them to Beyond TV and YouTube.

### Required GitHub Repository Secrets
In **GitHub → Settings → Secrets and variables → Actions**, add:
- `DAILYBREATH_WORKER_TOKEN`: The shared token matching `dailybreath.local_worker_token` in your server's private live config.
- `YOUTUBE_CLIENT_ID` *(optional)*: OAuth Client ID for private YouTube uploads.
- `YOUTUBE_CLIENT_SECRET` *(optional)*: OAuth Client Secret.
- `YOUTUBE_REFRESH_TOKEN` *(optional)*: OAuth Refresh Token.

You can also trigger a cloud render at any time from your phone or browser via **GitHub → Actions → Daily Breath TV Cloud Worker → Run workflow**.

---

## Option 2: Dedicated BIT Linux VM (`systemd` Timer)

To run the worker on a dedicated always-on Ubuntu VM (e.g., Google Cloud Compute Engine, AWS, or DigitalOcean):

1. Clone the repository on the VM and run the one-command bootstrapper:
   ```bash
   bash lib/tools/dailybreath-tv-worker/setup-bit-vm.sh
   ```
2. Add your worker token in `/etc/dailybreath-tv-worker.env`:
   ```ini
   DAILYBREATH_WORKER_TOKEN=your-private-worker-token
   DAILYBREATH_BASE_URL=https://beyondimagination.co.technology
   YOUTUBE_CLIENT_ID=
   YOUTUBE_CLIENT_SECRET=
   YOUTUBE_REFRESH_TOKEN=
   ```
3. Verify or trigger the `systemd` timer:
   ```bash
   sudo systemctl status dailybreath-tv-worker.timer
   sudo systemctl start dailybreath-tv-worker.service
   ```

---

## Option 3: Local Manual Execution (Cross-Platform Python or Windows PowerShell)

- **Cross-Platform Python (`run-vm-worker.py`)**:
  ```powershell
  $env:DAILYBREATH_WORKER_TOKEN = "your-token"
  python lib/tools/dailybreath-tv-worker/run-vm-worker.py
  ```
- **Legacy Windows DPAPI PowerShell (`run.ps1`)**:
  ```powershell
  .\setup-secret.ps1 -Token 'the-token-from-private-live-config'
  .\run.ps1
  ```
