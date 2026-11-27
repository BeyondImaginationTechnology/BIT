import SwiftUI

public struct RootView: View {
    @EnvironmentObject private var store: MarketStore

    public init() {}

    public var body: some View {
        TabView {
            HoodieShowcaseView()
                .tabItem {
                    Label("Store", systemImage: "bag.fill")
                }

            WallpaperVaultView()
                .tabItem {
                    Label("Wallpapers", systemImage: "photo.on.rectangle.angled")
                }

            NFCScannerView()
                .tabItem {
                    Label("Passport", systemImage: "sensor.tag.radiowaves.forward.fill")
                }

            OrdersView()
                .tabItem {
                    Label("My Orders", systemImage: "clock.arrow.circlepath")
                }
        }
        .tint(Color.cyan)
        .toolbarBackground(Color(red: 0.04, green: 0.05, blue: 0.08), for: .tabBar)
        .toolbarBackground(.visible, for: .tabBar)
    }
}
