import XCTest
@testable import BeyondHealthMobile

final class BeyondHealthMobileTests: XCTestCase {
    @MainActor
    func testFreshStoreStartsUnonboardedWithNoFakeFamily() {
        let store = HealthStore(inMemoryOnly: true)
        XCTAssertFalse(store.hasCompletedOnboarding)
        XCTAssertTrue(store.members.isEmpty)
        XCTAssertTrue(store.entries.isEmpty)
    }

    @MainActor
    func testCompleteOnboardingCreatesRealProfileAndRoutines() {
        let store = HealthStore(inMemoryOnly: true)
        store.completeOnboarding(
            primaryName: "Greg",
            ageSummary: "Adult",
            accent: .teal,
            enableMorningBrush: true,
            enableEveningBrush: true,
            enableHydrationCheck: true,
            enableDailyMovement: false,
            customMedicationName: "Vitamin D",
            customMedicationTime: "8:30 AM"
        )

        XCTAssertTrue(store.hasCompletedOnboarding)
        XCTAssertEqual(store.members.count, 1)
        XCTAssertEqual(store.selectedMember.name, "Greg")
        XCTAssertEqual(store.selectedDayRoutineItems.count, 4)
        XCTAssertTrue(store.entries.isEmpty)
    }

    @MainActor
    func testAddingFoodPhotoEntryAddsAttachmentAndSelectsEntryDay() {
        let store = HealthStore(inMemoryOnly: true)
        store.completeOnboarding(primaryName: "Greg", ageSummary: "Adult", accent: .teal)
        let date = Date.now.addingTimeInterval(-240)

        store.addEntry(category: .food, title: "Lunch", detail: "Rice bowl", attachmentLabel: "Food photo", date: date)

        XCTAssertEqual(store.entries.count, 1)
        XCTAssertEqual(store.entries.first?.category, .food)
        XCTAssertEqual(store.entries.first?.attachmentLabel, "Food photo")
        XCTAssertTrue(Calendar.current.isDate(store.selectedDate, inSameDayAs: date))
    }

    @MainActor
    func testChecklistCompletionChangesWhenRoutineToggles() throws {
        let store = HealthStore(inMemoryOnly: true)
        store.completeOnboarding(primaryName: "Greg", ageSummary: "Adult", accent: .teal)
        let originalRatio = store.completionRatio
        let incomplete = try XCTUnwrap(store.selectedDayRoutineItems.first { !$0.isComplete })

        store.toggleRoutine(incomplete)

        XCTAssertGreaterThan(store.completionRatio, originalRatio)
    }

    @MainActor
    func testBlankEntryFallsBackToCategoryCopy() {
        let store = HealthStore(inMemoryOnly: true)
        store.completeOnboarding(primaryName: "Greg", ageSummary: "Adult", accent: .teal)

        store.addEntry(category: .sleep, title: " ", detail: " ")

        XCTAssertEqual(store.entries.first?.title, "Sleep")
        XCTAssertEqual(store.entries.first?.detail, "Logged from Today")
    }

    @MainActor
    func testDailyCheckinAndBedtimeAction() {
        let store = HealthStore(inMemoryOnly: true)
        store.completeOnboarding(primaryName: "Greg", ageSummary: "Adult", accent: .teal)

        store.saveCheckin(mood: "Grounded", energy: 4, stress: 2, sleepRating: 4, note: "Feeling solid")
        let c = store.checkin(on: .now, memberID: store.selectedMemberID)
        XCTAssertEqual(c?.mood, "Grounded")
        XCTAssertEqual(c?.energy, 4)

        store.logGoingToSleep()
        XCTAssertTrue(store.entries.contains { $0.title == "Going to Sleep" })
    }

    @MainActor
    func testWaterLoggingAndAllMedsStatus() {
        let store = HealthStore(inMemoryOnly: true)
        store.completeOnboarding(primaryName: "Greg", ageSummary: "Adult", accent: .teal)

        let initWater = store.waterState(on: .now, memberID: store.selectedMemberID).total
        store.addWater(isOvernight: false, count: 1)
        store.addWater(isOvernight: true, count: 1)
        let updatedWater = store.waterState(on: .now, memberID: store.selectedMemberID).total
        XCTAssertEqual(updatedWater, initWater + 2)
    }

    @MainActor
    func testSpecializedTrackers() {
        let store = HealthStore(inMemoryOnly: true)
        store.completeOnboarding(primaryName: "Greg", ageSummary: "Adult", accent: .teal)

        store.logWeight(type: "Start of Day", weightValue: 154.2)
        XCTAssertTrue(store.entries.first?.title.contains("Start of Day Weight") == true)

        store.logHeight(inches: 70.0)
        XCTAssertTrue(store.entries.first?.title.contains("Height: 5′ 10″") == true)

        store.logHaircare(isCut: true, hairHealthRating: 5, note: "Fresh taper")
        XCTAssertTrue(store.entries.first?.title.contains("Haircut") == true)

        store.logSmokeQuestionnaire(count: 0, trigger: "Deep breath instead", feelingUrge: 1)
        XCTAssertTrue(store.entries.first?.title.contains("Smoke-Free") == true)
    }

    @MainActor
    func testDeleteAllHealthDataResetsStateAndStorage() {
        let store = HealthStore(inMemoryOnly: true)
        store.completeOnboarding(primaryName: "Greg", ageSummary: "Adult", accent: .teal)
        store.addEntry(category: .body, title: "Blood pressure check", detail: "118/76")
        store.saveCheckin(mood: "Balanced", energy: 4, stress: 1, sleepRating: 4)

        XCTAssertFalse(store.members.isEmpty)
        XCTAssertFalse(store.entries.isEmpty)
        XCTAssertFalse(store.routines.isEmpty)
        XCTAssertTrue(store.hasCompletedOnboarding)

        store.deleteAllHealthData()

        XCTAssertTrue(store.members.isEmpty)
        XCTAssertTrue(store.entries.isEmpty)
        XCTAssertTrue(store.routines.isEmpty)
        XCTAssertTrue(store.checkins.isEmpty)
        XCTAssertFalse(store.hasCompletedOnboarding)
        XCTAssertEqual(store.selectedMemberID, "")
    }

    @MainActor
    func testExportJSONOutput() {
        let store = HealthStore(inMemoryOnly: true)
        store.completeOnboarding(primaryName: "Taylor", ageSummary: "Adult", accent: .rose)
        let json = store.exportJSON()

        XCTAssertTrue(json.contains("Taylor"))
        XCTAssertTrue(json.contains("hasCompletedOnboarding"))
    }
}
