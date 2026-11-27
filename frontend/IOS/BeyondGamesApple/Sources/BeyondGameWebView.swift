import SwiftUI
import WebKit

public struct BeyondGameWebView: UIViewRepresentable {
    public let url: URL
    public let gameSlug: String
    public var onScoreReported: ((Int) -> Void)?

    public init(url: URL, gameSlug: String, onScoreReported: ((Int) -> Void)? = nil) {
        self.url = url
        self.gameSlug = gameSlug
        self.onScoreReported = onScoreReported
    }

    public func makeCoordinator() -> Coordinator {
        Coordinator(gameSlug: gameSlug, onScoreReported: onScoreReported)
    }

    public func makeUIView(context: Context) -> WKWebView {
        let contentController = WKUserContentController()
        contentController.add(LeakFreeScriptHandler(delegate: context.coordinator), name: "beyondGames")

        let config = WKWebViewConfiguration()
        config.userContentController = contentController
        config.allowsInlineMediaPlayback = true
        config.mediaTypesRequiringUserActionForPlayback = []

        let webView = WKWebView(frame: .zero, configuration: config)
        webView.isOpaque = false
        webView.backgroundColor = UIColor(hex: "#090718")
        webView.scrollView.backgroundColor = UIColor(hex: "#090718")
        webView.navigationDelegate = context.coordinator
        webView.load(URLRequest(url: url))
        return webView
    }

    public func updateUIView(_ uiView: WKWebView, context: Context) {}

    public final class Coordinator: NSObject, WKScriptMessageHandler, WKNavigationDelegate {
        let gameSlug: String
        let onScoreReported: ((Int) -> Void)?

        init(gameSlug: String, onScoreReported: ((Int) -> Void)?) {
            self.gameSlug = gameSlug
            self.onScoreReported = onScoreReported
        }

        public func userContentController(_ userContentController: WKUserContentController, didReceive message: WKScriptMessage) {
            guard let body = message.body as? [String: Any],
                  let action = body["action"] as? String else { return }

            let hapticsOn = GamesStore.shared.hapticsEnabled
            switch action {
            case "haptic":
                HapticsAndAudio.shared.tap(style: .medium, enabled: hapticsOn)
            case "score":
                if let pts = body["score"] as? Int {
                    GamesStore.shared.recordGameSession(slug: gameSlug, score: pts)
                    onScoreReported?(pts)
                }
            default:
                break
            }
        }

        public func webView(
            _ webView: WKWebView,
            decidePolicyFor navigationAction: WKNavigationAction,
            decisionHandler: @escaping (WKNavigationActionPolicy) -> Void
        ) {
            guard let targetURL = navigationAction.request.url,
                  let host = targetURL.host?.lowercased() else {
                decisionHandler(.allow)
                return
            }
            if host.hasSuffix("beyondimagination.co.technology") || host == "localhost" {
                decisionHandler(.allow)
            } else {
                decisionHandler(.cancel)
            }
        }
    }
}

private final class LeakFreeScriptHandler: NSObject, WKScriptMessageHandler {
    weak var delegate: WKScriptMessageHandler?

    init(delegate: WKScriptMessageHandler) {
        self.delegate = delegate
    }

    func userContentController(_ userContentController: WKUserContentController, didReceive message: WKScriptMessage) {
        delegate?.userContentController(userContentController, didReceive: message)
    }
}
