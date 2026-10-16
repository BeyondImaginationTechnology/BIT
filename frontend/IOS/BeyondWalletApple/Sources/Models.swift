import Foundation

struct RewardWallet: Hashable, Codable {
    let balanceBits: Decimal
    let currencyCode: String
    let lifetimeEarnedBits: Decimal
    let lifetimeSpentBits: Decimal

    enum CodingKeys: String, CodingKey {
        case balanceBits = "balance"
        case currencyCode = "currency"
        case lifetimeEarnedBits = "lifetime_earned"
        case lifetimeSpentBits = "lifetime_spent"
    }

    init(balanceBits: Decimal, currencyCode: String, lifetimeEarnedBits: Decimal, lifetimeSpentBits: Decimal) {
        self.balanceBits = balanceBits
        self.currencyCode = currencyCode
        self.lifetimeEarnedBits = lifetimeEarnedBits
        self.lifetimeSpentBits = lifetimeSpentBits
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        balanceBits = try container.decodeIfPresent(Decimal.self, forKey: .balanceBits) ?? 0
        currencyCode = try container.decodeIfPresent(String.self, forKey: .currencyCode) ?? "BITS"
        lifetimeEarnedBits = try container.decodeIfPresent(Decimal.self, forKey: .lifetimeEarnedBits) ?? 0
        lifetimeSpentBits = try container.decodeIfPresent(Decimal.self, forKey: .lifetimeSpentBits) ?? 0
    }

    static let seed = RewardWallet(
        balanceBits: 1250,
        currencyCode: "BITS",
        lifetimeEarnedBits: 1850,
        lifetimeSpentBits: 600
    )
}

struct CashAccount: Identifiable, Hashable, Codable {
    let currency: String
    let availableBalance: Decimal
    let pendingBalance: Decimal
    let status: CashAccountStatus
    let provider: String?

    var id: String { currency }

    enum CodingKeys: String, CodingKey {
        case currency
        case availableBalance = "available_balance"
        case pendingBalance = "pending_balance"
        case status
        case provider
    }

    init(currency: String, availableBalance: Decimal, pendingBalance: Decimal, status: CashAccountStatus, provider: String?) {
        self.currency = currency
        self.availableBalance = availableBalance
        self.pendingBalance = pendingBalance
        self.status = status
        self.provider = provider
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        currency = try container.decode(String.self, forKey: .currency)
        availableBalance = try container.decodeIfPresent(Decimal.self, forKey: .availableBalance) ?? 0
        pendingBalance = try container.decodeIfPresent(Decimal.self, forKey: .pendingBalance) ?? 0
        status = try container.decodeIfPresent(CashAccountStatus.self, forKey: .status) ?? .pendingProvider
        provider = try container.decodeIfPresent(String.self, forKey: .provider)
    }

    static let seed: [CashAccount] = [
        CashAccount(currency: "CAD", availableBalance: 0, pendingBalance: 0, status: .pendingProvider, provider: nil),
        CashAccount(currency: "USD", availableBalance: 0, pendingBalance: 0, status: .pendingProvider, provider: nil)
    ]
}

enum CashAccountStatus: String, Hashable, Codable {
    case active
    case pendingProvider = "pending_provider"

    var displayName: String {
        switch self {
        case .active: "Available"
        case .pendingProvider: "Provider pending"
        }
    }
}

struct WalletTransaction: Identifiable, Hashable, Codable {
    let id: String
    let appName: String
    let description: String
    let amountBits: Decimal
    let kind: TransactionKind
    let createdAt: Date

    enum CodingKeys: String, CodingKey {
        case id
        case appName = "app_name"
        case description
        case amountBits = "amount_bits"
        case kind
        case createdAt = "created_at"
    }

    init(id: String, appName: String, description: String, amountBits: Decimal, kind: TransactionKind, createdAt: Date) {
        self.id = id
        self.appName = appName
        self.description = description
        self.amountBits = amountBits
        self.kind = kind
        self.createdAt = createdAt
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        id = try container.decode(String.self, forKey: .id)
        appName = try container.decodeIfPresent(String.self, forKey: .appName) ?? "Beyond ID"
        description = try container.decodeIfPresent(String.self, forKey: .description) ?? "Ecosystem transaction"
        amountBits = try container.decodeIfPresent(Decimal.self, forKey: .amountBits) ?? 0
        kind = try container.decodeIfPresent(TransactionKind.self, forKey: .kind) ?? .credit
        if let dateString = try? container.decode(String.self, forKey: .createdAt) {
            let formatter = ISO8601DateFormatter()
            if let date = formatter.date(from: dateString) {
                createdAt = date
            } else {
                let df = DateFormatter()
                df.dateFormat = "yyyy-MM-dd HH:mm:ss"
                df.timeZone = TimeZone(secondsFromGMT: 0)
                createdAt = df.date(from: dateString) ?? Date()
            }
        } else {
            createdAt = Date()
        }
    }

    static let seed: [WalletTransaction] = [
        WalletTransaction(id: "profile-complete", appName: "Beyond ID", description: "Completed profile reward", amountBits: 100, kind: .credit, createdAt: .now.addingTimeInterval(-86000)),
        WalletTransaction(id: "french-module", appName: "Beyond French", description: "Completed daily lesson", amountBits: 10, kind: .credit, createdAt: .now.addingTimeInterval(-42000)),
        WalletTransaction(id: "tattoo-stencil", appName: "Beyond Tattoo", description: "Unlocked stencil package", amountBits: 25, kind: .debit, createdAt: .now.addingTimeInterval(-12000))
    ]
}

enum TransactionKind: String, Hashable, Codable {
    case credit
    case debit
}

struct CryptoWatchAccount: Identifiable, Hashable, Codable {
    let id: String
    let network: CryptoNetwork
    let label: String
    let publicAddress: String
    let displayBalance: String

    var shortenedAddress: String {
        guard publicAddress.count > 16 else { return publicAddress }
        return "\(publicAddress.prefix(8))...\(publicAddress.suffix(6))"
    }

    enum CodingKeys: String, CodingKey {
        case id
        case network
        case label
        case publicAddress = "public_address"
        case displayBalance = "display_balance"
    }

    init(id: String, network: CryptoNetwork, label: String, publicAddress: String, displayBalance: String) {
        self.id = id
        self.network = network
        self.label = label
        self.publicAddress = publicAddress
        self.displayBalance = displayBalance
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        if let intId = try? container.decode(Int.self, forKey: .id) {
            id = String(intId)
        } else {
            id = try container.decode(String.self, forKey: .id)
        }
        network = try container.decode(CryptoNetwork.self, forKey: .network)
        label = try container.decodeIfPresent(String.self, forKey: .label) ?? ""
        publicAddress = try container.decode(String.self, forKey: .publicAddress)
        displayBalance = try container.decodeIfPresent(String.self, forKey: .displayBalance) ?? "Watch-only"
    }

    static let seed: [CryptoWatchAccount] = [
        CryptoWatchAccount(id: "eth-demo", network: .ethereum, label: "Main wallet", publicAddress: "0x742d35Cc6634C0532925a3b844Bc454e4438f44e", displayBalance: "Watch-only"),
        CryptoWatchAccount(id: "sol-demo", network: .solana, label: "Solana vault", publicAddress: "7wDNw9vWHgoQBeF8awXqBQgT51FS7c4NT4eX7QkN8HHz", displayBalance: "Watch-only")
    ]
}

enum CryptoNetwork: String, CaseIterable, Identifiable, Hashable, Codable {
    case bitcoin = "BTC"
    case ethereum = "ETH"
    case solana = "SOL"

    var id: String { rawValue }

    var name: String {
        switch self {
        case .bitcoin: "Bitcoin"
        case .ethereum: "Ethereum"
        case .solana: "Solana"
        }
    }
}

struct MarketAsset: Identifiable, Hashable, Codable {
    let symbol: String
    let name: String
    let kind: MarketAssetKind
    let price: Decimal
    let changePercent: Decimal
    let isWatchlisted: Bool
    let note: String

    var id: String { symbol }

    enum CodingKeys: String, CodingKey {
        case symbol
        case name
        case kind
        case price
        case changePercent = "change_percent"
        case isWatchlisted = "is_watchlisted"
        case note
    }

    init(symbol: String, name: String, kind: MarketAssetKind, price: Decimal, changePercent: Decimal, isWatchlisted: Bool, note: String) {
        self.symbol = symbol
        self.name = name
        self.kind = kind
        self.price = price
        self.changePercent = changePercent
        self.isWatchlisted = isWatchlisted
        self.note = note
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        symbol = try container.decode(String.self, forKey: .symbol)
        name = try container.decodeIfPresent(String.self, forKey: .name) ?? symbol
        kind = try container.decodeIfPresent(MarketAssetKind.self, forKey: .kind) ?? .crypto
        price = try container.decodeIfPresent(Decimal.self, forKey: .price) ?? 0
        changePercent = try container.decodeIfPresent(Decimal.self, forKey: .changePercent) ?? 0
        isWatchlisted = try container.decodeIfPresent(Bool.self, forKey: .isWatchlisted) ?? false
        note = try container.decodeIfPresent(String.self, forKey: .note) ?? ""
    }

    static let seed: [MarketAsset] = [
        MarketAsset(symbol: "BTC", name: "Bitcoin", kind: .crypto, price: 68420.18, changePercent: 1.82, isWatchlisted: true, note: "Large-cap crypto"),
        MarketAsset(symbol: "ETH", name: "Ethereum", kind: .crypto, price: 3585.40, changePercent: -0.44, isWatchlisted: true, note: "Smart contract network"),
        MarketAsset(symbol: "SOL", name: "Solana", kind: .crypto, price: 172.91, changePercent: 2.16, isWatchlisted: false, note: "High-throughput chain"),
        MarketAsset(symbol: "AAPL", name: "Apple", kind: .stock, price: 224.75, changePercent: 0.62, isWatchlisted: true, note: "Consumer technology"),
        MarketAsset(symbol: "NVDA", name: "NVIDIA", kind: .stock, price: 119.34, changePercent: -1.14, isWatchlisted: true, note: "AI infrastructure"),
        MarketAsset(symbol: "TSLA", name: "Tesla", kind: .stock, price: 238.09, changePercent: 1.03, isWatchlisted: false, note: "EV and energy")
    ]
}

enum MarketAssetKind: String, CaseIterable, Identifiable, Hashable, Codable {
    case crypto = "Crypto"
    case stock = "Stocks"

    var id: String { rawValue }
}

struct MicroInvestmentIdea: Identifiable, Hashable, Codable {
    let id: String
    let assetSymbol: String
    let title: String
    let weeklyAmount: Decimal
    let riskLevel: RiskLevel
    let reason: String

    enum CodingKeys: String, CodingKey {
        case id
        case assetSymbol = "asset_symbol"
        case title
        case weeklyAmount = "weekly_amount"
        case riskLevel = "risk_level"
        case reason
    }

    init(id: String, assetSymbol: String, title: String, weeklyAmount: Decimal, riskLevel: RiskLevel, reason: String) {
        self.id = id
        self.assetSymbol = assetSymbol
        self.title = title
        self.weeklyAmount = weeklyAmount
        self.riskLevel = riskLevel
        self.reason = reason
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        id = try container.decode(String.self, forKey: .id)
        assetSymbol = try container.decode(String.self, forKey: .assetSymbol)
        title = try container.decode(String.self, forKey: .title)
        weeklyAmount = try container.decodeIfPresent(Decimal.self, forKey: .weeklyAmount) ?? 5
        riskLevel = try container.decodeIfPresent(RiskLevel.self, forKey: .riskLevel) ?? .medium
        reason = try container.decodeIfPresent(String.self, forKey: .reason) ?? ""
    }

    static let seed: [MicroInvestmentIdea] = [
        MicroInvestmentIdea(
            id: "weekly-btc-5",
            assetSymbol: "BTC",
            title: "$5 Bitcoin starter",
            weeklyAmount: 5,
            riskLevel: .high,
            reason: "Tiny recurring exposure to the largest crypto asset without pretending volatility is small."
        ),
        MicroInvestmentIdea(
            id: "weekly-aapl-10",
            assetSymbol: "AAPL",
            title: "$10 fractional stock idea",
            weeklyAmount: 10,
            riskLevel: .medium,
            reason: "A familiar large-cap stock can be easier for new investors to follow and learn from."
        ),
        MicroInvestmentIdea(
            id: "weekly-eth-5",
            assetSymbol: "ETH",
            title: "$5 smart-contract watch",
            weeklyAmount: 5,
            riskLevel: .high,
            reason: "A small amount keeps the learning cost low while tracking crypto network cycles."
        )
    ]
}

enum RiskLevel: String, Hashable, Codable {
    case low = "Low"
    case medium = "Medium"
    case high = "High"

    var label: String {
        "\(rawValue) risk"
    }
}

struct CardProgram: Hashable, Codable {
    let environment: CardEnvironment
    let cardholderStatus: String?
    let lastFour: String?
    let issuerNote: String

    enum CodingKeys: String, CodingKey {
        case environment
        case cardholderStatus = "cardholder_status"
        case lastFour = "last_four"
        case issuerNote = "issuer_note"
    }

    init(environment: CardEnvironment, cardholderStatus: String?, lastFour: String?, issuerNote: String) {
        self.environment = environment
        self.cardholderStatus = cardholderStatus
        self.lastFour = lastFour
        self.issuerNote = issuerNote
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        environment = try container.decodeIfPresent(CardEnvironment.self, forKey: .environment) ?? .sandbox
        cardholderStatus = try container.decodeIfPresent(String.self, forKey: .cardholderStatus)
        lastFour = try container.decodeIfPresent(String.self, forKey: .lastFour)
        issuerNote = try container.decodeIfPresent(String.self, forKey: .issuerNote) ?? "Peoples Trust planned, subject to approval"
    }

    static let seed = CardProgram(
        environment: .sandbox,
        cardholderStatus: "Pending activation",
        lastFour: nil,
        issuerNote: "Peoples Trust planned, subject to approval"
    )
}

enum CardEnvironment: String, Hashable, Codable {
    case off
    case sandbox
    case production

    var displayName: String {
        switch self {
        case .off: "Setup required"
        case .sandbox: "Marqeta sandbox"
        case .production: "Production"
        }
    }
}

struct WalletApiResponse: Decodable {
    let ok: Bool
    let authenticated: Bool?
    let userId: Int?
    let bitsPerUsd: Decimal?
    let usdCadRate: Decimal?
    let rewards: RewardWallet?
    let cashAccounts: [CashAccount]?
    let cardProgram: CardProgram?
    let cryptoAccounts: [CryptoWatchAccount]?
    let transactions: [WalletTransaction]?
    let marketAssets: [MarketAsset]?
    let weeklyMicroIdeas: [MicroInvestmentIdea]?

    enum CodingKeys: String, CodingKey {
        case ok
        case authenticated
        case userId = "user_id"
        case bitsPerUsd = "bits_per_usd"
        case usdCadRate = "usd_cad_rate"
        case rewards
        case cashAccounts = "cash_accounts"
        case cardProgram = "card_program"
        case cryptoAccounts = "crypto_accounts"
        case transactions
        case marketAssets = "market_assets"
        case weeklyMicroIdeas = "weekly_micro_ideas"
    }
}
