import SwiftUI
import WebKit
import UIKit

@MainActor
public struct AcademyWebView: UIViewRepresentable {
    public let url: URL

    public init(url: URL = URL(string: "https://beyondimagination.co.technology/beyond-ancient/academy.php")!) {
        self.url = url
    }

    public func makeUIView(context: Context) -> WKWebView {
        let configuration = WKWebViewConfiguration()
        configuration.allowsInlineMediaPlayback = true
        let webView = WKWebView(frame: .zero, configuration: configuration)
        webView.isOpaque = false
        webView.backgroundColor = UIColor.systemBackground
        let request = URLRequest(url: url)
        webView.load(request)
        return webView
    }

    public func updateUIView(_ uiView: WKWebView, context: Context) {}
}
