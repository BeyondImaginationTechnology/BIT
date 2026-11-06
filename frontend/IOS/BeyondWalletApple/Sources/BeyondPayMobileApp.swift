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
                .onChange(of: auth.isSignedIn) { _, signedIn in
                    Task {
                        if signedIn {
                            await store.refresh()
                        }
                    }
                }
        }
    }
}
