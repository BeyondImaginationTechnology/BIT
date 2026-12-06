import Foundation
import WebKit

struct BrowserTab: Identifiable {
    let id = UUID()
    var title: String
    var urlString: String
    var isPrivate: Bool
}

@MainActor
final class BrowserStore: ObservableObject {
    static let homeURL = "https://www.google.com"
    static let vpnProxyBase = "https://host.beyondimagination.co.technology/api/vpn-proxy.php?url="

    @Published var tabs: [BrowserTab] = [
        BrowserTab(title: "Beyond Browser", urlString: homeURL, isPrivate: false)
    ]
    @Published var activeTabID: UUID
    @Published var addressText: String = homeURL
    @Published var vpnEnabled: Bool {
        didSet {
            UserDefaults.standard.set(vpnEnabled, forKey: "beyond_browser_vpn_enabled")
        }
    }
    @Published var canGoBack: Bool = false
    @Published var canGoForward: Bool = false
    @Published var estimatedProgress: Double = 0
    @Published var isLoading: Bool = false

    weak var activeWebView: WKWebView?

    init() {
        let initial = BrowserTab(title: "Beyond Browser", urlString: Self.homeURL, isPrivate: false)
        self.tabs = [initial]
        self.activeTabID = initial.id
        self.vpnEnabled = UserDefaults.standard.bool(forKey: "beyond_browser_vpn_enabled")
    }

    var activeTab: BrowserTab? {
        tabs.first(where: { $0.id == activeTabID })
    }

    func normalizedURL(from input: String) -> String {
        let trimmed = input.trimmingCharacters(in: .whitespacesAndNewlines)
        if trimmed.isEmpty { return Self.homeURL }
        if trimmed.hasPrefix("http://") || trimmed.hasPrefix("https://") {
            return trimmed
        }
        if trimmed.contains(".") && !trimmed.contains(" ") {
            return "https://" + trimmed
        }
        let encoded = trimmed.addingPercentEncoding(withAllowedCharacters: .urlQueryAllowed) ?? trimmed
        return "https://www.google.com/search?q=\(encoded)"
    }

    func resolvedRequestURL(for rawURL: String) -> URL? {
        let target = normalizedURL(from: rawURL)
        if vpnEnabled && !target.hasPrefix(Self.vpnProxyBase) {
            let encoded = target.addingPercentEncoding(withAllowedCharacters: .urlQueryAllowed) ?? target
            return URL(string: Self.vpnProxyBase + encoded)
        }
        return URL(string: target)
    }

    func displayURL(from loadedURL: URL?) -> String {
        guard let loadedURL else { return addressText }
        let raw = loadedURL.absoluteString
        if raw.hasPrefix(Self.vpnProxyBase),
           let components = URLComponents(url: loadedURL, resolvingAgainstBaseURL: false),
           let inner = components.queryItems?.first(where: { $0.name == "url" })?.value {
            return inner
        }
        return raw
    }

    func navigate(to input: String) {
        let target = normalizedURL(from: input)
        addressText = target
        if let idx = tabs.firstIndex(where: { $0.id == activeTabID }) {
            tabs[idx].urlString = target
        }
        if let url = resolvedRequestURL(for: target) {
            activeWebView?.load(URLRequest(url: url))
        }
    }

    func toggleVPN() {
        vpnEnabled.toggle()
        let current = activeTab?.urlString ?? Self.homeURL
        navigate(to: current)
    }

    func newTab(isPrivate: Bool = false) {
        let tab = BrowserTab(
            title: isPrivate ? "Private Tab" : "New Tab",
            urlString: Self.homeURL,
            isPrivate: isPrivate
        )
        tabs.append(tab)
        activeTabID = tab.id
        addressText = Self.homeURL
    }

    func selectTab(_ tab: BrowserTab) {
        activeTabID = tab.id
        addressText = tab.urlString
    }

    func closeTab(_ id: UUID) {
        tabs.removeAll(where: { $0.id == id })
        if tabs.isEmpty {
            newTab(isPrivate: false)
        } else if activeTabID == id, let last = tabs.last {
            activeTabID = last.id
            addressText = last.urlString
        }
    }
}
