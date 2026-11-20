import SwiftUI

public struct PathwaysView: View {
    @ObservedObject var store = AcademyStore.shared

    public var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 20) {
                // Header Banner
                VStack(alignment: .leading, spacing: 8) {
                    HStack {
                        Label("VERIFIED CERTIFICATION", systemImage: "sparkles")
                            .font(.caption2)
                            .fontWeight(.heavy)
                            .foregroundStyle(Color(hex: "#ffbf32"))

                        Spacer()

                        Text("\(store.totalCompletedLessons)/\(store.totalLessonsCount) Lessons")
                            .font(.caption2.bold())
                            .padding(.horizontal, 8)
                            .padding(.vertical, 3)
                            .background(Color.white.opacity(0.1))
                            .clipShape(Capsule())
                    }

                    Text("Learn with purpose.\nProve real skills.")
                        .font(.title.bold())

                    Text("Self-paced pathways with guided instruction, interactive checks, and proctored assessments backed by public Beyond ID cryptographic certificates.")
                        .font(.subheadline)
                        .foregroundStyle(.secondary)
                        .lineSpacing(3)
                }
                .padding()
                .background(
                    LinearGradient(
                        colors: [Color(hex: "#1a1636"), Color(hex: "#0e0f1e")],
                        startPoint: .topLeading,
                        endPoint: .bottomTrailing
                    )
                )
                .overlay(
                    RoundedRectangle(cornerRadius: 20)
                        .stroke(Color.white.opacity(0.12), lineWidth: 1)
                )
                .clipShape(RoundedRectangle(cornerRadius: 20))

                // Pathways List
                Text("Certificate Tracks")
                    .font(.title3.bold())

                ForEach(store.courses) { course in
                    NavigationLink {
                        PathwayDetailView(course: course)
                    } label: {
                        PathwayCardView(course: course)
                    }
                    .buttonStyle(.plain)
                }
            }
            .padding()
        }
        .navigationTitle("Pathways")
    }
}

public struct PathwayCardView: View {
    @ObservedObject var store = AcademyStore.shared
    public let course: PathwayCourse

    public var completedCount: Int {
        store.completedLessons[course.slug]?.count ?? 0
    }

    public var isComplete: Bool {
        completedCount >= course.lessons.count
    }

    public var certificate: IssuedCertificate? {
        store.certificateFor(courseSlug: course.slug)
    }

    public var body: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack(alignment: .top) {
                ZStack {
                    RoundedRectangle(cornerRadius: 14)
                        .fill(course.accentColor.opacity(0.18))
                        .frame(width: 46, height: 46)
                    Text(course.icon)
                        .font(.title3.bold())
                        .foregroundStyle(course.accentColor)
                }

                VStack(alignment: .leading, spacing: 4) {
                    Text(course.title)
                        .font(.headline)
                        .foregroundStyle(.primary)

                    Text(course.description)
                        .font(.caption)
                        .foregroundStyle(.secondary)
                        .lineLimit(2)
                }

                Spacer()

                Image(systemName: "chevron.right")
                    .font(.caption.bold())
                    .foregroundStyle(.secondary)
            }

            // Progress Bar
            VStack(alignment: .leading, spacing: 6) {
                GeometryReader { geo in
                    ZStack(alignment: .leading) {
                        Capsule()
                            .fill(Color(uiColor: .tertiarySystemFill))
                            .frame(height: 6)
                        Capsule()
                            .fill(course.accentColor)
                            .frame(width: geo.size.width * CGFloat(completedCount) / CGFloat(course.lessons.count), height: 6)
                    }
                }
                .frame(height: 6)

                HStack {
                    Text("\(completedCount) of \(course.lessons.count) lessons completed")
                        .font(.caption2)
                        .foregroundStyle(.secondary)

                    Spacer()

                    if let _ = certificate {
                        Text("Earned ✓")
                            .font(.caption2.bold())
                            .foregroundStyle(.green)
                    } else if isComplete {
                        Text("Ready for Exam")
                            .font(.caption2.bold())
                            .foregroundStyle(course.accentColor)
                    } else {
                        Text("\(Int(Double(completedCount) / Double(course.lessons.count) * 100))%")
                            .font(.caption2.bold())
                            .foregroundStyle(.secondary)
                    }
                }
            }
        }
        .padding()
        .background(Color(uiColor: .secondarySystemGroupedBackground))
        .overlay(
            RoundedRectangle(cornerRadius: 18)
                .stroke(course.accentColor.opacity(0.25), lineWidth: 1)
        )
        .clipShape(RoundedRectangle(cornerRadius: 18))
    }
}

public struct PathwayDetailView: View {
    @ObservedObject var store = AcademyStore.shared
    public let course: PathwayCourse

    @State private var showingCertificate = false

    public var completedCount: Int {
        store.completedLessons[course.slug]?.count ?? 0
    }

    public var isReadyForExam: Bool {
        store.isCourseReadyForAssessment(courseSlug: course.slug)
    }

    public var cert: IssuedCertificate? {
        store.certificateFor(courseSlug: course.slug)
    }

    public var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 20) {
                // Course Header
                VStack(alignment: .leading, spacing: 10) {
                    HStack {
                        Text(course.shortTitle.uppercased())
                            .font(.caption2.bold())
                            .padding(.horizontal, 8)
                            .padding(.vertical, 3)
                            .background(course.accentColor.opacity(0.2))
                            .foregroundStyle(course.accentColor)
                            .clipShape(Capsule())

                        Spacer()

                        if let _ = cert {
                            Label("Certificate Earned", systemImage: "checkmark.seal.fill")
                                .font(.caption2.bold())
                                .foregroundStyle(.green)
                        }
                    }

                    Text(course.title)
                        .font(.title2.bold())

                    Text(course.description)
                        .font(.subheadline)
                        .foregroundStyle(.secondary)
                        .lineSpacing(3)

                    // Skills Tags
                    ScrollView(.horizontal, showsIndicators: false) {
                        HStack(spacing: 8) {
                            ForEach(course.skills, id: \.self) { skill in
                                Text(skill)
                                    .font(.caption2.bold())
                                    .padding(.horizontal, 10)
                                    .padding(.vertical, 5)
                                    .background(Color.white.opacity(0.08))
                                    .clipShape(Capsule())
                            }
                        }
                    }
                    .padding(.top, 4)
                }
                .padding()
                .background(Color(uiColor: .secondarySystemGroupedBackground))
                .clipShape(RoundedRectangle(cornerRadius: 18))

                // Lessons List
                Text("Curriculum Lessons")
                    .font(.headline)

                ForEach(course.lessons) { lesson in
                    let unlocked = store.isLessonUnlocked(courseSlug: course.slug, lessonNumber: lesson.number)
                    let completed = store.isLessonCompleted(courseSlug: course.slug, lessonNumber: lesson.number)

                    NavigationLink {
                        LessonDetailView(course: course, lesson: lesson)
                    } label: {
                        HStack(spacing: 14) {
                            ZStack {
                                Circle()
                                    .fill(completed ? Color.green.opacity(0.2) : (unlocked ? course.accentColor.opacity(0.15) : Color.gray.opacity(0.1)))
                                    .frame(width: 38, height: 38)
                                if completed {
                                    Image(systemName: "checkmark")
                                        .font(.caption.bold())
                                        .foregroundStyle(.green)
                                } else {
                                    Text("\(lesson.number)")
                                        .font(.subheadline.bold())
                                        .foregroundStyle(unlocked ? course.accentColor : .secondary)
                                }
                            }

                            VStack(alignment: .leading, spacing: 3) {
                                Text(lesson.title)
                                    .font(.subheadline.bold())
                                    .foregroundStyle(unlocked ? .primary : .secondary)

                                Text(lesson.duration)
                                    .font(.caption2)
                                    .foregroundStyle(.secondary)
                            }

                            Spacer()

                            if !unlocked {
                                Image(systemName: "lock.fill")
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            } else {
                                Image(systemName: "chevron.right")
                                    .font(.caption.bold())
                                    .foregroundStyle(.secondary)
                            }
                        }
                        .padding()
                        .background(Color(uiColor: .secondarySystemGroupedBackground))
                        .clipShape(RoundedRectangle(cornerRadius: 14))
                    }
                    .disabled(!unlocked)
                    .buttonStyle(.plain)
                }

                // Final Assessment Card
                VStack(alignment: .leading, spacing: 12) {
                    HStack {
                        Label("FINAL ASSESSMENT", systemImage: "rosette")
                            .font(.caption2.bold())
                            .foregroundStyle(course.accentColor)
                        Spacer()
                        Text("80% to Pass")
                            .font(.caption2)
                            .foregroundStyle(.secondary)
                    }

                    Text("Certification Exam")
                        .font(.headline)

                    Text("Complete all 5 lessons to unlock the scored final assessment. An 80%+ result automatically creates a verifiable Beyond ID certificate.")
                        .font(.caption)
                        .foregroundStyle(.secondary)

                    if let c = cert {
                        Button {
                            showingCertificate = true
                        } label: {
                            HStack {
                                Spacer()
                                Label("View Issued Certificate (\(c.credentialId))", systemImage: "doc.text.fill")
                                    .font(.subheadline.bold())
                                Spacer()
                            }
                            .padding()
                            .background(Color.green)
                            .foregroundStyle(.white)
                            .clipShape(RoundedRectangle(cornerRadius: 12))
                        }
                    } else {
                        NavigationLink {
                            AssessmentView(course: course)
                        } label: {
                            HStack {
                                Spacer()
                                Label(isReadyForExam ? "Start Certification Exam" : "Complete Lessons to Unlock", systemImage: isReadyForExam ? "arrow.right.circle.fill" : "lock.fill")
                                    .font(.subheadline.bold())
                                Spacer()
                            }
                            .padding()
                            .background(isReadyForExam ? course.accentColor : Color.gray.opacity(0.4))
                            .foregroundStyle(.white)
                            .clipShape(RoundedRectangle(cornerRadius: 12))
                        }
                        .disabled(!isReadyForExam)
                        .buttonStyle(.plain)
                    }
                }
                .padding()
                .background(Color(uiColor: .secondarySystemGroupedBackground))
                .overlay(
                    RoundedRectangle(cornerRadius: 16)
                        .stroke(course.accentColor.opacity(0.3), lineWidth: 1)
                )
                .clipShape(RoundedRectangle(cornerRadius: 16))
                .padding(.top, 4)
            }
            .padding()
        }
        .navigationTitle(course.shortTitle)
        .navigationBarTitleDisplayMode(.inline)
        .sheet(isPresented: $showingCertificate) {
            if let c = cert {
                CertificateModalView(cert: c)
            }
        }
    }
}
