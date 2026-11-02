import XCTest
@testable import BeyondPayMobile

final class BeyondPayMobileTests: XCTestCase {
    @MainActor
    func testBitsConvertToUsdAndCad() {
        let store = WalletStore()
        store.usdCadRate = 1.35

        XCTAssertEqual(store.usdValue(forBits: 250), 2.5)
        XCTAssertEqual(store.cadValue(forBits: 250), 3.375)
    }

    @MainActor
    func testAddsOnlySupportedWatchOnlyWallets() {
        let store = WalletStore()
        let originalCount = store.cryptoAccounts.count

        store.selectedNetwork = .ethereum
        store.connectBeyondIDPreview()
        store.publicAddress = "not-a-wallet"
        store.addWatchOnlyWallet()
        XCTAssertEqual(store.cryptoAccounts.count, originalCount)

        store.walletLabel = "Vault"
        store.publicAddress = "0x742d35Cc6634C0532925a3b844Bc454e4438f44e"
        store.addWatchOnlyWallet()
        XCTAssertEqual(store.cryptoAccounts.count, originalCount + 1)
        XCTAssertEqual(store.cryptoAccounts.first?.label, "Vault")
    }

    @MainActor
    func testManagingWatchOnlyWalletsRequiresBeyondID() {
        let store = WalletStore()
        let originalCount = store.cryptoAccounts.count

        XCTAssertFalse(store.hasPremiumAccess)
        store.selectedNetwork = .ethereum
        store.publicAddress = "0x742d35Cc6634C0532925a3b844Bc454e4438f44e"
        store.addWatchOnlyWallet()
        XCTAssertEqual(store.cryptoAccounts.count, originalCount)

        store.connectBeyondIDPreview()
        XCTAssertTrue(store.hasPremiumAccess)
        store.addWatchOnlyWallet()
        XCTAssertEqual(store.cryptoAccounts.count, originalCount + 1)
    }

    @MainActor
    func testMarketViewingIsAvailableWithoutBeyondID() {
        let store = WalletStore()

        XCTAssertFalse(store.hasPremiumAccess)
        XCTAssertTrue(store.marketAssets.contains { $0.kind == .stock })
        XCTAssertTrue(store.marketAssets.contains { $0.kind == .crypto })
        XCTAssertFalse(store.watchlistAssets.isEmpty)
        XCTAssertNotNil(store.topMover)
        XCTAssertFalse(store.weeklyMicroIdeas.isEmpty)
    }

    @MainActor
    func testWeeklyMicroIdeasStayInsideSmallBudgetRange() {
        let store = WalletStore()

        XCTAssertTrue(store.weeklyMicroIdeas.allSatisfy { store.weeklyMicroBudgetRange.contains($0.weeklyAmount) })
    }

    func testShortenedAddressKeepsEndsVisible() {
        let account = CryptoWatchAccount.seed[0]
        XCTAssertEqual(account.shortenedAddress, "0x742d35...38f44e")
    }

    @MainActor
    func testAuthConfiguration() {
        let store = WalletStore()
        let auth = BeyondPayAuth()
        store.configureAuth(auth)
        XCTAssertFalse(store.hasBeyondID)
    }

    @MainActor
    func testToggleWatchlist() {
        let store = WalletStore()
        guard let firstAsset = store.marketAssets.first else {
            XCTFail("Missing market assets")
            return
        }
        let initialStatus = firstAsset.isWatchlisted
        store.toggleWatchlist(for: firstAsset)
        let updatedStatus = store.marketAssets.first { $0.id == firstAsset.id }?.isWatchlisted
        XCTAssertEqual(updatedStatus, !initialStatus)
    }

    func testWalletApiResponseDecoding() throws {
        let json = """
        {
            "ok": true,
            "authenticated": true,
            "user_id": 42,
            "bits_per_usd": 100,
            "usd_cad_rate": 1.38,
            "rewards": {
                "balance": 2500,
                "currency": "BITS",
                "lifetime_earned": 3000,
                "lifetime_spent": 500
            },
            "cash_accounts": [
                {
                    "currency": "CAD",
                    "available_balance": 50.0,
                    "pending_balance": 0.0,
                    "status": "pending_provider"
                }
            ],
            "card_program": {
                "environment": "sandbox",
                "cardholder_status": "ACTIVE",
                "last_four": "4242",
                "issuer_note": "Peoples Trust planned"
            },
            "crypto_accounts": [
                {
                    "id": "1",
                    "network": "BTC",
                    "label": "Cold Storage",
                    "public_address": "bc1qar0srrr7xfkvy5l643lydnw9re59gtzzwf5mdq",
                    "display_balance": "Watch-only"
                }
            ],
            "transactions": [
                {
                    "id": "tx-1",
                    "app_name": "Daily Breath",
                    "description": "Devotional reward",
                    "amount_bits": 10,
                    "kind": "credit",
                    "created_at": "2026-10-15 12:00:00"
                }
            ]
        }
        """.data(using: .utf8)!

        let response = try JSONDecoder().decode(WalletApiResponse.self, from: json)
        XCTAssertTrue(response.ok)
        XCTAssertEqual(response.userId, 42)
        XCTAssertEqual(response.usdCadRate, 1.38)
        XCTAssertEqual(response.rewards?.balanceBits, 2500)
        XCTAssertEqual(response.cashAccounts?.first?.currency, "CAD")
        XCTAssertEqual(response.cardProgram?.lastFour, "4242")
        XCTAssertEqual(response.cryptoAccounts?.first?.network, .bitcoin)
        XCTAssertEqual(response.transactions?.first?.amountBits, 10)
    }

    @MainActor
    func testScotiabankAndTdSyncUpdatesGroceryBudget() async {
        let store = WalletStore()
        store.connectBeyondIDPreview()

        await store.connectOrUpdateBank(institution: .scotiabank, balance: 1200, lastFour: "8812")
        await store.connectOrUpdateBank(institution: .td, balance: 800, lastFour: "3390")

        XCTAssertTrue(store.scotiabankAccount.connected)
        XCTAssertTrue(store.tdAccount.connected)
        XCTAssertEqual(store.totalSyncedBankBalanceCAD, 2000)
        // Default 15% of $2,000 combined = $300 biweekly grocery budget ($37.50/meal across 8 cooks)
        XCTAssertEqual(store.groceryBudget.payPeriodBudget, 300)
        XCTAssertEqual(store.groceryBudget.mealBudget, 37.5)
        XCTAssertEqual(store.groceryBudget.balanceAfterGroceries, 1700)
    }
}

