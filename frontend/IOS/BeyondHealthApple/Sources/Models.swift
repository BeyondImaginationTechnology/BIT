import Foundation

enum HealthAccent: String, CaseIterable, Identifiable, Codable, Hashable {
    case teal
    case gold
    case rose
    case sky
    case leaf
    case lavender

    var id: String { rawValue }
}

struct FamilyMember: Identifiable, Codable, Hashable {
    var id: String
    var name: String
    var relationship: String
    var ageSummary: String
    var accent: HealthAccent
}

enum HealthCategory: String, CaseIterable, Identifiable, Codable, Hashable {
    case body = "Body"
    case food = "Food"
    case sleep = "Sleep"
    case medication = "Meds"
    case smoke = "Smoke"
    case workout = "Workout"
    case hygiene = "Care"

    var id: String { rawValue }

    var systemImage: String {
        switch self {
        case .body: "heart.text.square.fill"
        case .food: "camera.macro"
        case .sleep: "moon.zzz.fill"
        case .medication: "pills.fill"
        case .smoke: "smoke.fill"
        case .workout: "figure.strengthtraining.traditional"
        case .hygiene: "shower.fill"
        }
    }
}

struct HealthLogEntry: Identifiable, Codable, Hashable {
    var id: UUID
    var memberID: String
    var date: Date
    var category: HealthCategory
    var title: String
    var detail: String
    var attachmentLabel: String?
    var metrics: [String: Double]?

    init(id: UUID = UUID(), memberID: String, date: Date, category: HealthCategory, title: String, detail: String, attachmentLabel: String? = nil, metrics: [String: Double]? = nil) {
        self.id = id
        self.memberID = memberID
        self.date = date
        self.category = category
        self.title = title
        self.detail = detail
        self.attachmentLabel = attachmentLabel
        self.metrics = metrics
    }
}

struct RoutineItem: Identifiable, Codable, Hashable {
    var id: String
    var memberID: String
    var title: String
    var category: HealthCategory
    var dueTime: String
    var isComplete: Bool
}

// --- New Prompt & Schedule Models ---

enum TaskState: String, Codable, Hashable {
    case pending
    case current
    case missed
    case snoozed
    case completed
}

enum TaskType: String, Codable, Hashable {
    case wake
    case hygiene
    case water
    case herb
    case shower
    case sleep
    case meal
    case workout
    case focus
    case transit
    case custom
}

struct PromptTask: Identifiable, Codable, Hashable {
    var id: UUID
    var scheduledTime: Date
    var title: String
    var subtitle: String
    var type: TaskType
    var state: TaskState
    var loggedValue: Double?
    var loggedText: String?
}

struct WorkoutRecommendation: Identifiable, Codable, Hashable {
    var id: String
    var memberID: String
    var title: String
    var durationMinutes: Int
    var intensity: String
    var reason: String
    var moves: [String]
}

struct DailyCheckin: Identifiable, Codable, Hashable {
    var id: UUID
    var memberID: String
    var date: Date
    var mood: String
    var energy: Int // 1-5
    var stress: Int // 1-5
    var sleepRating: Int // 1-5
    var note: String?

    init(id: UUID = UUID(), memberID: String, date: Date = .now, mood: String, energy: Int, stress: Int, sleepRating: Int, note: String? = nil) {
        self.id = id
        self.memberID = memberID
        self.date = date
        self.mood = mood
        self.energy = energy
        self.stress = stress
        self.sleepRating = sleepRating
        self.note = note
    }
}

struct WaterLogState: Codable, Hashable {
    var dayGlasses: Int
    var overnightGlasses: Int

    var total: Int { dayGlasses + overnightGlasses }
}
