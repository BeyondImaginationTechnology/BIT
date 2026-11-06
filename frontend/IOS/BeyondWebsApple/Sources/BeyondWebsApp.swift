import SwiftUI

@main
struct BeyondWebsApp: App {
    @StateObject private var auth = BeyondWebsAuth()
    @StateObject private var store = BeyondWebsStore()

    var body: some Scene {
        WindowGroup {
            RootView()
                .environmentObject(auth)
                .environmentObject(store)
                .task {
                    await auth.restoreSession()
                    if let token = await auth.usableAccessToken() {
                        await store.refresh(token: token)
                    }
                }
        }
    }
}
