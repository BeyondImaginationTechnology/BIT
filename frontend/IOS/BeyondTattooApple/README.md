# Beyond Tattoo Apple

Native SwiftUI companion app for Beyond Tattoo on iOS. Desktop users install the responsive web app as a PWA.

## Includes

- **Camera-First Main Screen**: Live edge-to-edge camera viewfinder with Snapchat-style interactive tattoo toolbar.
- **Real-Time AR Tattoo Placement**: Drag, pinch-to-zoom scale, two-finger rotation, horizontal mirroring, and opacity tuning over live skin feed.
- **Ink Style & Blend Modes**: Realistic Violet Trace stencil transfer carbon look, fresh jet-black ink bloom, healed matte charcoal, and white highlight stencil linework.
- **Snapchat-Style Lens/Stencil Carousel**: Horizontal scrolling disc selector switching between today's drop, Autumn Ink flash sheets, and custom camera roll imports via PhotosPicker.
- **Anatomical Body Alignment Guides**: Overlay guides for forearm/wrist, bicep/shoulder, chest/sternum, ribcage, spine/back, calf/shin, and collarbone.
- **Composite Photo Capture & Sharing**: High-resolution camera snapshot compositing placed tattoos onto skin with native saving and iOS ShareLink.
- **Version 1.2 Asset-Backed Daily Stencil**: Preview, save state, reward bits, and complete studio pack download links.
- **Collection Browser**: Populated from the shared library manifest; only drops with actual preview and print-ready files appear.
- **Healing Tracker**: Timeline for photo logs and care milestones.
- **Location-Aware Canadian Studio Directory**: Ranked nearest 10 studios in kilometres with walk-in badges.
- **Beyond ID Beta & Needle Bot**: Role switching for collectors, artists, and studios, plus AI tattoo idea consultation.

## Build

Generate the Xcode project from the site root:

```sh
cd BeyondTattooApple
xcodegen generate
```

Then open `BeyondTattoo.xcodeproj` and run `BeyondTattoo-iOS`.
