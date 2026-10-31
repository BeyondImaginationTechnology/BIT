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

    func testPlaybackTimeTextFormatting() {
        XCTAssertEqual((0.0).playbackTimeText, "0:00")
        XCTAssertEqual((45.0).playbackTimeText, "0:45")
        XCTAssertEqual((75.0).playbackTimeText, "1:15")
        XCTAssertEqual((360.0).playbackTimeText, "6:00")
        XCTAssertEqual((-5.0).playbackTimeText, "0:00")
    }

    @MainActor
    func testQueueOperations() {
        let store = MusicStore()
        XCTAssertEqual(store.playQueue.count, 0)
        store.clearQueue()
        XCTAssertEqual(store.playQueue.count, 0)
        XCTAssertEqual(store.exportAllDownloadedTracks().count, 0)
    }
}
