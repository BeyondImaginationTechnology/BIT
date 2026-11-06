import AuthenticationServices
import Combine
import CryptoKit
import Foundation
import Security
import SwiftUI
import UIKit

struct KitchenBankAccount: Identifiable, Codable, Hashable {
    var id: String
    var institution: String // "scotiabank" | "td"
    var institutionName: String
    var institutionNumber: String
    var accountName: String
    var currency: String
    var maskedNumber: String
    var availableBalance: Double
    var connected: Bool
    var lastSyncedAt: String?

    enum CodingKeys: String, CodingKey {
        case id
        case institution
        case institutionName = "institution_name"
        case institutionNumber = "institution_number"
        case accountName = "account_name"
        case currency
        case maskedNumber = "masked_number"
        case availableBalance = "available_balance"
        case connected
        case lastSyncedAt = "last_synced_at"
    }

    init(
        id: String,
        institution: String,
        institutionName: String,
        institutionNumber: String,
        accountName: String,
        currency: String = "CAD",
        maskedNumber: String,
        availableBalance: Double = 0,
        connected: Bool = false,
        lastSyncedAt: String? = nil
    ) {
        self.id = id
        self.institution = institution
        self.institutionName = institutionName
        self.institutionNumber = institutionNumber
        self.accountName = accountName
        self.currency = currency
        self.maskedNumber = maskedNumber
        self.availableBalance = availableBalance
        self.connected = connected
        self.lastSyncedAt = lastSyncedAt
    }

    init(from decoder: Decoder) throws {
        let c = try decoder.container(keyedBy: CodingKeys.self)
        if let intId = try? c.decode(Int.self, forKey: .id) {
            id = String(intId)
        } else {
            id = (try? c.decode(String.self, forKey: .id)) ?? UUID().uuidString
        }
        let inst = (try? c.decode(String.self, forKey: .institution))?.lowercased() ?? "scotiabank"
        institution = inst == "td" ? "td" : "scotiabank"
        institutionName = (try? c.decodeIfPresent(String.self, forKey: .institutionName)) ?? (institution == "td" ? "TD Canada Trust" : "Scotiabank")
        institutionNumber = (try? c.decodeIfPresent(String.self, forKey: .institutionNumber)) ?? (institution == "td" ? "004" : "002")
        accountName = (try? c.decodeIfPresent(String.self, forKey: .accountName)) ?? (institution == "td" ? "TD All-Inclusive Banking" : "Momentum Plus Chequing")
        currency = (try? c.decodeIfPresent(String.self, forKey: .currency)) ?? "CAD"
        maskedNumber = (try? c.decodeIfPresent(String.self, forKey: .maskedNumber)) ?? (institution == "td" ? "•••• 7104" : "•••• 4802")
        availableBalance = (try? c.decodeIfPresent(Double.self, forKey: .availableBalance)) ?? 0
        connected = (try? c.decodeIfPresent(Bool.self, forKey: .connected)) ?? false
        lastSyncedAt = try? c.decodeIfPresent(String.self, forKey: .lastSyncedAt)
    }

    static let defaults: [KitchenBankAccount] = [
        KitchenBankAccount(
            id: "scotiabank",
            institution: "scotiabank",
            institutionName: "Scotiabank",
            institutionNumber: "002",
            accountName: "Momentum Plus Chequing",
            maskedNumber: "•••• 4802"
        ),
        KitchenBankAccount(
            id: "td",
            institution: "td",
            institutionName: "TD Canada Trust",
            institutionNumber: "004",
            accountName: "TD All-Inclusive Banking",
            maskedNumber: "•••• 7104"
        )
    ]
}

private struct KitchenWalletPayload: Decodable {
    struct BudgetPayload: Decodable {
        let source_mode: String?
        let allocation_percent: Double?
        let auto_sync_from_banks: Bool?
        let pay_cycle: String?
        let pay_period_budget: Double?
        let meal_budget: Double?
    }
    let ok: Bool
    let authenticated: Bool?
    let bank_accounts: [KitchenBankAccount]?
    let grocery_budget: BudgetPayload?
}

private struct KitchenTokenResponse: Decodable {
    let access_token: String?
    let refresh_token: String?
    let expires_in: Int?
    let error: String?
}

@MainActor
final class KitchenBankSyncStore: NSObject, ObservableObject, ASWebAuthenticationPresentationContextProviding {
    @Published var bankAccounts: [KitchenBankAccount] = KitchenBankAccount.defaults
    @Published var sourceMode: String = "combined"
    @Published var allocationPercent: Double = 15
    @Published var autoSync: Bool = true
    @Published private(set) var isSignedIn = false
    @Published private(set) var isSyncing = false
    @Published var statusNote: String?

    var onBudgetSynced: ((_ payBudget: Double, _ mealBudget: Double, _ payCycle: String?) -> Void)?

    private var session: ASWebAuthenticationSession?
    private var verifier = ""
    private let service = "technology.co.beyondimagination.beyondkitchen"
    private let tokenKey = "beyond-kitchen-access-token"
    private let refreshKey = "beyond-kitchen-refresh-token"
    private let expiresKey = "beyond-kitchen-token-expires"
    private let localCacheKey = "beyond.kitchen.localBanks.v1"
    private let audience = "beyond-kitchen-ios"
    private let scheme = "beyondkitchen"
    private let baseURL = URL(string: "https://beyondimagination.co.technology")!

    override init() {
        super.init()
        loadLocalCache()
    }

    var scotiaAccount: KitchenBankAccount {
        bankAccounts.first { $0.institution == "scotiabank" } ?? KitchenBankAccount.defaults[0]
    }

    var tdAccount: KitchenBankAccount {
        bankAccounts.first { $0.institution == "td" } ?? KitchenBankAccount.defaults[1]
    }

    var combinedBalance: Double {
        (scotiaAccount.connected ? scotiaAccount.availableBalance : 0) + (tdAccount.connected ? tdAccount.availableBalance : 0)
    }

    var activeSourceBalance: Double {
        switch sourceMode {
        case "scotiabank": return scotiaAccount.connected ? scotiaAccount.availableBalance : 0
        case "td": return tdAccount.connected ? tdAccount.availableBalance : 0
        default: return combinedBalance
        }
    }

    var hasConnectedBanks: Bool {
        bankAccounts.contains(where: \.connected)
    }

    func computedGroceryBudget(for payCycle: String) -> (payBudget: Double, mealBudget: Double)? {
        guard autoSync, sourceMode != "fixed", activeSourceBalance > 0 else { return nil }
        let cap = min(1500, max(20, (activeSourceBalance * (allocationPercent / 100.0)).rounded()))
        let divisor = payCycle == "biweekly" ? 8.0 : (payCycle == "weekly" ? 4.0 : 1.0)
        let meal = min(80, max(6, (cap / divisor).rounded()))
        return (cap, meal)
    }

    func restoreAndSync(currentPayCycle: String) async {
        guard let token = await usableToken() else {
            isSignedIn = false
            return
        }
        isSignedIn = true
        await fetchRemoteWallet(token: token, currentPayCycle: currentPayCycle)
    }

    func signInWithBeyondID(currentPayCycle: String) {
        statusNote = nil
        verifier = (UUID().uuidString + UUID().uuidString).replacingOccurrences(of: "-", with: "")
        let digest = SHA256.hash(data: Data(verifier.utf8))
        let challenge = Data(digest).base64EncodedString()
            .replacingOccurrences(of: "+", with: "-")
            .replacingOccurrences(of: "/", with: "_")
            .replacingOccurrences(of: "=", with: "")

        var components = URLComponents(url: baseURL.appending(path: "beyond-id/auth/login.php"), resolvingAgainstBaseURL: false)!
        components.queryItems = [
            URLQueryItem(name: "app", value: "beyond-kitchen"),
            URLQueryItem(name: "return", value: "/beyond-id/auth/mobile-complete.php?scheme=\(scheme)&code_challenge=\(challenge)")
        ]
        guard let url = components.url else { return }

        session = ASWebAuthenticationSession(url: url, callbackURLScheme: scheme) { [weak self] callback, error in
            guard let self else { return }
            Task { @MainActor in
                self.session = nil
                guard error == nil, let callback else { return }
                let items = URLComponents(url: callback, resolvingAgainstBaseURL: false)?.queryItems ?? []
                guard let code = items.first(where: { $0.name == "code" })?.value else { return }
                await self.exchangeCode(code, currentPayCycle: currentPayCycle)
            }
        }
        session?.presentationContextProvider = self
        session?.prefersEphemeralWebBrowserSession = false
        _ = session?.start()
    }

    func signOut() {
        KitchenKeychain.delete(service: service, account: tokenKey)
        KitchenKeychain.delete(service: service, account: refreshKey)
        UserDefaults.standard.removeObject(forKey: expiresKey)
        isSignedIn = false
        statusNote = "Disconnected from Beyond ID. Local bank budget remains active."
    }

    func connectOrUpdateBank(institution: String, balance: Double, lastFour: String, payCycle: String) async {
        let safeBal = max(0, balance)
        let digits = lastFour.filter(\.isNumber)
        let nowIso = ISO8601DateFormatter().string(from: Date())

        if let idx = bankAccounts.firstIndex(where: { $0.institution == institution }) {
            bankAccounts[idx].availableBalance = safeBal
            bankAccounts[idx].connected = true
            if digits.count >= 4 {
                bankAccounts[idx].maskedNumber = "•••• \(digits.suffix(4))"
            }
            bankAccounts[idx].lastSyncedAt = nowIso
        }
        saveLocalCache()
        if let synced = computedGroceryBudget(for: payCycle) {
            onBudgetSynced?(synced.payBudget, synced.mealBudget, nil)
        }

        guard let token = await usableToken() else {
            statusNote = "\(institution == "td" ? "TD Canada Trust" : "Scotiabank") synced."
            return
        }
        await postWalletMutation(token: token, payload: [
            "action": "connect_bank",
            "institution": institution,
            "available_balance": safeBal,
            "last_four": String(digits.suffix(4)),
            "currency": "CAD"
        ])
    }

    func syncAllBanks(payCycle: String) async {
        isSyncing = true
        defer { isSyncing = false }

        if let token = await usableToken() {
            await postWalletMutation(token: token, payload: ["action": "sync_banks"])
        } else if let synced = computedGroceryBudget(for: payCycle) {
            onBudgetSynced?(synced.payBudget, synced.mealBudget, nil)
            statusNote = "Scotiabank & TD grocery allocation refreshed."
        }
    }

    func updateAllocationSettings(source: String, percent: Double, payCycle: String, currentPayBudget: Double, currentMealBudget: Double) async {
        sourceMode = source
        allocationPercent = percent
        autoSync = source != "fixed"
        saveLocalCache()

        var nextPay = currentPayBudget
        var nextMeal = currentMealBudget
        if let synced = computedGroceryBudget(for: payCycle) {
            nextPay = synced.payBudget
            nextMeal = synced.mealBudget
            onBudgetSynced?(nextPay, nextMeal, nil)
        }

        if let token = await usableToken() {
            await postWalletMutation(token: token, payload: [
                "action": "save_grocery_budget",
                "source_mode": sourceMode,
                "allocation_percent": allocationPercent,
                "auto_sync_from_banks": autoSync,
                "pay_cycle": payCycle,
                "pay_period_budget": nextPay,
                "meal_budget": nextMeal,
                "currency": "CAD"
            ])
        }
    }

    private func fetchRemoteWallet(token: String, currentPayCycle: String) async {
        isSyncing = true
        defer { isSyncing = false }

        var req = URLRequest(url: baseURL.appending(path: "beyond-id/api/wallet.php"))
        req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        req.setValue(audience, forHTTPHeaderField: "X-Beyond-App")
        req.setValue("application/json", forHTTPHeaderField: "Accept")

        do {
            let (data, response) = try await URLSession.shared.data(for: req)
            guard let http = response as? HTTPURLResponse, http.statusCode == 200 else { return }
            let decoded = try JSONDecoder().decode(KitchenWalletPayload.self, from: data)
            guard decoded.ok, decoded.authenticated == true else { return }
            if let banks = decoded.bank_accounts, !banks.isEmpty {
                bankAccounts = banks
            }
            if let gb = decoded.grocery_budget {
                sourceMode = gb.source_mode ?? sourceMode
                allocationPercent = gb.allocation_percent ?? allocationPercent
                autoSync = gb.auto_sync_from_banks ?? autoSync
                if let pb = gb.pay_period_budget, pb > 0, let mb = gb.meal_budget, mb > 0 {
                    onBudgetSynced?(pb.rounded(), mb.rounded(), gb.pay_cycle)
                }
            }
            saveLocalCache()
            statusNote = "Synced with Beyond Pay Wallet."
        } catch {
            // Keep local cached bank balances
        }
    }

    private func postWalletMutation(token: String, payload: [String: Any]) async {
        isSyncing = true
        defer { isSyncing = false }

        var req = URLRequest(url: baseURL.appending(path: "beyond-id/api/wallet.php"))
        req.httpMethod = "POST"
        req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        req.setValue(audience, forHTTPHeaderField: "X-Beyond-App")
        req.setValue("application/json", forHTTPHeaderField: "Content-Type")
        req.httpBody = try? JSONSerialization.data(withJSONObject: payload)

        do {
            let (data, response) = try await URLSession.shared.data(for: req)
            guard let http = response as? HTTPURLResponse, http.statusCode == 200 else { return }
            let decoded = try JSONDecoder().decode(KitchenWalletPayload.self, from: data)
            if let banks = decoded.bank_accounts, !banks.isEmpty {
                bankAccounts = banks
            }
            if let gb = decoded.grocery_budget, let pb = gb.pay_period_budget, pb > 0, let mb = gb.meal_budget, mb > 0 {
                onBudgetSynced?(pb.rounded(), mb.rounded(), gb.pay_cycle)
            }
            saveLocalCache()
            statusNote = "Synced with Beyond Pay Wallet."
        } catch {}
    }

    private func exchangeCode(_ code: String, currentPayCycle: String) async {
        var req = URLRequest(url: baseURL.appending(path: "beyond-id/api/mobile-token.php"))
        req.httpMethod = "POST"
        req.setValue("application/json", forHTTPHeaderField: "Content-Type")
        let devId = UserDefaults.standard.string(forKey: "beyond.kitchen.deviceId") ?? {
            let v = UUID().uuidString.lowercased()
            UserDefaults.standard.set(v, forKey: "beyond.kitchen.deviceId")
            return v
        }()
        req.httpBody = try? JSONEncoder().encode([
            "code": code,
            "code_verifier": verifier,
            "device_id": devId,
            "device_name": "Beyond Kitchen on \(UIDevice.current.model)",
            "token_version": "0.4"
        ])

        do {
            let (data, response) = try await URLSession.shared.data(for: req)
            let tok = try JSONDecoder().decode(KitchenTokenResponse.self, from: data)
            guard let http = response as? HTTPURLResponse, http.statusCode == 200,
                  let access = tok.access_token, let refresh = tok.refresh_token else {
                statusNote = tok.error ?? "Beyond ID sign-in failed."
                return
            }
            guard KitchenKeychain.save(access, service: service, account: tokenKey),
                  KitchenKeychain.save(refresh, service: service, account: refreshKey) else { return }
            UserDefaults.standard.set(Date().timeIntervalSince1970 + Double(tok.expires_in ?? 900), forKey: expiresKey)
            isSignedIn = true
            await fetchRemoteWallet(token: access, currentPayCycle: currentPayCycle)
        } catch {
            statusNote = "Could not connect to Beyond ID."
        }
    }

    private func usableToken() async -> String? {
        guard let token = KitchenKeychain.read(service: service, account: tokenKey) else { return nil }
        if UserDefaults.standard.double(forKey: expiresKey) > Date().timeIntervalSince1970 + 60 {
            return token
        }
        guard let refresh = KitchenKeychain.read(service: service, account: refreshKey) else { return nil }
        var req = URLRequest(url: baseURL.appending(path: "beyond-id/api/mobile-token-refresh.php"))
        req.httpMethod = "POST"
        req.setValue("application/json", forHTTPHeaderField: "Content-Type")
        req.httpBody = try? JSONEncoder().encode(["refresh_token": refresh, "audience": audience])
        do {
            let (data, response) = try await URLSession.shared.data(for: req)
            let tok = try JSONDecoder().decode(KitchenTokenResponse.self, from: data)
            guard let http = response as? HTTPURLResponse, http.statusCode == 200,
                  let nextAccess = tok.access_token, let nextRefresh = tok.refresh_token else {
                signOut()
                return nil
            }
            _ = KitchenKeychain.save(nextAccess, service: service, account: tokenKey)
            _ = KitchenKeychain.save(nextRefresh, service: service, account: refreshKey)
            UserDefaults.standard.set(Date().timeIntervalSince1970 + Double(tok.expires_in ?? 900), forKey: expiresKey)
            return nextAccess
        } catch {
            return nil
        }
    }

    private struct LocalBankCache: Codable {
        let bankAccounts: [KitchenBankAccount]
        let sourceMode: String
        let allocationPercent: Double
        let autoSync: Bool
    }

    private func saveLocalCache() {
        let cache = LocalBankCache(bankAccounts: bankAccounts, sourceMode: sourceMode, allocationPercent: allocationPercent, autoSync: autoSync)
        if let data = try? JSONEncoder().encode(cache) {
            UserDefaults.standard.set(data, forKey: localCacheKey)
        }
    }

    private func loadLocalCache() {
        guard let data = UserDefaults.standard.data(forKey: localCacheKey),
              let cache = try? JSONDecoder().decode(LocalBankCache.self, from: data) else { return }
        if !cache.bankAccounts.isEmpty { bankAccounts = cache.bankAccounts }
        sourceMode = cache.sourceMode
        allocationPercent = cache.allocationPercent
        autoSync = cache.autoSync
    }

    nonisolated func presentationAnchor(for session: ASWebAuthenticationSession) -> ASPresentationAnchor {
        MainActor.assumeIsolated {
            UIApplication.shared.connectedScenes
                .compactMap { $0 as? UIWindowScene }
                .flatMap(\.windows)
                .first { $0.isKeyWindow } ?? ASPresentationAnchor()
        }
    }
}

private enum KitchenKeychain {
    static func save(_ value: String, service: String, account: String) -> Bool {
        delete(service: service, account: account)
        let item: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrService as String: service,
            kSecAttrAccount as String: account,
            kSecValueData as String: Data(value.utf8),
            kSecAttrAccessible as String: kSecAttrAccessibleAfterFirstUnlockThisDeviceOnly
        ]
        return SecItemAdd(item as CFDictionary, nil) == errSecSuccess
    }

    static func read(service: String, account: String) -> String? {
        let query: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrService as String: service,
            kSecAttrAccount as String: account,
            kSecReturnData as String: true,
            kSecMatchLimit as String: kSecMatchLimitOne
        ]
        var result: CFTypeRef?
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
