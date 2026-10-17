import Foundation
import SwiftUI
import Combine

@MainActor
final class HealingTrackerStore: ObservableObject {
    @Published var tattoos: [TrackedTattoo] = []
    @Published var activeTattooId: UUID?
    @Published var entries: [HealingJournalEntry] = []
    @Published var todayCompletedTasks: Set<String> = []

    private let tattoosKey = "beyond_tattoo_tracked_tattoos_v1"
    private let entriesKey = "beyond_tattoo_journal_entries_v1"
    private let tasksKeyPrefix = "beyond_tattoo_daily_tasks_"

    init() {
        loadData()
        loadTodayTasks()
    }

    var activeTattoo: TrackedTattoo? {
        if let id = activeTattooId {
            return tattoos.first(where: { $0.id == id }) ?? tattoos.first
        }
        return tattoos.first
    }

    var activeEntries: [HealingJournalEntry] {
        guard let activeTattoo else { return [] }
        return entries
            .filter { $0.tattooId == activeTattoo.id }
            .sorted { $0.dayNumber > $1.dayNumber }
    }

    var day0Entry: HealingJournalEntry? {
        guard let activeTattoo else { return nil }
        return entries.first(where: { $0.tattooId == activeTattoo.id && $0.dayNumber == 0 })
    }

    var latestEntry: HealingJournalEntry? {
        activeEntries.first
    }

    var dailyCareItems: [DailyCareItem] {
        [
            DailyCareItem(
                id: "wash_morning",
                title: "Morning Gentle Wash",
                subtitle: "Lukewarm water + unscented antibacterial soap. Pat dry with clean paper towel.",
                iconName: "shower.fill",
                rewardBits: 5
            ),
            DailyCareItem(
                id: "moisturize_thin",
                title: "Light Hydration Layer",
                subtitle: "Apply rice-grain size of unscented lotion (Aveeno/Lubriderm). Rub until sheer.",
                iconName: "drop.fill",
                rewardBits: 5
            ),
            DailyCareItem(
                id: "avoid_soaking",
                title: "Water Protection Verified",
                subtitle: "No baths, hot tubs, pools, or open water. Short showers only.",
                iconName: "shield.lefthalf.filled",
                rewardBits: 5
            ),
            DailyCareItem(
                id: "evening_check",
                title: "Evening Air Dry & Check",
                subtitle: "Inspect for normal flaking. Wear loose, breathable cotton to sleep.",
                iconName: "moon.stars.fill",
                rewardBits: 5
            )
        ]
    }

    func toggleDailyTask(_ taskId: String) {
        let generator = UIImpactFeedbackGenerator(style: .medium)
        generator.impactOccurred()

        if todayCompletedTasks.contains(taskId) {
            todayCompletedTasks.remove(taskId)
        } else {
            todayCompletedTasks.insert(taskId)
        }
        saveTodayTasks()
    }

    func addTattoo(
        name: String,
        artistName: String,
        studioName: String,
        placement: String,
        inkedDate: Date,
        wrapType: TattooWrapType,
        notes: String
    ) {
        let newTattoo = TrackedTattoo(
            name: name,
            artistName: artistName,
            studioName: studioName,
            placement: placement,
            inkedDate: inkedDate,
            wrapType: wrapType,
            notes: notes
        )
        tattoos.insert(newTattoo, at: 0)
        activeTattooId = newTattoo.id
        saveData()
    }

    func addJournalEntry(
        dayNumber: Int,
        notes: String,
        symptoms: [HealingSymptom],
        photoImage: UIImage?
    ) {
        guard let activeTattoo else { return }

        var fileName: String? = nil
        if let photoImage, let data = photoImage.jpegData(compressionQuality: 0.85) {
            let name = "healing_\(activeTattoo.id)_\(dayNumber)_\(UUID().uuidString).jpg"
            if let fileURL = getDocumentsDirectory()?.appendingPathComponent(name) {
                try? data.write(to: fileURL)
                fileName = name
            }
        }

        let entry = HealingJournalEntry(
            tattooId: activeTattoo.id,
            dayNumber: dayNumber,
            date: Date(),
            notes: notes,
            symptoms: symptoms,
            photoFileName: fileName,
            tasksCompleted: Array(todayCompletedTasks)
        )

        entries.insert(entry, at: 0)
        saveData()
    }

    func deleteEntry(id: UUID) {
        if let entry = entries.first(where: { $0.id == id }),
           let fileName = entry.photoFileName,
           let url = getDocumentsDirectory()?.appendingPathComponent(fileName) {
            try? FileManager.default.removeItem(at: url)
        }
        entries.removeAll(where: { $0.id == id })
        saveData()
    }

    func getPhoto(for entry: HealingJournalEntry) -> UIImage? {
        guard let fileName = entry.photoFileName,
              let url = getDocumentsDirectory()?.appendingPathComponent(fileName),
              let data = try? Data(contentsOf: url) else {
            return nil
        }
        return UIImage(data: data)
    }

    private func getDocumentsDirectory() -> URL? {
        FileManager.default.urls(for: .documentDirectory, in: .userDomainMask).first
    }

    private func loadData() {
        if let data = UserDefaults.standard.data(forKey: tattoosKey),
           let decoded = try? JSONDecoder().decode([TrackedTattoo].self, from: data),
           !decoded.isEmpty {
            tattoos = decoded
            activeTattooId = decoded.first?.id
        } else {
            // Seed verified initial active tattoo (Day 7 Nio Guardians matching legacy app)
            let sevenDaysAgo = Calendar.current.date(byAdding: .day, value: -7, to: Date()) ?? Date()
            let sampleTattoo = TrackedTattoo(
                name: "Nio Guardians Forearm",
                artistName: "Alex Vance",
                studioName: "StonerInkk Ottawa",
                placement: "Inner Left Forearm",
                inkedDate: sevenDaysAgo,
                wrapType: .secondSkin,
                notes: "Black and grey realism piece with peony accents. Needle Bot placement consultation."
            )
            tattoos = [sampleTattoo]
            activeTattooId = sampleTattoo.id

            // Seed initial journal entries
            let day0Date = sevenDaysAgo
            let day2Date = Calendar.current.date(byAdding: .day, value: 2, to: sevenDaysAgo) ?? Date()
            let day7Date = Date()

            entries = [
                HealingJournalEntry(
                    tattooId: sampleTattoo.id,
                    dayNumber: 7,
                    date: day7Date,
                    notes: "Entering peeling window. Peeling like light sunburn. Applying unscented Aveeno twice daily. Very itchy but not picking!",
                    symptoms: [.flaking, .intenseItch],
                    photoFileName: nil,
                    tasksCompleted: ["wash_morning", "moisturize_thin", "avoid_soaking"]
                ),
                HealingJournalEntry(
                    tattooId: sampleTattoo.id,
                    dayNumber: 2,
                    date: day2Date,
                    notes: "SecondSkin wrap removed under warm shower. Washed gently with antibacterial foam. Lines are razor sharp, mild warmth.",
                    symptoms: [.mildRedness, .plasmaWeeping],
                    photoFileName: nil,
                    tasksCompleted: ["wash_morning", "avoid_soaking"]
                ),
                HealingJournalEntry(
                    tattooId: sampleTattoo.id,
                    dayNumber: 0,
                    date: day0Date,
                    notes: "Fresh wrap applied at studio. 4-hour session completed. Wrap is holding plasma securely.",
                    symptoms: [.normal, .plasmaWeeping],
                    photoFileName: nil,
                    tasksCompleted: ["avoid_soaking"]
                )
            ]
            saveData()
        }

        if let data = UserDefaults.standard.data(forKey: entriesKey),
           let decoded = try? JSONDecoder().decode([HealingJournalEntry].self, from: data) {
            entries = decoded
        }
    }

    private func saveData() {
        if let encodedTattoos = try? JSONEncoder().encode(tattoos) {
            UserDefaults.standard.set(encodedTattoos, forKey: tattoosKey)
        }
        if let encodedEntries = try? JSONEncoder().encode(entries) {
            UserDefaults.standard.set(encodedEntries, forKey: entriesKey)
        }
    }

    private func todayDateString() -> String {
        let formatter = DateFormatter()
        formatter.dateFormat = "yyyy-MM-dd"
        return formatter.string(from: Date())
    }

    private func loadTodayTasks() {
        let key = tasksKeyPrefix + todayDateString()
        if let list = UserDefaults.standard.stringArray(forKey: key) {
            todayCompletedTasks = Set(list)
        } else {
            todayCompletedTasks = ["wash_morning"]
        }
    }

    private func saveTodayTasks() {
        let key = tasksKeyPrefix + todayDateString()
        UserDefaults.standard.set(Array(todayCompletedTasks), forKey: key)
    }
}
