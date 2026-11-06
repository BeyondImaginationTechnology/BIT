import SwiftUI

struct ListenView: View {
    @EnvironmentObject private var store: MusicStore

    var body: some View {
        MusicScreen(title: "Listen") {
            MusicPanel {
                HStack(alignment: .center, spacing: 16) {
                    NowPlayingArtwork(track: store.currentTrack)
                    VStack(alignment: .leading, spacing: 7) {
                        MusicEyebrow(text: store.currentTrack == nil ? "Offline player" : "Now playing")
                        Text(store.currentTrack?.title ?? "Import your first song")
                            .font(.system(size: 30, weight: .black))
                            .lineLimit(2)
                            .minimumScaleFactor(0.74)
                        Text(store.currentTrack?.displayArtist ?? "Use Library to add MP3, M4A, WAV, or AAC files.")
                            .foregroundStyle(.secondary)
                            .lineLimit(2)
                        if let track = store.currentTrack, store.isAvailableOffline(track) {
                            Label(store.localDetailText(for: track), systemImage: "checkmark.circle.fill")
                                .font(.caption.bold())
                                .foregroundStyle(Color.musicAqua)
                        }
                    }
                }
                HStack(spacing: 8) {
                    Button {
                        store.playPrevious()
                    } label: {
                        Image(systemName: "backward.fill")
                            .font(.headline)
                            .frame(width: 44, height: 44)
                    }
                    .buttonStyle(.bordered)
                    .disabled(!store.hasPreviousTrack)
                    .accessibilityLabel("Previous song")

                    Button {
                        store.togglePlayback()
                    } label: {
                        Label(store.isPlaying ? "Pause" : "Play", systemImage: store.isPlaying ? "pause.fill" : "play.fill")
                            .font(.headline)
                            .frame(maxWidth: .infinity)
                            .frame(height: 44)
                    }
                    .buttonStyle(.borderedProminent)
                    .disabled(store.currentTrack == nil)

                    Button {
                        store.playNext()
                    } label: {
                        Image(systemName: "forward.fill")
                            .font(.headline)
                            .frame(width: 44, height: 44)
                    }
                    .buttonStyle(.bordered)
                    .disabled(!store.hasNextTrack)
                    .accessibilityLabel("Next song")

                    Button {
                        store.toggleRepeatMode()
                    } label: {
                        Image(systemName: store.repeatMode.systemImage)
                            .font(.headline)
                            .frame(width: 44, height: 44)
                            .foregroundStyle(store.repeatMode == .off ? Color.secondary : Color.musicAqua)
                    }
                    .buttonStyle(.bordered)
                    .accessibilityLabel(store.repeatMode.rawValue)

                    if let track = store.currentTrack {
                        Button {
                            Task { await store.download(track) }
                        } label: {
                            Image(systemName: "arrow.down.circle.fill")
                                .font(.title2)
                                .frame(width: 44, height: 44)
                        }
                        .buttonStyle(.bordered)
                        .disabled((track.downloadURL == nil && track.providerName != "YouTube") || store.isAvailableOffline(track))
                        .accessibilityLabel("Download current track")
                    }
                }
            }

            MusicPanel {
                MusicEyebrow(text: "Offline listening")
                HStack(spacing: 10) {
                    ListenMetric(title: "Ready", value: "\(store.localTracks.count)", systemImage: "checkmark.circle.fill")
                    ListenMetric(title: "Minutes", value: "\(store.totalLibraryMinutes)", systemImage: "clock.fill")
                    ListenMetric(title: "Storage", value: store.offlineStorageText, systemImage: "internaldrive.fill")
                }
            }

            TrackListView(
                title: "Offline Queue",
                tracks: Array(store.localTracks.prefix(10)),
                emptyTitle: "No offline queue yet",
                emptyMessage: "Import MP3s or download tracks, then your saved songs will be ready here."
            )

            TrackListView(
                title: "Recently Played",
                tracks: Array(store.recentlyPlayedTracks.prefix(6)),
                emptyTitle: "Nothing played yet",
                emptyMessage: "Start a local or downloaded track to build your listening history."
            )

            VStack(alignment: .leading, spacing: 12) {
                MusicEyebrow(text: "Playlists")
                ForEach(store.playlists) { playlist in
                    PlaylistRow(playlist: playlist)
                }
            }
        }
    }
}

private struct NowPlayingArtwork: View {
    @EnvironmentObject private var store: MusicStore
    let track: MusicTrack?

    var body: some View {
        ZStack {
            RoundedRectangle(cornerRadius: 18, style: .continuous)
                .fill(
                    LinearGradient(
                        colors: [Color.musicPanelSoft, Color.musicAqua.opacity(0.18)],
                        startPoint: .topLeading,
                        endPoint: .bottomTrailing
                    )
                )
                .overlay(
                    RoundedRectangle(cornerRadius: 18, style: .continuous)
                        .stroke(store.isPlaying ? Color.musicAqua.opacity(0.4) : Color.white.opacity(0.1), lineWidth: 1.5)
                )
                .shadow(color: store.isPlaying ? Color.musicAqua.opacity(0.2) : Color.clear, radius: 12)

            if let artworkURL = track?.artworkURL {
                AsyncImage(url: artworkURL) { image in
                    image
                        .resizable()
                        .scaledToFill()
                } placeholder: {
                    Image(systemName: "music.note")
                        .font(.largeTitle.bold())
                        .foregroundStyle(Color.musicAqua)
                }
            } else {
                Image(systemName: "music.note")
                    .font(.largeTitle.bold())
                    .foregroundStyle(Color.musicAqua)
            }

            if store.isPlaying {
                VStack {
                    Spacer()
                    HStack {
                        Spacer()
                        AnimatedEqualizer(color: Color.musicAqua)
                            .scaleEffect(0.7)
                            .padding(6)
                            .background(.ultraThinMaterial, in: RoundedRectangle(cornerRadius: 8, style: .continuous))
                            .padding(8)
                    }
                }
            }
        }
        .frame(width: 112, height: 112)
        .clipShape(RoundedRectangle(cornerRadius: 18, style: .continuous))
    }
}

private struct ListenMetric: View {
    let title: String
    let value: String
    let systemImage: String

    var body: some View {
        VStack(alignment: .leading, spacing: 6) {
            Image(systemName: systemImage)
                .font(.subheadline)
                .foregroundStyle(Color.musicAqua)
            Text(value)
                .font(.headline.bold())
                .lineLimit(1)
                .minimumScaleFactor(0.7)
            Text(title)
                .font(.caption2.bold())
                .foregroundStyle(.secondary)
        }
        .padding(12)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(
            RoundedRectangle(cornerRadius: 14, style: .continuous)
                .fill(Color.musicPanelSoft.opacity(0.8))
                .overlay(
                    RoundedRectangle(cornerRadius: 14, style: .continuous)
                        .stroke(Color.white.opacity(0.06), lineWidth: 1)
                )
        )
    }
}

private struct PlaylistRow: View {
    @EnvironmentObject private var store: MusicStore
    let playlist: MusicPlaylist

    var body: some View {
        NavigationLink {
            TrackListView(
                title: playlist.title,
                tracks: store.tracks(for: playlist),
                emptyTitle: "Nothing here yet",
                emptyMessage: "Imported and downloaded files will appear here automatically."
            )
        } label: {
            HStack(spacing: 14) {
                ZStack {
                    RoundedRectangle(cornerRadius: 12, style: .continuous)
                        .fill(Color.musicAqua.opacity(0.12))
                        .overlay(
                            RoundedRectangle(cornerRadius: 12, style: .continuous)
                                .stroke(Color.musicAqua.opacity(0.25), lineWidth: 1)
                        )
                    Image(systemName: playlist.systemImage)
                        .font(.title3.weight(.bold))
                        .foregroundStyle(Color.musicAqua)
                }
                .frame(width: 48, height: 48)

                VStack(alignment: .leading, spacing: 3) {
                    Text(playlist.title)
                        .font(.headline)
                        .foregroundStyle(.white)
                    Text(playlist.subtitle)
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }

                Spacer()

                Image(systemName: "chevron.right")
                    .font(.caption.bold())
                    .foregroundStyle(.secondary.opacity(0.6))
            }
            .padding(14)
            .background(
                RoundedRectangle(cornerRadius: 16, style: .continuous)
                    .fill(Color.musicPanel.opacity(0.9))
                    .overlay(
                        RoundedRectangle(cornerRadius: 16, style: .continuous)
                            .stroke(Color.musicBorder, lineWidth: 1)
                    )
            )
        }
        .buttonStyle(.plain)
    }
}
