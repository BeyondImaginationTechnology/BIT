# Beyond Music, Radio & Media — Standalone Branch Workspace

This lightweight orphan branch (`beyond-music`) packages **Beyond Music, Radio & Media** and its minimal shared bootstrap/auth dependencies using the exact relative directory structure of the `BIT` monorepo.

## Fast Independent Clone

```bash
git clone --single-branch -b beyond-music https://github.com/BeyondImaginationTechnology/BIT.git beyond-music
cd beyond-music
```

## Project Paths

- `frontend/web/beyond-music`
- `frontend/web/beyond-radio`
- `frontend/web/beyond-media`
- `frontend/IOS/BeyondMusicApple`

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

Entry point: `http://127.0.0.1:8080/beyond-music/`

## Syncing Changes Back to `main`

Because all file paths match `main` 1:1, commits can be cherry-picked or checked out directly onto `main`:

```bash
git fetch origin beyond-music
git checkout -b feat/beyond-music-sync origin/main
git checkout origin/beyond-music -- \
  frontend/web/beyond-music \
  frontend/web/beyond-radio \
  frontend/web/beyond-media \
  frontend/IOS/BeyondMusicApple
```
