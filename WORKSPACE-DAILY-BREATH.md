# Daily Breath — Standalone Branch Workspace

This lightweight orphan branch (`daily-breath`) packages **Daily Breath** and its minimal shared bootstrap/auth dependencies using the exact relative directory structure of the `BIT` monorepo.

## Fast Independent Clone

```bash
git clone --single-branch -b daily-breath https://github.com/BeyondImaginationTechnology/BIT.git daily-breath
cd daily-breath
```

## Project Paths

- `frontend/web/dailybreath`
- `frontend/IOS/DailyBreathApple`
- `frontend/android/DailyBreathAndroid`
- `frontend/web/ai`
- `frontend/web/beyond-french/includes`
- `frontend/web/beyond-french/config/narration.php`
- `frontend/web/server/admin/dailybreath.php`
- `frontend/web/server/admin/daily-studio/dailybreath-content.php`
- `frontend/web/server/admin/daily-studio/dailybreath-story.php`
- `frontend/web/server/admin/daily-studio/dailybreath-tv.php`
- `frontend/web/server/admin/daily-studio/api/dailybreath-schedule.php`
- `frontend/web/server/admin/daily-studio/api/generate-dailybreath-story.php`
- `frontend/web/server/admin/daily-studio/api/render-dailybreath-story.php`
- `frontend/web/server/admin/daily-studio/api/save-dailybreath-verse.php`
- `frontend/web/server/cron/daily-breath-tv-devotional.php`
- `frontend/web/server/cron/daily-breath-tv-narration.php`
- `frontend/web/server/cron/daily-breath-tv-verse.php`
- `frontend/web/server/cron/daily-breath-video.php`
- `backend/sql/dailybreath_bible_academy.sql`
- `backend/sql/dailybreath_ios_2_3_audio.sql`
- `backend/sql/dailybreath_web_1_2.sql`
- `backend/sql/dailybreath_web_2_3.sql`
- `lib/tools/dailybreath-tv-worker`
- `lib/tools/build-dailybreath-quran.mjs`
- `lib/tools/extend-dailybreath-library.mjs`
- `lib/tools/generate-dailybreath-azure-audio.mjs`
- `lib/tools/sync-dailybreath-web-quran.mjs`
- `lib/tools/verify-dailybreath-1.5.mjs`
- `lib/tools/verify-dailybreath-expansion.mjs`
- `lib/tools/verify-dailybreath-web-1.5.mjs`
- `lib/docs/dailybreath-native-2.5-three-apps.md`
- `lib/docs/ci/DAILYBREATH_TESTFLIGHT_RELEASE.md`
- `.github/workflows/dailybreath-tv-worker.yml`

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

Entry point: `http://127.0.0.1:8080/dailybreath/`

## Syncing Changes Back to `main`

Because all file paths match `main` 1:1, commits can be cherry-picked or checked out directly onto `main`:

```bash
git fetch origin daily-breath
git checkout -b feat/daily-breath-sync origin/main
git checkout origin/daily-breath -- \
  frontend/web/dailybreath \
  frontend/IOS/DailyBreathApple \
  frontend/android/DailyBreathAndroid \
  frontend/web/ai \
  frontend/web/beyond-french/includes \
  frontend/web/beyond-french/config/narration.php \
  frontend/web/server/admin/dailybreath.php \
  frontend/web/server/admin/daily-studio/dailybreath-content.php \
  frontend/web/server/admin/daily-studio/dailybreath-story.php \
  frontend/web/server/admin/daily-studio/dailybreath-tv.php \
  frontend/web/server/admin/daily-studio/api/dailybreath-schedule.php \
  frontend/web/server/admin/daily-studio/api/generate-dailybreath-story.php \
  frontend/web/server/admin/daily-studio/api/render-dailybreath-story.php \
  frontend/web/server/admin/daily-studio/api/save-dailybreath-verse.php \
  frontend/web/server/cron/daily-breath-tv-devotional.php \
  frontend/web/server/cron/daily-breath-tv-narration.php \
  frontend/web/server/cron/daily-breath-tv-verse.php \
  frontend/web/server/cron/daily-breath-video.php \
  backend/sql/dailybreath_bible_academy.sql \
  backend/sql/dailybreath_ios_2_3_audio.sql \
  backend/sql/dailybreath_web_1_2.sql \
  backend/sql/dailybreath_web_2_3.sql \
  lib/tools/dailybreath-tv-worker \
  lib/tools/build-dailybreath-quran.mjs \
  lib/tools/extend-dailybreath-library.mjs \
  lib/tools/generate-dailybreath-azure-audio.mjs \
  lib/tools/sync-dailybreath-web-quran.mjs \
  lib/tools/verify-dailybreath-1.5.mjs \
  lib/tools/verify-dailybreath-expansion.mjs \
  lib/tools/verify-dailybreath-web-1.5.mjs \
  lib/docs/dailybreath-native-2.5-three-apps.md \
  lib/docs/ci/DAILYBREATH_TESTFLIGHT_RELEASE.md \
  .github/workflows/dailybreath-tv-worker.yml
```
