# Beyond Health — Standalone Branch Workspace

This lightweight orphan branch (`beyond-health`) packages **Beyond Health** and its minimal shared bootstrap/auth dependencies using the exact relative directory structure of the `BIT` monorepo.

## Fast Independent Clone

```bash
git clone --single-branch -b beyond-health https://github.com/BeyondImaginationTechnology/BIT.git beyond-health
cd beyond-health
```

## Project Paths

- `frontend/web/beyond-health`
- `frontend/IOS/BeyondHealthApple`
- `frontend/android/BeyondHealthAndroid`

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

Entry point: `http://127.0.0.1:8080/beyond-health/`

## Syncing Changes Back to `main`

Because all file paths match `main` 1:1, commits can be cherry-picked or checked out directly onto `main`:

```bash
git fetch origin beyond-health
git checkout -b feat/beyond-health-sync origin/main
git checkout origin/beyond-health -- \
  frontend/web/beyond-health \
  frontend/IOS/BeyondHealthApple \
  frontend/android/BeyondHealthAndroid
```
