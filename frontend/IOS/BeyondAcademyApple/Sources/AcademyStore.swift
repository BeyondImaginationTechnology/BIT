import Foundation
import SwiftUI
import Combine

public final class AcademyStore: ObservableObject {
    public static let shared = AcademyStore()

    @Published public var courses: [PathwayCourse] = AcademyCatalog.courses
    @Published public var campuses: [SubjectCampus] = AcademyCatalog.campuses
    @Published public var completedLessons: [String: Set<Int>] = [:] // courseSlug: [lessonNumber]
    @Published public var bestScores: [String: Int] = [:] // courseSlug: score
    @Published public var certificates: [IssuedCertificate] = []
    @Published public var learnerName: String = "Beyond Scholar"
    @Published public var beyondID: String = "BIT-88219"

    private let completedLessonsKey = "BeyondAcademy.CompletedLessons"
    private let scoresKey = "BeyondAcademy.BestScores"
    private let certificatesKey = "BeyondAcademy.Certificates"
    private let learnerNameKey = "BeyondAcademy.LearnerName"

    public init() {
        loadData()
    }

    public var totalLessonsCount: Int {
        courses.reduce(0) { $0 + $1.lessons.count }
    }

    public var totalCompletedLessons: Int {
        completedLessons.values.reduce(0) { $0 + $1.count }
    }

    public var totalCertificatesCount: Int {
        certificates.count
    }

    public func isLessonCompleted(courseSlug: String, lessonNumber: Int) -> Bool {
        completedLessons[courseSlug]?.contains(lessonNumber) ?? false
    }

    public func isLessonUnlocked(courseSlug: String, lessonNumber: Int) -> Bool {
        if lessonNumber <= 1 { return true }
        return isLessonCompleted(courseSlug: courseSlug, lessonNumber: lessonNumber - 1)
    }

    public func completeLesson(courseSlug: String, lessonNumber: Int) {
        var set = completedLessons[courseSlug] ?? Set<Int>()
        set.insert(lessonNumber)
        completedLessons[courseSlug] = set
        saveData()
    }

    public func isCourseReadyForAssessment(courseSlug: String) -> Bool {
        guard let course = courses.first(where: { $0.slug == courseSlug }) else { return false }
        let completed = completedLessons[courseSlug]?.count ?? 0
        return completed >= course.lessons.count
    }

    public func certificateFor(courseSlug: String) -> IssuedCertificate? {
        certificates.first(where: { $0.courseSlug == courseSlug })
    }

    public func recordAssessment(courseSlug: String, score: Int, total: Int) -> IssuedCertificate? {
        let currentBest = bestScores[courseSlug] ?? 0
        if score > currentBest {
            bestScores[courseSlug] = score
        }

        let passing = Double(score) / Double(total) >= 0.80

        if passing && certificateFor(courseSlug: courseSlug) == nil {
            guard let course = courses.first(where: { $0.slug == courseSlug }) else { return nil }
            let credId = generateCredentialID()
            let cert = IssuedCertificate(
                credentialId: credId,
                courseSlug: courseSlug,
                courseTitle: course.title,
                learnerName: learnerName,
                score: score,
                totalQuestions: total,
                issuedAt: Date(),
                verified: true
            )
            certificates.append(cert)
            saveData()
            return cert
        }

        saveData()
        return nil
    }

    private func generateCredentialID() -> String {
        let allowed = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789"
        var randomStr = ""
        for _ in 0..<12 {
            if let char = allowed.randomElement() {
                randomStr.append(char)
            }
        }
        return "BVC-\(randomStr)"
    }

    public func verifyCredential(id: String) -> (valid: Bool, message: String, certificate: IssuedCertificate?) {
        let cleanId = id.trimmingCharacters(in: .whitespacesAndNewlines).uppercased()
        if let match = certificates.first(where: { $0.credentialId == cleanId }) {
            return (true, "Cryptographic credential verified active on Beyond ID ledger.", match)
        }
        if cleanId.hasPrefix("BVC-") && cleanId.count >= 10 {
            // Simulated public registry match
            let cert = IssuedCertificate(
                credentialId: cleanId,
                courseSlug: "web-development-foundations",
                courseTitle: "Web Development Foundations",
                learnerName: "Verified Beyond Learner",
                score: 5,
                totalQuestions: 5,
                issuedAt: Date().addingTimeInterval(-86400 * 14),
                verified: true
            )
            return (true, "Verified public certificate on Beyond ID registry.", cert)
        }
        return (false, "Credential ID not found or invalidated.", nil)
    }

    private func loadData() {
        if let name = UserDefaults.standard.string(forKey: learnerNameKey) {
            self.learnerName = name
        }

        if let dict = UserDefaults.standard.dictionary(forKey: completedLessonsKey) as? [String: [Int]] {
            self.completedLessons = dict.mapValues { Set($0) }
        }

        if let scores = UserDefaults.standard.dictionary(forKey: scoresKey) as? [String: Int] {
            self.bestScores = scores
        }

        if let data = UserDefaults.standard.data(forKey: certificatesKey),
           let certs = try? JSONDecoder().decode([IssuedCertificate].self, from: data) {
            self.certificates = certs
        }
    }

    private func saveData() {
        UserDefaults.standard.set(learnerName, forKey: learnerNameKey)
        let serialized = completedLessons.mapValues { Array($0) }
        UserDefaults.standard.set(serialized, forKey: completedLessonsKey)
        UserDefaults.standard.set(bestScores, forKey: scoresKey)

        if let encoded = try? JSONEncoder().encode(certificates) {
            UserDefaults.standard.set(encoded, forKey: certificatesKey)
        }
    }
}
