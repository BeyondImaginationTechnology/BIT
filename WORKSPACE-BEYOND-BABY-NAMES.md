# Beyond Baby Names — Standalone Branch Workspace

This lightweight orphan branch (`beyond-baby-names`) packages **Beyond Baby Names** and its minimal shared bootstrap/auth dependencies using the exact relative directory structure of the `BIT` monorepo.

## Fast Independent Clone

```bash
git clone --single-branch -b beyond-baby-names https://github.com/BeyondImaginationTechnology/BIT.git beyond-baby-names
cd beyond-baby-names
```

## Project Paths

- `frontend/web/beyond-baby-names`
- `frontend/IOS/BeyondBabyNamesApple`
- `frontend/android/BeyondBabyNamesAndroid`
- `lib/tools/test-baby-names-couples-api.ps1`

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

Entry point: `http://127.0.0.1:8080/beyond-baby-names/`

## Syncing Changes Back to `main`

Because all file paths match `main` 1:1, commits can be cherry-picked or checked out directly onto `main`:

```bash
git fetch origin beyond-baby-names
git checkout -b feat/beyond-baby-names-sync origin/main
git checkout origin/beyond-baby-names -- \
  frontend/web/beyond-baby-names \
  frontend/IOS/BeyondBabyNamesApple \
  frontend/android/BeyondBabyNamesAndroid \
  lib/tools/test-baby-names-couples-api.ps1
```
