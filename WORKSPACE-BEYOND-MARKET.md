# Beyond Market, Sell & App Store — Standalone Branch Workspace

This lightweight orphan branch (`beyond-market`) packages **Beyond Market, Sell & App Store** and its minimal shared bootstrap/auth dependencies using the exact relative directory structure of the `BIT` monorepo.

## Fast Independent Clone

```bash
git clone --single-branch -b beyond-market https://github.com/BeyondImaginationTechnology/BIT.git beyond-market
cd beyond-market
```

## Project Paths

- `frontend/web/beyond-market`
- `frontend/web/beyond-sell`
- `frontend/web/beyond-jobs`
- `frontend/web/app-store`
- `frontend/web/beyond-apps`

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

Entry point: `http://127.0.0.1:8080/beyond-market/`

## Syncing Changes Back to `main`

Because all file paths match `main` 1:1, commits can be cherry-picked or checked out directly onto `main`:

```bash
git fetch origin beyond-market
git checkout -b feat/beyond-market-sync origin/main
git checkout origin/beyond-market -- \
  frontend/web/beyond-market \
  frontend/web/beyond-sell \
  frontend/web/beyond-jobs \
  frontend/web/app-store \
  frontend/web/beyond-apps
```
