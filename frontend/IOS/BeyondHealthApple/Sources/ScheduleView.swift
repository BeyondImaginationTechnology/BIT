import SwiftUI

struct ScheduleView: View {
    @EnvironmentObject private var store: HealthStore

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 0) {
                HStack {
                    VStack(alignment: .leading, spacing: 4) {
                        Text("Today's Schedule")
                            .font(.largeTitle.weight(.black))
                            .foregroundStyle(.black)
                        Text("32 Daily milestones · 5:45 AM Alarm · Dinner at 5 PM")
                            .font(.subheadline.weight(.semibold))
                            .foregroundStyle(.secondary)
                    }
                    Spacer()
                    Button(action: {
                        store.generateDailyPromptsIfNeeded(forceRegenerate: true)
                    }) {
                        Label("Refresh", systemImage: "arrow.clockwise")
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .background(Color.healthPanelSoft)
                            .foregroundStyle(.black)
                            .clipShape(Capsule())
                    }
                }
                .padding(.horizontal)
                .padding(.vertical, 16)

                let todayPrompts = store.dailyPrompts.filter { Calendar.current.isDate($0.scheduledTime, inSameDayAs: Date.now) }

                if todayPrompts.isEmpty {
                    HealthPanel {
                        VStack(spacing: 8) {
                            Text("No schedule for today.")
                                .font(.headline)
                                .foregroundStyle(.black)
                            Button("Load Master Schedule") {
                                store.generateDailyPromptsIfNeeded(forceRegenerate: true)
                            }
                            .buttonStyle(.borderedProminent)
                            .tint(Color.healthTeal)
                        }
                    }
                    .padding(.horizontal)
                } else {
                    ForEach(todayPrompts) { task in
                        TimelineRow(task: task)
                    }
                }
            }
            .padding(.top, 10)
            Spacer(minLength: 40)
        }
        .background(Color.healthBackground.ignoresSafeArea())
        .navigationTitle("Schedule")
    }
}
