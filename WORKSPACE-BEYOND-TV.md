# Beyond TV — Standalone Branch Workspace

This lightweight orphan branch (`beyond-tv`) packages **Beyond TV** and its minimal shared bootstrap/auth dependencies using the exact relative directory structure of the `BIT` monorepo.

## Fast Independent Clone

```bash
git clone --single-branch -b beyond-tv https://github.com/BeyondImaginationTechnology/BIT.git beyond-tv
cd beyond-tv
```

## Project Paths

- `frontend/web/beyond-tv`
- `frontend/IOS/BeyondTVApple`
- `frontend/android/BeyondTVAndroid`
- `frontend/web/server/admin/beyond-tv-source-reports.php`
- `lib/tools/upgrade-beyond-tv-home-12.mjs`
- `lib/tools/install-twelve-channel-lineup.mjs`
- `lib/tools/build-bluey-library.mjs`
- `lib/tools/install-bluey-library.mjs`
- `lib/tools/build-nick-jr-library.mjs`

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

Entry point: `http://127.0.0.1:8080/beyond-tv/`

## Syncing Changes Back to `main`

Because all file paths match `main` 1:1, commits can be cherry-picked or checked out directly onto `main`:

```bash
git fetch origin beyond-tv
git checkout -b feat/beyond-tv-sync origin/main
git checkout origin/beyond-tv -- \
  frontend/web/beyond-tv \
  frontend/IOS/BeyondTVApple \
  frontend/android/BeyondTVAndroid \
  frontend/web/server/admin/beyond-tv-source-reports.php \
  lib/tools/upgrade-beyond-tv-home-12.mjs \
  lib/tools/install-twelve-channel-lineup.mjs \
  lib/tools/build-bluey-library.mjs \
  lib/tools/install-bluey-library.mjs \
  lib/tools/build-nick-jr-library.mjs
```
