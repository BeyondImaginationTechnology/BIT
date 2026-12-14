# BIT

## Recent website notes

- **Beyond Health & Beyond Kitchen → Beyond ID**: Integrated into Beyond ID (`frontend/web/beyond-id/dashboard/health.php` & `frontend/web/beyond-id/api/health.php`) with unified auth, BIT$ wallet rewards, a **Beyond ID Health Profile** (age, DOB, blood type, height, weight, allergies, medications, conditions), **YTD / Past-Year Trackers** (water, steps, dental, check-ins), and **Ecosystem Recommendations** (Beyond Kitchen missing calories, 05:45 AM wake-up, VIU #40 bus schedule). Standalone iOS/Android apps for Beyond Health and Beyond Kitchen are retired for now.
- **Beyond Browser Icon**: Updated the Beyond Browser icon (center silver-white keyhole + 5 Chrome-inspired orbital flux lines) across `frontend/android/BeyondBrowserAndroid/`, `frontend/web/beyond-browser/`, and `frontend/desktop/BeyondBrowser/build/icon.png`.
- Homepage section links (Phone, Academy, TV, Games, VPN, AI, OS, Market, and What’s New) live in the shared OS shell with colored underlines; the duplicate homepage header navigation is hidden.
- Homepage theme initialization respects a visitor's saved theme before applying a page default.
- Beyond Phone and Beyond Messages share the OS shell, with responsive Dialer and SMS mode links.

## Active handoff: Beyond Tattoo stencil library

Workspace: `C:\Users\Greg\Documents\BIT`

- App: `frontend/web/beyond-tattoo/`
- Public library page: `stencils.php`
- Catalog: `includes/library-catalog.php`
- Bundled artwork: `assets/stencils/<collection>/<NN-title>/`
- Current replacement audit and recovery checklist: `frontend/web/beyond-tattoo/ASSET-REPAIR-HANDOFF.md`

### Current request and findings

The user reported that the stencil page order is scattered and some stencil artwork was replaced by lower-quality material. Before this repair, the page sorted dates only inside each collection section, so overlapping release dates could not display in one chronological sequence across the whole library.

Asset history identifies commit `0b7d013` (`fix(tattoo): align authentic linework across collections...`) as a likely quality regression. For example, `beyond-ancient/03-pharaoh-portrait/stencil-outline.png` went from 378,070 bytes in the parent revision to 60,766 bytes in that commit. Similar large reductions appeared in other ancient and Japanese stencil images.

Visual spot check found a separate content mismatch: the pre-`0b7d013` high-detail outline in `beyond-ancient/03-pharaoh-portrait/` depicts a phoenix, while its catalog metadata says Pharaoh Portrait. The 378 KB file was byte-identical to the Phoenix and Phoenix Chrysanthemum assets, so that restoration was reverted. The checked-in 60 KB pharaoh icon remains until a correct high-detail master is available.

The live page was fetched at `https://beyondimagination.co.technology/beyond-tattoo/stencils.php` on 2026-11-01. It returned 125 cards but still grouped them by collection, so the date sequence jumps backward when the next collection begins. Its Crown & Cross and Angel of Light cards use bundled files; no `uploads/stencil-library` artwork is present in either local checkout (the upload folders contain only `.htaccess`). A second, older Beyond Tattoo snapshot also has no Crown & Cross original.

Asset review confirms two unsafe role mismatches. Crown & Cross has a 66 KB circular schedule-disk diagram as its outline. Its 235 KB `reference-artwork.png` is byte-identical to Beyond Originals' Cathedral Skull art: detailed skull/cathedral linework with a cross, but no crown or roses. Angel of Light has a detailed angel-and-child outline, but it includes a BIT Atom / Bitcoin logo at the base. Its `reference-artwork.png` is byte-identical to Nio Guardians / Raijin artwork, so it must not be used for Angel of Light. Many folders also have duplicate low-resolution WebP support files; a scan found this pattern in 100 stencil folders. Keep these cards visible and do not substitute unrelated neighboring art for missing print masters.

A cross-title scan of the Season 1 artwork also found exact duplicates: Sacred Scarab used Kitsune/Koi art, Sekhmet used Shishi art, Isis used Yin Yang Waves, and other Egyptian files reused Japanese or gothic designs. Hannya, Oni, Dragon, Koi, Samurai, Geisha, Tiger, and Snake outlines also matched unrelated titles. Those 43 earlier high-resolution restorations were reset to the checked-in versions instead of leaving polished but incorrect art in the library. Remaining examples in the checked-in set include the same angel-and-child image under Raijin Drummer and Nio Guardians, a chain lantern under Japanese Legends' Nio Guardians, and poster artwork in Dark Realism's final three outline slots.

Season 2 remains out of scope. Its assets were not audited or changed.

### Handoff status

- `stencils.php` collects matching cards across collections, applies the selected sort globally, labels each card with its collection, and preserves catalog order when dates tie.
- An earlier size-based restore touched 47 PNGs. A content audit found 43 were exact cross-title duplicates or visibly mismatched, so those were reset to the checked-in versions. Four title-matching Japanese Legends outlines remain restored: Kitsune Mask, Phoenix, and Raijin (Kitsune's outline and print-ready pair).
- Page and download-library asset lookup prefers uploaded PNG/JPG originals over uploaded WebP copies. For bundled assets, it uses the exact requested WebP role before trying sibling PNG/JPG files, preventing a mismatched PNG from another design from appearing as reference artwork.
- Current asset work: the audit identified 22 Season 1 master replacements and 31 Autumn Ink stylesheet replacements. All 31 Autumn Ink paths currently exist, but visual review found exact duplicate groups and incomplete sheets; see `frontend/web/beyond-tattoo/ASSET-REPAIR-HANDOFF.md` for the per-asset list and recovery checklist. No new images have been generated yet.
- Image generation constraints: CLI image generation was explicitly declined. The built-in image generator is unavailable in this session; Figma's generator is available but spends Figma AI credits and places images in a new Figma file before export. Do not use it without explicit approval. Recheck local upload directories for originals first.
- Season 2 remains out of scope. Its assets were not audited or changed.
- PHP syntax validation (`php -l frontend/web/beyond-tattoo/stencils.php`) and `git diff --check` pass.
- Do not upload or deploy automatically. The user handles manual StartCP deployment; report local Git state separately from production state.
- Other dirty work is present in `frontend/desktop/JaguarWorkspace/` and `frontend/web/beyond-tv/`, including Jaguar source/build files and Beyond TV API/channel/data files. These were not part of this stencil repair; preserve them and do not stage or restore them incidentally.
