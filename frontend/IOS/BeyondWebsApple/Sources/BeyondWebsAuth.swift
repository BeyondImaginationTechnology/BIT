import AuthenticationServices
import Combine
import CryptoKit
import Foundation
import Security
import UIKit

enum WebsAuthError: Error, Equatable {
    case invalidResponse
    case unauthorized
}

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
final class BeyondWebsAuth: NSObject, ObservableObject, ASWebAuthenticationPresentationContextProviding {
    @Published private(set) var isSignedIn = false
    @Published private(set) var userID: Int?
    @Published private(set) var userEmail: String?
    @Published private(set) var userName: String?
    @Published private(set) var message: String?

    private var session: ASWebAuthenticationSession?
    private var verifier = ""
    private let service = "beyondwebs.technology.co.beyondimagination"
    private let account = "beyond-id-mobile-token"
    private let refreshAccount = "beyond-id-mobile-refresh-token"
    private let expiresAtKey = "beyond-webs-mobile-token-expires-at"
    let audience = "beyond-webs-ios"
    private let scheme = "beyondwebs"
    private var refreshTask: Task<String?, Never>?
    let baseURL = URL(string: "https://beyondimagination.co.technology")!

    var onSignInSuccess: ((String) async -> Void)?

    var accessToken: String? {
        KeychainHelper.read(service: service, account: account)
    }

    private struct JWTClaims: Decodable {
        let sub: Int?
        let aud: String?
        let scp: [String]?
    }

    private func decodeClaims(from token: String) -> JWTClaims? {
        let parts = token.components(separatedBy: ".")
        guard let payloadPart = parts.first else { return nil }
        var base64 = payloadPart.replacingOccurrences(of: "-", with: "+").replacingOccurrences(of: "_", with: "/")
        while base64.count % 4 != 0 {
            base64.append("=")
        }
        guard let data = Data(base64Encoded: base64) else { return nil }
        return try? JSONDecoder().decode(JWTClaims.self, from: data)
    }

    func restoreSession() async {
        guard let token = await usableAccessToken() else { return }
        isSignedIn = true
        if let claims = decodeClaims(from: token), let sub = claims.sub {
            userID = sub
        }
        do {
            let user = try await fetchIdentity(for: token)
            userID = user.id
            userEmail = user.email
            userName = user.name
            message = "Signed in with Beyond ID (#\(user.id))."
        } catch {
            if (error as? WebsAuthError) == .unauthorized {
                handleExpiredToken()
            } else {
                message = "Signed in with Beyond ID."
            }
        }
    }

    func signIn() {
        message = nil
        verifier = (UUID().uuidString + UUID().uuidString).replacingOccurrences(of: "-", with: "")
        let digest = SHA256.hash(data: Data(verifier.utf8))
        let challenge = Data(digest).base64EncodedString()
            .replacingOccurrences(of: "+", with: "-")
            .replacingOccurrences(of: "/", with: "_")
            .replacingOccurrences(of: "=", with: "")

        var components = URLComponents(url: baseURL.appending(path: "beyond-id/auth/login.php"), resolvingAgainstBaseURL: false)!
        components.queryItems = [
            URLQueryItem(name: "app", value: "beyond-webs"),
            URLQueryItem(name: "return", value: "/beyond-id/auth/mobile-complete.php?scheme=\(scheme)&code_challenge=\(challenge)")
        ]

        guard let url = components.url else {
            message = "Could not open Beyond ID sign-in."
            return
        }

        session = ASWebAuthenticationSession(url: url, callbackURLScheme: scheme) { [weak self] callback, error in
            guard let self else { return }
            Task { @MainActor in
                self.session = nil
                if let error {
                    let nsError = error as NSError
                    if nsError.domain != ASWebAuthenticationSessionErrorDomain
                        || nsError.code != ASWebAuthenticationSessionError.Code.canceledLogin.rawValue {
                        self.message = "Beyond ID sign-in could not be completed."
                    }
                    return
                }
                guard let callback else {
                    self.message = "Beyond ID did not return to Beyond Webs."
                    return
                }
                let items = URLComponents(url: callback, resolvingAgainstBaseURL: false)?.queryItems ?? []
                if let returnedError = items.first(where: { $0.name == "error" })?.value {
                    self.message = returnedError
                    return
                }
                guard let code = items.first(where: { $0.name == "code" })?.value else {
                    self.message = "Beyond ID returned no authorization code."
                    return
                }
                await self.exchange(code: code)
            }
        }

        session?.presentationContextProvider = self
        session?.prefersEphemeralWebBrowserSession = false
        if session?.start() != true {
            message = "Could not start Beyond ID session."
        }
    }

    func signOut() {
        let oldToken = accessToken
        let oldRefresh = KeychainHelper.read(service: service, account: refreshAccount)
        KeychainHelper.delete(service: service, account: account)
        KeychainHelper.delete(service: service, account: refreshAccount)
        UserDefaults.standard.removeObject(forKey: expiresAtKey)
        isSignedIn = false
        userID = nil
        userEmail = nil
        userName = nil
        message = "Signed out of Beyond ID."

        if let oldToken {
            Task {
                var request = URLRequest(url: baseURL.appending(path: "beyond-id/api/mobile-token-revoke.php"))
                request.httpMethod = "POST"
                request.setValue("Bearer \(oldToken)", forHTTPHeaderField: "Authorization")
                request.setValue("application/json", forHTTPHeaderField: "Content-Type")
                request.httpBody = try? JSONEncoder().encode(["refresh_token": oldRefresh ?? ""])
                _ = try? await URLSession.shared.data(for: request)
            }
        }
    }

    func handleExpiredToken() {
        KeychainHelper.delete(service: service, account: account)
        KeychainHelper.delete(service: service, account: refreshAccount)
        UserDefaults.standard.removeObject(forKey: expiresAtKey)
        isSignedIn = false
        userID = nil
        userEmail = nil
        userName = nil
        message = "Your Beyond ID session expired. Sign in again to manage your VPS."
    }

    func usableAccessToken() async -> String? {
        if let refreshTask { return await refreshTask.value }
        guard let token = accessToken else { return nil }
        if UserDefaults.standard.double(forKey: expiresAtKey) > Date().timeIntervalSince1970 + 60 {
            return token
        }
        guard let refresh = KeychainHelper.read(service: service, account: refreshAccount) else {
            handleExpiredToken()
            return nil
        }
        let task = Task { await self.rotateAccessToken(using: refresh) }
        refreshTask = task
        let renewed = await task.value
        refreshTask = nil
        return renewed
    }

    private func rotateAccessToken(using refresh: String) async -> String? {
        var request = URLRequest(url: baseURL.appending(path: "beyond-id/api/mobile-token-refresh.php"))
        request.httpMethod = "POST"
        request.setValue("application/json", forHTTPHeaderField: "Content-Type")
        request.httpBody = try? JSONEncoder().encode(["refresh_token": refresh, "audience": audience])

        do {
            let (data, response) = try await URLSession.shared.data(for: request)
            let payload = try? JSONDecoder().decode(BeyondWebsTokenResponse.self, from: data)
            guard let http = response as? HTTPURLResponse, http.statusCode == 200,
                  let token = payload?.accessToken, let nextRefresh = payload?.refreshToken else {
                handleExpiredToken()
                return nil
            }
            guard KeychainHelper.read(service: service, account: refreshAccount) == refresh else { return nil }
            guard KeychainHelper.save(token, service: service, account: account),
                  KeychainHelper.save(nextRefresh, service: service, account: refreshAccount) else { return nil }
            UserDefaults.standard.set(Date().timeIntervalSince1970 + Double(payload?.expiresIn ?? 900), forKey: expiresAtKey)
            return token
        } catch {
            return nil
        }
    }

    nonisolated func presentationAnchor(for session: ASWebAuthenticationSession) -> ASPresentationAnchor {
        MainActor.assumeIsolated {
            UIApplication.shared.connectedScenes
                .compactMap { $0 as? UIWindowScene }
                .flatMap(\.windows)
                .first { $0.isKeyWindow } ?? ASPresentationAnchor()
        }
    }

    private func exchange(code: String) async {
        var request = URLRequest(url: baseURL.appending(path: "beyond-id/api/mobile-token.php"))
        request.httpMethod = "POST"
        request.setValue("application/json", forHTTPHeaderField: "Content-Type")
        request.httpBody = try? JSONEncoder().encode([
            "code": code,
            "code_verifier": verifier,
            "device_id": deviceIdentifier(),
            "device_name": "Beyond Webs on \(UIDevice.current.model)",
            "token_version": "0.4"
        ])

        do {
            let (data, response) = try await URLSession.shared.data(for: request)
            let payload = try? JSONDecoder().decode(BeyondWebsTokenResponse.self, from: data)
            guard let http = response as? HTTPURLResponse, http.statusCode == 200,
                  let token = payload?.accessToken, !token.isEmpty,
                  let refresh = payload?.refreshToken else {
                message = payload?.error ?? "Beyond ID sign-in failed."
                return
            }
            guard KeychainHelper.save(token, service: service, account: account),
                  KeychainHelper.save(refresh, service: service, account: refreshAccount) else {
                message = "Could not store Beyond ID session securely."
                return
            }
            UserDefaults.standard.set(Date().timeIntervalSince1970 + Double(payload?.expiresIn ?? 900), forKey: expiresAtKey)
            isSignedIn = true

            if let claims = decodeClaims(from: token), let sub = claims.sub {
                userID = sub
            }

            if let user = try? await fetchIdentity(for: token) {
                userID = user.id
                userEmail = user.email
                userName = user.name
                message = "Signed in as \(user.name ?? user.email ?? "User #\(user.id)")."
            } else {
                let idText = userID.map { " (#\($0))" } ?? ""
                message = "Signed in with Beyond ID\(idText)."
            }
            await onSignInSuccess?(token)
        } catch {
            print("BeyondWebsAuth exchange error: \(error)")
            message = "Beyond ID connection error: \(error.localizedDescription)"
        }
    }

    private func deviceIdentifier() -> String {
        let key = "beyond-webs-ios-device-id"
        if let existing = UserDefaults.standard.string(forKey: key) { return existing }
        let value = UUID().uuidString.lowercased()
        UserDefaults.standard.set(value, forKey: key)
        return value
    }

    private func fetchIdentity(for token: String) async throws -> BeyondWebsIdentityResponse.User {
        var request = URLRequest(url: baseURL.appending(path: "beyond-id/api/mobile-session.php"))
        request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        request.setValue(audience, forHTTPHeaderField: "X-Beyond-App")
        let (data, response) = try await URLSession.shared.data(for: request)
        guard let http = response as? HTTPURLResponse else { throw WebsAuthError.invalidResponse }
        if http.statusCode == 401 { throw WebsAuthError.unauthorized }
        guard http.statusCode == 200 else { throw WebsAuthError.invalidResponse }
        let session = try JSONDecoder().decode(BeyondWebsIdentityResponse.self, from: data)
        guard session.ok, session.authenticated, session.user.id > 0 else { throw WebsAuthError.invalidResponse }
        return session.user
    }
}
