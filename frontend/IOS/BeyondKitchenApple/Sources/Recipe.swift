import Foundation

struct Recipe: Identifiable, Decodable, Hashable {
    struct Ingredient: Decodable, Hashable, Identifiable {
        let name: String
        let amount: Double
        let unit: String

        var id: String { "\(name)-\(unit)" }
    }

    let id: String
    let name: String
    let description: String
    let category: String
    let image: String
    let timeMinutes: Int
    let difficulty: String
    let servings: Int
    let tags: [String]
    let imageAlt: String
    let ingredients: [Ingredient]
    let steps: [String]

    static func load() -> [Recipe] {
        guard let url = Bundle.main.url(forResource: "recipes", withExtension: "json") else {
            NSLog("Beyond Kitchen recipe catalog is missing from the app bundle.")
            return []
        }
        do {
            let data = try Data(contentsOf: url)
            return try JSONDecoder().decode([Recipe].self, from: data)
        } catch {
            NSLog("Beyond Kitchen recipe catalog could not be decoded: %@", error.localizedDescription)
            return []
        }
    }
}

struct DeliveryServiceOption: Identifiable, Hashable {
    let id: String
    let name: String
    let shortName: String
    let itemMarkup: Double
    let fee: Double
    let badge: String

    func orderURL(storeName: String, storeURL: String?, query: String) -> URL? {
        let encodedQuery = query.addingPercentEncoding(withAllowedCharacters: .urlQueryAllowed) ?? "groceries"
        let encodedStore = "\(storeName) \(query)".addingPercentEncoding(withAllowedCharacters: .urlQueryAllowed) ?? "groceries"
        switch id {
        case "instacart":
            return URL(string: "https://www.instacart.com/store/s?k=\(encodedQuery)")
        case "ubereats":
            return URL(string: "https://www.ubereats.com/search?q=\(encodedStore)")
        case "doordash":
            return URL(string: "https://www.doordash.com/search/store/\(encodedStore)/")
        default:
            if let storeURL, let url = URL(string: storeURL) {
                return url
            }
            return URL(string: "https://www.google.com/search?q=\(encodedStore)")
        }
    }

    static let all: [DeliveryServiceOption] = [
        DeliveryServiceOption(id: "in-store", name: "In-Store Shopping", shortName: "In-store", itemMarkup: 1.0, fee: 0, badge: "$0 fee · shelf prices"),
        DeliveryServiceOption(id: "curbside", name: "Store Curbside Pickup", shortName: "Curbside", itemMarkup: 1.0, fee: 0, badge: "Free pickup · shelf prices"),
        DeliveryServiceOption(id: "store-delivery", name: "Store Direct Delivery", shortName: "Store Delivery", itemMarkup: 1.0, fee: 5.95, badge: "Shelf prices + $5.95 fee"),
        DeliveryServiceOption(id: "instacart", name: "Instacart Delivery", shortName: "Instacart", itemMarkup: 1.08, fee: 3.99, badge: "~8% markup + $3.99 fee"),
        DeliveryServiceOption(id: "ubereats", name: "Uber Eats Grocery", shortName: "Uber Eats", itemMarkup: 1.10, fee: 4.49, badge: "~10% markup + $4.49 fee"),
        DeliveryServiceOption(id: "doordash", name: "DoorDash Grocery", shortName: "DoorDash", itemMarkup: 1.09, fee: 3.99, badge: "~9% markup + $3.99 fee")
    ]
}

struct ScheduleSlotOption: Identifiable, Hashable {
    let id: String
    let label: String
    let shortLabel: String
    let weeklyOccurrences: Int
    let biweeklyOccurrences: Int

    func occurrences(for payCycle: String) -> Int {
        if payCycle == "single" { return 1 }
        return payCycle == "weekly" ? weeklyOccurrences : biweeklyOccurrences
    }

    static let all: [ScheduleSlotOption] = [
        ScheduleSlotOption(id: "asap", label: "ASAP (Today / Tonight)", shortLabel: "ASAP · Today", weeklyOccurrences: 1, biweeklyOccurrences: 1),
        ScheduleSlotOption(id: "tomorrow", label: "Tomorrow", shortLabel: "Tomorrow", weeklyOccurrences: 1, biweeklyOccurrences: 1),
        ScheduleSlotOption(id: "weekend", label: "This Weekend", shortLabel: "This Weekend", weeklyOccurrences: 1, biweeklyOccurrences: 1),
        ScheduleSlotOption(id: "weekly", label: "Recurring Weekly", shortLabel: "Every Week", weeklyOccurrences: 1, biweeklyOccurrences: 2),
        ScheduleSlotOption(id: "biweekly", label: "Recurring Biweekly (Payday)", shortLabel: "Every 2 Weeks", weeklyOccurrences: 1, biweeklyOccurrences: 1),
        ScheduleSlotOption(id: "twice-weekly", label: "Recurring 2× Weekly (Prep)", shortLabel: "2× Weekly", weeklyOccurrences: 2, biweeklyOccurrences: 4)
    ]
}

struct BudgetCatalog: Decodable {
    struct Store: Decodable, Identifiable, Hashable {
        let id: String
        let name: String
        let factor: Double
        let url: String?
    }

    struct Region: Decodable, Identifiable, Hashable {
        let id: String
        let name: String
        let country: String
        let currency: String
        let priceScale: Double
        let factor: Double
        let stores: [Store]
    }

    let regions: [Region]
    let ingredientUnitCosts: [String: Double]

    static let thriftySwaps: [String: (swapName: String, factor: Double)] = [
        "Salmon fillets": ("Frozen wild pink salmon fillets", 0.62),
        "Beef chuck or stew meat, cubed": ("Value braising beef", 0.68),
        "Pork shoulder, cut into chunks": ("Picnic pork shoulder (cubed at home)", 0.70),
        "Boneless chicken thighs": ("Family-pack bone-in chicken thighs", 0.70),
        "Chicken thighs": ("Value-pack dark meat chicken", 0.72),
        "Dried djon djon mushrooms": ("Half djon djon + dark mushroom broth", 0.55),
        "Cherry tomatoes": ("Diced Roma tomatoes", 0.55),
        "Fresh dill, chopped": ("Pantry dried dill", 0.25),
        "Fresh parsley": ("Pantry dried parsley", 0.25),
        "Fresh chives": ("Green onion tops", 0.40),
        "Olive oil": ("Pantry cooking oil", 0.35),
        "Plain Greek yogurt": ("Store-brand plain yogurt", 0.70),
        "Vanilla yogurt, to serve": ("Optional topping / splash of milk", 0.30),
        "Ripe peaches, sliced": ("Frozen peach slices or bagged apples", 0.65),
        "Cottage cheese": ("Store-brand cottage cheese", 0.65),
        "Baby spinach": ("Frozen chopped spinach", 0.55),
        "Haitian epis seasoning": ("Homemade bulk epis blend", 0.50),
        "Pikliz": ("Homemade cabbage & carrot pikliz", 0.45),
        "Pikliz, to serve": ("Homemade cabbage & carrot pikliz", 0.45),
        "Ripe avocado": ("Bagged small avocado", 0.65)
    ]

    static let fallbackUnitCosts: [String: Double] = [
        "All-purpose flour": 0.6, "Baby spinach": 1.05, "Beef chuck or stew meat, cubed": 8.2,
        "Boneless chicken thighs": 3.1, "Broccoli florets": 1.05, "Brown sugar": 0.75,
        "Butter beans, drained": 2.2, "Cherry tomatoes": 2.5, "Chicken thighs": 2.45,
        "Chili flakes": 0.05, "Cold butter, cubed": 0.18, "Cooked brown rice": 0.55,
        "Cooked chickpeas, drained": 1.7, "Cooked jasmine rice": 0.48, "Cottage cheese": 2.8,
        "Couscous": 1.8, "Crushed tomatoes": 2.1, "Crusty bread": 0.55, "Cucumber": 1.7,
        "Dried djon djon mushrooms": 18.0, "English cucumber": 1.8, "Fresh chives": 0.3,
        "Fresh dill, chopped": 0.25, "Fresh ginger, grated": 0.35, "Fresh parsley": 1.5,
        "Fresh thyme": 0.3, "Garlic cloves, crushed": 0.17, "Garlic cloves, minced": 0.17,
        "Green plantains": 1.4, "Ground cinnamon": 0.12, "Ground coriander": 0.15,
        "Ground cumin": 0.15, "Haitian epis seasoning": 5.5, "Honey": 0.42, "Lemon": 0.85,
        "Lemon juice": 0.15, "Lemon, juiced": 0.85, "Lima beans, cooked": 1.9,
        "Long-grain rice, rinsed": 0.7, "Neutral oil": 0.2, "Neutral oil for frying": 0.85,
        "Olive oil": 0.38, "Pikliz": 2.5, "Pikliz, to serve": 2.5, "Plain Greek yogurt": 2.8,
        "Plain yogurt": 2.2, "Pork shoulder, cut into chunks": 5.6, "Pumpkin seeds": 0.28,
        "Rice vinegar": 0.08, "Ripe avocado": 2.05, "Ripe peaches, sliced": 1.55,
        "Rolled oats": 0.9, "Salmon fillets": 7.0, "Sesame seeds": 0.1, "Smoked paprika": 0.17,
        "Sour orange juice or orange-lime juice": 2.2, "Sour orange or orange-lime juice": 2.2,
        "Sourdough bread": 0.85, "Soy sauce or tamari": 0.2, "Vanilla yogurt, to serve": 2.8,
        "Vegetable broth": 0.7
    ]

    static func load() -> BudgetCatalog {
        if let url = Bundle.main.url(forResource: "budget-estimates", withExtension: "json"),
           let data = try? Data(contentsOf: url),
           let decoded = try? JSONDecoder().decode(BudgetCatalog.self, from: data) {
            return decoded
        }
        return BudgetCatalog(
            regions: [
                Region(id: "ca-bc", name: "British Columbia (BC)", country: "Canada", currency: "CAD", priceScale: 1.0, factor: 1.06, stores: [
                    Store(id: "no-frills", name: "No Frills", factor: 0.94, url: "https://www.nofrills.ca/"),
                    Store(id: "walmart-ca", name: "Walmart", factor: 0.98, url: "https://www.walmart.ca/en/grocery"),
                    Store(id: "save-on-foods", name: "Save-On-Foods", factor: 1.08, url: "https://www.saveonfoods.com/")
                ]),
                Region(id: "us-ny", name: "New York (NY)", country: "United States", currency: "USD", priceScale: 0.76, factor: 1.08, stores: [
                    Store(id: "value-market-us", name: "Local value grocer", factor: 0.94, url: nil),
                    Store(id: "walmart-us", name: "Walmart", factor: 0.98, url: "https://www.walmart.com/cp/food/976759")
                ])
            ],
            ingredientUnitCosts: fallbackUnitCosts
        )
    }

    func cost(for recipe: Recipe, region: Region, store: Store, delivery: DeliveryServiceOption, servings: Int, thrifty: Bool, ownedIngredients: Set<String> = [], flashfoodCovered: Set<String> = []) -> Double {
        let ratio = Double(servings) / Double(max(1, recipe.servings))
        let scale = ratio * region.priceScale * region.factor * store.factor * delivery.itemMarkup
        return recipe.ingredients.reduce(0.0) { sum, item in
            if ownedIngredients.contains(item.name) || flashfoodCovered.contains(item.name) { return sum }
            let unitCost = ingredientUnitCosts[item.name] ?? BudgetCatalog.fallbackUnitCosts[item.name] ?? 1.0
            let swapFactor = thrifty ? (BudgetCatalog.thriftySwaps[item.name]?.factor ?? 1.0) : 1.0
            return sum + (item.amount * unitCost * scale * swapFactor)
        }
    }
}

struct FlashfoodDeal: Identifiable, Decodable, Hashable {
    let id: String
    let title: String
    let category: String
    let originalPrice: Double
    let flashfoodPrice: Double
    let discountPercent: Int
    let quantityLeft: Int
    let bestBefore: String
    let pickupWindow: String
    let storeHint: String
    let description: String
    let matchedIngredients: [String]
    let matchedRecipeIds: [String]

    func scaledOriginalPrice(for region: BudgetCatalog.Region) -> Double {
        (originalPrice * region.priceScale * 100).rounded() / 100
    }

    func scaledFlashfoodPrice(for region: BudgetCatalog.Region) -> Double {
        (flashfoodPrice * region.priceScale * 100).rounded() / 100
    }

    func savingsAmount(for region: BudgetCatalog.Region) -> Double {
        max(0, scaledOriginalPrice(for: region) - scaledFlashfoodPrice(for: region))
    }

    static func coveredIngredients(from deals: [FlashfoodDeal], claimedIDs: Set<String>) -> Set<String> {
        var result = Set<String>()
        for deal in deals where claimedIDs.contains(deal.id) {
            for ing in deal.matchedIngredients {
                result.insert(ing)
            }
        }
        return result
    }

    static func load() -> [FlashfoodDeal] {
        guard let url = Bundle.main.url(forResource: "flashfood-deals", withExtension: "json"),
              let data = try? Data(contentsOf: url),
              let decoded = try? JSONDecoder().decode([FlashfoodDeal].self, from: data) else {
            return []
        }
        return decoded
    }
}
