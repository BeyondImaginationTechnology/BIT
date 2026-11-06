# Beyond Academy, Coding School & Preschool — Standalone Branch Workspace

This lightweight orphan branch (`beyond-academy`) packages **Beyond Academy, Coding School & Preschool** and its minimal shared bootstrap/auth dependencies using the exact relative directory structure of the `BIT` monorepo.

## Fast Independent Clone

```bash
git clone --single-branch -b beyond-academy https://github.com/BeyondImaginationTechnology/BIT.git beyond-academy
cd beyond-academy
```

## Project Paths

- `frontend/web/academy`
- `frontend/web/coding-school`
- `frontend/web/beyond-preschool`
- `backend/sql/beyond-os-2.3-academy-certificates.sql`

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

Entry point: `http://127.0.0.1:8080/academy/`

## Syncing Changes Back to `main`

Because all file paths match `main` 1:1, commits can be cherry-picked or checked out directly onto `main`:

```bash
git fetch origin beyond-academy
git checkout -b feat/beyond-academy-sync origin/main
git checkout origin/beyond-academy -- \
  frontend/web/academy \
  frontend/web/coding-school \
  frontend/web/beyond-preschool \
  backend/sql/beyond-os-2.3-academy-certificates.sql
```
