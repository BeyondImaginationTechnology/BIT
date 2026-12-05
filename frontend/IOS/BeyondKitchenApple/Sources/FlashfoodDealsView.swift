import SwiftUI

struct FlashfoodDealsView: View {
    let deals: [FlashfoodDeal]
    let recipes: [Recipe]
    let budgetCatalog: BudgetCatalog
    @Binding var regionId: String
    @Binding var storeId: String
    @Binding var claimedFlashfoodRaw: String
    let openCartTab: () -> Void
    let onSelectRecipe: (Recipe) -> Void

    @State private var selectedCategory = "All"

    private let categories = ["All", "Produce", "Meat & Seafood", "Dairy & Bakery", "Claimed"]

    private var activeRegion: BudgetCatalog.Region {
        budgetCatalog.regions.first { $0.id == regionId } ?? budgetCatalog.regions[0]
    }

    private var activeStore: BudgetCatalog.Store {
        activeRegion.stores.first { $0.id == storeId } ?? activeRegion.stores[0]
    }

    private var claimedIDs: Set<String> {
        Set(claimedFlashfoodRaw.split(separator: "|").map(String.init))
    }

    private var claimedDeals: [FlashfoodDeal] {
        deals.filter { claimedIDs.contains($0.id) }
    }

    private var totalClaimedCost: Double {
        claimedDeals.reduce(0) { $0 + $1.scaledFlashfoodPrice(for: activeRegion) }
    }

    private var totalClaimedSavings: Double {
        claimedDeals.reduce(0) { $0 + $1.savingsAmount(for: activeRegion) }
    }

    private var filteredDeals: [FlashfoodDeal] {
        deals.filter { deal in
            if selectedCategory == "Claimed" {
                return claimedIDs.contains(deal.id)
            }
            if selectedCategory != "All" {
                return deal.category == selectedCategory
            }
            return true
        }
    }

    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 16) {
                    headerBanner
                    categoryFilterStrip
                    if filteredDeals.isEmpty {
                        ContentUnavailableView(
                            selectedCategory == "Claimed" ? "No claimed Flashfood deals" : "No deals in this category",
                            systemImage: "tag.slash",
                            description: Text("Claim a 50%+ off surplus box to automatically deduct matched ingredients from your recipe cart.")
                        )
                        .padding(.top, 20)
                    } else {
                        LazyVStack(spacing: 14) {
                            ForEach(filteredDeals) { deal in
                                FlashfoodDealCard(
                                    deal: deal,
                                    region: activeRegion,
                                    store: activeStore,
                                    matchedRecipes: matchedRecipes(for: deal),
                                    isClaimed: claimedIDs.contains(deal.id),
                                    onToggleClaim: { toggleClaim(deal.id) },
                                    onOpenRecipe: onSelectRecipe
                                )
                            }
                        }
                    }
                }
                .padding(.horizontal, 16)
                .padding(.vertical, 14)
            }
            .background(KitchenStyle.paper.ignoresSafeArea())
            .navigationTitle("Flashfood Rescue")
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    if let url = URL(string: "https://www.flashfood.com/en/locations") {
                        Link(destination: url) {
                            Label("Zones", systemImage: "map")
                        }
                    }
                }
            }
        }
    }

    private var headerBanner: some View {
        VStack(alignment: .leading, spacing: 8) {
            Text("FLASHFOOD SURPLUS RESCUE · 50%+ OFF")
                .font(.system(size: 10, weight: .bold))
                .tracking(1.1)
                .foregroundStyle(KitchenStyle.green)

            if claimedDeals.isEmpty {
                Text("Rescue surplus groceries at \(activeStore.name)")
                    .font(.system(size: 24, weight: .medium, design: .serif))
                    .foregroundStyle(KitchenStyle.ink)
                Text("Claim near-best-before produce, meat, and bakery boxes for same-day pickup. Matched ingredients automatically become $0 extra in your Plan & Cart.")
                    .font(.system(size: 13))
                    .foregroundStyle(KitchenStyle.muted)
            } else {
                Text(String(format: "%d surplus %@ claimed · Saving $%.2f %@", claimedDeals.count, claimedDeals.count == 1 ? "deal" : "deals", totalClaimedSavings, activeRegion.currency))
                    .font(.system(size: 22, weight: .medium, design: .serif))
                    .foregroundStyle(KitchenStyle.ink)
                Text(String(format: "Flashfood pickup subtotal: $%.2f %@ at %@", totalClaimedCost, activeRegion.currency, activeStore.name))
                    .font(.system(size: 13))
                    .foregroundStyle(KitchenStyle.muted)
                Button("View in Plan & Cart →") {
                    openCartTab()
                }
                .font(.system(size: 12, weight: .bold))
                .foregroundStyle(KitchenStyle.green)
                .padding(.top, 2)
            }
        }
        .padding(16)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(claimedDeals.isEmpty ? Color.white : KitchenStyle.sage, in: RoundedRectangle(cornerRadius: 18))
    }

    private var categoryFilterStrip: some View {
        ScrollView(.horizontal, showsIndicators: false) {
            HStack(spacing: 8) {
                ForEach(categories, id: \.self) { category in
                    let isSelected = selectedCategory == category
                    Button {
                        selectedCategory = category
                    } label: {
                        Text(category)
                            .font(.system(size: 12, weight: .bold))
                            .padding(.horizontal, 14)
                            .padding(.vertical, 8)
                            .background(isSelected ? KitchenStyle.green : Color.white, in: Capsule())
                            .foregroundStyle(isSelected ? Color.white : KitchenStyle.ink)
                    }
                    .buttonStyle(.plain)
                }
            }
        }
    }

    private func matchedRecipes(for deal: FlashfoodDeal) -> [Recipe] {
        let idSet = Set(deal.matchedRecipeIds)
        let ingSet = Set(deal.matchedIngredients)
        return recipes.filter { recipe in
            idSet.contains(recipe.id) || recipe.ingredients.contains { ingSet.contains($0.name) }
        }
    }

    private func toggleClaim(_ id: String) {
        var next = claimedIDs
        if next.contains(id) {
            next.remove(id)
        } else {
            next.insert(id)
        }
        claimedFlashfoodRaw = next.sorted().joined(separator: "|")
    }
}

private struct FlashfoodDealCard: View {
    let deal: FlashfoodDeal
    let region: BudgetCatalog.Region
    let store: BudgetCatalog.Store
    let matchedRecipes: [Recipe]
    let isClaimed: Bool
    let onToggleClaim: () -> Void
    let onOpenRecipe: (Recipe) -> Void

    var body: some View {
        VStack(alignment: .leading, spacing: 10) {
            HStack {
                Text("-\(deal.discountPercent)% OFF")
                    .font(.system(size: 11, weight: .bold))
                    .padding(.horizontal, 10)
                    .padding(.vertical, 4)
                    .background(KitchenStyle.green, in: Capsule())
                    .foregroundStyle(Color.white)
                Spacer()
                Text("\(deal.quantityLeft) left · \(deal.category)")
                    .font(.system(size: 11, weight: .semibold))
                    .foregroundStyle(Color.orange)
            }

            Text(deal.title)
                .font(.system(size: 18, weight: .medium, design: .serif))
                .foregroundStyle(KitchenStyle.ink)

            Text(deal.description)
                .font(.system(size: 13))
                .foregroundStyle(KitchenStyle.muted)

            VStack(alignment: .leading, spacing: 4) {
                Label(deal.pickupWindow, systemImage: "clock")
                Label("\(store.name) · \(deal.storeHint)", systemImage: "mappin.and.ellipse")
                Label(deal.bestBefore, systemImage: "leaf")
            }
            .font(.system(size: 11))
            .foregroundStyle(KitchenStyle.muted)
            .padding(10)
            .frame(maxWidth: .infinity, alignment: .leading)
            .background(KitchenStyle.paper, in: RoundedRectangle(cornerRadius: 10))

            if !matchedRecipes.isEmpty {
                ScrollView(.horizontal, showsIndicators: false) {
                    HStack(spacing: 6) {
                        ForEach(matchedRecipes.prefix(3)) { recipe in
                            Button(recipe.name) {
                                onOpenRecipe(recipe)
                            }
                            .font(.system(size: 11, weight: .semibold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 5)
                            .background(KitchenStyle.sage, in: Capsule())
                            .foregroundStyle(KitchenStyle.green)
                        }
                    }
                }
            }

            Divider()

            HStack {
                VStack(alignment: .leading, spacing: 2) {
                    HStack(alignment: .firstTextBaseline, spacing: 6) {
                        Text(String(format: "$%.2f", deal.scaledFlashfoodPrice(for: region)))
                            .font(.system(size: 20, weight: .bold))
                            .foregroundStyle(KitchenStyle.green)
                        Text(String(format: "$%.2f", deal.scaledOriginalPrice(for: region)))
                            .font(.system(size: 12))
                            .strikethrough()
                            .foregroundStyle(KitchenStyle.muted)
                    }
                    Text(String(format: "Save $%.2f %@", deal.savingsAmount(for: region), region.currency))
                        .font(.system(size: 11, weight: .bold))
                        .foregroundStyle(KitchenStyle.green)
                }

                Spacer()

                Button {
                    onToggleClaim()
                } label: {
                    Text(isClaimed ? "✓ Claimed" : "Claim Deal")
                        .font(.system(size: 13, weight: .bold))
                        .padding(.horizontal, 16)
                        .padding(.vertical, 9)
                        .background(isClaimed ? KitchenStyle.sage : KitchenStyle.green, in: Capsule())
                        .foregroundStyle(isClaimed ? KitchenStyle.green : Color.white)
                }
                .buttonStyle(.plain)
            }
        }
        .padding(16)
        .background(Color.white, in: RoundedRectangle(cornerRadius: 18))
        .overlay(
            RoundedRectangle(cornerRadius: 18)
                .stroke(isClaimed ? KitchenStyle.green : Color.clear, lineWidth: 2)
        )
    }
}
