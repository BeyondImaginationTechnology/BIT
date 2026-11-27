import SwiftUI

public enum HoodieColorway: String, CaseIterable, Identifiable {
    case obsidian = "obsidian"
    case violet = "violet"
    case bone = "bone"

    public var id: String { rawValue }

    public var displayName: String {
        switch self {
        case .obsidian: return "Obsidian Black"
        case .violet: return "Cosmic Violet"
        case .bone: return "Starlight Bone"
        }
    }

    public var primaryColor: Color {
        switch self {
        case .obsidian: return Color(red: 0.05, green: 0.07, blue: 0.11)
        case .violet: return Color(red: 0.12, green: 0.07, blue: 0.19)
        case .bone: return Color(red: 0.91, green: 0.89, blue: 0.85)
        }
    }

    public var secondaryColor: Color {
        switch self {
        case .obsidian: return Color(red: 0.09, green: 0.12, blue: 0.18)
        case .violet: return Color(red: 0.18, green: 0.11, blue: 0.28)
        case .bone: return Color(red: 0.96, green: 0.95, blue: 0.92)
        }
    }

    public var ribColor: Color {
        switch self {
        case .obsidian: return Color(red: 0.04, green: 0.05, blue: 0.08)
        case .violet: return Color(red: 0.08, green: 0.05, blue: 0.15)
        case .bone: return Color(red: 0.83, green: 0.80, blue: 0.75)
        }
    }

    public var glowColor: Color {
        switch self {
        case .obsidian: return Color(red: 0.38, green: 0.65, blue: 1.0, opacity: 0.35)
        case .violet: return Color(red: 0.60, green: 0.43, blue: 1.0, opacity: 0.45)
        case .bone: return Color(red: 0.94, green: 0.35, blue: 0.72, opacity: 0.35)
        }
    }

    public var isLight: Bool {
        self == .bone
    }
}

public enum HoodieAngle: String, CaseIterable, Identifiable {
    case front = "Front View"
    case back = "Back Blueprint"
    case macro = "Macro Stitch"

    public var id: String { rawValue }
}

public enum HoodieSize: String, CaseIterable, Identifiable {
    case s = "S"
    case m = "M"
    case l = "L"
    case xl = "XL"
    case xxl = "2XL"

    public var id: String { rawValue }

    public var chestInches: Double {
        switch self {
        case .s: return 22.5
        case .m: return 23.5
        case .l: return 24.5
        case .xl: return 25.5
        case .xxl: return 26.5
        }
    }

    public var lengthInches: Double {
        switch self {
        case .s: return 27.0
        case .m: return 28.0
        case .l: return 29.0
        case .xl: return 30.0
        case .xxl: return 31.0
        }
    }

    public var sleeveInches: Double {
        switch self {
        case .s: return 33.5
        case .m: return 34.5
        case .l: return 35.5
        case .xl: return 36.5
        case .xxl: return 37.5
        }
    }

    public func chestCm() -> Double { chestInches * 2.54 }
    public func lengthCm() -> Double { lengthInches * 2.54 }
    public func sleeveCm() -> Double { sleeveInches * 2.54 }
}

public struct WallpaperItem: Identifiable, Hashable {
    public let id: String
    public let title: String
    public let collection: String
    public let description: String
    public let gradientColors: [Color]
    public let iconSystemName: String

    public init(id: String, title: String, collection: String, description: String, gradientColors: [Color], iconSystemName: String) {
        self.id = id
        self.title = title
        self.collection = collection
        self.description = description
        self.gradientColors = gradientColors
        self.iconSystemName = iconSystemName
    }
}

public struct MarketOrder: Identifiable, Hashable {
    public let id: String
    public let orderNumber: String
    public let title: String
    public let variantDescription: String
    public let amountCash: Double
    public let amountBits: Int
    public let paymentMethod: String
    public let status: String
    public let placedAt: Date

    public init(id: String, orderNumber: String, title: String, variantDescription: String, amountCash: Double, amountBits: Int, paymentMethod: String, status: String, placedAt: Date) {
        self.id = id
        self.orderNumber = orderNumber
        self.title = title
        self.variantDescription = variantDescription
        self.amountCash = amountCash
        self.amountBits = amountBits
        self.paymentMethod = paymentMethod
        self.status = status
        self.placedAt = placedAt
    }
}

public struct GarmentPassport: Hashable {
    public let serialNumber: String
    public let editionNumber: Int
    public let totalEdition: Int
    public let garmentTitle: String
    public let colorway: String
    public let size: String
    public let fabricSpec: String
    public let isVerified: Bool
    public let mintDate: String
}
