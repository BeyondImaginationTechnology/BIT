# Beyond OS — Standalone Branch Workspace

This lightweight orphan branch (`beyond-os`) packages **Beyond OS** and its minimal shared bootstrap/auth dependencies using the exact relative directory structure of the `BIT` monorepo.

## Fast Independent Clone

```bash
git clone --single-branch -b beyond-os https://github.com/BeyondImaginationTechnology/BIT.git beyond-os
cd beyond-os
```

## Project Paths

- `frontend/web/os`
- `frontend/IOS/BeyondOSApple`
- `frontend/android/BeyondOSAndroid`
- `frontend/android/beyond-os-android`
- `frontend/android/beyond-os-mobile`
- `frontend/desktop/beyond-os-desktop`
- `lib/tools/buildroot`
- `lib/docs/beyond-os-1.0.md`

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

Entry point: `http://127.0.0.1:8080/os/`

## Syncing Changes Back to `main`

Because all file paths match `main` 1:1, commits can be cherry-picked or checked out directly onto `main`:

```bash
git fetch origin beyond-os
git checkout -b feat/beyond-os-sync origin/main
git checkout origin/beyond-os -- \
  frontend/web/os \
  frontend/IOS/BeyondOSApple \
  frontend/android/BeyondOSAndroid \
  frontend/android/beyond-os-android \
  frontend/android/beyond-os-mobile \
  frontend/desktop/beyond-os-desktop \
  lib/tools/buildroot \
  lib/docs/beyond-os-1.0.md
```
