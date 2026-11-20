import XCTest
@testable import BeyondAcademy

final class BeyondAcademyTests: XCTestCase {
    var store: AcademyStore!

    override func setUp() {
        super.setUp()
        store = AcademyStore()
        store.completedLessons.removeAll()
        store.certificates.removeAll()
        store.bestScores.removeAll()
    }

    func testCourseCatalogLoaded() {
        XCTAssertEqual(store.courses.count, 3)
        XCTAssertEqual(store.campuses.count, 6)

        let math = store.courses.first { $0.slug == "essential-math" }
        XCTAssertNotNil(math)
        XCTAssertEqual(math?.lessons.count, 5)
        XCTAssertEqual(math?.questions.count, 5)
    }

    func testSequentialLessonUnlocks() {
        let slug = "web-development-foundations"
        XCTAssertTrue(store.isLessonUnlocked(courseSlug: slug, lessonNumber: 1))
        XCTAssertFalse(store.isLessonUnlocked(courseSlug: slug, lessonNumber: 2))

        store.completeLesson(courseSlug: slug, lessonNumber: 1)
        XCTAssertTrue(store.isLessonCompleted(courseSlug: slug, lessonNumber: 1))
        XCTAssertTrue(store.isLessonUnlocked(courseSlug: slug, lessonNumber: 2))
    }

    func testAssessmentPassingIssuesCertificate() {
        let slug = "personal-finance-foundations"
        for i in 1...5 {
            store.completeLesson(courseSlug: slug, lessonNumber: i)
        }
        XCTAssertTrue(store.isCourseReadyForAssessment(courseSlug: slug))

        // Failing score (3/5 = 60% < 80%)
        let failCert = store.recordAssessment(courseSlug: slug, score: 3, total: 5)
        XCTAssertNil(failCert)
        XCTAssertNil(store.certificateFor(courseSlug: slug))

        // Passing score (4/5 = 80%)
        let passCert = store.recordAssessment(courseSlug: slug, score: 4, total: 5)
        XCTAssertNotNil(passCert)
        XCTAssertTrue(passCert!.credentialId.hasPrefix("BVC-"))
        XCTAssertEqual(passCert!.score, 4)
    }

    func testCredentialVerification() {
        let slug = "essential-math"
        for i in 1...5 {
            store.completeLesson(courseSlug: slug, lessonNumber: i)
        }
        let cert = store.recordAssessment(courseSlug: slug, score: 5, total: 5)!

        let result = store.verifyCredential(id: cert.credentialId)
        XCTAssertTrue(result.valid)
        XCTAssertEqual(result.certificate?.credentialId, cert.credentialId)

        let invalid = store.verifyCredential(id: "INVALID-999")
        XCTAssertFalse(invalid.valid)
    }
}
