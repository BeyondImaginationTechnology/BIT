import SwiftUI

struct RootView: View {
    @EnvironmentObject private var auth: BeyondMathAuth
    @AppStorage("beyondMath.hasCompletedOnboarding") private var hasCompletedOnboarding: Bool = false
    @State private var showOnboarding = false

    var body: some View {
        TabView {
            NavigationStack { HomeView() }
                .tabItem { Label("Home", systemImage: "house.fill") }
            NavigationStack { ScannerView() }
                .tabItem { Label("Scan", systemImage: "camera.viewfinder") }
            NavigationStack { CoursesView() }
                .tabItem { Label("Courses", systemImage: "book.closed.fill") }
            NavigationStack { TutorView() }
                .tabItem { Label("AI Tutor", systemImage: "brain.head.profile") }
            NavigationStack { EarnView() }
                .tabItem { Label("Earn", systemImage: "bitcoinsign.circle.fill") }
        }
        .sheet(isPresented: $showOnboarding) {
            OnboardingView(isPresented: $showOnboarding)
                .environmentObject(auth)
        }
        .onAppear {
            if !hasCompletedOnboarding {
                showOnboarding = true
            }
        }
    }
}

struct HomeView: View {
    @EnvironmentObject private var progress: LearningProgress
    @EnvironmentObject private var auth: BeyondMathAuth
    private let featured = BeyondMathContent.courses[0]

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 20) {
                // Identity banner (Sign In / Signed In Profile)
                IdentityHeaderCard()

                HeaderPanel(bits: progress.bits, xp: progress.xp, level: progress.level, levelTitle: progress.levelTitle)

                ContinueLearningCard(course: featured)
                DailyChallengeCard()

                Text("Recommended Courses")
                    .font(.title3.bold())
                    .foregroundStyle(Color.mathText)
                    .padding(.top, 4)

                LazyVGrid(columns: [GridItem(.flexible()), GridItem(.flexible())], spacing: 14) {
                    ForEach(BeyondMathContent.courses) { course in
                        NavigationLink(value: course) {
                            CourseTile(course: course)
                        }
                        .buttonStyle(.plain)
                    }
                }
            }
            .padding()
        }
        .background(AppBackground())
        .navigationTitle("Beyond Math")
        .navigationBarTitleDisplayMode(.inline)
        .toolbar {
            ToolbarItem(placement: .topBarTrailing) {
                Menu {
                    if auth.isSignedIn {
                        Text("Signed in as \(auth.userName ?? "Learner")")
                        Button("Sign Out", role: .destructive) {
                            auth.signOut()
                        }
                    } else {
                        Button("Sign In with Beyond ID") {
                            auth.signIn()
                        }
                    }
                } label: {
                    Image(systemName: auth.isSignedIn ? "person.crop.circle.fill" : "person.crop.circle")
                        .font(.title3)
                        .foregroundStyle(Color.mathBlue)
                }
            }
        }
        .navigationDestination(for: LearningCourse.self) { CourseDetailView(course: $0) }
    }
}

private struct IdentityHeaderCard: View {
    @EnvironmentObject private var auth: BeyondMathAuth

    var body: some View {
        if !auth.isSignedIn {
            HStack(spacing: 14) {
                ZStack {
                    Circle()
                        .fill(Color.mathBlue.opacity(0.14))
                        .frame(width: 44, height: 44)
                    Image(systemName: "person.badge.key.fill")
                        .font(.system(size: 20))
                        .foregroundStyle(Color.mathBlue)
                }
                VStack(alignment: .leading, spacing: 3) {
                    Text("Sync with Beyond ID")
                        .font(.subheadline.bold())
                        .foregroundStyle(Color.mathText)
                    Text("Save progress, certificates & Bit$ across devices.")
                        .font(.caption)
                        .foregroundStyle(Color.mathMuted)
                }
                Spacer()
                Button("Sign In") {
                    auth.signIn()
                }
                .font(.caption.bold())
                .padding(.horizontal, 14)
                .padding(.vertical, 8)
                .background(Color.mathBlue, in: Capsule())
                .foregroundStyle(.white)
            }
            .padding(14)
            .background(Color.mathPanel, in: RoundedRectangle(cornerRadius: 18))
            .overlay(RoundedRectangle(cornerRadius: 18).stroke(Color.mathBorder, lineWidth: 1))
        }
    }
}

struct ScannerView: View {
    @State private var mode = "Steps"
    private let modes = ["Answer", "Steps", "Teach Me"]

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 20) {
                ScannerFrame()

                Picker("Mode", selection: $mode) {
                    ForEach(modes, id: \.self) { Text($0) }
                }
                .pickerStyle(.segmented)

                NeonPanel {
                    VStack(alignment: .leading, spacing: 14) {
                        Label("Solution", systemImage: "sparkles")
                            .font(.headline)
                            .foregroundStyle(Color.mathBlue)
                        Text("x = 5")
                            .font(.system(size: 46, weight: .black, design: .rounded))
                            .foregroundStyle(Color.mathGreen)

                        ForEach(BeyondMathContent.scannerSteps) { step in
                            VStack(alignment: .leading, spacing: 6) {
                                Text("Step \(step.id): \(step.title)")
                                    .font(.subheadline.bold())
                                    .foregroundStyle(Color.mathText)
                                Text(step.expression)
                                    .font(.system(.body, design: .rounded))
                                    .foregroundStyle(Color.mathMuted)
                            }
                            .padding(.vertical, 4)
                        }
                    }
                }
            }
            .padding()
        }
        .background(AppBackground())
        .navigationTitle("AI Scanner")
    }
}

struct CoursesView: View {
    var body: some View {
        List {
            ForEach(BeyondTrack.allCases) { track in
                Section(track.rawValue) {
                    ForEach(BeyondMathContent.courses.filter { $0.track == track }) { course in
                        NavigationLink(value: course) {
                            HStack(spacing: 14) {
                                TrackIcon(track: course.track, size: 44)
                                VStack(alignment: .leading, spacing: 4) {
                                    Text(course.title)
                                        .font(.headline)
                                        .foregroundStyle(Color.mathText)
                                    Text(course.subtitle)
                                        .font(.subheadline)
                                        .foregroundStyle(Color.mathMuted)
                                }
                            }
                            .padding(.vertical, 6)
                        }
                    }
                }
            }
        }
        .scrollContentBackground(.hidden)
        .background(AppBackground())
        .navigationTitle("Courses")
        .navigationDestination(for: LearningCourse.self) { CourseDetailView(course: $0) }
    }
}

struct TutorView: View {
    @State private var prompt = ""
    private let starters = ["Explain limits in Calculus I", "Help me solve 3x - 7 = 14", "Explain the Chain Rule & Backprop"]

    var body: some View {
        VStack(spacing: 16) {
            NeonPanel {
                VStack(alignment: .leading, spacing: 14) {
                    TrackIcon(track: .ai, size: 54)
                    Text("Your AI Tutor")
                        .font(.title.bold())
                        .foregroundStyle(Color.mathText)
                    Text("Ask for a hint, a step-by-step mathematical proof, or a quick check of your reasoning.")
                        .font(.subheadline)
                        .foregroundStyle(Color.mathMuted)
                }
            }

            ForEach(starters, id: \.self) { starter in
                Button {
                    prompt = starter
                } label: {
                    HStack {
                        Text(starter)
                            .font(.subheadline)
                            .foregroundStyle(Color.mathText)
                        Spacer()
                        Image(systemName: "arrow.up.right")
                            .foregroundStyle(Color.mathMuted)
                    }
                    .padding()
                    .background(Color.mathPanel, in: RoundedRectangle(cornerRadius: 16))
                    .overlay(RoundedRectangle(cornerRadius: 16).stroke(Color.mathBorder, lineWidth: 1))
                }
                .buttonStyle(.plain)
            }

            Spacer()

            HStack(spacing: 10) {
                TextField("Ask Beyond Math...", text: $prompt)
                    .textFieldStyle(.plain)
                    .padding()
                    .background(Color.mathPanel, in: RoundedRectangle(cornerRadius: 18))
                    .overlay(RoundedRectangle(cornerRadius: 18).stroke(Color.mathBorder, lineWidth: 1))
                Button {
                    prompt = ""
                } label: {
                    Image(systemName: "paperplane.fill")
                        .frame(width: 48, height: 48)
                        .background(Color.mathGreen, in: Circle())
                        .foregroundStyle(.white)
                }
            }
        }
        .padding()
        .background(AppBackground())
        .navigationTitle("AI Tutor")
    }
}

struct EarnView: View {
    @EnvironmentObject private var progress: LearningProgress
    @EnvironmentObject private var auth: BeyondMathAuth

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 18) {
                NeonPanel {
                    HStack {
                        VStack(alignment: .leading, spacing: 8) {
                            Text("Bit$ Wallet")
                                .font(.title2.bold())
                                .foregroundStyle(Color.mathText)
                            Text(auth.isSignedIn ? "Synced to Beyond ID (\(auth.userName ?? "Account"))" : "Guest Mode · Sign in to save rewards to cloud.")
                                .font(.subheadline)
                                .foregroundStyle(Color.mathMuted)
                        }
                        Spacer()
                        Text("Bit$ \(progress.bits)")
                            .font(.title2.bold())
                            .foregroundStyle(Color.mathGold)
                            .padding(.horizontal, 16)
                            .padding(.vertical, 10)
                            .background(Color.mathGold.opacity(0.12), in: Capsule())
                    }
                }

                if !auth.isSignedIn {
                    Button {
                        auth.signIn()
                    } label: {
                        HStack {
                            Image(systemName: "link.circle.fill")
                            Text("Connect Beyond ID to Secure Bit$")
                            Spacer()
                            Image(systemName: "chevron.right")
                        }
                        .font(.headline)
                        .padding()
                        .background(Color.mathBlue.opacity(0.12), in: RoundedRectangle(cornerRadius: 16))
                        .foregroundStyle(Color.mathBlue)
                    }
                    .buttonStyle(.plain)
                }

                Text("Achievements")
                    .font(.title3.bold())
                    .foregroundStyle(Color.mathText)

                ForEach(BeyondMathContent.achievements) { achievement in
                    AchievementRow(achievement: achievement)
                }
            }
            .padding()
        }
        .background(AppBackground())
        .navigationTitle("Earn")
    }
}

struct CourseDetailView: View {
    let course: LearningCourse

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 18) {
                NeonPanel {
                    VStack(alignment: .leading, spacing: 14) {
                        TrackIcon(track: course.track, size: 54)
                        Text(course.title)
                            .font(.largeTitle.bold())
                            .foregroundStyle(Color.mathText)
                        Text(course.subtitle)
                            .foregroundStyle(Color.mathMuted)
                        ProgressView(value: course.progress)
                            .tint(color(for: course.track))
                    }
                }

                ForEach(course.lessons) { lesson in
                    NavigationLink(value: lesson) {
                        LessonRow(lesson: lesson, track: course.track)
                    }
                    .buttonStyle(.plain)
                }
            }
            .padding()
        }
        .background(AppBackground())
        .navigationTitle(course.track.rawValue)
        .navigationDestination(for: MathLesson.self) { LessonView(lesson: $0) }
    }
}

private struct HeaderPanel: View {
    let bits: Int
    let xp: Int
    let level: Int
    let levelTitle: String

    var body: some View {
        NeonPanel {
            VStack(alignment: .leading, spacing: 18) {
                HStack(alignment: .top) {
                    VStack(alignment: .leading, spacing: 4) {
                        Text("Level \(level)")
                            .font(.subheadline)
                            .foregroundStyle(Color.mathMuted)
                        Text(levelTitle)
                            .font(.largeTitle.bold())
                            .foregroundStyle(Color.mathText)
                    }
                    Spacer()
                    Text("Bit$ \(bits)")
                        .font(.headline.bold())
                        .foregroundStyle(Color.mathGold)
                        .padding(.horizontal, 16)
                        .padding(.vertical, 10)
                        .background(Color.mathGold.opacity(0.12), in: Capsule())
                        .overlay(Capsule().stroke(Color.mathGold.opacity(0.45)))
                }

                VStack(alignment: .leading, spacing: 8) {
                    HStack {
                        Text("Today's Progress")
                        Spacer()
                        Text("\(xp) / 500 XP")
                    }
                    .font(.caption)
                    .foregroundStyle(Color.mathMuted)
                    ProgressView(value: min(Double(xp) / 500.0, 1.0))
                        .tint(Color.mathGreen)
                }
            }
        }
    }
}

private struct ContinueLearningCard: View {
    let course: LearningCourse

    var body: some View {
        NavigationLink(value: course) {
            NeonPanel {
                HStack(spacing: 16) {
                    TrackIcon(track: course.track, size: 60)
                    VStack(alignment: .leading, spacing: 6) {
                        Text("Featured Curriculum")
                            .font(.caption.bold())
                            .foregroundStyle(Color.mathBlue)
                        Text(course.title)
                            .font(.title2.bold())
                            .foregroundStyle(Color.mathText)
                        Text(course.subtitle)
                            .font(.caption)
                            .foregroundStyle(Color.mathMuted)
                        ProgressView(value: course.progress)
                            .tint(Color.mathBlue)
                    }
                    Image(systemName: "play.fill")
                        .font(.body)
                        .frame(width: 44, height: 44)
                        .background(Color.mathBlue, in: Circle())
                        .foregroundStyle(.white)
                }
            }
        }
        .buttonStyle(.plain)
    }
}

private struct DailyChallengeCard: View {
    var body: some View {
        NeonPanel {
            VStack(alignment: .leading, spacing: 14) {
                HStack {
                    Text("Daily Challenge")
                        .font(.title2.bold())
                        .foregroundStyle(Color.mathText)
                    Spacer()
                    Text("+25 Bit$")
                        .font(.headline)
                        .foregroundStyle(Color.mathGold)
                }
                Text("Solve for x: 3x - 7 = 14")
                    .font(.title3.bold())
                    .foregroundStyle(Color.mathText)
                NavigationLink {
                    LessonGameView(lesson: BeyondMathContent.algebraLessons[0])
                } label: {
                    Label("Start Challenge", systemImage: "bolt.fill")
                        .frame(maxWidth: .infinity)
                }
                .buttonStyle(.borderedProminent)
                .tint(Color.mathGreen)
            }
        }
    }
}

private struct CourseTile: View {
    let course: LearningCourse

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {
            TrackIcon(track: course.track, size: 42)
            Text(course.title)
                .font(.headline)
                .foregroundStyle(Color.mathText)
                .lineLimit(2)
                .fixedSize(horizontal: false, vertical: true)
            Text(course.track.rawValue)
                .font(.caption)
                .foregroundStyle(Color.mathMuted)
            ProgressView(value: course.progress)
                .tint(color(for: course.track))
        }
        .frame(maxWidth: .infinity, minHeight: 150, alignment: .topLeading)
        .padding()
        .background(Color.mathPanel, in: RoundedRectangle(cornerRadius: 18))
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(Color.mathBorder, lineWidth: 1))
    }
}

private struct ScannerFrame: View {
    var body: some View {
        VStack(spacing: 18) {
            ZStack {
                RoundedRectangle(cornerRadius: 26)
                    .fill(Color.mathPanelSecondary)
                    .overlay(RoundedRectangle(cornerRadius: 26).stroke(Color.mathBlue.opacity(0.6), lineWidth: 2))
                VStack(spacing: 14) {
                    Image(systemName: "viewfinder")
                        .font(.system(size: 54, weight: .semibold))
                        .foregroundStyle(Color.mathBlue)
                    Text("Solve for x:")
                        .font(.system(.title2, design: .rounded))
                        .foregroundStyle(Color.mathMuted)
                    Text("2x + 5 = 15")
                        .font(.system(size: 42, weight: .bold, design: .rounded))
                        .foregroundStyle(Color.mathText)
                }
                .padding()
            }
            .frame(height: 260)

            Button {
            } label: {
                Label("Scan Math Problem", systemImage: "camera.fill")
                    .frame(maxWidth: .infinity)
            }
            .buttonStyle(.borderedProminent)
            .controlSize(.large)
            .tint(Color.mathBlue)
        }
    }
}

private struct AchievementRow: View {
    let achievement: Achievement

    var body: some View {
        HStack(spacing: 14) {
            Image(systemName: achievement.symbol)
                .font(.title2)
                .frame(width: 48, height: 48)
                .background(Color.mathPanelSecondary, in: Circle())
                .foregroundStyle(Color.mathGold)
            VStack(alignment: .leading, spacing: 4) {
                Text(achievement.title)
                    .font(.headline)
                    .foregroundStyle(Color.mathText)
                Text(achievement.detail)
                    .font(.subheadline)
                    .foregroundStyle(Color.mathMuted)
            }
            Spacer()
            Text("+\(achievement.reward)")
                .font(.headline)
                .foregroundStyle(Color.mathGold)
        }
        .padding()
        .background(Color.mathPanel, in: RoundedRectangle(cornerRadius: 18))
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(Color.mathBorder, lineWidth: 1))
    }
}

private struct LessonRow: View {
    let lesson: MathLesson
    let track: BeyondTrack

    var body: some View {
        HStack(spacing: 14) {
            Text("\(lesson.id)")
                .font(.headline.bold())
                .frame(width: 44, height: 44)
                .background(color(for: track).opacity(0.16), in: RoundedRectangle(cornerRadius: 12))
                .foregroundStyle(color(for: track))
            VStack(alignment: .leading, spacing: 5) {
                Text(lesson.title)
                    .font(.headline)
                    .foregroundStyle(Color.mathText)
                Text(lesson.focus)
                    .font(.subheadline)
                    .foregroundStyle(Color.mathMuted)
            }
            Spacer()
            Image(systemName: "chevron.right")
                .foregroundStyle(Color.mathMuted)
        }
        .padding()
        .background(Color.mathPanel, in: RoundedRectangle(cornerRadius: 18))
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(Color.mathBorder, lineWidth: 1))
    }
}

private struct TrackIcon: View {
    let track: BeyondTrack
    let size: CGFloat

    var body: some View {
        Image(systemName: track.symbol)
            .font(.system(size: size * 0.44, weight: .bold))
            .frame(width: size, height: size)
            .background(color(for: track).opacity(0.12), in: Circle())
            .overlay(Circle().stroke(color(for: track), lineWidth: 1.5))
            .foregroundStyle(color(for: track))
    }
}

private struct NeonPanel<Content: View>: View {
    @ViewBuilder let content: Content

    var body: some View {
        content
            .frame(maxWidth: .infinity, alignment: .leading)
            .padding(20)
            .background(Color.mathPanel, in: RoundedRectangle(cornerRadius: 24))
            .overlay(RoundedRectangle(cornerRadius: 24).stroke(Color.mathBorder, lineWidth: 1))
            .shadow(color: Color.black.opacity(0.04), radius: 8, x: 0, y: 3)
    }
}

private struct AppBackground: View {
    var body: some View {
        Color.mathNavy
            .ignoresSafeArea()
    }
}

private func color(for track: BeyondTrack) -> Color {
    switch track {
    case .calculus: .mathBlue
    case .math: .mathCyan
    case .coding: .mathGreen
    case .stats: .mathGold
    case .ai: .mathPurple
    }
}
