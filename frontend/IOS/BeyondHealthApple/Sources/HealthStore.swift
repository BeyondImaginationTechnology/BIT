import Foundation

@MainActor
final class HealthStore: ObservableObject {
    @Published private(set) var members: [FamilyMember] = []
    @Published private(set) var entries: [HealthLogEntry] = []
    @Published private(set) var routines: [RoutineItem] = []
    @Published private(set) var workouts: [WorkoutRecommendation] = []
    @Published private(set) var checkins: [DailyCheckin] = []
    @Published var waterByDay: [String: [String: WaterLogState]] = [:] // key: YYYY-MM-DD -> [memberID: WaterLogState]
    
    @Published var selectedMemberID: String = ""
    @Published var selectedDate: Date = Calendar.current.startOfDay(for: .now)

    private let storageKey = "beyond_health_mobile_storage_v1"

    init() {
        loadFromStorage()
        if members.isEmpty {
            members = FamilyMember.seed
        }
        if selectedMemberID.isEmpty || !members.contains(where: { $0.id == selectedMemberID }) {
            selectedMemberID = members.first?.id ?? "mia"
        }
        if workouts.isEmpty {
            workouts = HealthSeed.workouts
        }
        if routines.isEmpty {
            routines = HealthSeed.routines
        }
    }

    var selectedMember: FamilyMember {
        members.first { $0.id == selectedMemberID } ?? members.first ?? FamilyMember(id: "mia", name: "Mia", relationship: "You", ageSummary: "Adult", accent: .teal)
    }

    var selectedDayEntries: [HealthLogEntry] {
        entries(on: selectedDate, memberID: selectedMemberID)
    }

    var selectedDayRoutineItems: [RoutineItem] {
        routines.filter { $0.memberID == selectedMemberID }
    }

    var recommendedWorkout: WorkoutRecommendation? {
        // Dynamic recommendation based on member and recent checkin energy/sleep
        let memberWorkouts = workouts.filter { $0.memberID == selectedMemberID }
        if let latestCheckin = checkin(on: selectedDate, memberID: selectedMemberID) {
            if latestCheckin.energy <= 2 || latestCheckin.sleepRating <= 2 {
                return memberWorkouts.first { $0.intensity.localizedCaseInsensitiveContains("Gentle") || $0.intensity.localizedCaseInsensitiveContains("Easy") } ?? workouts.first
            }
        }
        return memberWorkouts.first ?? workouts.first
    }

    var completionRatio: Double {
        guard !selectedDayRoutineItems.isEmpty else { return 0 }
        let completeCount = selectedDayRoutineItems.filter(\.isComplete).count
        return Double(completeCount) / Double(selectedDayRoutineItems.count)
    }

    var allMedsTakenToday: Bool {
        let medRoutines = selectedDayRoutineItems.filter { $0.category == .medication }
        guard !medRoutines.isEmpty else {
            // Check if there is at least one medication log entry today
            return selectedDayEntries.contains { $0.category == .medication }
        }
        return medRoutines.allSatisfy(\.isComplete)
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

        // Also record an entry for hydration if adding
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

    // Daily Check-in (Mood, Energy, Stress, Sleep)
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

        // Also record an entry in the body category
        addEntry(
            category: .body,
            title: "Daily Check-in: \(mood)",
            detail: "Energy \(energy)/5 · Stress \(stress)/5 · Sleep \(sleepRating)/5",
            metrics: ["energy": Double(energy), "stress": Double(stress), "sleep": Double(sleepRating)],
            date: date
        )
        persist()
    }

    // Routine management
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

    // Quick Bedtime action: assumes falling asleep in 25 minutes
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

    // Haircut and hair health tracker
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

    // Teeth brushing
    func logBrushingTeeth(isNight: Bool) {
        let title = isNight ? "Brushed Teeth (Night)" : "Brushed Teeth (Morning)"
        addEntry(
            category: .hygiene,
            title: title,
            detail: "2-minute clean completed for dental health.",
            date: .now
        )
        // Auto-mark tooth brush routine if present
        if let idx = routines.firstIndex(where: { $0.memberID == selectedMemberID && $0.title.localizedCaseInsensitiveContains("brush") }) {
            routines[idx].isComplete = true
            persist()
        }
    }

    // Weight tracker: start of day vs end of day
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

    // Height tracker (e.g. from AR)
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

    // Smoke questionnaire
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

    // Member management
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

    // Persistence with JSON in Documents Directory
    private struct StorageContainer: Codable {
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
        let container = StorageContainer(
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
            // Seed default entries on fresh install
            entries = HealthSeed.entries
            routines = HealthSeed.routines
            workouts = HealthSeed.workouts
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
        } catch {
            print("Failed to load Beyond Health data: \(error)")
            entries = HealthSeed.entries
            routines = HealthSeed.routines
            workouts = HealthSeed.workouts
        }
    }

    // Export JSON string for data portability
    func exportJSON() -> String {
        let container = StorageContainer(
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
}

enum HealthSeed {
    static let now = Date.now

    static let entries: [HealthLogEntry] = [
        HealthLogEntry(memberID: "mia", date: now.addingTimeInterval(-900), category: .food, title: "Breakfast bowl", detail: "Greek yogurt, berries, chia, black coffee.", attachmentLabel: "Food photo"),
        HealthLogEntry(memberID: "mia", date: now.addingTimeInterval(-3600), category: .sleep, title: "Woke at 6:42 AM", detail: "Dream journal: ocean house, calm but vivid."),
        HealthLogEntry(memberID: "mia", date: now.addingTimeInterval(-7200), category: .medication, title: "Morning supplements", detail: "Vitamin D, magnesium, probiotic."),
        HealthLogEntry(memberID: "zak", date: now.addingTimeInterval(-1800), category: .body, title: "Low energy note", detail: "Said stomach felt tight after lunch."),
        HealthLogEntry(memberID: "nana", date: now.addingTimeInterval(-5400), category: .medication, title: "Blood pressure pill", detail: "Taken with breakfast.")
    ]

    static let routines: [RoutineItem] = [
        RoutineItem(id: "mia-water", memberID: "mia", title: "Water bottle refill", category: .body, dueTime: "10:00 AM", isComplete: true),
        RoutineItem(id: "mia-brush-am", memberID: "mia", title: "Brush teeth (AM)", category: .hygiene, dueTime: "8:00 AM", isComplete: true),
        RoutineItem(id: "mia-brush-pm", memberID: "mia", title: "Brush teeth (PM)", category: .hygiene, dueTime: "9:30 PM", isComplete: false),
        RoutineItem(id: "mia-walk", memberID: "mia", title: "20 minute walk", category: .workout, dueTime: "1:00 PM", isComplete: false),
        RoutineItem(id: "mia-skincare", memberID: "mia", title: "Evening skin care & hair check", category: .hygiene, dueTime: "10:00 PM", isComplete: false),
        RoutineItem(id: "zak-vitamins", memberID: "zak", title: "Kids vitamin", category: .medication, dueTime: "8:00 AM", isComplete: true),
        RoutineItem(id: "zak-brush", memberID: "zak", title: "Brush teeth", category: .hygiene, dueTime: "8:30 PM", isComplete: false),
        RoutineItem(id: "nana-meds", memberID: "nana", title: "Blood pressure medication", category: .medication, dueTime: "7:00 PM", isComplete: false)
    ]

    static let workouts: [WorkoutRecommendation] = [
        WorkoutRecommendation(id: "mia-mobility", memberID: "mia", title: "Low-impact reset", durationMinutes: 18, intensity: "Gentle", reason: "Light movement after a short sleep night.", moves: ["Cat-cow", "Wall pushups", "Hip circles", "Easy walk"]),
        WorkoutRecommendation(id: "mia-core", memberID: "mia", title: "Steady Core & Spine", durationMinutes: 22, intensity: "Moderate", reason: "Core stability and posture alignment.", moves: ["Dead bug", "Bird-dog", "Side plank", "Glute bridge"]),
        WorkoutRecommendation(id: "zak-play", memberID: "zak", title: "Playground cardio", durationMinutes: 20, intensity: "Play", reason: "Energy outlet with simple bodyweight movement.", moves: ["Jumping jacks", "Bear crawl", "Balance walk"]),
        WorkoutRecommendation(id: "nana-chair", memberID: "nana", title: "Chair mobility", durationMinutes: 12, intensity: "Easy", reason: "Joint-friendly movement and circulation.", moves: ["Seated march", "Ankle circles", "Shoulder rolls"])
    ]
}
