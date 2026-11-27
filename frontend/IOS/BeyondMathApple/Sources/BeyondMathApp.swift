import SwiftUI

@main
struct BeyondMathApp: App {
    @StateObject private var progress = LearningProgress()
    @StateObject private var auth = BeyondMathAuth()
    @AppStorage("beyondMath.themePreference") private var themePreference: String = "light"

    var body: some Scene {
        WindowGroup {
            RootView()
                .environmentObject(progress)
                .environmentObject(auth)
                .preferredColorScheme(themePreference == "dark" ? .dark : (themePreference == "light" ? .light : nil))
                .task {
                    await auth.restoreSession()
                }
        }
    }
}

extension Color {
    // Dynamic adaptive system colors that default cleanly to Light Mode
    static let mathNavy = Color(UIColor { trait in
        trait.userInterfaceStyle == .dark
            ? UIColor(red: 0.027, green: 0.067, blue: 0.122, alpha: 1.0)
            : UIColor(red: 0.965, green: 0.976, blue: 0.990, alpha: 1.0)
    })

    static let mathPanel = Color(UIColor { trait in
        trait.userInterfaceStyle == .dark
            ? UIColor(red: 0.051, green: 0.102, blue: 0.169, alpha: 1.0)
            : UIColor.white
    })

    static let mathPanelSecondary = Color(UIColor { trait in
        trait.userInterfaceStyle == .dark
            ? UIColor(red: 0.075, green: 0.135, blue: 0.220, alpha: 1.0)
            : UIColor(red: 0.940, green: 0.955, blue: 0.975, alpha: 1.0)
    })

    static let mathBorder = Color(UIColor { trait in
        trait.userInterfaceStyle == .dark
            ? UIColor(white: 1.0, alpha: 0.12)
            : UIColor(red: 0.840, green: 0.880, blue: 0.925, alpha: 0.85)
    })

    static let mathText = Color(UIColor { trait in
        trait.userInterfaceStyle == .dark
            ? UIColor(red: 0.96, green: 0.97, blue: 1.0, alpha: 1.0)
            : UIColor(red: 0.063, green: 0.125, blue: 0.210, alpha: 1.0)
    })

    static let mathMuted = Color(UIColor { trait in
        trait.userInterfaceStyle == .dark
            ? UIColor(red: 0.62, green: 0.70, blue: 0.78, alpha: 1.0)
            : UIColor(red: 0.38, green: 0.46, blue: 0.54, alpha: 1.0)
    })

    // Brand Accents
    static let mathBlue = Color(red: 0.055, green: 0.480, blue: 0.960)
    static let mathGreen = Color(red: 0.180, green: 0.680, blue: 0.320)
    static let mathGold = Color(red: 0.920, green: 0.650, blue: 0.080)
    static let mathPurple = Color(red: 0.620, green: 0.250, blue: 0.880)
    static let mathCyan = Color(red: 0.0, green: 0.580, blue: 0.720)
}
