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
    @Published private(set) var userEmail = ""
    @Published private(set) var authError: String?

    private var session: ASWebAuthenticationSession?
    private var verifier = ""
    private let service = "beyondphone.technology.co.beyondimagination"
    private let accessAccount = "beyond-id-mobile-token"
    private let refreshAccount = "beyond-id-mobile-refresh-token"
    let audience = "beyond-phone-ios"
    private let scheme = "beyondphone"
    let baseURL = URL(string: "https://beyondimagination.co.technology")!

    var accessToken: String? {
        KeychainHelper.read(service: service, account: accessAccount)
    }

    private var refreshToken: String? {
        KeychainHelper.read(service: service, account: refreshAccount)
    }

    func restoreSession() async {
        if let token = accessToken, !token.isEmpty {
            isSignedIn = true
        } else if refreshToken != nil {
            _ = await refreshAccessToken()
        }
    }

    func updateProfile(name: String?, email: String?) {
        if let name, !name.isEmpty {
            userName = name
        }
        if let email, !email.isEmpty {
            userEmail = email
        }
    }

    func signIn(onComplete: @escaping (String?) async -> Void) {
        authError = nil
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

        session = ASWebAuthenticationSession(url: url, callbackURLScheme: scheme) { [weak self] callbackURL, error in
            guard let self else { return }
            Task { @MainActor in
                self.session = nil
                guard let callbackURL,
                      let items = URLComponents(url: callbackURL, resolvingAgainstBaseURL: false)?.queryItems else {
                    if error == nil {
                        self.authError = "Sign-in did not complete."
                    }
                    return
                }
                if let errMsg = items.first(where: { $0.name == "error" })?.value {
                    self.authError = errMsg
                    return
                }
                guard let code = items.first(where: { $0.name == "code" })?.value else {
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
        let deviceName = UIDevice.current.name
        let body: [String: String] = [
            "grant_type": "authorization_code",
            "code": code,
            "code_verifier": verifier,
            "audience": audience,
            "device_name": deviceName
        ]
        req.httpBody = try? JSONSerialization.data(withJSONObject: body)
        guard let (data, resp) = try? await URLSession.shared.data(for: req),
              let http = resp as? HTTPURLResponse, http.statusCode == 200,
              let json = try? JSONSerialization.jsonObject(with: data) as? [String: Any],
              let token = json["access_token"] as? String else {
            authError = "Unable to exchange Beyond ID authorization code."
            return
        }
        _ = KeychainHelper.save(token, service: service, account: accessAccount)
        if let refresh = json["refresh_token"] as? String, !refresh.isEmpty {
            _ = KeychainHelper.save(refresh, service: service, account: refreshAccount)
        }
        isSignedIn = true
        authError = nil
        await onComplete(token)
    }

    func refreshAccessToken() async -> String? {
        guard let currentRefresh = refreshToken, !currentRefresh.isEmpty else {
            return nil
        }
        var req = URLRequest(url: baseURL.appending(path: "beyond-id/api/mobile-token-refresh.php"))
        req.httpMethod = "POST"
        req.setValue("application/json", forHTTPHeaderField: "Content-Type")
        let body: [String: String] = [
            "refresh_token": currentRefresh,
            "audience": audience
        ]
        req.httpBody = try? JSONSerialization.data(withJSONObject: body)
        guard let (data, resp) = try? await URLSession.shared.data(for: req),
              let http = resp as? HTTPURLResponse, http.statusCode == 200,
              let json = try? JSONSerialization.jsonObject(with: data) as? [String: Any],
              let newAccess = json["access_token"] as? String else {
            signOut()
            return nil
        }
        _ = KeychainHelper.save(newAccess, service: service, account: accessAccount)
        if let newRefresh = json["refresh_token"] as? String, !newRefresh.isEmpty {
            _ = KeychainHelper.save(newRefresh, service: service, account: refreshAccount)
        }
        isSignedIn = true
        return newAccess
    }

    func signOut() {
        KeychainHelper.delete(service: service, account: accessAccount)
        KeychainHelper.delete(service: service, account: refreshAccount)
        isSignedIn = false
        userName = "Beyond Operator"
        userEmail = ""
    }

    func presentationAnchor(for session: ASWebAuthenticationSession) -> ASPresentationAnchor {
        UIApplication.shared.connectedScenes
            .compactMap { $0 as? UIWindowScene }
            .flatMap(\.windows)
            .first(where: \.isKeyWindow) ?? ASPresentationAnchor()
    }
}
