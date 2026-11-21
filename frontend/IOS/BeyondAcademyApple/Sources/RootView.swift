import SwiftUI

public struct RootView: View {
    @StateObject private var store = AcademyStore.shared
    private let academyGold = Color(hex: "#ffbf32")

    public init() {}

    public var body: some View {
        TabView {
            NavigationStack {
                PathwaysView()
            }
            .tabItem {
                Label("Pathways", systemImage: "book.closed.fill")
            }

            NavigationStack {
                CampusesView()
            }
            .tabItem {
                Label("Campuses", systemImage: "building.2.crop.circle.fill")
            }

            NavigationStack {
                VerifyView()
            }
            .tabItem {
                Label("Verify", systemImage: "checkmark.shield.fill")
            }

            NavigationStack {
                DashboardView()
            }
            .tabItem {
                Label("Dashboard", systemImage: "person.crop.circle.fill")
            }
        }
        .tint(academyGold)
        .environmentObject(store)
    }
}
