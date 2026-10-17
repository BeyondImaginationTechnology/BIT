import Foundation
import SwiftUI

enum TattooWrapType: String, CaseIterable, Identifiable, Codable {
    case secondSkin = "SecondSkin / Saniderm"
    case traditionalWrap = "Cling Film / Wrap"
    case none = "No Wrap"

    var id: String { rawValue }

    var removalInstructions: String {
        switch self {
        case .secondSkin:
            return "Keep on for 3 to 5 days unless leaking heavily. Remove slowly under warm running water by pulling downward along the skin, not outward."
        case .traditionalWrap:
            return "Remove after 2 to 4 hours. Do not re-wrap unless instructed by your artist. Wash immediately with lukewarm water and unscented antibacterial soap."
        case .none:
            return "Exposed healing. Keep clean, avoid friction, and pat dry with clean paper towels."
        }
    }

    var iconName: String {
        switch self {
        case .secondSkin: return "bandage.fill"
        case .traditionalWrap: return "film.fill"
        case .none: return "sun.max.fill"
        }
    }
}

enum HealingPhase: String, CaseIterable, Identifiable, Codable {
    case plasma = "Days 0–3 · Plasma & Protection"
    case tight = "Days 4–7 · Dry & Tight"
    case peeling = "Days 8–14 · Peeling & Itch"
    case settling = "Days 15–30 · Silver Skin"
    case healed = "Day 31+ · Cured & UV Care"

    var id: String { rawValue }

    var shortName: String {
        switch self {
        case .plasma: return "Protection"
        case .tight: return "Drying"
        case .peeling: return "Peeling"
        case .settling: return "Settling"
        case .healed: return "Cured"
        }
    }

    var themeColor: Color {
        switch self {
        case .plasma: return Color(red: 0.85, green: 0.35, blue: 0.35)
        case .tight: return Color(red: 0.90, green: 0.65, blue: 0.25)
        case .peeling: return Color(red: 0.65, green: 0.35, blue: 0.95)
        case .settling: return Color(red: 0.30, green: 0.75, blue: 0.85)
        case .healed: return Color(red: 0.35, green: 0.85, blue: 0.55)
        }
    }

    var description: String {
        switch self {
        case .plasma:
            return "Wound is fresh. Blood, ink, and plasma weeping is completely normal. Keep bacteria out and clean gently."
        case .tight:
            return "Plasma stops weeping. Skin tightens and forms a light protective crust. Begin applying thin fragrance-free moisturizer."
        case .peeling:
            return "Flaking begins like a sunburn. Extremely itchy. Do NOT pick, scratch, or peel flaking skin as it pulls ink out."
        case .settling:
            return "Cloudy 'silver skin' layer forms over tattoo. Colors may look matte. Deeper dermis is continuing to lock ink."
        case .healed:
            return "Surface is fully closed. Dermis is settled. Always apply SPF 50+ mineral sunscreen to preserve sharpness and contrast."
        }
    }

    static func forDay(_ day: Int) -> HealingPhase {
        switch day {
        case 0...3: return .plasma
        case 4...7: return .tight
        case 8...14: return .peeling
        case 15...30: return .settling
        default: return .healed
        }
    }
}

enum HealingSymptom: String, CaseIterable, Identifiable, Codable {
    case normal = "Normal Healing"
    case mildRedness = "Mild Redness"
    case plasmaWeeping = "Plasma Weeping"
    case dryTight = "Dry & Tight"
    case flaking = "Flaking / Peeling"
    case intenseItch = "Intense Itching"
    case slightSwelling = "Slight Swelling"
    case warningSeverePain = "⚠️ Severe Pain"
    case warningSpreadingRedness = "⚠️ Spreading Redness"
    case warningPusDischarge = "⚠️ Yellow/Green Pus"

    var id: String { rawValue }

    var isWarning: Bool {
        rawValue.hasPrefix("⚠️")
    }

    var advice: String {
        switch self {
        case .normal:
            return "Skin is recovering on schedule. Maintain your wash and light hydration routine."
        case .mildRedness:
            return "Expected during Days 1–3 around fresh needle holes. If redness spreads after Day 4, consult your artist."
        case .plasmaWeeping:
            return "Completely normal for the first 24–48 hours. Dab gently with clean paper towels."
        case .dryTight:
            return "Time for a pea-sized amount of fragrance-free lotion (Aveeno, Lubriderm, Hustle Butter). Never over-apply."
        case .flaking:
            return "Normal shedding. Let flakes fall off naturally in the shower. Do NOT pick or rub."
        case .intenseItch:
            return "Indicates rapid cellular repair. Slap lightly or apply cool water; never scratch with nails."
        case .slightSwelling:
            return "Common on extremities (ankles, wrists, lower legs). Elevate limb and stay hydrated."
        case .warningSeverePain, .warningSpreadingRedness, .warningPusDischarge:
            return "Potential infection or adverse reaction. Contact your tattoo artist and a medical professional promptly."
        }
    }
}

struct TrackedTattoo: Identifiable, Codable, Hashable {
    var id: UUID = UUID()
    var name: String
    var artistName: String
    var studioName: String
    var placement: String
    var inkedDate: Date
    var wrapType: TattooWrapType
    var notes: String

    var currentDay: Int {
        let calendar = Calendar.current
        let startOfInked = calendar.startOfDay(for: inkedDate)
        let startOfToday = calendar.startOfDay(for: Date())
        let components = calendar.dateComponents([.day], from: startOfInked, to: startOfToday)
        return max(0, components.day ?? 0)
    }

    var currentPhase: HealingPhase {
        HealingPhase.forDay(currentDay)
    }

    var healingProgress: Double {
        min(1.0, Double(currentDay) / 30.0)
    }
}

struct HealingJournalEntry: Identifiable, Codable, Hashable {
    var id: UUID = UUID()
    var tattooId: UUID
    var dayNumber: Int
    var date: Date
    var notes: String
    var symptoms: [HealingSymptom]
    var photoFileName: String?
    var tasksCompleted: [String]
}

struct DailyCareItem: Identifiable {
    let id: String
    let title: String
    let subtitle: String
    let iconName: String
    let rewardBits: Int
}
