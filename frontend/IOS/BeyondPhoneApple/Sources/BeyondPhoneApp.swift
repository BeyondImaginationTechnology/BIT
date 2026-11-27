import SwiftUI
import UserNotifications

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
                    store.requestNotificationPermission()
                    await auth.restoreSession()
                    await store.refresh(auth: auth)
                    store.startRealtimeListener(auth: auth)
                }
        }
    }
}
