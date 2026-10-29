import SwiftUI

struct NowPlayingSheet: View {
    @EnvironmentObject private var store: MusicStore
    @Environment(\.dismiss) private var dismiss
    @State private var isDraggingSlider = false
    @State private var dragSliderValue: Double = 0

    var body: some View {
        ZStack {
            // Ambient dynamic glow background
            Color.musicBackground.ignoresSafeArea()

            RadialGradient(
                colors: [
                    Color.musicAqua.opacity(0.18),
                    Color.musicPurple.opacity(0.12),
                    Color.clear
                ],
                center: .top,
                startRadius: 50,
                endRadius: 400
            )
            .ignoresSafeArea()

            VStack(spacing: 20) {
                // Drag handle & top bar
                HStack {
                    Button {
                        dismiss()
                    } label: {
                        Image(systemName: "chevron.down")
                            .font(.headline)
                            .foregroundStyle(.secondary)
                            .frame(width: 44, height: 44)
                            .background(Color.white.opacity(0.08), in: Circle())
                    }
                    .buttonStyle(.plain)
                    .accessibilityLabel("Dismiss now playing")

                    Spacer()

                    VStack(spacing: 2) {
                        Text("NOW PLAYING")
                            .font(.caption2.weight(.black))
                            .tracking(1.4)
                            .foregroundStyle(Color.musicAqua)
                        if let playlist = store.activeExternalPlaylist {
                            Text(playlist.title)
                                .font(.caption2)
                                .foregroundStyle(.secondary)
                                .lineLimit(1)
                        }
                    }

                    Spacer()

                    Menu {
                        if let track = store.currentTrack {
                            Button {
                                store.toggleFavorite(track)
                            } label: {
                                Label(track.isFavorite ? "Remove from Favorites" : "Add to Favorites", systemImage: track.isFavorite ? "heart.slash" : "heart")
                            }

                            if !store.isAvailableOffline(track) && (track.downloadURL != nil || track.providerName == "YouTube") {
                                Button {
                                    Task { await store.download(track) }
                                } label: {
                                    Label("Download Track", systemImage: "arrow.down.circle")
                                }
                            }
                        }
                    } label: {
                        Image(systemName: "ellipsis")
                            .font(.headline)
                            .foregroundStyle(.secondary)
                            .frame(width: 44, height: 44)
                            .background(Color.white.opacity(0.08), in: Circle())
                    }
                    .buttonStyle(.plain)
                }
                .padding(.horizontal, 20)
                .padding(.top, 14)

                Spacer(minLength: 10)

                // Large Album Artwork
                ZStack {
                    RoundedRectangle(cornerRadius: 24, style: .continuous)
                        .fill(
                            LinearGradient(
                                colors: [Color.musicPanelSoft, Color.musicPanel],
                                startPoint: .topLeading,
                                endPoint: .bottomTrailing
                            )
                        )
                        .overlay(
                            RoundedRectangle(cornerRadius: 24, style: .continuous)
                                .stroke(Color.white.opacity(0.12), lineWidth: 1)
                        )
                        .shadow(color: Color.black.opacity(0.4), radius: 25, x: 0, y: 15)
                        .shadow(color: Color.musicAqua.opacity(store.isPlaying ? 0.25 : 0.05), radius: 30, x: 0, y: 5)

                    if let artworkURL = store.currentTrack?.artworkURL {
                        AsyncImage(url: artworkURL) { img in
                            img
                                .resizable()
                                .scaledToFill()
                        } placeholder: {
                            DefaultArtworkPlaceholder(isPlaying: store.isPlaying)
                        }
                    } else {
                        DefaultArtworkPlaceholder(isPlaying: store.isPlaying)
                    }

                    // Equalizer badge overlay
                    if store.isPlaying {
                        VStack {
                            Spacer()
                            HStack {
                                Spacer()
                                AnimatedEqualizer(color: Color.musicAqua)
                                    .padding(8)
                                    .background(.ultraThinMaterial, in: RoundedRectangle(cornerRadius: 10, style: .continuous))
                                    .overlay(
                                        RoundedRectangle(cornerRadius: 10, style: .continuous)
                                            .stroke(Color.white.opacity(0.15), lineWidth: 1)
                                    )
                                    .padding(14)
                            }
                        }
                    }
                }
                .frame(width: 270, height: 270)
                .clipShape(RoundedRectangle(cornerRadius: 24, style: .continuous))

                Spacer(minLength: 10)

                // Track Title & Favorite Button
                VStack(spacing: 6) {
                    HStack(alignment: .center) {
                        VStack(alignment: .leading, spacing: 4) {
                            Text(store.currentTrack?.title ?? "No Track Selected")
                                .font(.title3.bold())
                                .foregroundStyle(.white)
                                .lineLimit(1)

                            Text(store.currentTrack?.displayArtist ?? "Unknown Artist")
                                .font(.subheadline)
                                .foregroundStyle(Color.musicAqua)
                                .lineLimit(1)

                            if let album = store.currentTrack?.album, !album.isEmpty {
                                Text(album)
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                                    .lineLimit(1)
                            }
                        }

                        Spacer()

                        if let track = store.currentTrack {
                            Button {
                                UIImpactFeedbackGenerator(style: .medium).impactOccurred()
                                store.toggleFavorite(track)
                            } label: {
                                Image(systemName: track.isFavorite ? "heart.fill" : "heart")
                                    .font(.title2)
                                    .foregroundStyle(track.isFavorite ? Color.musicRose : .secondary)
                                    .frame(width: 44, height: 44)
                                    .background(Color.white.opacity(0.06), in: Circle())
                            }
                            .buttonStyle(.plain)
                            .accessibilityLabel(track.isFavorite ? "Remove favorite" : "Save favorite")
                        }
                    }
                    .padding(.horizontal, 24)
                }

                // Interactive Scrubber Slider
                VStack(spacing: 6) {
                    GeometryReader { geo in
                        let progress = isDraggingSlider ? dragSliderValue : store.playbackProgress
                        ZStack(alignment: .leading) {
                            // Track background
                            Capsule()
                                .fill(Color.white.opacity(0.12))
                                .frame(height: 5)

                            // Filled progress bar
                            Capsule()
                                .fill(
                                    LinearGradient(
                                        colors: [Color.musicAqua, Color.musicPurple],
                                        startPoint: .leading,
                                        endPoint: .trailing
                                    )
                                )
                                .frame(width: max(0, min(geo.size.width * CGFloat(progress), geo.size.width)), height: 5)

                            // Scrubber thumb
                            Circle()
                                .fill(Color.white)
                                .frame(width: 14, height: 14)
                                .shadow(color: Color.musicAqua.opacity(0.6), radius: 6)
                                .offset(x: max(0, min(geo.size.width * CGFloat(progress) - 7, geo.size.width - 14)))
                        }
                        .contentShape(Rectangle())
                        .gesture(
                            DragGesture(minimumDistance: 0)
                                .onChanged { val in
                                    isDraggingSlider = true
                                    let newProgress = max(0, min(val.location.x / geo.size.width, 1.0))
                                    dragSliderValue = Double(newProgress)
                                }
                                .onEnded { val in
                                    let finalProgress = max(0, min(val.location.x / geo.size.width, 1.0))
                                    let targetSeconds = Double(finalProgress) * (store.currentDurationSeconds > 0 ? store.currentDurationSeconds : 300)
                                    store.seek(to: targetSeconds)
                                    isDraggingSlider = false
                                }
                        )
                    }
                    .frame(height: 18)
                    .padding(.horizontal, 24)

                    // Timestamps
                    HStack {
                        let cur = isDraggingSlider
                            ? dragSliderValue * store.currentDurationSeconds
                            : store.currentTimeSeconds
                        Text(cur.playbackTimeText)
                            .font(.caption2.monospacedDigit())
                            .foregroundStyle(.secondary)

                        Spacer()

                        let total = store.currentDurationSeconds
                        let remaining = total - cur
                        Text(remaining > 0 ? "-\(remaining.playbackTimeText)" : total.playbackTimeText)
                            .font(.caption2.monospacedDigit())
                            .foregroundStyle(.secondary)
                    }
                    .padding(.horizontal, 24)
                }

                // Playback Controls
                HStack(spacing: 18) {
                    Button {
                        UIImpactFeedbackGenerator(style: .light).impactOccurred()
                        store.toggleRepeatMode()
                    } label: {
                        Image(systemName: store.repeatMode.systemImage)
                            .font(.title3)
                            .foregroundStyle(store.repeatMode == .off ? Color.secondary : Color.musicAqua)
                            .frame(width: 44, height: 44)
                    }
                    .buttonStyle(.plain)
                    .accessibilityLabel(store.repeatMode.rawValue)

                    Button {
                        UIImpactFeedbackGenerator(style: .light).impactOccurred()
                        store.seekRelative(seconds: -15)
                    } label: {
                        Image(systemName: "gobackward.15")
                            .font(.title3)
                            .foregroundStyle(.white)
                            .frame(width: 44, height: 44)
                    }
                    .buttonStyle(.plain)
                    .accessibilityLabel("Rewind 15 seconds")

                    Button {
                        UIImpactFeedbackGenerator(style: .light).impactOccurred()
                        store.playPrevious()
                    } label: {
                        Image(systemName: "backward.fill")
                            .font(.title2)
                            .foregroundStyle(store.hasPreviousTrack ? .white : .secondary.opacity(0.4))
                            .frame(width: 44, height: 44)
                    }
                    .buttonStyle(.plain)
                    .disabled(!store.hasPreviousTrack)
                    .accessibilityLabel("Previous song")

                    // Main Big Play/Pause Button
                    Button {
                        UIImpactFeedbackGenerator(style: .medium).impactOccurred()
                        store.togglePlayback()
                    } label: {
                        ZStack {
                            Circle()
                                .fill(
                                    LinearGradient(
                                        colors: [Color.musicAqua, Color.musicPurple],
                                        startPoint: .topLeading,
                                        endPoint: .bottomTrailing
                                    )
                                )
                                .frame(width: 68, height: 68)
                                .shadow(color: Color.musicAqua.opacity(0.4), radius: 14, x: 0, y: 6)

                            Image(systemName: store.isPlaying ? "pause.fill" : "play.fill")
                                .font(.title)
                                .foregroundStyle(.black)
                                .offset(x: store.isPlaying ? 0 : 2)
                        }
                    }
                    .buttonStyle(.plain)
                    .accessibilityLabel(store.isPlaying ? "Pause" : "Play")

                    Button {
                        UIImpactFeedbackGenerator(style: .light).impactOccurred()
                        store.playNext()
                    } label: {
                        Image(systemName: "forward.fill")
                            .font(.title2)
                            .foregroundStyle(store.hasNextTrack ? .white : .secondary.opacity(0.4))
                            .frame(width: 44, height: 44)
                    }
                    .buttonStyle(.plain)
                    .disabled(!store.hasNextTrack)
                    .accessibilityLabel("Next song")

                    Button {
                        UIImpactFeedbackGenerator(style: .light).impactOccurred()
                        store.seekRelative(seconds: 15)
                    } label: {
                        Image(systemName: "goforward.15")
                            .font(.title3)
                            .foregroundStyle(.white)
                            .frame(width: 44, height: 44)
                    }
                    .buttonStyle(.plain)
                    .accessibilityLabel("Fast forward 15 seconds")

                    if let track = store.currentTrack, !store.isAvailableOffline(track), (track.downloadURL != nil || track.providerName == "YouTube") {
                        Button {
                            Task { await store.download(track) }
                        } label: {
                            Image(systemName: "arrow.down.circle")
                                .font(.title3)
                                .foregroundStyle(Color.musicGold)
                                .frame(width: 44, height: 44)
                        }
                        .buttonStyle(.plain)
                        .accessibilityLabel("Download track")
                    }
                }
                .padding(.horizontal, 16)

                // Source Info Badge
                HStack(spacing: 8) {
                    if let track = store.currentTrack {
                        if store.isAvailableOffline(track) {
                            Label("Offline · Saved Locally", systemImage: "checkmark.circle.fill")
                                .font(.caption.bold())
                                .foregroundStyle(Color.musicAqua)
                        } else if let playlist = store.activeExternalPlaylist {
                            Label("\(playlist.platform) Playlist Match", systemImage: playlist.platform == "Spotify" ? "link" : "applelogo")
                                .font(.caption.bold())
                                .foregroundStyle(playlist.platform == "Spotify" ? Color.green : Color.pink)
                        } else {
                            Label(track.providerName, systemImage: "antenna.radiowaves.left.and.right")
                                .font(.caption.bold())
                                .foregroundStyle(Color.musicGold)
                        }
                    }
                }
                .padding(.horizontal, 16)
                .padding(.vertical, 8)
                .background(.ultraThinMaterial, in: Capsule())
                .overlay(Capsule().stroke(Color.white.opacity(0.1), lineWidth: 1))
                .padding(.bottom, 24)
            }
        }
    }
}

private struct DefaultArtworkPlaceholder: View {
    let isPlaying: Bool

    var body: some View {
        ZStack {
            RadialGradient(
                colors: [Color.musicPurple.opacity(0.4), Color.musicPanel],
                center: .center,
                startRadius: 20,
                endRadius: 140
            )

            VStack(spacing: 12) {
                Image(systemName: isPlaying ? "waveform.circle.fill" : "music.note")
                    .font(.system(size: 64, weight: .bold))
                    .foregroundStyle(
                        LinearGradient(
                            colors: [Color.musicAqua, Color.musicRose],
                            startPoint: .topLeading,
                            endPoint: .bottomTrailing
                        )
                    )
            }
        }
    }
}
