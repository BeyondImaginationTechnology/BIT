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

    var verificationKeywords: [String] {
        switch type {
        case .water:
            return ["bottle", "water", "drink", "flask", "gatorade", "cup", "canteen", "plastic bottle", "beverage"]
        case .meal:
            return ["food", "dish", "plate", "meal", "dinner", "vegetable", "meat", "soup", "bowl", "snack", "bread"]
        case .hygiene:
            return ["toothbrush", "toothpaste", "teeth", "tooth", "brush", "mouth", "sink", "soap", "dental"]
        case .herb:
            return ["tea", "herb", "cup", "mug", "leaf", "drink", "supplement", "pill", "bottle"]
        case .shower:
            return ["towel", "shower", "bathroom", "soap", "shampoo", "curtain"]
        case .workout:
            return ["shoe", "sneaker", "dumbbell", "weights", "gym", "mat", "exercise", "trainer"]
        case .transit:
            return ["bus", "transit", "station", "stop", "street", "road", "vehicle", "ticket"]
        case .wake:
            return ["clock", "alarm", "bed", "bedroom", "window", "morning", "sun"]
        case .sleep:
            return ["bed", "pillow", "blanket", "bedroom", "night"]
        case .focus:
            return ["laptop", "computer", "desk", "book", "screen", "keyboard"]
        case .custom:
            return ["bottle", "cup", "food", "device", "health", "screen"]
        }
    }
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

// --- Dental & Teeth Health Tracking ---

enum DentalSessionType: String, CaseIterable, Codable, Hashable {
    case morning = "Morning Brush"
    case evening = "Evening Brush"
    case dentistCheckup = "Dentist Reference"
    case progress = "Teeth Health Check"
}

enum DentalAngle: String, CaseIterable, Codable, Hashable {
    case frontSmile = "Front Smile / Teeth"
    case upperArch = "Upper Teeth Arch"
    case lowerArch = "Lower Teeth Arch"
    case leftBite = "Left Molars"
    case rightBite = "Right Molars"
}

struct DentalRecord: Identifiable, Codable, Hashable {
    var id: UUID
    var date: Date
    var sessionType: DentalSessionType
    var angle: DentalAngle
    var imageFileName: String?
    var gumHealthScore: Int // 1-5
    var whitenessScore: Int // 1-5
    var flossed: Bool
    var mouthwashUsed: Bool
    var notesForDentist: String
    var mlKitConfidence: Double
    var isVerified: Bool

    init(
        id: UUID = UUID(),
        date: Date = .now,
        sessionType: DentalSessionType,
        angle: DentalAngle = .frontSmile,
        imageFileName: String? = nil,
        gumHealthScore: Int = 4,
        whitenessScore: Int = 4,
        flossed: Bool = true,
        mouthwashUsed: Bool = true,
        notesForDentist: String = "",
        mlKitConfidence: Double = 0.95,
        isVerified: Bool = true
    ) {
        self.id = id
        self.date = date
        self.sessionType = sessionType
        self.angle = angle
        self.imageFileName = imageFileName
        self.gumHealthScore = gumHealthScore
        self.whitenessScore = whitenessScore
        self.flossed = flossed
        self.mouthwashUsed = mouthwashUsed
        self.notesForDentist = notesForDentist
        self.mlKitConfidence = mlKitConfidence
        self.isVerified = isVerified
    }
}

// --- Clinical Care, Doctor, Optometrist & Dentist ---

enum PractitionerType: String, CaseIterable, Codable, Hashable, Identifiable {
    case familyDoctor = "Family Doctor"
    case optometrist = "Optometrist & Glasses"
    case dentist = "Dentist & Teeth"

    var id: String { rawValue }

    var systemImage: String {
        switch self {
        case .familyDoctor: "stethoscope"
        case .optometrist: "eyeglasses"
        case .dentist: "mouth.fill"
        }
    }
}

struct VisionPrescription: Identifiable, Codable, Hashable {
    var id: UUID = UUID()
    var date: Date = .now
    var clinic: String = ""
    var odSphere: String = "" // Right Eye Sphere
    var odCylinder: String = "" // Right Eye Cylinder
    var odAxis: String = "" // Right Eye Axis
    var osSphere: String = "" // Left Eye Sphere
    var osCylinder: String = "" // Left Eye Cylinder
    var osAxis: String = "" // Left Eye Axis
    var pupillaryDistance: String = "" // PD (mm)
    var glassesType: String = "Blue-light / Screen & Daily"
    var notes: String = ""
}

struct ClinicalAppointment: Identifiable, Codable, Hashable {
    var id: UUID = UUID()
    var type: PractitionerType
    var clinicName: String
    var practitionerName: String
    var scheduledDate: Date
    var notes: String
    var isCompleted: Bool = false
}

struct DoctorQuestion: Identifiable, Codable, Hashable {
    var id: UUID = UUID()
    var date: Date = .now
    var practitionerType: PractitionerType = .familyDoctor
    var question: String
    var isDiscussed: Bool = false
}
