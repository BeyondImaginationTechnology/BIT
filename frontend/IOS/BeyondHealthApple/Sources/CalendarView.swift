import SwiftUI

struct HealthCalendarView: View {
    @EnvironmentObject private var store: HealthStore
    @State private var rangeDays = 30

    private var days: [Date] {
        let calendar = Calendar.current
        return (0..<rangeDays).compactMap { offset in
            calendar.date(byAdding: .day, value: -offset, to: calendar.startOfDay(for: .now))
        }
    }

    var body: some View {
        HealthScreen(title: "Calendar") {
            FamilySwitcher()

            HealthPanel {
                HStack {
                    HealthEyebrow(text: "Daily body calendar")
                    Spacer()
                    Picker("Range", selection: $rangeDays) {
                        Text("14 Days").tag(14)
                        Text("30 Days").tag(30)
                    }
                    .pickerStyle(.segmented)
                    .frame(width: 160)
                }

                ScrollView(.horizontal, showsIndicators: false) {
                    HStack(spacing: 10) {
                        ForEach(days, id: \.self) { day in
                            let isSelected = Calendar.current.isDate(day, inSameDayAs: store.selectedDate)
                            let count = store.entries(on: day, memberID: store.selectedMemberID).count
                            Button {
                                store.selectedDate = day
                            } label: {
                                VStack(spacing: 6) {
                                    Text(day.shortDayText)
                                        .font(.caption.weight(.bold))
                                    Text(day.dayNumberText)
                                        .font(.title3.weight(.black))
                                    Text("\(count)")
                                        .font(.caption2.weight(.black))
                                        .foregroundStyle(isSelected ? .white : Color.healthTeal)
                                }
                                .foregroundStyle(isSelected ? .white : .secondary)
                                .frame(width: 58, height: 78)
                                .background(isSelected ? Color.healthTeal : Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))
                            }
                            .buttonStyle(.plain)
                        }
                    }
                }
            }

            HealthPanel {
                HStack {
                    HealthEyebrow(text: store.selectedDate.fullDayText)
                    Spacer()
                    let water = store.waterState(on: store.selectedDate, memberID: store.selectedMemberID)
                    if water.total > 0 {
                        Label("\(water.total) glasses", systemImage: "drop.fill")
                            .font(.caption.weight(.bold))
                            .foregroundStyle(Color.healthSky)
                    }
                }

                if store.selectedDayEntries.isEmpty {
                    EmptyState(title: "Nothing logged on this date", systemImage: "calendar")
                } else {
                    ForEach(store.selectedDayEntries) { entry in
                        LogEntryRow(entry: entry)
                    }
                }
            }

            HealthPanel {
                HealthEyebrow(text: "Category totals")
                LazyVGrid(columns: [GridItem(.adaptive(minimum: 132), spacing: 10)], spacing: 10) {
                    ForEach(HealthCategory.allCases) { category in
                        HStack {
                            Image(systemName: category.systemImage)
                                .foregroundStyle(category.color)
                            Text(category.rawValue)
                                .font(.caption.weight(.bold))
                                .foregroundStyle(.white)
                            Spacer()
                            Text("\(store.categoryCount(category, memberID: store.selectedMemberID))")
                                .font(.caption.weight(.black))
                                .foregroundStyle(.secondary)
                        }
                        .padding(12)
                        .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))
                    }
                }
            }
        }
    }
}
