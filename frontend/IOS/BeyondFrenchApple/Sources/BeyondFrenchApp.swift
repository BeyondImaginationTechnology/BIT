import SwiftUI

@main
struct BeyondFrenchApp: App {
    @StateObject private var store = AppStore()
    @StateObject private var auth = BeyondFrenchAuth()

    var body: some Scene {
        WindowGroup {
            RootView()
                .environmentObject(store)
                .environmentObject(auth)
                .onChange(of: auth.userID) { _, userID in
                    store.switchProgressAccount(to: userID)
                    if userID != nil {
                        Task { await store.syncProgress() }
                    }
                }
                .task {
                    store.configureAuth(auth)
                    await auth.restoreSession()
                    await store.load()
                    await store.syncProgress()
                }
        }
    }
}
