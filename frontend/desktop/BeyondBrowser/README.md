# Beyond Browser Desktop

Chromium-based desktop browser (Electron) for Windows, macOS, and Linux, ready for **Beyond VPN**.

## Run Locally
```bash
cd frontend/desktop/BeyondBrowser
npm install
npm start
```

## Build Installers
- Windows installer (`dist-installer-final/Beyond Browser Setup 1.0.1.exe`): `npm run build:win`. The script uses the locally installed Electron runtime and an existing Electron Builder cache when available.

The shell includes a Refresh button and a Tabs menu. Right click a page for navigation, Favorites, link, image, and text editing actions. Right click a tab for reload, duplicate, and close actions. Shortcuts include Ctrl+T, Ctrl+W, Ctrl+Shift+T, Ctrl+Tab, Ctrl+R/F5, and Alt+Left/Right.
- Windows portable ZIP (uses the locally installed Electron runtime): `npm run build:win:portable`
- macOS (`.dmg`): `npm run build:mac`
- Linux (`.AppImage`): `npm run build:linux`

## Beyond VPN Integration
- **1-Click Beyond VPN**: Routes tabs through Beyond Webs Toronto Datacenter Proxy (`https://host.beyondimagination.co.technology/api/vpn-proxy.php`).
- **Custom SOCKS5 / HTTP Tunnel**: Open the `☰` drawer → `VPN` tab to configure a local WireGuard/SOCKS5 proxy (`session.setProxy`) for native Chromium-level tunneling.
