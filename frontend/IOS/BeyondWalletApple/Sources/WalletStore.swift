import Foundation

@MainActor
final class WalletStore: ObservableObject {
    @Published private(set) var rewards = RewardWallet.seed
    @Published private(set) var cashAccounts = CashAccount.seed
    @Published private(set) var transactions = WalletTransaction.seed
    @Published private(set) var cryptoAccounts = CryptoWatchAccount.seed
    @Published private(set) var marketAssets = MarketAsset.seed
    @Published private(set) var weeklyMicroIdeas = MicroInvestmentIdea.seed
    @Published private(set) var cardProgram = CardProgram.seed
    @Published private(set) var isRefreshing = false
    @Published private(set) var isPerformingCardAction = false
    @Published private(set) var statusMessage = "Offline wallet preview"
    @Published var usdCadRate: Decimal = 1.37
    @Published var selectedNetwork: CryptoNetwork = .ethereum
    @Published var walletLabel = ""
    @Published var publicAddress = ""

    private let watchlistKey = "beyond_pay_watchlist_symbols"

    private weak var auth: BeyondPayAuth?
    private var previewHasBeyondID = false
    private let walletEndpoint = URL(string: "https://beyondimagination.co.technology/beyond-id/api/wallet.php")!

    let bitsPerUSD: Decimal = 100

    var hasBeyondID: Bool {
        previewHasBeyondID || (auth?.isSignedIn ?? false)
    }

    var hasPremiumAccess: Bool {
        hasBeyondID
    }

    var usdEstimate: Decimal {
        rewards.balanceBits / bitsPerUSD
    }

    var cadEstimate: Decimal {
        usdEstimate * usdCadRate
    }

    var watchlistAssets: [MarketAsset] {
        marketAssets.filter(\.isWatchlisted)
    }

    var topMover: MarketAsset? {
        marketAssets.max {
            abs(($0.changePercent as NSDecimalNumber).doubleValue) < abs(($1.changePercent as NSDecimalNumber).doubleValue)
        }
    }

    var weeklyMicroBudgetRange: ClosedRange<Decimal> {
        5...10
    }

    private func savedWatchlistSymbols() -> Set<String> {
        if let stored = UserDefaults.standard.stringArray(forKey: watchlistKey) {
            return Set(stored)
        }
        return Set(MarketAsset.seed.filter(\.isWatchlisted).map(\.symbol))
    }

    private func applyWatchlistPreferences(to assets: [MarketAsset]) -> [MarketAsset] {
        let saved = savedWatchlistSymbols()
        return assets.map { asset in
            var copy = asset
            copy.isWatchlisted = saved.contains(asset.symbol)
            return copy
        }
    }

    func toggleWatchlist(for asset: MarketAsset) {
        guard let index = marketAssets.firstIndex(where: { $0.id == asset.id }) else { return }
        marketAssets[index].isWatchlisted.toggle()
        var symbols = savedWatchlistSymbols()
        if marketAssets[index].isWatchlisted {
            symbols.insert(asset.symbol)
        } else {
            symbols.remove(asset.symbol)
        }
        UserDefaults.standard.set(Array(symbols), forKey: watchlistKey)
    }

    func configureAuth(_ auth: BeyondPayAuth) {
        self.auth = auth
        auth.onStateChange = { [weak self] in
            Task { @MainActor [weak self] in
                self?.objectWillChange.send()
                await self?.refresh()
            }
        }
    }

    func load() async {
        await refresh()
    }

    func refresh() async {
        isRefreshing = true
        defer { isRefreshing = false }

        if let token = await auth?.usableAccessToken() {
            await fetchAuthenticatedWallet(token: token)
        } else {
            await fetchPublicMarketData()
        }
    }

    private func fetchAuthenticatedWallet(token: String) async {
        var request = URLRequest(url: walletEndpoint)
        request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        request.setValue("beyond-pay-ios", forHTTPHeaderField: "X-Beyond-App")
        request.setValue("application/json", forHTTPHeaderField: "Accept")

        do {
            let (data, response) = try await URLSession.shared.data(for: request)
            guard let http = response as? HTTPURLResponse, http.statusCode == 200 else {
                statusMessage = "Beyond ID connected (offline cache)"
                return
            }
            let payload = try JSONDecoder().decode(WalletApiResponse.self, from: data)
            guard payload.ok else { return }

            if let newRewards = payload.rewards { rewards = newRewards }
            if let newCash = payload.cashAccounts, !newCash.isEmpty { cashAccounts = newCash }
            if let newCard = payload.cardProgram { cardProgram = newCard }
            if let newCrypto = payload.cryptoAccounts { cryptoAccounts = newCrypto }
            if let newTx = payload.transactions, !newTx.isEmpty { transactions = newTx }
            if let newRate = payload.usdCadRate, newRate > 0 { usdCadRate = newRate }
            if let newAssets = payload.marketAssets, !newAssets.isEmpty { marketAssets = applyWatchlistPreferences(to: newAssets) }
            if let newIdeas = payload.weeklyMicroIdeas, !newIdeas.isEmpty { weeklyMicroIdeas = newIdeas }
            statusMessage = "Synced with Beyond ID"
        } catch {
            statusMessage = "Beyond ID connected (network unavailable)"
        }
    }

    private func fetchPublicMarketData() async {
        var request = URLRequest(url: walletEndpoint)
        request.setValue("application/json", forHTTPHeaderField: "Accept")

        do {
            let (data, response) = try await URLSession.shared.data(for: request)
            guard let http = response as? HTTPURLResponse, http.statusCode == 200 else {
                statusMessage = "Offline wallet preview"
                return
            }
            let payload = try JSONDecoder().decode(WalletApiResponse.self, from: data)
            if let newRate = payload.usdCadRate, newRate > 0 { usdCadRate = newRate }
            if let newAssets = payload.marketAssets, !newAssets.isEmpty { marketAssets = applyWatchlistPreferences(to: newAssets) }
            if let newIdeas = payload.weeklyMicroIdeas, !newIdeas.isEmpty { weeklyMicroIdeas = newIdeas }
            statusMessage = "Live market rates active (connect Beyond ID for wallet)"
        } catch {
            statusMessage = "Offline wallet preview"
        }
    }

    func usdValue(forBits bits: Decimal) -> Decimal {
        bits / bitsPerUSD
    }

    func cadValue(forBits bits: Decimal) -> Decimal {
        usdValue(forBits: bits) * usdCadRate
    }

    func connectBeyondID() {
        auth?.signIn()
    }

    func disconnectBeyondID() {
        auth?.signOut()
        previewHasBeyondID = false
        statusMessage = "Beyond ID disconnected"
    }

    func connectBeyondIDPreview() {
        previewHasBeyondID = true
        statusMessage = "Beyond ID preview connected"
    }

    func disconnectBeyondIDPreview() {
        previewHasBeyondID = false
        auth?.signOut()
        statusMessage = "Premium features locked"
    }

    func addWatchOnlyWallet() {
        guard hasPremiumAccess else { return }
        let trimmedAddress = publicAddress.trimmingCharacters(in: .whitespacesAndNewlines)
        guard isSupportedPublicAddress(trimmedAddress, network: selectedNetwork) else { return }
        let label = walletLabel.trimmingCharacters(in: .whitespacesAndNewlines)
        let resolvedLabel = label.isEmpty ? "\(selectedNetwork.name) wallet" : label

        let newAccount = CryptoWatchAccount(
            id: UUID().uuidString,
            network: selectedNetwork,
            label: resolvedLabel,
            publicAddress: trimmedAddress,
            displayBalance: "Watch-only"
        )
        cryptoAccounts.insert(newAccount, at: 0)
        walletLabel = ""
        publicAddress = ""

        if let token = auth?.accessToken {
            Task {
                await sendCryptoMutation(action: "add_crypto", token: token, payload: [
                    "action": "add_crypto",
                    "network": selectedNetwork.rawValue,
                    "public_address": trimmedAddress,
                    "label": resolvedLabel
                ])
                await refresh()
            }
        }
    }

    func removeWatchOnlyWallet(_ account: CryptoWatchAccount) {
        guard hasPremiumAccess else { return }
        cryptoAccounts.removeAll { $0.id == account.id }

        if let token = auth?.accessToken, let accountIdInt = Int(account.id) {
            Task {
                await sendCryptoMutation(action: "remove_crypto", token: token, payload: [
                    "action": "remove_crypto",
                    "account_id": accountIdInt
                ])
                await refresh()
            }
        }
    }

    private func sendCryptoMutation(action: String, token: String, payload: [String: Any]) async {
        var request = URLRequest(url: walletEndpoint)
        request.httpMethod = "POST"
        request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        request.setValue("beyond-pay-ios", forHTTPHeaderField: "X-Beyond-App")
        request.setValue("application/json", forHTTPHeaderField: "Content-Type")
        request.httpBody = try? JSONSerialization.data(withJSONObject: payload)

        do {
            _ = try await URLSession.shared.data(for: request)
        } catch {
            // Keep local state responsive
        }
    }

    func enrollCardProgram() async {
        guard let token = await auth?.usableAccessToken() else { return }
        await sendCardAction(action: "card_enroll", token: token)
    }

    func issueTestCard() async {
        guard let token = await auth?.usableAccessToken() else { return }
        await sendCardAction(action: "card_issue", token: token)
    }

    func syncCardProgram() async {
        guard let token = await auth?.usableAccessToken() else { return }
        await sendCardAction(action: "card_sync", token: token)
    }

    private func sendCardAction(action: String, token: String) async {
        isPerformingCardAction = true
        defer { isPerformingCardAction = false }

        var request = URLRequest(url: walletEndpoint)
        request.httpMethod = "POST"
        request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        request.setValue("beyond-pay-ios", forHTTPHeaderField: "X-Beyond-App")
        request.setValue("application/json", forHTTPHeaderField: "Content-Type")
        request.httpBody = try? JSONEncoder().encode(["action": action])

        do {
            let (data, response) = try await URLSession.shared.data(for: request)
            guard let http = response as? HTTPURLResponse, http.statusCode == 200 else { return }
            _ = try? JSONSerialization.jsonObject(with: data)
            await refresh()
        } catch {
            // Keep current card program state
        }
    }

    func isSupportedPublicAddress(_ address: String, network: CryptoNetwork) -> Bool {
        switch network {
        case .bitcoin:
            return address.count >= 26 && address.count <= 90 && (address.hasPrefix("1") || address.hasPrefix("3") || address.lowercased().hasPrefix("bc1"))
        case .ethereum:
            return address.count == 42 && address.hasPrefix("0x")
        case .solana:
            return address.count >= 32 && address.count <= 44
        }
    }
}

extension Decimal {
    var wholeNumberText: String {
        let formatter = NumberFormatter()
        formatter.numberStyle = .decimal
        formatter.maximumFractionDigits = 0
        return formatter.string(from: self as NSDecimalNumber) ?? "0"
    }

    func moneyText(currency: String) -> String {
        let formatter = NumberFormatter()
        formatter.numberStyle = .currency
        formatter.currencyCode = currency
        formatter.minimumFractionDigits = 2
        formatter.maximumFractionDigits = 2
        return formatter.string(from: self as NSDecimalNumber) ?? "\(currency) 0.00"
    }
}
