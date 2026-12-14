import SwiftUI

struct WalletHomeView: View {
    @EnvironmentObject private var store: WalletStore
    @EnvironmentObject private var auth: BeyondPayAuth

    private var activeProfile: BeyondIDProfile? {
        store.connectedProfile ?? auth.profile
    }

    var body: some View {
        WalletScreen(title: "Wallet") {
            VStack(alignment: .leading, spacing: 16) {
                Eyebrow(text: "Beyond Bits")
                Text("\(store.rewards.balanceBits.wholeNumberText) bit$")
                    .font(.system(size: 56, weight: .black, design: .rounded))
                    .foregroundStyle(.white)
                    .minimumScaleFactor(0.65)
                Text("Closed-loop rewards travel with your Beyond ID across connected apps.")
                    .foregroundStyle(.secondary)
                HStack(spacing: 10) {
                    MetricTile(title: "Earned", value: "\(store.rewards.lifetimeEarnedBits.wholeNumberText) bit$")
                    MetricTile(title: "Spent", value: "\(store.rewards.lifetimeSpentBits.wholeNumberText) bit$")
                }
            }
            .padding(22)
            .frame(maxWidth: .infinity, alignment: .leading)
            .background(
                .linearGradient(colors: [Color.walletBlue, Color.walletMint.opacity(0.72)], startPoint: .topLeading, endPoint: .bottomTrailing),
                in: RoundedRectangle(cornerRadius: 8)
            )

            WalletPanel {
                HStack {
                    VStack(alignment: .leading, spacing: 4) {
                        Eyebrow(text: "Value comparison")
                        Text("100 bit$ = US$1.00")
                            .font(.title3.weight(.bold))
                            .foregroundStyle(.white)
                    }
                    Spacer()
                    Image(systemName: "arrow.left.arrow.right")
                        .font(.title2)
                        .foregroundStyle(Color.walletGold)
                }

                HStack(spacing: 10) {
                    MetricTile(title: "USD estimate", value: store.usdEstimate.moneyText(currency: "USD"))
                    MetricTile(title: "CAD estimate", value: store.cadEstimate.moneyText(currency: "CAD"))
                }

                Text("bit$ are ecosystem rewards, not cryptocurrency, legal tender, or a guaranteed cash-out balance.")
                    .font(.footnote)
                    .foregroundStyle(.secondary)
            }

            WalletPanel {
                HStack {
                    VStack(alignment: .leading, spacing: 4) {
                        Eyebrow(text: "Canadian Bank Sync")
                        Text("Scotiabank & TD · Kitchen Groceries")
                            .font(.title3.weight(.bold))
                            .foregroundStyle(.white)
                    }
                    Spacer()
                    Image(systemName: "building.columns.fill")
                        .font(.title2)
                        .foregroundStyle(Color.walletMint)
                }

                HStack(spacing: 10) {
                    MetricTile(
                        title: "Scotiabank",
                        value: store.scotiabankAccount.availableBalance.moneyText(currency: store.scotiabankAccount.currency)
                    )
                    MetricTile(
                        title: "TD Canada Trust",
                        value: store.tdAccount.availableBalance.moneyText(currency: store.tdAccount.currency)
                    )
                }

                MetricTile(
                    title: "Kitchen \(store.groceryBudget.payCycle.capitalized) Grocery Budget",
                    value: "\(store.groceryBudget.payPeriodBudget.moneyText(currency: store.groceryBudget.currency)) · \(store.groceryBudget.mealBudget.moneyText(currency: store.groceryBudget.currency))/meal"
                )

                Text(store.hasPremiumAccess
                     ? "Manage your Scotiabank and TD balances in the Banks & Cards tab to sync paycheck-smart grocery budgets with Beyond Kitchen."
                     : "Connect Beyond ID to sync Scotiabank and TD balances and power budget groceries in Beyond Kitchen.")
                    .font(.footnote)
                    .foregroundStyle(.secondary)
            }

            WalletPanel {
                Eyebrow(text: "Free market tools")
                Text("Watchlist, movers, crypto prices, and wallet balance viewing")
                    .font(.title3.weight(.bold))
                    .foregroundStyle(.white)
                HStack(spacing: 10) {
                    MetricTile(title: "Watchlist", value: "\(store.watchlistAssets.count) assets")
                    MetricTile(title: "Top mover", value: store.topMover?.symbol ?? "--")
                }
                MetricTile(title: "Weekly ideas", value: "$5-$10")
                Text("Sign in only when you need account-linked controls like cash, card setup, managing watched addresses, or full ledger history.")
                    .font(.footnote)
                    .foregroundStyle(.secondary)
            }

            WalletPanel {
                HStack {
                    Eyebrow(text: "System status")
                    Spacer()
                    if store.isRefreshing {
                        ProgressView()
                    }
                }
                Label(store.statusMessage, systemImage: "checkmark.seal.fill")
                    .foregroundStyle(Color.walletMint)
            }

            WalletPanel {
                Eyebrow(text: store.hasPremiumAccess ? "Connected Beyond ID Profile" : "Beyond ID Profile")
                if store.hasPremiumAccess, let profile = activeProfile {
                    HStack(spacing: 12) {
                        ZStack {
                            Circle()
                                .fill(Color.walletMint.opacity(0.2))
                            Text(String(profile.resolvedName.prefix(1)).uppercased())
                                .font(.title3.weight(.black))
                                .foregroundStyle(Color.walletMint)
                        }
                        .frame(width: 44, height: 44)

                        VStack(alignment: .leading, spacing: 2) {
                            Text(profile.resolvedName)
                                .font(.title3.weight(.bold))
                                .foregroundStyle(.white)
                            if let email = profile.email, !email.isEmpty {
                                Text(email)
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            } else {
                                Text("Beyond ID #\(profile.id)")
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                        }
                        Spacer()
                        Text("ID #\(profile.id)")
                            .font(.caption2.weight(.bold))
                            .padding(.horizontal, 8)
                            .padding(.vertical, 4)
                            .background(Color.walletMint.opacity(0.18), in: Capsule())
                            .foregroundStyle(Color.walletMint)
                    }
                } else {
                    Text(store.hasPremiumAccess ? "Beyond ID connected" : "Connect Beyond ID to sync your profile")
                        .font(.title3.weight(.bold))
                        .foregroundStyle(.white)
                    Text("Wallet balance, markets, and crypto viewing are free. Cash, banks, card controls, and full activity sync with your Beyond ID profile.")
                        .foregroundStyle(.secondary)
                }

                Button {
                    if store.hasPremiumAccess {
                        store.disconnectBeyondID()
                    } else {
                        store.connectBeyondID()
                    }
                } label: {
                    Label(store.hasPremiumAccess ? "Sign Out Beyond ID" : "Connect Beyond ID", systemImage: store.hasPremiumAccess ? "lock.open.fill" : "key.fill")
                        .frame(maxWidth: .infinity)
                }
                .buttonStyle(.borderedProminent)
                .tint(store.hasPremiumAccess ? Color.walletGold : Color.walletMint)
            }
        }
    }
}

struct MetricTile: View {
    let title: String
    let value: String

    var body: some View {
        VStack(alignment: .leading, spacing: 8) {
            Text(title.uppercased())
                .font(.caption2.weight(.black))
                .foregroundStyle(.secondary)
            Text(value)
                .font(.headline.weight(.black))
                .foregroundStyle(.white)
                .lineLimit(1)
                .minimumScaleFactor(0.72)
        }
        .padding(14)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(Color.walletPanelSoft, in: RoundedRectangle(cornerRadius: 8))
    }
}
