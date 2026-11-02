import SwiftUI
import UIKit

struct AccountsView: View {
    @State private var selectedTab = 0

    private var screenTitle: String {
        switch selectedTab {
        case 0: "Scotiabank & TD"
        case 1: "Beyond Card"
        default: "Beyond Cash"
        }
    }

    var body: some View {
        BeyondIDGate(featureName: "Banks, Cards & Cash", lockedMessage: "Syncing Scotiabank and TD balances, Beyond Kitchen grocery budgets, and card controls require a verified Beyond ID session.") {
            WalletScreen(title: screenTitle) {
                Picker("Account Section", selection: $selectedTab) {
                    Text("Banks").tag(0)
                    Text("Card").tag(1)
                    Text("Cash").tag(2)
                }
                .pickerStyle(.segmented)

                if selectedTab == 0 {
                    BanksContentView()
                } else if selectedTab == 1 {
                    CardContentView()
                } else {
                    CashContentView()
                }
            }
        }
    }
}

struct BanksContentView: View {
    @EnvironmentObject private var store: WalletStore

    @State private var editingInstitution: BankInstitution?
    @State private var balanceInput = ""
    @State private var lastFourInput = ""
    @State private var accountNameInput = ""

    @State private var sourceMode = "combined"
    @State private var payCycle = "biweekly"
    @State private var allocationPercent: Decimal = 15
    @State private var autoSyncFromBanks = true
    @State private var manualBudgetInput = "140"

    private let allocationPresets: [Decimal] = [10, 15, 20, 25]

    var body: some View {
        WalletPanel {
            HStack(alignment: .top) {
                VStack(alignment: .leading, spacing: 6) {
                    Eyebrow(text: "Canadian Bank Sync")
                    Text("Scotiabank & TD Canada Trust")
                        .font(.title3.weight(.bold))
                        .foregroundStyle(.white)
                    Text("Sync your available chequing/savings balances and connect them directly to Beyond Kitchen for paycheck-smart budget groceries.")
                        .font(.footnote)
                        .foregroundStyle(.secondary)
                }
                Spacer()
                Button {
                    Task { await store.syncAllBanks() }
                } label: {
                    if store.isSyncingBanks {
                        ProgressView()
                    } else {
                        Label("Sync", systemImage: "arrow.clockwise")
                            .font(.caption.weight(.bold))
                    }
                }
                .buttonStyle(.borderedProminent)
                .tint(Color.walletMint)
                .disabled(store.isSyncingBanks)
            }

            HStack(spacing: 10) {
                MetricTile(title: "Scotiabank", value: store.scotiabankAccount.availableBalance.moneyText(currency: store.scotiabankAccount.currency))
                MetricTile(title: "TD Bank", value: store.tdAccount.availableBalance.moneyText(currency: store.tdAccount.currency))
            }
        }

        ForEach([store.scotiabankAccount, store.tdAccount], id: \.institution) { account in
            BankCardTile(
                account: account,
                isEditing: editingInstitution == account.institution,
                balanceInput: $balanceInput,
                lastFourInput: $lastFourInput,
                accountNameInput: $accountNameInput,
                onStartEdit: {
                    editingInstitution = account.institution
                    balanceInput = account.connected ? "\((account.availableBalance as NSDecimalNumber).doubleValue)" : ""
                    lastFourInput = ""
                    accountNameInput = account.accountName
                },
                onCancelEdit: {
                    editingInstitution = nil
                },
                onSaveSync: {
                    let parsed = Decimal(string: balanceInput.replacingOccurrences(of: ",", with: "")) ?? 0
                    Task {
                        await store.connectOrUpdateBank(
                            institution: account.institution,
                            balance: parsed,
                            lastFour: lastFourInput,
                            accountName: accountNameInput,
                            currency: account.currency
                        )
                        editingInstitution = nil
                        syncBudgetFormFromStore()
                    }
                },
                onDisconnect: {
                    Task {
                        await store.disconnectBank(institution: account.institution)
                        syncBudgetFormFromStore()
                    }
                }
            )
        }

        WalletPanel {
            HStack {
                VStack(alignment: .leading, spacing: 4) {
                    Eyebrow(text: "Connected to Beyond Kitchen")
                    Text("Budget Groceries Planner")
                        .font(.title3.weight(.bold))
                        .foregroundStyle(.white)
                }
                Spacer()
                Image(systemName: "cart.fill.badge.plus")
                    .font(.title2)
                    .foregroundStyle(Color.walletGold)
            }

            HStack(spacing: 10) {
                MetricTile(
                    title: "\(store.groceryBudget.payCycle.capitalized) Grocery Budget",
                    value: store.groceryBudget.payPeriodBudget.moneyText(currency: store.groceryBudget.currency)
                )
                MetricTile(
                    title: "Per-Meal Target",
                    value: store.groceryBudget.mealBudget.moneyText(currency: store.groceryBudget.currency)
                )
            }

            MetricTile(
                title: "Bank Balance After Groceries",
                value: store.groceryBudget.balanceAfterGroceries.moneyText(currency: store.groceryBudget.currency)
            )

            VStack(alignment: .leading, spacing: 10) {
                Text("FUNDING BANK SOURCE")
                    .font(.caption2.weight(.black))
                    .foregroundStyle(.secondary)
                Picker("Funding Source", selection: $sourceMode) {
                    Text("Scotia + TD").tag("combined")
                    Text("Scotiabank").tag("scotiabank")
                    Text("TD").tag("td")
                    Text("Fixed").tag("fixed")
                }
                .pickerStyle(.segmented)

                Text("PAY SCHEDULE")
                    .font(.caption2.weight(.black))
                    .foregroundStyle(.secondary)
                Picker("Pay Cycle", selection: $payCycle) {
                    Text("Biweekly (14d)").tag("biweekly")
                    Text("Weekly (7d)").tag("weekly")
                    Text("1 Meal").tag("single")
                }
                .pickerStyle(.segmented)

                if sourceMode != "fixed" {
                    Toggle("Auto-size grocery budget from bank balance", isOn: $autoSyncFromBanks)
                        .font(.footnote.weight(.semibold))
                        .foregroundStyle(.white)
                        .tint(Color.walletMint)
                }

                if sourceMode != "fixed" && autoSyncFromBanks {
                    HStack(spacing: 8) {
                        Text("Allocation:")
                            .font(.caption.weight(.bold))
                            .foregroundStyle(.secondary)
                        ForEach(allocationPresets, id: \.self) { pct in
                            Button("\((pct as NSDecimalNumber).intValue)%") {
                                allocationPercent = pct
                            }
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .foregroundStyle(allocationPercent == pct ? Color.black : Color.white)
                            .background(allocationPercent == pct ? Color.walletMint : Color.walletPanelSoft, in: Capsule())
                            .buttonStyle(.plain)
                        }
                    }
                } else {
                    VStack(alignment: .leading, spacing: 6) {
                        Text("CUSTOM GROCERY BUDGET (CAD)")
                            .font(.caption2.weight(.black))
                            .foregroundStyle(.secondary)
                        TextField("140", text: $manualBudgetInput)
                            .keyboardType(.decimalPad)
                            .padding(12)
                            .background(Color.walletPanelSoft, in: RoundedRectangle(cornerRadius: 8))
                            .foregroundStyle(.white)
                    }
                }
            }

            HStack(spacing: 10) {
                Button {
                    let customCap = Decimal(string: manualBudgetInput) ?? store.groceryBudget.payPeriodBudget
                    Task {
                        await store.saveGroceryBudget(
                            sourceMode: sourceMode,
                            allocationPercent: allocationPercent,
                            autoSync: sourceMode != "fixed" && autoSyncFromBanks,
                            payCycle: payCycle,
                            payPeriodBudget: customCap
                        )
                        syncBudgetFormFromStore()
                    }
                } label: {
                    Label("Save Budget", systemImage: "checkmark.circle.fill")
                        .frame(maxWidth: .infinity)
                }
                .buttonStyle(.borderedProminent)
                .tint(Color.walletMint)

                Button {
                    openBeyondKitchen()
                } label: {
                    Label("Make Groceries", systemImage: "fork.knife")
                        .frame(maxWidth: .infinity)
                }
                .buttonStyle(.borderedProminent)
                .tint(Color.walletGold)
            }
        }
        .onAppear {
            syncBudgetFormFromStore()
        }
    }

    private func syncBudgetFormFromStore() {
        sourceMode = store.groceryBudget.sourceMode
        payCycle = store.groceryBudget.payCycle
        allocationPercent = store.groceryBudget.allocationPercent
        autoSyncFromBanks = store.groceryBudget.autoSyncFromBanks
        manualBudgetInput = "\((store.groceryBudget.payPeriodBudget as NSDecimalNumber).intValue)"
    }

    private func openBeyondKitchen() {
        let budgetInt = (store.groceryBudget.payPeriodBudget as NSDecimalNumber).intValue
        let mealInt = (store.groceryBudget.mealBudget as NSDecimalNumber).intValue
        let appURL = URL(string: "beyondkitchen://budget?pay_budget=\(budgetInt)&meal_budget=\(mealInt)&pay_cycle=\(store.groceryBudget.payCycle)")!
        let webURL = URL(string: "https://beyondimagination.co.technology/beyond-kitchen/#budget")!
        UIApplication.shared.open(appURL, options: [:]) { opened in
            if !opened {
                UIApplication.shared.open(webURL)
            }
        }
    }
}

private struct BankCardTile: View {
    let account: BankAccount
    let isEditing: Bool
    @Binding var balanceInput: String
    @Binding var lastFourInput: String
    @Binding var accountNameInput: String
    let onStartEdit: () -> Void
    let onCancelEdit: () -> Void
    let onSaveSync: () -> Void
    let onDisconnect: () -> Void

    private var gradientColors: [Color] {
        switch account.institution {
        case .scotiabank:
            return [Color(red: 0.48, green: 0.04, blue: 0.08), Color(red: 0.88, green: 0.07, blue: 0.14)]
        case .td:
            return [Color(red: 0.01, green: 0.26, blue: 0.09), Color(red: 0.00, green: 0.54, blue: 0.08)]
        }
    }

    var body: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack {
                VStack(alignment: .leading, spacing: 2) {
                    Text("\(account.institutionName.uppercased()) · INST #\(account.institutionNumber)")
                        .font(.caption2.weight(.black))
                        .foregroundStyle(.white.opacity(0.85))
                    Text(account.accountName)
                        .font(.subheadline.weight(.bold))
                        .foregroundStyle(.white)
                }
                Spacer()
                Text(account.connected ? "Synced · \(account.maskedNumber)" : "Ready to sync")
                    .font(.caption2.weight(.bold))
                    .padding(.horizontal, 10)
                    .padding(.vertical, 5)
                    .background(.black.opacity(0.25), in: Capsule())
                    .foregroundStyle(.white)
            }

            Text(account.availableBalance.moneyText(currency: account.currency))
                .font(.system(size: 36, weight: .black, design: .rounded))
                .foregroundStyle(.white)
                .minimumScaleFactor(0.7)

            if let syncedAt = account.lastSyncedAt, account.connected {
                Text("Last synced \(syncedAt)")
                    .font(.caption2)
                    .foregroundStyle(.white.opacity(0.8))
            } else {
                Text("Connect & sync your \(account.institution.shortName) available balance to power Kitchen groceries.")
                    .font(.caption)
                    .foregroundStyle(.white.opacity(0.85))
            }

            if isEditing {
                VStack(alignment: .leading, spacing: 10) {
                    TextField("Available balance (CAD)", text: $balanceInput)
                        .keyboardType(.decimalPad)
                        .padding(10)
                        .background(.black.opacity(0.32), in: RoundedRectangle(cornerRadius: 8))
                        .foregroundStyle(.white)

                    HStack(spacing: 8) {
                        TextField("Account name", text: $accountNameInput)
                            .padding(10)
                            .background(.black.opacity(0.32), in: RoundedRectangle(cornerRadius: 8))
                            .foregroundStyle(.white)

                        TextField("Last 4", text: $lastFourInput)
                            .keyboardType(.numberPad)
                            .frame(width: 84)
                            .padding(10)
                            .background(.black.opacity(0.32), in: RoundedRectangle(cornerRadius: 8))
                            .foregroundStyle(.white)
                    }

                    HStack(spacing: 8) {
                        Button(action: onSaveSync) {
                            Label("Save & Sync", systemImage: "arrow.triangle.2.circlepath")
                                .font(.caption.weight(.bold))
                                .frame(maxWidth: .infinity)
                        }
                        .buttonStyle(.borderedProminent)
                        .tint(.white)
                        .foregroundStyle(.black)

                        Button("Cancel", action: onCancelEdit)
                            .font(.caption.weight(.bold))
                            .buttonStyle(.bordered)
                            .tint(.white)
                    }
                }
            } else {
                HStack(spacing: 10) {
                    Button(action: onStartEdit) {
                        Label(account.connected ? "Update & Sync Balance" : "Connect & Sync \(account.institution.shortName)", systemImage: "building.columns.fill")
                            .font(.caption.weight(.bold))
                    }
                    .buttonStyle(.borderedProminent)
                    .tint(.white)
                    .foregroundStyle(.black)

                    if account.connected {
                        Button("Unlink", action: onDisconnect)
                            .font(.caption.weight(.bold))
                            .buttonStyle(.bordered)
                            .tint(.white)
                    }
                }
            }
        }
        .padding(20)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(
            .linearGradient(colors: gradientColors, startPoint: .topLeading, endPoint: .bottomTrailing),
            in: RoundedRectangle(cornerRadius: 12)
        )
    }
}

struct CashView: View {
    var body: some View {
        BeyondIDGate(featureName: "Beyond Cash", lockedMessage: "Provider-backed CAD and USD balances require a verified Beyond ID session.") {
            WalletScreen(title: "Beyond Cash") {
                CashContentView()
            }
        }
    }
}

struct CashContentView: View {
    @EnvironmentObject private var store: WalletStore

    var body: some View {
        WalletPanel {
            Eyebrow(text: "Provider-backed money")
            Text("Cash accounts stay separate from bit$ Rewards.")
                .font(.title2.weight(.bold))
                .foregroundStyle(.white)
            Text("Only reconciled provider funds may enter CAD or USD balances after regulated wallet onboarding is active.")
                .foregroundStyle(.secondary)
        }

        ForEach(Array(store.cashAccounts.enumerated()), id: \.element.id) { _, account in
            WalletPanel {
                HStack {
                    VStack(alignment: .leading, spacing: 5) {
                        Text("\(account.currency) balance")
                            .font(.headline.weight(.bold))
                            .foregroundStyle(.white)
                        Text(account.status.displayName)
                            .font(.caption)
                            .foregroundStyle(.secondary)
                    }
                    Spacer()
                    Image(systemName: account.status == .active ? "checkmark.circle.fill" : "clock.fill")
                        .foregroundStyle(account.status == .active ? Color.walletMint : Color.walletGold)
                }

                Text(account.availableBalance.moneyText(currency: account.currency))
                    .font(.system(size: 38, weight: .black, design: .rounded))
                    .foregroundStyle(.white)
                    .minimumScaleFactor(0.7)

                Text("\(account.pendingBalance.moneyText(currency: account.currency)) pending")
                    .font(.footnote)
                    .foregroundStyle(.secondary)
            }
        }

        WalletPanel {
            Label("Two-ledger protection", systemImage: "lock.shield.fill")
                .font(.headline.weight(.bold))
                .foregroundStyle(Color.walletMint)
            Text("Learning rewards can never increase a provider cash balance.")
                .foregroundStyle(.secondary)
        }
    }
}
