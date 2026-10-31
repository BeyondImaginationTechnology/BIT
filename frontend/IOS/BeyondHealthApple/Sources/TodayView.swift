import SwiftUI

struct TodayView: View {
    @EnvironmentObject private var store: HealthStore
    @ObservedObject private var stepManager = StepTrackerManager.shared
    @State private var showDentalHub: Bool = false
    @State private var showStepTracker: Bool = false
    @State private var showClinicalCareHub: Bool = false

    // Timer to update prompt states every minute
    let timer = Timer.publish(every: 60, on: .main, in: .common).autoconnect()

    var body: some View {
        ScrollView {
            VStack(spacing: 16) {
                // Header Bar with BIT$ Balance, Steps & Dental Hub Shortcut
                TodayHeaderView(
                    tasks: store.dailyPrompts,
                    steps: stepManager.todaySteps,
                    readinessScore: store.clinicalReadinessScore,
                    dentalStreak: store.dentalBrushingStreak,
                    bitBalance: store.bitBalance,
                    onStepTap: { showStepTracker = true },
                    onClinicalTap: { showClinicalCareHub = true },
                    onDentalTap: { showDentalHub = true }
                )

                // Member Selector
                if store.members.count > 1 {
                    MemberSelectorScrollView(
                        members: store.members,
                        selectedID: $store.selectedMemberID
                    )
                }

                // Doctor, Optometrist & Dentist Readiness Banner
                DoctorReadinessTodayBanner(
                    score: store.clinicalReadinessScore,
                    hasVision: !store.visionPrescriptions.isEmpty,
                    dentalStreak: store.dentalBrushingStreak,
                    onTap: { showClinicalCareHub = true }
                )
                .padding(.horizontal)

                // iPhone Pedometer Step Tracker Card (No Watch Required)
                TodayStepCounterCard(
                    steps: stepManager.todaySteps,
                    goal: stepManager.dailyStepGoal,
                    progress: stepManager.goalProgress,
                    miles: stepManager.todayDistanceMiles,
                    calories: stepManager.todayCaloriesEstimated,
                    isTrackingLive: stepManager.isTrackingLive,
                    onTap: { showStepTracker = true }
                )
                .padding(.horizontal)

                // Current Action / Next Action Prompts
                let currentTasks = store.dailyPrompts.filter { $0.state == .current }
                let pendingTasks = store.dailyPrompts.filter { $0.state == .pending }

                if let current = currentTasks.first {
                    CurrentPromptCard(task: current)
                        .padding(.horizontal)
                        .padding(.top, 10)
                }

                if let next = pendingTasks.first {
                    NextPromptCard(task: next)
                        .padding(.horizontal)
                        .padding(.top, 6)
                }

                if currentTasks.isEmpty && pendingTasks.isEmpty {
                    AllCaughtUpCard()
                        .padding(.horizontal)
                        .padding(.top, 10)
                }

                // Today's Timeline Log
                VStack(alignment: .leading, spacing: 12) {
                    Text("Today's Timeline")
                        .font(.title3.weight(.black))
                        .foregroundStyle(.black)
                        .padding(.horizontal)
                        .padding(.top, 14)

                    let todayPrompts = store.dailyPrompts.filter {
                        Calendar.current.isDate($0.scheduledTime, inSameDayAs: Date.now)
                    }

                    ForEach(todayPrompts) { prompt in
                        TimelineRow(task: prompt)
                    }
                }

                Spacer(minLength: 40)
            }
            .padding(.top, 8)
        }
        .background(Color.healthBackground.ignoresSafeArea())
        .navigationTitle("Today")
        .navigationBarHidden(true)
        .onReceive(timer) { _ in
            store.updatePromptStates()
            stepManager.fetchTodaySteps()
        }
        .sheet(isPresented: $showDentalHub) {
            DentalHealthHubView()
        }
        .sheet(isPresented: $showStepTracker) {
            StepTrackerDetailView()
        }
        .sheet(isPresented: $showClinicalCareHub) {
            ClinicalCareHubView()
        }
    }
}

// MARK: - Header & Components

struct TodayHeaderView: View {
    let tasks: [PromptTask]
    let steps: Int
    let readinessScore: Int
    let dentalStreak: Int
    let bitBalance: Double
    let onStepTap: () -> Void
    let onClinicalTap: () -> Void
    let onDentalTap: () -> Void

    var body: some View {
        HStack(alignment: .center) {
            VStack(alignment: .leading, spacing: 2) {
                Text("Today")
                    .font(.system(size: 32, weight: .black, design: .rounded))
                    .foregroundStyle(.black)
                Text(Date.now.formatted(date: .complete, time: .omitted))
                    .font(.caption.weight(.bold))
                    .foregroundStyle(.secondary)
            }

            Spacer()

            HStack(spacing: 8) {
                // Calendar Sync Pill
                CalendarSyncHeaderButton(tasks: tasks)

                // Doctor & Clinical Care Dossier Pill
                Button(action: onClinicalTap) {
                    HStack(spacing: 3) {
                        Image(systemName: "stethoscope")
                            .font(.caption)
                            .foregroundStyle(Color.healthPurple)
                        Text("\(readinessScore)%")
                            .font(.caption.weight(.black))
                            .foregroundStyle(.black)
                    }
                    .padding(.horizontal, 8)
                    .padding(.vertical, 7)
                    .background(Color.white)
                    .clipShape(Capsule())
                    .shadow(color: Color.black.opacity(0.06), radius: 5, x: 0, y: 2)
                }

                // Step Tracker Pill (iPhone Motion Sensor)
                Button(action: onStepTap) {
                    HStack(spacing: 4) {
                        Image(systemName: "figure.walk")
                            .font(.caption)
                            .foregroundStyle(Color.healthTeal)
                        Text(steps >= 1000 ? String(format: "%.1fk", Double(steps) / 1000.0) : "\(steps)")
                            .font(.caption.weight(.black))
                            .foregroundStyle(.black)
                    }
                    .padding(.horizontal, 9)
                    .padding(.vertical, 7)
                    .background(Color.white)
                    .clipShape(Capsule())
                    .shadow(color: Color.black.opacity(0.06), radius: 5, x: 0, y: 2)
                }

                // Dental Health Hub Pill
                Button(action: onDentalTap) {
                    HStack(spacing: 4) {
                        Image(systemName: "mouth.fill")
                            .font(.caption)
                            .foregroundStyle(Color.healthTeal)
                        Text("Teeth")
                            .font(.caption.weight(.black))
                            .foregroundStyle(.black)
                        if dentalStreak > 0 {
                            Text("\(dentalStreak)d")
                                .font(.caption2.weight(.heavy))
                                .foregroundStyle(.orange)
                        }
                    }
                    .padding(.horizontal, 10)
                    .padding(.vertical, 7)
                    .background(Color.white)
                    .clipShape(Capsule())
                    .shadow(color: Color.black.opacity(0.06), radius: 5, x: 0, y: 2)
                }

                // BIT$ Balance Pill
                HStack(spacing: 5) {
                    Image(systemName: "diamond.fill")
                        .font(.caption)
                        .foregroundStyle(Color.healthTeal)
                    Text("\(String(format: "%.2f", bitBalance)) BIT$")
                        .font(.caption.weight(.black))
                        .foregroundStyle(.black)
                }
                .padding(.horizontal, 10)
                .padding(.vertical, 7)
                .background(Color.white)
                .clipShape(Capsule())
                .shadow(color: Color.black.opacity(0.06), radius: 5, x: 0, y: 2)
            }
        }
        .padding(.horizontal)
        .padding(.top, 10)
    }
}

// MARK: - Doctor Readiness Banner

struct DoctorReadinessTodayBanner: View {
    let score: Int
    let hasVision: Bool
    let dentalStreak: Int
    let onTap: () -> Void

    var body: some View {
        Button(action: onTap) {
            HStack(spacing: 12) {
                ZStack {
                    Circle()
                        .fill(Color.healthPurple.opacity(0.12))
                        .frame(width: 44, height: 44)
                    Image(systemName: "stethoscope")
                        .font(.title3)
                        .foregroundStyle(Color.healthPurple)
                }

                VStack(alignment: .leading, spacing: 2) {
                    HStack {
                        Text("Clinical Dossier & Family Doctor")
                            .font(.subheadline.weight(.black))
                            .foregroundStyle(.black)
                        Spacer()
                        Text("\(score)% Ready")
                            .font(.caption2.weight(.black))
                            .padding(.horizontal, 6)
                            .padding(.vertical, 2)
                            .background(Color.healthPurple.opacity(0.15))
                            .foregroundStyle(Color.healthPurple)
                            .clipShape(Capsule())
                    }

                    Text("Doctor Intake · Glasses / Optometry · Dentist Hub")
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }

                Image(systemName: "chevron.right")
                    .font(.caption.weight(.bold))
                    .foregroundStyle(.black)
            }
            .padding(14)
            .background(Color.white)
            .cornerRadius(16)
            .overlay(
                RoundedRectangle(cornerRadius: 16)
                    .stroke(Color.healthPurple.opacity(0.3), lineWidth: 1.5)
            )
        }
        .buttonStyle(.plain)
    }
}

// MARK: - Today Step Counter Card (No Watch Required)

struct TodayStepCounterCard: View {
    let steps: Int
    let goal: Int
    let progress: Double
    let miles: Double
    let calories: Int
    let isTrackingLive: Bool
    let onTap: () -> Void

    var body: some View {
        Button(action: onTap) {
            HealthPanel {
                VStack(alignment: .leading, spacing: 12) {
                    HStack {
                        HStack(spacing: 6) {
                            Image(systemName: "figure.walk")
                                .font(.caption.weight(.black))
                                .foregroundStyle(Color.healthTeal)
                            Text("IPHONE STEP TRACKER")
                                .font(.caption2.weight(.black))
                                .foregroundStyle(Color.healthTeal)
                        }

                        Spacer()

                        HStack(spacing: 4) {
                            Circle()
                                .fill(isTrackingLive ? Color.green : Color.orange)
                                .frame(width: 6, height: 6)
                            Text("No Watch Needed")
                                .font(.system(size: 10, weight: .bold))
                                .foregroundStyle(.secondary)
                        }
                        .padding(.horizontal, 8)
                        .padding(.vertical, 3)
                        .background(Color.healthPanelSoft)
                        .clipShape(Capsule())
                    }

                    HStack(alignment: .bottom) {
                        VStack(alignment: .leading, spacing: 2) {
                            HStack(alignment: .firstTextBaseline, spacing: 6) {
                                Text("\(steps)")
                                    .font(.system(size: 32, weight: .black, design: .rounded))
                                    .foregroundStyle(.black)
                                Text("/ \(goal) steps")
                                    .font(.subheadline.weight(.bold))
                                    .foregroundStyle(.secondary)
                            }
                        }

                        Spacer()

                        Text("\(Int(progress * 100))%")
                            .font(.headline.weight(.black))
                            .foregroundStyle(Color.healthTeal)
                    }

                    // Progress Bar
                    GeometryReader { geo in
                        ZStack(alignment: .leading) {
                            RoundedRectangle(cornerRadius: 6)
                                .fill(Color.healthPanelSoft)
                                .frame(height: 10)

                            RoundedRectangle(cornerRadius: 6)
                                .fill(
                                    LinearGradient(
                                        colors: [Color.healthTeal, Color.healthPurple],
                                        startPoint: .leading,
                                        endPoint: .trailing
                                    )
                                )
                                .frame(width: max(geo.size.width * CGFloat(min(progress, 1.0)), 6), height: 10)
                        }
                    }
                    .frame(height: 10)

                    // Stats summary
                    HStack {
                        HStack(spacing: 4) {
                            Image(systemName: "map.fill")
                                .font(.caption2)
                                .foregroundStyle(Color.healthTeal)
                            Text("\(String(format: "%.2f", miles)) mi")
                                .font(.caption.weight(.bold))
                                .foregroundStyle(.black)
                        }
                        Spacer()
                        HStack(spacing: 4) {
                            Image(systemName: "flame.fill")
                                .font(.caption2)
                                .foregroundStyle(.orange)
                            Text("\(calories) kcal")
                                .font(.caption.weight(.bold))
                                .foregroundStyle(.black)
                        }
                        Spacer()
                        HStack(spacing: 3) {
                            Text("View History")
                                .font(.caption2.weight(.bold))
                                .foregroundStyle(Color.healthTeal)
                            Image(systemName: "chevron.right")
                                .font(.system(size: 8, weight: .heavy))
                                .foregroundStyle(Color.healthTeal)
                        }
                    }
                    .padding(.top, 2)
                }
            }
        }
        .buttonStyle(.plain)
    }
}

struct CalendarSyncHeaderButton: View {
    let tasks: [PromptTask]
    @ObservedObject private var calendarManager = CalendarSyncManager.shared

    var body: some View {
        Button(action: {
            Task {
                _ = await calendarManager.requestAccessAndSync(tasks: tasks)
            }
        }) {
            HStack(spacing: 3) {
                if calendarManager.isSyncing {
                    ProgressView()
                        .scaleEffect(0.6)
                        .frame(width: 14, height: 14)
                } else {
                    Image(systemName: calendarManager.isAccessGranted ? "calendar.badge.checkmark" : "calendar")
                        .font(.caption)
                        .foregroundStyle(Color.healthPurple)
                }
            }
            .padding(.horizontal, 8)
            .padding(.vertical, 7)
            .background(Color.white)
            .clipShape(Capsule())
            .shadow(color: Color.black.opacity(0.06), radius: 5, x: 0, y: 2)
        }
    }
}

struct MemberSelectorScrollView: View {
    let members: [FamilyMember]
    @Binding var selectedID: String

    var body: some View {
        ScrollView(.horizontal, showsIndicators: false) {
            HStack(spacing: 12) {
                ForEach(members) { member in
                    Button(action: {
                        withAnimation { selectedID = member.id }
                    }) {
                        VStack {
                            ZStack {
                                Circle()
                                    .fill(selectedID == member.id ? member.accent.color : Color.healthPanelSoft)
                                    .frame(width: 50, height: 50)
                                Text(String(member.name.prefix(1)).uppercased())
                                    .font(.headline)
                                    .foregroundStyle(selectedID == member.id ? .black : .white)
                            }
                            Text(member.name)
                                .font(.caption.weight(.bold))
                                .foregroundStyle(.black)
                        }
                    }
                }
            }
            .padding(.horizontal)
        }
        .padding(.top, 4)
    }
}

struct AllCaughtUpCard: View {
    var body: some View {
        HealthPanel {
            VStack(spacing: 6) {
                Text("All caught up!")
                    .font(.title2.weight(.black))
                    .foregroundStyle(Color.healthTeal)
                Text("You have completed all prompts for now. Great job keeping on track!")
                    .font(.subheadline)
                    .multilineTextAlignment(.center)
                    .foregroundStyle(.black.opacity(0.7))
            }
            .frame(maxWidth: .infinity)
            .padding(.vertical, 14)
        }
    }
}

// MARK: - Current Prompt Card

struct CurrentPromptCard: View {
    @EnvironmentObject private var store: HealthStore
    let task: PromptTask

    @State private var inputValue: String = ""
    @State private var showCamera: Bool = false
    @State private var showRewardedAdFlow: Bool = false
    @State private var showTeethScanner: Bool = false

    var body: some View {
        HealthPanel {
            VStack(alignment: .leading, spacing: 14) {
                PromptTaskHeaderView(task: task)

                // Task Specific Input View
                taskInputSection

                // Rewarded Ad Option for Water Tasks
                if task.type == .water {
                    Button(action: {
                        showRewardedAdFlow = true
                    }) {
                        HStack(spacing: 8) {
                            Image(systemName: "sparkles")
                            Text("Drink 8 oz & Watch Ad (+0.01 BIT$)")
                                .font(.headline.weight(.black))
                        }
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 16)
                        .background(
                            LinearGradient(
                                colors: [Color.healthTeal, Color.healthPurple],
                                startPoint: .leading,
                                endPoint: .trailing
                            )
                        )
                        .foregroundStyle(.white)
                        .cornerRadius(14)
                        .shadow(color: Color.healthTeal.opacity(0.4), radius: 8, x: 0, y: 4)
                    }
                    .padding(.top, 12)
                    .sheet(isPresented: $showRewardedAdFlow) {
                        RewardedWaterAdFlowView(task: task)
                    }
                }

                // Standard Actions: Snooze & Log & Complete
                PromptCardActionButtons(
                    task: task,
                    inputValue: inputValue,
                    onSnooze: {
                        store.snoozePrompt(id: task.id)
                    },
                    onComplete: { val, text in
                        store.completePrompt(id: task.id, value: val, text: text)
                    }
                )

                // AI Vision Camera Scan
                Button(action: {
                    showCamera = true
                }) {
                    HStack {
                        Image(systemName: "camera.viewfinder")
                        Text("AI Vision Camera Scan")
                    }
                    .font(.subheadline.weight(.black))
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 13)
                    .background(Color.healthPanelSoft)
                    .foregroundStyle(Color.healthTeal)
                    .cornerRadius(12)
                }
                .padding(.top, 4)
                .sheet(isPresented: $showCamera) {
                    CameraVisionScannerView(task: task)
                }
            }
            .padding(6)
        }
        .overlay(
            RoundedRectangle(cornerRadius: 24)
                .stroke(Color.healthTeal.opacity(0.6), lineWidth: 2)
        )
        .shadow(color: Color.black.opacity(0.08), radius: 15, x: 0, y: 5)
        .onAppear {
            if task.type == .water {
                inputValue = "8"
            }
        }
    }

    @ViewBuilder
    private var taskInputSection: some View {
        switch task.type {
        case .water:
            WaterTaskInputSection(inputValue: $inputValue)
        case .hygiene:
            HygieneTaskInputSection(
                inputValue: $inputValue,
                task: task,
                showTeethScanner: $showTeethScanner
            )
        case .meal:
            MealTaskInputSection(inputValue: $inputValue)
        case .workout:
            WorkoutTaskInputSection(inputValue: $inputValue)
        case .herb:
            HerbTaskInputSection(inputValue: $inputValue)
        case .wake:
            WakeTaskInputSection(inputValue: $inputValue)
        case .transit:
            TransitTaskInputSection(inputValue: $inputValue, task: task)
        default:
            NotesTaskInputSection(inputValue: $inputValue)
        }
    }
}

// MARK: - Prompt Card Action Buttons

struct PromptCardActionButtons: View {
    let task: PromptTask
    let inputValue: String
    let onSnooze: () -> Void
    let onComplete: (Double?, String?) -> Void

    var body: some View {
        HStack(spacing: 12) {
            Button(action: onSnooze) {
                Text("Snooze 15m")
                    .font(.headline.weight(.bold))
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 14)
                    .background(Color.healthPanelSoft)
                    .foregroundStyle(.black)
                    .cornerRadius(14)
            }

            Button(action: {
                let val = Double(inputValue)
                let text = inputValue.isEmpty ? nil : "Logged: \(inputValue)"
                onComplete(val, text)
            }) {
                Text("Log & Complete")
                    .font(.headline.weight(.black))
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 14)
                    .background(Color.healthTeal)
                    .foregroundStyle(.white)
                    .cornerRadius(14)
                    .shadow(color: Color.healthTeal.opacity(0.35), radius: 6, x: 0, y: 3)
            }
        }
        .padding(.top, 8)
    }
}

// MARK: - Prompt Task Header

struct PromptTaskHeaderView: View {
    let task: PromptTask

    var body: some View {
        HStack(alignment: .top) {
            VStack(alignment: .leading, spacing: 6) {
                HStack(spacing: 8) {
                    HealthEyebrow(text: "CURRENT ACTION")
                    if task.type == .water {
                        HStack(spacing: 4) {
                            Image(systemName: "sparkles")
                            Text("+0.01 BIT$")
                        }
                        .font(.caption2.weight(.black))
                        .padding(.horizontal, 6)
                        .padding(.vertical, 2)
                        .background(Color.healthTeal.opacity(0.15))
                        .foregroundStyle(Color.healthTeal)
                        .clipShape(Capsule())
                    } else if task.type == .hygiene {
                        HStack(spacing: 4) {
                            Image(systemName: "mouth.fill")
                            Text("Dental ML")
                        }
                        .font(.caption2.weight(.black))
                        .padding(.horizontal, 6)
                        .padding(.vertical, 2)
                        .background(Color.healthTeal.opacity(0.15))
                        .foregroundStyle(Color.healthTeal)
                        .clipShape(Capsule())
                    }
                }

                Text(task.title)
                    .font(.system(size: 28, weight: .black, design: .rounded))
                    .foregroundStyle(.black)

                Text(task.subtitle)
                    .font(.subheadline.weight(.bold))
                    .foregroundStyle(.black.opacity(0.75))
            }
            Spacer()
            Text(task.scheduledTime.formatted(date: .omitted, time: .shortened))
                .font(.subheadline.weight(.heavy))
                .padding(.horizontal, 12)
                .padding(.vertical, 8)
                .background(Color.healthTeal.opacity(0.15))
                .foregroundStyle(Color.healthTeal)
                .clipShape(Capsule())
        }
    }
}

// MARK: - Task Input Sections

struct WaterTaskInputSection: View {
    @Binding var inputValue: String

    var body: some View {
        VStack(alignment: .leading, spacing: 8) {
            HStack {
                TextField("8", text: $inputValue)
                    .keyboardType(.decimalPad)
                    .font(.title2.weight(.bold))
                    .padding(14)
                    .background(Color.healthPanelSoft)
                    .cornerRadius(12)
                    .foregroundStyle(.black)
                Text("oz")
                    .font(.title3.weight(.black))
                    .foregroundStyle(.black)
            }

            // 32 oz Gatorade Bottle Quick Chips
            HStack(spacing: 8) {
                ForEach(["8", "16", "24", "32"], id: \.self) { oz in
                    Button(action: {
                        inputValue = oz
                    }) {
                        Text("\(oz) oz" + (oz == "32" ? " (Full)" : (oz == "16" ? " (½)" : "")))
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .background(inputValue == oz ? Color.healthTeal : Color.healthPanelSoft)
                            .foregroundStyle(inputValue == oz ? .white : .black)
                            .cornerRadius(8)
                    }
                }
            }
        }
        .padding(.top, 8)
    }
}

struct HygieneTaskInputSection: View {
    @Binding var inputValue: String
    let task: PromptTask
    @Binding var showTeethScanner: Bool

    var body: some View {
        VStack(alignment: .leading, spacing: 8) {
            Button(action: {
                showTeethScanner = true
            }) {
                HStack(spacing: 8) {
                    Image(systemName: "mouth.fill")
                        .font(.headline)
                    Text("Track Teeth Photo with ML Kit")
                        .font(.headline.weight(.black))
                }
                .frame(maxWidth: .infinity)
                .padding(.vertical, 16)
                .background(
                    LinearGradient(
                        colors: [Color.healthTeal, Color.healthPurple],
                        startPoint: .leading,
                        endPoint: .trailing
                    )
                )
                .foregroundStyle(.white)
                .cornerRadius(14)
                .shadow(color: Color.healthTeal.opacity(0.4), radius: 8, x: 0, y: 4)
            }
            .padding(.top, 4)
            .sheet(isPresented: $showTeethScanner) {
                let isMorning = task.scheduledTime < Calendar.current.date(bySettingHour: 12, minute: 0, second: 0, of: Date.now)!
                TeethVisionScannerView(
                    initialSessionType: isMorning ? .morning : .evening,
                    taskIDToComplete: task.id
                )
            }

            TextField("Hygiene notes (e.g. Brushed 2m, flossed, mouthwash)", text: $inputValue)
                .font(.subheadline.weight(.bold))
                .padding(14)
                .background(Color.healthPanelSoft)
                .cornerRadius(12)
                .foregroundStyle(.black)
        }
        .padding(.top, 8)
    }
}

struct MealTaskInputSection: View {
    @Binding var inputValue: String

    var body: some View {
        VStack(alignment: .leading, spacing: 8) {
            TextField("Meal details (e.g. Dinner, chicken, salad)", text: $inputValue)
                .font(.subheadline.weight(.bold))
                .padding(14)
                .background(Color.healthPanelSoft)
                .cornerRadius(12)
                .foregroundStyle(.black)

            HStack(spacing: 8) {
                ForEach(["Balanced Meal", "High Protein", "Home Cooked"], id: \.self) { tag in
                    Button(action: {
                        inputValue = tag
                    }) {
                        Text(tag)
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .background(inputValue == tag ? Color.healthTeal : Color.healthPanelSoft)
                            .foregroundStyle(inputValue == tag ? .white : .black)
                            .cornerRadius(8)
                    }
                }
            }
        }
        .padding(.top, 8)
    }
}

struct WorkoutTaskInputSection: View {
    @Binding var inputValue: String

    var body: some View {
        VStack(alignment: .leading, spacing: 8) {
            TextField("Workout details (e.g. Chest & triceps, 45m)", text: $inputValue)
                .font(.subheadline.weight(.bold))
                .padding(14)
                .background(Color.healthPanelSoft)
                .cornerRadius(12)
                .foregroundStyle(.black)

            HStack(spacing: 8) {
                ForEach(["Strength Training", "Cardio Sprint", "Full Body"], id: \.self) { tag in
                    Button(action: {
                        inputValue = tag
                    }) {
                        Text(tag)
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .background(inputValue == tag ? Color.healthTeal : Color.healthPanelSoft)
                            .foregroundStyle(inputValue == tag ? .white : .black)
                            .cornerRadius(8)
                    }
                }
            }
        }
        .padding(.top, 8)
    }
}

struct HerbTaskInputSection: View {
    @Binding var inputValue: String

    var body: some View {
        HStack {
            TextField("Grams", text: $inputValue)
                .keyboardType(.decimalPad)
                .font(.title2.weight(.bold))
                .padding(14)
                .background(Color.healthPanelSoft)
                .cornerRadius(12)
                .foregroundStyle(.black)
            Text("g")
                .font(.title3.weight(.black))
                .foregroundStyle(.black)
        }
        .padding(.top, 8)
    }
}

struct WakeTaskInputSection: View {
    @Binding var inputValue: String

    var body: some View {
        VStack(alignment: .leading, spacing: 10) {
            // Daily Breath Verse of the Day Card
            VStack(alignment: .leading, spacing: 8) {
                HStack(spacing: 6) {
                    Image(systemName: "book.closed.fill")
                        .foregroundStyle(Color.healthPurple)
                    Text("DAILY BREATH · VERSE OF THE DAY")
                        .font(.caption2.weight(.black))
                        .foregroundStyle(Color.healthPurple)
                    Spacer()
                    Text("5:45 AM Alarm")
                        .font(.caption2.weight(.bold))
                        .padding(.horizontal, 8)
                        .padding(.vertical, 3)
                        .background(Color.healthPurple.opacity(0.12))
                        .foregroundStyle(Color.healthPurple)
                        .clipShape(Capsule())
                }

                Text("“You will keep in perfect peace those whose minds are steadfast, because they trust in you.”")
                    .font(.subheadline.weight(.bold).italic())
                    .foregroundStyle(.black)
                    .lineSpacing(3)
                    .padding(.vertical, 2)

                HStack {
                    Text("Peace & Prayer Reflection")
                        .font(.caption2.weight(.semibold))
                        .foregroundStyle(.secondary)
                    Spacer()
                    Text("— Isaiah 26:3 (NIV)")
                        .font(.caption.weight(.black))
                        .foregroundStyle(Color.healthTeal)
                }
            }
            .padding(14)
            .background(Color.white)
            .cornerRadius(14)
            .overlay(
                RoundedRectangle(cornerRadius: 14)
                    .stroke(Color.healthPurple.opacity(0.35), lineWidth: 1.5)
            )

            HStack {
                TextField("Morning prayer notes or wake time", text: $inputValue)
                    .font(.subheadline.weight(.bold))
                    .padding(14)
                    .background(Color.healthPanelSoft)
                    .cornerRadius(12)
                    .foregroundStyle(.black)
            }
        }
        .padding(.top, 8)
    }
}

struct TransitTaskInputSection: View {
    @Binding var inputValue: String
    let task: PromptTask

    var body: some View {
        VStack(alignment: .leading, spacing: 10) {
            HStack(spacing: 10) {
                ZStack {
                    Circle()
                        .fill(Color.healthTeal.opacity(0.15))
                        .frame(width: 40, height: 40)
                    Image(systemName: "bus.fill")
                        .font(.headline)
                        .foregroundStyle(Color.healthTeal)
                }

                VStack(alignment: .leading, spacing: 2) {
                    Text("VIU ⇄ 19 Nicol St Transit")
                        .font(.caption.weight(.black))
                        .foregroundStyle(Color.healthTeal)
                    Text(task.scheduledTime.formatted(date: .omitted, time: .shortened) == "4:00 PM" ? "Catch #40 Bus at VIU Exchange to arrive home for 4:30 PM." : "Catch bus on time to keep your daily rhythm.")
                        .font(.caption.weight(.semibold))
                        .foregroundStyle(.secondary)
                }
            }
            .padding(12)
            .background(Color.white)
            .cornerRadius(12)
            .overlay(
                RoundedRectangle(cornerRadius: 12)
                    .stroke(Color.healthTeal.opacity(0.25), lineWidth: 1)
            )

            TextField("Bus notes (e.g. On the #40, arrived 4:25 PM)", text: $inputValue)
                .font(.subheadline.weight(.bold))
                .padding(14)
                .background(Color.healthPanelSoft)
                .cornerRadius(12)
                .foregroundStyle(.black)
        }
        .padding(.top, 8)
    }
}

struct NotesTaskInputSection: View {
    @Binding var inputValue: String

    var body: some View {
        TextField("Notes (optional)", text: $inputValue)
            .font(.subheadline.weight(.bold))
            .padding(14)
            .background(Color.healthPanelSoft)
            .cornerRadius(12)
            .foregroundStyle(.black)
            .padding(.top, 8)
    }
}

// MARK: - Next Prompt Card

struct NextPromptCard: View {
    let task: PromptTask

    var body: some View {
        HealthPanel {
            HStack {
                VStack(alignment: .leading, spacing: 4) {
                    HealthEyebrow(text: "UP NEXT")

                    Text(task.title)
                        .font(.headline.weight(.black))
                        .foregroundStyle(.black)

                    Text(task.subtitle)
                        .font(.caption.weight(.semibold))
                        .foregroundStyle(.black.opacity(0.7))
                }
                Spacer()
                Text(task.scheduledTime.formatted(date: .omitted, time: .shortened))
                    .font(.caption.weight(.heavy))
                    .padding(.horizontal, 10)
                    .padding(.vertical, 5)
                    .background(Color.healthPanelSoft)
                    .foregroundStyle(.black)
                    .clipShape(Capsule())
            }
        }
    }
}

// MARK: - Timeline Row

struct TimelineRow: View {
    let task: PromptTask

    var color: Color {
        switch task.state {
        case .completed: return .green
        case .missed: return .red
        case .current: return .healthTeal
        case .snoozed: return .orange
        case .pending: return .gray
        }
    }

    var body: some View {
        HStack(alignment: .top, spacing: 16) {
            // Time column
            Text(task.scheduledTime.formatted(date: .omitted, time: .shortened))
                .font(.caption2.weight(.black))
                .foregroundStyle(.black)
                .frame(width: 55, alignment: .trailing)
                .padding(.top, 4)

            // Timeline line & dot
            VStack(spacing: 0) {
                Circle()
                    .fill(color)
                    .frame(width: 10, height: 10)
                    .padding(.top, 6)

                Rectangle()
                    .fill(Color.black.opacity(0.12))
                    .frame(width: 2)
            }

            // Content
            VStack(alignment: .leading, spacing: 4) {
                Text(task.title)
                    .font(.subheadline.weight(.black))
                    .foregroundStyle(.black)

                Text(task.subtitle)
                    .font(.caption2.weight(.medium))
                    .foregroundStyle(.secondary)

                if let val = task.loggedText {
                    Text(val)
                        .font(.caption.weight(.semibold))
                        .foregroundStyle(color)
                }

                if task.state == .missed {
                    Text("Missed")
                        .font(.caption2.weight(.black))
                        .foregroundStyle(.red)
                } else if task.state == .snoozed {
                    Text("Snoozed")
                        .font(.caption2.weight(.black))
                        .foregroundStyle(.orange)
                }
            }
            .padding(.bottom, 20)

            Spacer()
        }
        .padding(.horizontal)
    }
}
