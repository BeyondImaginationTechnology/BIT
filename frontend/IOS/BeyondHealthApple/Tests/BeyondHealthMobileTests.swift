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
    func testCompleteOnboardingCreatesRealProfileAndDailyPrompts() {
        let store = HealthStore(inMemoryOnly: true)
        store.completeOnboarding(
            primaryName: "Greg",
            ageSummary: "Adult",
            accent: .teal
        )

        XCTAssertTrue(store.hasCompletedOnboarding)
        XCTAssertEqual(store.members.count, 1)
        XCTAssertEqual(store.selectedMember.name, "Greg")
        XCTAssertEqual(store.dailyPrompts.count, 32)
        XCTAssertTrue(store.entries.isEmpty)
    }

    @MainActor
    func testPromptCompletionAndSnooze() {
        let store = HealthStore(inMemoryOnly: true)
        store.completeOnboarding(primaryName: "Greg", ageSummary: "Adult", accent: .teal)

        guard let firstTask = store.dailyPrompts.first else {
            XCTFail("Expected 32 daily prompt tasks")
            return
        }

        store.completePrompt(id: firstTask.id, value: 8.0, text: "Hydration completed")
        XCTAssertEqual(store.dailyPrompts.first?.state, .completed)

        if store.dailyPrompts.count > 1 {
            let secondID = store.dailyPrompts[1].id
            store.snoozePrompt(id: secondID)
            XCTAssertEqual(store.dailyPrompts.first(where: { $0.id == secondID })?.state, .snoozed)
        }
    }

    @MainActor
    func testAddingHealthLogEntry() {
        let store = HealthStore(inMemoryOnly: true)
        store.completeOnboarding(primaryName: "Greg", ageSummary: "Adult", accent: .teal)
        let date = Date.now.addingTimeInterval(-240)

        store.addEntry(
            category: .food,
            title: "Dinner at 5",
            detail: "Roasted chicken with greens",
            attachmentLabel: "Meal Photo",
            date: date
        )

        XCTAssertEqual(store.entries.count, 1)
        XCTAssertEqual(store.entries.first?.category, .food)
        XCTAssertEqual(store.entries.first?.attachmentLabel, "Meal Photo")
    }

    @MainActor
    func testVisionPrescriptionAndClinicalReadiness() {
        let store = HealthStore(inMemoryOnly: true)
        store.completeOnboarding(primaryName: "Greg", ageSummary: "Adult", accent: .teal)

        let initialScore = store.clinicalReadinessScore

        let prescription = VisionPrescription(
            id: UUID(),
            clinic: "Specsavers Nanaimo",
            odSphere: -1.25,
            odCylinder: -0.50,
            odAxis: 90,
            osSphere: -1.00,
            osCylinder: -0.25,
            osAxis: 85,
            pupillaryDistance: 63.0,
            glassesType: "Blue Light Screen Glasses",
            notes: "Coding clarity in Nanaimo"
        )
        store.saveVisionPrescription(prescription)

        XCTAssertEqual(store.visionPrescriptions.count, 1)
        XCTAssertGreaterThan(store.clinicalReadinessScore, initialScore)
    }

    @MainActor
    func testPractitionerQuestionNotebook() {
        let store = HealthStore(inMemoryOnly: true)
        store.completeOnboarding(primaryName: "Greg", ageSummary: "Adult", accent: .teal)

        store.addPractitionerQuestion(
            text: "Request routine blood panel & Nanaimo UPCC primary care referral",
            type: .familyDoctor
        )

        XCTAssertEqual(store.practitionerQuestions.count, 1)
        let q = store.practitionerQuestions[0]
        XCTAssertFalse(q.isDiscussed)

        store.togglePractitionerQuestion(q.id)
        XCTAssertTrue(store.practitionerQuestions[0].isDiscussed)
    }

    @MainActor
    func testClinicalAppointmentTracking() {
        let store = HealthStore(inMemoryOnly: true)
        store.completeOnboarding(primaryName: "Greg", ageSummary: "Adult", accent: .teal)

        let appointment = ClinicalAppointment(
            id: UUID(),
            practitionerType: .dentist,
            providerName: "Nanaimo Dental Centre",
            clinicLocation: "Terminal Ave, Nanaimo",
            dateTime: Date.now.addingTimeInterval(86400 * 7),
            notes: "Biannual cleaning and dental check"
        )
        store.saveClinicalAppointment(appointment)

        XCTAssertEqual(store.clinicalAppointments.count, 1)
        XCTAssertFalse(store.clinicalAppointments[0].isCompleted)

        store.toggleAppointment(appointment.id)
        XCTAssertTrue(store.clinicalAppointments[0].isCompleted)
    }

    @MainActor
    func testDeleteAllHealthDataResetsStateAndStorage() {
        let store = HealthStore(inMemoryOnly: true)
        store.completeOnboarding(primaryName: "Greg", ageSummary: "Adult", accent: .teal)
        store.addEntry(category: .body, title: "Blood pressure check", detail: "118/76")

        XCTAssertFalse(store.members.isEmpty)
        XCTAssertFalse(store.entries.isEmpty)
        XCTAssertTrue(store.hasCompletedOnboarding)

        store.deleteAllHealthData()

        XCTAssertTrue(store.members.isEmpty)
        XCTAssertTrue(store.entries.isEmpty)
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
