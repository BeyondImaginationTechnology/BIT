import SwiftUI

struct FrenchHomeView: View {
    @EnvironmentObject private var store: AppStore

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 20) {
                BrandHeader()

                VStack(alignment: .leading, spacing: 14) {
                    Text("FRENCH · LESSON OF THE DAY")
                        .font(.caption.weight(.black))
                        .tracking(1.5)
                        .foregroundStyle(store.appTheme.accent)
                    Text(store.lesson.english)
                        .font(.system(size: 30, weight: .black, design: .rounded))
                        .fixedSize(horizontal: false, vertical: true)
                    Text(store.lesson.french)
                        .font(.system(size: 32, weight: .black, design: .rounded))
                        .foregroundStyle(store.appTheme.accent)
                        .fixedSize(horizontal: false, vertical: true)
                    Text(store.lesson.frenchPronunciation)
                        .font(.subheadline)
                        .foregroundStyle(.secondary)
                    Button { store.speakLesson(store.lesson) } label: {
                        Label("Listen to the French phrase", systemImage: "speaker.wave.2.fill")
                            .frame(maxWidth: .infinity)
                    }
                    .buttonStyle(.bordered)
                    NavigationLink { PracticeView() } label: {
                        Label("Daily challenge", systemImage: "arrow.right.circle.fill")
                            .frame(maxWidth: .infinity)
                    }
                    .buttonStyle(.borderedProminent)
                    .controlSize(.large)
                    NavigationLink { TodayView() } label: {
                        Text("Translations & culture note")
                            .font(.subheadline.weight(.semibold))
                            .frame(maxWidth: .infinity)
                    }
                    .foregroundStyle(.secondary)
                }
                .padding(20)
                .frame(maxWidth: .infinity, alignment: .leading)
                .background(store.appTheme.cardFill, in: RoundedRectangle(cornerRadius: 24))
            }
            .padding(20)
        }
        .background(store.appTheme.appBackground.ignoresSafeArea())
        .navigationTitle("Beyond French")
        .navigationBarTitleDisplayMode(.inline)
    }
}

struct FrenchQuestHubView: View {
    @EnvironmentObject private var store: AppStore

    var body: some View {
        List {
            Section("FRENCH QUEST") {
                NavigationLink { TriviaView() } label: {
                    Label("Duo Trivia", systemImage: "person.2.fill")
                }
            }
            .listRowBackground(Color.white.opacity(0.08))
        }
        .scrollContentBackground(.hidden)
        .background(store.appTheme.appBackground.ignoresSafeArea())
        .navigationTitle("French Quest")
    }
}
