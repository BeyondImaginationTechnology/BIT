# Beyond Tattoo — Standalone Branch Workspace

This lightweight orphan branch (`beyond-tattoo`) packages **Beyond Tattoo** and its minimal shared bootstrap/auth dependencies using the exact relative directory structure of the `BIT` monorepo.

## Fast Independent Clone

```bash
git clone --single-branch -b beyond-tattoo https://github.com/BeyondImaginationTechnology/BIT.git beyond-tattoo
cd beyond-tattoo
```

## Project Paths

- `frontend/web/beyond-tattoo`
- `frontend/web/design`
- `frontend/web/ai`
- `frontend/web/dailybreath/includes/chat-guide.php`
- `frontend/IOS/BeyondTattooApple`
- `frontend/android/BeyondTattooAndroid`
- `lib/tools/stencil-pack-remotion`
- `lib/tools/compare-stencils.mjs`
- `lib/tools/generate-stencil-support-assets.php`
- `lib/tools/migrate-beyond-tattoo-json.php`
- `lib/tools/publish-beyond-tattoo-stencil.php`
- `lib/tools/render-outline.php`
- `lib/tools/stencil-generation-queue.json`
- `lib/tools/stencil-processor.mjs`
- `lib/tools/verify-tattoo-stencil-batch.mjs`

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

Entry point: `http://127.0.0.1:8080/beyond-tattoo/`

## Syncing Changes Back to `main`

Because all file paths match `main` 1:1, commits can be cherry-picked or checked out directly onto `main`:

```bash
git fetch origin beyond-tattoo
git checkout -b feat/beyond-tattoo-sync origin/main
git checkout origin/beyond-tattoo -- \
  frontend/web/beyond-tattoo \
  frontend/web/design \
  frontend/web/ai \
  frontend/web/dailybreath/includes/chat-guide.php \
  frontend/IOS/BeyondTattooApple \
  frontend/android/BeyondTattooAndroid \
  lib/tools/stencil-pack-remotion \
  lib/tools/compare-stencils.mjs \
  lib/tools/generate-stencil-support-assets.php \
  lib/tools/migrate-beyond-tattoo-json.php \
  lib/tools/publish-beyond-tattoo-stencil.php \
  lib/tools/render-outline.php \
  lib/tools/stencil-generation-queue.json \
  lib/tools/stencil-processor.mjs \
  lib/tools/verify-tattoo-stencil-batch.mjs
```
