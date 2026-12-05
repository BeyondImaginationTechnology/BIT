import SwiftUI
import UIKit

enum KitchenStyle {
    static let paper = Color(red: 0.965, green: 0.961, blue: 0.937)
    static let ink = Color(red: 0.157, green: 0.192, blue: 0.145)
    static let green = Color(red: 0.251, green: 0.357, blue: 0.259)
    static let muted = Color(red: 0.45, green: 0.48, blue: 0.42)
    static let gold = Color(red: 0.86, green: 0.75, blue: 0.46)
    static let sage = Color(red: 0.91, green: 0.93, blue: 0.88)
}

private enum KitchenTab: Hashable {
    case discover, flashfood, planner, saved
}

struct KitchenRootView: View {
    @AppStorage("beyond.kitchen.favoriteIds") private var savedIDs = ""
    @AppStorage("beyond.kitchen.scheduledEntries") private var scheduledEntriesRaw = ""
    @AppStorage("beyond.kitchen.pantryOwned") private var pantryOwnedRaw = ""
    @AppStorage("beyond.kitchen.claimedFlashfoodIds") private var claimedFlashfoodRaw = ""
    @AppStorage("beyond.kitchen.payCycle") private var payCycle = "biweekly"
    @AppStorage("beyond.kitchen.payBudget") private var payBudget: Double = 140
    @AppStorage("beyond.kitchen.mealBudget") private var mealBudget: Double = 18
    @AppStorage("beyond.kitchen.thrifty") private var thrifty = false
    @AppStorage("beyond.kitchen.regionId") private var regionId = "ca-bc"
    @AppStorage("beyond.kitchen.storeId") private var storeId = ""
    @AppStorage("beyond.kitchen.deliveryId") private var deliveryId = "in-store"
    @AppStorage("beyond.kitchen.whenSlot") private var whenSlot = "asap"

    @StateObject private var bankStore = KitchenBankSyncStore()
    @State private var tab: KitchenTab = .discover
    @State private var flashfoodSelectedRecipe: Recipe?
    private let recipes = Recipe.load()
    private let budgetCatalog = BudgetCatalog.load()
    private let flashfoodDeals = FlashfoodDeal.load()

    var body: some View {
        TabView(selection: $tab) {
            RecipeLibraryView(
                recipes: recipes,
                budgetCatalog: budgetCatalog,
                savedIDs: $savedIDs,
                scheduledEntriesRaw: $scheduledEntriesRaw,
                pantryOwnedRaw: $pantryOwnedRaw,
                payCycle: $payCycle,
                payBudget: $payBudget,
                mealBudget: $mealBudget,
                thrifty: $thrifty,
                regionId: $regionId,
                storeId: $storeId,
                deliveryId: $deliveryId,
                whenSlot: $whenSlot,
                openCartTab: { tab = .planner }
            )
            .tabItem { Label("Discover", systemImage: "sparkles") }
            .tag(KitchenTab.discover)

            FlashfoodDealsView(
                deals: flashfoodDeals,
                recipes: recipes,
                budgetCatalog: budgetCatalog,
                regionId: $regionId,
                storeId: $storeId,
                claimedFlashfoodRaw: $claimedFlashfoodRaw,
                openCartTab: { tab = .planner },
                onSelectRecipe: { recipe in
                    flashfoodSelectedRecipe = recipe
                }
            )
            .tabItem { Label("Flashfood", systemImage: "tag.fill") }
            .tag(KitchenTab.flashfood)

            ScheduleAndCartView(
                recipes: recipes,
                budgetCatalog: budgetCatalog,
                flashfoodDeals: flashfoodDeals,
                savedIDs: $savedIDs,
                scheduledEntriesRaw: $scheduledEntriesRaw,
                pantryOwnedRaw: $pantryOwnedRaw,
                claimedFlashfoodRaw: $claimedFlashfoodRaw,
                payCycle: $payCycle,
                payBudget: $payBudget,
                mealBudget: $mealBudget,
                thrifty: $thrifty,
                regionId: $regionId,
                storeId: $storeId,
                deliveryId: $deliveryId
            )
            .tabItem { Label("Plan & Cart", systemImage: "cart.fill") }
            .tag(KitchenTab.planner)

            RecipeLibraryView(
                recipes: recipes,
                budgetCatalog: budgetCatalog,
                savedIDs: $savedIDs,
                scheduledEntriesRaw: $scheduledEntriesRaw,
                pantryOwnedRaw: $pantryOwnedRaw,
                payCycle: $payCycle,
                payBudget: $payBudget,
                mealBudget: $mealBudget,
                thrifty: $thrifty,
                regionId: $regionId,
                storeId: $storeId,
                deliveryId: $deliveryId,
                whenSlot: $whenSlot,
                savedOnly: true,
                openCartTab: { tab = .planner }
            )
            .tabItem { Label("Saved", systemImage: "heart.fill") }
            .tag(KitchenTab.saved)
        }
        .tint(KitchenStyle.green)
        .environmentObject(bankStore)
        .sheet(item: $flashfoodSelectedRecipe) { recipe in
            NavigationStack {
                RecipeDetailView(
                    recipe: recipe,
                    savedIDs: $savedIDs,
                    scheduledEntriesRaw: $scheduledEntriesRaw,
                    whenSlot: $whenSlot,
                    budgetCatalog: budgetCatalog,
                    regionId: regionId,
                    storeId: storeId,
                    deliveryId: deliveryId,
                    thrifty: thrifty,
                    openCartTab: {
                        flashfoodSelectedRecipe = nil
                        tab = .planner
                    }
                )
            }
        }
        .task {
            bankStore.onBudgetSynced = { syncedPay, syncedMeal, syncedCycle in
                if let syncedCycle, ["biweekly", "weekly", "single"].contains(syncedCycle) {
                    payCycle = syncedCycle
                }
                payBudget = syncedPay
                mealBudget = syncedMeal
            }
            if let local = bankStore.computedGroceryBudget(for: payCycle) {
                payBudget = local.payBudget
                mealBudget = local.mealBudget
            }
            await bankStore.restoreAndSync(currentPayCycle: payCycle)
        }
        .onOpenURL { url in
            guard url.scheme == "beyondkitchen" else { return }
            let items = URLComponents(url: url, resolvingAgainstBaseURL: false)?.queryItems ?? []
            if let cyc = items.first(where: { $0.name == "pay_cycle" })?.value,
               ["biweekly", "weekly", "single"].contains(cyc) {
                payCycle = cyc
            }
            if let pb = items.first(where: { $0.name == "pay_budget" })?.value,
               let parsed = Double(pb), parsed > 0 {
                payBudget = parsed
            }
            if let mb = items.first(where: { $0.name == "meal_budget" })?.value,
               let parsed = Double(mb), parsed > 0 {
                mealBudget = parsed
            }
            tab = .discover
        }
    }
}

// Helper for encoding scheduled map "recipeId:slotId,recipeId2:slotId2"
enum ScheduleStorage {
    static func parse(_ raw: String) -> [String: String] {
        var map: [String: String] = [:]
        for pair in raw.split(separator: ",") {
            let parts = pair.split(separator: ":", maxSplits: 1).map(String.init)
            if parts.count == 2 {
                map[parts[0]] = parts[1]
            } else if parts.count == 1 && !parts[0].isEmpty {
                map[parts[0]] = "asap"
            }
        }
        return map
    }

    static func encode(_ map: [String: String]) -> String {
        map.keys.sorted().compactMap { key in
            guard let slot = map[key] else { return nil }
            return "\(key):\(slot)"
        }.joined(separator: ",")
    }
}

private struct RecipeLibraryView: View {
    let recipes: [Recipe]
    let budgetCatalog: BudgetCatalog
    @Binding var savedIDs: String
    @Binding var scheduledEntriesRaw: String
    @Binding var pantryOwnedRaw: String
    @Binding var payCycle: String
    @Binding var payBudget: Double
    @Binding var mealBudget: Double
    @Binding var thrifty: Bool
    @Binding var regionId: String
    @Binding var storeId: String
    @Binding var deliveryId: String
    @Binding var whenSlot: String
    var savedOnly = false
    var openCartTab: () -> Void

    @State private var query = ""
    @State private var cravingQuery = ""
    @State private var filter = "All"
    @State private var selected: Recipe?
    private let filters = ["All", "Quick", "Vegetarian", "Dinner", "Haitian"]

    private var saved: Set<String> { Set(savedIDs.split(separator: ",").map(String.init)) }
    private var scheduledMap: [String: String] { ScheduleStorage.parse(scheduledEntriesRaw) }
    private var pantryOwned: Set<String> { Set(pantryOwnedRaw.split(separator: "|").map(String.init)) }

    private var activeRegion: BudgetCatalog.Region {
        budgetCatalog.regions.first { $0.id == regionId } ?? budgetCatalog.regions[0]
    }
    private var activeStore: BudgetCatalog.Store {
        activeRegion.stores.first { $0.id == storeId } ?? activeRegion.stores[0]
    }
    private var activeDelivery: DeliveryServiceOption {
        DeliveryServiceOption.all.first { $0.id == deliveryId } ?? DeliveryServiceOption.all[0]
    }

    private var featured: Recipe? {
        guard !recipes.isEmpty else { return nil }
        var localCalendar = Calendar(identifier: .gregorian)
        localCalendar.timeZone = .current
        var utcCalendar = Calendar(identifier: .gregorian)
        utcCalendar.timeZone = TimeZone(secondsFromGMT: 0) ?? .current
        var localDay = localCalendar.dateComponents([.year, .month, .day], from: .now)
        localDay.calendar = utcCalendar
        localDay.timeZone = utcCalendar.timeZone
        let dayStart = utcCalendar.date(from: localDay) ?? .now
        let day = Int(dayStart.timeIntervalSince1970 / 86_400)
        return recipes[((day % recipes.count) + recipes.count) % recipes.count]
    }

    private var visibleRecipes: [Recipe] {
        recipes.filter { recipe in
            let matchesQuery = query.isEmpty || ([recipe.name, recipe.description, recipe.category] + recipe.tags + recipe.ingredients.map(\.name))
                .joined(separator: " ").localizedCaseInsensitiveContains(query)
            let matchesFilter = filter == "All"
                || (filter == "Quick" && recipe.timeMinutes < 30)
                || (filter == "Vegetarian" && recipe.tags.contains("Vegetarian"))
                || (filter == "Haitian" && recipe.tags.contains("Haitian"))
                || recipe.category == filter
            return matchesQuery && matchesFilter && (!savedOnly || saved.contains(recipe.id))
        }
    }

    var body: some View {
        NavigationStack {
            ScrollView {
                LazyVStack(alignment: .leading, spacing: 22) {
                    if savedOnly {
                        heading("Your saved recipes", subtitle: "Little favourites, ready when you are.")
                    } else {
                        heading("Eat well on\nyour paycheck.", subtitle: "Sync your Scotiabank and TD balances or set how much money you have. We accommodate recipes to fit your budget and schedule.")
                        KitchenBankBridgeCard(
                            recipes: recipes,
                            budgetCatalog: budgetCatalog,
                            region: activeRegion,
                            store: activeStore,
                            delivery: activeDelivery,
                            scheduledEntriesRaw: $scheduledEntriesRaw,
                            payCycle: $payCycle,
                            payBudget: $payBudget,
                            mealBudget: $mealBudget,
                            thrifty: $thrifty,
                            storeId: $storeId,
                            cravingQuery: cravingQuery,
                            pantryOwned: pantryOwned,
                            openCartTab: openCartTab
                        )
                        BudgetFirstFinderCard(
                            recipes: recipes,
                            budgetCatalog: budgetCatalog,
                            region: activeRegion,
                            store: activeStore,
                            delivery: activeDelivery,
                            scheduledEntriesRaw: $scheduledEntriesRaw,
                            payCycle: $payCycle,
                            payBudget: $payBudget,
                            mealBudget: $mealBudget,
                            thrifty: $thrifty,
                            regionId: $regionId,
                            storeId: $storeId,
                            deliveryId: $deliveryId,
                            whenSlot: $whenSlot,
                            cravingQuery: $cravingQuery,
                            pantryOwned: pantryOwned,
                            openRecipe: { selected = $0 },
                            openCartTab: openCartTab
                        )
                        if let featured {
                            FeaturedRecipeCard(recipe: featured) { selected = featured }
                            DinnerPlannerView(recipes: recipes, fallbackRecipe: featured) { selected = $0 }
                            DailyCarouselView(recipe: featured) { selected = featured }
                        }
                    }

                    if !savedOnly {
                        ScrollView(.horizontal, showsIndicators: false) {
                            HStack(spacing: 8) {
                                ForEach(filters, id: \.self) { option in
                                    Button(option) { filter = option }
                                        .font(.system(size: 12, weight: .semibold))
                                        .padding(.horizontal, 14)
                                        .padding(.vertical, 9)
                                        .foregroundStyle(filter == option ? .white : KitchenStyle.muted)
                                        .background(filter == option ? KitchenStyle.green : .white, in: Capsule())
                                        .overlay(Capsule().stroke(KitchenStyle.green.opacity(filter == option ? 0 : 0.12)))
                                        .buttonStyle(.plain)
                                }
                            }
                        }
                    }

                    if recipes.isEmpty {
                        ContentUnavailableView("Recipes unavailable", systemImage: "fork.knife", description: Text("The recipe library could not be loaded."))
                    } else if visibleRecipes.isEmpty {
                        ContentUnavailableView(savedOnly ? "Nothing saved yet" : "No recipes found", systemImage: savedOnly ? "heart" : "magnifyingglass", description: Text(savedOnly ? "Save a recipe to keep it close." : "Try another search or filter."))
                    } else {
                        LazyVStack(spacing: 12) {
                            ForEach(visibleRecipes) { recipe in
                                let cost = budgetCatalog.cost(for: recipe, region: activeRegion, store: activeStore, delivery: activeDelivery, servings: recipe.servings, thrifty: thrifty, ownedIngredients: pantryOwned)
                                RecipeRow(
                                    recipe: recipe,
                                    costLabel: String(format: "≈ $%.2f %@", cost, activeRegion.currency),
                                    isSaved: saved.contains(recipe.id),
                                    isScheduled: scheduledMap[recipe.id] != nil,
                                    toggleSave: { toggle(recipe) },
                                    toggleSchedule: { toggleSchedule(recipe) }
                                ) {
                                    selected = recipe
                                }
                            }
                        }
                    }
                }
                .padding(.horizontal, 18)
                .padding(.top, 14)
                .padding(.bottom, 28)
            }
            .background(KitchenStyle.paper.ignoresSafeArea())
            .navigationTitle("Beyond Kitchen")
            .navigationBarTitleDisplayMode(.inline)
            .searchable(text: $query, prompt: "Recipes or ingredients")
            .sheet(item: $selected) { recipe in
                RecipeDetailView(
                    recipe: recipe,
                    budgetCatalog: budgetCatalog,
                    region: activeRegion,
                    store: activeStore,
                    delivery: activeDelivery,
                    thrifty: thrifty,
                    savedIDs: $savedIDs,
                    scheduledEntriesRaw: $scheduledEntriesRaw,
                    whenSlot: whenSlot
                )
                .presentationDetents([.large])
                .presentationDragIndicator(.visible)
            }
        }
        .onChange(of: savedIDs) { _, value in
            if savedOnly && value.isEmpty { query = "" }
        }
    }

    private func heading(_ title: String, subtitle: String) -> some View {
        VStack(alignment: .leading, spacing: 9) {
            Text(savedOnly ? "YOUR LITTLE RECIPE BOX" : "MONEY FIRST · WEEKLY & BIWEEKLY PLANNER")
                .font(.system(size: 10, weight: .bold, design: .rounded))
                .tracking(1.7)
                .foregroundStyle(KitchenStyle.green)
            Text(title)
                .font(.system(size: savedOnly ? 35 : 40, weight: .medium, design: .serif))
                .tracking(-1.2)
                .lineSpacing(-2)
                .foregroundStyle(KitchenStyle.ink)
                .fixedSize(horizontal: false, vertical: true)
            Text(subtitle)
                .font(.system(size: 13))
                .lineSpacing(3)
                .foregroundStyle(KitchenStyle.muted)
        }
        .padding(.top, 8)
    }

    private func toggle(_ recipe: Recipe) {
        var ids = saved
        if !ids.insert(recipe.id).inserted { ids.remove(recipe.id) }
        savedIDs = ids.sorted().joined(separator: ",")
    }

    private func toggleSchedule(_ recipe: Recipe) {
        var map = scheduledMap
        if map[recipe.id] != nil {
            map.removeValue(forKey: recipe.id)
        } else {
            map[recipe.id] = whenSlot
        }
        scheduledEntriesRaw = ScheduleStorage.encode(map)
    }
}

private struct BudgetFirstFinderCard: View {
    let recipes: [Recipe]
    let budgetCatalog: BudgetCatalog
    let region: BudgetCatalog.Region
    let store: BudgetCatalog.Store
    let delivery: DeliveryServiceOption
    @Binding var scheduledEntriesRaw: String
    @Binding var payCycle: String
    @Binding var payBudget: Double
    @Binding var mealBudget: Double
    @Binding var thrifty: Bool
    @Binding var regionId: String
    @Binding var storeId: String
    @Binding var deliveryId: String
    @Binding var whenSlot: String
    @Binding var cravingQuery: String
    let pantryOwned: Set<String>
    let openRecipe: (Recipe) -> Void
    let openCartTab: () -> Void

    private let mealPresets: [Double] = [10, 14, 18, 25, 35]
    private let cravings = [("", "Any fits"), ("chicken", "Chicken"), ("Vegetarian", "Vegetarian"), ("Haitian", "Haitian"), ("High protein", "High protein"), ("salmon", "Salmon")]

    private var scheduledMap: [String: String] { ScheduleStorage.parse(scheduledEntriesRaw) }

    private var matchedRecipes: [Recipe] {
        let filtered = recipes.filter { r in
            guard !cravingQuery.isEmpty else { return true }
            let hay = ([r.name, r.description, r.category] + r.tags + r.ingredients.map(\.name)).joined(separator: " ")
            return hay.localizedCaseInsensitiveContains(cravingQuery)
        }
        let pool = filtered.isEmpty ? recipes : filtered
        return pool.sorted { a, b in
            let costA = budgetCatalog.cost(for: a, region: region, store: store, delivery: delivery, servings: a.servings, thrifty: thrifty, ownedIngredients: pantryOwned)
            let costB = budgetCatalog.cost(for: b, region: region, store: store, delivery: delivery, servings: b.servings, thrifty: thrifty, ownedIngredients: pantryOwned)
            let fitsA = costA <= mealBudget
            let fitsB = costB <= mealBudget
            if fitsA != fitsB { return fitsA }
            return costA < costB
        }
    }

    var body: some View {
        VStack(alignment: .leading, spacing: 14) {
            Text("STEP 1 · HOW MUCH MONEY DO YOU HAVE?")
                .font(.system(size: 10, weight: .bold, design: .rounded))
                .tracking(1.2)
                .foregroundStyle(KitchenStyle.green)

            HStack(spacing: 6) {
                ForEach([("biweekly", "Biweekly (14d)"), ("weekly", "Weekly (7d)"), ("single", "1 Meal")], id: \.0) { item in
                    Button(item.1) {
                        payCycle = item.0
                        if item.0 == "weekly" && payBudget > 100 { payBudget = 75 }
                        if item.0 == "biweekly" && payBudget < 90 { payBudget = 140 }
                    }
                    .font(.system(size: 11, weight: .bold))
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 8)
                    .foregroundStyle(payCycle == item.0 ? .white : KitchenStyle.green)
                    .background(payCycle == item.0 ? KitchenStyle.green : .white, in: Capsule())
                    .buttonStyle(.plain)
                }
            }

            HStack {
                Text("Pay-period food budget:")
                    .font(.system(size: 12, weight: .semibold))
                    .foregroundStyle(KitchenStyle.ink)
                Spacer()
                Stepper("$\(Int(payBudget)) \(region.currency)", value: $payBudget, in: 15...1000, step: 10)
                    .font(.system(size: 12, weight: .bold))
                    .foregroundStyle(KitchenStyle.green)
            }

            ScrollView(.horizontal, showsIndicators: false) {
                HStack(spacing: 6) {
                    Text("Meal limit:")
                        .font(.system(size: 11, weight: .semibold))
                        .foregroundStyle(KitchenStyle.muted)
                    ForEach(mealPresets, id: \.self) { cap in
                        Button("Under $\(Int(cap))") { mealBudget = cap }
                            .font(.system(size: 11, weight: .bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .foregroundStyle(mealBudget == cap ? .white : KitchenStyle.green)
                            .background(mealBudget == cap ? KitchenStyle.green : .white, in: Capsule())
                            .buttonStyle(.plain)
                    }
                }
            }

            Toggle(isOn: $thrifty) {
                VStack(alignment: .leading, spacing: 2) {
                    Text("Stretch my budget (Thrifty Swaps)")
                        .font(.system(size: 12, weight: .bold))
                        .foregroundStyle(KitchenStyle.ink)
                    Text("Swap pricey proteins & herbs for value/pantry options")
                        .font(.system(size: 10))
                        .foregroundStyle(KitchenStyle.muted)
                }
            }
            .tint(KitchenStyle.green)

            Divider()

            Text("STEP 2 · WHAT DO YOU WANT TO EAT?")
                .font(.system(size: 10, weight: .bold, design: .rounded))
                .tracking(1.2)
                .foregroundStyle(KitchenStyle.green)

            TextField("e.g. chicken, Haitian griot, vegetarian, salmon…", text: $cravingQuery)
                .font(.system(size: 13))
                .padding(11)
                .background(.white, in: RoundedRectangle(cornerRadius: 11))

            ScrollView(.horizontal, showsIndicators: false) {
                HStack(spacing: 6) {
                    ForEach(cravings, id: \.0) { item in
                        Button(item.1) { cravingQuery = item.0 }
                            .font(.system(size: 11, weight: .semibold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .foregroundStyle(cravingQuery == item.0 ? .white : KitchenStyle.green)
                            .background(cravingQuery == item.0 ? KitchenStyle.green : .white, in: Capsule())
                            .buttonStyle(.plain)
                    }
                }
            }

            Text("STEP 3 · WHEN ARE WE PLANNING THIS RECIPE?")
                .font(.system(size: 10, weight: .bold, design: .rounded))
                .tracking(1.2)
                .foregroundStyle(KitchenStyle.green)

            ScrollView(.horizontal, showsIndicators: false) {
                HStack(spacing: 6) {
                    ForEach(ScheduleSlotOption.all) { slot in
                        Button(slot.shortLabel) { whenSlot = slot.id }
                            .font(.system(size: 11, weight: .bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 7)
                            .foregroundStyle(whenSlot == slot.id ? .white : KitchenStyle.ink)
                            .background(whenSlot == slot.id ? KitchenStyle.green : .white, in: Capsule())
                            .buttonStyle(.plain)
                    }
                }
            }

            HStack {
                Menu {
                    ForEach(DeliveryServiceOption.all) { svc in
                        Button("\(svc.name) (\(svc.badge))") { deliveryId = svc.id }
                    }
                } label: {
                    Label("Delivery: \(delivery.shortName)", systemImage: "bag.fill")
                        .font(.system(size: 11, weight: .bold))
                        .padding(.horizontal, 10)
                        .padding(.vertical, 7)
                        .background(.white, in: Capsule())
                }
                Spacer()
                if !scheduledMap.isEmpty {
                    Button(action: openCartTab) {
                        Label("\(scheduledMap.count) Scheduled · View Cart →", systemImage: "cart.fill")
                            .font(.system(size: 11, weight: .bold))
                            .padding(.horizontal, 11)
                            .padding(.vertical, 7)
                            .foregroundStyle(.white)
                            .background(KitchenStyle.green, in: Capsule())
                    }
                    .buttonStyle(.plain)
                }
            }

            VStack(spacing: 9) {
                ForEach(matchedRecipes.prefix(3)) { recipe in
                    let stdCost = budgetCatalog.cost(for: recipe, region: region, store: store, delivery: delivery, servings: recipe.servings, thrifty: thrifty, ownedIngredients: pantryOwned)
                    let swapCost = budgetCatalog.cost(for: recipe, region: region, store: store, delivery: delivery, servings: recipe.servings, thrifty: true, ownedIngredients: pantryOwned)
                    let fitsNow = stdCost <= mealBudget
                    let fitsWithSwaps = !fitsNow && swapCost <= mealBudget
                    let isScheduled = scheduledMap[recipe.id] != nil

                    VStack(alignment: .leading, spacing: 7) {
                        HStack {
                            Text(fitsNow ? "✓ FITS $\(Int(mealBudget)) BUDGET" : (fitsWithSwaps ? "✦ FITS WITH THRIFTY SWAPS" : "CLOSEST MATCH · USE SWAPS"))
                                .font(.system(size: 9, weight: .bold))
                                .padding(.horizontal, 8)
                                .padding(.vertical, 4)
                                .foregroundStyle(fitsNow ? KitchenStyle.green : KitchenStyle.ink)
                                .background(fitsNow ? KitchenStyle.sage : KitchenStyle.gold.opacity(0.35), in: Capsule())
                            Spacer()
                            Text(String(format: "≈ $%.2f %@", stdCost, region.currency))
                                .font(.system(size: 14, weight: .bold, design: .serif))
                                .foregroundStyle(KitchenStyle.green)
                        }
                        HStack {
                            VStack(alignment: .leading, spacing: 2) {
                                Text(recipe.name)
                                    .font(.system(size: 17, weight: .medium, design: .serif))
                                    .foregroundStyle(KitchenStyle.ink)
                                Text(String(format: "%d servings · ≈ $%.2f/srv · %dm", recipe.servings, stdCost / Double(max(1, recipe.servings)), recipe.timeMinutes))
                                    .font(.system(size: 10))
                                    .foregroundStyle(KitchenStyle.muted)
                            }
                            Spacer()
                            if fitsWithSwaps && !thrifty {
                                Button("Apply Swaps") { thrifty = true }
                                    .font(.system(size: 10, weight: .bold))
                                    .padding(.horizontal, 9)
                                    .padding(.vertical, 6)
                                    .background(KitchenStyle.gold.opacity(0.4), in: Capsule())
                                    .buttonStyle(.plain)
                            }
                            Button(isScheduled ? "Scheduled ✓" : "Schedule +") {
                                var map = scheduledMap
                                if map[recipe.id] != nil {
                                    map.removeValue(forKey: recipe.id)
                                } else {
                                    map[recipe.id] = whenSlot
                                }
                                scheduledEntriesRaw = ScheduleStorage.encode(map)
                            }
                            .font(.system(size: 11, weight: .bold))
                            .padding(.horizontal, 11)
                            .padding(.vertical, 7)
                            .foregroundStyle(.white)
                            .background(KitchenStyle.green, in: Capsule())
                            .buttonStyle(.plain)
                        }
                    }
                    .padding(12)
                    .background(.white, in: RoundedRectangle(cornerRadius: 14))
                    .onTapGesture { openRecipe(recipe) }
                }
            }
        }
        .padding(18)
        .background(Color(red: 0.929, green: 0.945, blue: 0.910), in: RoundedRectangle(cornerRadius: 20))
    }
}

private struct KitchenBankBridgeCard: View {
    @EnvironmentObject private var bankStore: KitchenBankSyncStore

    let recipes: [Recipe]
    let budgetCatalog: BudgetCatalog
    let region: BudgetCatalog.Region
    let store: BudgetCatalog.Store
    let delivery: DeliveryServiceOption
    @Binding var scheduledEntriesRaw: String
    @Binding var payCycle: String
    @Binding var payBudget: Double
    @Binding var mealBudget: Double
    @Binding var thrifty: Bool
    @Binding var storeId: String
    let cravingQuery: String
    let pantryOwned: Set<String>
    let openCartTab: () -> Void

    @State private var editingInst: String?
    @State private var balanceField = ""
    @State private var lastFourField = ""

    private let shareOptions: [Double] = [10, 15, 20, 25]

    var body: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack(alignment: .top) {
                VStack(alignment: .leading, spacing: 4) {
                    Text("CONNECTED BEYOND PAY · CANADIAN BANKS")
                        .font(.system(size: 10, weight: .bold, design: .rounded))
                        .tracking(1.2)
                        .foregroundStyle(KitchenStyle.green)
                    Text("Scotiabank & TD → Groceries")
                        .font(.system(size: 24, weight: .medium, design: .serif))
                        .foregroundStyle(KitchenStyle.ink)
                    Text(bankStore.isSignedIn
                         ? "Synced with your Beyond ID & Beyond Pay Wallet."
                         : "Sync Scotiabank & TD below or sign in with Beyond ID to pull from Beyond Pay Wallet.")
                        .font(.system(size: 11))
                        .foregroundStyle(KitchenStyle.muted)
                }
                Spacer()
                VStack(alignment: .trailing, spacing: 6) {
                    Button {
                        Task { await bankStore.syncAllBanks(payCycle: payCycle) }
                    } label: {
                        Label(bankStore.isSyncing ? "Syncing…" : "Sync", systemImage: "arrow.clockwise")
                            .font(.system(size: 11, weight: .bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .foregroundStyle(KitchenStyle.green)
                            .background(KitchenStyle.sage, in: Capsule())
                    }
                    .buttonStyle(.plain)
                    .disabled(bankStore.isSyncing)

                    Button {
                        if bankStore.isSignedIn {
                            bankStore.signOut()
                        } else {
                            bankStore.signInWithBeyondID(currentPayCycle: payCycle)
                        }
                    } label: {
                        Text(bankStore.isSignedIn ? "Beyond ID ✓" : "Connect Beyond ID")
                            .font(.system(size: 10, weight: .bold))
                            .foregroundStyle(KitchenStyle.green)
                    }
                    .buttonStyle(.plain)
                }
            }

            ForEach([bankStore.scotiaAccount, bankStore.tdAccount], id: \.institution) { acct in
                let isTd = acct.institution == "td"
                let bgColors: [Color] = isTd
                    ? [Color(red: 0.01, green: 0.25, blue: 0.09), Color(red: 0.00, green: 0.54, blue: 0.08)]
                    : [Color(red: 0.49, green: 0.04, blue: 0.08), Color(red: 0.88, green: 0.07, blue: 0.12)]

                VStack(alignment: .leading, spacing: 8) {
                    HStack {
                        Text("\(acct.institutionName.uppercased()) · INST #\(acct.institutionNumber)")
                            .font(.system(size: 9, weight: .bold))
                            .foregroundStyle(.white.opacity(0.88))
                        Spacer()
                        Text(acct.connected ? "Synced · \(acct.maskedNumber)" : "Ready to sync")
                            .font(.system(size: 9, weight: .bold))
                            .padding(.horizontal, 8)
                            .padding(.vertical, 3)
                            .background(.black.opacity(0.24), in: Capsule())
                            .foregroundStyle(.white)
                    }

                    HStack(alignment: .lastTextBaseline) {
                        VStack(alignment: .leading, spacing: 2) {
                            Text(acct.accountName)
                                .font(.system(size: 11, weight: .semibold))
                                .foregroundStyle(.white.opacity(0.9))
                            Text(String(format: "$%.2f %@", acct.availableBalance, acct.currency))
                                .font(.system(size: 26, weight: .bold, design: .rounded))
                                .foregroundStyle(.white)
                        }
                        Spacer()
                        if editingInst != acct.institution {
                            Button(acct.connected ? "Update & Sync" : "Connect & Sync") {
                                editingInst = acct.institution
                                balanceField = acct.connected ? String(format: "%.2f", acct.availableBalance) : ""
                                lastFourField = ""
                            }
                            .font(.system(size: 11, weight: .bold))
                            .padding(.horizontal, 12)
                            .padding(.vertical, 7)
                            .foregroundStyle(Color.black)
                            .background(.white, in: Capsule())
                            .buttonStyle(.plain)
                        }
                    }

                    if editingInst == acct.institution {
                        HStack(spacing: 8) {
                            TextField("Balance (CAD)", text: $balanceField)
                                .keyboardType(.decimalPad)
                                .font(.system(size: 12, weight: .bold))
                                .padding(8)
                                .background(.white, in: RoundedRectangle(cornerRadius: 8))
                                .foregroundStyle(.black)

                            TextField("Last 4", text: $lastFourField)
                                .keyboardType(.numberPad)
                                .font(.system(size: 12, weight: .bold))
                                .frame(width: 68)
                                .padding(8)
                                .background(.white, in: RoundedRectangle(cornerRadius: 8))
                                .foregroundStyle(.black)

                            Button("Save") {
                                let val = Double(balanceField.replacingOccurrences(of: ",", with: "")) ?? 0
                                Task {
                                    await bankStore.connectOrUpdateBank(institution: acct.institution, balance: val, lastFour: lastFourField, payCycle: payCycle)
                                    editingInst = nil
                                }
                            }
                            .font(.system(size: 11, weight: .bold))
                            .padding(.horizontal, 12)
                            .padding(.vertical, 8)
                            .foregroundStyle(Color.black)
                            .background(.white, in: Capsule())
                            .buttonStyle(.plain)

                            Button("✕") { editingInst = nil }
                                .font(.system(size: 11, weight: .bold))
                                .foregroundStyle(.white)
                                .buttonStyle(.plain)
                        }
                    }
                }
                .padding(14)
                .background(
                    LinearGradient(colors: bgColors, startPoint: .topLeading, endPoint: .bottomTrailing),
                    in: RoundedRectangle(cornerRadius: 15, style: .continuous)
                )
            }

            VStack(alignment: .leading, spacing: 9) {
                HStack {
                    Menu {
                        Button(String(format: "Scotiabank + TD ($%.2f)", bankStore.combinedBalance)) {
                            Task { await bankStore.updateAllocationSettings(source: "combined", percent: bankStore.allocationPercent, payCycle: payCycle, currentPayBudget: payBudget, currentMealBudget: mealBudget) }
                        }
                        Button(String(format: "Scotiabank Only ($%.2f)", bankStore.scotiaAccount.availableBalance)) {
                            Task { await bankStore.updateAllocationSettings(source: "scotiabank", percent: bankStore.allocationPercent, payCycle: payCycle, currentPayBudget: payBudget, currentMealBudget: mealBudget) }
                        }
                        Button(String(format: "TD Canada Trust Only ($%.2f)", bankStore.tdAccount.availableBalance)) {
                            Task { await bankStore.updateAllocationSettings(source: "td", percent: bankStore.allocationPercent, payCycle: payCycle, currentPayBudget: payBudget, currentMealBudget: mealBudget) }
                        }
                        Button("Manual Budget Cap") {
                            Task { await bankStore.updateAllocationSettings(source: "fixed", percent: bankStore.allocationPercent, payCycle: payCycle, currentPayBudget: payBudget, currentMealBudget: mealBudget) }
                        }
                    } label: {
                        let srcLabel = bankStore.sourceMode == "scotiabank" ? "Scotiabank" : (bankStore.sourceMode == "td" ? "TD Bank" : (bankStore.sourceMode == "fixed" ? "Manual Cap" : "Scotia + TD"))
                        Label("Source: \(srcLabel)", systemImage: "building.columns.fill")
                            .font(.system(size: 11, weight: .bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .foregroundStyle(KitchenStyle.ink)
                            .background(KitchenStyle.sage, in: Capsule())
                    }

                    Spacer()

                    if bankStore.sourceMode != "fixed" {
                        HStack(spacing: 4) {
                            ForEach(shareOptions, id: \.self) { pct in
                                Button("\(Int(pct))%") {
                                    Task {
                                        await bankStore.updateAllocationSettings(source: bankStore.sourceMode, percent: pct, payCycle: payCycle, currentPayBudget: payBudget, currentMealBudget: mealBudget)
                                    }
                                }
                                .font(.system(size: 10, weight: .bold))
                                .padding(.horizontal, 8)
                                .padding(.vertical, 5)
                                .foregroundStyle(bankStore.allocationPercent == pct ? .white : KitchenStyle.green)
                                .background(bankStore.allocationPercent == pct ? KitchenStyle.green : KitchenStyle.sage, in: Capsule())
                                .buttonStyle(.plain)
                            }
                        }
                    }
                }

                Button {
                    autoBuildGroceryCartFromBankBudget()
                } label: {
                    Label("Make Budget Groceries ($\(Int(payCycle == "single" ? mealBudget : payBudget)) \(region.currency)) →", systemImage: "wand.and.stars")
                        .font(.system(size: 13, weight: .bold))
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 13)
                        .foregroundStyle(.white)
                        .background(KitchenStyle.green, in: Capsule())
                }
                .buttonStyle(.plain)
            }
        }
        .padding(18)
        .background(.white, in: RoundedRectangle(cornerRadius: 20))
        .overlay(RoundedRectangle(cornerRadius: 20).stroke(KitchenStyle.green.opacity(0.14)))
    }

    private func autoBuildGroceryCartFromBankBudget() {
        if let synced = bankStore.computedGroceryBudget(for: payCycle) {
            payBudget = synced.payBudget
            mealBudget = synced.mealBudget
        }
        if let cheapest = region.stores.min(by: { $0.factor < $1.factor }) {
            storeId = cheapest.id
        }
        let targetStore = region.stores.first(where: { $0.id == storeId }) ?? store
        let cap = max(8, (payCycle == "single" ? mealBudget : payBudget) - delivery.fee)

        let filtered = recipes.filter { r in
            guard !cravingQuery.isEmpty else { return true }
            let hay = ([r.name, r.description, r.category] + r.tags + r.ingredients.map(\.name)).joined(separator: " ")
            return hay.localizedCaseInsensitiveContains(cravingQuery)
        }
        let pool = (filtered.isEmpty ? recipes : filtered).sorted { a, b in
            let ca = budgetCatalog.cost(for: a, region: region, store: targetStore, delivery: delivery, servings: a.servings, thrifty: true, ownedIngredients: pantryOwned)
            let cb = budgetCatalog.cost(for: b, region: region, store: targetStore, delivery: delivery, servings: b.servings, thrifty: true, ownedIngredients: pantryOwned)
            return ca < cb
        }

        let slots = payCycle == "single"
            ? ["asap"]
            : (payCycle == "weekly" ? ["asap", "tomorrow", "weekend", "weekly"] : ["weekly", "biweekly", "weekend", "asap", "tomorrow"])

        var newMap: [String: String] = [:]
        var spend = 0.0
        var usedThrifty = thrifty
        var idx = 0

        for recipe in pool {
            if idx >= slots.count { break }
            let slotId = slots[idx]
            let slot = ScheduleSlotOption.all.first(where: { $0.id == slotId }) ?? ScheduleSlotOption.all[0]
            let occ = Double(slot.occurrences(for: payCycle))
            let stdCost = budgetCatalog.cost(for: recipe, region: region, store: targetStore, delivery: delivery, servings: recipe.servings, thrifty: false, ownedIngredients: pantryOwned) * occ
            let thriftyCost = budgetCatalog.cost(for: recipe, region: region, store: targetStore, delivery: delivery, servings: recipe.servings, thrifty: true, ownedIngredients: pantryOwned) * occ

            if spend + stdCost <= cap {
                newMap[recipe.id] = slotId
                spend += stdCost
                idx += 1
            } else if spend + thriftyCost <= cap {
                newMap[recipe.id] = slotId
                spend += thriftyCost
                usedThrifty = true
                idx += 1
            }
        }

        if newMap.isEmpty, let first = pool.first {
            newMap[first.id] = "asap"
            usedThrifty = true
        }

        thrifty = usedThrifty
        scheduledEntriesRaw = ScheduleStorage.encode(newMap)
        openCartTab()
    }
}

private struct ScheduleAndCartView: View {
    @EnvironmentObject private var bankStore: KitchenBankSyncStore
    let recipes: [Recipe]
    let budgetCatalog: BudgetCatalog
    let flashfoodDeals: [FlashfoodDeal]
    @Binding var savedIDs: String
    @Binding var scheduledEntriesRaw: String
    @Binding var pantryOwnedRaw: String
    @Binding var claimedFlashfoodRaw: String
    @Binding var payCycle: String
    @Binding var payBudget: Double
    @Binding var mealBudget: Double
    @Binding var thrifty: Bool
    @Binding var regionId: String
    @Binding var storeId: String
    @Binding var deliveryId: String

    private var scheduledMap: [String: String] { ScheduleStorage.parse(scheduledEntriesRaw) }
    private var pantryOwned: Set<String> { Set(pantryOwnedRaw.split(separator: "|").map(String.init)) }
    private var claimedFlashfoodIDs: Set<String> { Set(claimedFlashfoodRaw.split(separator: "|").map(String.init)) }
    private var claimedDeals: [FlashfoodDeal] { flashfoodDeals.filter { claimedFlashfoodIDs.contains($0.id) } }
    private var flashfoodCovered: Set<String> { FlashfoodDeal.coveredIngredients(from: flashfoodDeals, claimedIDs: claimedFlashfoodIDs) }

    private var activeRegion: BudgetCatalog.Region {
        budgetCatalog.regions.first { $0.id == regionId } ?? budgetCatalog.regions[0]
    }
    private var activeStore: BudgetCatalog.Store {
        activeRegion.stores.first { $0.id == storeId } ?? activeRegion.stores[0]
    }
    private var activeDelivery: DeliveryServiceOption {
        DeliveryServiceOption.all.first { $0.id == deliveryId } ?? DeliveryServiceOption.all[0]
    }

    private var scheduledRecipes: [(recipe: Recipe, slot: ScheduleSlotOption, occurrences: Int, totalCost: Double)] {
        scheduledMap.keys.sorted().compactMap { id in
            guard let recipe = recipes.first(where: { $0.id == id }) else { return nil }
            let slotId = scheduledMap[id] ?? "asap"
            let slot = ScheduleSlotOption.all.first { $0.id == slotId } ?? ScheduleSlotOption.all[0]
            let occ = slot.occurrences(for: payCycle)
            let single = budgetCatalog.cost(for: recipe, region: activeRegion, store: activeStore, delivery: activeDelivery, servings: recipe.servings, thrifty: thrifty, ownedIngredients: pantryOwned, flashfoodCovered: flashfoodCovered)
            return (recipe, slot, occ, single * Double(occ))
        }
    }

    private var ingredientsSubtotal: Double {
        scheduledRecipes.reduce(0.0) { $0 + $1.totalCost }
    }
    private var flashfoodSubtotal: Double {
        claimedDeals.reduce(0.0) { $0 + $1.scaledFlashfoodPrice(for: activeRegion) }
    }
    private var deliveryFee: Double {
        scheduledRecipes.isEmpty ? 0 : activeDelivery.fee
    }
    private var grandTotal: Double {
        ingredientsSubtotal + flashfoodSubtotal + deliveryFee
    }
    private var remainingBudget: Double {
        (payCycle == "single" ? mealBudget : payBudget) - grandTotal
    }

    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 18) {
                    VStack(alignment: .leading, spacing: 8) {
                        Text("\(payCycle.uppercased()) PAY SCHEDULE · \(activeStore.name.uppercased())")
                            .font(.system(size: 10, weight: .bold))
                            .foregroundStyle(KitchenStyle.green)
                        Text(remainingBudget >= 0
                             ? String(format: "$%.2f %@ left in budget", remainingBudget, activeRegion.currency)
                             : String(format: "Over budget by $%.2f %@", abs(remainingBudget), activeRegion.currency))
                            .font(.system(size: 28, weight: .medium, design: .serif))
                            .foregroundStyle(KitchenStyle.ink)
                        Text(String(format: "Total: ≈ $%.2f of $%.0f %@ (%@)", grandTotal, payCycle == "single" ? mealBudget : payBudget, activeRegion.currency, activeDelivery.name))
                            .font(.system(size: 12))
                            .foregroundStyle(KitchenStyle.muted)
                        if bankStore.hasConnectedBanks {
                            Text(String(format: "Scotiabank & TD left after cart: $%.2f %@", max(0, bankStore.activeSourceBalance - grandTotal), activeRegion.currency))
                                .font(.system(size: 11, weight: .bold))
                                .foregroundStyle(KitchenStyle.green)
                                .padding(.top, 2)
                        }
                    }
                    .padding(18)
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .background(.white, in: RoundedRectangle(cornerRadius: 18))

                    HStack {
                        Menu {
                            ForEach(activeRegion.stores) { s in
                                Button(s.name) { storeId = s.id }
                            }
                        } label: {
                            Label("Store: \(activeStore.name)", systemImage: "storefront")
                                .font(.system(size: 12, weight: .bold))
                                .padding(10)
                                .background(.white, in: Capsule())
                        }
                        Menu {
                            ForEach(DeliveryServiceOption.all) { svc in
                                Button("\(svc.name) (\(svc.badge))") { deliveryId = svc.id }
                            }
                        } label: {
                            Label(activeDelivery.shortName, systemImage: "shippingbox.fill")
                                .font(.system(size: 12, weight: .bold))
                                .padding(10)
                                .background(.white, in: Capsule())
                        }
                    }

                    if !claimedDeals.isEmpty {
                        Text("Flashfood Surplus Rescue")
                            .font(.system(size: 20, weight: .medium, design: .serif))
                        ForEach(claimedDeals) { deal in
                            HStack {
                                VStack(alignment: .leading, spacing: 3) {
                                    Text(deal.title)
                                        .font(.system(size: 16, weight: .medium, design: .serif))
                                    Text("\(deal.pickupWindow) · \(activeStore.name)")
                                        .font(.system(size: 11))
                                        .foregroundStyle(KitchenStyle.muted)
                                }
                                Spacer()
                                Text(String(format: "$%.2f", deal.scaledFlashfoodPrice(for: activeRegion)))
                                    .font(.system(size: 14, weight: .bold))
                                    .foregroundStyle(KitchenStyle.green)
                                Button {
                                    var next = claimedFlashfoodIDs
                                    next.remove(deal.id)
                                    claimedFlashfoodRaw = next.sorted().joined(separator: "|")
                                } label: {
                                    Image(systemName: "xmark.circle.fill")
                                        .foregroundStyle(KitchenStyle.muted)
                                }
                                .buttonStyle(.plain)
                            }
                            .padding(14)
                            .background(KitchenStyle.sage, in: RoundedRectangle(cornerRadius: 14))
                        }
                    }

                    if scheduledRecipes.isEmpty && claimedDeals.isEmpty {
                        ContentUnavailableView("No meals scheduled yet", systemImage: "calendar.badge.plus", description: Text("Schedule a recipe for ASAP, Tomorrow, Weekly, or Biweekly from the Discover tab."))
                    } else if !scheduledRecipes.isEmpty {
                        Text("Scheduled Meals")
                            .font(.system(size: 22, weight: .medium, design: .serif))
                        ForEach(scheduledRecipes, id: \.recipe.id) { item in
                            HStack {
                                VStack(alignment: .leading, spacing: 4) {
                                    Text(item.recipe.name)
                                        .font(.system(size: 17, weight: .medium, design: .serif))
                                    Text("\(item.slot.label) · \(item.occurrences)× in \(payCycle) cycle")
                                        .font(.system(size: 11))
                                        .foregroundStyle(KitchenStyle.muted)
                                }
                                Spacer()
                                Text(String(format: "≈ $%.2f", item.totalCost))
                                    .font(.system(size: 14, weight: .bold))
                                    .foregroundStyle(KitchenStyle.green)
                                Button {
                                    var map = scheduledMap
                                    map.removeValue(forKey: item.recipe.id)
                                    scheduledEntriesRaw = ScheduleStorage.encode(map)
                                } label: {
                                    Image(systemName: "xmark.circle.fill")
                                        .foregroundStyle(KitchenStyle.muted)
                                }
                                .buttonStyle(.plain)
                            }
                            .padding(14)
                            .background(.white, in: RoundedRectangle(cornerRadius: 14))
                        }

                        Text("In-App Shopping Cart (Tap item if in pantry)")
                            .font(.system(size: 20, weight: .medium, design: .serif))
                            .padding(.top, 6)

                        let allIngredients = Array(Set(scheduledRecipes.flatMap { $0.recipe.ingredients.map(\.name) })).sorted()
                        VStack(spacing: 0) {
                            ForEach(allIngredients, id: \.self) { ingName in
                                let isOwned = pantryOwned.contains(ingName)
                                let isFlashfood = !isOwned && flashfoodCovered.contains(ingName)
                                let display = thrifty ? (BudgetCatalog.thriftySwaps[ingName]?.swapName ?? ingName) : ingName
                                Button {
                                    var set = pantryOwned
                                    if !set.insert(ingName).inserted { set.remove(ingName) }
                                    pantryOwnedRaw = set.sorted().joined(separator: "|")
                                } label: {
                                    HStack {
                                        Image(systemName: isOwned ? "checkmark.circle.fill" : (isFlashfood ? "tag.fill" : "circle"))
                                            .foregroundStyle(KitchenStyle.green)
                                        Text(display)
                                            .strikethrough(isOwned || isFlashfood)
                                            .foregroundStyle((isOwned || isFlashfood) ? KitchenStyle.muted : KitchenStyle.ink)
                                        Spacer()
                                        Text(isOwned ? "In pantry ($0)" : (isFlashfood ? "Flashfood ($0 extra)" : "Need"))
                                            .font(.system(size: 11, weight: .bold))
                                            .foregroundStyle(KitchenStyle.green)
                                    }
                                    .font(.system(size: 13))
                                    .padding(.vertical, 10)
                                    .padding(.horizontal, 14)
                                }
                                .buttonStyle(.plain)
                                Divider()
                            }
                        }
                        .background(.white, in: RoundedRectangle(cornerRadius: 14))

                        Button {
                            let query = allIngredients.prefix(4).joined(separator: " ")
                            if let url = activeDelivery.orderURL(storeName: activeStore.name, storeURL: activeStore.url, query: query) {
                                UIApplication.shared.open(url)
                            }
                        } label: {
                            Label(String(format: "Order via %@ (≈ $%.2f %@)", activeDelivery.shortName, grandTotal, activeRegion.currency), systemImage: "bag.fill")
                                .font(.system(size: 14, weight: .bold))
                                .frame(maxWidth: .infinity)
                                .padding(.vertical, 15)
                                .foregroundStyle(.white)
                                .background(KitchenStyle.green, in: Capsule())
                        }
                        .buttonStyle(.plain)
                    }
                }
                .padding(18)
            }
            .background(KitchenStyle.paper.ignoresSafeArea())
            .navigationTitle("Schedule & Grocery Cart")
            .navigationBarTitleDisplayMode(.inline)
        }
    }
}

private struct FeaturedRecipeCard: View {
    let recipe: Recipe
    let open: () -> Void

    var body: some View {
        Button(action: open) {
            VStack(alignment: .leading, spacing: 0) {
                ZStack(alignment: .bottomLeading) {
                    RoundedRectangle(cornerRadius: 21, style: .continuous)
                        .fill(LinearGradient(colors: [KitchenStyle.green, Color(red: 0.51, green: 0.55, blue: 0.38)], startPoint: .topLeading, endPoint: .bottomTrailing))
                    Image(systemName: "leaf.circle.fill")
                        .font(.system(size: 120, weight: .ultraLight))
                        .foregroundStyle(.white.opacity(0.12))
                        .frame(maxWidth: .infinity, maxHeight: .infinity, alignment: .topTrailing)
                        .padding(18)
                    VStack(alignment: .leading, spacing: 12) {
                        Label("TODAY'S RECIPE", systemImage: "sparkle")
                            .font(.system(size: 10, weight: .bold, design: .rounded))
                            .tracking(1.3)
                            .foregroundStyle(KitchenStyle.gold)
                        Text(recipe.name)
                            .font(.system(size: 31, weight: .medium, design: .serif))
                            .tracking(-0.6)
                            .foregroundStyle(.white)
                        Text(recipe.description)
                            .font(.system(size: 12))
                            .lineSpacing(3)
                            .foregroundStyle(.white.opacity(0.8))
                            .lineLimit(3)
                        Label("\(recipe.timeMinutes) min  ·  \(recipe.difficulty)", systemImage: "clock")
                            .font(.system(size: 11, weight: .semibold))
                            .foregroundStyle(.white.opacity(0.9))
                    }
                    .padding(23)
                }
                .frame(minHeight: 260)
            }
            .clipShape(RoundedRectangle(cornerRadius: 21, style: .continuous))
            .shadow(color: KitchenStyle.green.opacity(0.16), radius: 18, y: 9)
        }
        .buttonStyle(.plain)
        .accessibilityHint("Opens ingredients and cooking steps")
    }
}

private struct DailyCarouselView: View {
    let recipe: Recipe
    let open: () -> Void

    private var photo: UIImage? {
        let file = URL(fileURLWithPath: recipe.image)
        let name = file.deletingPathExtension().lastPathComponent
        let extensionName = file.pathExtension
        guard let url = Bundle.main.url(forResource: name, withExtension: extensionName, subdirectory: "recipes")
            ?? Bundle.main.url(forResource: name, withExtension: extensionName) else { return nil }
        return UIImage(contentsOfFile: url.path)
    }

    private var slides: [(label: String, title: String, body: String)] {
        let ingredients = recipe.ingredients.map { item in
            [String(format: "%g", item.amount), item.unit, item.name].filter { !$0.isEmpty }.joined(separator: " ")
        }.joined(separator: "\n")
        return [
            ("TODAY'S RECIPE", recipe.name, recipe.description),
            ("WHAT YOU'LL NEED", "The ingredients", ingredients),
            ("LET'S MAKE IT · 1", "Get started", recipe.steps.first ?? ""),
            ("LET'S MAKE IT · 2", "Bring it together", recipe.steps.dropFirst().joined(separator: "\n\n")),
            ("MAKE IT YOUR OWN", "Ready to enjoy", "Save this recipe for later. Find the full method in Beyond Kitchen.")
        ]
    }

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("TODAY'S CAROUSEL")
                .font(.system(size: 10, weight: .bold, design: .rounded))
                .tracking(1.5)
                .foregroundStyle(KitchenStyle.green)
            Text("From ingredients to the finished plate")
                .font(.system(size: 23, weight: .medium, design: .serif))
                .foregroundStyle(KitchenStyle.ink)
            ScrollView(.horizontal, showsIndicators: false) {
                HStack(alignment: .top, spacing: 12) {
                    ForEach(Array(slides.enumerated()), id: \.offset) { entry in
                        let index = entry.offset
                        let slide = entry.element
                        Button(action: open) {
                            VStack(alignment: .leading, spacing: 11) {
                                if (index == 0 || index == 4), let photo {
                                    Image(uiImage: photo)
                                        .resizable()
                                        .scaledToFill()
                                        .frame(width: 238, height: 126)
                                        .clipped()
                                        .clipShape(RoundedRectangle(cornerRadius: 12))
                                }
                                Text(slide.label)
                                    .font(.system(size: 10, weight: .bold, design: .rounded))
                                    .tracking(1)
                                    .foregroundStyle(index == 0 || index == 4 ? KitchenStyle.gold : KitchenStyle.green)
                                Text(slide.title)
                                    .font(.system(size: 24, weight: .medium, design: .serif))
                                    .foregroundStyle(index == 0 || index == 4 ? .white : KitchenStyle.ink)
                                Text(slide.body)
                                    .font(.system(size: index == 1 ? 12 : 13))
                                    .lineSpacing(index == 1 ? 3 : 5)
                                    .foregroundStyle(index == 0 || index == 4 ? .white.opacity(0.9) : KitchenStyle.muted)
                                Spacer(minLength: 0)
                                Text("\(index + 1) / 5  ·  Tap for full recipe")
                                    .font(.system(size: 10, weight: .semibold))
                                    .foregroundStyle(index == 0 || index == 4 ? .white.opacity(0.8) : KitchenStyle.muted)
                            }
                            .padding(16)
                            .frame(width: 270, height: 405, alignment: .topLeading)
                            .background(index == 0 || index == 4 ? KitchenStyle.green : .white, in: RoundedRectangle(cornerRadius: 19))
                            .overlay(RoundedRectangle(cornerRadius: 19).stroke(KitchenStyle.ink.opacity(0.06)))
                        }
                        .buttonStyle(.plain)
                        .accessibilityLabel("Slide \(index + 1) of 5. \(slide.label). \(slide.title). \(slide.body)")
                    }
                }
                .padding(.trailing, 18)
            }
        }
    }
}

private struct RecipeRow: View {
    let recipe: Recipe
    let costLabel: String
    let isSaved: Bool
    let isScheduled: Bool
    let toggleSave: () -> Void
    let toggleSchedule: () -> Void
    let open: () -> Void

    var body: some View {
        HStack(spacing: 13) {
            Button(action: open) {
                ZStack {
                    RoundedRectangle(cornerRadius: 15, style: .continuous)
                        .fill(LinearGradient(colors: [KitchenStyle.green.opacity(0.18), KitchenStyle.gold.opacity(0.25)], startPoint: .topLeading, endPoint: .bottomTrailing))
                    Image(systemName: icon)
                        .font(.system(size: 23, weight: .medium))
                        .foregroundStyle(KitchenStyle.green)
                }
                .frame(width: 62, height: 67)
            }
            .buttonStyle(.plain)
            VStack(alignment: .leading, spacing: 4) {
                Text("\(recipe.category.uppercased()) · \(costLabel)")
                    .font(.system(size: 9, weight: .bold))
                    .tracking(0.8)
                    .foregroundStyle(KitchenStyle.green)
                Button(action: open) {
                    Text(recipe.name)
                        .font(.system(size: 18, weight: .medium, design: .serif))
                        .foregroundStyle(KitchenStyle.ink)
                        .lineLimit(1)
                }
                .buttonStyle(.plain)
                Text("\(recipe.timeMinutes) min  ·  \(recipe.tags.first ?? recipe.difficulty)")
                    .font(.system(size: 10, weight: .medium))
                    .foregroundStyle(KitchenStyle.muted)
            }
            Spacer(minLength: 2)
            Button(action: toggleSchedule) {
                Image(systemName: isScheduled ? "calendar.badge.checkmark" : "calendar.badge.plus")
                    .font(.system(size: 16, weight: .semibold))
                    .foregroundStyle(isScheduled ? KitchenStyle.green : KitchenStyle.muted)
                    .frame(width: 34, height: 42)
            }
            .buttonStyle(.plain)
            Button(action: toggleSave) {
                Image(systemName: isSaved ? "heart.fill" : "heart")
                    .font(.system(size: 17, weight: .medium))
                    .foregroundStyle(isSaved ? Color(red: 0.68, green: 0.3, blue: 0.26) : KitchenStyle.muted)
                    .frame(width: 36, height: 42)
                    .contentShape(Rectangle())
            }
            .buttonStyle(.plain)
            .accessibilityLabel(isSaved ? "Remove \(recipe.name) from saved recipes" : "Save \(recipe.name)")
        }
        .padding(11)
        .background(.white, in: RoundedRectangle(cornerRadius: 18, style: .continuous))
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(KitchenStyle.ink.opacity(0.06)))
    }

    private var icon: String {
        switch recipe.category {
        case "Breakfast": "sun.max"
        case "Dessert": "birthday.cake"
        case "Lunch": "leaf"
        default: "fork.knife"
        }
    }
}

private struct RecipeDetailView: View {
    let recipe: Recipe
    let budgetCatalog: BudgetCatalog
    let region: BudgetCatalog.Region
    let store: BudgetCatalog.Store
    let delivery: DeliveryServiceOption
    let thrifty: Bool
    @Binding var savedIDs: String
    @Binding var scheduledEntriesRaw: String
    let whenSlot: String
    @State private var servings: Int
    @State private var chosenSlot: String

    init(
        recipe: Recipe,
        budgetCatalog: BudgetCatalog,
        region: BudgetCatalog.Region,
        store: BudgetCatalog.Store,
        delivery: DeliveryServiceOption,
        thrifty: Bool,
        savedIDs: Binding<String>,
        scheduledEntriesRaw: Binding<String>,
        whenSlot: String
    ) {
        self.recipe = recipe
        self.budgetCatalog = budgetCatalog
        self.region = region
        self.store = store
        self.delivery = delivery
        self.thrifty = thrifty
        _savedIDs = savedIDs
        _scheduledEntriesRaw = scheduledEntriesRaw
        self.whenSlot = whenSlot
        _servings = State(initialValue: recipe.servings)
        _chosenSlot = State(initialValue: ScheduleStorage.parse(scheduledEntriesRaw.wrappedValue)[recipe.id] ?? whenSlot)
    }

    private var saved: Bool { Set(savedIDs.split(separator: ",").map(String.init)).contains(recipe.id) }
    private var isScheduled: Bool { ScheduleStorage.parse(scheduledEntriesRaw)[recipe.id] != nil }

    var body: some View {
        let estCost = budgetCatalog.cost(for: recipe, region: region, store: store, delivery: delivery, servings: servings, thrifty: thrifty)
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 24) {
                    VStack(alignment: .leading, spacing: 12) {
                        Text(recipe.category.uppercased())
                            .font(.system(size: 10, weight: .bold))
                            .tracking(1.5)
                            .foregroundStyle(KitchenStyle.green)
                        Text(recipe.name)
                            .font(.system(size: 37, weight: .medium, design: .serif))
                            .tracking(-1)
                            .foregroundStyle(KitchenStyle.ink)
                        Text(recipe.description)
                            .font(.system(size: 14))
                            .lineSpacing(5)
                            .foregroundStyle(KitchenStyle.muted)
                        HStack {
                            Label("\(recipe.timeMinutes) min  ·  \(recipe.difficulty)", systemImage: "clock")
                            Spacer()
                            Text(String(format: "≈ $%.2f %@ (%@)", estCost, region.currency, store.name))
                        }
                        .font(.system(size: 12, weight: .semibold))
                        .foregroundStyle(KitchenStyle.green)

                        HStack {
                            Picker("Plan for", selection: $chosenSlot) {
                                ForEach(ScheduleSlotOption.all) { slot in
                                    Text(slot.shortLabel).tag(slot.id)
                                }
                            }
                            .pickerStyle(.menu)
                            Spacer()
                            Button(isScheduled ? "Remove from Schedule" : "Schedule + Add to Cart") {
                                var map = ScheduleStorage.parse(scheduledEntriesRaw)
                                if map[recipe.id] != nil {
                                    map.removeValue(forKey: recipe.id)
                                } else {
                                    map[recipe.id] = chosenSlot
                                }
                                scheduledEntriesRaw = ScheduleStorage.encode(map)
                            }
                            .font(.system(size: 12, weight: .bold))
                            .padding(.horizontal, 12)
                            .padding(.vertical, 8)
                            .foregroundStyle(.white)
                            .background(KitchenStyle.green, in: Capsule())
                            .buttonStyle(.plain)
                        }
                    }
                    .padding(20)
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .background(KitchenStyle.paper, in: RoundedRectangle(cornerRadius: 20))

                    HStack {
                        Text("What you'll need").font(.system(size: 25, weight: .medium, design: .serif))
                        Spacer()
                        HStack(spacing: 11) {
                            Button { servings = max(1, servings - 1) } label: { Image(systemName: "minus.circle") }
                            Text("\(servings)").font(.system(size: 13, weight: .bold)).monospacedDigit()
                            Button { servings = min(12, servings + 1) } label: { Image(systemName: "plus.circle") }
                        }
                        .foregroundStyle(KitchenStyle.green)
                        .buttonStyle(.plain)
                    }
                    VStack(spacing: 0) {
                        ForEach(recipe.ingredients) { ingredient in
                            let swap = thrifty ? BudgetCatalog.thriftySwaps[ingredient.name]?.swapName : nil
                            HStack(alignment: .firstTextBaseline) {
                                Text(swap ?? ingredient.name).foregroundStyle(KitchenStyle.ink)
                                Spacer(minLength: 10)
                                Text(formattedAmount(ingredient))
                                    .fontWeight(.semibold)
                                    .foregroundStyle(KitchenStyle.green)
                            }
                            .font(.system(size: 12))
                            .padding(.vertical, 11)
                            if ingredient.id != recipe.ingredients.last?.id {
                                Divider().overlay(KitchenStyle.ink.opacity(0.07))
                            }
                        }
                    }

                    Text("Let's make it")
                        .font(.system(size: 25, weight: .medium, design: .serif))
                    VStack(alignment: .leading, spacing: 17) {
                        ForEach(Array(recipe.steps.enumerated()), id: \.offset) { item in
                            HStack(alignment: .top, spacing: 13) {
                                Text(String(format: "%02d", item.offset + 1))
                                    .font(.system(size: 11, weight: .bold, design: .rounded))
                                    .foregroundStyle(KitchenStyle.green)
                                    .padding(.top, 2)
                                Text(item.element)
                                    .font(.system(size: 13))
                                    .lineSpacing(4)
                                    .foregroundStyle(KitchenStyle.muted)
                            }
                        }
                    }
                    Button(action: toggleSaved) {
                        Label(saved ? "Saved to your recipe box" : "Save this recipe", systemImage: saved ? "heart.fill" : "heart")
                            .font(.system(size: 13, weight: .bold))
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 14)
                            .foregroundStyle(.white)
                            .background(KitchenStyle.green, in: Capsule())
                    }
                    .buttonStyle(.plain)
                }
                .padding(20)
                .padding(.bottom, 24)
            }
            .background(.white)
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    Button { toggleSaved() } label: {
                        Image(systemName: saved ? "heart.fill" : "heart")
                            .foregroundStyle(saved ? Color.red : KitchenStyle.green)
                    }
                    .accessibilityLabel(saved ? "Remove from saved recipes" : "Save recipe")
                }
            }
        }
        .tint(KitchenStyle.green)
    }

    private func toggleSaved() {
        var ids = Set(savedIDs.split(separator: ",").map(String.init))
        if !ids.insert(recipe.id).inserted { ids.remove(recipe.id) }
        savedIDs = ids.sorted().joined(separator: ",")
    }

    private func formattedAmount(_ ingredient: Recipe.Ingredient) -> String {
        let amount = ingredient.amount * Double(servings) / Double(recipe.servings)
        let quantity = amount.rounded() == amount ? String(Int(amount)) : String(format: "%.1f", amount)
        return [quantity, ingredient.unit].filter { !$0.isEmpty }.joined(separator: " ")
    }
}
