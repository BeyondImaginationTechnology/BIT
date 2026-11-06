import SwiftUI

enum BeyondTVTheme: String, CaseIterable {
    case dark
    case sunset
    case light

    var label: String {
        switch self {
        case .dark: "Dark"
        case .sunset: "Sunset"
        case .light: "Light"
        }
    }

    var symbolName: String {
        switch self {
        case .dark: "moon.stars.fill"
        case .sunset: "sunset.fill"
        case .light: "sun.max.fill"
        }
    }

    var next: BeyondTVTheme {
        let themes = Self.allCases
        let index = themes.firstIndex(of: self) ?? 0
        return themes[(index + 1) % themes.count]
    }

    var preferredColorScheme: ColorScheme {
        self == .light ? .light : .dark
    }
}

struct BeyondTVBackground: View {
    @AppStorage("beyondTVTheme") private var storedTheme = BeyondTVTheme.dark.rawValue

    private var theme: BeyondTVTheme {
        BeyondTVTheme(rawValue: storedTheme) ?? .dark
    }

    var body: some View {
        ZStack {
            if theme != .light {
                Image("BeyondTVPromo")
                    .resizable()
                    .scaledToFill()
                    .opacity(theme == .dark ? 0.22 : 0.24)
                    .blur(radius: 1.5)
            }

            LinearGradient(
                colors: backgroundColors,
                startPoint: .topLeading,
                endPoint: .bottomTrailing
            )

            RadialGradient(
                colors: accentGlow,
                center: .topTrailing,
                startRadius: 80,
                endRadius: 560
            )
            .blendMode(theme == .light ? .normal : .screen)
        }
    }

    private var backgroundColors: [Color] {
        switch theme {
        case .dark:
            [
                Color(red: 0.04, green: 0.03, blue: 0.11).opacity(0.96),
                Color(red: 0.07, green: 0.05, blue: 0.16),
                Color(red: 0.02, green: 0.01, blue: 0.06)
            ]
        case .sunset:
            [
                Color(red: 0.23, green: 0.08, blue: 0.22).opacity(0.82),
                Color(red: 0.10, green: 0.07, blue: 0.15).opacity(0.96),
                Color(red: 0.06, green: 0.05, blue: 0.10)
            ]
        case .light:
            [
                Color(red: 0.97, green: 0.99, blue: 1.00),
                Color(red: 0.88, green: 0.95, blue: 1.00)
            ]
        }
    }

    private var accentGlow: [Color] {
        switch theme {
        case .dark:
            [Color(red: 0.58, green: 0.28, blue: 0.95).opacity(0.30), Color(red: 0.32, green: 0.18, blue: 0.65).opacity(0.18), .clear]
        case .sunset:
            [.orange.opacity(0.28), .pink.opacity(0.16), .clear]
        case .light:
            [.cyan.opacity(0.24), .blue.opacity(0.12), .clear]
        }
    }
}

struct ThemeToggleButton: View {
    @AppStorage("beyondTVTheme") private var storedTheme = BeyondTVTheme.dark.rawValue

    private var theme: BeyondTVTheme {
        BeyondTVTheme(rawValue: storedTheme) ?? .dark
    }

    var body: some View {
        Button {
            storedTheme = theme.next.rawValue
        } label: {
            Label(theme.label, systemImage: theme.symbolName)
                .labelStyle(.iconOnly)
        }
        .accessibilityLabel("Theme: \(theme.label). Switch to \(theme.next.label).")
    }
}
