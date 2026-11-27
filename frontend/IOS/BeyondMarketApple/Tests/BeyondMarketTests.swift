import XCTest
@testable import BeyondMarket

final class BeyondMarketTests: XCTestCase {

    @MainActor
    func testPricingCalculation() {
        let store = MarketStore()
        XCTAssertEqual(store.quantity, 1)
        XCTAssertEqual(store.totalCashPrice, 88.0)
        XCTAssertEqual(store.totalBitsPrice, 4500)

        store.incrementQuantity()
        XCTAssertEqual(store.quantity, 2)
        XCTAssertEqual(store.totalCashPrice, 176.0)
        XCTAssertEqual(store.totalBitsPrice, 9000)

        store.decrementQuantity()
        XCTAssertEqual(store.quantity, 1)
    }

    func testColorwaysCountAndDisplayNames() {
        let colorways = HoodieColorway.allCases
        XCTAssertEqual(colorways.count, 3)
        XCTAssertEqual(HoodieColorway.obsidian.displayName, "Obsidian Black")
        XCTAssertEqual(HoodieColorway.violet.displayName, "Cosmic Violet")
        XCTAssertEqual(HoodieColorway.bone.displayName, "Starlight Bone")
    }

    func testSizeGuideConversions() {
        for size in HoodieSize.allCases {
            XCTAssertGreaterThan(size.chestInches, 20.0)
            XCTAssertGreaterThan(size.lengthInches, 25.0)
            XCTAssertGreaterThan(size.sleeveInches, 30.0)

            // Check metric conversion: 1 in = 2.54 cm
            XCTAssertEqual(size.chestCm(), size.chestInches * 2.54, accuracy: 0.001)
            XCTAssertEqual(size.lengthCm(), size.lengthInches * 2.54, accuracy: 0.001)
            XCTAssertEqual(size.sleeveCm(), size.sleeveInches * 2.54, accuracy: 0.001)
        }
    }

    @MainActor
    func testCheckoutURLGeneration() {
        let store = MarketStore()
        store.selectedColorway = .violet
        store.selectedSize = .l
        store.quantity = 2

        let url = store.generateCheckoutURL(method: "stripe")
        let urlString = url.absoluteString

        XCTAssertTrue(urlString.contains("id=1"))
        XCTAssertTrue(urlString.contains("method=stripe"))
        XCTAssertTrue(urlString.contains("size=L"))
        XCTAssertTrue(urlString.contains("qty=2"))
    }

    @MainActor
    func testRedemptionWithBits() {
        let store = MarketStore()
        store.userBitsBalance = 10000
        store.quantity = 1

        let success = store.redeemWithBits()
        XCTAssertTrue(success)
        XCTAssertEqual(store.userBitsBalance, 5500)
        XCTAssertFalse(store.orders.isEmpty)
        XCTAssertEqual(store.orders.first?.paymentMethod, "bit$ Wallet")

        // Insufficient test
        store.userBitsBalance = 100
        let failure = store.redeemWithBits()
        XCTAssertFalse(failure)
    }
}
