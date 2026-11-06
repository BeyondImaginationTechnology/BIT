import XCTest
@testable import BeyondSpace

final class BeyondSpaceTests: XCTestCase {
    func testEverySignHasAReading() {
        XCTAssertEqual(SampleContent.readings.count, ZodiacSign.allCases.count)
    }

    func testFactSourcesUseHTTPS() {
        XCTAssertTrue(SampleContent.facts.allSatisfy { $0.sourceURL.scheme == "https" })
    }

    func testSeasonOneHasSevenEpisodes() {
        XCTAssertEqual(SampleContent.tvEpisodes.count, 7)
    }

    func testTotalSlidesAcrossEpisodesIs38() {
        let total = SampleContent.tvEpisodes.reduce(0) { $0 + $1.slides.count }
        XCTAssertEqual(total, 38)
    }

    func testEpisodeSourcesUseHTTPS() {
        for episode in SampleContent.tvEpisodes {
            XCTAssertTrue(episode.sources.allSatisfy { $0.url.scheme == "https" })
            XCTAssertTrue(episode.slides.allSatisfy { $0.imageURL.scheme == "https" })
        }
    }
}
