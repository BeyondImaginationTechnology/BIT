# Beyond VPS / Beyond Webs — Standalone Branch Workspace

This lightweight orphan branch (`beyond-vps`) packages **Beyond VPS / Beyond Webs** and its minimal shared bootstrap/auth dependencies using the exact relative directory structure of the `BIT` monorepo (~1.8 MB working tree vs. 2.0 GB on `main`).

## Fast Independent Clone

Clone only this branch without downloading the full monorepo history:

```bash
git clone --single-branch -b beyond-vps https://github.com/BeyondImaginationTechnology/BIT.git beyond-vps
cd beyond-vps
```

## Included Paths

- `frontend/web/beyond-webs/` — Beyond Webs VPS & VPN web portal, session API (`api/session.php`, `api/gateway-lookup.php`, `api/vpn-proxy.php`), and Cloud Run provisioner/gateway (`cloud/`)
- `frontend/IOS/BeyondWebsApple/` — Native Apple / iOS / iPadOS app
- `frontend/android/BeyondWebsAndroid/` — Native Android app
- `frontend/desktop/beyond-os-desktop/cloud/` — QEMU local/test adapter & noVNC guest scripts
- `lib/core/` — Shared BIT bootstrap (`lib/core/config/bootstrap.php`) and core helpers
- `frontend/web/config/` & `frontend/web/includes/` — Shared web bootstrap and ecosystem helpers
- `frontend/web/beyond-id/` — Shared Beyond ID session, local SQLite auto-migration, and mobile/web auth
- `frontend/web/assets/js/` — Shared client scripts
- `backend/config/live.example.php` & `backend/logs/.gitkeep` — Configuration template and log directory placeholder

## Local Development

Start a local PHP development server from the repository root:

```bash
php -S 127.0.0.1:8080 -t frontend/web
```

- Beyond VPS / Beyond Webs portal: `http://127.0.0.1:8080/beyond-webs/`
- Beyond VPN standalone view: `http://127.0.0.1:8080/beyond-webs/vpn.php`

Validate the Cloud Run provisioner/gateway service syntax:

```bash
node --check frontend/web/beyond-webs/cloud/server.mjs
```

## Syncing Changes With `main`

Because all paths match `main` 1:1, commits on `beyond-vps` can be cherry-picked or checked out directly onto `main`:

```bash
# Apply beyond-vps changes back to main (in a main checkout or sparse checkout)
git fetch origin beyond-vps
git checkout -b feat/beyond-vps-sync origin/main
git checkout origin/beyond-vps -- \
  frontend/web/beyond-webs \
  frontend/IOS/BeyondWebsApple \
  frontend/android/BeyondWebsAndroid \
  frontend/desktop/beyond-os-desktop/cloud
```

To pull upstream updates from `main` into `beyond-vps`:

```bash
git fetch origin main
git checkout origin/main -- \
  frontend/web/beyond-webs \
  frontend/IOS/BeyondWebsApple \
  frontend/android/BeyondWebsAndroid \
  frontend/desktop/beyond-os-desktop/cloud \
  lib/core \
  frontend/web/config \
  frontend/web/includes \
  frontend/web/beyond-id \
  frontend/web/assets/js
```
