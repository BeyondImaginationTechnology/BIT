import Foundation
import SwiftUI
import UIKit
import Combine

@MainActor
final class HealingTrackerStore: ObservableObject {
    @Published var tattoos: [TrackedTattoo] = []
    @Published var activeTattooId: UUID?
    @Published var entries: [HealingJournalEntry] = []
    @Published var todayCompletedTasks: Set<String> = []
    @Published var lifetimeTaskBitsEarned: Int = 0

    private let userDefaults: UserDefaults
    private let tattoosKey = "beyond_tattoo_tracked_tattoos_v1"
    private let entriesKey = "beyond_tattoo_journal_entries_v1"
    private let lifetimeBitsKey = "beyond_tattoo_healing_bits_v1"
    private let tasksKeyPrefix = "beyond_tattoo_daily_tasks_"

    init(userDefaults: UserDefaults = .standard) {
        self.userDefaults = userDefaults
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
            .sorted {
                if $0.dayNumber != $1.dayNumber {
                    return $0.dayNumber > $1.dayNumber
                }
                return $0.date > $1.date
            }
    }

    var day0Entry: HealingJournalEntry? {
        guard let activeTattoo else { return nil }
        return entries.first(where: { $0.tattooId == activeTattoo.id && $0.dayNumber == 0 })
    }

    var latestEntry: HealingJournalEntry? {
        activeEntries.first
    }

    var totalEarnedBits: Int {
        lifetimeTaskBitsEarned + (entries.count * 10)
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

        let reward = dailyCareItems.first(where: { $0.id == taskId })?.rewardBits ?? 5
        if todayCompletedTasks.contains(taskId) {
            todayCompletedTasks.remove(taskId)
            lifetimeTaskBitsEarned = max(0, lifetimeTaskBitsEarned - reward)
        } else {
            todayCompletedTasks.insert(taskId)
            lifetimeTaskBitsEarned += reward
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
        if activeTattoo == nil {
            addTattoo(
                name: "My New Tattoo",
                artistName: "",
                studioName: "",
                placement: "Forearm",
                inkedDate: Date(),
                wrapType: .secondSkin,
                notes: "Created from healing log"
            )
        }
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

    func quickLogSnapshot(image: UIImage, stencilTitle: String?) {
        if activeTattoo == nil {
            addTattoo(
                name: stencilTitle ?? "AR Tattoo Session",
                artistName: "",
                studioName: "",
                placement: "Forearm",
                inkedDate: Date(),
                wrapType: .secondSkin,
                notes: "Logged directly from Beyond Tattoo AR Camera."
            )
        }
        let currentDay = activeTattoo?.currentDay ?? 0
        addJournalEntry(
            dayNumber: currentDay,
            notes: stencilTitle.map { "AR Camera snapshot logged for \($0)." } ?? "Camera snapshot logged.",
            symptoms: [.normal],
            photoImage: image
        )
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
        if let data = userDefaults.data(forKey: tattoosKey),
           let decoded = try? JSONDecoder().decode([TrackedTattoo].self, from: data) {
            tattoos = decoded
            activeTattooId = decoded.first?.id
        }
        if let data = userDefaults.data(forKey: entriesKey),
           let decoded = try? JSONDecoder().decode([HealingJournalEntry].self, from: data) {
            entries = decoded
        }
        lifetimeTaskBitsEarned = userDefaults.integer(forKey: lifetimeBitsKey)
    }

    private func saveData() {
        if let encodedTattoos = try? JSONEncoder().encode(tattoos) {
            userDefaults.set(encodedTattoos, forKey: tattoosKey)
        }
        if let encodedEntries = try? JSONEncoder().encode(entries) {
            userDefaults.set(encodedEntries, forKey: entriesKey)
        }
    }

    private func todayDateString() -> String {
        let formatter = DateFormatter()
        formatter.dateFormat = "yyyy-MM-dd"
        return formatter.string(from: Date())
    }

    private func loadTodayTasks() {
        let key = tasksKeyPrefix + todayDateString()
        if let list = userDefaults.stringArray(forKey: key) {
            todayCompletedTasks = Set(list)
        } else {
            todayCompletedTasks = []
        }
    }

    private func saveTodayTasks() {
        let key = tasksKeyPrefix + todayDateString()
        userDefaults.set(Array(todayCompletedTasks), forKey: key)
        userDefaults.set(lifetimeTaskBitsEarned, forKey: lifetimeBitsKey)
    }
}
