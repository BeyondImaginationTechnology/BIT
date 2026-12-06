# Beyond Browser Desktop

Chromium-based desktop browser (Electron) for Windows, macOS, and Linux, ready for **Beyond VPN**.

## Run Locally
```bash
cd frontend/desktop/BeyondBrowser
npm install
npm start
```

## Build Installers
- Windows (`.exe`): `npm run build:win`
- macOS (`.dmg`): `npm run build:mac`
- Linux (`.AppImage`): `npm run build:linux`

## Beyond VPN Integration
- **1-Click Beyond VPN**: Routes tabs through Beyond Webs Montreal Datacenter Proxy (`https://host.beyondimagination.co.technology/api/vpn-proxy.php`).
- **Custom SOCKS5 / HTTP Tunnel**: Open the `☰` drawer → `VPN` tab to configure a local WireGuard/SOCKS5 proxy (`session.setProxy`) for native Chromium-level tunneling.
