import Foundation
import UIKit
@preconcurrency import UserNotifications

@MainActor
final class HealthStore: ObservableObject {
    @Published private(set) var hasCompletedOnboarding: Bool = false
    @Published private(set) var members: [FamilyMember] = []
    @Published private(set) var entries: [HealthLogEntry] = []

    // New Prompts timeline tracking
    @Published var dailyPrompts: [PromptTask] = []
    @Published var bitBalance: Double = 0.0

    @Published private(set) var routines: [RoutineItem] = []
    @Published private(set) var workouts: [WorkoutRecommendation] = []
    @Published private(set) var checkins: [DailyCheckin] = []
    @Published var waterByDay: [String: [String: WaterLogState]] = [:] // key: YYYY-MM-DD -> [memberID: WaterLogState]
    @Published var dentalRecords: [DentalRecord] = []
    @Published var visionPrescriptions: [VisionPrescription] = []
    @Published var clinicalAppointments: [ClinicalAppointment] = []
    @Published var practitionerQuestions: [DoctorQuestion] = []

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

    // MARK: - Prompt & Schedule Logic

    func generateDailyPromptsIfNeeded(forceRegenerate: Bool = false) {
        let calendar = Calendar.current
        let todayStart = calendar.startOfDay(for: Date.now)

        // Detect if user has prompts for today
        let hasTodayPrompts = !dailyPrompts.isEmpty && dailyPrompts.contains { calendar.isDate($0.scheduledTime, inSameDayAs: todayStart) }

        // Detect if user currently has the legacy repetitive 15-min water spam (> 8 water tasks)
        let hasLegacyWaterSpam = dailyPrompts.filter { $0.title == "Drink 8 oz Water" }.count >= 8

        if !hasTodayPrompts || hasLegacyWaterSpam || forceRegenerate {
            var newTasks: [PromptTask] = []

            // Greg's Full Master Daily Schedule (32 milestones covering the complete day)
            let masterSchedule: [(time: String, title: String, subtitle: String, type: TaskType)] = [
                ("05:45", "Wake Up, Prayer & Daily Breath Verse", "Morning alarm: prayer time, Daily Breath verse of the day & 8 oz water (+0.01 BIT$)", .wake),
                ("06:05", "Morning Hydration & Sunlight", "Drink 8-16 oz from 32 oz Gatorade bottle & get morning sunlight", .water),
                ("06:15", "Washroom & Morning Hygiene", "Brushing teeth (ML Kit), cold face splash & prep bag", .hygiene),
                ("06:20", "Catch #40 VIU Bus (19 Nicol St)", "Transit to Gym & VIU campus", .transit),
                ("06:45", "Morning Gym Workout", "Active strength & cardio workout at gym", .workout),
                ("07:30", "Gym Shower & Refresh", "Post-workout shower & clean change", .shower),
                ("08:00", "Breakfast & Morning Fuel", "Nutritious meal, coffee & 32 oz bottle refill", .meal),
                ("08:30", "Daily Planning & Morning Stretch", "Review goals, roadmap & light mobility", .focus),
                ("09:00", "Morning Smoke Break", "Track herb (grams) & mental centering", .herb),
                ("09:30", "VIU Deep Focus Coding #1", "Core software architecture & engineering", .focus),
                ("10:30", "Mid-Morning Posture & Water", "Stand up, stretch & drink from 32 oz bottle (+0.01 BIT$)", .water),
                ("11:30", "Lunch & Midday Fuel", "Wholesome lunch & digestive walk", .meal),
                ("12:15", "Midday Breathwork & Campus Walk", "10-minute fresh air & 4-4-4-4 box breathing", .custom),
                ("12:45", "Review & Afternoon Prep", "Check messages, PRs & plan coding sprint", .focus),
                ("13:00", "VIU Deep Focus Coding #2", "Afternoon software development & BIT features", .focus),
                ("14:15", "Afternoon Hydration Boost", "Drink from 32 oz Gatorade bottle (+0.01 BIT$)", .water),
                ("15:00", "Code Review & Focus Sprint", "Final coding session & test validation", .focus),
                ("15:45", "Pack Up & Head to VIU Bus Loop", "Wrap up code, pack bag & walk to VIU Transit Exchange for the 4:00 bus", .focus),
                ("16:00", "Catch #40 Bus Home (VIU → Nicol St)", "Board #40 bus at VIU Exchange; arrives ~4:20-4:25 to make it home for 4:30", .transit),
                ("16:30", "Arrive Home & Decompress", "Back at 19 Nicol St. Hydrate with 32 oz Gatorade bottle & prep for dinner at 5", .herb),
                ("17:00", "Dinner at 5 & Evening Fuel", "Evening dinner meal & nutrition at 5:00 PM", .meal),
                ("17:45", "Post-Dinner Walk & Digestion", "Fresh air evening stroll & relaxation", .custom),
                ("18:15", "Beyond TV & Chill", "Beyond TV entertainment, media & downtime", .custom),
                ("19:00", "Evening Shower & Hygiene", "Warm shower, skincare & hygiene refresh", .shower),
                ("19:45", "Evening Hydration Check", "Herbal tea or cool water from 32 oz bottle (+0.01 BIT$)", .water),
                ("20:00", "Evening Creative Coding", "Night innovation & BIT creative projects", .focus),
                ("21:00", "Night Smoke Break", "Track herb (grams) before sleep wind down", .herb),
                ("21:30", "Box Breathing & Calm Reset", "4-4-4-4 calming rhythm for autonomic relaxation", .custom),
                ("22:15", "Reading & Screen Dimming", "Dim room lights, read & relax the mind", .custom),
                ("23:00", "Night Routine & Dental Care", "Night teeth brushing, floss & wash up", .hygiene),
                ("23:30", "Night Wind Down & Bedtime Prep", "Quiet wind down & final sips from 32 oz bottle", .custom),
                ("23:59", "Lights Out & Bedtime", "Sleep onset, dark & cool bedroom rest", .sleep)
            ]

            for item in masterSchedule {
                let parts = item.time.split(separator: ":").compactMap { Int($0) }
                if parts.count == 2,
                   let taskDate = calendar.date(bySettingHour: parts[0], minute: parts[1], second: 0, of: todayStart) {
                    newTasks.append(PromptTask(
                        id: UUID(),
                        scheduledTime: taskDate,
                        title: item.title,
                        subtitle: item.subtitle,
                        type: item.type,
                        state: .pending
                    ))
                }
            }

            dailyPrompts = newTasks
            scheduleTaskNotifications()
            syncCalendarIfEnabled()
        }

        updatePromptStates()
    }

    func syncCalendarIfEnabled() {
        Task { @MainActor in
            if CalendarSyncManager.shared.autoSyncEnabled && CalendarSyncManager.shared.isAccessGranted {
                _ = await CalendarSyncManager.shared.requestAccessAndSync(tasks: self.dailyPrompts)
            }
        }
    }

    func scheduleTaskNotifications() {
        Task { @MainActor in
            let center = UNUserNotificationCenter.current()
            let granted = (try? await center.requestAuthorization(options: [.alert, .sound, .badge])) ?? false
            guard granted else { return }
            center.removeAllPendingNotificationRequests()

            let now = Date.now
            for task in self.dailyPrompts where task.scheduledTime > now && task.state == .pending {
                let content = UNMutableNotificationContent()
                content.title = task.title
                content.body = task.subtitle
                content.sound = UNNotificationSound.default
                content.userInfo = ["taskId": task.id.uuidString, "taskType": task.type.rawValue]

                let triggerDate = Calendar.current.dateComponents([.year, .month, .day, .hour, .minute], from: task.scheduledTime)
                let trigger = UNCalendarNotificationTrigger(dateMatching: triggerDate, repeats: false)
                let request = UNNotificationRequest(identifier: "task_\(task.id.uuidString)", content: content, trigger: trigger)
                try? await center.add(request)
            }
        }
    }

    func updatePromptStates() {
        let now = Date.now
        let calendar = Calendar.current

        // Sort chronologically
        dailyPrompts.sort { $0.scheduledTime < $1.scheduledTime }

        for i in 0..<dailyPrompts.count {
            let task = dailyPrompts[i]

            // Preserve completed or snoozed states
            if task.state == .completed || task.state == .snoozed { continue }

            let timeDiff = now.timeIntervalSince(task.scheduledTime)

            // Calculate the active window until the next milestone starts
            let nextTaskTime = (i + 1 < dailyPrompts.count) ? dailyPrompts[i + 1].scheduledTime : task.scheduledTime.addingTimeInterval(3600)

            // If past the next task start time with a 15-minute grace window, mark missed
            if now > nextTaskTime.addingTimeInterval(15 * 60) {
                dailyPrompts[i].state = .missed
            }
            // If currently within the task's active duration or within 15 mins before start, mark current
            else if (timeDiff >= 0 && now <= nextTaskTime) || (timeDiff < 0 && abs(timeDiff) <= 15 * 60) {
                dailyPrompts[i].state = .current
            }
            // Early morning exception for wake task before 6:00 AM
            else if task.type == .wake && timeDiff < 0 && calendar.component(.hour, from: now) < 6 {
                dailyPrompts[i].state = .current
            }
            else if timeDiff < 0 {
                dailyPrompts[i].state = .pending
            }
            else {
                dailyPrompts[i].state = .missed
            }
        }

        StepTrackerManager.shared.checkMilestoneRewards(healthStore: self)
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
            if task.type == .water {
                cat = .body
                // Reward 0.01 BIT$ per water task completion!
                bitBalance += 0.01
            }
            if task.type == .meal { cat = .food }
            if task.type == .workout { cat = .workout }
            if task.type == .sleep || task.type == .wake { cat = .sleep }

            var detail = text ?? "Completed scheduled prompt"
            if let val = value {
                detail += " (Value: \(val))"
            }
            if task.type == .water {
                detail += " · +0.01 BIT$ earned"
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

    // MARK: - Dental & Teeth Health Photo Tracking

    var dentalPhotosDirectory: URL {
        let dir = FileManager.default.urls(for: .documentDirectory, in: .userDomainMask)[0]
            .appendingPathComponent("dental_photos", isDirectory: true)
        if !FileManager.default.fileExists(atPath: dir.path) {
            try? FileManager.default.createDirectory(at: dir, withIntermediateDirectories: true)
        }
        return dir
    }

    @discardableResult
    func saveDentalRecord(_ record: DentalRecord, image: UIImage? = nil) -> DentalRecord {
        var updated = record
        if let img = image {
            let fileName = "teeth_\(record.id.uuidString).jpg"
            let fileURL = dentalPhotosDirectory.appendingPathComponent(fileName)
            if let data = img.jpegData(compressionQuality: 0.88) {
                try? data.write(to: fileURL, options: .atomic)
                updated.imageFileName = fileName
            }
        }

        dentalRecords.insert(updated, at: 0)

        // Log to Care/Hygiene category timeline
        let note = "Dental Session: \(updated.sessionType.rawValue) · Angle: \(updated.angle.rawValue) · Flossed: \(updated.flossed ? "Yes" : "No") · Gum Score: \(updated.gumHealthScore)/5 · Notes: \(updated.notesForDentist.isEmpty ? "Routine" : updated.notesForDentist)"
        addEntry(category: .hygiene, title: "Teeth Tracking (\(updated.sessionType.rawValue))", detail: note, date: updated.date)

        persist()
        return updated
    }

    func loadDentalImage(fileName: String) -> UIImage? {
        let fileURL = dentalPhotosDirectory.appendingPathComponent(fileName)
        guard FileManager.default.fileExists(atPath: fileURL.path),
              let data = try? Data(contentsOf: fileURL) else {
            return nil
        }
        return UIImage(data: data)
    }

    func deleteDentalRecord(id: UUID) {
        if let idx = dentalRecords.firstIndex(where: { $0.id == id }) {
            if let fileName = dentalRecords[idx].imageFileName {
                let fileURL = dentalPhotosDirectory.appendingPathComponent(fileName)
                try? FileManager.default.removeItem(at: fileURL)
            }
            dentalRecords.remove(at: idx)
            persist()
        }
    }

    var dentalBrushingStreak: Int {
        let calendar = Calendar.current
        var streak = 0
        var checkDate = calendar.startOfDay(for: Date.now)

        while true {
            let hasRecord = dentalRecords.contains { calendar.isDate($0.date, inSameDayAs: checkDate) }
            if hasRecord {
                streak += 1
                guard let prev = calendar.date(byAdding: .day, value: -1, to: checkDate) else { break }
                checkDate = prev
            } else {
                if streak == 0, let yesterday = calendar.date(byAdding: .day, value: -1, to: checkDate) {
                    let hasYesterday = dentalRecords.contains { calendar.isDate($0.date, inSameDayAs: yesterday) }
                    if hasYesterday {
                        streak += 1
                        checkDate = yesterday
                        continue
                    }
                }
                break
            }
        }
        return streak
    }

    // MARK: - Clinical, Optometry & Dental Care

    var clinicalReadinessScore: Int {
        var score = 0
        if !members.isEmpty { score += 15 }
        if StepTrackerManager.shared.todaySteps > 1000 { score += 20 }
        if !dentalRecords.isEmpty { score += 15 }
        let waterCount = dailyPrompts.filter { $0.type == .water && $0.state == .completed }.count
        if waterCount > 0 { score += 15 }
        if !visionPrescriptions.isEmpty { score += 15 }
        if !practitionerQuestions.isEmpty { score += 10 }
        if CalendarSyncManager.shared.isAccessGranted { score += 10 }
        return min(score, 100)
    }

    func saveVisionPrescription(_ prescription: VisionPrescription) {
        if let idx = visionPrescriptions.firstIndex(where: { $0.id == prescription.id }) {
            visionPrescriptions[idx] = prescription
        } else {
            visionPrescriptions.insert(prescription, at: 0)
        }
        persist()
    }

    func deleteVisionPrescription(_ id: UUID) {
        visionPrescriptions.removeAll { $0.id == id }
        persist()
    }

    func saveClinicalAppointment(_ appointment: ClinicalAppointment) {
        if let idx = clinicalAppointments.firstIndex(where: { $0.id == appointment.id }) {
            clinicalAppointments[idx] = appointment
        } else {
            clinicalAppointments.insert(appointment, at: 0)
        }
        persist()
    }

    func toggleAppointment(_ id: UUID) {
        if let idx = clinicalAppointments.firstIndex(where: { $0.id == id }) {
            clinicalAppointments[idx].isCompleted.toggle()
            persist()
        }
    }

    func deleteAppointment(_ id: UUID) {
        clinicalAppointments.removeAll { $0.id == id }
        persist()
    }

    func addPractitionerQuestion(text: String, type: PractitionerType) {
        let clean = text.trimmingCharacters(in: .whitespaces)
        guard !clean.isEmpty else { return }
        let q = DoctorQuestion(practitionerType: type, question: clean)
        practitionerQuestions.append(q)
        persist()
    }

    func togglePractitionerQuestion(_ id: UUID) {
        if let idx = practitionerQuestions.firstIndex(where: { $0.id == id }) {
            practitionerQuestions[idx].isDiscussed.toggle()
            persist()
        }
    }

    func deletePractitionerQuestion(_ id: UUID) {
        practitionerQuestions.removeAll { $0.id == id }
        persist()
    }

    private struct StorageContainer: Codable {
        var hasCompletedOnboarding: Bool?
        var members: [FamilyMember]
        var entries: [HealthLogEntry]
        var dailyPrompts: [PromptTask]?
        var bitBalance: Double?
        var dentalRecords: [DentalRecord]?
        var visionPrescriptions: [VisionPrescription]?
        var clinicalAppointments: [ClinicalAppointment]?
        var practitionerQuestions: [DoctorQuestion]?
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
            dailyPrompts: dailyPrompts,
            bitBalance: bitBalance,
            dentalRecords: dentalRecords,
            visionPrescriptions: visionPrescriptions,
            clinicalAppointments: clinicalAppointments,
            practitionerQuestions: practitionerQuestions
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
            bitBalance = 0.0
            dentalRecords = []
            visionPrescriptions = []
            clinicalAppointments = []
            practitionerQuestions = []
            return
        }
        do {
            let data = try Data(contentsOf: url)
            let container = try JSONDecoder().decode(StorageContainer.self, from: data)
            members = container.members
            entries = container.entries
            dailyPrompts = container.dailyPrompts ?? []
            bitBalance = container.bitBalance ?? 0.0
            dentalRecords = container.dentalRecords ?? []
            visionPrescriptions = container.visionPrescriptions ?? []
            clinicalAppointments = container.clinicalAppointments ?? []
            practitionerQuestions = container.practitionerQuestions ?? []
            hasCompletedOnboarding = container.hasCompletedOnboarding ?? !members.isEmpty
        } catch {
            hasCompletedOnboarding = false
            members = []
            entries = []
            dailyPrompts = []
            bitBalance = 0.0
            dentalRecords = []
            visionPrescriptions = []
            clinicalAppointments = []
            practitionerQuestions = []
        }
    }

    func exportJSON() -> String {
        let container = StorageContainer(
            hasCompletedOnboarding: hasCompletedOnboarding,
            members: members,
            entries: entries,
            dailyPrompts: dailyPrompts,
            bitBalance: bitBalance,
            dentalRecords: dentalRecords,
            visionPrescriptions: visionPrescriptions,
            clinicalAppointments: clinicalAppointments,
            practitionerQuestions: practitionerQuestions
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
        bitBalance = 0.0
        dentalRecords = []
        visionPrescriptions = []
        clinicalAppointments = []
        practitionerQuestions = []
        workouts = HealthWorkoutCatalog.defaults
        hasCompletedOnboarding = false
        selectedMemberID = ""
        if !inMemoryOnly {
            try? FileManager.default.removeItem(at: storageFileURL)
            try? FileManager.default.removeItem(at: dentalPhotosDirectory)
        }
    }
}

enum HealthWorkoutCatalog {
    static let defaults: [WorkoutRecommendation] = []
}
