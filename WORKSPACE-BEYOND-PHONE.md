# Beyond Phone — Standalone Branch Workspace

This lightweight orphan branch (`beyond-phone`) packages **Beyond Phone** and its minimal shared bootstrap/auth dependencies using the exact relative directory structure of the `BIT` monorepo.

## Fast Independent Clone

```bash
git clone --single-branch -b beyond-phone https://github.com/BeyondImaginationTechnology/BIT.git beyond-phone
cd beyond-phone
```

## Project Paths

- `frontend/web/beyond-phone`
- `frontend/IOS/BeyondPhoneApple`
- `frontend/android/BeyondPhoneAndroid`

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

Entry point: `http://127.0.0.1:8080/beyond-phone/`

## Syncing Changes Back to `main`

Because all file paths match `main` 1:1, commits can be cherry-picked or checked out directly onto `main`:

```bash
git fetch origin beyond-phone
git checkout -b feat/beyond-phone-sync origin/main
git checkout origin/beyond-phone -- \
  frontend/web/beyond-phone \
  frontend/IOS/BeyondPhoneApple \
  frontend/android/BeyondPhoneAndroid
```
