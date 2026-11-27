import SwiftUI

@main
struct BeyondMarketApp: App {
    @StateObject private var store = MarketStore()

    var body: some Scene {
        WindowGroup {
            RootView()
                .environmentObject(store)
                .preferredColorScheme(.dark)
        }
    }
}
