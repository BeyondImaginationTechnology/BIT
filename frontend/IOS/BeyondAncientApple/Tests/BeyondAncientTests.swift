import XCTest
@testable import BeyondAncient

final class BeyondAncientTests: XCTestCase {
    func testModulesCatalogHasFiveModules() {
        XCTAssertEqual(AcademyModule.catalog.count, 5)
    }

    func testFallbackFactDecodesProperly() {
        let fallback = HistoryStore.fallbackFact
        XCTAssertEqual(fallback.number, 12)
        XCTAssertEqual(fallback.title, "Knights Templar")
        XCTAssertNotNil(fallback.sourceURL)
    }

    func testSourceURLsUseHTTPS() {
        XCTAssertTrue(HistoryStore.fallbackFact.sourceURL?.scheme == "https")
    }
}
