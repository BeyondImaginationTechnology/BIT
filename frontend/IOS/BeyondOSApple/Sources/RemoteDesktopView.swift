import SwiftUI
import WebKit

struct RemoteDesktopSheet: View {
    let ticketResponse: BeyondWebsTicketResponse
    let flavour: String
    @Environment(\.dismiss) private var dismiss

    var body: some View {
        ZStack(alignment: .topTrailing) {
            Color.black.ignoresSafeArea()
            GatewayDesktopWebView(ticketResponse: ticketResponse, flavour: flavour)
                .ignoresSafeArea()

            Button {
                dismiss()
            } label: {
                HStack(spacing: 6) {
                    Image(systemName: "xmark.circle.fill")
                    Text("Disconnect")
                        .font(.caption.weight(.bold))
                }
                .padding(.horizontal, 12)
                .padding(.vertical, 8)
                .background(.ultraThinMaterial)
                .foregroundStyle(.white)
                .clipShape(Capsule())
                .overlay(Capsule().stroke(Color.white.opacity(0.2), lineWidth: 1))
            }
            .padding(.top, 12)
            .padding(.trailing, 16)
        }
        .preferredColorScheme(.dark)
    }
}

private struct GatewayDesktopWebView: UIViewRepresentable {
    let ticketResponse: BeyondWebsTicketResponse
    let flavour: String

    func makeUIView(context: Context) -> WKWebView {
        let config = WKWebViewConfiguration()
        config.websiteDataStore = .nonPersistent()
        config.allowsInlineMediaPlayback = true

        let webView = WKWebView(frame: .zero, configuration: config)
        webView.isOpaque = false
        webView.backgroundColor = .black
        webView.scrollView.backgroundColor = .black
        webView.scrollView.bounces = false

        if let playerUrl = ticketResponse.playerUrl, let targetURL = URL(string: playerUrl) {
            webView.load(URLRequest(url: targetURL))
            return webView
        }

        let escapedGateway = ticketResponse.gatewayOrigin
            .replacingOccurrences(of: "\\", with: "\\\\")
            .replacingOccurrences(of: "\"", with: "\\\"")
        let escapedTicket = ticketResponse.ticket
            .replacingOccurrences(of: "\\", with: "\\\\")
            .replacingOccurrences(of: "\"", with: "\\\"")

        let bootstrapHTML = """
        <!doctype html>
        <html>
        <head>
          <meta charset="utf-8">
          <meta name="viewport" content="width=device-width,initial-scale=1">
          <style>
            body { margin:0; background:#080518; color:#fbf8ff; font-family:-apple-system,sans-serif; display:grid; place-items:center; height:100vh; }
          </style>
        </head>
        <body>
          <div>Connecting to BIT OS \(flavour)…</div>
          <form id="f" method="post" action="\(escapedGateway)/auth/exchange">
            <input type="hidden" name="ticket" value="\(escapedTicket)">
          </form>
          <script>document.getElementById('f').submit();</script>
        </body>
        </html>
        """
        webView.loadHTMLString(bootstrapHTML, baseURL: URL(string: "https://host.beyondimagination.co.technology"))
        return webView
    }

    func updateUIView(_ uiView: WKWebView, context: Context) {}
}
