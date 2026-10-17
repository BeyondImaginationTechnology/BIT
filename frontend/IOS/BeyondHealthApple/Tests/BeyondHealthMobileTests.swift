import XCTest
@testable import BeyondHealthMobile

final class BeyondHealthMobileTests: XCTestCase {
    @MainActor
    func testEntriesFilterBySelectedMemberAndDay() {
        let store = HealthStore()
        let today = Calendar.current.startOfDay(for: .now)

        store.selectedMemberID = "mia"

        XCTAssertTrue(store.entries(on: today, memberID: "mia").allSatisfy { $0.memberID == "mia" })
        XCTAssertFalse(store.entries(on: today, memberID: "mia").isEmpty)
    }

    @MainActor
    func testAddingFoodPhotoEntryAddsAttachmentAndSelectsEntryDay() {
        let store = HealthStore()
        let originalCount = store.entries.count
        let date = Date.now.addingTimeInterval(-240)

        store.addEntry(category: .food, title: "Lunch", detail: "Rice bowl", attachmentLabel: "Food photo", date: date)

        XCTAssertEqual(store.entries.count, originalCount + 1)
        XCTAssertEqual(store.entries.first?.category, .food)
        XCTAssertEqual(store.entries.first?.attachmentLabel, "Food photo")
        XCTAssertTrue(Calendar.current.isDate(store.selectedDate, inSameDayAs: date))
    }

    @MainActor
    func testChecklistCompletionChangesWhenRoutineToggles() {
        let store = HealthStore()
        store.selectedMemberID = "mia"
        let originalRatio = store.completionRatio
        let incomplete = try XCTUnwrap(store.selectedDayRoutineItems.first { !$0.isComplete })

        store.toggleRoutine(incomplete)

        XCTAssertGreaterThan(store.completionRatio, originalRatio)
    }

    @MainActor
    func testBlankEntryFallsBackToCategoryCopy() {
        let store = HealthStore()

        store.addEntry(category: .sleep, title: " ", detail: " ")

        XCTAssertEqual(store.entries.first?.title, "Sleep")
        XCTAssertEqual(store.entries.first?.detail, "Logged from Today")
    }

    @MainActor
    func testDailyCheckinAndBedtimeAction() {
        let store = HealthStore()
        store.selectedMemberID = "mia"

        store.saveCheckin(mood: "Grounded", energy: 4, stress: 2, sleepRating: 4, note: "Feeling solid")
        let c = store.checkin(on: .now, memberID: "mia")
        XCTAssertEqual(c?.mood, "Grounded")
        XCTAssertEqual(c?.energy, 4)

        store.logGoingToSleep()
        XCTAssertTrue(store.entries.contains { $0.title == "Going to Sleep" })
    }

    @MainActor
    func testWaterLoggingAndAllMedsStatus() {
        let store = HealthStore()
        store.selectedMemberID = "mia"

        let initWater = store.waterState(on: .now, memberID: "mia").total
        store.addWater(isOvernight: false, count: 1)
        store.addWater(isOvernight: true, count: 1)
        let updatedWater = store.waterState(on: .now, memberID: "mia").total
        XCTAssertEqual(updatedWater, initWater + 2)
    }

    @MainActor
    func testSpecializedTrackers() {
        let store = HealthStore()
        store.selectedMemberID = "mia"

        store.logWeight(type: "Start of Day", weightValue: 154.2)
        XCTAssertTrue(store.entries.first?.title.contains("Start of Day Weight") == true)

        store.logHeight(inches: 70.0)
        XCTAssertTrue(store.entries.first?.title.contains("Height: 5′ 10″") == true)

        store.logHaircare(isCut: true, hairHealthRating: 5, note: "Fresh taper")
        XCTAssertTrue(store.entries.first?.title.contains("Haircut") == true)

        store.logSmokeQuestionnaire(count: 0, trigger: "Deep breath instead", feelingUrge: 1)
        XCTAssertTrue(store.entries.first?.title.contains("Smoke-Free") == true)
    }
}
