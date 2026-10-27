import AuthenticationServices
import Combine
import CryptoKit
import Foundation
import Security
import UIKit

enum KeychainHelper {
    static func save(_ value: String, service: String, account: String) -> Bool {
        let data = Data(value.utf8)
        let query: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrService as String: service,
            kSecAttrAccount as String: account
        ]
        SecItemDelete(query as CFDictionary)
        var attributes = query
        attributes[kSecValueData as String] = data
        attributes[kSecAttrAccessible as String] = kSecAttrAccessibleAfterFirstUnlockThisDeviceOnly
        return SecItemAdd(attributes as CFDictionary, nil) == errSecSuccess
    }

    static func read(service: String, account: String) -> String? {
        let query: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrService as String: service,
            kSecAttrAccount as String: account,
            kSecReturnData as String: true,
            kSecMatchLimit as String: kSecMatchLimitOne
        ]
        var result: AnyObject?
        guard SecItemCopyMatching(query as CFDictionary, &result) == errSecSuccess,
              let data = result as? Data else { return nil }
        return String(data: data, encoding: .utf8)
    }

    static func delete(service: String, account: String) {
        let query: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrService as String: service,
            kSecAttrAccount as String: account
        ]
        SecItemDelete(query as CFDictionary)
    }
}

@MainActor
final class BeyondPhoneAuth: NSObject, ObservableObject, ASWebAuthenticationPresentationContextProviding {
    @Published private(set) var isSignedIn = false
    @Published private(set) var userName = "Beyond Operator"
    @Published private(set) var message: String?

    private var session: ASWebAuthenticationSession?
    private var verifier = ""
    private let service = "beyondphone.technology.co.beyondimagination"
    private let account = "beyond-id-mobile-token"
    let audience = "beyond-phone-ios"
    private let scheme = "beyondphone"
    let baseURL = URL(string: "https://beyondimagination.co.technology")!

    var accessToken: String? {
        KeychainHelper.read(service: service, account: account)
    }

    func restoreSession() async {
        if let token = accessToken, !token.isEmpty {
            isSignedIn = true
        }
    }

    func signIn(onComplete: @escaping (String?) async -> Void) {
        verifier = (UUID().uuidString + UUID().uuidString).replacingOccurrences(of: "-", with: "")
        let digest = SHA256.hash(data: Data(verifier.utf8))
        let challenge = Data(digest).base64EncodedString()
            .replacingOccurrences(of: "+", with: "-")
            .replacingOccurrences(of: "/", with: "_")
            .replacingOccurrences(of: "=", with: "")

        var components = URLComponents(url: baseURL.appending(path: "beyond-id/auth/login.php"), resolvingAgainstBaseURL: false)!
        components.queryItems = [
            URLQueryItem(name: "app", value: "beyond-phone"),
            URLQueryItem(name: "return", value: "/beyond-id/auth/mobile-complete.php?scheme=\(scheme)&code_challenge=\(challenge)")
        ]
        guard let url = components.url else { return }

        session = ASWebAuthenticationSession(url: url, callbackURLScheme: scheme) { [weak self] callbackURL, _ in
            guard let self else { return }
            Task { @MainActor in
                self.session = nil
                guard let callbackURL,
                      let items = URLComponents(url: callbackURL, resolvingAgainstBaseURL: false)?.queryItems,
                      let code = items.first(where: { $0.name == "code" })?.value else {
                    return
                }
                await self.exchangeCode(code, onComplete: onComplete)
            }
        }
        session?.presentationContextProvider = self
        session?.prefersEphemeralWebBrowserSession = false
        session?.start()
    }

    private func exchangeCode(_ code: String, onComplete: @escaping (String?) async -> Void) async {
        var req = URLRequest(url: baseURL.appending(path: "beyond-id/api/mobile-token.php"))
        req.httpMethod = "POST"
        req.setValue("application/json", forHTTPHeaderField: "Content-Type")
        let body: [String: String] = [
            "grant_type": "authorization_code",
            "code": code,
            "code_verifier": verifier,
            "audience": audience
        ]
        req.httpBody = try? JSONSerialization.data(withJSONObject: body)
        guard let (data, resp) = try? await URLSession.shared.data(for: req),
              let http = resp as? HTTPURLResponse, http.statusCode == 200,
              let json = try? JSONSerialization.jsonObject(with: data) as? [String: Any],
              let token = json["access_token"] as? String else {
            return
        }
        _ = KeychainHelper.save(token, service: service, account: account)
        isSignedIn = true
        await onComplete(token)
    }

    func signOut() {
        KeychainHelper.delete(service: service, account: account)
        isSignedIn = false
    }

    func presentationAnchor(for session: ASWebAuthenticationSession) -> ASPresentationAnchor {
        UIApplication.shared.connectedScenes
            .compactMap { $0 as? UIWindowScene }
            .flatMap(\.windows)
            .first(where: \.isKeyWindow) ?? ASPresentationAnchor()
    }
}
