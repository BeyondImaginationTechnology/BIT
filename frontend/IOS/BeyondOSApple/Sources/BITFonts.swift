import SwiftUI

/// BIT Ecosystem Universal Typography System: The Fantastic 5
/// 1. Luckiest Guy       -> Game & Arcade Display
/// 2. Comic Sans         -> Game Dialogue & Playful Accents
/// 3. Plus Jakarta Sans  -> Modern Brand Headings & Display
/// 4. Inter              -> System UI & Body Workhorse
/// 5. Comic Code         -> Developer Workspace & Terminal Monospace
public enum BITFontRole {
    case gameTitle
    case gameDialogue
    case heading
    case ui
    case mono

    public var fontName: String {
        switch self {
        case .gameTitle:
            return "Luckiest Guy"
        case .gameDialogue:
            return "Comic Sans MS"
        case .heading:
            return "Plus Jakarta Sans"
        case .ui:
            return "Inter"
        case .mono:
            return "Comic Code"
        }
    }

    /// Provides safe native fallback design if custom font file is not embedded
    public var fallbackDesign: Font.Design {
        switch self {
        case .gameTitle:
            return .rounded
        case .gameDialogue:
            return .rounded
        case .heading:
            return .default
        case .ui:
            return .default
        case .mono:
            return .monospaced
        }
    }
}

public extension Font {
    static func bit(_ role: BITFontRole, size: CGFloat = 17, weight: Font.Weight = .regular) -> Font {
        // Attempt custom font, with automatic fallback to native Apple system font design
        return Font.custom(role.fontName, size: size)
            .weight(weight)
    }

    static func bitGameTitle(size: CGFloat = 28) -> Font {
        .custom("Luckiest Guy", size: size)
    }

    static func bitGameDialogue(size: CGFloat = 17, weight: Font.Weight = .regular) -> Font {
        .custom("Comic Sans MS", size: size)
            .weight(weight)
    }

    static func bitHeading(size: CGFloat = 22, weight: Font.Weight = .bold) -> Font {
        .custom("Plus Jakarta Sans", size: size)
            .weight(weight)
    }

    static func bitUI(size: CGFloat = 17, weight: Font.Weight = .regular) -> Font {
        .custom("Inter", size: size)
            .weight(weight)
    }


    static func bitMono(size: CGFloat = 13, weight: Font.Weight = .regular) -> Font {
        .custom("Comic Code", size: size)
            .weight(weight)
    }
}

public struct BITFontModifier: ViewModifier {
    public let role: BITFontRole
    public let size: CGFloat
    public let weight: Font.Weight

    public func body(content: Content) -> some View {
        content.font(.bit(role, size: size, weight: weight))
    }
}

public extension View {
    func bitFont(_ role: BITFontRole, size: CGFloat = 15, weight: Font.Weight = .regular) -> some View {
        self.modifier(BITFontModifier(role: role, size: size, weight: weight))
    }
}
