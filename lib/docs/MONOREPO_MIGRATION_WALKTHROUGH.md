# Monorepo Migration Walkthrough: `BIT` (`C:\Users\Greg\Documents\BIT`)

The Beyond OS codebase has been migrated into a new standalone, modular Git repository named **`BIT`** located at `C:\Users\Greg\Documents\BIT`, organized into `frontend/`, `backend/`, and `lib/` with curated private storage inside `backend/`.

---

## 1. Directory Structure of `BIT` Repository

```text
C:\Users\Greg\Documents\BIT / (Main Branch Initial Commit: b3dfd43)
├── frontend/
│   ├── web/                     # Web Applications Source & Modules
│   │   ├── app-store/           # BIT App Store web portal
│   │   ├── ai/                  # Jaguar AI web assistant
│   │   ├── beyond-id/           # Beyond ID Single Sign-On & Account Dashboard
│   │   ├── beyond-tv/           # Beyond TV streaming platform
│   │   ├── beyond-tattoo/       # Beyond Tattoo studio storefront & Needle Bot
│   │   ├── dailybreath/         # Daily Breath faith & wellness web app
│   │   ├── beyond-french/       # Beyond French language learning
│   │   ├── beyond-kitchen/      # Beyond Kitchen culinary app
│   │   ├── beyond-health/       # Beyond Health wellness app
│   │   ├── beyond-math/         # Beyond Math learning app
│   │   ├── beyond-market/       # Beyond Market creator commerce
│   │   ├── os/                  # BIT OS web portal & landing page
│   │   └── index.php            # Root BIT 3.0 homepage & root web pages
│   │
│   ├── android/                 # Native Android Applications
│   │   ├── DailyBreathAndroid/
│   │   ├── BeyondFrenchAndroid/
│   │   ├── JaguarAndroid/
│   │   ├── BeyondTVAndroid/
│   │   ├── BeyondTattooAndroid/
│   │   ├── BeyondGamesAndroid/
│   │   ├── BeyondSpaceAndroid/
│   │   ├── BeyondBabyNamesAndroid/
│   │   ├── BeyondKitchenAndroid/
│   │   ├── BeyondOSAndroid/
│   │   ├── beyond-os-android/
│   │   └── beyond-os-mobile/
│   │
│   ├── ios/                     # Native Apple / iOS / macOS / tvOS Applications
│   │   ├── DailyBreathApple/
│   │   ├── BeyondFrenchApple/
│   │   ├── JaguarApple/
│   │   ├── BeyondTVApple/
│   │   ├── BeyondTattooApple/
│   │   ├── BeyondHealthApple/
│   │   ├── BeyondMathApple/
│   │   ├── BeyondSpaceApple/
│   │   ├── BeyondWalletApple/
│   │   ├── BeyondBabyNamesApple/
│   │   ├── BeyondKitchenApple/
│   │   ├── FrenchQuestApple/
│   │   ├── BeyondOSApple/
│   │   └── BeyondMusicApple/
│   │
│   └── desktop/                 # Cross-Platform Desktop Workspace
│       ├── JaguarWorkspace/     # Tauri / React desktop workspace
│       └── beyond-os-desktop/   # BIT OS Desktop system packages
│
├── backend/
│   ├── api/                     # Backend API Microservices & Endpoints
│   ├── server/                  # Server Management, Cron Workers & Admin Controllers
│   ├── sql/                     # Database Schemas & Migrations
│   ├── db/                      # Production SQLite Databases (curated from var/db/)
│   ├── data/                    # Runtime JSON State (curated from var/data/)
│   ├── cache/                   # Voice & Media Caches (curated from var/cache/)
│   ├── keys/                    # Security Keys (curated from var/analytics/ and var/android_keys/)
│   ├── config/                  # Live Credentials (curated from var/config/live.php)
│   ├── deployments/             # Deployment Records & History (curated from var/deployments/)
│   └── logs/                    # System Logs (curated from var/logs/)
│
└── lib/
    ├── core/                    # Shared Core Libraries & Bootstrap
    │   ├── config/              # Bootstrap & Environment Configuration
    │   └── includes/            # Ecosystem Helpers, Auth Checks, DI
    ├── docs/                    # Architecture Documentation & Deployment Guides
    └── tools/                   # Build Automation, Remotion Renderers & Blender Scripts
```

---

## 2. Curated Private Storage in `backend/`

Extracted and curated from `var.zip`:
- **`backend/db/`**: Active production SQLite databases (`beyond-os.sqlite`, `beyond-french.sqlite`, `daily-studio.sqlite`, `learning-academy.sqlite`, `beyond-baby-names.sqlite`, `beyond-health.sqlite`).
- **`backend/data/`**: Runtime app state (`beyond-kitchen/dinner-rates.json`, `beyond-tattoo/stencil-day.json`, `beyond-tv/channel-1-library-state.json`, `daily-studio/africa-expansion.json`).
- **`backend/cache/`**: Voice narration MP3 cache (`cache/voices/`) and TV episode metadata cache (`cache/beyond-tv/`).
- **`backend/keys/`**: Security keys (`visitor-hash.key`, `keys.txt`, `guest-ip.key`).
- **`backend/config/`**: Live environment credentials (`backend/config/live.php`).
- **`backend/deployments/`**: Deployment status, locks, and historical run logs.
- **Omitted**: Stale `.nfs*` lock files, historical recovery archives (`deploy-recovery-*`), and temporary stencil PNG buffers.

---

## 3. End-to-End System Wiring & Bootstrap

1. **Path Constants ([`lib/core/config/bootstrap.php`](file:///C:/Users/Greg/Documents/BIT/lib/core/config/bootstrap.php))**:
   - `BIT_ROOT`: Root repository path (`C:\Users\Greg\Documents\BIT`)
   - `BIT_FRONTEND`: `BIT_ROOT/frontend`
   - `BIT_BACKEND`: `BIT_ROOT/backend`
   - `BIT_LIB`: `BIT_ROOT/lib`
2. **Curated Storage Resolver**:
   - `beyond_private_root()` automatically maps to `BIT_BACKEND` (resolving `backend/db/`, `backend/data/`, `backend/cache/`, `backend/config/live.php`, `backend/keys/`).
3. **Repository Status**:
   - Initialized `git init -b main` in `C:\Users\Greg\Documents\BIT` with initial commit (`b3dfd43`).
   - Clean working tree with 5,480 files across `frontend/`, `backend/`, and `lib/`.
