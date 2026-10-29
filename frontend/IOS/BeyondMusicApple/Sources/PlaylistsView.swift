import SwiftUI

struct PlaylistsView: View {
    @EnvironmentObject private var store: MusicStore
    @State private var playlistLink = ""

    var body: some View {
        MusicScreen(title: "Playlists") {
            MusicPanel {
                MusicEyebrow(text: "Connect Streaming Playlists")
                Text("Spotify & Apple Music")
                    .font(.largeTitle.bold())
                Text("Paste any public playlist link from Spotify or Apple Music to connect tracks, explore open audio matches, or stream directly in your browser.")
                    .font(.caption)
                    .foregroundStyle(.secondary)

                HStack {
                    TextField("https://open.spotify.com/playlist/...", text: $playlistLink)
                        .textFieldStyle(.roundedBorder)
                        .textInputAutocapitalization(.never)
                        .autocorrectionDisabled()

                    Button {
                        Task {
                            await store.connectPlaylist(urlString: playlistLink)
                            playlistLink = ""
                        }
                    } label: {
                        if store.isConnectingPlaylist {
                            ProgressView()
                                .tint(.white)
                                .frame(width: 44, height: 44)
                        } else {
                            Image(systemName: "link.badge.plus")
                                .font(.headline)
                                .frame(width: 44, height: 44)
                        }
                    }
                    .buttonStyle(.borderedProminent)
                    .disabled(playlistLink.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty || store.isConnectingPlaylist)
                    .accessibilityLabel("Connect playlist")
                }

                VStack(alignment: .leading, spacing: 8) {
                    Text("Popular Presets")
                        .font(.caption.bold())
                        .foregroundStyle(.secondary)
                    
                    ScrollView(.horizontal, showsIndicators: false) {
                        HStack(spacing: 8) {
                            PresetChip(title: "Today's Top Hits (Spotify)", url: "https://open.spotify.com/playlist/37i9dQZF1DXcBWIGoYBM5M") { url in
                                Task { await store.connectPlaylist(urlString: url) }
                            }
                            PresetChip(title: "Chill Tracks (Spotify)", url: "https://open.spotify.com/playlist/37i9dQZF1DX4WYpdgoIcn6") { url in
                                Task { await store.connectPlaylist(urlString: url) }
                            }
                            PresetChip(title: "Today's Hits (Apple Music)", url: "https://music.apple.com/us/playlist/todays-hits/pl.f4d106fed2bd41149aaacabb233eb5eb") { url in
                                Task { await store.connectPlaylist(urlString: url) }
                            }
                        }
                    }
                }
            }

            if store.connectedPlaylists.isEmpty {
                MusicPanel {
                    Text("No connected playlists yet")
                        .font(.headline)
                    Text("Paste a Spotify or Apple Music URL above to import your favorite playlists.")
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }
            } else {
                ForEach(store.connectedPlaylists) { playlist in
                    ConnectedPlaylistCard(playlist: playlist)
                }
            }
        }
    }
}

private struct PresetChip: View {
    let title: String
    let url: String
    let action: (String) -> Void

    var body: some View {
        Button {
            action(url)
        } label: {
            Text(title)
                .font(.caption.weight(.semibold))
                .padding(.horizontal, 14)
                .padding(.vertical, 8)
                .background(
                    Capsule()
                        .fill(Color.musicPanelSoft)
                        .overlay(Capsule().stroke(Color.white.opacity(0.1), lineWidth: 1))
                )
                .foregroundStyle(.white)
        }
        .buttonStyle(.plain)
    }
}

private struct ConnectedPlaylistCard: View {
    @EnvironmentObject private var store: MusicStore
    let playlist: ExternalPlaylist
    @State private var isExpanded = false

    var body: some View {
        MusicPanel {
            HStack(spacing: 14) {
                ZStack {
                    RoundedRectangle(cornerRadius: 14, style: .continuous)
                        .fill(playlist.platform == "Spotify" ? Color.green.opacity(0.18) : Color.pink.opacity(0.18))
                        .overlay(
                            RoundedRectangle(cornerRadius: 14, style: .continuous)
                                .stroke(playlist.platform == "Spotify" ? Color.green.opacity(0.35) : Color.pink.opacity(0.35), lineWidth: 1)
                        )
                    if let thumb = playlist.thumbnailURL {
                        AsyncImage(url: thumb) { img in
                            img.resizable().scaledToFill()
                        } placeholder: {
                            Image(systemName: "music.note.list")
                                .font(.title2)
                                .foregroundStyle(playlist.platform == "Spotify" ? .green : .pink)
                        }
                    } else {
                        Image(systemName: "music.note.list")
                            .font(.title2)
                            .foregroundStyle(playlist.platform == "Spotify" ? .green : .pink)
                    }
                }
                .frame(width: 58, height: 58)
                .clipShape(RoundedRectangle(cornerRadius: 14, style: .continuous))

                VStack(alignment: .leading, spacing: 4) {
                    HStack {
                        Text(playlist.platform.uppercased())
                            .font(.caption2.weight(.black))
                            .tracking(1.2)
                            .foregroundStyle(playlist.platform == "Spotify" ? .green : .pink)
                        Spacer()
                        Button {
                            store.removeConnectedPlaylist(playlist)
                        } label: {
                            Image(systemName: "xmark.circle")
                                .foregroundStyle(.secondary)
                        }
                        .buttonStyle(.plain)
                    }

                    Text(playlist.title)
                        .font(.headline.bold())
                        .lineLimit(1)

                    Text("\(playlist.trackCount) tracks identified")
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }
            }

            HStack(spacing: 8) {
                Button {
                    Task { await store.playExternalPlaylist(playlist) }
                } label: {
                    Label("Play", systemImage: "play.fill")
                        .font(.caption.bold())
                }
                .buttonStyle(.borderedProminent)

                Link(destination: playlist.sourceURL) {
                    Label("Open", systemImage: "arrow.up.right.square")
                        .font(.caption.bold())
                }
                .buttonStyle(.bordered)

                Spacer()

                Button {
                    withAnimation { isExpanded.toggle() }
                } label: {
                    Label(isExpanded ? "Hide" : "Tracks (\(playlist.tracks.count))", systemImage: isExpanded ? "chevron.up" : "chevron.down")
                        .font(.caption.bold())
                }
                .buttonStyle(.bordered)
            }

            if isExpanded {
                Divider().background(Color.musicAqua.opacity(0.2))
                VStack(alignment: .leading, spacing: 10) {
                    ForEach(Array(playlist.tracks.enumerated()), id: \.element.id) { index, track in
                        let isCurrent = store.activeExternalPlaylist?.id == playlist.id && store.activeExternalTrackIndex == index
                        HStack(spacing: 12) {
                            Button {
                                Task { await store.matchAndPlay(track, in: playlist) }
                            } label: {
                                Image(systemName: isCurrent && store.isPlaying ? "speaker.wave.2.fill" : "play.circle.fill")
                                    .font(.title3)
                                    .foregroundStyle(isCurrent ? Color.musicAqua : Color.white)
                            }
                            .buttonStyle(.plain)

                            VStack(alignment: .leading, spacing: 2) {
                                Text(track.title)
                                    .font(.subheadline.bold())
                                    .lineLimit(1)
                                    .foregroundStyle(isCurrent ? Color.musicAqua : Color.primary)
                                Text(track.artist)
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                                    .lineLimit(1)
                            }

                            Spacer()

                            Button {
                                store.searchText = "\(track.title) \(track.artist)"
                                Task { await store.searchOpenMusic() }
                            } label: {
                                Image(systemName: "magnifyingglass")
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                            .buttonStyle(.plain)
                        }
                        .padding(.vertical, 4)
                    }
                }
            }
        }
    }
}
