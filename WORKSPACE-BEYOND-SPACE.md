# Beyond Space — Standalone Branch Workspace

This lightweight orphan branch (`beyond-space`) packages **Beyond Space** and its minimal shared bootstrap/auth dependencies using the exact relative directory structure of the `BIT` monorepo.

## Fast Independent Clone

```bash
git clone --single-branch -b beyond-space https://github.com/BeyondImaginationTechnology/BIT.git beyond-space
cd beyond-space
```

## Project Paths

- `frontend/web/beyond-space`
- `frontend/IOS/BeyondSpaceApple`
- `frontend/android/BeyondSpaceAndroid`
- `lib/tools/daily-space-carousel`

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

Entry point: `http://127.0.0.1:8080/beyond-space/`

## Syncing Changes Back to `main`

Because all file paths match `main` 1:1, commits can be cherry-picked or checked out directly onto `main`:

```bash
git fetch origin beyond-space
git checkout -b feat/beyond-space-sync origin/main
git checkout origin/beyond-space -- \
  frontend/web/beyond-space \
  frontend/IOS/BeyondSpaceApple \
  frontend/android/BeyondSpaceAndroid \
  lib/tools/daily-space-carousel
```
