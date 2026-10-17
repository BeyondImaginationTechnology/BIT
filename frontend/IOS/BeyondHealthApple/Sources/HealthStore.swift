import Foundation

@MainActor
final class HealthStore: ObservableObject {
    @Published private(set) var hasCompletedOnboarding: Bool = false
    @Published private(set) var members: [FamilyMember] = []
    @Published private(set) var entries: [HealthLogEntry] = []
    @Published private(set) var routines: [RoutineItem] = []
    @Published private(set) var workouts: [WorkoutRecommendation] = []
    @Published private(set) var checkins: [DailyCheckin] = []
    @Published var waterByDay: [String: [String: WaterLogState]] = [:] // key: YYYY-MM-DD -> [memberID: WaterLogState]
    
    @Published var selectedMemberID: String = ""
    @Published var selectedDate: Date = Calendar.current.startOfDay(for: .now)

    init(inMemoryOnly: Bool = false) {
        self.inMemoryOnly = inMemoryOnly
        if !inMemoryOnly {
            loadFromStorage()
        }
        purgeLegacyScaffoldIfNeeded()
        if workouts.isEmpty {
            workouts = HealthWorkoutCatalog.defaults
        }
        if let first = members.first, selectedMemberID.isEmpty || !members.contains(where: { $0.id == selectedMemberID }) {
            selectedMemberID = first.id
        }
    }

    private let inMemoryOnly: Bool

    var selectedMember: FamilyMember {
        members.first { $0.id == selectedMemberID }
            ?? members.first
            ?? FamilyMember(id: "self", name: "Your Space", relationship: "You", ageSummary: "Adult", accent: .teal)
    }

    var selectedDayEntries: [HealthLogEntry] {
        entries(on: selectedDate, memberID: selectedMemberID)
    }

    var selectedDayRoutineItems: [RoutineItem] {
        routines.filter { $0.memberID == selectedMemberID }
    }

    var recommendedWorkout: WorkoutRecommendation? {
        if let latestCheckin = checkin(on: selectedDate, memberID: selectedMemberID) {
            if latestCheckin.energy <= 2 || latestCheckin.sleepRating <= 2 {
                return workouts.first { $0.intensity.localizedCaseInsensitiveContains("Gentle") || $0.intensity.localizedCaseInsensitiveContains("Easy") } ?? workouts.first
            }
        }
        return workouts.first { $0.memberID == selectedMemberID || $0.memberID == "any" } ?? workouts.first
    }

    var completionRatio: Double {
        guard !selectedDayRoutineItems.isEmpty else { return 0 }
        let completeCount = selectedDayRoutineItems.filter(\.isComplete).count
        return Double(completeCount) / Double(selectedDayRoutineItems.count)
    }

    var allMedsTakenToday: Bool {
        let medRoutines = selectedDayRoutineItems.filter { $0.category == .medication }
        guard !medRoutines.isEmpty else {
            return selectedDayEntries.contains { $0.category == .medication }
        }
        return medRoutines.allSatisfy(\.isComplete)
    }

    // Complete Onboarding with real user profile(s) & chosen baseline routines
    func completeOnboarding(
        primaryName: String,
        ageSummary: String,
        accent: HealthAccent,
        householdMembers: [FamilyMember] = [],
        enableMorningBrush: Bool = true,
        enableEveningBrush: Bool = true,
        enableHydrationCheck: Bool = true,
        enableDailyMovement: Bool = true,
        customMedicationName: String? = nil,
        customMedicationTime: String = "8:30 AM"
    ) {
        let cleanName = primaryName.trimmingCharacters(in: .whitespacesAndNewlines)
        let finalName = cleanName.isEmpty ? "Me" : cleanName
        let cleanAge = ageSummary.trimmingCharacters(in: .whitespacesAndNewlines)
        let primaryID = "self"

        let primary = FamilyMember(
            id: primaryID,
            name: finalName,
            relationship: "You",
            ageSummary: cleanAge.isEmpty ? "Adult" : cleanAge,
            accent: accent
        )

        members = [primary] + householdMembers
        selectedMemberID = primary.id

        var initialRoutines: [RoutineItem] = []
        if enableMorningBrush {
            initialRoutines.append(RoutineItem(id: UUID().uuidString, memberID: primary.id, title: "Brush teeth (AM)", category: .hygiene, dueTime: "8:00 AM", isComplete: false))
        }
        if enableEveningBrush {
            initialRoutines.append(RoutineItem(id: UUID().uuidString, memberID: primary.id, title: "Brush teeth (PM)", category: .hygiene, dueTime: "9:30 PM", isComplete: false))
        }
        if enableHydrationCheck {
            initialRoutines.append(RoutineItem(id: UUID().uuidString, memberID: primary.id, title: "Daytime hydration check", category: .body, dueTime: "2:00 PM", isComplete: false))
        }
        if enableDailyMovement {
            initialRoutines.append(RoutineItem(id: UUID().uuidString, memberID: primary.id, title: "20 minute movement or walk", category: .workout, dueTime: "5:00 PM", isComplete: false))
        }
        if let med = customMedicationName?.trimmingCharacters(in: .whitespacesAndNewlines), !med.isEmpty {
            initialRoutines.append(RoutineItem(id: UUID().uuidString, memberID: primary.id, title: med, category: .medication, dueTime: customMedicationTime, isComplete: false))
        }

        routines = initialRoutines
        hasCompletedOnboarding = true
        persist()
    }

    func reopenOnboarding() {
        hasCompletedOnboarding = false
    }

    func dayKey(for date: Date) -> String {
        let f = DateFormatter()
        f.dateFormat = "yyyy-MM-dd"
        return f.string(from: date)
    }

    func waterState(on date: Date, memberID: String) -> WaterLogState {
        let k = dayKey(for: date)
        return waterByDay[k]?[memberID] ?? WaterLogState(dayGlasses: 0, overnightGlasses: 0)
    }

    func addWater(isOvernight: Bool, count: Int = 1) {
        let k = dayKey(for: selectedDate)
        var memberMap = waterByDay[k] ?? [:]
        var current = memberMap[selectedMemberID] ?? WaterLogState(dayGlasses: 0, overnightGlasses: 0)
        if isOvernight {
            current.overnightGlasses = max(0, current.overnightGlasses + count)
        } else {
            current.dayGlasses = max(0, current.dayGlasses + count)
        }
        memberMap[selectedMemberID] = current
        waterByDay[k] = memberMap
        persist()

        if count > 0 {
            let label = isOvernight ? "Overnight water (+1)" : "Daytime water (+1)"
            addEntry(category: .body, title: label, detail: "Total today: \(current.total) glasses", date: Date.now)
        }
    }

    func entries(on date: Date, memberID: String) -> [HealthLogEntry] {
        entries
            .filter { $0.memberID == memberID && Calendar.current.isDate($0.date, inSameDayAs: date) }
            .sorted { $0.date > $1.date }
    }

    func categoryCount(_ category: HealthCategory, memberID: String) -> Int {
        entries.filter { $0.memberID == memberID && $0.category == category }.count
    }

    func addEntry(category: HealthCategory, title: String, detail: String, attachmentLabel: String? = nil, metrics: [String: Double]? = nil, date: Date = .now) {
        let cleanTitle = title.trimmingCharacters(in: .whitespacesAndNewlines)
        let cleanDetail = detail.trimmingCharacters(in: .whitespacesAndNewlines)
        let entry = HealthLogEntry(
            memberID: selectedMemberID,
            date: date,
            category: category,
            title: cleanTitle.isEmpty ? category.rawValue : cleanTitle,
            detail: cleanDetail.isEmpty ? "Logged from Today" : cleanDetail,
            attachmentLabel: attachmentLabel,
            metrics: metrics
        )
        entries.insert(entry, at: 0)
        selectedDate = Calendar.current.startOfDay(for: date)
        persist()
    }

    func deleteEntry(id: UUID) {
        entries.removeAll { $0.id == id }
        persist()
    }

    func checkin(on date: Date, memberID: String) -> DailyCheckin? {
        checkins.first { $0.memberID == memberID && Calendar.current.isDate($0.date, inSameDayAs: date) }
    }

    func saveCheckin(mood: String, energy: Int, stress: Int, sleepRating: Int, note: String? = nil, date: Date = .now) {
        let calendar = Calendar.current
        checkins.removeAll { $0.memberID == selectedMemberID && calendar.isDate($0.date, inSameDayAs: date) }
        let newCheckin = DailyCheckin(
            memberID: selectedMemberID,
            date: date,
            mood: mood,
            energy: energy,
            stress: stress,
            sleepRating: sleepRating,
            note: note
        )
        checkins.insert(newCheckin, at: 0)

        addEntry(
            category: .body,
            title: "Daily Check-in: \(mood)",
            detail: "Energy \(energy)/5 · Stress \(stress)/5 · Sleep \(sleepRating)/5",
            metrics: ["energy": Double(energy), "stress": Double(stress), "sleep": Double(sleepRating)],
            date: date
        )
        persist()
    }

    func toggleRoutine(_ item: RoutineItem) {
        guard let index = routines.firstIndex(where: { $0.id == item.id }) else { return }
        routines[index].isComplete.toggle()
        persist()
    }

    func addRoutine(title: String, category: HealthCategory, dueTime: String) {
        let item = RoutineItem(
            id: UUID().uuidString,
            memberID: selectedMemberID,
            title: title.trimmingCharacters(in: .whitespacesAndNewlines),
            category: category,
            dueTime: dueTime.trimmingCharacters(in: .whitespacesAndNewlines),
            isComplete: false
        )
        routines.append(item)
        persist()
    }

    func deleteRoutine(id: String) {
        routines.removeAll { $0.id == id }
        persist()
    }

    func logGoingToSleep() {
        let sleepEst = Calendar.current.date(byAdding: .minute, value: 25, to: .now) ?? .now
        let timeFormatter = DateFormatter()
        timeFormatter.timeStyle = .short
        let timeString = timeFormatter.string(from: sleepEst)
        addEntry(
            category: .sleep,
            title: "Going to Sleep",
            detail: "Wind down started at \(Date.now.timeText). Estimated sleep onset: ~\(timeString) (+25m). Rest well.",
            attachmentLabel: "Bedtime Tracker",
            date: .now
        )
    }

    func logHaircare(isCut: Bool, hairHealthRating: Int, note: String) {
        let title = isCut ? "Haircut & Hair Health Log" : "Hair Health Checkup"
        let detail = "Rating: \(hairHealthRating)/5 stars. \(note.isEmpty ? "Hair maintenance logged." : note)"
        addEntry(
            category: .hygiene,
            title: title,
            detail: detail,
            attachmentLabel: isCut ? "New Haircut" : "Hair Care",
            metrics: ["hair_health": Double(hairHealthRating)],
            date: .now
        )
    }

    func logBrushingTeeth(isNight: Bool) {
        let title = isNight ? "Brushed Teeth (Night)" : "Brushed Teeth (Morning)"
        addEntry(
            category: .hygiene,
            title: title,
            detail: "2-minute clean completed for dental health.",
            date: .now
        )
        if let idx = routines.firstIndex(where: { $0.memberID == selectedMemberID && $0.title.localizedCaseInsensitiveContains("brush") }) {
            routines[idx].isComplete = true
            persist()
        }
    }

    func logWeight(type: String, weightValue: Double, unit: String = "lbs") {
        let title = "\(type) Weight: \(String(format: "%.1f", weightValue)) \(unit)"
        addEntry(
            category: .body,
            title: title,
            detail: "Logged \(type.lowercased()) body mass.",
            metrics: ["weight": weightValue],
            date: .now
        )
    }

    func logHeight(inches: Double, source: String = "AR Measure") {
        let feet = Int(inches) / 12
        let remainingInches = Int(inches) % 12
        let title = "Height: \(feet)′ \(remainingInches)″ (\(String(format: "%.1f", inches * 2.54)) cm)"
        addEntry(
            category: .body,
            title: title,
            detail: "Measured via \(source). Stature tracking point.",
            metrics: ["height_inches": inches],
            date: .now
        )
    }

    func logSmokeQuestionnaire(count: Int, trigger: String, feelingUrge: Int) {
        let title = count == 0 ? "Smoke-Free Session / Check-in" : "Smoke Session: \(count) recorded"
        let detail = "Urge: \(feelingUrge)/5. Trigger: \(trigger.isEmpty ? "None noted" : trigger)."
        addEntry(
            category: .smoke,
            title: title,
            detail: detail,
            metrics: ["smoke_count": Double(count), "urge": Double(feelingUrge)],
            date: .now
        )
    }

    func addMember(name: String, relationship: String, ageSummary: String, accent: HealthAccent) {
        let newMember = FamilyMember(
            id: UUID().uuidString.lowercased().prefix(8).description,
            name: name.trimmingCharacters(in: .whitespacesAndNewlines),
            relationship: relationship.trimmingCharacters(in: .whitespacesAndNewlines),
            ageSummary: ageSummary.trimmingCharacters(in: .whitespacesAndNewlines),
            accent: accent
        )
        members.append(newMember)
        selectedMemberID = newMember.id
        hasCompletedOnboarding = true
        persist()
    }

    func updateMember(id: String, name: String, relationship: String, ageSummary: String, accent: HealthAccent) {
        guard let idx = members.firstIndex(where: { $0.id == id }) else { return }
        members[idx].name = name
        members[idx].relationship = relationship
        members[idx].ageSummary = ageSummary
        members[idx].accent = accent
        persist()
    }

    func deleteMember(id: String) {
        guard members.count > 1 else { return }
        members.removeAll { $0.id == id }
        entries.removeAll { $0.memberID == id }
        routines.removeAll { $0.memberID == id }
        checkins.removeAll { $0.memberID == id }
        if selectedMemberID == id {
            selectedMemberID = members.first?.id ?? ""
        }
        persist()
    }

    private func purgeLegacyScaffoldIfNeeded() {
        let fakeIDs: Set<String> = ["mia", "zak", "nana"]
        let hadFakeMembers = members.contains { fakeIDs.contains($0.id.lowercased()) }
        if hadFakeMembers {
            members.removeAll { fakeIDs.contains($0.id.lowercased()) }
            entries.removeAll { fakeIDs.contains($0.memberID.lowercased()) }
            routines.removeAll { fakeIDs.contains($0.memberID.lowercased()) }
            checkins.removeAll { fakeIDs.contains($0.memberID.lowercased()) }
            if members.isEmpty {
                hasCompletedOnboarding = false
                selectedMemberID = ""
            }
            persist()
        }
    }

    private struct StorageContainer: Codable {
        var hasCompletedOnboarding: Bool?
        var members: [FamilyMember]
        var entries: [HealthLogEntry]
        var routines: [RoutineItem]
        var workouts: [WorkoutRecommendation]
        var checkins: [DailyCheckin]
        var waterByDay: [String: [String: WaterLogState]]
    }

    private var storageFileURL: URL {
        FileManager.default.urls(for: .documentDirectory, in: .userDomainMask)[0]
            .appendingPathComponent("beyond_health_data.json")
    }

    func persist() {
        guard !inMemoryOnly else { return }
        let container = StorageContainer(
            hasCompletedOnboarding: hasCompletedOnboarding,
            members: members,
            entries: entries,
            routines: routines,
            workouts: workouts,
            checkins: checkins,
            waterByDay: waterByDay
        )
        do {
            let data = try JSONEncoder().encode(container)
            try data.write(to: storageFileURL, options: .atomic)
        } catch {
            print("Failed to persist Beyond Health data: \(error)")
        }
    }

    private func loadFromStorage() {
        let url = storageFileURL
        guard FileManager.default.fileExists(atPath: url.path) else {
            hasCompletedOnboarding = false
            members = []
            entries = []
            routines = []
            workouts = HealthWorkoutCatalog.defaults
            return
        }
        do {
            let data = try Data(contentsOf: url)
            let container = try JSONDecoder().decode(StorageContainer.self, from: data)
            members = container.members
            entries = container.entries
            routines = container.routines
            workouts = container.workouts
            checkins = container.checkins
            waterByDay = container.waterByDay
            hasCompletedOnboarding = container.hasCompletedOnboarding ?? !members.isEmpty
        } catch {
            hasCompletedOnboarding = false
            members = []
            entries = []
            routines = []
            workouts = HealthWorkoutCatalog.defaults
        }
    }

    func exportJSON() -> String {
        let container = StorageContainer(
            hasCompletedOnboarding: hasCompletedOnboarding,
            members: members,
            entries: entries,
            routines: routines,
            workouts: workouts,
            checkins: checkins,
            waterByDay: waterByDay
        )
        guard let data = try? JSONEncoder().encode(container),
              let string = String(data: data, encoding: .utf8) else {
            return "{}"
        }
        return string
    }

    func deleteAllHealthData() {
        members = []
        entries = []
        routines = []
        checkins = []
        waterByDay = [:]
        workouts = HealthWorkoutCatalog.defaults
        hasCompletedOnboarding = false
        selectedMemberID = ""
        if !inMemoryOnly {
            try? FileManager.default.removeItem(at: storageFileURL)
        }
    }
}

enum HealthWorkoutCatalog {
    static let defaults: [WorkoutRecommendation] = [
        WorkoutRecommendation(id: "reset-mobility", memberID: "any", title: "Low-impact reset", durationMinutes: 18, intensity: "Gentle", reason: "Light movement for recovery and joint mobility.", moves: ["Cat-cow", "Wall pushups", "Hip circles", "Easy walk"]),
        WorkoutRecommendation(id: "steady-core", memberID: "any", title: "Steady Core & Spine", durationMinutes: 22, intensity: "Moderate", reason: "Core stability and posture alignment.", moves: ["Dead bug", "Bird-dog", "Side plank", "Glute bridge"]),
        WorkoutRecommendation(id: "chair-mobility", memberID: "any", title: "Seated Circulation & Stretch", durationMinutes: 12, intensity: "Easy", reason: "Joint-friendly movement and neck/shoulder decompression.", moves: ["Seated march", "Ankle circles", "Shoulder rolls"])
    ]
}
