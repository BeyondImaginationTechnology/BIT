import SwiftUI

struct ScheduleView: View {
    @EnvironmentObject private var store: HealthStore

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 0) {
                Text("Today's Schedule")
                    .font(.largeTitle.weight(.heavy))
                    .foregroundStyle(.primary)
                    .padding(.horizontal)
                    .padding(.vertical, 20)

                let todayPrompts = store.dailyPrompts.filter { Calendar.current.isDate($0.scheduledTime, inSameDayAs: Date.now) }

                if todayPrompts.isEmpty {
                    HealthPanel {
                        Text("No schedule for today.")
                            .foregroundStyle(.secondary)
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
