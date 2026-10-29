import XCTest
@testable import BeyondMusic

final class BeyondMusicTests: XCTestCase {
    @MainActor
    func testLibraryStartsWithoutFakeTracks() {
        let store = MusicStore()

        XCTAssertEqual(store.tracks.count, 0)
        XCTAssertEqual(store.downloadedTracks.count, 0)
        XCTAssertNil(store.currentTrack)
    }

    @MainActor
    func testLocalPlaylistsReflectActualLibrary() {
        let store = MusicStore()

        XCTAssertEqual(store.playlists.map(\.title), ["Downloaded", "Imported Files", "Favorites", "Recently Added"])
        XCTAssertTrue(store.playlists.allSatisfy { $0.tracks.isEmpty })
    }

    func testCompactCountText() {
        XCTAssertEqual(128.compactCountText, "128")
        XCTAssertEqual(3600.compactCountText, "3.6k")
    }

    @MainActor
    func testRepeatModeCyclesCorrectly() {
        let store = MusicStore()
        XCTAssertEqual(store.repeatMode, .all)

        store.toggleRepeatMode()
        XCTAssertEqual(store.repeatMode, .one)

        store.toggleRepeatMode()
        XCTAssertEqual(store.repeatMode, .off)

        store.toggleRepeatMode()
        XCTAssertEqual(store.repeatMode, .all)
    }

    func testRepeatModeSystemImages() {
        XCTAssertEqual(RepeatMode.all.systemImage, "repeat")
        XCTAssertEqual(RepeatMode.one.systemImage, "repeat.1")
        XCTAssertEqual(RepeatMode.off.systemImage, "repeat")
    }
}
