# Beyond Games for Apple (iOS & iPadOS Pilot)

Native SwiftUI, SceneKit 3D, and WebKit-bridged iOS/iPadOS pilot hub for **Beyond Games** (`technology.co.beyondimagination.beyondgames`).

## Included in the Pilot Build

1. **The Playable Five (100% Offline Native SwiftUI Engines)**:
   - **Bit Runner** — 60fps 3-lane dodge & data-core sprint with swipe, tap, and hardware `GCController` gamepad input.
   - **Beyond Hoop** — Timed rooftop streetball shootout with moving sweet-spot release meter, parabolic ball flight, and fire streaks.
   - **Zak’s Kitchen Rush** — Haitian & American culinary ticket rush (*Griot & Pikliz*, *Diri ak Djon Djon*, *Smash Burger*, *Spiced Plantain Bowl*).
   - **Tattoo Master** — Touch & Apple Pencil stencil tracing studio with real-time path deviation and coverage scoring.
   - **French Quest** — Interactive dialogue tour across Montréal, Paris, and Port-au-Prince with offline `AVSpeechSynthesizer` French pronunciation.
2. **Real-Time SceneKit 3D Stage (`SceneKitStageView`)**:
   - Interactive orbit-camera 3D stage with studio lighting presets (`Cyber Neon`, `Solar Gold`, `Deep Space`).
   - Automatically loads exported Tripo 3D + Blender `.usdz` or `.scn` models placed in `Resources/Models3D/` (`space-ship-hero.usdz`, `car-cyber-drift.usdz`, `skate-park-kit.usdz`, `chef-zak.usdz`, `hoop-street-goal.usdz`, `bit-atom-coin.usdz`), with procedural PBR 3D fallbacks active immediately.
3. **Fair-Play Progression**:
   - Enforces the **100 daily demo `bit$` cap**, local Beyond ID callsign, watchlist sync, and 10 skill achievements.

## Building Locally on macOS

```bash
cd frontend/IOS/BeyondGamesApple
xcodegen generate
open BeyondGames.xcodeproj
```
