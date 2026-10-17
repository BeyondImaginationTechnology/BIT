import SwiftUI

struct RootView: View {
    @EnvironmentObject private var store: HealthStore

    var body: some View {
        Group {
            if !store.hasCompletedOnboarding || store.members.isEmpty {
                OnboardingView()
            } else {
                TabView {
                    NavigationStack { TodayView() }
                        .tabItem { Label("Today", systemImage: "sun.max.fill") }
                    NavigationStack { HealthCalendarView() }
                        .tabItem { Label("Calendar", systemImage: "calendar") }
                    NavigationStack { AddLogView() }
                        .tabItem { Label("Add", systemImage: "plus.circle.fill") }
                    NavigationStack { InsightsView() }
                        .tabItem { Label("Insights", systemImage: "chart.xyaxis.line") }
                    NavigationStack { FamilyView() }
                        .tabItem { Label("Profiles", systemImage: "person.2.fill") }
                }
                .tint(Color.healthTeal)
            }
        }
    }
}

struct OnboardingView: View {
    @EnvironmentObject private var store: HealthStore
    @State private var step = 1
    @State private var primaryName = ""
    @State private var ageSummary = "Adult"
    @State private var accent: HealthAccent = .teal
    @State private var isHouseholdMode = false

    @State private var householdMembers: [FamilyMember] = []
    @State private var draftMemberName = ""
    @State private var draftMemberRelation = "Partner"
    @State private var draftMemberAge = "Adult"

    @State private var enableMorningBrush = true
    @State private var enableEveningBrush = true
    @State private var enableHydrationCheck = true
    @State private var enableDailyMovement = true
    @State private var enableCustomMedication = false
    @State private var customMedicationName = ""
    @State private var customMedicationTime = "8:30 AM"

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 20) {
                BrandHeader()

                // Step progress bars
                HStack(spacing: 8) {
                    ForEach(1...3, id: \.self) { idx in
                        Capsule()
                            .fill(idx <= step ? Color.healthTeal : Color.healthPanelSoft)
                            .frame(height: 5)
                    }
                }

                if step == 1 {
                    HealthPanel {
                        HealthEyebrow(text: "Welcome to Beyond Health 1.0")
                        Text("Set up your personal health space")
                            .font(.title2.weight(.black))
                            .foregroundStyle(.white)
                        Text("No placeholder profiles or sample clutter—your timeline starts clean and tailored to you.")
                            .font(.subheadline)
                            .foregroundStyle(.secondary)

                        VStack(alignment: .leading, spacing: 8) {
                            Text("YOUR NAME")
                                .font(.caption2.weight(.black))
                                .foregroundStyle(.secondary)
                            TextField("Enter your name", text: $primaryName)
                                .padding(12)
                                .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))
                                .foregroundStyle(.white)
                        }

                        VStack(alignment: .leading, spacing: 8) {
                            Text("LIFE STAGE OR AGE")
                                .font(.caption2.weight(.black))
                                .foregroundStyle(.secondary)
                            TextField("e.g. Adult, 32 years", text: $ageSummary)
                                .padding(12)
                                .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))
                                .foregroundStyle(.white)
                        }

                        VStack(alignment: .leading, spacing: 8) {
                            Text("PROFILE ACCENT")
                                .font(.caption2.weight(.black))
                                .foregroundStyle(.secondary)
                            HStack(spacing: 12) {
                                ForEach(HealthAccent.allCases) { item in
                                    Button {
                                        accent = item
                                    } label: {
                                        Circle()
                                            .fill(item.color)
                                            .frame(width: 30, height: 30)
                                            .overlay(
                                                Circle()
                                                    .stroke(Color.white, lineWidth: accent == item ? 3 : 0)
                                            )
                                    }
                                    .buttonStyle(.plain)
                                }
                            }
                        }

                        VStack(alignment: .leading, spacing: 8) {
                            Text("WHO ARE YOU TRACKING FOR?")
                                .font(.caption2.weight(.black))
                                .foregroundStyle(.secondary)
                            Picker("Mode", selection: $isHouseholdMode) {
                                Text("Just Me (Solo)").tag(false)
                                Text("Me + Household").tag(true)
                            }
                            .pickerStyle(.segmented)
                        }

                        Button {
                            step = isHouseholdMode ? 2 : 3
                        } label: {
                            Text("Continue")
                                .font(.headline.weight(.bold))
                                .frame(maxWidth: .infinity)
                                .padding(.vertical, 10)
                        }
                        .buttonStyle(.borderedProminent)
                        .tint(Color.healthTeal)
                        .disabled(primaryName.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty)
                    }
                } else if step == 2 {
                    HealthPanel {
                        HealthEyebrow(text: "Step 2 of 3 · Household Profiles")
                        Text("Add family or household members")
                            .font(.title3.weight(.black))
                            .foregroundStyle(.white)
                        Text("Each person gets their own separate timeline, routines, and insights.")
                            .font(.subheadline)
                            .foregroundStyle(.secondary)

                        TextField("Name", text: $draftMemberName)
                            .padding(12)
                            .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))
                            .foregroundStyle(.white)

                        HStack(spacing: 10) {
                            TextField("Relationship (Child, Partner…)", text: $draftMemberRelation)
                                .padding(12)
                                .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))
                                .foregroundStyle(.white)

                            TextField("Age", text: $draftMemberAge)
                                .padding(12)
                                .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))
                                .foregroundStyle(.white)
                        }

                        Button {
                            let clean = draftMemberName.trimmingCharacters(in: .whitespacesAndNewlines)
                            guard !clean.isEmpty else { return }
                            let accents: [HealthAccent] = [.gold, .sky, .rose, .leaf, .lavender]
                            let chosenAccent = accents[householdMembers.count % accents.count]
                            householdMembers.append(
                                FamilyMember(
                                    id: UUID().uuidString.lowercased().prefix(8).description,
                                    name: clean,
                                    relationship: draftMemberRelation.isEmpty ? "Family" : draftMemberRelation,
                                    ageSummary: draftMemberAge.isEmpty ? "Adult" : draftMemberAge,
                                    accent: chosenAccent
                                )
                            )
                            draftMemberName = ""
                        } label: {
                            Label("Add to Household", systemImage: "plus.circle.fill")
                                .font(.subheadline.weight(.bold))
                        }
                        .buttonStyle(.bordered)
                        .tint(Color.healthGold)

                        ForEach(householdMembers) { member in
                            HStack {
                                Circle()
                                    .fill(member.accent.color)
                                    .frame(width: 10, height: 10)
                                Text(member.name)
                                    .font(.subheadline.weight(.bold))
                                    .foregroundStyle(.white)
                                Text("(\(member.relationship) · \(member.ageSummary))")
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                                Spacer()
                                Button {
                                    householdMembers.removeAll { $0.id == member.id }
                                } label: {
                                    Image(systemName: "trash")
                                        .foregroundStyle(Color.healthRose)
                                }
                            }
                            .padding(.vertical, 4)
                        }

                        HStack(spacing: 12) {
                            Button("Back") { step = 1 }
                                .buttonStyle(.bordered)
                                .tint(.secondary)

                            Button {
                                step = 3
                            } label: {
                                Text("Continue")
                                    .font(.headline.weight(.bold))
                                    .frame(maxWidth: .infinity)
                            }
                            .buttonStyle(.borderedProminent)
                            .tint(Color.healthTeal)
                        }
                    }
                } else {
                    HealthPanel {
                        HealthEyebrow(text: "Step 3 of 3 · Daily Rhythm")
                        Text("Choose your daily checklist routines")
                            .font(.title3.weight(.black))
                            .foregroundStyle(.white)
                        Text("Select the habits you want on your daily checklist. Everything starts fresh today.")
                            .font(.subheadline)
                            .foregroundStyle(.secondary)

                        Toggle("Morning Teeth Brushing (8:00 AM)", isOn: $enableMorningBrush)
                            .tint(Color.healthTeal)
                            .foregroundStyle(.white)

                        Toggle("Evening Teeth Brushing (9:30 PM)", isOn: $enableEveningBrush)
                            .tint(Color.healthTeal)
                            .foregroundStyle(.white)

                        Toggle("Daytime Hydration Check (2:00 PM)", isOn: $enableHydrationCheck)
                            .tint(Color.healthTeal)
                            .foregroundStyle(.white)

                        Toggle("Daily Movement / Walk (20 min)", isOn: $enableDailyMovement)
                            .tint(Color.healthTeal)
                            .foregroundStyle(.white)

                        Toggle("Daily Medication or Supplement", isOn: $enableCustomMedication)
                            .tint(Color.healthGold)
                            .foregroundStyle(.white)

                        if enableCustomMedication {
                            HStack(spacing: 10) {
                                TextField("Medication or supplement name", text: $customMedicationName)
                                    .padding(10)
                                    .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))
                                    .foregroundStyle(.white)

                                TextField("Time", text: $customMedicationTime)
                                    .frame(width: 95)
                                    .padding(10)
                                    .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))
                                    .foregroundStyle(.white)
                            }
                        }

                        HStack(spacing: 12) {
                            Button("Back") { step = isHouseholdMode ? 2 : 1 }
                                .buttonStyle(.bordered)
                                .tint(.secondary)

                            Button {
                                store.completeOnboarding(
                                    primaryName: primaryName,
                                    ageSummary: ageSummary,
                                    accent: accent,
                                    householdMembers: isHouseholdMode ? householdMembers : [],
                                    enableMorningBrush: enableMorningBrush,
                                    enableEveningBrush: enableEveningBrush,
                                    enableHydrationCheck: enableHydrationCheck,
                                    enableDailyMovement: enableDailyMovement,
                                    customMedicationName: enableCustomMedication ? (customMedicationName.isEmpty ? "Daily Medication" : customMedicationName) : nil,
                                    customMedicationTime: customMedicationTime
                                )
                            } label: {
                                Label("Launch Beyond Health", systemImage: "checkmark.circle.fill")
                                    .font(.headline.weight(.bold))
                                    .frame(maxWidth: .infinity)
                                    .padding(.vertical, 8)
                            }
                            .buttonStyle(.borderedProminent)
                            .tint(Color.healthTeal)
                        }
                    }
                }
            }
            .padding()
        }
        .background(Color.healthBackground.ignoresSafeArea())
        .onAppear {
            if let existing = store.members.first {
                primaryName = existing.name
                ageSummary = existing.ageSummary
                accent = existing.accent
                householdMembers = Array(store.members.dropFirst())
                isHouseholdMode = !householdMembers.isEmpty
            }
        }
    }
}

struct HealthScreen<Content: View>: View {
    let title: String
    @ViewBuilder var content: Content

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 18) {
                BrandHeader()
                content
            }
            .padding()
        }
        .background(Color.healthBackground.ignoresSafeArea())
        .navigationTitle(title)
    }
}

struct BrandHeader: View {
    var body: some View {
        HStack(spacing: 12) {
            ZStack {
                RoundedRectangle(cornerRadius: 8)
                    .fill(.linearGradient(colors: [Color.healthTeal, Color.healthGold], startPoint: .topLeading, endPoint: .bottomTrailing))
                Image(systemName: "heart.text.square.fill")
                    .font(.title2.weight(.bold))
                    .foregroundStyle(.white)
            }
            .frame(width: 52, height: 52)

            VStack(alignment: .leading, spacing: 2) {
                Text("BEYOND HEALTH")
                    .font(.headline.weight(.black))
                    .foregroundStyle(.white)
                Text("Mind, body & family health companion")
                    .font(.caption)
                    .foregroundStyle(.secondary)
            }
            Spacer()
        }
    }
}

struct HealthPanel<Content: View>: View {
    @ViewBuilder var content: Content

    var body: some View {
        VStack(alignment: .leading, spacing: 14) {
            content
        }
        .padding(16)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(Color.healthPanel, in: RoundedRectangle(cornerRadius: 8))
    }
}

struct HealthEyebrow: View {
    let text: String

    var body: some View {
        Text(text.uppercased())
            .font(.caption.weight(.black))
            .foregroundStyle(Color.healthGold)
    }
}

struct FamilySwitcher: View {
    @EnvironmentObject private var store: HealthStore

    var body: some View {
        ScrollView(.horizontal, showsIndicators: false) {
            HStack(spacing: 10) {
                ForEach(store.members) { member in
                    Button {
                        store.selectedMemberID = member.id
                    } label: {
                        HStack(spacing: 8) {
                            Circle()
                                .fill(member.accent.color)
                                .frame(width: 10, height: 10)
                            VStack(alignment: .leading, spacing: 1) {
                                Text(member.name)
                                    .font(.subheadline.weight(.bold))
                                Text(member.relationship)
                                    .font(.caption2)
                            }
                        }
                        .foregroundStyle(.white)
                        .padding(.horizontal, 12)
                        .padding(.vertical, 10)
                        .background(store.selectedMemberID == member.id ? Color.healthPanelSoft : Color.healthPanel, in: RoundedRectangle(cornerRadius: 8))
                    }
                    .buttonStyle(.plain)
                }
            }
        }
    }
}

struct CategoryPill: View {
    let category: HealthCategory

    var body: some View {
        Label(category.rawValue, systemImage: category.systemImage)
            .font(.caption.weight(.bold))
            .foregroundStyle(category.color)
            .padding(.horizontal, 10)
            .padding(.vertical, 6)
            .background(category.color.opacity(0.16), in: Capsule())
    }
}

struct EmptyState: View {
    let title: String
    let systemImage: String

    var body: some View {
        VStack(spacing: 8) {
            Image(systemName: systemImage)
                .font(.title2)
                .foregroundStyle(Color.healthTeal)
            Text(title)
                .font(.subheadline.weight(.semibold))
                .foregroundStyle(.secondary)
        }
        .frame(maxWidth: .infinity)
        .padding(.vertical, 24)
    }
}

extension HealthAccent {
    var color: Color {
        switch self {
        case .teal: Color.healthTeal
        case .gold: Color.healthGold
        case .rose: Color.healthRose
        case .sky: Color.healthSky
        case .leaf: Color.healthLeaf
        case .lavender: Color.healthLavender
        }
    }
}

extension HealthCategory {
    var color: Color {
        switch self {
        case .body: Color.healthRose
        case .food: Color.healthLeaf
        case .sleep: Color.healthSky
        case .medication: Color.healthGold
        case .smoke: Color.healthSmoke
        case .workout: Color.healthTeal
        case .hygiene: Color.healthLavender
        }
    }
}

extension Date {
    var shortDayText: String {
        let formatter = DateFormatter()
        formatter.dateFormat = "EEE"
        return formatter.string(from: self)
    }

    var dayNumberText: String {
        let formatter = DateFormatter()
        formatter.dateFormat = "d"
        return formatter.string(from: self)
    }

    var timeText: String {
        let formatter = DateFormatter()
        formatter.timeStyle = .short
        formatter.dateStyle = .none
        return formatter.string(from: self)
    }

    var fullDayText: String {
        let formatter = DateFormatter()
        formatter.dateStyle = .full
        formatter.timeStyle = .none
        return formatter.string(from: self)
    }
}

extension Color {
    static let healthBackground = Color(red: 0.05, green: 0.07, blue: 0.07)
    static let healthPanel = Color(red: 0.10, green: 0.13, blue: 0.13)
    static let healthPanelSoft = Color(red: 0.16, green: 0.21, blue: 0.20)
    static let healthTeal = Color(red: 0.16, green: 0.76, blue: 0.68)
    static let healthGold = Color(red: 0.95, green: 0.70, blue: 0.28)
    static let healthRose = Color(red: 0.94, green: 0.36, blue: 0.48)
    static let healthSky = Color(red: 0.36, green: 0.66, blue: 0.96)
    static let healthLeaf = Color(red: 0.44, green: 0.78, blue: 0.35)
    static let healthSmoke = Color(red: 0.68, green: 0.68, blue: 0.72)
    static let healthLavender = Color(red: 0.66, green: 0.54, blue: 0.96)
}
