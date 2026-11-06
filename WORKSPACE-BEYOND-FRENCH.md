# Beyond French & French Quest — Standalone Branch Workspace

This lightweight orphan branch (`beyond-french`) packages **Beyond French & French Quest** and its minimal shared bootstrap/auth dependencies using the exact relative directory structure of the `BIT` monorepo.

## Fast Independent Clone

```bash
git clone --single-branch -b beyond-french https://github.com/BeyondImaginationTechnology/BIT.git beyond-french
cd beyond-french
```

## Project Paths

- `frontend/web/beyond-french`
- `frontend/IOS/BeyondFrenchApple`
- `frontend/IOS/FrenchQuestApple`
- `frontend/android/BeyondFrenchAndroid`
- `lib/tools/beyond-french-remotion-africa`
- `lib/tools/extend-french-library.mjs`
- `lib/tools/generate-beyond-french-dictionary-audio.mjs`
- `lib/tools/generate-french-azure-batch.mjs`
- `lib/tools/generate-french-daily-lesson-audio.mjs`
- `lib/tools/regenerate-french-assets.mjs`
- `lib/tools/sync-french-ios.mjs`
- `lib/docs/french-assets-commercial-manifest.json`
- `lib/docs/french-assets-commercial-regeneration.md`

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

Entry point: `http://127.0.0.1:8080/beyond-french/`

## Syncing Changes Back to `main`

Because all file paths match `main` 1:1, commits can be cherry-picked or checked out directly onto `main`:

```bash
git fetch origin beyond-french
git checkout -b feat/beyond-french-sync origin/main
git checkout origin/beyond-french -- \
  frontend/web/beyond-french \
  frontend/IOS/BeyondFrenchApple \
  frontend/IOS/FrenchQuestApple \
  frontend/android/BeyondFrenchAndroid \
  lib/tools/beyond-french-remotion-africa \
  lib/tools/extend-french-library.mjs \
  lib/tools/generate-beyond-french-dictionary-audio.mjs \
  lib/tools/generate-french-azure-batch.mjs \
  lib/tools/generate-french-daily-lesson-audio.mjs \
  lib/tools/regenerate-french-assets.mjs \
  lib/tools/sync-french-ios.mjs \
  lib/docs/french-assets-commercial-manifest.json \
  lib/docs/french-assets-commercial-regeneration.md
```
