# The Day Breath (v0.1.0 / 2.4.1 Update & Native Apps Audit)

## Executive Summary
This document records the architectural improvements, faith isolation audit, native apps review audit, and App Store rebrand for **The Day Breath** (`thedaybreath.technology.co.beyondimagination`), version `0.1.0` (Build `1`), submitted to App Store Connect under App Record ID `6823896043`.

---

## 1. Faith Isolation Bug & Resolution Audit
### Symptom
When a user had previously selected the Muslim tradition and later switched faith selection to Christian in Settings, the Home screen button still displayed Quran verses (e.g., `Open Today · 94:5 الشرح`), and the Today view retained Quranic devotionals and challenges.

### Root Cause
1. `DailyBreathStore` cached the active day's API verse in `@Published var verse`.
2. When the faith was switched to `.bible`, `syncedTradition` (`quran`) no longer matched `tradition` (`bible`).
3. `dailyVerse(for: tradition)` fell back to `baseVerse = verse`, which still contained the Quran verse from the previous sync.
4. `InterfaithDailyContent.verse(for: .bible, ..., bibleVerse: baseVerse, ...)` returned `bibleVerse` directly, leaking the Quran reference into the Christian view.
5. In `FeatureViews.swift`, `SettingsAboutView.onChange(of: traditionID)` only invoked `store.publishSelectedFaithContent()` without resetting state or re-fetching.

### Fix Applied
1. **Defensive Base Scripture Guard**: `dailyVerse(for: tradition)` now enforces that if `syncedTradition != nil && syncedTradition != .bible`, `baseBibleVerse` strictly falls back to `RecoveryContent.verseOfTheDay(for: date) ?? .daily`. The Quran or Tanakh verse can never be treated as the baseline Christian scripture.
2. **Unified Faith Switch Routine (`selectFaithTradition(_:)`)**:
   - Resets `syncedDailyVerse`, `syncedTradition`, `syncedLocale`, and `approvedContent` to `nil`.
   - Immediately loads baseline bundled content via `loadBundledDailyContent(for: Date())`.
   - Re-broadcasts widget timelines.
   - Asynchronously triggers `refreshToday()` to fetch approved faith-specific remote content.
3. **Reactive Settings & Deep Linking**:
   - `SettingsAboutView.onChange(of: traditionID)` calls `store.selectFaithTradition(newTradition)`.
   - `RootView.openDeepLink(_:)` triggers `store.selectFaithTradition(...)` when handling `dailybreath://bible`, `dailybreath://torah`, or `dailybreath://quran`.
   - `TodayView.onChange(of: traditionID)` immediately aligns audio narration and TV preview blocks.

---

## 2. Home Player & TV Channel Faith Review Audit
### Feature Behavior
The Daily Breath TV player embedded on the **Today** tab now has dynamic faith programming alignment:
- When Christian faith is selected: Default programming sets to **Christian programming** (`daily-bible-` video streams) or Full programming.
- When Muslim faith is selected: Automatically sets to **Muslim programming** (`daily-quran-` video streams).
- When Jewish faith is selected: Automatically sets to **Judaism programming** (`daily-torah-` video streams).
- Switching the faith picker immediately invalidates the player task (`task(id: "\(tvProgramming.id)-\(traditionID)")`), halts ongoing audio narration, and reloads the appropriate faith stream with Pacific Time schedule synchronization.

---

## 3. Rebrand & App Store Configuration (`0.1.0`)
| Property | Old Value | New Value (Rebrand) |
|---|---|---|
| **App Name** | The Daily Breath | **The Day Breath** |
| **Bundle ID** | `technology.co.beyondimagination.thedailybreath` | `thedaybreath.technology.co.beyondimagination` |
| **Marketing Version** | `2.4` | `0.1.0` |
| **Build Number** | `5` | `1` |
| **Team ID** | `FK9QM3VUNH` | `FK9QM3VUNH` |
| **App Store Connect App ID** | Legacy ID | `6823896043` |
| **App Groups** | `group.technology.co.beyondimagination.thedailybreath` | `group.thedaybreath.technology.co.beyondimagination` & legacy dual-write |
| **Ubiquity KVStore** | `...thedailybreath` | `...thedaybreath.technology.co.beyondimagination` |

---

## 4. Native Apps Suite Audit
Beyond Imagination Technologies native portfolio differentiation:
1. **The Day Breath (`thedaybreath.technology.co.beyondimagination`)**: Offline-first interfaith spiritual wellness and addiction recovery app supporting Christian, Jewish, and Muslim sacred texts, right-to-left readers, and scheduled video TV.
2. **Beyond TV (`technology.co.beyondimagination.beyondtv`)**: Live FAST streaming channel viewer with native EPG, picture-in-picture, and HLS streaming.
3. **Beyond OS (`co.beyondimagination.BeyondOSApple`)**: BeyondWebs cloud console, terminal emulator, remote desktop (VNC/RDP/SSH), and Beyond-ID ecosystem manager.
4. **Beyond French (`technology.co.beyondimagination.beyondfrench`)**: Interactive French language acquisition engine with spaced repetition and voice evaluation.
