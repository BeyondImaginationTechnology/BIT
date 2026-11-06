import SwiftUI
import AVKit

struct TVSeriesView: View {
    @State private var episodes = SampleContent.tvEpisodes
    @State private var selectedEpisodeIndex = 0
    @State private var currentSlideIndex = 0
    @State private var showVideoPlayer = false

    private var activeEpisode: TVEpisode {
        episodes[min(selectedEpisodeIndex, episodes.count - 1)]
    }

    private var activeSlide: ChibiSlide? {
        let slides = activeEpisode.slides
        guard !slides.isEmpty else { return nil }
        return slides[min(currentSlideIndex, slides.count - 1)]
    }

    private let spaceTVURL = URL(string: "https://beyondimagination.co.technology/beyond-tv/channel.php?slug=space-tv")!

    var body: some View {
        ZStack {
            SpaceBackground()
            ScrollView {
                VStack(alignment: .leading, spacing: 20) {
                    headerSection
                    episodeSelector
                    if let videoURL = activeEpisode.videoURL {
                        broadcastVideoCard(videoURL: videoURL)
                    }
                    if let slide = activeSlide {
                        slideViewer(slide: slide)
                    }
                    narrationScriptCard
                    sourceCitationsCard
                    channelGuideCard
                }
                .padding()
            }
        }
        .navigationTitle("Space TV Series")
        .navigationBarTitleDisplayMode(.inline)
        .sheet(isPresented: $showVideoPlayer) {
            if let videoURL = activeEpisode.videoURL {
                VideoPlayerSheet(url: videoURL)
            }
        }
        .onChange(of: selectedEpisodeIndex) { _, _ in
            currentSlideIndex = 0
        }
    }

    private var headerSection: some View {
        VStack(alignment: .leading, spacing: 6) {
            HStack(spacing: 8) {
                Text("CHANNEL 10")
                    .font(.caption2.bold())
                    .padding(.horizontal, 8)
                    .padding(.vertical, 3)
                    .background(SpaceTheme.cyan)
                    .foregroundStyle(.black)
                    .clipShape(Capsule())
                Text("8:40 AM & 8:40 PM")
                    .font(.caption.bold())
                    .foregroundStyle(SpaceTheme.cyan)
            }
            Text("Daily Space Facts")
                .font(.system(.largeTitle, design: .rounded, weight: .bold))
                .accessibilityAddTraits(.isHeader)
            Text("A 60-second animated television micro-series based on our original Chibi slides and verified NASA science.")
                .font(.subheadline)
                .foregroundStyle(SpaceTheme.secondaryText)
        }
    }

    private var episodeSelector: some View {
        ScrollView(.horizontal, showsIndicators: false) {
            HStack(spacing: 10) {
                ForEach(episodes.indices, id: \.self) { index in
                    let ep = episodes[index]
                    let isSelected = index == selectedEpisodeIndex
                    Button {
                        selectedEpisodeIndex = index
                    } label: {
                        VStack(alignment: .leading, spacing: 2) {
                            Text("EPISODE \(ep.episode)")
                                .font(.caption2.bold())
                                .foregroundStyle(isSelected ? .black : SpaceTheme.cyan)
                            Text(ep.world)
                                .font(.subheadline.bold())
                                .foregroundStyle(isSelected ? .black : .white)
                        }
                        .padding(.horizontal, 14)
                        .padding(.vertical, 10)
                        .background(isSelected ? SpaceTheme.cyan : Color.white.opacity(0.08))
                        .clipShape(RoundedRectangle(cornerRadius: 12))
                    }
                    .accessibilityLabel("Episode \(ep.episode), \(ep.world)")
                    .accessibilityAddTraits(isSelected ? [.isSelected] : [])
                }
            }
        }
    }

    private func broadcastVideoCard(videoURL: URL) -> some View {
        SpaceCard {
            VStack(alignment: .leading, spacing: 12) {
                HStack {
                    Label("BROADCAST MASTER · 60 SEC", systemImage: "play.circle.fill")
                        .font(.caption.bold())
                        .foregroundStyle(SpaceTheme.cyan)
                    Spacer()
                    Text("1:1 HD")
                        .font(.caption2.bold())
                        .foregroundStyle(SpaceTheme.secondaryText)
                }

                Text(activeEpisode.title)
                    .font(.title3.bold())

                Button {
                    showVideoPlayer = true
                } label: {
                    Label("Watch 60s Broadcast Video", systemImage: "play.fill")
                        .frame(maxWidth: .infinity, minHeight: 44)
                }
                .buttonStyle(.borderedProminent)
            }
        }
    }

    private func slideViewer(slide: ChibiSlide) -> some View {
        SpaceCard {
            VStack(alignment: .leading, spacing: 14) {
                HStack {
                    Text("CHIBI SLIDE DECK")
                        .font(.caption.bold())
                        .foregroundStyle(SpaceTheme.cyan)
                    Spacer()
                    Text("\(currentSlideIndex + 1) / \(activeEpisode.slides.count)")
                        .font(.caption.bold())
                        .foregroundStyle(SpaceTheme.secondaryText)
                }

                AsyncImage(url: slide.imageURL) { phase in
                    switch phase {
                    case .empty:
                        ZStack {
                            Color.black.opacity(0.3)
                            ProgressView()
                                .tint(SpaceTheme.cyan)
                        }
                        .aspectRatio(1, contentMode: .fit)
                        .clipShape(RoundedRectangle(cornerRadius: 12))
                    case .success(let image):
                        image
                            .resizable()
                            .aspectRatio(contentMode: .fit)
                            .clipShape(RoundedRectangle(cornerRadius: 12))
                    case .failure:
                        ZStack {
                            Color.black.opacity(0.3)
                            VStack(spacing: 8) {
                                Image(systemName: "photo.fill")
                                    .font(.largeTitle)
                                    .foregroundStyle(SpaceTheme.secondaryText)
                                Text("Slide \(slide.num)")
                                    .font(.caption)
                                    .foregroundStyle(SpaceTheme.secondaryText)
                            }
                        }
                        .aspectRatio(1, contentMode: .fit)
                        .clipShape(RoundedRectangle(cornerRadius: 12))
                    @unknown default:
                        EmptyView()
                    }
                }

                VStack(alignment: .leading, spacing: 6) {
                    Text(slide.title)
                        .font(.headline)
                    Text(slide.copy)
                        .font(.subheadline)
                        .foregroundStyle(SpaceTheme.secondaryText)
                }

                HStack(spacing: 12) {
                    Button {
                        if currentSlideIndex > 0 {
                            currentSlideIndex -= 1
                        } else {
                            currentSlideIndex = activeEpisode.slides.count - 1
                        }
                    } label: {
                        Label("Previous", systemImage: "chevron.left")
                            .frame(maxWidth: .infinity, minHeight: 40)
                    }
                    .buttonStyle(.bordered)

                    Button {
                        if currentSlideIndex < activeEpisode.slides.count - 1 {
                            currentSlideIndex += 1
                        } else {
                            currentSlideIndex = 0
                        }
                    } label: {
                        Label("Next", systemImage: "chevron.right")
                            .frame(maxWidth: .infinity, minHeight: 40)
                    }
                    .buttonStyle(.bordered)
                }
            }
        }
    }

    private var narrationScriptCard: some View {
        SpaceCard {
            VStack(alignment: .leading, spacing: 10) {
                Label("OLIVER VOICE NARRATION", systemImage: "waveform")
                    .font(.caption.bold())
                    .foregroundStyle(SpaceTheme.cyan)
                Text("Broadcast Script")
                    .font(.headline)
                Text(activeEpisode.narrationScript)
                    .font(.body)
                    .foregroundStyle(SpaceTheme.secondaryText)
            }
        }
    }

    private var sourceCitationsCard: some View {
        SpaceCard {
            VStack(alignment: .leading, spacing: 10) {
                Label("VERIFIED NASA FACT CHECK", systemImage: "checkmark.seal.fill")
                    .font(.caption.bold())
                    .foregroundStyle(SpaceTheme.cyan)
                ForEach(activeEpisode.sources) { source in
                    Link(destination: source.url) {
                        HStack {
                            Text(source.title)
                                .font(.subheadline.weight(.semibold))
                            Spacer()
                            Image(systemName: "arrow.up.right")
                                .font(.caption.bold())
                        }
                        .frame(minHeight: 36)
                    }
                }
            }
        }
    }

    private var channelGuideCard: some View {
        SpaceCard {
            VStack(alignment: .leading, spacing: 10) {
                Label("SPACE TV BROADCAST SCHEDULE", systemImage: "tv.fill")
                    .font(.caption.bold())
                    .foregroundStyle(SpaceTheme.cyan)
                Text("Airs daily on Channel 10 at 8:40 AM and 8:40 PM.")
                    .font(.subheadline)
                    .foregroundStyle(SpaceTheme.secondaryText)
                Link(destination: spaceTVURL) {
                    Label("Watch Space TV Live", systemImage: "tv")
                        .frame(maxWidth: .infinity, minHeight: 44)
                }
                .buttonStyle(.borderedProminent)
            }
        }
    }
}

private struct VideoPlayerSheet: View {
    let url: URL
    @Environment(\.dismiss) private var dismiss

    var body: some View {
        NavigationStack {
            VideoPlayer(player: AVPlayer(url: url))
                .ignoresSafeArea()
                .navigationTitle("Daily Space Facts")
                .navigationBarTitleDisplayMode(.inline)
                .toolbar {
                    ToolbarItem(placement: .cancellationAction) {
                        Button("Done") { dismiss() }
                    }
                }
        }
        .preferredColorScheme(.dark)
    }
}
