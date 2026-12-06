import SwiftUI
import WebKit

struct BrowserWebView: UIViewRepresentable {
    @EnvironmentObject var store: BrowserStore
    let tab: BrowserTab

    func makeCoordinator() -> Coordinator {
        Coordinator(store: store)
    }

    func makeUIView(context: Context) -> WKWebView {
        let config = WKWebViewConfiguration()
        config.allowsInlineMediaPlayback = true
        if tab.isPrivate {
            config.websiteDataStore = .nonPersistent()
        }

        let webView = WKWebView(frame: .zero, configuration: config)
        webView.navigationDelegate = context.coordinator
        webView.allowsBackForwardNavigationGestures = true
        webView.isOpaque = false
        webView.backgroundColor = UIColor(red: 13/255, green: 10/255, blue: 23/255, alpha: 1)

        context.coordinator.observe(webView)
        store.activeWebView = webView

        if let url = store.resolvedRequestURL(for: tab.urlString) {
            webView.load(URLRequest(url: url))
        }
        return webView
    }

    func updateUIView(_ webView: WKWebView, context: Context) {
        store.activeWebView = webView
    }

    final class Coordinator: NSObject, WKNavigationDelegate {
        private let store: BrowserStore
        private var progressObservation: NSKeyValueObservation?
        private var backObservation: NSKeyValueObservation?
        private var forwardObservation: NSKeyValueObservation?

        init(store: BrowserStore) {
            self.store = store
        }

        func observe(_ webView: WKWebView) {
            progressObservation = webView.observe(\.estimatedProgress, options: [.new]) { [weak self] view, _ in
                Task { @MainActor in
                    self?.store.estimatedProgress = view.estimatedProgress
                    self?.store.isLoading = view.isLoading
                }
            }
            backObservation = webView.observe(\.canGoBack, options: [.new]) { [weak self] view, _ in
                Task { @MainActor in
                    self?.store.canGoBack = view.canGoBack
                }
            }
            forwardObservation = webView.observe(\.canGoForward, options: [.new]) { [weak self] view, _ in
                Task { @MainActor in
                    self?.store.canGoForward = view.canGoForward
                }
            }
        }

        func webView(_ webView: WKWebView, decidePolicyFor navigationAction: WKNavigationAction) async -> WKNavigationActionPolicy {
            if let url = navigationAction.request.url?.absoluteString,
               await store.vpnEnabled,
               !url.hasPrefix(BrowserStore.vpnProxyBase),
               navigationAction.navigationType == .linkActivated {
                await MainActor.run {
                    store.navigate(to: url)
                }
                return .cancel
            }
            return .allow
        }

        func webView(_ webView: WKWebView, didFinish navigation: WKNavigation!) {
            Task { @MainActor in
                let display = store.displayURL(from: webView.url)
                store.addressText = display
                if let idx = store.tabs.firstIndex(where: { $0.id == store.activeTabID }) {
                    store.tabs[idx].urlString = display
                    if let title = webView.title, !title.isEmpty {
                        store.tabs[idx].title = title
                    }
                }
            }
        }
    }
}
