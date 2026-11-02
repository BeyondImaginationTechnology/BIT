import XCTest
import CoreLocation
import Foundation
import UIKit
@testable import BeyondTattoo

final class BeyondTattooTests: XCTestCase {
    func testBundledDailyStencilUsesActualAssets() {
        let daily = TattooLibraryManifest.bundled().dailyAsset.dailyDrop
        XCTAssertEqual(daily.title, "Abyssal Leviathan & Astrolabe")
        XCTAssertEqual(daily.rewardBits, 25)
        XCTAssertTrue(daily.previewURL.absoluteString.contains("abyssal-leviathan-astrolabe"))
        XCTAssertNotNil(daily.stencilURL)
    }

    func testVersion12LibraryOnlyExposesAssetBackedDrops() {
        let manifest = TattooLibraryManifest.bundled()
        let collections = manifest.tattooCollections
        XCTAssertTrue(manifest.version.hasPrefix("1.2"))
        XCTAssertEqual(manifest.seasonTotal, 55)
        XCTAssertEqual(manifest.assetCount, 120)
        XCTAssertEqual(collections.reduce(0) { $0 + $1.stencils.count }, 120)
        XCTAssertTrue(collections.allSatisfy { !$0.stencils.isEmpty })
        XCTAssertEqual(collections.map(\.dropCount), collections.map { $0.stencils.count })
    }

    func testStencilLibraryIncludesAuthenticSeasonMasters() {
        let stencilNames = TattooLibraryManifest.bundled().assets.map(\.title)
        XCTAssertTrue(stencilNames.contains("Pharaoh Portrait"))
        XCTAssertTrue(stencilNames.contains("Sacred Scarab"))
        XCTAssertTrue(stencilNames.contains("Sekhmet"))
        XCTAssertTrue(stencilNames.contains("Winged Isis"))
        XCTAssertTrue(stencilNames.contains("Great Pyramid Gateway"))
        XCTAssertTrue(stencilNames.contains("Osiris"))
        XCTAssertTrue(stencilNames.contains("Bastet"))
        XCTAssertTrue(stencilNames.contains("Hieroglyphic Guardian"))
    }

    func testStudioDirectoryHasNearestTenCapacity() {
        XCTAssertEqual(StudioLead.seed.count, 19)
        XCTAssertEqual(StudioLead.seed.filter { $0.city == "Ottawa" }.count, 9)
        XCTAssertTrue(StudioLead.seed.contains { $0.city == "Vancouver" })
        XCTAssertTrue(StudioLead.seed.contains { $0.city == "Montréal" })
        XCTAssertTrue(StudioLead.seed.contains { $0.city == "Halifax" })
        XCTAssertTrue(StudioLead.seed.contains { $0.name == "StonerInkk" && $0.isVerified })
    }

    func testSharedStudioDirectoryResponseDecodes() throws {
        let payload = #"{"version":"1.2","studios":[{"slug":"test-ottawa","name":"Test Ottawa","city":"Ottawa","province":"Ontario","address":"1 Test Street, Ottawa, Ontario","services":["Realism","Fine line"],"walk_ins":true,"is_verified":true,"latitude":45.42,"longitude":-75.69,"profile_url":"https://beyondimagination.co.technology/beyond-tattoo/studio-profile.php?slug=test-ottawa"}]}"#.data(using: .utf8)!
        let response = try JSONDecoder().decode(StudioDirectoryResponse.self, from: payload)
        let studio = try XCTUnwrap(response.studios.first?.studioLead)
        XCTAssertEqual(response.version, "1.2")
        XCTAssertEqual(studio.city, "Ottawa")
        XCTAssertTrue(studio.acceptsWalkIns)
        let distance = try XCTUnwrap(studio.distanceKilometres(from: CLLocation(latitude: 45.42, longitude: -75.69)))
        XCTAssertEqual(distance, 0, accuracy: 0.001)
    }

    @MainActor
    func testSavingDailyStencilCanBeToggled() {
        let store = TattooStore()
        XCTAssertTrue(store.savedStencilIDs.contains(store.dailyDrop.id))
        store.toggleSaved(store.dailyDrop)
        XCTAssertFalse(store.savedStencilIDs.contains(store.dailyDrop.id))
    }

    @MainActor
    func testNearestStudiosLimitsToTen() {
        let store = TattooStore()
        store.userLocation = CLLocation(latitude: 45.4294, longitude: -75.6904)
        XCTAssertEqual(store.nearestStudios.count, 10)
        XCTAssertEqual(store.nearestStudios.first?.name, "StonerInkk")
    }

    @MainActor
    func testARPlacementStateTransformsAndBlendModes() {
        let state = ARTattooPlacementState()
        XCTAssertEqual(state.scale, 1.0)
        XCTAssertEqual(state.offset, .zero)
        XCTAssertEqual(state.blendMode, .violetStencil)
        XCTAssertFalse(state.isMirrored)

        // Test mirroring
        state.toggleMirror()
        XCTAssertTrue(state.isMirrored)

        // Test cycling blend mode
        state.cycleBlendMode()
        XCTAssertEqual(state.blendMode, .freshInk)

        // Test cycling body guides
        XCTAssertEqual(state.bodyGuide, .none)
        state.cycleBodyGuide()
        XCTAssertEqual(state.bodyGuide, .forearm)

        // Test custom stencil import
        let renderer = UIGraphicsImageRenderer(size: CGSize(width: 40, height: 40))
        let testImage = renderer.image { ctx in
            UIColor.white.setFill()
            ctx.fill(CGRect(x: 0, y: 0, width: 40, height: 40))
            UIColor.black.setFill()
            ctx.fill(CGRect(x: 10, y: 10, width: 20, height: 20))
        }
        state.addCustomImported(image: testImage, name: "Flash Dragon")
        XCTAssertEqual(state.customImportedStencils.count, 1)
        XCTAssertEqual(state.selectedStencil?.title, "Flash Dragon")
        XCTAssertNotNil(state.processedStencilImage)

        // Test transform reset
        state.offset = CGSize(width: 40, height: -30)
        state.scale = 2.5
        state.resetTransform()
        XCTAssertEqual(state.offset, .zero)
        XCTAssertEqual(state.scale, 1.0)
    }

    @MainActor
    func testTattooStoreExposesARStencilsWithAutumnInk() {
        let store = TattooStore()
        let arStencils = store.allARStencils
        XCTAssertFalse(arStencils.isEmpty)
        XCTAssertTrue(arStencils.contains { $0.title == "Nio Guardians" })
        XCTAssertTrue(arStencils.contains { $0.title == "Pumpkin Harvest" })
        XCTAssertTrue(arStencils.contains { $0.title == "Midnight Harvest Flash" })
    }

    @MainActor
    func testHealingTrackerStoreAndPhases() throws {
        let suiteName = "technology.co.beyondimagination.beyondtattoo.tests.\(UUID().uuidString)"
        let defaults = try XCTUnwrap(UserDefaults(suiteName: suiteName))
        defer { defaults.removePersistentDomain(forName: suiteName) }

        let healingStore = HealingTrackerStore(userDefaults: defaults)
        // Fresh store starts cleanly with no fake seed data
        XCTAssertTrue(healingStore.tattoos.isEmpty)
        XCTAssertEqual(healingStore.totalEarnedBits, 0)

        // Test Healing Phase progression
        XCTAssertEqual(HealingPhase.forDay(0), .plasma)
        XCTAssertEqual(HealingPhase.forDay(2), .plasma)
        XCTAssertEqual(HealingPhase.forDay(5), .tight)
        XCTAssertEqual(HealingPhase.forDay(10), .peeling)
        XCTAssertEqual(HealingPhase.forDay(20), .settling)
        XCTAssertEqual(HealingPhase.forDay(35), .healed)

        // Test Wrap Types
        XCTAssertTrue(TattooWrapType.secondSkin.removalInstructions.contains("3 to 5 days"))
        XCTAssertTrue(TattooWrapType.traditionalWrap.removalInstructions.contains("2 to 4 hours"))

        // Test Symptom Warnings
        XCTAssertFalse(HealingSymptom.normal.isWarning)
        XCTAssertFalse(HealingSymptom.flaking.isWarning)
        XCTAssertTrue(HealingSymptom.warningSpreadingRedness.isWarning)
        XCTAssertTrue(HealingSymptom.warningPusDischarge.isWarning)

        // Test adding a new tracked tattoo
        healingStore.addTattoo(
            name: "Test Neo-Traditional Wolf",
            artistName: "Marcus Fox",
            studioName: "Test Ink",
            placement: "Outer Thigh",
            inkedDate: Date(),
            wrapType: .secondSkin,
            notes: "Test notes"
        )
        XCTAssertEqual(healingStore.activeTattoo?.name, "Test Neo-Traditional Wolf")
        XCTAssertEqual(healingStore.activeTattoo?.currentDay, 0)
        XCTAssertEqual(healingStore.activeTattoo?.currentPhase, .plasma)

        // Test daily task checklist & real Bit earning
        healingStore.toggleDailyTask("wash_morning")
        XCTAssertTrue(healingStore.todayCompletedTasks.contains("wash_morning"))
        XCTAssertEqual(healingStore.totalEarnedBits, 5)

        let tattooStore = TattooStore()
        XCTAssertEqual(tattooStore.combinedRewardBits(with: healingStore), 30)
    }
}
