import SwiftUI

public struct WallpaperVaultView: View {
    @EnvironmentObject private var store: MarketStore
    @State private var selectedWallpaper: WallpaperItem? = nil

    public init() {}

    public var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 20) {
                    // Header Card
                    VStack(alignment: .leading, spacing: 6) {
                        Text("THE 4K WALLPAPER VAULT")
                            .font(.system(size: 22, weight: .black))
                            .foregroundStyle(.white)

                        Text("Complimentary with every BIT Atom Hoodie order. Tap any piece to preview on your lock screen and save in ultra-high resolution.")
                            .font(.system(size: 13, weight: .regular))
                            .foregroundStyle(.secondary)
                            .lineSpacing(2)
                    }
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .padding(.horizontal, 18)
                    .padding(.top, 10)

                    // Wallpaper Grid
                    LazyVGrid(columns: [GridItem(.flexible()), GridItem(.flexible())], spacing: 14) {
                        ForEach(store.wallpapers) { item in
                            wallpaperTile(item)
                        }
                    }
                    .padding(.horizontal, 18)
                }
                .padding(.bottom, 30)
            }
            .background(Color(red: 0.04, green: 0.05, blue: 0.08).ignoresSafeArea())
            .navigationTitle("4K Wallpapers")
            .navigationBarTitleDisplayMode(.inline)
            .sheet(item: $selectedWallpaper) { item in
                WallpaperDetailView(wallpaper: item)
            }
        }
    }

    private func wallpaperTile(_ item: WallpaperItem) -> some View {
        Button {
            selectedWallpaper = item
        } label: {
            VStack(alignment: .leading, spacing: 10) {
                // Visual Aspect Box (16:10 / 9:16)
                WallpaperCanvas(wallpaper: item, size: CGSize(width: 160, height: 240))
                    .frame(height: 220)
                    .clipShape(RoundedRectangle(cornerRadius: 18))
                    .overlay(
                        RoundedRectangle(cornerRadius: 18)
                            .stroke(Color.white.opacity(0.1), lineWidth: 1)
                    )

                VStack(alignment: .leading, spacing: 2) {
                    Text(item.collection.uppercased())
                        .font(.system(size: 9, weight: .black))
                        .foregroundStyle(Color.cyan)

                    Text(item.title)
                        .font(.system(size: 13, weight: .bold))
                        .foregroundStyle(.white)
                }
            }
        }
    }
}

public struct WallpaperCanvas: View {
    let wallpaper: WallpaperItem
    let size: CGSize

    public init(wallpaper: WallpaperItem, size: CGSize) {
        self.wallpaper = wallpaper
        self.size = size
    }

    public var body: some View {
        ZStack {
            LinearGradient(
                colors: wallpaper.gradientColors,
                startPoint: .topLeading,
                endPoint: .bottomTrailing
            )

            // Starfield particle dots
            Canvas { context, canvasSize in
                var rng = SystemRandomNumberGenerator()
                for _ in 0..<45 {
                    let x = CGFloat.random(in: 0...canvasSize.width, using: &rng)
                    let y = CGFloat.random(in: 0...canvasSize.height, using: &rng)
                    let radius = CGFloat.random(in: 0.8...2.2, using: &rng)
                    let opacity = Double.random(in: 0.2...0.9, using: &rng)
                    context.opacity = opacity
                    context.fill(Path(ellipseIn: CGRect(x: x, y: y, width: radius, height: radius)), with: .color(.white))
                }
            }

            // Central motif
            if wallpaper.id == "atom-core" {
                AtomLogoView(size: min(size.width, size.height) * 0.45)
            } else {
                Image(systemName: wallpaper.iconSystemName)
                    .font(.system(size: min(size.width, size.height) * 0.26))
                    .foregroundStyle(
                        LinearGradient(
                            colors: [.white, .white.opacity(0.65)],
                            startPoint: .top,
                            endPoint: .bottom
                        )
                    )
                    .shadow(color: .white.opacity(0.4), radius: 10)
            }
        }
        .frame(width: size.width, height: size.height)
    }
}

public struct WallpaperDetailView: View {
    @Environment(\.dismiss) private var dismiss
    @EnvironmentObject private var store: MarketStore
    let wallpaper: WallpaperItem
    @State private var showingLockScreenOverlay = false

    public var body: some View {
        ZStack {
            Color.black.ignoresSafeArea()

            // Full Screen Wallpaper Canvas
            GeometryReader { proxy in
                WallpaperCanvas(wallpaper: wallpaper, size: proxy.size)
                    .ignoresSafeArea()
            }

            // Simulated iOS Lock Screen Overlay (Optional Toggle)
            if showingLockScreenOverlay {
                VStack(spacing: 6) {
                    Image(systemName: "lock.fill")
                        .font(.system(size: 20))
                        .foregroundStyle(.white.opacity(0.8))
                        .padding(.top, 40)

                    Text("9:41")
                        .font(.system(size: 80, weight: .thin))
                        .foregroundStyle(.white)

                    Text("Monday, November 2")
                        .font(.system(size: 16, weight: .medium))
                        .foregroundStyle(.white.opacity(0.85))

                    Spacer()
                }
                .transition(.opacity)
            }

            // Action Toolbar Bottom
            VStack {
                HStack {
                    Button {
                        dismiss()
                    } label: {
                        Image(systemName: "xmark.circle.fill")
                            .font(.system(size: 30))
                            .foregroundStyle(Color.white.opacity(0.7))
                    }
                    Spacer()

                    Button {
                        withAnimation {
                            showingLockScreenOverlay.toggle()
                        }
                    } label: {
                        HStack(spacing: 6) {
                            Image(systemName: showingLockScreenOverlay ? "clock.badge.checkmark.fill" : "clock")
                            Text("Lock Screen Preview")
                                .font(.system(size: 12, weight: .bold))
                        }
                        .padding(.horizontal, 12)
                        .padding(.vertical, 8)
                        .background(Color.black.opacity(0.65), in: Capsule())
                        .foregroundStyle(.white)
                    }
                }
                .padding()

                Spacer()

                // Save Button Bar
                VStack(spacing: 8) {
                    Button {
                        store.saveWallpaperToPhotos(wallpaper: wallpaper)
                    } label: {
                        HStack(spacing: 8) {
                            Image(systemName: "arrow.down.to.line.circle.fill")
                                .font(.system(size: 18))
                            Text("Save 4K to Photos")
                                .font(.system(size: 15, weight: .black))
                        }
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 16)
                        .background(
                            LinearGradient(colors: [.cyan, .purple], startPoint: .leading, endPoint: .trailing),
                            in: RoundedRectangle(cornerRadius: 16)
                        )
                        .foregroundStyle(.white)
                    }

                    Text("Free Ultra-HD 3840×2160 asset licensed for personal device customization.")
                        .font(.system(size: 11))
                        .foregroundStyle(.white.opacity(0.6))
                        .multilineTextAlignment(.center)
                }
                .padding(.horizontal, 20)
                .padding(.bottom, 24)
            }
        }
    }
}
