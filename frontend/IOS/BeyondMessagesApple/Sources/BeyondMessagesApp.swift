import SwiftUI

@main
struct BeyondMessagesApp: App {
    @StateObject private var auth = BeyondMessagesAuth()
    @StateObject private var store = BeyondMessagesStore()

    var body: some Scene {
        WindowGroup {
            RootView()
                .environmentObject(auth)
                .environmentObject(store)
                .task {
                    await auth.restoreSession()
                    await store.refresh(token: auth.accessToken)
                }
        }
    }
}
