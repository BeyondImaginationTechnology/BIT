import XCTest
@testable import BeyondGames

final class BeyondGamesTests: XCTestCase {
    private var suiteDefaults: UserDefaults!
    private var store: GamesStore!

    override func setUp() {
        super.setUp()
        suiteDefaults = UserDefaults(suiteName: "BeyondGamesTestsSuite")
        suiteDefaults.removePersistentDomain(forName: "BeyondGamesTestsSuite")
        store = GamesStore(defaults: suiteDefaults)
        store.resetProgressForTesting()
    }

    override func tearDown() {
        suiteDefaults.removePersistentDomain(forName: "BeyondGamesTestsSuite")
        store = nil
        suiteDefaults = nil
        super.tearDown()
    }

    func testPlayableFiveAndCatalogLoaded() {
        XCTAssertEqual(store.playablePilotGames.count, 5)
        let playableSlugs = Set(store.playablePilotGames.map(\.slug))
        XCTAssertEqual(
            playableSlugs,
            ["bit-runner", "beyond-hoop", "zaks-kitchen-rush", "tattoo-master", "french-quest"]
        )
        XCTAssertGreaterThanOrEqual(store.threeDGames.count, 6)
        XCTAssertGreaterThanOrEqual(store.multiplayerGames.count, 8)
    }

    func testScoreRecordingAndAchievementUnlock() {
        let result = store.recordGameSession(slug: "bit-runner", score: 180)
        XCTAssertTrue(result.isNewBest)
        XCTAssertEqual(store.highScore(for: "bit-runner"), 180)
        XCTAssertTrue(store.unlockedAchievements.contains("runner-firewall-sprinter"))
        XCTAssertGreaterThan(result.bitsEarned, 0)
    }

    func testDailyHundredBitCapStrictlyEnforced() {
        for _ in 0..<10 {
            store.recordGameSession(slug: "beyond-hoop", score: 400)
        }
        XCTAssertEqual(store.todayDemoBits, BeyondGamesCatalog.dailyBitCap)
        XCTAssertEqual(store.remainingDailyBits, 0)

        let extra = store.recordGameSession(slug: "zaks-kitchen-rush", score: 500)
        XCTAssertEqual(extra.bitsEarned, 0)
        XCTAssertEqual(store.todayDemoBits, 100)
    }

    func testWatchlistPersistenceAndFiltering() {
        XCTAssertFalse(store.isFollowing("beyond-space-frontier"))
        store.toggleFollow("beyond-space-frontier")
        XCTAssertTrue(store.isFollowing("beyond-space-frontier"))

        let spaceMatches = store.filteredGames(filter: "3d", search: "Frontier")
        XCTAssertEqual(spaceMatches.count, 1)
        XCTAssertEqual(spaceMatches.first?.slug, "beyond-space-frontier")
    }
}
