import Foundation
import EventKit
import SwiftUI
import UIKit

@MainActor
final class CalendarSyncManager: ObservableObject {
    static let shared = CalendarSyncManager()

    @Published var isAccessGranted: Bool = false
    @Published var isSyncing: Bool = false
    @Published var lastSyncedDate: Date? = nil
    @Published var statusMessage: String = ""
    @Published var autoSyncEnabled: Bool {
        didSet {
            UserDefaults.standard.set(autoSyncEnabled, forKey: "beyond_health_auto_calendar_sync")
        }
    }

    private let eventStore = EKEventStore()
    private let calendarTitle = "Beyond Health"

    init() {
        self.autoSyncEnabled = UserDefaults.standard.object(forKey: "beyond_health_auto_calendar_sync") as? Bool ?? true
        if let storedDate = UserDefaults.standard.object(forKey: "beyond_health_last_calendar_sync") as? Date {
            self.lastSyncedDate = storedDate
        }
        checkAuthorizationStatus()
    }

    func checkAuthorizationStatus() {
        let status = EKEventStore.authorizationStatus(for: .event)
        if #available(iOS 17.0, *) {
            isAccessGranted = (status == .fullAccess || status == .authorized)
        } else {
            isAccessGranted = (status == .authorized)
        }
    }

    func requestAccessAndSync(tasks: [PromptTask]) async -> (success: Bool, message: String) {
        isSyncing = true
        defer { isSyncing = false }

        let granted: Bool
        do {
            if #available(iOS 17.0, *) {
                granted = try await eventStore.requestFullAccessToEvents()
            } else {
                granted = try await withCheckedThrowingContinuation { continuation in
                    eventStore.requestAccess(to: .event) { ok, err in
                        if let err = err {
                            continuation.resume(throwing: err)
                        } else {
                            continuation.resume(returning: ok)
                        }
                    }
                }
            }
        } catch {
            let msg = "Calendar permission error: \(error.localizedDescription)"
            statusMessage = msg
            return (false, msg)
        }

        isAccessGranted = granted
        guard granted else {
            let msg = "Calendar access denied. Please enable Calendars in iOS Settings > Beyond Health."
            statusMessage = msg
            return (false, msg)
        }

        return await performSync(tasks: tasks)
    }

    private func performSync(tasks: [PromptTask]) async -> (success: Bool, message: String) {
        do {
            let targetCalendar = try getOrCreateHealthCalendar()

            // Fetch and remove existing events in the "Beyond Health" calendar for the day
            let calendar = Calendar.current
            let startOfDay = calendar.startOfDay(for: Date.now)
            let endOfDay = calendar.date(byAdding: .day, value: 2, to: startOfDay) ?? Date.now

            let predicate = eventStore.predicateForEvents(withStart: startOfDay, end: endOfDay, calendars: [targetCalendar])
            let existingEvents = eventStore.events(matching: predicate)

            for oldEvent in existingEvents {
                try? eventStore.remove(oldEvent, span: .thisEvent, commit: false)
            }

            // Schedule each milestone as a Calendar Event with an Alarm
            var count = 0
            for task in tasks {
                let event = EKEvent(eventStore: eventStore)
                event.calendar = targetCalendar
                event.title = task.title
                event.notes = "\(task.subtitle)\n\nTracked in Beyond Health.\nOpen app to log & earn BIT$ rewards."
                event.startDate = task.scheduledTime

                let durationMinutes: Double
                switch task.type {
                case .workout: durationMinutes = 45
                case .meal: durationMinutes = 30
                case .focus: durationMinutes = 60
                case .wake: durationMinutes = 20
                default: durationMinutes = 15
                }
                event.endDate = task.scheduledTime.addingTimeInterval(durationMinutes * 60)

                // Native Apple Calendar Alarms (Rings on iPhone & Apple Watch)
                // Alarm 1: Direct alarm when event starts
                let startAlarm = EKAlarm(relativeOffset: 0)
                event.addAlarm(startAlarm)

                // Alarm 2: 5-minute pre-alert for wake, workout and dinner
                if task.type == .wake || task.type == .workout || task.type == .meal {
                    let preAlarm = EKAlarm(relativeOffset: -300) // 5 min prior
                    event.addAlarm(preAlarm)
                }

                try eventStore.save(event, span: .thisEvent, commit: false)
                count += 1
            }

            try eventStore.commit()

            let successMessage = "Synced \(count) daily milestones with alarms to Apple Calendar!"
            lastSyncedDate = Date.now
            UserDefaults.standard.set(lastSyncedDate, forKey: "beyond_health_last_calendar_sync")
            statusMessage = successMessage
            return (true, successMessage)

        } catch {
            let errorMsg = "Failed to sync to Apple Calendar: \(error.localizedDescription)"
            statusMessage = errorMsg
            return (false, errorMsg)
        }
    }

    private func getOrCreateHealthCalendar() throws -> EKCalendar {
        // 1. Check if calendar already exists
        let calendars = eventStore.calendars(for: .event)
        if let existing = calendars.first(where: { $0.title.lowercased() == calendarTitle.lowercased() }) {
            return existing
        }

        // 2. Create new dedicated "Beyond Health" calendar
        let newCalendar = EKCalendar(for: .event, eventStore: eventStore)
        newCalendar.title = calendarTitle
        newCalendar.cgColor = UIColor(red: 0.0, green: 0.658, blue: 0.588, alpha: 1.0).cgColor // Health Teal

        // Pick best available source (iCloud or local default)
        if let defaultSource = eventStore.defaultCalendarForNewEvents?.source {
            newCalendar.source = defaultSource
        } else if let localSource = eventStore.sources.first(where: { $0.sourceType == .local }) {
            newCalendar.source = localSource
        } else if let anySource = eventStore.sources.first {
            newCalendar.source = anySource
        } else {
            throw NSError(domain: "CalendarSyncManager", code: 1, userInfo: [NSLocalizedDescriptionKey: "No calendar source found."])
        }

        try eventStore.saveCalendar(newCalendar, commit: true)
        return newCalendar
    }

    // MARK: - iCalendar (.ics) Export

    func generateICS(tasks: [PromptTask]) -> String {
        let dateFormatter = DateFormatter()
        dateFormatter.dateFormat = "yyyyMMdd'T'HHmmss'Z'"
        dateFormatter.timeZone = TimeZone(secondsFromGMT: 0)

        var ics = "BEGIN:VCALENDAR\r\n"
        ics += "VERSION:2.0\r\n"
        ics += "PRODID:-//Beyond Imagination Technology//Beyond Health//EN\r\n"
        ics += "CALSCALE:GREGORIAN\r\n"
        ics += "METHOD:PUBLISH\r\n"
        ics += "X-WR-CALNAME:Beyond Health Daily Schedule\r\n"
        ics += "X-WR-TIMEZONE:\(TimeZone.current.identifier)\r\n"

        for task in tasks {
            let startUTC = dateFormatter.string(from: task.scheduledTime)
            let endUTC = dateFormatter.string(from: task.scheduledTime.addingTimeInterval(15 * 60))
            let uid = "beyond_health_\(task.id.uuidString)@beyondimagination.co"

            ics += "BEGIN:VEVENT\r\n"
            ics += "UID:\(uid)\r\n"
            ics += "DTSTAMP:\(dateFormatter.string(from: Date.now))\r\n"
            ics += "DTSTART:\(startUTC)\r\n"
            ics += "DTEND:\(endUTC)\r\n"
            ics += "SUMMARY:\(task.title)\r\n"
            ics += "DESCRIPTION:\(task.subtitle)\\n\\nTracked in Beyond Health.\r\n"
            ics += "BEGIN:VALARM\r\n"
            ics += "TRIGGER:-PT0M\r\n"
            ics += "ACTION:DISPLAY\r\n"
            ics += "DESCRIPTION:\(task.title)\r\n"
            ics += "END:VALARM\r\n"
            ics += "END:VEVENT\r\n"
        }

        ics += "END:VCALENDAR\r\n"
        return ics
    }
}
