import SwiftUI

@main
struct BeyondPayMobileApp: App {
    @StateObject private var store = WalletStore()
    @StateObject private var auth = BeyondPayAuth()

    var body: some Scene {
        WindowGroup {
            RootView()
                .environmentObject(store)
                .environmentObject(auth)
                .task {
                    store.configureAuth(auth)
                    await auth.restoreSession()
                    await store.load()
                }
        }
    }
}
