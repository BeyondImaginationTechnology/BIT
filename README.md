# Beyond Imagination Technology

BIT is a web platform and connected product ecosystem. The main public site is a PHP application at `frontend/web/index.php`.

## Repository layout

| Path | Contents |
| --- | --- |
| `frontend/web/` | Public website and web applications |
| `frontend/IOS/` | iOS applications |
| `frontend/desktop/` | Desktop applications |
| `backend/` and `server/` | Server-side services and deployment workers |
| `lib/` | Shared code, tools, and documentation |
| `tools/` | Deployment and maintenance scripts |

## Production deployment

Production deployment is managed through StartCP Git. Set its **Deployment Script** to:

```sh
/bin/bash tools/deploy-production.sh
```

The same command is declared in `.cpanel.yml`. The script updates `main` and publishes `frontend/web`; it handles a checkout rooted at `public_html` and supports `BEYOND_PUBLIC_ROOT` for other layouts. Pushing to GitHub does not trigger a deployment.

See [`lib/docs/deployment/ADMIN-GIT-DEPLOYMENT.md`](lib/docs/deployment/ADMIN-GIT-DEPLOYMENT.md) for hosting and worker details.
