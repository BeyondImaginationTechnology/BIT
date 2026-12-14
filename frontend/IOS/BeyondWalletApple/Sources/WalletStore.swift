import Foundation

@MainActor
final class WalletStore: ObservableObject {
    @Published private(set) var rewards = RewardWallet.seed
    @Published private(set) var cashAccounts = CashAccount.seed
    @Published private(set) var bankAccounts = BankAccount.seed
    @Published private(set) var groceryBudget = GroceryBudget.seed
    @Published private(set) var connectedProfile: BeyondIDProfile?
    @Published private(set) var transactions = WalletTransaction.seed
    @Published private(set) var cryptoAccounts = CryptoWatchAccount.seed
    @Published private(set) var marketAssets = MarketAsset.seed
    @Published private(set) var weeklyMicroIdeas = MicroInvestmentIdea.seed
    @Published private(set) var cardProgram = CardProgram.seed
    @Published private(set) var isRefreshing = false
    @Published private(set) var isPerformingCardAction = false
    @Published private(set) var isSyncingBanks = false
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
            if let newUser = payload.user { connectedProfile = newUser }
            if let newCash = payload.cashAccounts, !newCash.isEmpty { cashAccounts = newCash }
            if let newBanks = payload.bankAccounts, !newBanks.isEmpty { bankAccounts = newBanks }
            if let newBudget = payload.groceryBudget { groceryBudget = newBudget }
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
        connectedProfile = nil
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

    var scotiabankAccount: BankAccount {
        bankAccounts.first { $0.institution == .scotiabank } ?? BankAccount(id: "scotiabank", institution: .scotiabank)
    }

    var tdAccount: BankAccount {
        bankAccounts.first { $0.institution == .td } ?? BankAccount(id: "td", institution: .td)
    }

    var totalSyncedBankBalanceCAD: Decimal {
        bankAccounts.filter(\.connected).reduce(Decimal(0)) { sum, acct in
            let cad = acct.currency.uppercased() == "USD" ? (acct.availableBalance * usdCadRate) : acct.availableBalance
            return sum + cad
        }
    }

    private func recalculateLocalGroceryBudget() {
        let scotia = bankAccounts.filter { $0.connected && $0.institution == .scotiabank }.reduce(Decimal(0)) { sum, a in
            sum + (a.currency.uppercased() == "USD" ? a.availableBalance * usdCadRate : a.availableBalance)
        }
        let td = bankAccounts.filter { $0.connected && $0.institution == .td }.reduce(Decimal(0)) { sum, a in
            sum + (a.currency.uppercased() == "USD" ? a.availableBalance * usdCadRate : a.availableBalance)
        }
        let combined = scotia + td
        let connectedCount = bankAccounts.filter(\.connected).count

        groceryBudget.scotiabankBalance = scotia
        groceryBudget.tdBalance = td
        groceryBudget.combinedBankBalance = combined
        groceryBudget.connectedBankCount = connectedCount

        let sourceBal: Decimal
        switch groceryBudget.sourceMode {
        case "scotiabank": sourceBal = scotia
        case "td": sourceBal = td
        default: sourceBal = combined
        }
        groceryBudget.sourceBalance = sourceBal

        if groceryBudget.autoSyncFromBanks && groceryBudget.sourceMode != "fixed" && sourceBal > 0 {
            let rawCap = (sourceBal * groceryBudget.allocationPercent) / 100
            let clamped = min(max(rawCap, 20), 1500)
            groceryBudget.payPeriodBudget = clamped
            let divisor: Decimal = groceryBudget.payCycle == "biweekly" ? 8 : (groceryBudget.payCycle == "weekly" ? 4 : 1)
            groceryBudget.mealBudget = min(max(clamped / divisor, 6), 80)
        }
        groceryBudget.remainingBudget = groceryBudget.payPeriodBudget - groceryBudget.spentAmount
        groceryBudget.balanceAfterGroceries = max(0, sourceBal - groceryBudget.payPeriodBudget)
    }

    func connectOrUpdateBank(institution: BankInstitution, balance: Decimal, lastFour: String = "", accountName: String = "", currency: String = "CAD") async {
        guard hasPremiumAccess else { return }
        let safeBalance = max(0, balance)
        let digits = lastFour.filter(\.isNumber)
        let masked = digits.count >= 4 ? "•••• \(digits.suffix(4))" : institution.defaultMasked
        let resolvedName = accountName.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty ? institution.defaultAccountName : accountName
        let nowIso = ISO8601DateFormatter().string(from: Date())

        if let idx = bankAccounts.firstIndex(where: { $0.institution == institution }) {
            bankAccounts[idx].availableBalance = safeBalance
            bankAccounts[idx].currentBalance = safeBalance
            bankAccounts[idx].maskedNumber = masked
            bankAccounts[idx].accountName = resolvedName
            bankAccounts[idx].currency = currency
            bankAccounts[idx].connected = true
            bankAccounts[idx].lastSyncedAt = nowIso
        } else {
            bankAccounts.append(BankAccount(
                id: institution.rawValue,
                institution: institution,
                accountName: resolvedName,
                currency: currency,
                maskedNumber: masked,
                availableBalance: safeBalance,
                connected: true,
                lastSyncedAt: nowIso
            ))
        }
        recalculateLocalGroceryBudget()

        guard let token = await auth?.usableAccessToken() else {
            statusMessage = "\(institution.displayName) synced locally"
            return
        }
        await sendBankMutation(token: token, payload: [
            "action": "connect_bank",
            "institution": institution.rawValue,
            "available_balance": (safeBalance as NSDecimalNumber).doubleValue,
            "last_four": String(digits.suffix(4)),
            "account_name": resolvedName,
            "currency": currency
        ])
    }

    func syncAllBanks() async {
        guard hasPremiumAccess else { return }
        let nowIso = ISO8601DateFormatter().string(from: Date())
        for idx in bankAccounts.indices where bankAccounts[idx].connected {
            bankAccounts[idx].lastSyncedAt = nowIso
        }
        recalculateLocalGroceryBudget()

        guard let token = await auth?.usableAccessToken() else {
            statusMessage = "Scotiabank & TD balances refreshed"
            return
        }
        await sendBankMutation(token: token, payload: ["action": "sync_banks"])
    }

    func disconnectBank(institution: BankInstitution) async {
        guard hasPremiumAccess else { return }
        if let idx = bankAccounts.firstIndex(where: { $0.institution == institution }) {
            bankAccounts[idx].connected = false
            bankAccounts[idx].availableBalance = 0
            bankAccounts[idx].currentBalance = 0
            bankAccounts[idx].lastSyncedAt = nil
        }
        recalculateLocalGroceryBudget()

        guard let token = await auth?.usableAccessToken() else { return }
        await sendBankMutation(token: token, payload: [
            "action": "disconnect_bank",
            "institution": institution.rawValue
        ])
    }

    func saveGroceryBudget(sourceMode: String, allocationPercent: Decimal, autoSync: Bool, payCycle: String, payPeriodBudget: Decimal) async {
        guard hasPremiumAccess else { return }
        groceryBudget.sourceMode = sourceMode
        groceryBudget.allocationPercent = allocationPercent
        groceryBudget.autoSyncFromBanks = autoSync
        groceryBudget.payCycle = payCycle
        groceryBudget.payPeriodBudget = max(10, payPeriodBudget)
        recalculateLocalGroceryBudget()

        guard let token = await auth?.usableAccessToken() else {
            statusMessage = "Kitchen grocery budget updated"
            return
        }
        await sendBankMutation(token: token, payload: [
            "action": "save_grocery_budget",
            "source_mode": sourceMode,
            "allocation_percent": (allocationPercent as NSDecimalNumber).doubleValue,
            "auto_sync_from_banks": autoSync,
            "pay_cycle": payCycle,
            "pay_period_budget": (groceryBudget.payPeriodBudget as NSDecimalNumber).doubleValue,
            "meal_budget": (groceryBudget.mealBudget as NSDecimalNumber).doubleValue,
            "currency": groceryBudget.currency
        ])
    }

    private func sendBankMutation(token: String, payload: [String: Any]) async {
        isSyncingBanks = true
        defer { isSyncingBanks = false }

        var request = URLRequest(url: walletEndpoint)
        request.httpMethod = "POST"
        request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        request.setValue("beyond-pay-ios", forHTTPHeaderField: "X-Beyond-App")
        request.setValue("application/json", forHTTPHeaderField: "Content-Type")
        request.httpBody = try? JSONSerialization.data(withJSONObject: payload)

        do {
            let (data, response) = try await URLSession.shared.data(for: request)
            guard let http = response as? HTTPURLResponse, http.statusCode == 200 else { return }
            let decoded = try JSONDecoder().decode(BankMutationResponse.self, from: data)
            if let updatedBanks = decoded.bankAccounts, !updatedBanks.isEmpty {
                bankAccounts = updatedBanks
            }
            if let updatedBudget = decoded.groceryBudget {
                groceryBudget = updatedBudget
            }
            if let msg = decoded.message, !msg.isEmpty {
                statusMessage = msg
            }
        } catch {
            // Local state already updated optimistically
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
