import SwiftUI

public struct RootView: View {
    @StateObject private var store = GamesStore.shared
    private let neonPurple = Color(hex: "#8E5CFF")

    public init() {}

    public var body: some View {
        TabView {
            NavigationStack {
                ArcadeHubView()
            }
            .tabItem {
                Label("Arcade", systemImage: "gamecontroller.fill")
            }

            NavigationStack {
                Studio3DShowcaseTabView()
            }
            .tabItem {
                Label("3D Stage", systemImage: "cube.transparent.fill")
            }

            NavigationStack {
                CatalogBrowserTabView()
            }
            .tabItem {
                Label("Catalogue", systemImage: "square.grid.2x2.fill")
            }

            NavigationStack {
                BeyondIDProfileTabView()
            }
            .tabItem {
                Label("Beyond ID", systemImage: "person.crop.circle.badge.checkmark")
            }
        }
        .tint(neonPurple)
        .environmentObject(store)
    }
}

// MARK: - TAB 1: ARCADE HUB (PLAYABLE 5 PILOT LAUNCHER)

public struct ArcadeHubView: View {
    @EnvironmentObject private var store: GamesStore
    @State private var playingGame: PilotGame? = nil

    public var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 20) {
                heroBanner

                dailyCapStrip

                if let padName = store.connectedControllerName {
                    HStack(spacing: 10) {
                        Image(systemName: "gamecontroller.fill")
                            .foregroundStyle(Color(hex: "#61F5D7"))
                        Text("Controller Ready: \(padName)")
                            .font(.caption.weight(.bold))
                        Spacer()
                        Text("ACTIVE")
                            .font(.caption2.weight(.heavy))
                            .foregroundStyle(Color(hex: "#61F5D7"))
                    }
                    .padding(12)
                    .background(
                        RoundedRectangle(cornerRadius: 14)
                            .fill(Color(hex: "#101E33"))
                            .overlay(RoundedRectangle(cornerRadius: 14).stroke(Color(hex: "#61F5D7").opacity(0.45), lineWidth: 1))
                    )
                }

                VStack(alignment: .leading, spacing: 6) {
                    Text("PILOT LAUNCH LINEUP · OFFLINE NATIVE")
                        .font(.caption2.weight(.heavy))
                        .foregroundStyle(Color(hex: "#61F5D7"))
                    Text("The Playable Five")
                        .font(.title2.weight(.black))
                }

                LazyVGrid(columns: [GridItem(.adaptive(minimum: 300), spacing: 14)], spacing: 14) {
                    ForEach(store.playablePilotGames) { game in
                        Button {
                            HapticsAndAudio.shared.tap(style: .medium, enabled: store.hapticsEnabled)
                            playingGame = game
                        } label: {
                            playableCard(for: game)
                        }
                        .buttonStyle(.plain)
                    }
                }

                standardsBanner
            }
            .padding()
        }
        .background(Color(hex: "#08091A").ignoresSafeArea())
        .navigationTitle("Beyond Games")
        .fullScreenCover(item: $playingGame) { game in
            PilotGameLauncherSheet(game: game)
                .environmentObject(store)
        }
    }

    private var heroBanner: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack {
                Text("BEYOND GAMES · iOS PILOT")
                    .font(.caption2.weight(.heavy))
                    .padding(.horizontal, 10)
                    .padding(.vertical, 5)
                    .background(Capsule().fill(Color.white.opacity(0.12)))
                    .foregroundStyle(Color(hex: "#61F5D7"))
                Spacer()
                Text("\(store.lifetimeDemoBits) bit$")
                    .font(.caption.weight(.black))
                    .padding(.horizontal, 10)
                    .padding(.vertical, 5)
                    .background(Capsule().fill(Color(hex: "#8E5CFF").opacity(0.30)))
            }

            Text("Press play.\nGo beyond.")
                .font(.system(size: 34, weight: .black, design: .rounded))
                .lineSpacing(2)

            Text("Five instant native arcade builds crafted for touch, Apple Pencil, and wireless controllers—with zero ad spam and fair progression.")
                .font(.subheadline)
                .foregroundStyle(Color.white.opacity(0.78))

            if let featured = store.playablePilotGames.first {
                Button {
                    playingGame = featured
                } label: {
                    HStack {
                        Text("⚡ Quick Launch Bit Runner")
                            .font(.subheadline.weight(.heavy))
                        Spacer()
                        Image(systemName: "arrow.up.right.circle.fill")
                    }
                    .padding(.horizontal, 16)
                    .padding(.vertical, 12)
                    .background(
                        RoundedRectangle(cornerRadius: 14)
                            .fill(
                                LinearGradient(
                                    colors: [Color(hex: "#8E5CFF"), Color(hex: "#3ADBC7")],
                                    startPoint: .leading,
                                    endPoint: .trailing
                                )
                            )
                    )
                    .foregroundStyle(.white)
                }
            }
        }
        .padding(22)
        .background(
            RoundedRectangle(cornerRadius: 26)
                .fill(
                    LinearGradient(
                        colors: [Color(hex: "#1E1348"), Color(hex: "#0D1029")],
                        startPoint: .topLeading,
                        endPoint: .bottomTrailing
                    )
                )
                .overlay(
                    RoundedRectangle(cornerRadius: 26)
                        .stroke(Color(hex: "#8E5CFF").opacity(0.45), lineWidth: 1.5)
                )
        )
    }

    private var dailyCapStrip: some View {
        VStack(alignment: .leading, spacing: 8) {
            HStack {
                Label("Daily Fair-Play Reward Cap", systemImage: "shield.checkered")
                    .font(.caption.weight(.heavy))
                    .foregroundStyle(.white)
                Spacer()
                Text("\(store.todayDemoBits) / \(BeyondGamesCatalog.dailyBitCap) demo bit$")
                    .font(.caption.weight(.black))
                    .foregroundStyle(Color(hex: "#61F5D7"))
            }
            ProgressView(value: Double(store.todayDemoBits), total: Double(BeyondGamesCatalog.dailyBitCap))
                .tint(Color(hex: "#61F5D7"))
        }
        .padding(14)
        .background(
            RoundedRectangle(cornerRadius: 18)
                .fill(Color.white.opacity(0.05))
                .overlay(RoundedRectangle(cornerRadius: 18).stroke(Color.white.opacity(0.10), lineWidth: 1))
        )
    }

    private func playableCard(for game: PilotGame) -> some View {
        let best = store.highScore(for: game.slug)
        return VStack(alignment: .leading, spacing: 12) {
            HStack(alignment: .top) {
                ZStack {
                    RoundedRectangle(cornerRadius: 16)
                        .fill(game.accentColor.opacity(0.24))
                        .frame(width: 54, height: 54)
                    Text(game.emoji)
                        .font(.system(size: 28))
                }
                VStack(alignment: .leading, spacing: 4) {
                    HStack(spacing: 6) {
                        Text(game.dimension)
                            .font(.system(size: 10, weight: .black))
                            .padding(.horizontal, 7)
                            .padding(.vertical, 2)
                            .background(Capsule().fill(game.accentColor.opacity(0.25)))
                            .foregroundStyle(game.accentColor)
                        if game.isMultiplayer {
                            Text("MULTIPLAYER READY")
                                .font(.system(size: 10, weight: .black))
                                .padding(.horizontal, 7)
                                .padding(.vertical, 2)
                                .background(Capsule().fill(Color.purple.opacity(0.25)))
                                .foregroundStyle(Color(hex: "#D896FF"))
                        }
                    }
                    Text(game.title)
                        .font(.title3.weight(.heavy))
                        .foregroundStyle(.white)
                    Text(game.category)
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }
                Spacer()
                if best > 0 {
                    VStack(alignment: .trailing, spacing: 2) {
                        Text("BEST")
                            .font(.system(size: 9, weight: .heavy))
                            .foregroundStyle(.secondary)
                        Text("\(best)")
                            .font(.subheadline.weight(.black))
                            .foregroundStyle(game.accentColor)
                    }
                }
            }

            Text(game.tagline)
                .font(.subheadline.weight(.medium))
                .foregroundStyle(Color.white.opacity(0.84))

            HStack {
                Label("Play Native Build", systemImage: "play.circle.fill")
                    .font(.caption.weight(.heavy))
                    .foregroundStyle(game.accentColor)
                Spacer()
                Image(systemName: "chevron.right")
                    .font(.caption.weight(.bold))
                    .foregroundStyle(.secondary)
            }
        }
        .padding(18)
        .background(
            RoundedRectangle(cornerRadius: 22)
                .fill(Color(hex: "#10132C"))
                .overlay(
                    RoundedRectangle(cornerRadius: 22)
                        .stroke(game.accentColor.opacity(0.42), lineWidth: 1.2)
                )
        )
    }

    private var standardsBanner: some View {
        VStack(alignment: .leading, spacing: 6) {
            Text("BEYOND GAMES STANDARD")
                .font(.caption2.weight(.heavy))
                .foregroundStyle(Color(hex: "#8E5CFF"))
            Text("Instant play. Fair systems. Original identity.")
                .font(.headline.weight(.bold))
            Text("No pay-to-win mechanics, no loot boxes, and no forced ad interruptions. Demo bit$ have no cash value and reward genuine skill.")
                .font(.caption)
                .foregroundStyle(.secondary)
        }
        .padding(18)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(
            RoundedRectangle(cornerRadius: 20)
                .fill(Color.white.opacity(0.04))
                .overlay(RoundedRectangle(cornerRadius: 20).stroke(Color.white.opacity(0.09), lineWidth: 1))
        )
    }
}

// MARK: - TAB 2: 3D STAGE (SCENEKIT ASSET SHOWCASE FOR TRIPO 3D + BLENDER PIPELINE)

public struct Studio3DShowcaseTabView: View {
    @State private var selectedKind: Showcase3DKind = .starship
    @State private var lighting: StudioLightingPreset = .cyberNeon
    @State private var autoRotate: Bool = true

    public var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 16) {
                VStack(alignment: .leading, spacing: 4) {
                    Text("REAL-TIME SCENEKIT 3D STAGE")
                        .font(.caption2.weight(.heavy))
                        .foregroundStyle(Color(hex: "#61F5D7"))
                    Text(selectedKind.title)
                        .font(.title2.weight(.black))
                    Text("\(selectedKind.gameTitle) · \(selectedKind.polyBudgetLabel)")
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }
                .padding(.horizontal)

                ZStack(alignment: .topTrailing) {
                    SceneKitStageView(kind: selectedKind, lighting: lighting, autoRotate: autoRotate)
                        .frame(height: 340)
                        .clipShape(RoundedRectangle(cornerRadius: 24))
                        .overlay(
                            RoundedRectangle(cornerRadius: 24)
                                .stroke(Color(hex: selectedKind.accentHex).opacity(0.55), lineWidth: 1.5)
                        )

                    Button {
                        autoRotate.toggle()
                    } label: {
                        Label(autoRotate ? "Spinning" : "Paused", systemImage: autoRotate ? "arrow.triangle.2.circlepath" : "pause.fill")
                            .font(.caption2.weight(.bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .background(.ultraThinMaterial, in: Capsule())
                    }
                    .padding(12)
                }
                .padding(.horizontal)

                // Lighting Picker
                Picker("Studio Lighting", selection: $lighting) {
                    ForEach(StudioLightingPreset.allCases) { preset in
                        Text(preset.rawValue).tag(preset)
                    }
                }
                .pickerStyle(.segmented)
                .padding(.horizontal)

                // Model Selector Grid
                LazyVGrid(columns: [GridItem(.flexible()), GridItem(.flexible())], spacing: 10) {
                    ForEach(Showcase3DKind.allCases) { item in
                        let active = item == selectedKind
                        Button {
                            selectedKind = item
                        } label: {
                            VStack(alignment: .leading, spacing: 4) {
                                Text(item.title)
                                    .font(.subheadline.weight(.bold))
                                    .foregroundStyle(.white)
                                    .lineLimit(1)
                                Text(item.gameTitle)
                                    .font(.caption2)
                                    .foregroundStyle(.secondary)
                                    .lineLimit(1)
                                Text("\(item.usdzAssetName).usdz")
                                    .font(.system(size: 10, design: .monospaced))
                                    .foregroundStyle(Color(hex: item.accentHex))
                            }
                            .frame(maxWidth: .infinity, alignment: .leading)
                            .padding(12)
                            .background(
                                RoundedRectangle(cornerRadius: 16)
                                    .fill(active ? Color(hex: item.accentHex).opacity(0.22) : Color.white.opacity(0.05))
                                    .overlay(
                                        RoundedRectangle(cornerRadius: 16)
                                            .stroke(active ? Color(hex: item.accentHex) : Color.white.opacity(0.08), lineWidth: active ? 2 : 1)
                                    )
                            )
                        }
                        .buttonStyle(.plain)
                    }
                }
                .padding(.horizontal)

                Text("Tip: Drag with one finger to orbit the 3D camera, pinch to zoom. Drop exported `.usdz` assets from Blender/Tripo 3D into `Resources/Models3D/` using the exact filename shown on each card to replace procedural meshes automatically.")
                    .font(.caption)
                    .foregroundStyle(.secondary)
                    .padding(.horizontal)
                    .padding(.bottom, 16)
            }
            .padding(.top, 8)
        }
        .background(Color(hex: "#08091A").ignoresSafeArea())
        .navigationTitle("3D Stage")
    }
}

// MARK: - TAB 3: COMPLETE CATALOGUE & ROADMAP BROWSER

public struct CatalogBrowserTabView: View {
    @EnvironmentObject private var store: GamesStore
    @State private var selectedFilter: String = "all"
    @State private var searchText: String = ""
    @State private var detailGame: PilotGame? = nil
    @State private var launchGame: PilotGame? = nil

    private let filters: [(String, String)] = [
        ("all", "All Worlds"),
        ("playable", "⚡ Playable Pilot"),
        ("3d", "🌐 3D Worlds"),
        ("multiplayer", "👥 Multiplayer"),
        ("2d", "🕹️ 2D Classics"),
        ("Learning Games", "📚 Learning")
    ]

    public var body: some View {
        let matching = store.filteredGames(filter: selectedFilter, search: searchText)
        ScrollView {
            VStack(alignment: .leading, spacing: 16) {
                ScrollView(.horizontal, showsIndicators: false) {
                    HStack(spacing: 8) {
                        ForEach(filters, id: \.0) { key, title in
                            let isSelected = selectedFilter == key
                            Button {
                                selectedFilter = key
                            } label: {
                                Text(title)
                                    .font(.caption.weight(.bold))
                                    .padding(.horizontal, 14)
                                    .padding(.vertical, 8)
                                    .background(
                                        Capsule().fill(isSelected ? Color(hex: "#8E5CFF") : Color.white.opacity(0.07))
                                    )
                                    .foregroundStyle(.white)
                            }
                        }
                    }
                    .padding(.horizontal)
                }

                LazyVGrid(columns: [GridItem(.adaptive(minimum: 280), spacing: 12)], spacing: 12) {
                    ForEach(matching) { game in
                        Button {
                            if game.isNativePlayable {
                                launchGame = game
                            } else {
                                detailGame = game
                            }
                        } label: {
                            catalogRow(for: game)
                        }
                        .buttonStyle(.plain)
                    }
                }
                .padding(.horizontal)
            }
            .padding(.vertical, 8)
        }
        .background(Color(hex: "#08091A").ignoresSafeArea())
        .navigationTitle("Catalogue (\(matching.count))")
        .searchable(text: $searchText, prompt: "Search 2D, 3D, or multiplayer titles")
        .sheet(item: $detailGame) { game in
            GameRoadmapDetailSheet(game: game)
                .environmentObject(store)
        }
        .fullScreenCover(item: $launchGame) { game in
            PilotGameLauncherSheet(game: game)
                .environmentObject(store)
        }
    }

    private func catalogRow(for game: PilotGame) -> some View {
        HStack(alignment: .top, spacing: 14) {
            ZStack {
                RoundedRectangle(cornerRadius: 14)
                    .fill(game.accentColor.opacity(0.22))
                    .frame(width: 48, height: 48)
                Text(game.emoji)
                    .font(.title2)
            }
            VStack(alignment: .leading, spacing: 4) {
                HStack(spacing: 6) {
                    Text(game.dimension)
                        .font(.system(size: 10, weight: .heavy))
                        .foregroundStyle(Color(hex: "#61F5D7"))
                    if game.isMultiplayer {
                        Text("· MP")
                            .font(.system(size: 10, weight: .heavy))
                            .foregroundStyle(Color(hex: "#D896FF"))
                    }
                    if store.isFollowing(game.slug) {
                        Text("· ★ SAVED")
                            .font(.system(size: 10, weight: .heavy))
                            .foregroundStyle(.yellow)
                    }
                }
                Text(game.title)
                    .font(.headline.weight(.bold))
                    .foregroundStyle(.white)
                Text(game.tagline)
                    .font(.caption)
                    .foregroundStyle(.secondary)
                    .lineLimit(2)
                Text(game.isNativePlayable ? "Play Pilot Now →" : "\(game.status) · View Specs")
                    .font(.caption2.weight(.heavy))
                    .foregroundStyle(game.accentColor)
                    .padding(.top, 2)
            }
            Spacer()
        }
        .padding(14)
        .background(
            RoundedRectangle(cornerRadius: 18)
                .fill(Color(hex: "#10132C"))
                .overlay(RoundedRectangle(cornerRadius: 18).stroke(game.accentColor.opacity(0.32), lineWidth: 1))
        )
    }
}

public struct GameRoadmapDetailSheet: View {
    public let game: PilotGame
    @EnvironmentObject private var store: GamesStore
    @Environment(\.dismiss) private var dismiss
    @State private var openWebPreview: Bool = false

    public var body: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 18) {
                    if let kind = game.showcase3D {
                        SceneKitStageView(kind: kind, lighting: .cyberNeon, autoRotate: true)
                            .frame(height: 240)
                            .clipShape(RoundedRectangle(cornerRadius: 22))
                    } else {
                        HStack {
                            Spacer()
                            Text(game.emoji)
                                .font(.system(size: 72))
                                .padding(28)
                            Spacer()
                        }
                        .background(RoundedRectangle(cornerRadius: 22).fill(game.accentColor.opacity(0.18)))
                    }

                    VStack(alignment: .leading, spacing: 8) {
                        HStack(spacing: 8) {
                            Text(game.dimension)
                                .font(.caption2.weight(.heavy))
                                .padding(.horizontal, 8)
                                .padding(.vertical, 4)
                                .background(Capsule().fill(game.accentColor.opacity(0.25)))
                            Text(game.status.uppercased())
                                .font(.caption2.weight(.heavy))
                                .padding(.horizontal, 8)
                                .padding(.vertical, 4)
                                .background(Capsule().fill(Color.white.opacity(0.10)))
                            if let mp = game.multiplayerType {
                                Text("👥 \(mp)")
                                    .font(.caption2.weight(.bold))
                                    .foregroundStyle(Color(hex: "#D896FF"))
                            }
                        }

                        Text(game.title)
                            .font(.largeTitle.weight(.black))
                        Text(game.tagline)
                            .font(.headline)
                            .foregroundStyle(game.accentColor)
                        Text(game.gameplay)
                            .font(.body)
                            .foregroundStyle(.secondary)
                    }

                    VStack(alignment: .leading, spacing: 10) {
                        Text("CORE PILLARS")
                            .font(.caption.weight(.heavy))
                            .foregroundStyle(.secondary)
                        ForEach(game.features, id: \.self) { feature in
                            HStack(spacing: 10) {
                                Image(systemName: "checkmark.circle.fill")
                                    .foregroundStyle(game.accentColor)
                                Text(feature)
                                    .font(.subheadline.weight(.medium))
                            }
                        }
                    }
                    .padding(16)
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .background(RoundedRectangle(cornerRadius: 18).fill(Color.white.opacity(0.05)))

                    Button {
                        store.toggleFollow(game.slug)
                    } label: {
                        Label(
                            store.isFollowing(game.slug) ? "Following on Watchlist ✓" : "Follow Development",
                            systemImage: store.isFollowing(game.slug) ? "star.fill" : "star"
                        )
                        .font(.headline.weight(.bold))
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 12)
                    }
                    .buttonStyle(.borderedProminent)
                    .tint(game.accentColor)

                    if let webString = game.webPath, let url = URL(string: webString) {
                        Button {
                            openWebPreview.toggle()
                        } label: {
                            Label(openWebPreview ? "Hide Web v1 Preview" : "Open Live Web v1 Preview", systemImage: "safari")
                                .font(.subheadline.weight(.bold))
                                .frame(maxWidth: .infinity)
                                .padding(.vertical, 10)
                        }
                        .buttonStyle(.bordered)

                        if openWebPreview {
                            BeyondGameWebView(url: url, gameSlug: game.slug)
                                .frame(height: 380)
                                .clipShape(RoundedRectangle(cornerRadius: 18))
                        }
                    }
                }
                .padding()
            }
            .background(Color(hex: "#08091A").ignoresSafeArea())
            .navigationTitle(game.title)
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    Button("Done") { dismiss() }
                }
            }
        }
    }
}

// MARK: - TAB 4: BEYOND ID PROFILE, ACHIEVEMENTS & SETTINGS

public struct BeyondIDProfileTabView: View {
    @EnvironmentObject private var store: GamesStore

    public var body: some View {
        List {
            Section("Beyond ID Pilot Profile") {
                HStack(spacing: 14) {
                    ZStack {
                        Circle()
                            .fill(Color(hex: "#8E5CFF").opacity(0.28))
                            .frame(width: 54, height: 54)
                        Image(systemName: "person.crop.circle.fill.badge.checkmark")
                            .font(.title2)
                            .foregroundStyle(Color(hex: "#61F5D7"))
                    }
                    VStack(alignment: .leading, spacing: 4) {
                        TextField("Callsign", text: $store.playerCallsign)
                            .font(.headline.weight(.bold))
                            .onSubmit { store.savePersistedState() }
                        Text("Beyond ID: \(store.beyondID)")
                            .font(.caption.monospaced())
                            .foregroundStyle(.secondary)
                    }
                }

                HStack {
                    Text("Today's Earned Demo bit$")
                    Spacer()
                    Text("\(store.todayDemoBits) / \(BeyondGamesCatalog.dailyBitCap)")
                        .font(.subheadline.weight(.bold))
                        .foregroundStyle(Color(hex: "#61F5D7"))
                }

                HStack {
                    Text("Lifetime Demo bit$")
                    Spacer()
                    Text("\(store.lifetimeDemoBits) bit$")
                        .font(.subheadline.weight(.bold))
                        .foregroundStyle(Color(hex: "#8E5CFF"))
                }
            }

            Section("Hardware & Sensory") {
                Toggle("Tactile Haptics", isOn: $store.hapticsEnabled)
                    .onChange(of: store.hapticsEnabled) { _, _ in store.savePersistedState() }
                Toggle("Voice & Game Audio", isOn: $store.audioEnabled)
                    .onChange(of: store.audioEnabled) { _, _ in store.savePersistedState() }
                HStack {
                    Text("Game Controller")
                    Spacer()
                    Text(store.connectedControllerName ?? "Not Connected")
                        .foregroundStyle(.secondary)
                }
            }

            Section("Achievements (\(store.unlockedAchievements.count)/\(store.achievements.count))") {
                ForEach(store.achievements) { ach in
                    let unlocked = store.unlockedAchievements.contains(ach.id)
                    HStack(spacing: 12) {
                        Image(systemName: ach.symbol)
                            .font(.title3)
                            .foregroundStyle(unlocked ? Color.yellow : Color.gray.opacity(0.45))
                            .frame(width: 30)
                        VStack(alignment: .leading, spacing: 2) {
                            Text(ach.title)
                                .font(.subheadline.weight(.bold))
                                .foregroundStyle(unlocked ? .white : .secondary)
                            Text(ach.subtitle)
                                .font(.caption)
                                .foregroundStyle(.secondary)
                        }
                        Spacer()
                        Text(unlocked ? "✓ +\(ach.bonusBits)" : "+\(ach.bonusBits) bit$")
                            .font(.caption2.weight(.heavy))
                            .foregroundStyle(unlocked ? Color(hex: "#61F5D7") : .secondary)
                    }
                }
            }

            if !store.recentSessions.isEmpty {
                Section("Recent Arcade Runs") {
                    ForEach(store.recentSessions.prefix(8)) { session in
                        HStack {
                            VStack(alignment: .leading, spacing: 2) {
                                Text(session.gameTitle)
                                    .font(.subheadline.weight(.semibold))
                                Text(session.playedAt, style: .relative)
                                    .font(.caption2)
                                    .foregroundStyle(.secondary)
                            }
                            Spacer()
                            Text("\(session.score) pts · +\(session.bitsAwarded) bit$")
                                .font(.caption.weight(.bold))
                                .foregroundStyle(Color(hex: "#61F5D7"))
                        }
                    }
                }
            }
        }
        .scrollContentBackground(.hidden)
        .background(Color(hex: "#08091A").ignoresSafeArea())
        .navigationTitle("Beyond ID")
    }
}
