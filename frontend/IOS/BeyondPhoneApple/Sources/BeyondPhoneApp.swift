import SwiftUI

@main
struct BeyondPhoneApp: App {
    @StateObject private var auth = BeyondPhoneAuth()
    @StateObject private var store = BeyondPhoneStore()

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
