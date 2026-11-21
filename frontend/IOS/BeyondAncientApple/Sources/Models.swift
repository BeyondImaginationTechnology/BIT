import Foundation

public struct DailyHistoryEnvelope: Codable, Sendable {
    public let ok: Bool
    public let date: String
    public let fact: HistoryFact?
}

public struct HistoryFact: Codable, Identifiable, Sendable {
    public var id: Int { number }
    public let number: Int
    public let title: String
    public let fact: String
    public let lesson: String?
    public let sourceURL: URL?
    public let instagramURL: URL?
    public let assetURL: URL?

    enum CodingKeys: String, CodingKey {
        case number, title, fact, lesson
        case sourceURL = "source_url"
        case instagramURL = "instagram_url"
        case assetURL = "asset_url"
    }

    public init(
        number: Int,
        title: String,
        fact: String,
        lesson: String? = nil,
        sourceURL: URL? = nil,
        instagramURL: URL? = nil,
        assetURL: URL? = nil
    ) {
        self.number = number
        self.title = title
        self.fact = fact
        self.lesson = lesson
        self.sourceURL = sourceURL
        self.instagramURL = instagramURL
        self.assetURL = assetURL
    }
}

public struct AcademyModule: Identifiable, Sendable {
    public let id: Int
    public let number: String
    public let title: String
    public let description: String
    public let icon: String
    public let focusArea: String

    public init(
        id: Int,
        number: String,
        title: String,
        description: String,
        icon: String,
        focusArea: String
    ) {
        self.id = id
        self.number = number
        self.title = title
        self.description = description
        self.icon = icon
        self.focusArea = focusArea
    }

    public static let catalog: [AcademyModule] = [
        AcademyModule(
            id: 1,
            number: "01",
            title: "Archaeology & Historical Evidence",
            description: "Learn how artifacts, sites, texts, stratigraphy, radiocarbon dating, and oral traditions help reconstruct the past.",
            icon: "🏺",
            focusArea: "Historical Methodology & Provenance"
        ),
        AcademyModule(
            id: 2,
            number: "02",
            title: "Egypt, Nubia & the Nile",
            description: "Study Nile societies, belief, writing, state power, trade, daily life, and the independent regional power of Nubia and Kush.",
            icon: "🧭",
            focusArea: "Nile Civilizations & Kushite Dynasties"
        ),
        AcademyModule(
            id: 3,
            number: "03",
            title: "Mesopotamia, Levant & Persia",
            description: "Explore early cities, cuneiform law, empires, trade, writing, belief, and cultural exchange across Southwest Asia.",
            icon: "📜",
            focusArea: "Urban Systems, Writing & Law"
        ),
        AcademyModule(
            id: 4,
            number: "04",
            title: "Greece, Rome & the Mediterranean",
            description: "Compare citizenship, empire, philosophy, religion, labour, trade, and everyday life around the Mediterranean.",
            icon: "🏛️",
            focusArea: "Polis, Republic & Imperial Networks"
        ),
        AcademyModule(
            id: 5,
            number: "05",
            title: "Ancient Africa, Asia & the Americas",
            description: "Investigate interconnected societies across Africa (Aksum, Jenne-jeno), South/East Asia (Indus, Mauryan, Han), and the Americas (Maya, Inka).",
            icon: "🌍",
            focusArea: "Global Interconnected Worlds"
        )
    ]
}
