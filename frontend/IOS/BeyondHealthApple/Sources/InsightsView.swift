import SwiftUI

struct InsightsView: View {
    @EnvironmentObject private var store: HealthStore
    @State private var selectedRange = 7 // 7 or 30 days

    private var maxCategoryCount: Double {
        let counts = HealthCategory.allCases.map { store.categoryCount($0, memberID: store.selectedMemberID) }
        let m = counts.max() ?? 0
        return max(Double(m), 5.0)
    }

    private var checkinsInRange: [DailyCheckin] {
        let calendar = Calendar.current
        guard let cutoff = calendar.date(byAdding: .day, value: -selectedRange, to: .now) else { return [] }
        return store.checkins.filter { $0.memberID == store.selectedMemberID && $0.date >= cutoff }
    }

    private var averageEnergy: Double {
        let c = checkinsInRange
        guard !c.isEmpty else { return 0 }
        return Double(c.reduce(0) { $0 + $1.energy }) / Double(c.count)
    }

    private var averageStress: Double {
        let c = checkinsInRange
        guard !c.isEmpty else { return 0 }
        return Double(c.reduce(0) { $0 + $1.stress }) / Double(c.count)
    }

    private var averageSleep: Double {
        let c = checkinsInRange
        guard !c.isEmpty else { return 0 }
        return Double(c.reduce(0) { $0 + $1.sleepRating }) / Double(c.count)
    }

    private var totalHydrationGlasses: Int {
        let calendar = Calendar.current
        var total = 0
        for i in 0..<selectedRange {
            if let date = calendar.date(byAdding: .day, value: -i, to: .now) {
                total += store.waterState(on: date, memberID: store.selectedMemberID).total
            }
        }
        return total
    }

    private var smokeSessionCount: Int {
        let calendar = Calendar.current
        guard let cutoff = calendar.date(byAdding: .day, value: -selectedRange, to: .now) else { return 0 }
        return store.entries.filter { $0.memberID == store.selectedMemberID && $0.category == .smoke && $0.date >= cutoff }.count
    }

    var body: some View {
        HealthScreen(title: "Insights") {
            FamilySwitcher()

            // Header & Range Switcher
            HealthPanel {
                HStack {
                    VStack(alignment: .leading, spacing: 2) {
                        HealthEyebrow(text: "Health Patterns")
                        Text("\(store.selectedMember.name)'s Rhythm")
                            .font(.title3.weight(.black))
                            .foregroundStyle(.white)
                    }
                    Spacer()
                    Picker("Window", selection: $selectedRange) {
                        Text("7 Days").tag(7)
                        Text("30 Days").tag(30)
                    }
                    .pickerStyle(.segmented)
                    .frame(width: 150)
                }
                Text("Longitudinal trends across mood, sleep, autonomic stress, medication adherence, and hydration.")
                    .font(.caption)
                    .foregroundStyle(.secondary)
            }

            // Mind & Sleep Trend Bars
            HealthPanel {
                HealthEyebrow(text: "\(selectedRange)-Day Averages")

                VStack(spacing: 12) {
                    TrendBarRow(
                        title: "Energy Level",
                        valueText: String(format: "%.1f / 5.0", averageEnergy),
                        fraction: averageEnergy / 5.0,
                        tintColor: Color.healthTeal
                    )

                    TrendBarRow(
                        title: "Sleep Quality",
                        valueText: String(format: "%.1f / 5.0", averageSleep),
                        fraction: averageSleep / 5.0,
                        tintColor: Color.healthSky
                    )

                    TrendBarRow(
                        title: "Stress Index",
                        valueText: String(format: "%.1f / 5.0", averageStress),
                        fraction: averageStress / 5.0,
                        tintColor: Color.healthRose
                    )
                }
            }

            // Hydration & Habits Stats
            HealthPanel {
                HealthEyebrow(text: "Streaks & Habits")
                HStack(spacing: 10) {
                    StatTile(
                        title: "Hydration",
                        value: "\(totalHydrationGlasses) gls"
                    )
                    StatTile(
                        title: "Smoke Checks",
                        value: "\(smokeSessionCount) logs"
                    )
                    StatTile(
                        title: "Meds Today",
                        value: store.allMedsTakenToday ? "100%" : "Pending"
                    )
                }
            }

            // Dynamic Category Scaling
            HealthPanel {
                HStack {
                    HealthEyebrow(text: "Category Volume")
                    Spacer()
                    Text("Scale max: \(Int(maxCategoryCount))")
                        .font(.caption2)
                        .foregroundStyle(.secondary)
                }

                ForEach(HealthCategory.allCases) { category in
                    let count = store.categoryCount(category, memberID: store.selectedMemberID)
                    VStack(alignment: .leading, spacing: 4) {
                        HStack {
                            Label(category.rawValue, systemImage: category.systemImage)
                                .font(.subheadline.weight(.bold))
                                .foregroundStyle(.white)
                            Spacer()
                            Text("\(count)")
                                .font(.headline.weight(.black))
                                .foregroundStyle(category.color)
                        }
                        ProgressView(value: Double(count), total: maxCategoryCount)
                            .tint(category.color)
                    }
                    .padding(.vertical, 2)
                }
            }

            // Routine checklist momentum
            HealthPanel {
                HealthEyebrow(text: "Today's Routine Momentum")
                ProgressView(value: store.completionRatio)
                    .tint(Color.healthTeal)
                Text("\(Int(store.completionRatio * 100))% of daily checklist completed")
                    .font(.subheadline.weight(.bold))
                    .foregroundStyle(.white)
            }
        }
    }
}

struct TrendBarRow: View {
    let title: String
    let valueText: String
    let fraction: Double
    let tintColor: Color

    var body: some View {
        VStack(alignment: .leading, spacing: 4) {
            HStack {
                Text(title)
                    .font(.subheadline.weight(.bold))
                    .foregroundStyle(.white)
                Spacer()
                Text(valueText)
                    .font(.caption.weight(.black))
                    .foregroundStyle(tintColor)
            }
            ProgressView(value: max(0, min(fraction, 1.0)))
                .tint(tintColor)
        }
    }
}
