# Beyond Tattoo asset repair handoff

Updated: 2026-11-01

## Scope and state

- Repair the numbered Season One masters and all 31 Autumn Ink stylesheet images.
- Season One has 55 designs across Divine Realism, Beyond Ancient, Japanese Legends, and Dark Realism. The audit identified 22 master entries needing corrected artwork.
- Autumn Ink has 31 dated entries and 31 existing PNG files. Presence checks pass, but visual review found duplicate images and several sparse, incomplete, or title-mismatched sheets. All 31 need distinct replacement sheets.
- Season Two assets and other collections remain untouched.
- No asset generation has run in this repair. Current local assets are preserved. No production upload or deployment has occurred; Greg deploys manually.
- CLI image generation is explicitly declined. The built-in image-generation tool is not available in this Codex session. Figma's raster generator is available, but each call spends Figma AI credits and requires a new Figma file; wait for explicit approval before using it. If approved, export generated raster files back into this workspace and preserve current versions for rollback.

## Season One master replacements (22)

Replace the master artwork for these exact catalog folders. Keep each design's `stencil-outline.png` and `stencil-print-ready.png` semantically matched to its title. A preview must not keep showing different artwork after a master is repaired.

| Collection | Folder | Audit finding |
| --- | --- | --- |
| Divine Realism | `03-sacred-heart` | Current art includes text/branding. |
| Divine Realism | `06-dove-radiant-cross` | Current art includes title/date text and branding. |
| Divine Realism | `09-crown-cross` | Outline is a circular schedule-disk diagram, not Crown & Cross tattoo art. |
| Divine Realism | `10-angel-of-light` | Angel-and-child image contains a BIT Atom/Bitcoin mark; available reference art belongs to unrelated Japanese designs. |
| Beyond Ancient | `03-pharaoh-portrait` | Current outline is a low-detail labeled diagram; an older larger file was duplicate Phoenix art. |
| Beyond Ancient | `04-sacred-scarab` | Current outline is a low-detail labeled diagram; previous replacement was unrelated Kitsune/Koi art. |
| Beyond Ancient | `05-sekhmet` | Current outline is a low-detail labeled diagram; previous replacement was unrelated Shishi art. |
| Beyond Ancient | `06-isis` | Current outline is a low-detail labeled diagram; previous replacement was unrelated Yin Yang Waves art. |
| Beyond Ancient | `07-pyramid-gateway` | Current outline is a low-detail labeled diagram. |
| Beyond Ancient | `08-osiris` | Current outline is a low-detail labeled diagram. |
| Beyond Ancient | `09-bastet` | Current outline is a low-detail labeled diagram. |
| Beyond Ancient | `10-egyptian-sacred-symbols` | Current outline is a low-detail labeled diagram. |
| Beyond Ancient | `11-hieroglyphic-guardian` | Current outline is a low-detail labeled diagram. |
| Beyond Ancient | `12-ornamental-egyptian-frame` | Current outline is a low-detail labeled diagram. |
| Japanese Legends | `01-hannya-mask` | Current outline is a labeled diagram. |
| Japanese Legends | `02-oni-warrior` | Current outline is a labeled diagram. |
| Japanese Legends | `05-samurai-portrait` | Current outline is a labeled diagram. |
| Japanese Legends | `08-snake-chrysanthemum` | Current outline is a labeled diagram. |
| Japanese Legends | `15-nio-guardians` | Current art is a chained lantern, not Agyo/Ungyo guardians. |
| Dark Realism | `16-dark-seraph` | Outline role contains poster/card artwork. |
| Dark Realism | `17-possessed-statue` | Outline role contains poster/card artwork. |
| Dark Realism | `18-final-judgment` | Outline role contains poster/card artwork. |

The four already restored Japanese files that match their titles are Kitsune Mask (outline and print-ready pair), Phoenix outline, and Raijin outline. Do not replace these without a title/content review. Do not reuse known duplicate or wrong-title legacy images as sources.

## Autumn Ink 31/31 stylesheet replacements

The JSON already contains a per-release composition, linework, contrast, texture, and transfer brief. Use those fields as the prompt source, requiring a clean white background, black tattoo flash linework, no text/logo/watermark, 12 separated motifs, and the release's specific subject. Make the 31 sheets visually distinct from one another. Save reviewed replacements as versioned files and update only the matching `asset` field in `data/autumn-ink-stylesheets.json`; keep existing PNGs for rollback.

| # | Release | Current asset |
| ---: | --- | --- |
| 01 | Pumpkin Harvest | `assets/stylesheets/autumn-ink-01-pumpkin-harvest.png` |
| 02 | Midnight Harvest Flash | `assets/stylesheets/autumn-ink-02-midnight-harvest.png` |
| 03 | Thorned Harvest Flash | `assets/stylesheets/autumn-ink-03-thorned-harvest.png` |
| 04 | Harvest Haunts Flash | `assets/stylesheets/autumn-ink-04-harvest-haunts.png` |
| 05 | Witching Harvest Flash | `assets/stylesheets/autumn-ink-05-witching-harvest.png` |
| 06 | Midnight Reliquary Flash | `assets/stylesheets/autumn-ink-06-midnight-reliquary.png` |
| 07 | Corn, Hay & Rusted Tools | `assets/stylesheets/autumn-ink-07-corn-hay-rusted-tools.png` |
| 08 | Cursed Lanterns | `assets/stylesheets/autumn-ink-08-cursed-lanterns.png` |
| 09 | Shadowed Woodlands | `assets/stylesheets/autumn-ink-09-shadowed-woodlands.png` |
| 10 | Spectral Botanicals | `assets/stylesheets/autumn-ink-10-spectral-botanicals.png` |
| 11 | Obsidian Ravens | `assets/stylesheets/autumn-ink-11-obsidian-ravens.png` |
| 12 | Ancient Runes & Bones | `assets/stylesheets/autumn-ink-12-ancient-runes-bones.png` |
| 13 | Moonlit Scythes | `assets/stylesheets/autumn-ink-13-moonlit-scythes.png` |
| 14 | Gothic Cathedrals & Gargoyles | `assets/stylesheets/autumn-ink-14-gothic-cathedrals.png` |
| 15 | Grim Reaper Relics | `assets/stylesheets/autumn-ink-15-grim-reaper-relics.png` |
| 16 | Poisonous Nightshade | `assets/stylesheets/autumn-ink-16-poisonous-nightshade.png` |
| 17 | Enchanted Cauldron Spells | `assets/stylesheets/autumn-ink-17-enchanted-cauldron-spells.png` |
| 18 | Haunted Manor & Iron Gates | `assets/stylesheets/autumn-ink-18-haunted-manor-iron-gates.png` |
| 19 | Phantom Mirrors | `assets/stylesheets/autumn-ink-19-phantom-mirrors.png` |
| 20 | Crypt Keepsakes | `assets/stylesheets/autumn-ink-20-crypt-keepsakes.png` |
| 21 | Black Cat & Crescent Moon | `assets/stylesheets/autumn-ink-21-black-cat-moon.png` |
| 22 | Vampiric Roses | `assets/stylesheets/autumn-ink-22-vampiric-roses.png` |
| 23 | Plague Doctor Alchemy | `assets/stylesheets/autumn-ink-23-plague-doctor.png` |
| 24 | Skeleton Key & Lock | `assets/stylesheets/autumn-ink-24-skeleton-key-lock.png` |
| 25 | Hallow’s Web & Spider | `assets/stylesheets/autumn-ink-25-hallows-web-spider.png` |
| 26 | Mourning Veil & Candles | `assets/stylesheets/autumn-ink-26-mourning-veil.png` |
| 27 | Cursed Hourglass | `assets/stylesheets/autumn-ink-27-cursed-hourglass.png` |
| 28 | Howling Wolf & Full Moon | `assets/stylesheets/autumn-ink-28-howling-wolf.png` |
| 29 | Fiendish Gargoyle | `assets/stylesheets/autumn-ink-29-fiendish-gargoyle.png` |
| 30 | All Hallows’ Eve Threshold | `assets/stylesheets/autumn-ink-30-hallows-threshold.png` |
| 31 | Halloween Night Masterpiece | `assets/stylesheets/autumn-ink-31-halloween-night.png` |

Exact duplicate groups found by image hash:

- 05 Witching Harvest Flash = 26 Mourning Veil & Candles.
- 10 Spectral Botanicals = 16 Poisonous Nightshade.
- 07 Corn, Hay & Rusted Tools = 21 Black Cat & Crescent Moon = 28 Howling Wolf & Full Moon.
- 02 Midnight Harvest Flash = 23 Plague Doctor Alchemy = 30 All Hallows’ Eve Threshold.

Other visually reviewed sheets include sparse/incomplete or repeated simple-icon art: 09 Shadowed Woodlands, 10 Spectral Botanicals, 11 Obsidian Ravens, 12 Ancient Runes & Bones, 13 Moonlit Scythes, 15 Grim Reaper Relics, 19 Phantom Mirrors, 20 Crypt Keepsakes, 24 Skeleton Key & Lock, 25 Hallow’s Web & Spider, 22 Vampiric Roses, 27 Cursed Hourglass, and 29 Fiendish Gargoyle.

## Completion checklist

1. Locate and reuse any correct uploaded originals first. Earlier local upload-directory checks found only `.htaccess`; recheck before generating because another agent or sync may have added assets.
2. Generate/export only after the image tool and its usage/cost route are explicitly available. CLI generation was declined. The current Figma route is paid; do not spend credits unless approved.
3. Review a contact sheet for all replacements and reject title mismatches, logos, embedded labels, duplicate compositions, muddy shading, merged lines, or poor motif separation.
4. For Season One, verify subject/title match and true black outline transfer quality; preserve old files as versioned backups when promoting replacements into the canonical roles.
5. For Autumn Ink, verify all 31 assets are unique, update the matching JSON `asset` paths, and confirm the page still reports 31/31 available.
6. Run focused PHP/JSON/path checks and `git diff --check`. Preserve unrelated worktree changes.
7. Greg deploys manually. Do not deploy, upload, or claim production changed.
