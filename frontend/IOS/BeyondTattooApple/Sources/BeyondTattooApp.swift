import SwiftUI

@main
struct BeyondTattooApp: App {
    @StateObject private var store = TattooStore()
    @StateObject private var healingStore = HealingTrackerStore()

    var body: some Scene {
        WindowGroup {
            RootView()
                .environmentObject(store)
                .environmentObject(healingStore)
        }
    }
}
