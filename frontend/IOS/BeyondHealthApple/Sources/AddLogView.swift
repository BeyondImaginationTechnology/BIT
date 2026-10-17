import SwiftUI

struct AddLogView: View {
    @EnvironmentObject private var store: HealthStore
    @State private var category: HealthCategory = .body
    @State private var title = ""
    @State private var detail = ""
    @State private var entryDate = Date.now
    @State private var includesPhoto = false
    @State private var didSave = false

    // Specialized module states
    @State private var activeQuickAction: QuickLogAction? = nil

    // Weight inputs
    @State private var weightTime = "Start of Day"
    @State private var weightValue = "155.0"

    // Height inputs
    @State private var heightFeet = 5
    @State private var heightInches = 10.0
    @State private var isSimulatingAR = false

    // Haircut / Hair Health inputs
    @State private var isHaircut = false
    @State private var hairHealthRating = 4
    @State private var hairNotes = ""

    // Smoke questionnaire inputs
    @State private var smokeCount = 1
    @State private var smokeTrigger = "Stress / Work break"
    @State private var smokeUrge = 3

    // Meds checkup input
    @State private var medsNotes = "All morning & evening doses taken"

    enum QuickLogAction: String, CaseIterable, Identifiable {
        case weight = "Weight Tracker"
        case arHeight = "AR Height"
        case hair = "Hair & Cut"
        case smoke = "Smoke Survey"
        case meds = "Meds Checkup"

        var id: String { rawValue }
        var icon: String {
            switch self {
            case .weight: "scalemass.fill"
            case .arHeight: "ruler.fill"
            case .hair: "scissors"
            case .smoke: "smoke.fill"
            case .meds: "pills.fill"
            }
        }
    }

    var body: some View {
        HealthScreen(title: "Add Log") {
            FamilySwitcher()

            // Quick Tracker Selector
            HealthPanel {
                HealthEyebrow(text: "Specialized Trackers")
                ScrollView(.horizontal, showsIndicators: false) {
                    HStack(spacing: 8) {
                        ForEach(QuickLogAction.allCases) { action in
                            Button {
                                activeQuickAction = (activeQuickAction == action ? nil : action)
                            } label: {
                                Label(action.rawValue, systemImage: action.icon)
                                    .font(.caption.weight(.bold))
                                    .padding(.horizontal, 10)
                                    .padding(.vertical, 7)
                                    .background(activeQuickAction == action ? Color.healthGold : Color.healthPanelSoft, in: Capsule())
                                    .foregroundStyle(activeQuickAction == action ? .black : .white)
                            }
                        }
                    }
                }
            }

            // Quick Tracker Panel when selected
            if let action = activeQuickAction {
                HealthPanel {
                    HealthEyebrow(text: action.rawValue)
                    switch action {
                    case .weight:
                        VStack(alignment: .leading, spacing: 12) {
                            Text("Track weight at the start of day (fasted) or end of day.")
                                .font(.caption)
                                .foregroundStyle(.secondary)
                            Picker("Time", selection: $weightTime) {
                                Text("Start of Day").tag("Start of Day")
                                Text("End of Day").tag("End of Day")
                            }
                            .pickerStyle(.segmented)

                            HStack {
                                TextField("Weight", text: $weightValue)
                                    .keyboardType(.decimalPad)
                                    .padding(10)
                                    .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))
                                Text("lbs")
                                    .font(.headline.weight(.bold))
                                    .foregroundStyle(.secondary)
                            }

                            Button("Save Weight") {
                                if let val = Double(weightValue) {
                                    store.logWeight(type: weightTime, weightValue: val)
                                    activeQuickAction = nil
                                    didSave = true
                                }
                            }
                            .buttonStyle(.borderedProminent)
                            .tint(Color.healthTeal)
                        }

                    case .arHeight:
                        VStack(alignment: .leading, spacing: 12) {
                            Text("Measure height via AR / camera floor-to-crown detection.")
                                .font(.caption)
                                .foregroundStyle(.secondary)

                            HStack(spacing: 12) {
                                VStack {
                                    Text("\(heightFeet) ft")
                                        .font(.title2.weight(.bold))
                                    Stepper("Feet", value: $heightFeet, in: 1...7)
                                        .labelsHidden()
                                }
                                VStack {
                                    Text("\(Int(heightInches)) in")
                                        .font(.title2.weight(.bold))
                                    Stepper("Inches", value: $heightInches, in: 0...11)
                                        .labelsHidden()
                                }
                                Spacer()
                                 Button {
                                    isSimulatingAR = true
                                    Task { @MainActor in
                                        try? await Task.sleep(nanoseconds: 1_200_000_000)
                                        isSimulatingAR = false
                                        // AR scan detected height
                                        let totalInches = Double(heightFeet * 12) + heightInches
                                        store.logHeight(inches: totalInches, source: "AR Camera Sensor")
                                        activeQuickAction = nil
                                        didSave = true
                                    }
                                } label: {
                                    Label(isSimulatingAR ? "Scanning AR..." : "AR Scan", systemImage: "camera.viewfinder")
                                        .font(.subheadline.weight(.bold))
                                        .padding(.horizontal, 14)
                                        .padding(.vertical, 10)
                                        .background(Color.healthTeal, in: RoundedRectangle(cornerRadius: 8))
                                        .foregroundStyle(.black)
                                }
                            }
                        }

                    case .hair:
                        VStack(alignment: .leading, spacing: 12) {
                            Toggle("Recent haircut?", isOn: $isHaircut)
                                .font(.subheadline.weight(.bold))

                            HStack {
                                Text("Hair Health: \(hairHealthRating)/5 ★")
                                    .font(.subheadline.weight(.bold))
                                Spacer()
                            }
                            Slider(value: Binding(get: { Double(hairHealthRating) }, set: { hairHealthRating = Int($0) }), in: 1...5, step: 1)
                                .tint(Color.healthGold)

                            TextField("Care notes (e.g. scalp oil, trimmer guard, wash)", text: $hairNotes)
                                .padding(10)
                                .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))

                            Button("Save Hair Log") {
                                store.logHaircare(isCut: isHaircut, hairHealthRating: hairHealthRating, note: hairNotes)
                                activeQuickAction = nil
                                didSave = true
                            }
                            .buttonStyle(.borderedProminent)
                            .tint(Color.healthGold)
                        }

                    case .smoke:
                        VStack(alignment: .leading, spacing: 12) {
                            Stepper("Cigarettes / Sessions: \(smokeCount)", value: $smokeCount, in: 0...40)
                                .font(.subheadline.weight(.bold))

                            HStack {
                                Text("Urge intensity: \(smokeUrge)/5")
                                    .font(.subheadline.weight(.bold))
                                Spacer()
                            }
                            Slider(value: Binding(get: { Double(smokeUrge) }, set: { smokeUrge = Int($0) }), in: 1...5, step: 1)
                                .tint(Color.healthSmoke)

                            TextField("Trigger / Context (e.g. stress, after meal, social)", text: $smokeTrigger)
                                .padding(10)
                                .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))

                            Button("Save Smoke Questionnaire") {
                                store.logSmokeQuestionnaire(count: smokeCount, trigger: smokeTrigger, feelingUrge: smokeUrge)
                                activeQuickAction = nil
                                didSave = true
                            }
                            .buttonStyle(.borderedProminent)
                            .tint(Color.healthSmoke)
                        }

                    case .meds:
                        VStack(alignment: .leading, spacing: 12) {
                            Text("Did you take all scheduled medications & supplements today?")
                                .font(.subheadline.weight(.bold))

                            HStack(spacing: 12) {
                                Button("✓ Yes, All Taken") {
                                    // Complete all med routines
                                    for item in store.selectedDayRoutineItems where item.category == .medication {
                                        if !item.isComplete {
                                            store.toggleRoutine(item)
                                        }
                                    }
                                    store.addEntry(
                                        category: .medication,
                                        title: "Medication Checkup: All Taken",
                                        detail: "Confirmed 100% adherence on daily prescription and supplement schedule.",
                                        attachmentLabel: "Adherence Confirmed",
                                        date: .now
                                    )
                                    activeQuickAction = nil
                                    didSave = true
                                }
                                .buttonStyle(.borderedProminent)
                                .tint(Color.healthTeal)

                                Button("Partial / Missed") {
                                    store.addEntry(
                                        category: .medication,
                                        title: "Medication Note: Partial Dose",
                                        detail: "Dose adjusted or missed today.",
                                        date: .now
                                    )
                                    activeQuickAction = nil
                                    didSave = true
                                }
                                .buttonStyle(.bordered)
                                .tint(Color.healthGold)
                            }
                        }
                    }
                }
            }

            // General Entry Builder
            HealthPanel {
                HealthEyebrow(text: "Standard entry")
                Picker("Category", selection: $category) {
                    ForEach(HealthCategory.allCases) { category in
                        Label(category.rawValue, systemImage: category.systemImage).tag(category)
                    }
                }
                .pickerStyle(.menu)
                .tint(Color.healthTeal)

                DatePicker("When", selection: $entryDate)
                    .foregroundStyle(.white)

                TextField("Short title", text: $title)
                    .padding(12)
                    .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))

                TextField(promptText, text: $detail, axis: .vertical)
                    .lineLimit(3...6)
                    .padding(12)
                    .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))

                if category == .food {
                    Button {
                        includesPhoto.toggle()
                    } label: {
                        Label(includesPhoto ? "Food photo attached" : "Capture food photo", systemImage: includesPhoto ? "checkmark.seal.fill" : "camera.fill")
                            .frame(maxWidth: .infinity)
                    }
                    .buttonStyle(.bordered)
                    .tint(Color.healthLeaf)
                }

                Button {
                    store.addEntry(
                        category: category,
                        title: title,
                        detail: detail,
                        attachmentLabel: includesPhoto && category == .food ? "Food photo" : nil,
                        date: entryDate
                    )
                    title = ""
                    detail = ""
                    includesPhoto = false
                    didSave = true
                } label: {
                    Label("Save entry", systemImage: "checkmark.circle.fill")
                        .frame(maxWidth: .infinity)
                }
                .buttonStyle(.borderedProminent)
                .tint(Color.healthTeal)
            }

            if didSave {
                HealthPanel {
                    Label("Saved to \(store.selectedMember.name)'s calendar", systemImage: "checkmark.seal.fill")
                        .font(.subheadline.weight(.bold))
                        .foregroundStyle(Color.healthTeal)
                }
            }
        }
    }

    private var promptText: String {
        switch category {
        case .body: "Symptoms, mood, pain, cycle notes, energy"
        case .food: "Food, drink, timing, reaction"
        case .sleep: "Wake time, sleep quality, dreams"
        case .medication: "Medication, pill, supplement, dose"
        case .smoke: "Cigarette or smoke session context"
        case .workout: "Workout completed or skipped"
        case .hygiene: "Hygiene or body care routine"
        }
    }
}
