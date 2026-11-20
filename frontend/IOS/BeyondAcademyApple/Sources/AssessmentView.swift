import SwiftUI

public struct AssessmentView: View {
    @ObservedObject var store = AcademyStore.shared
    @Environment(\.dismiss) private var dismiss

    public let course: PathwayCourse

    @State private var userAnswers: [Int: String] = [:]
    @State private var submitted: Bool = false
    @State private var calculatedScore: Int = 0
    @State private var awardedCertificate: IssuedCertificate? = nil
    @State private var showingCertificateSheet: Bool = false

    public var hasAnsweredAll: Bool {
        userAnswers.count == course.questions.count
    }

    public var passed: Bool {
        Double(calculatedScore) / Double(course.questions.count) >= 0.80
    }

    public var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 20) {
                // Header
                VStack(alignment: .leading, spacing: 6) {
                    HStack {
                        Text("\(course.title.uppercased()) · FINAL ASSESSMENT")
                            .font(.caption2)
                            .fontWeight(.heavy)
                            .foregroundStyle(course.accentColor)
                        Spacer()
                        Text("80% Required")
                            .font(.caption2.bold())
                            .padding(.horizontal, 8)
                            .padding(.vertical, 3)
                            .background(course.accentColor.opacity(0.15))
                            .foregroundStyle(course.accentColor)
                            .clipShape(Capsule())
                    }

                    Text("Prove Your Mastery")
                        .font(.title2.bold())

                    Text("Answer all 5 questions correctly to earn your Beyond-issued cryptographic certificate and Beyond ID badge.")
                        .font(.subheadline)
                        .foregroundStyle(.secondary)
                }
                .padding()
                .background(Color(uiColor: .secondarySystemGroupedBackground))
                .clipShape(RoundedRectangle(cornerRadius: 18))

                // Questions
                ForEach(Array(course.questions.enumerated()), id: \.element.id) { index, q in
                    VStack(alignment: .leading, spacing: 12) {
                        HStack {
                            Text("QUESTION \(index + 1)")
                                .font(.caption2.bold())
                                .foregroundStyle(course.accentColor)
                            Spacer()
                            if submitted {
                                let isRight = userAnswers[index] == q.answer
                                Label(isRight ? "Correct" : "Incorrect", systemImage: isRight ? "checkmark.circle.fill" : "xmark.circle.fill")
                                    .font(.caption2.bold())
                                    .foregroundStyle(isRight ? .green : .red)
                            }
                        }

                        Text(q.question)
                            .font(.headline)

                        VStack(spacing: 8) {
                            ForEach(q.options, id: \.self) { opt in
                                Button {
                                    if !submitted {
                                        userAnswers[index] = opt
                                    }
                                } label: {
                                    HStack {
                                        Text(opt)
                                            .font(.subheadline)
                                            .fontWeight(userAnswers[index] == opt ? .bold : .regular)
                                        Spacer()
                                        if userAnswers[index] == opt {
                                            Image(systemName: "circle.inset.filled")
                                                .foregroundStyle(course.accentColor)
                                        } else {
                                            Image(systemName: "circle")
                                                .foregroundStyle(.secondary)
                                        }
                                    }
                                    .padding()
                                    .background(
                                        userAnswers[index] == opt
                                        ? course.accentColor.opacity(0.12)
                                        : Color(uiColor: .tertiarySystemGroupedBackground)
                                    )
                                    .clipShape(RoundedRectangle(cornerRadius: 12))
                                }
                                .buttonStyle(.plain)
                                .disabled(submitted)
                            }
                        }
                    }
                    .padding()
                    .background(Color(uiColor: .secondarySystemGroupedBackground))
                    .clipShape(RoundedRectangle(cornerRadius: 18))
                }

                // Results or Submit
                if submitted {
                    VStack(alignment: .leading, spacing: 14) {
                        HStack {
                            Image(systemName: passed ? "checkmark.seal.fill" : "exclamationmark.triangle.fill")
                                .font(.title)
                                .foregroundStyle(passed ? .green : .orange)
                            VStack(alignment: .leading, spacing: 2) {
                                Text(passed ? "Assessment Passed!" : "Assessment Needs Review")
                                    .font(.headline)
                                Text("Score: \(calculatedScore)/\(course.questions.count) (\(Int(Double(calculatedScore) / Double(course.questions.count) * 100))%)")
                                    .font(.subheadline)
                                    .foregroundStyle(.secondary)
                            }
                        }

                        if passed {
                            Text("Congratulations! You have demonstrated verifiable skill in \(course.title). A cryptographic credential has been issued to your Beyond ID profile.")
                                .font(.subheadline)
                                .foregroundStyle(.secondary)

                            if let cert = awardedCertificate ?? store.certificateFor(courseSlug: course.slug) {
                                Button {
                                    showingCertificateSheet = true
                                } label: {
                                    HStack {
                                        Spacer()
                                        Label("View Official Certificate", systemImage: "doc.text.fill")
                                            .font(.headline)
                                        Spacer()
                                    }
                                    .padding()
                                    .background(Color.green)
                                    .foregroundStyle(.white)
                                    .clipShape(RoundedRectangle(cornerRadius: 14))
                                }
                            }
                        } else {
                            Text("You need 80% (4 out of 5) to qualify for certification. Review the pathway lessons and try again.")
                                .font(.subheadline)
                                .foregroundStyle(.secondary)

                            Button {
                                submitted = false
                                userAnswers.removeAll()
                            } label: {
                                HStack {
                                    Spacer()
                                    Text("Retake Assessment")
                                        .font(.headline)
                                    Spacer()
                                }
                                .padding()
                                .background(course.accentColor)
                                .foregroundStyle(.white)
                                .clipShape(RoundedRectangle(cornerRadius: 14))
                            }
                        }
                    }
                    .padding()
                    .background(Color(uiColor: .secondarySystemGroupedBackground))
                    .clipShape(RoundedRectangle(cornerRadius: 18))
                } else {
                    Button {
                        var score = 0
                        for (idx, q) in course.questions.enumerated() {
                            if userAnswers[idx] == q.answer {
                                score += 1
                            }
                        }
                        calculatedScore = score
                        submitted = true
                        awardedCertificate = store.recordAssessment(
                            courseSlug: course.slug,
                            score: score,
                            total: course.questions.count
                        )
                    } label: {
                        HStack {
                            Spacer()
                            Text("Submit Assessment")
                                .font(.headline)
                                .fontWeight(.bold)
                            Spacer()
                        }
                        .padding()
                        .background(hasAnsweredAll ? course.accentColor : Color.gray)
                        .foregroundStyle(.white)
                        .clipShape(RoundedRectangle(cornerRadius: 16))
                    }
                    .disabled(!hasAnsweredAll)
                    .padding(.top, 8)
                }
            }
            .padding()
        }
        .navigationTitle("Assessment")
        .navigationBarTitleDisplayMode(.inline)
        .sheet(isPresented: $showingCertificateSheet) {
            if let cert = awardedCertificate ?? store.certificateFor(courseSlug: course.slug) {
                CertificateModalView(cert: cert)
            }
        }
    }
}

public struct CertificateModalView: View {
    @Environment(\.dismiss) private var dismiss
    public let cert: IssuedCertificate

    @State private var showingShareSheet = false

    public var verifyURL: URL {
        URL(string: "https://beyondimagination.co.technology/academy/verify.php?id=\(cert.credentialId)")!
    }

    public var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 24) {
                    // Certificate Paper Card
                    VStack(spacing: 16) {
                        ZStack {
                            Circle()
                                .fill(LinearGradient(colors: [.blue, .purple], startPoint: .topLeading, endPoint: .bottomTrailing))
                                .frame(width: 64, height: 64)
                            Text("B")
                                .font(.title.bold())
                                .foregroundStyle(.white)
                        }

                        Text("BEYOND ACADEMY PRESENTS THIS")
                            .font(.caption2.bold())
                            .foregroundStyle(.secondary)
                            .tracking(2)

                        Text("Beyond-Issued\nSkills Certificate")
                            .font(.system(.title, design: .serif).bold())
                            .multilineTextAlignment(.center)

                        Text("This confirms that")
                            .font(.caption)
                            .foregroundStyle(.secondary)

                        Text(cert.learnerName)
                            .font(.title2.bold())

                        Text("has completed the learning pathway and passed the proctored assessment for")
                            .font(.caption)
                            .multilineTextAlignment(.center)
                            .foregroundStyle(.secondary)
                            .padding(.horizontal)

                        Text(cert.courseTitle)
                            .font(.headline)
                            .foregroundStyle(Color(hex: "#ffbf32"))

                        Text("Score: \(cert.score)/\(cert.totalQuestions) · Issued \(cert.issuedAt.formatted(date: .abbreviated, time: .omitted))")
                            .font(.caption)
                            .foregroundStyle(.secondary)

                        Text(cert.credentialId)
                            .font(.caption.monospaced().bold())
                            .padding(.horizontal, 12)
                            .padding(.vertical, 6)
                            .background(Color.white.opacity(0.1))
                            .clipShape(RoundedRectangle(cornerRadius: 8))

                        Text("Verify at https://beyondimagination.co.technology/academy/verify.php")
                            .font(.caption2)
                            .foregroundStyle(.secondary)

                        Text("Notice: This Beyond-issued skills certificate confirms course completion and assessment performance within Beyond OS. It does not substitute for government-accredited degrees or regulated licenses.")
                            .font(.caption2)
                            .foregroundStyle(.secondary)
                            .multilineTextAlignment(.center)
                            .padding(.top, 4)
                    }
                    .padding(26)
                    .background(Color(uiColor: .secondarySystemGroupedBackground))
                    .overlay(
                        RoundedRectangle(cornerRadius: 22)
                            .stroke(Color(hex: "#ffbf32").opacity(0.4), lineWidth: 2)
                    )
                    .clipShape(RoundedRectangle(cornerRadius: 22))
                    .shadow(radius: 12)

                    // Share and Verify Actions
                    VStack(spacing: 12) {
                        Button {
                            showingShareSheet = true
                        } label: {
                            HStack {
                                Spacer()
                                Label("Share Certificate", systemImage: "square.and.arrow.up")
                                    .font(.headline)
                                Spacer()
                            }
                            .padding()
                            .background(Color.blue)
                            .foregroundStyle(.white)
                            .clipShape(RoundedRectangle(cornerRadius: 14))
                        }

                        Link(destination: verifyURL) {
                            HStack {
                                Spacer()
                                Label("Open Public Verification URL ↗", systemImage: "checkmark.shield")
                                    .font(.subheadline.bold())
                                Spacer()
                            }
                            .padding()
                            .background(Color(uiColor: .tertiarySystemGroupedBackground))
                            .foregroundStyle(.primary)
                            .clipShape(RoundedRectangle(cornerRadius: 14))
                        }
                    }
                }
                .padding()
            }
            .navigationTitle("Certificate")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    Button("Done") {
                        dismiss()
                    }
                }
            }
            .sheet(isPresented: $showingShareSheet) {
                ActivityView(activityItems: ["I earned a Beyond-issued \(cert.courseTitle) skills certificate! Credential ID: \(cert.credentialId)", verifyURL])
            }
        }
    }
}

struct ActivityView: UIViewControllerRepresentable {
    let activityItems: [Any]
    let applicationActivities: [UIActivity]? = nil

    func makeUIViewController(context: Context) -> UIActivityViewController {
        UIActivityViewController(activityItems: activityItems, applicationActivities: applicationActivities)
    }

    func updateUIViewController(_ uiViewController: UIActivityViewController, context: Context) {}
}
