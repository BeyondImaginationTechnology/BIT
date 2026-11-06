# Jaguar AI & Jaguar Workspace — Standalone Branch Workspace

This lightweight orphan branch (`jaguar-ai`) packages **Jaguar AI & Jaguar Workspace** and its minimal shared bootstrap/auth dependencies using the exact relative directory structure of the `BIT` monorepo.

## Fast Independent Clone

```bash
git clone --single-branch -b jaguar-ai https://github.com/BeyondImaginationTechnology/BIT.git jaguar-ai
cd jaguar-ai
```

## Project Paths

- `frontend/web/ai`
- `frontend/web/jaguar-workspace`
- `frontend/web/dailybreath/includes/chat-guide.php`
- `frontend/IOS/JaguarApple`
- `frontend/android/JaguarAndroid`
- `frontend/desktop/JaguarWorkspace`
- `.github/workflows/build-windows-exe.yml`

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

Entry point: `http://127.0.0.1:8080/ai/`

## Syncing Changes Back to `main`

Because all file paths match `main` 1:1, commits can be cherry-picked or checked out directly onto `main`:

```bash
git fetch origin jaguar-ai
git checkout -b feat/jaguar-ai-sync origin/main
git checkout origin/jaguar-ai -- \
  frontend/web/ai \
  frontend/web/jaguar-workspace \
  frontend/web/dailybreath/includes/chat-guide.php \
  frontend/IOS/JaguarApple \
  frontend/android/JaguarAndroid \
  frontend/desktop/JaguarWorkspace \
  .github/workflows/build-windows-exe.yml
```
