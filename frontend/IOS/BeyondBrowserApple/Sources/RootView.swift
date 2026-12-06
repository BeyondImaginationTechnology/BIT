import SwiftUI

struct RootView: View {
    @EnvironmentObject var store: BrowserStore
    @State private var showTabsSheet = false

    var body: some View {
        VStack(spacing: 0) {
            // Top Omnibox & VPN Toggle
            HStack(spacing: 8) {
                Button {
                    store.toggleVPN()
                } label: {
                    HStack(spacing: 5) {
                        Circle()
                            .fill(store.vpnEnabled ? Color.green : Color.gray)
                            .frame(width: 7, height: 7)
                        Text(store.vpnEnabled ? "VPN ON" : "VPN OFF")
                            .font(.caption.bold())
                    }
                    .padding(.horizontal, 10)
                    .padding(.vertical, 7)
                    .background(store.vpnEnabled ? Color.green.opacity(0.18) : Color.white.opacity(0.08))
                    .foregroundColor(store.vpnEnabled ? Color.green : Color.white)
                    .clipShape(Capsule())
                }

                TextField("Search or enter URL", text: $store.addressText)
                    .textInputAutocapitalization(.never)
                    .autocorrectionDisabled()
                    .keyboardType(.URL)
                    .submitLabel(.go)
                    .padding(.horizontal, 12)
                    .padding(.vertical, 8)
                    .background(Color.black.opacity(0.35))
                    .clipShape(Capsule())
                    .onSubmit {
                        store.navigate(to: store.addressText)
                    }

                Button {
                    showTabsSheet = true
                } label: {
                    Text("\(store.tabs.count)")
                        .font(.caption.bold())
                        .frame(width: 28, height: 28)
                        .background(Color.white.opacity(0.1))
                        .clipShape(RoundedRectangle(cornerRadius: 7))
                }
            }
            .padding(.horizontal, 10)
            .padding(.vertical, 8)
            .background(Color(red: 23/255, green: 18/255, blue: 43/255))

            if store.isLoading {
                ProgressView(value: store.estimatedProgress)
                    .tint(Color(red: 192/255, green: 86/255, blue: 33/255))
            }

            // Active Tab WebView
            if let tab = store.activeTab {
                BrowserWebView(tab: tab)
                    .id(tab.id)
            }

            // Bottom Navigation Bar
            HStack {
                Button { store.activeWebView?.goBack() } label: { Image(systemName: "chevron.left") }
                    .disabled(!store.canGoBack)
                Spacer()
                Button { store.activeWebView?.goForward() } label: { Image(systemName: "chevron.right") }
                    .disabled(!store.canGoForward)
                Spacer()
                Button { store.navigate(to: BrowserStore.homeURL) } label: { Image(systemName: "house") }
                Spacer()
                Button { store.activeWebView?.reload() } label: { Image(systemName: "arrow.clockwise") }
                Spacer()
                Button { store.newTab(isPrivate: true) } label: { Image(systemName: "eye.slash") }
            }
            .padding(.horizontal, 28)
            .padding(.vertical, 12)
            .background(Color(red: 23/255, green: 18/255, blue: 43/255))
        }
        .background(Color(red: 13/255, green: 10/255, blue: 23/255))
        .sheet(isPresented: $showTabsSheet) {
            NavigationStack {
                List {
                    ForEach(store.tabs) { tab in
                        Button {
                            store.selectTab(tab)
                            showTabsSheet = false
                        } label: {
                            HStack {
                                Image(systemName: tab.isPrivate ? "eye.slash.fill" : "globe")
                                VStack(alignment: .leading) {
                                    Text(tab.title).font(.headline)
                                    Text(tab.urlString).font(.caption).foregroundColor(.secondary).lineLimit(1)
                                }
                                Spacer()
                                if tab.id == store.activeTabID {
                                    Image(systemName: "checkmark.circle.fill").foregroundColor(.orange)
                                }
                            }
                        }
                    }
                    .onDelete { offsets in
                        for idx in offsets {
                            store.closeTab(store.tabs[idx].id)
                        }
                    }
                }
                .navigationTitle("Tabs")
                .toolbar {
                    ToolbarItem(placement: .topBarLeading) {
                        Button("Private +") {
                            store.newTab(isPrivate: true)
                            showTabsSheet = false
                        }
                    }
                    ToolbarItem(placement: .topBarTrailing) {
                        Button("New Tab") {
                            store.newTab(isPrivate: false)
                            showTabsSheet = false
                        }
                    }
                }
            }
        }
    }
}
