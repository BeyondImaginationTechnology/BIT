import SwiftUI

enum FrenchGuide: String, CaseIterable, Identifiable {
    case louis, irie, jazzy, pablo

    var id: String { rawValue }
    var name: String { rawValue.capitalized }

    var voice: String {
        switch self {
        case .louis: "French"
        case .irie: "Jamaican Patois"
        case .jazzy: "Haitian Kreyòl"
        case .pablo: "Spanish"
        }
    }

    var flag: String {
        switch self {
        case .louis: "🇫🇷"
        case .irie: "🇯🇲"
        case .jazzy: "🇭🇹"
        case .pablo: "🇪🇸"
        }
    }

    func imageName(borderless: Bool = false) -> String {
        borderless ? "Home\(name)" : "Guide\(name)"
    }

    var audioLocale: String {
        switch self {
        case .louis: "fr-FR"
        case .irie: "en-JM"
        case .jazzy: "ht-HT"
        case .pablo: "es-ES"
        }
    }

    var prompt: String {
        switch self {
        case .louis: "Louis models the French pronunciation. Listen, then repeat it aloud."
        case .irie: "Irie connects the idea through Jamaican Patois. Compare it, then say the French phrase."
        case .jazzy: "Jazzy connects the idea through Haitian Kreyòl. Listen for familiar sounds, then speak French."
        case .pablo: "Pablo connects the idea through Spanish. Notice what changes, then answer in French."
        }
    }

    func bridge(in phrase: BeyondPhrase) -> String {
        switch self {
        case .louis: phrase.french
        case .irie: phrase.patois
        case .jazzy: phrase.kreyol
        case .pablo: phrase.spanish
        }
    }
}

struct FrenchGuidesView: View {
    var selectedGuide: FrenchGuide?
    var onSelect: ((FrenchGuide) -> Void)?
    var borderless = false

    var body: some View {
        LazyVGrid(columns: Array(repeating: GridItem(.flexible(), spacing: 8), count: 4), spacing: 8) {
            ForEach(FrenchGuide.allCases) { guide in
                if let onSelect {
                    Button { onSelect(guide) } label: { guideCard(guide) }
                        .buttonStyle(.plain)
                        .accessibilityAddTraits(selectedGuide == guide ? .isSelected : [])
                } else {
                    guideCard(guide)
                }
            }
        }
    }

    private func guideCard(_ guide: FrenchGuide) -> some View {
        VStack(spacing: 6) {
            ZStack {
                Circle()
                    .fill(selectedGuide == guide ? Color.blue.opacity(0.24) : Color.white.opacity(0.08))
                    .frame(width: 46, height: 46)
                Text(guide.flag)
                    .font(.system(size: 24))
            }
            .frame(height: 48)
            .accessibilityHidden(true)
            Text(guide.name)
                .font(.caption.weight(.bold))
                .lineLimit(1)
            Text(guide.voice)
                .font(.system(size: 9, weight: .medium))
                .foregroundStyle(.secondary)
                .lineLimit(2)
                .multilineTextAlignment(.center)
        }
        .frame(maxWidth: .infinity, alignment: .top)
        .padding(.vertical, 8)
        .padding(.horizontal, 4)
        .background(selectedGuide == guide ? Color.white.opacity(0.12) : Color.clear, in: RoundedRectangle(cornerRadius: 14))
        .overlay(RoundedRectangle(cornerRadius: 14).stroke(selectedGuide == guide ? Color.yellow : .clear, lineWidth: 2))
        .contentShape(Rectangle())
        .accessibilityElement(children: .ignore)
        .accessibilityLabel("\(guide.name), \(guide.voice) guide")
    }
}
