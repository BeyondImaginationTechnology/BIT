import SwiftUI

struct TodayView: View {
    @EnvironmentObject private var store: AppStore

    var body: some View {
        ScrollView(showsIndicators: false) {
            VStack(alignment: .leading, spacing: 10) {
                // Compact top header bar
                HStack(spacing: 10) {
                    Image("BeyondFrenchLogo")
                        .resizable()
                        .scaledToFit()
                        .frame(width: 32, height: 32)
                        .clipShape(Circle())
                    VStack(alignment: .leading, spacing: 1) {
                        Text("BEYOND FRENCH")
                            .font(.caption.weight(.black))
                            .tracking(1.2)
                        Text("Lesson of the Day")
                            .font(.caption2)
                            .foregroundStyle(.secondary)
                    }
                    Spacer()
                    AccessPill(text: "FREE")
                }
                .padding(.top, 2)

                // Today's French phrase card
                VStack(alignment: .leading, spacing: 8) {
                    HStack {
                        Text("TODAY'S PHRASE")
                            .font(.caption2.bold())
                            .tracking(1.5)
                            .foregroundStyle(store.appTheme.accent)
                        Spacer()
                        Text(store.statusMessage)
                            .font(.caption2)
                            .foregroundStyle(.secondary)
                            .lineLimit(1)
                    }

                    Text(store.lesson.english)
                        .font(.subheadline.weight(.semibold))
                        .foregroundStyle(.white.opacity(0.85))

                    Text(store.lesson.french)
                        .font(.system(size: 24, weight: .bold, design: .rounded))
                        .foregroundStyle(store.appTheme.accent)
                        .lineLimit(2)
                        .minimumScaleFactor(0.85)

                    Text(store.lesson.frenchPronunciation)
                        .font(.caption)
                        .foregroundStyle(.secondary)

                    HStack(spacing: 8) {
                        Button {
                            store.triggerImpact(.light)
                            store.speakLesson(store.lesson, language: .french)
                        } label: {
                            Label("Listen", systemImage: "speaker.wave.2.fill")
                                .font(.subheadline.bold())
                                .frame(maxWidth: .infinity)
                        }
                        .buttonStyle(.borderedProminent)
                        .controlSize(.regular)

                        Menu {
                            ForEach([0.8, 1.0, 1.2], id: \.self) { speed in
                                Button {
                                    store.audioPlaybackSpeed = speed
                                    store.triggerImpact(.light)
                                } label: {
                                    HStack {
                                        Text(speed == 1.0 ? "1.0x Normal" : (speed < 1.0 ? "0.8x Slower" : "1.2x Faster"))
                                        if store.audioPlaybackSpeed == speed {
                                            Image(systemName: "checkmark")
                                        }
                                    }
                                }
                            }
                        } label: {
                            HStack(spacing: 4) {
                                Image(systemName: "gauge.with.needle")
                                Text(String(format: "%.1fx", store.audioPlaybackSpeed))
                            }
                            .font(.caption.bold())
                            .padding(.horizontal, 10)
                            .frame(height: 38)
                            .background(Color.white.opacity(0.12), in: RoundedRectangle(cornerRadius: 10))
                            .foregroundStyle(.white)
                        }

                        NavigationLink {
                            store.triggerImpact(.light)
                            PracticeView()
                        } label: {
                            Label("Practice", systemImage: "pencil.and.outline")
                                .font(.subheadline.bold())
                                .frame(maxWidth: .infinity)
                        }
                        .buttonStyle(.bordered)
                        .controlSize(.regular)
                    }
                    .padding(.top, 2)
                }
                .padding(14)
                .background(store.appTheme.cardFill, in: RoundedRectangle(cornerRadius: 18))
                .overlay(RoundedRectangle(cornerRadius: 18).stroke(store.appTheme.accent.opacity(0.24), lineWidth: 1))

                // Section header
                Text("FOUR GUIDES · ONE FRENCH LESSON")
                    .font(.caption2.weight(.black))
                    .tracking(1.2)
                    .foregroundStyle(store.appTheme.accent)
                    .padding(.top, 2)

                // 2x2 Grid of 4 guides
                LazyVGrid(columns: [.init(.flexible(), spacing: 8), .init(.flexible(), spacing: 8)], spacing: 8) {
                    LanguageTile(flag: "FR", name: "Louis · French", value: store.lesson.french, color: store.appTheme.accent) {
                        store.triggerImpact(.light)
                        store.speakLesson(store.lesson, language: .french)
                    }
                    LanguageTile(flag: "HT", name: "Jazzy · Kreyòl", value: store.lesson.kreyol, color: .red) {
                        store.triggerImpact(.light)
                        store.speakLesson(store.lesson, language: .kreyol)
                    }
                    LanguageTile(flag: "JM", name: "Irie · Patois", value: store.lesson.patois, color: .green) {
                        store.triggerImpact(.light)
                        store.speakLesson(store.lesson, language: .patois)
                    }
                    LanguageTile(flag: "ES", name: "Pablo · Spanish", value: store.lesson.spanish, color: .orange) {
                        store.triggerImpact(.light)
                        store.speakLesson(store.lesson, language: .spanish)
                    }
                }

                // Culture note card
                VStack(alignment: .leading, spacing: 4) {
                    HStack {
                        Label("CULTURE SPOTLIGHT", systemImage: "sparkles")
                            .font(.system(size: 10, weight: .black))
                            .tracking(1.2)
                            .foregroundStyle(store.appTheme.accent)
                        Spacer()
                        Text("FRANCE & FRANCOPHONIE")
                            .font(.system(size: 9, weight: .bold))
                            .foregroundStyle(.secondary)
                    }
                    Text(store.lesson.cultureNote)
                        .font(.system(size: 12, weight: .medium))
                        .lineSpacing(2)
                        .lineLimit(4)
                        .foregroundStyle(.white.opacity(0.92))
                }
                .padding(.horizontal, 12)
                .padding(.vertical, 8)
                .frame(maxWidth: .infinity, alignment: .leading)
                .background(store.appTheme.cardFill, in: RoundedRectangle(cornerRadius: 14))
                .overlay(RoundedRectangle(cornerRadius: 14).stroke(store.appTheme.accent.opacity(0.18), lineWidth: 1))
            }
            .padding(.horizontal, 16)
            .padding(.vertical, 8)
        }
        .background(store.appTheme.appBackground)
        .refreshable { await store.refreshLesson() }
        .navigationTitle("Today")
        .navigationBarTitleDisplayMode(.inline)
    }
}

private struct LanguageTile: View {
    let flag: String, name: String, value: String
    let color: Color
    let listen: () -> Void

    var body: some View {
        VStack(alignment: .leading, spacing: 4) {
            HStack {
                Text(flag).font(.subheadline.weight(.black))
                Spacer()
                Button(action: listen) {
                    Image(systemName: "speaker.wave.2.fill")
                        .font(.caption2.weight(.bold))
                        .frame(width: 26, height: 26)
                        .background(color.opacity(0.24), in: Circle())
                }
                .buttonStyle(.plain)
                .accessibilityLabel("Listen to \(name)")
            }
            Text(name.uppercased())
                .font(.system(size: 10, weight: .bold))
                .foregroundStyle(color)
            Text(value)
                .font(.footnote.weight(.semibold))
                .lineLimit(2)
                .minimumScaleFactor(0.85)
                .frame(maxWidth: .infinity, alignment: .leading)
        }
        .foregroundStyle(.white)
        .padding(10)
        .frame(minHeight: 74, alignment: .topLeading)
        .background(color.opacity(0.16), in: RoundedRectangle(cornerRadius: 14))
        .overlay(RoundedRectangle(cornerRadius: 14).stroke(color.opacity(0.22), lineWidth: 1))
    }
}
