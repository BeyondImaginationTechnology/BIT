# Beyond OS admin Git deployment

The Settings page queues deployments without executing operating-system commands from a web request. A CLI-only cron worker claims the request under an exclusive non-blocking lock, updates `main` with a fast-forward-only merge, copies production files, and writes a protected status record under `var/`.

## Server paths

- Repository checkout: `/home/sites/42b/a/a9823859bb/beyondimagination.co.technology/BIT`
- Public web root: `/home/sites/42b/a/a9823859bb/beyondimagination.co.technology/BIT/frontend/web`
- Private queue and status: `$BEYOND_VAR_PATH/deployments/`
- Worker: `server/cron/deploy-worker.php`
- Deployment script: `tools/deploy-production.sh`

## Cron

Run the worker once per minute with the hosting account's PHP CLI binary:

```cron
* * * * * /usr/bin/php81 /home/sites/42b/a/a9823859bb/beyondimagination.co.technology/BIT/frontend/web/server/cron/deploy-worker.php >/dev/null 2>&1
```

StartCP identifies `/usr/bin/php81` as its PHP 8.1 CLI interpreter. The worker exits when no job is queued, and `flock()` prevents overlapping deployments.

The Daily Studio daily worker also generates the Daily Breath video. Schedule it
once daily after midnight in the timezone set in
`tools/daily-stencil-video/public/daily-breath-video.json`:

```cron
10 0 * * * cd /home/sites/42b/a/a9823859bb/beyondimagination.co.technology/BIT/frontend/web && /usr/bin/php81 server/cron/daily-studio-daily.php >> "$BEYOND_VAR_PATH/logs/daily-studio-daily.log" 2>&1
```

Provide `BEYOND_VAR_PATH` in the cron environment as used by the site's existing
private-storage setup, and ensure the scheduler's local timezone matches the
JSON publishing timezone and its `PATH` includes Node.js. Create the private
`$BEYOND_VAR_PATH/logs/` directory used by the example log redirection. Install
Node.js dependencies on the production host with
`cd tools/daily-stencil-video && npm ci --omit=dev`; PHP CLI must allow
`proc_open`. The video is published to
`/dailybreath/assets/videos/breathing/YYYY-MM-DD.mp4`, with
`/dailybreath/assets/videos/breathing/latest.json` as the current-video pointer.
See the [Daily Breath Remotion configuration and setup](../../tools/daily-stencil-video/README.md#daily-breath-video).

The Beyond Kitchen image draft has a separate daily cron. It needs PHP GD with
JPEG and FreeType support; see the [Kitchen setup](../../beyond-kitchen/README.md#daily-instagram-carousel-draft).
For the site's Vancouver publishing day, add:

```cron
15 6 * * * cd /home/sites/42b/a/a9823859bb/beyondimagination.co.technology/BIT/frontend/web && /usr/bin/php81 server/cron/daily-kitchen-carousel.php >> "$BEYOND_VAR_PATH/logs/daily-kitchen-carousel.log" 2>&1
```

## StartCP deployment shortcut

The StartCP repository checkout is `BIT`, and the live document root is `BIT/frontend/web`. Use this Deployment Script:

```sh
bash tools/deploy-production.sh
```

The script switches the checkout to `main`, fetches `origin/main`, and resets the tracked files to that revision. Because the live document root is inside the checkout, the script updates `BIT` in place and skips copying `frontend/web` into itself. Its default public root is `frontend/web`; set `BEYOND_PUBLIC_ROOT` only for a separate document root. Both StartCP-triggered and cron-triggered deployments write the protected deployment status used by the admin card.

## Preserved content

The deployment excludes `.git`, `.github`, `.cache`, `var`, `config/live.php`, documentation, SQL, tools, exports, mobile projects, pipeline files, signing requests, and repository documentation. Production runtime configuration remains in the private sibling `var/` directory.
