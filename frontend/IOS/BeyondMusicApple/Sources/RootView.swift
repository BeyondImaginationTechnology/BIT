import SwiftUI

struct RootView: View {
    @EnvironmentObject private var store: MusicStore
    @State private var showingFullPlayer = false

    init() {
        // Modern translucent dark tab bar styling
        let appearance = UITabBarAppearance()
        appearance.configureWithDefaultBackground()
        appearance.backgroundColor = UIColor(red: 0.045, green: 0.048, blue: 0.075, alpha: 0.92)
        UITabBar.appearance().standardAppearance = appearance
        UITabBar.appearance().scrollEdgeAppearance = appearance
    }

    var body: some View {
        ZStack(alignment: .bottom) {
            TabView {
                NavigationStack { ListenView() }
                    .tabItem { Label("Listen", systemImage: "play.circle.fill") }
                NavigationStack { LibraryView() }
                    .tabItem { Label("Library", systemImage: "music.note.list") }
                NavigationStack { PlaylistsView() }
                    .tabItem { Label("Playlists", systemImage: "link") }
                NavigationStack { DiscoverView() }
                    .tabItem { Label("Discover", systemImage: "sparkles") }
                NavigationStack { ProfileView() }
                    .tabItem { Label("Profile", systemImage: "person.crop.circle.fill") }
            }
            .tint(Color.musicAqua)

            // Persistent Floating MiniPlayer above TabBar
            if store.currentTrack != nil {
                FloatingMiniPlayer(onTap: {
                    showingFullPlayer = true
                })
                .padding(.horizontal, 14)
                .padding(.bottom, 54)
                .transition(.move(edge: .bottom).combined(with: .opacity))
            }
        }
        .sheet(isPresented: $showingFullPlayer) {
            NowPlayingSheet()
        }
    }
}

struct MusicScreen<Content: View>: View {
    let title: String
    @EnvironmentObject private var store: MusicStore
    @ViewBuilder var content: Content

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 18) {
                MusicHeader()
                content
                // Clearance for floating miniplayer
                Spacer()
                    .frame(height: store.currentTrack != nil ? 76 : 24)
            }
            .padding()
        }
        .background(
            ZStack {
                Color.musicBackground.ignoresSafeArea()
                LinearGradient(
                    colors: [
                        Color.musicAqua.opacity(0.06),
                        Color.musicPurple.opacity(0.04),
                        Color.clear
                    ],
                    startPoint: .topLeading,
                    endPoint: .bottomTrailing
                )
                .ignoresSafeArea()
            }
        )
        .navigationTitle(title)
    }
}

struct MusicHeader: View {
    private var appVersion: String {
        Bundle.main.infoDictionary?["CFBundleShortVersionString"] as? String ?? "1.1.2"
    }

    var body: some View {
        HStack(spacing: 12) {
            ZStack {
                RoundedRectangle(cornerRadius: 14, style: .continuous)
                    .fill(
                        LinearGradient(
                            colors: [.musicAqua, .musicPurple],
                            startPoint: .topLeading,
                            endPoint: .bottomTrailing
                        )
                    )
                    .shadow(color: Color.musicAqua.opacity(0.35), radius: 8, x: 0, y: 3)

                Image(systemName: "waveform")
                    .font(.title2.weight(.black))
                    .foregroundStyle(.black)
            }
            .frame(width: 48, height: 48)

            VStack(alignment: .leading, spacing: 2) {
                Text("BEYOND MUSIC")
                    .font(.headline.weight(.black))
                    .tracking(0.8)
                    .foregroundStyle(.white)
                Text("Screen-off listening & open streaming")
                    .font(.caption2)
                    .foregroundStyle(.secondary)
            }

            Spacer()

            Text(appVersion)
                .font(.caption2.weight(.bold))
                .foregroundStyle(Color.musicAqua)
                .padding(.horizontal, 10)
                .padding(.vertical, 5)
                .background(Color.musicAqua.opacity(0.12), in: Capsule())
                .overlay(Capsule().stroke(Color.musicAqua.opacity(0.25), lineWidth: 1))
        }
    }
}

struct MusicPanel<Content: View>: View {
    var cornerRadius: CGFloat = 16
    @ViewBuilder var content: Content

    var body: some View {
        VStack(alignment: .leading, spacing: 14) {
            content
        }
        .padding(18)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(
            RoundedRectangle(cornerRadius: cornerRadius, style: .continuous)
                .fill(Color.musicPanel.opacity(0.92))
                .overlay(
                    RoundedRectangle(cornerRadius: cornerRadius, style: .continuous)
                        .stroke(Color.musicBorder, lineWidth: 1)
                )
                .shadow(color: Color.black.opacity(0.35), radius: 10, x: 0, y: 4)
        )
    }
}

struct MusicEyebrow: View {
    let text: String

    var body: some View {
        Text(text.uppercased())
            .font(.caption2.weight(.black))
            .tracking(1.4)
            .foregroundStyle(Color.musicAqua)
    }
}

struct FloatingMiniPlayer: View {
    @EnvironmentObject private var store: MusicStore
    let onTap: () -> Void

    var body: some View {
        Button {
            onTap()
        } label: {
            ZStack(alignment: .bottom) {
                HStack(spacing: 12) {
                    // Mini Artwork
                    ZStack {
                        RoundedRectangle(cornerRadius: 10, style: .continuous)
                            .fill(Color.musicPanelSoft)

                        if let artworkURL = store.currentTrack?.artworkURL {
                            AsyncImage(url: artworkURL) { img in
                                img.resizable().scaledToFill()
                            } placeholder: {
                                Image(systemName: "music.note")
                                    .font(.subheadline.bold())
                                    .foregroundStyle(Color.musicAqua)
                            }
                        } else {
                            Image(systemName: "music.note")
                                .font(.subheadline.bold())
                                .foregroundStyle(Color.musicAqua)
                        }

                        if store.isPlaying {
                            Color.black.opacity(0.35)
                            AnimatedEqualizer(color: Color.musicAqua)
                                .scaleEffect(0.65)
                        }
                    }
                    .frame(width: 44, height: 44)
                    .clipShape(RoundedRectangle(cornerRadius: 10, style: .continuous))

                    // Track Info
                    VStack(alignment: .leading, spacing: 3) {
                        Text(store.currentTrack?.title ?? "No song selected")
                            .font(.subheadline.weight(.semibold))
                            .foregroundStyle(.white)
                            .lineLimit(1)
                        Text(store.currentTrack?.displayArtist ?? "Tap to choose music")
                            .font(.caption2)
                            .foregroundStyle(.secondary)
                            .lineLimit(1)
                    }

                    Spacer()

                    // Quick controls
                    Button {
                        UIImpactFeedbackGenerator(style: .light).impactOccurred()
                        store.playPrevious()
                    } label: {
                        Image(systemName: "backward.fill")
                            .font(.subheadline)
                            .frame(width: 32, height: 32)
                            .foregroundStyle(store.hasPreviousTrack ? Color.white : .secondary.opacity(0.4))
                    }
                    .buttonStyle(.plain)
                    .disabled(!store.hasPreviousTrack)
                    .accessibilityLabel("Previous song")

                    Button {
                        UIImpactFeedbackGenerator(style: .medium).impactOccurred()
                        store.togglePlayback()
                    } label: {
                        ZStack {
                            Circle()
                                .fill(
                                    LinearGradient(
                                        colors: [.musicAqua, .musicPurple],
                                        startPoint: .topLeading,
                                        endPoint: .bottomTrailing
                                    )
                                )
                                .frame(width: 38, height: 38)
                                .shadow(color: Color.musicAqua.opacity(0.35), radius: 6)

                            Image(systemName: store.isPlaying ? "pause.fill" : "play.fill")
                                .font(.subheadline.bold())
                                .foregroundStyle(.black)
                                .offset(x: store.isPlaying ? 0 : 1)
                        }
                    }
                    .buttonStyle(.plain)
                    .disabled(store.currentTrack == nil)
                    .accessibilityLabel(store.isPlaying ? "Pause" : "Play")

                    Button {
                        UIImpactFeedbackGenerator(style: .light).impactOccurred()
                        store.playNext()
                    } label: {
                        Image(systemName: "forward.fill")
                            .font(.subheadline)
                            .frame(width: 32, height: 32)
                            .foregroundStyle(store.hasNextTrack ? Color.white : .secondary.opacity(0.4))
                    }
                    .buttonStyle(.plain)
                    .disabled(!store.hasNextTrack)
                    .accessibilityLabel("Next song")
                }
                .padding(.horizontal, 12)
                .padding(.vertical, 8)
                .background(
                    RoundedRectangle(cornerRadius: 18, style: .continuous)
                        .fill(Color.musicPanel.opacity(0.94))
                        .overlay(
                            RoundedRectangle(cornerRadius: 18, style: .continuous)
                                .stroke(Color.musicBorder, lineWidth: 1)
                        )
                        .shadow(color: Color.black.opacity(0.4), radius: 12, x: 0, y: 5)
                )

                // Glowing Micro-Progress Line along bottom edge
                GeometryReader { geo in
                    ZStack(alignment: .leading) {
                        Capsule()
                            .fill(Color.white.opacity(0.08))
                            .frame(height: 2.5)

                        Capsule()
                            .fill(
                                LinearGradient(
                                    colors: [Color.musicAqua, Color.musicPurple],
                                    startPoint: .leading,
                                    endPoint: .trailing
                                )
                            )
                            .frame(width: max(0, min(geo.size.width * CGFloat(store.playbackProgress), geo.size.width)), height: 2.5)
                    }
                }
                .frame(height: 2.5)
                .padding(.horizontal, 18)
                .offset(y: -2)
            }
        }
        .buttonStyle(.plain)
    }
}

// Legacy MiniPlayer adapter so existing callers compile seamlessly
struct MiniPlayer: View {
    @State private var showingSheet = false

    var body: some View {
        FloatingMiniPlayer {
            showingSheet = true
        }
        .sheet(isPresented: $showingSheet) {
            NowPlayingSheet()
        }
    }
}

struct AnimatedEqualizer: View {
    @State private var isAnimating = false
    let color: Color

    var body: some View {
        HStack(spacing: 2.5) {
            RoundedRectangle(cornerRadius: 1.5)
                .fill(color)
                .frame(width: 3, height: isAnimating ? 14 : 4)
                .animation(.easeInOut(duration: 0.45).repeatForever(autoreverses: true), value: isAnimating)

            RoundedRectangle(cornerRadius: 1.5)
                .fill(color)
                .frame(width: 3, height: isAnimating ? 20 : 6)
                .animation(.easeInOut(duration: 0.35).repeatForever(autoreverses: true), value: isAnimating)

            RoundedRectangle(cornerRadius: 1.5)
                .fill(color)
                .frame(width: 3, height: isAnimating ? 11 : 4)
                .animation(.easeInOut(duration: 0.55).repeatForever(autoreverses: true), value: isAnimating)

            RoundedRectangle(cornerRadius: 1.5)
                .fill(color)
                .frame(width: 3, height: isAnimating ? 17 : 5)
                .animation(.easeInOut(duration: 0.40).repeatForever(autoreverses: true), value: isAnimating)
        }
        .frame(height: 20)
        .onAppear {
            isAnimating = true
        }
    }
}

extension Color {
    // Interstellar Obsidian Theme
    static let musicBackground = Color(red: 0.040, green: 0.042, blue: 0.068)
    static let musicPanel = Color(red: 0.080, green: 0.088, blue: 0.138)
    static let musicPanelSoft = Color(red: 0.125, green: 0.138, blue: 0.205)
    static let musicBorder = Color.white.opacity(0.08)

    // Vibrant Cyberpunk / Modern Streaming Accents
    static let musicAqua = Color(red: 0.000, green: 0.940, blue: 1.000) // #00F0FF Electric Cyan
    static let musicRose = Color(red: 1.000, green: 0.150, blue: 0.520) // Neon Magenta
    static let musicPurple = Color(red: 0.550, green: 0.200, blue: 0.950) // Electric Violet
    static let musicGold = Color(red: 1.000, green: 0.720, blue: 0.220) // Radiant Gold
}
