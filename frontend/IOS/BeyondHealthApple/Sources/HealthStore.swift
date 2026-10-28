import Foundation
import UserNotifications

@MainActor
final class HealthStore: ObservableObject {
    @Published private(set) var hasCompletedOnboarding: Bool = false
    @Published private(set) var members: [FamilyMember] = []
    @Published private(set) var entries: [HealthLogEntry] = []

    // New Prompts timeline tracking
    @Published var dailyPrompts: [PromptTask] = []

    @Published private(set) var routines: [RoutineItem] = []
    @Published private(set) var workouts: [WorkoutRecommendation] = []
    @Published private(set) var checkins: [DailyCheckin] = []
    @Published var waterByDay: [String: [String: WaterLogState]] = [:] // key: YYYY-MM-DD -> [memberID: WaterLogState]

    @Published var selectedMemberID: String = ""
    @Published var selectedDate: Date = Calendar.current.startOfDay(for: .now)

    private let inMemoryOnly: Bool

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

        generateDailyPromptsIfNeeded()
    }

    var selectedMember: FamilyMember {
        members.first { $0.id == selectedMemberID }
            ?? members.first
            ?? FamilyMember(id: "self", name: "Greg", relationship: "Primary", ageSummary: "Adult", accent: .teal)
    }

    var selectedDayEntries: [HealthLogEntry] {
        entries(on: selectedDate, memberID: selectedMemberID)
    }

    var recommendedWorkout: WorkoutRecommendation? {
        workouts.first ?? WorkoutRecommendation(id: "reset-mobility", memberID: "any", title: "Low-impact Reset", durationMinutes: 18, intensity: "Gentle", reason: "Light movement for recovery and joint mobility.", moves: ["Cat-cow", "Wall pushups", "Hip circles", "Easy walk"])
    }

    // MARK: - Prompt & Timeline Logic

    func generateDailyPromptsIfNeeded() {
        let calendar = Calendar.current
        let todayStart = calendar.startOfDay(for: Date.now)

        // Always regenerate prompts if dailyPrompts is empty or from a different day
        let hasTodayPrompts = !dailyPrompts.isEmpty && dailyPrompts.contains { calendar.isDate($0.scheduledTime, inSameDayAs: todayStart) }

        if !hasTodayPrompts {
            var newTasks: [PromptTask] = []

            // Greg's Fixed Daily Routine Anchor Map (HH:MM -> Title, Subtitle, TaskType)
            let fixedSchedule: [String: (title: String, subtitle: String, type: TaskType)] = [
                "06:00": ("Wake Up & Drink 8 oz Water", "Log wake time or snooze", .wake),
                "06:15": ("Washroom Routine & Out the Door", "Morning hygiene & prepare for bus", .hygiene),
                "06:20": ("Catch #40 VIU Bus (19 Nicol St)", "Transit to Gym & VIU", .custom),
                "06:45": ("Gym Workout Session", "Active strength & cardio movement", .custom),
                "07:30": ("Gym Shower & Refresh", "Post-workout shower", .shower),
                "08:00": ("Breakfast & Hydration Check", "Nutritious meal & 8 oz water", .water),
                "09:00": ("Morning Smoke Break", "Track herb (grams) & unwind", .herb),
                "09:30": ("VIU Coding Session #1", "Deep focus software engineering", .custom),
                "11:30": ("Lunch & Midday Hydration", "Lunch break & 8 oz water", .water),
                "13:00": ("VIU Coding Session #2", "Afternoon development & projects", .custom),
                "16:00": ("Catch Bus Home", "Transit from VIU to 19 Nicol St", .custom),
                "16:30": ("Afternoon Smoke Break", "Track herb (grams) & relax", .herb),
                "17:00": ("Dinner & Hydration", "Evening meal & 8 oz water", .water),
                "18:00": ("TV & Chill", "Beyond TV / relaxation hour", .custom),
                "19:00": ("Evening Shower & Care (7-8 PM)", "Evening shower & night hygiene", .shower),
                "20:00": ("Evening Coding & Creative", "Night development & focus", .custom),
                "21:00": ("Night Smoke Break", "Track herb (grams) before sleep", .herb),
                "23:30": ("Night Wind Down", "Prepare for sleep", .custom)
            ]

            var currentTime = calendar.date(bySettingHour: 6, minute: 0, second: 0, of: todayStart)!
            let endTime = calendar.date(bySettingHour: 23, minute: 45, second: 0, of: todayStart)!

            while currentTime <= endTime {
                let hour = calendar.component(.hour, from: currentTime)
                let minute = calendar.component(.minute, from: currentTime)
                let timeKey = String(format: "%02d:%02d", hour, minute)

                if let fixed = fixedSchedule[timeKey] {
                    newTasks.append(PromptTask(id: UUID(), scheduledTime: currentTime, title: fixed.title, subtitle: fixed.subtitle, type: fixed.type, state: .pending))
                } else {
                    newTasks.append(PromptTask(id: UUID(), scheduledTime: currentTime, title: "Drink 8 oz Water", subtitle: "15-minute hydration check-in", type: .water, state: .pending))
                }

                currentTime = calendar.date(byAdding: .minute, value: 15, to: currentTime)!
            }

            // Midnight Bedtime Prompt (12:00 AM)
            if let midnight = calendar.date(byAdding: .day, value: 1, to: todayStart) {
                newTasks.append(PromptTask(id: UUID(), scheduledTime: midnight, title: "Lights Out & Bedtime", subtitle: "Midnight sleep & final 8 oz water", type: .sleep, state: .pending))
            }

            dailyPrompts = newTasks
            schedule15MinWaterNotifications()
        }

        updatePromptStates()
    }

    func schedule15MinWaterNotifications() {
        let center = UNUserNotificationCenter.current()
        center.requestAuthorization(options: [.alert, .sound, .badge]) { granted, _ in
            if granted {
                center.removeAllPendingNotificationRequests()
                let content = UNMutableNotificationContent()
                content.title = "Hydration Alert 💧"
                content.body = "Time to drink 8 oz of water!"
                content.sound = .default

                let trigger = UNTimeIntervalNotificationTrigger(timeInterval: 900, repeats: true)
                let request = UNNotificationRequest(identifier: "15min_water_notification", content: content, trigger: trigger)
                center.add(request)
            }
        }
    }

    func updatePromptStates() {
        let now = Date.now

        for i in 0..<dailyPrompts.count {
            let task = dailyPrompts[i]

            // Don't change completed or snoozed
            if task.state == .completed || task.state == .snoozed { continue }

            // If the task time is in the past by more than 15 mins, it's missed
            let timeDiff = now.timeIntervalSince(task.scheduledTime)

            if timeDiff > 15 * 60 {
                dailyPrompts[i].state = .missed
            }
            // If we are within 15 minutes of the task, it's current
            else if timeDiff >= 0 && timeDiff <= 15 * 60 {
                dailyPrompts[i].state = .current
            }
            // If before 6am and it's the 6am wake task
            else if task.type == .wake && timeDiff < 0 {
                dailyPrompts[i].state = .current
            }
            else {
                dailyPrompts[i].state = .pending
            }
        }

        persist()
    }

    func completePrompt(id: UUID, value: Double? = nil, text: String? = nil) {
        if let idx = dailyPrompts.firstIndex(where: { $0.id == id }) {
            dailyPrompts[idx].state = .completed
            dailyPrompts[idx].loggedValue = value
            dailyPrompts[idx].loggedText = text

            let task = dailyPrompts[idx]

            // Log entry
            var cat: HealthCategory = .body
            if task.type == .hygiene || task.type == .shower { cat = .hygiene }
            if task.type == .herb { cat = .smoke }
            if task.type == .water { cat = .body }

            var detail = text ?? "Completed scheduled prompt"
            if let val = value {
                detail += " (Value: \(val))"
            }

            addEntry(category: cat, title: task.title, detail: detail, date: .now)
            updatePromptStates()
        }
    }

    func snoozePrompt(id: UUID) {
        if let idx = dailyPrompts.firstIndex(where: { $0.id == id }) {
            dailyPrompts[idx].state = .snoozed
            // Create a new task 15 mins from now
            let newTask = PromptTask(
                id: UUID(),
                scheduledTime: Date.now.addingTimeInterval(15 * 60),
                title: dailyPrompts[idx].title + " (Snoozed)",
                subtitle: dailyPrompts[idx].subtitle,
                type: dailyPrompts[idx].type,
                state: .pending
            )
            dailyPrompts.append(newTask)
            dailyPrompts.sort { $0.scheduledTime < $1.scheduledTime }
            updatePromptStates()
        }
    }

    // MARK: - Legacy / Standard Methods

    func completeOnboarding(
        primaryName: String,
        ageSummary: String,
        accent: HealthAccent
    ) {
        let cleanName = primaryName.trimmingCharacters(in: .whitespacesAndNewlines)
        let finalName = cleanName.isEmpty ? "Greg" : cleanName
        let cleanAge = ageSummary.trimmingCharacters(in: .whitespacesAndNewlines)
        let primaryID = "self"

        let primary = FamilyMember(
            id: primaryID,
            name: finalName,
            relationship: "You",
            ageSummary: cleanAge.isEmpty ? "Adult" : cleanAge,
            accent: accent
        )

        members = [primary]
        selectedMemberID = primary.id
        hasCompletedOnboarding = true
        generateDailyPromptsIfNeeded()
        persist()
    }

    func dayKey(for date: Date) -> String {
        let f = DateFormatter()
        f.dateFormat = "yyyy-MM-dd"
        return f.string(from: date)
    }

    func entries(on date: Date, memberID: String) -> [HealthLogEntry] {
        entries
            .filter { $0.memberID == memberID && Calendar.current.isDate($0.date, inSameDayAs: date) }
            .sorted { $0.date > $1.date }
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
        var dailyPrompts: [PromptTask]?
    }

    private var storageFileURL: URL {
        FileManager.default.urls(for: .documentDirectory, in: .userDomainMask)[0]
            .appendingPathComponent("beyond_health_v2.json")
    }

    func persist() {
        guard !inMemoryOnly else { return }
        let container = StorageContainer(
            hasCompletedOnboarding: hasCompletedOnboarding,
            members: members,
            entries: entries,
            dailyPrompts: dailyPrompts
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
            dailyPrompts = []
            return
        }
        do {
            let data = try Data(contentsOf: url)
            let container = try JSONDecoder().decode(StorageContainer.self, from: data)
            members = container.members
            entries = container.entries
            dailyPrompts = container.dailyPrompts ?? []
            hasCompletedOnboarding = container.hasCompletedOnboarding ?? !members.isEmpty
        } catch {
            hasCompletedOnboarding = false
            members = []
            entries = []
            dailyPrompts = []
        }
    }

    func exportJSON() -> String {
        let container = StorageContainer(
            hasCompletedOnboarding: hasCompletedOnboarding,
            members: members,
            entries: entries,
            dailyPrompts: dailyPrompts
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
        dailyPrompts = []
        workouts = HealthWorkoutCatalog.defaults
        hasCompletedOnboarding = false
        selectedMemberID = ""
        if !inMemoryOnly {
            try? FileManager.default.removeItem(at: storageFileURL)
        }
    }
}

enum HealthWorkoutCatalog {
    static let defaults: [WorkoutRecommendation] = []
}
