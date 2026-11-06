# Beyond Games & Casino — Standalone Branch Workspace

This lightweight orphan branch (`beyond-games`) packages **Beyond Games & Casino** and its minimal shared bootstrap/auth dependencies using the exact relative directory structure of the `BIT` monorepo.

## Fast Independent Clone

```bash
git clone --single-branch -b beyond-games https://github.com/BeyondImaginationTechnology/BIT.git beyond-games
cd beyond-games
```

## Project Paths

- `frontend/web/beyond-games`
- `frontend/web/beyond-casino`
- `frontend/web/beyond-skate`
- `frontend/web/beyond-tattoo/includes/library-catalog.php`
- `frontend/android/BeyondGamesAndroid`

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

Entry point: `http://127.0.0.1:8080/beyond-games/`

## Syncing Changes Back to `main`

Because all file paths match `main` 1:1, commits can be cherry-picked or checked out directly onto `main`:

```bash
git fetch origin beyond-games
git checkout -b feat/beyond-games-sync origin/main
git checkout origin/beyond-games -- \
  frontend/web/beyond-games \
  frontend/web/beyond-casino \
  frontend/web/beyond-skate \
  frontend/web/beyond-tattoo/includes/library-catalog.php \
  frontend/android/BeyondGamesAndroid
```
