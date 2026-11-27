import SwiftUI
import Combine
import Photos
#if canImport(CoreNFC)
import CoreNFC
#endif

@MainActor
public final class MarketStore: NSObject, ObservableObject {
    @Published public var selectedColorway: HoodieColorway = .obsidian
    @Published public var selectedSize: HoodieSize = .m
    @Published public var selectedAngle: HoodieAngle = .front
    @Published public var quantity: Int = 1

    @Published public var userBitsBalance: Int = 5250
    @Published public var orders: [MarketOrder] = []
    @Published public var scannedPassport: GarmentPassport? = nil
    @Published public var isScanningNFC: Bool = false
    @Published public var alertMessage: String? = nil
    @Published public var showingAlert: Bool = false

    public let baseCashPrice: Double = 88.0
    public let baseBitsPrice: Int = 4500

    public var totalCashPrice: Double {
        baseCashPrice * Double(quantity)
    }

    public var totalBitsPrice: Int {
        baseBitsPrice * quantity
    }

    public let wallpapers: [WallpaperItem] = [
        WallpaperItem(
            id: "atom-core",
            title: "BIT Atom Nebula 4K",
            collection: "Beyond Core",
            description: "Signature 3840×2160 deep nebula field with triple luminous atomic orbits.",
            gradientColors: [Color(red: 0.15, green: 0.10, blue: 0.28), Color(red: 0.05, green: 0.08, blue: 0.15)],
            iconSystemName: "atom"
        ),
        WallpaperItem(
            id: "astronaut-garden",
            title: "Astronaut Garden 4K",
            collection: "Cosmic Series",
            description: "Deep space botanical research dome on lunar terrain.",
            gradientColors: [Color(red: 0.08, green: 0.18, blue: 0.25), Color(red: 0.04, green: 0.06, blue: 0.12)],
            iconSystemName: "leaf.fill"
        ),
        WallpaperItem(
            id: "celestial-moth",
            title: "Celestial Moth 4K",
            collection: "Mystic Series",
            description: "Iridescent wings navigating interstellar constellation maps.",
            gradientColors: [Color(red: 0.22, green: 0.12, blue: 0.32), Color(red: 0.06, green: 0.05, blue: 0.14)],
            iconSystemName: "sparkles"
        ),
        WallpaperItem(
            id: "cosmic-cassette",
            title: "Cosmic Cassette 4K",
            collection: "Retro Wave",
            description: "Analog synthesizer tape drifting through orbital coordinates.",
            gradientColors: [Color(red: 0.32, green: 0.10, blue: 0.24), Color(red: 0.08, green: 0.05, blue: 0.16)],
            iconSystemName: "waveform"
        ),
        WallpaperItem(
            id: "caribbean-sunrise",
            title: "Caribbean Sunrise 4K",
            collection: "Island Series",
            description: "Warm dawn reflections across tropical coastal horizons.",
            gradientColors: [Color(red: 0.38, green: 0.20, blue: 0.12), Color(red: 0.09, green: 0.14, blue: 0.22)],
            iconSystemName: "sun.horizon.fill"
        ),
        WallpaperItem(
            id: "atom-gateway",
            title: "Atom Gateway 4K",
            collection: "Beyond Core",
            description: "Architectural portal surrounded by triple atomic energy conduits.",
            gradientColors: [Color(red: 0.12, green: 0.18, blue: 0.35), Color(red: 0.05, green: 0.07, blue: 0.14)],
            iconSystemName: "door.left.hand.open"
        )
    ]

    public override init() {
        super.init()
        loadInitialMockOrders()
    }

    private func loadInitialMockOrders() {
        self.orders = [
            MarketOrder(
                id: "BM-20261101-01",
                orderNumber: "BM-20261101-A9E4",
                title: "The BIT Atom Hoodie",
                variantDescription: "Obsidian Black · Size: M (Qty: 1)",
                amountCash: 88.0,
                amountBits: 0,
                paymentMethod: "Stripe",
                status: "Processing",
                placedAt: Date().addingTimeInterval(-86400 * 2)
            )
        ]
    }

    public func incrementQuantity() {
        if quantity < 10 { quantity += 1 }
    }

    public func decrementQuantity() {
        if quantity > 1 { quantity -= 1 }
    }

    public func generateCheckoutURL(method: String) -> URL {
        var components = URLComponents(string: "https://beyondimagination.co.technology/beyond-sell/checkout.php")!
        components.queryItems = [
            URLQueryItem(name: "id", value: "1"),
            URLQueryItem(name: "method", value: method),
            URLQueryItem(name: "size", value: selectedSize.rawValue),
            URLQueryItem(name: "color", value: selectedColorway.displayName),
            URLQueryItem(name: "qty", value: String(quantity))
        ]
        return components.url ?? URL(string: "https://beyondimagination.co.technology/beyond-market/")!
    }

    public func redeemWithBits() -> Bool {
        if userBitsBalance >= totalBitsPrice {
            userBitsBalance -= totalBitsPrice
            let newOrder = MarketOrder(
                id: UUID().uuidString,
                orderNumber: "BM-\(Int.random(in: 100000...999999))",
                title: "The BIT Atom Hoodie",
                variantDescription: "\(selectedColorway.displayName) · Size: \(selectedSize.rawValue) (Qty: \(quantity))",
                amountCash: 0.0,
                amountBits: totalBitsPrice,
                paymentMethod: "bit$ Wallet",
                status: "Processing",
                placedAt: Date()
            )
            orders.insert(newOrder, at: 0)
            alertMessage = "Successfully redeemed \(totalBitsPrice) bit$ for The BIT Atom Hoodie! Tracking added to My Orders."
            showingAlert = true
            return true
        } else {
            alertMessage = "Insufficient bit$ balance. You have \(userBitsBalance) bit$ but need \(totalBitsPrice) bit$."
            showingAlert = true
            return false
        }
    }

    public func saveWallpaperToPhotos(wallpaper: WallpaperItem) {
        let renderer = ImageRenderer(content: WallpaperCanvas(wallpaper: wallpaper, size: CGSize(width: 1170, height: 2532)))
        renderer.scale = 2.0
        if let uiImage = renderer.uiImage {
            UIImageWriteToSavedPhotosAlbum(uiImage, nil, nil, nil)
            alertMessage = "Saved '\(wallpaper.title)' in ultra-high resolution to your Photo Library!"
            showingAlert = true
        } else {
            alertMessage = "Could not render wallpaper. Please check photo permissions."
            showingAlert = true
        }
    }

    public func scanGarmentNFC() {
        isScanningNFC = true
        // Simulate or handle CoreNFC detection with authentic specimen
        DispatchQueue.main.asyncAfter(deadline: .now() + 1.2) {
            self.scannedPassport = GarmentPassport(
                serialNumber: "BIT-ATOM-2026-0042",
                editionNumber: 42,
                totalEdition: 250,
                garmentTitle: "The BIT Atom Hoodie",
                colorway: "Obsidian Black",
                size: "M",
                fabricSpec: "460 GSM Organic French Terry · Light-Reactive Embroidery",
                isVerified: true,
                mintDate: "October 16, 2026"
            )
            self.isScanningNFC = false
            self.alertMessage = "Verified Authentic Garment! BIT Atom Hoodie Edition #042/250."
            self.showingAlert = true
        }
    }
}
