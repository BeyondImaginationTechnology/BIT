import SwiftUI

public struct LessonDetailView: View {
    @ObservedObject var store = AcademyStore.shared
    @Environment(\.dismiss) private var dismiss

    public let course: PathwayCourse
    public let lesson: PathwayLesson

    @State private var selectedOption: String? = nil
    @State private var checkedAnswer: Bool = false
    @State private var showingSuccessAnimation: Bool = false

    public var isCompleted: Bool {
        store.isLessonCompleted(courseSlug: course.slug, lessonNumber: lesson.number)
    }

    public var isCorrect: Bool {
        selectedOption == lesson.checkAnswer
    }

    public var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 22) {
                // Header Chip & Title
                VStack(alignment: .leading, spacing: 8) {
                    HStack {
                        Text("\(course.title.uppercased()) · LESSON \(lesson.number)")
                            .font(.caption2)
                            .fontWeight(.heavy)
                            .foregroundStyle(course.accentColor)

                        Spacer()

                        Text(lesson.duration)
                            .font(.caption2)
                            .fontWeight(.bold)
                            .padding(.horizontal, 8)
                            .padding(.vertical, 3)
                            .background(Color.white.opacity(0.08))
                            .clipShape(Capsule())
                    }

                    Text(lesson.title)
                        .font(.title2.bold())

                    Text(lesson.summary)
                        .font(.subheadline)
                        .foregroundStyle(.secondary)
                        .lineSpacing(3)
                }
                .padding()
                .background(Color(uiColor: .secondarySystemGroupedBackground))
                .clipShape(RoundedRectangle(cornerRadius: 18))

                // Objectives
                if !lesson.objectives.isEmpty {
                    VStack(alignment: .leading, spacing: 10) {
                        Label("KEY OBJECTIVES", systemImage: "target")
                            .font(.caption)
                            .fontWeight(.heavy)
                            .foregroundStyle(.secondary)

                        ForEach(lesson.objectives, id: \.self) { obj in
                            HStack(alignment: .top, spacing: 10) {
                                Image(systemName: "checkmark.circle.fill")
                                    .foregroundStyle(course.accentColor)
                                    .font(.subheadline)
                                Text(obj)
                                    .font(.subheadline)
                                    .foregroundStyle(.primary)
                            }
                        }
                    }
                    .padding()
                    .background(Color(uiColor: .secondarySystemGroupedBackground))
                    .clipShape(RoundedRectangle(cornerRadius: 18))
                }

                // Core Sections
                ForEach(lesson.sections) { sec in
                    VStack(alignment: .leading, spacing: 8) {
                        Text(sec.title)
                            .font(.headline)
                        Text(sec.body)
                            .font(.body)
                            .foregroundStyle(.secondary)
                            .lineSpacing(4)
                    }
                    .padding()
                    .background(Color(uiColor: .secondarySystemGroupedBackground))
                    .clipShape(RoundedRectangle(cornerRadius: 18))
                }

                // Worked Example
                if let exTitle = lesson.exampleTitle, !lesson.exampleSteps.isEmpty {
                    VStack(alignment: .leading, spacing: 12) {
                        Label("WORKED EXAMPLE: \(exTitle.uppercased())", systemImage: "sparkles")
                            .font(.caption)
                            .fontWeight(.heavy)
                            .foregroundStyle(course.accentColor)

                        VStack(alignment: .leading, spacing: 8) {
                            ForEach(Array(lesson.exampleSteps.enumerated()), id: \.offset) { idx, step in
                                HStack(alignment: .top, spacing: 10) {
                                    Text("\(idx + 1).")
                                        .font(.caption.bold())
                                        .foregroundStyle(course.accentColor)
                                        .frame(width: 18, alignment: .leading)
                                    Text(step)
                                        .font(.subheadline)
                                        .foregroundStyle(.primary)
                                }
                            }
                        }
                    }
                    .padding()
                    .background(course.accentColor.opacity(0.08))
                    .overlay(
                        RoundedRectangle(cornerRadius: 18)
                            .stroke(course.accentColor.opacity(0.25), lineWidth: 1)
                    )
                    .clipShape(RoundedRectangle(cornerRadius: 18))
                }

                // Knowledge Check
                if let q = lesson.checkQuestion {
                    VStack(alignment: .leading, spacing: 14) {
                        Label("KNOWLEDGE CHECK", systemImage: "questionmark.circle.fill")
                            .font(.caption)
                            .fontWeight(.heavy)
                            .foregroundStyle(.secondary)

                        Text(q)
                            .font(.headline)

                        VStack(spacing: 8) {
                            ForEach(lesson.checkOptions, id: \.self) { opt in
                                Button {
                                    selectedOption = opt
                                    checkedAnswer = true
                                } label: {
                                    HStack {
                                        Text(opt)
                                            .font(.subheadline)
                                            .fontWeight(selectedOption == opt ? .bold : .regular)
                                        Spacer()
                                        if checkedAnswer && selectedOption == opt {
                                            Image(systemName: isCorrect ? "checkmark.circle.fill" : "xmark.circle.fill")
                                                .foregroundStyle(isCorrect ? .green : .red)
                                        }
                                    }
                                    .padding()
                                    .background(
                                        selectedOption == opt
                                        ? (checkedAnswer ? (isCorrect ? Color.green.opacity(0.12) : Color.red.opacity(0.12)) : Color.blue.opacity(0.1))
                                        : Color(uiColor: .tertiarySystemGroupedBackground)
                                    )
                                    .clipShape(RoundedRectangle(cornerRadius: 12))
                                }
                                .buttonStyle(.plain)
                            }
                        }

                        if checkedAnswer, let expl = lesson.checkExplanation {
                            HStack(alignment: .top, spacing: 8) {
                                Image(systemName: isCorrect ? "hand.thumbsup.fill" : "info.circle.fill")
                                    .foregroundStyle(isCorrect ? .green : .orange)
                                Text(expl)
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                            .padding(.top, 4)
                        }
                    }
                    .padding()
                    .background(Color(uiColor: .secondarySystemGroupedBackground))
                    .clipShape(RoundedRectangle(cornerRadius: 18))
                }

                // Complete Action Button
                Button {
                    store.completeLesson(courseSlug: course.slug, lessonNumber: lesson.number)
                    showingSuccessAnimation = true
                    DispatchQueue.main.asyncAfter(deadline: .now() + 0.6) {
                        dismiss()
                    }
                } label: {
                    HStack {
                        Spacer()
                        Label(isCompleted ? "Marked Complete ✓" : "Complete Lesson & Return", systemImage: isCompleted ? "checkmark.seal.fill" : "arrow.right.circle.fill")
                            .font(.headline)
                            .fontWeight(.bold)
                        Spacer()
                    }
                    .padding()
                    .background(isCompleted ? Color.green : course.accentColor)
                    .foregroundStyle(.white)
                    .clipShape(RoundedRectangle(cornerRadius: 16))
                    .shadow(color: course.accentColor.opacity(0.3), radius: 8, y: 4)
                }
                .padding(.top, 8)
                .padding(.bottom, 24)
            }
            .padding()
        }
        .navigationTitle("Lesson \(lesson.number)")
        .navigationBarTitleDisplayMode(.inline)
    }
}
