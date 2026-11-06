# Beyond VPN — Standalone Branch Workspace

This lightweight orphan branch (`beyond-vpn`) packages **Beyond VPN** and its minimal shared bootstrap/auth dependencies using the exact relative directory structure of the `BIT` monorepo.

## Fast Independent Clone

```bash
git clone --single-branch -b beyond-vpn https://github.com/BeyondImaginationTechnology/BIT.git beyond-vpn
cd beyond-vpn
```

## Project Paths

- `frontend/web/beyond-webs/vpn.php`
- `frontend/web/beyond-webs/api/vpn-proxy.php`
- `frontend/web/beyond-webs/api/session.php`
- `frontend/web/beyond-webs/assets`
- `frontend/web/beyond-webs/README.md`
- `frontend/IOS/BeyondWebsApple`
- `frontend/android/BeyondWebsAndroid`

### Shared Core & Auth Paths

- `lib/core/` — Shared BIT bootstrap & helpers
- `frontend/web/config/` & `frontend/web/includes/` — Shared web bootstrap & ecosystem helpers
- `frontend/web/beyond-id/` — Shared Beyond ID session, SQLite auto-migrations, and auth
- `frontend/web/assets/js/` — Shared client scripts
- `backend/config/live.example.php` & `backend/logs/.gitkeep`

## Local Web Server

```bash
php -S 127.0.0.1:8080 -t frontend/web
```

Entry point: `http://127.0.0.1:8080/beyond-webs/vpn.php`

## Syncing Changes Back to `main`

Because all file paths match `main` 1:1, commits can be cherry-picked or checked out directly onto `main`:

```bash
git fetch origin beyond-vpn
git checkout -b feat/beyond-vpn-sync origin/main
git checkout origin/beyond-vpn -- \
  frontend/web/beyond-webs/vpn.php \
  frontend/web/beyond-webs/api/vpn-proxy.php \
  frontend/web/beyond-webs/api/session.php \
  frontend/web/beyond-webs/assets \
  frontend/web/beyond-webs/README.md \
  frontend/IOS/BeyondWebsApple \
  frontend/android/BeyondWebsAndroid
```
