import SwiftUI

struct StepTrackerDetailView: View {
    @Environment(\.dismiss) private var dismiss
    @EnvironmentObject private var store: HealthStore
    @ObservedObject private var stepManager = StepTrackerManager.shared

    @State private var showingManualEntrySheet: Bool = false
    @State private var manualStepsInput: String = ""

    private var healthStatsSummary: String {
        var summary = "=== BEYOND HEALTH - IPHONE MOTION STATS ===\n"
        summary += "Date: \(Date.now.formatted(date: .long, time: .shortened))\n"
        summary += "Device: iPhone Internal Motion Sensor (CoreMotion Pedometer)\n"
        summary += "• Today's Steps: \(stepManager.todaySteps) / \(stepManager.dailyStepGoal) steps (\(Int(stepManager.goalProgress * 100))% of goal)\n"
        summary += "• Active Distance: \(String(format: "%.2f", stepManager.todayDistanceMiles)) miles\n"
        summary += "• Caloric Burn: \(stepManager.todayCaloriesEstimated) kcal\n"
        summary += "• Floors Climbed: \(stepManager.todayFloors) flights\n\n"
        summary += "--- 7-DAY WALKING HISTORY ---\n"
        for rec in stepManager.pastWeekSteps {
            summary += "• \(rec.date.formatted(date: .abbreviated, time: .omitted)): \(rec.stepCount) steps (\(String(format: "%.2f", rec.distanceMiles)) mi)\n"
        }
        summary += "\nTracked with Beyond Health. Zero smartwatch needed.\n"
        return summary
    }

    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 18) {
                    // Header Status
                    StepTrackerTopHeader(
                        permissionStatus: stepManager.permissionStatus,
                        isTrackingLive: stepManager.isTrackingLive
                    )

                    // Hero Circular Progress Card
                    StepHeroProgressCard(
                        steps: stepManager.todaySteps,
                        goal: stepManager.dailyStepGoal,
                        progress: stepManager.goalProgress,
                        miles: stepManager.todayDistanceMiles,
                        calories: stepManager.todayCaloriesEstimated,
                        floors: stepManager.todayFloors
                    )

                    // 7-Day History Chart
                    StepWeeklyHistoryCard(
                        records: stepManager.pastWeekSteps,
                        goal: stepManager.dailyStepGoal
                    )

                    // Step Goal Selection Card
                    StepGoalSelectorCard(
                        currentGoal: stepManager.dailyStepGoal,
                        onSelectGoal: { newGoal in
                            stepManager.dailyStepGoal = newGoal
                        }
                    )

                    // BIT$ Milestone Rewards Card
                    StepRewardsMilestoneCard(
                        currentSteps: stepManager.todaySteps,
                        rewardedMilestones: stepManager.rewardedMilestones
                    )

                    // "No Watch Required" Information Banner
                    NoWatchInfoCard()

                    // Share Pedometer Health Stats Card
                    ShareStepStatsCard(summary: healthStatsSummary)

                    // Manual Adjustment Button
                    Button(action: {
                        showingManualEntrySheet = true
                    }) {
                        HStack {
                            Image(systemName: "plus.circle.fill")
                            Text("Manually Add Steps (e.g. Treadmill / Desk)")
                        }
                        .font(.subheadline.weight(.bold))
                        .foregroundStyle(Color.healthTeal)
                        .padding(.vertical, 10)
                    }

                    Spacer(minLength: 30)
                }
                .padding(.top, 12)
            }
            .background(Color.healthBackground.ignoresSafeArea())
            .navigationTitle("iPhone Step Tracker")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Close") { dismiss() }
                }
                ToolbarItem(placement: .primaryAction) {
                    Button(action: {
                        stepManager.fetchTodaySteps()
                        stepManager.fetchPastWeekSteps()
                    }) {
                        Image(systemName: "arrow.clockwise")
                            .font(.caption.weight(.bold))
                    }
                }
            }
            .sheet(isPresented: $showingManualEntrySheet) {
                ManualStepEntrySheet(
                    input: $manualStepsInput,
                    onSave: { count in
                        stepManager.addManualSteps(count: count)
                        stepManager.checkMilestoneRewards(healthStore: store)
                    }
                )
            }
            .onAppear {
                stepManager.fetchTodaySteps()
                stepManager.fetchPastWeekSteps()
                stepManager.checkMilestoneRewards(healthStore: store)
            }
        }
    }
}

// MARK: - Top Header

struct StepTrackerTopHeader: View {
    let permissionStatus: String
    let isTrackingLive: Bool

    var body: some View {
        HStack {
            VStack(alignment: .leading, spacing: 2) {
                Text("Daily Steps & Movement")
                    .font(.title2.weight(.black))
                    .foregroundStyle(.black)
                HStack(spacing: 6) {
                    Circle()
                        .fill(isTrackingLive ? Color.green : Color.orange)
                        .frame(width: 8, height: 8)
                    Text(isTrackingLive ? "iPhone Motion Sensor Active" : permissionStatus)
                        .font(.caption.weight(.semibold))
                        .foregroundStyle(.secondary)
                }
            }
            Spacer()
            ZStack {
                Circle()
                    .fill(Color.healthTeal.opacity(0.12))
                    .frame(width: 48, height: 48)
                Image(systemName: "figure.walk")
                    .font(.title3)
                    .foregroundStyle(Color.healthTeal)
            }
        }
        .padding(.horizontal)
    }
}

// MARK: - Hero Progress Card

struct StepHeroProgressCard: View {
    let steps: Int
    let goal: Int
    let progress: Double
    let miles: Double
    let calories: Int
    let floors: Int

    var body: some View {
        VStack(spacing: 18) {
            ZStack {
                // Background Track
                Circle()
                    .stroke(Color.healthPanelSoft, lineWidth: 16)
                    .frame(width: 200, height: 200)

                // Animated Progress Ring
                Circle()
                    .trim(from: 0, to: CGFloat(min(progress, 1.0)))
                    .stroke(
                        LinearGradient(
                            colors: [Color.healthTeal, Color.healthPurple],
                            startPoint: .topLeading,
                            endPoint: .bottomTrailing
                        ),
                        style: StrokeStyle(lineWidth: 16, lineCap: .round)
                    )
                    .frame(width: 200, height: 200)
                    .rotationEffect(.degrees(-90))
                    .animation(.spring(response: 0.8, dampingFraction: 0.7), value: progress)

                // Center Step Text
                VStack(spacing: 4) {
                    Text("\(steps)")
                        .font(.system(size: 40, weight: .black, design: .rounded))
                        .foregroundStyle(.black)

                    Text("of \(goal) steps")
                        .font(.caption.weight(.bold))
                        .foregroundStyle(.secondary)

                    Text("\(Int(progress * 100))%")
                        .font(.caption2.weight(.heavy))
                        .padding(.horizontal, 8)
                        .padding(.vertical, 3)
                        .background(Color.healthTeal.opacity(0.15))
                        .foregroundStyle(Color.healthTeal)
                        .clipShape(Capsule())
                }
            }
            .padding(.top, 8)

            // Stat Chips Row
            HStack(spacing: 12) {
                StepStatChip(
                    icon: "map.fill",
                    color: Color.healthTeal,
                    value: String(format: "%.2f", miles),
                    unit: "miles"
                )

                StepStatChip(
                    icon: "flame.fill",
                    color: Color.orange,
                    value: "\(calories)",
                    unit: "kcal"
                )

                StepStatChip(
                    icon: "stairs",
                    color: Color.healthPurple,
                    value: "\(floors)",
                    unit: "floors"
                )
            }
        }
        .padding(20)
        .background(Color.white)
        .cornerRadius(22)
        .overlay(
            RoundedRectangle(cornerRadius: 22)
                .stroke(Color.black.opacity(0.12), lineWidth: 1)
        )
        .padding(.horizontal)
    }
}

struct StepStatChip: View {
    let icon: String
    let color: Color
    let value: String
    let unit: String

    var body: some View {
        VStack(spacing: 4) {
            Image(systemName: icon)
                .font(.caption)
                .foregroundStyle(color)
            Text(value)
                .font(.headline.weight(.black))
                .foregroundStyle(.black)
            Text(unit)
                .font(.caption2.weight(.bold))
                .foregroundStyle(.secondary)
        }
        .frame(maxWidth: .infinity)
        .padding(.vertical, 10)
        .background(Color.healthPanelSoft.opacity(0.5))
        .cornerRadius(12)
    }
}

// MARK: - 7-Day History Card

struct StepWeeklyHistoryCard: View {
    let records: [DailyStepRecord]
    let goal: Int

    var maxStepsInWeek: Int {
        let maxRecorded = records.map(\.steps).max() ?? 8000
        return max(maxRecorded, goal, 8000)
    }

    var body: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack {
                Text("PAST 7 DAYS ACTIVITY")
                    .font(.caption2.weight(.black))
                    .foregroundStyle(Color.healthTeal)
                Spacer()
                Text("Goal: \(goal)")
                    .font(.caption2.weight(.bold))
                    .foregroundStyle(.secondary)
            }

            if records.isEmpty {
                Text("Analyzing motion history...")
                    .font(.subheadline)
                    .foregroundStyle(.secondary)
                    .frame(maxWidth: .infinity, alignment: .center)
                    .padding(.vertical, 20)
            } else {
                HStack(alignment: .bottom, spacing: 10) {
                    ForEach(records) { rec in
                        VStack(spacing: 6) {
                            Text("\(rec.steps)")
                                .font(.system(size: 9, weight: .bold))
                                .foregroundStyle(.secondary)
                                .rotationEffect(.degrees(-35))
                                .frame(height: 20)

                            ZStack(alignment: .bottom) {
                                RoundedRectangle(cornerRadius: 6)
                                    .fill(Color.healthPanelSoft)
                                    .frame(width: 28, height: 110)

                                let barHeight = min(CGFloat(rec.steps) / CGFloat(maxStepsInWeek) * 110.0, 110.0)
                                RoundedRectangle(cornerRadius: 6)
                                    .fill(
                                        rec.steps >= goal
                                            ? Color.healthTeal
                                            : Color.healthPurple.opacity(0.7)
                                    )
                                    .frame(width: 28, height: max(barHeight, 4))
                            }

                            Text(rec.dayLabel)
                                .font(.caption2.weight(.heavy))
                                .foregroundStyle(rec.dayLabel == "Today" ? Color.healthTeal : .black)
                        }
                        .frame(maxWidth: .infinity)
                    }
                }
                .padding(.top, 4)
            }
        }
        .padding(18)
        .background(Color.white)
        .cornerRadius(18)
        .overlay(
            RoundedRectangle(cornerRadius: 18)
                .stroke(Color.black.opacity(0.12), lineWidth: 1)
        )
        .padding(.horizontal)
    }
}

// MARK: - Goal Selector Card

struct StepGoalSelectorCard: View {
    let currentGoal: Int
    let onSelectGoal: (Int) -> Void

    let goals = [5000, 8000, 10000, 12000]

    var body: some View {
        VStack(alignment: .leading, spacing: 10) {
            Text("SET DAILY STEP GOAL")
                .font(.caption2.weight(.black))
                .foregroundStyle(Color.healthPurple)

            HStack(spacing: 8) {
                ForEach(goals, id: \.self) { g in
                    let isSelected = currentGoal == g
                    Button(action: {
                        onSelectGoal(g)
                    }) {
                        VStack(spacing: 2) {
                            Text("\(g / 1000)k")
                                .font(.headline.weight(.black))
                            Text("steps")
                                .font(.caption2.weight(.bold))
                        }
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 10)
                        .background(isSelected ? Color.healthPurple : Color.healthPanelSoft)
                        .foregroundStyle(isSelected ? .white : .black)
                        .cornerRadius(12)
                    }
                }
            }
        }
        .padding(18)
        .background(Color.white)
        .cornerRadius(18)
        .overlay(
            RoundedRectangle(cornerRadius: 18)
                .stroke(Color.black.opacity(0.12), lineWidth: 1)
        )
        .padding(.horizontal)
    }
}

// MARK: - Milestone Rewards Card

struct StepRewardsMilestoneCard: View {
    let currentSteps: Int
    let rewardedMilestones: Set<Int>

    var body: some View {
        VStack(alignment: .leading, spacing: 10) {
            HStack {
                Text("BIT$ STEP REWARDS")
                    .font(.caption2.weight(.black))
                    .foregroundStyle(Color.healthTeal)
                Spacer()
                Image(systemName: "sparkles")
                    .foregroundStyle(Color.healthTeal)
            }

            VStack(spacing: 8) {
                StepRewardRow(
                    title: "5,000 Steps Daily Active",
                    reward: "+0.05 BIT$",
                    isUnlocked: currentSteps >= 5000,
                    isClaimed: rewardedMilestones.contains(5000)
                )

                Divider()

                StepRewardRow(
                    title: "10,000 Steps Master Milestone",
                    reward: "+0.10 BIT$",
                    isUnlocked: currentSteps >= 10000,
                    isClaimed: rewardedMilestones.contains(10000)
                )
            }
        }
        .padding(18)
        .background(Color.white)
        .cornerRadius(18)
        .overlay(
            RoundedRectangle(cornerRadius: 18)
                .stroke(Color.healthTeal.opacity(0.3), lineWidth: 1)
        )
        .padding(.horizontal)
    }
}

struct StepRewardRow: View {
    let title: String
    let reward: String
    let isUnlocked: Bool
    let isClaimed: Bool

    var body: some View {
        HStack {
            Image(systemName: isUnlocked ? "checkmark.seal.fill" : "circle")
                .foregroundStyle(isUnlocked ? Color.healthTeal : .secondary)

            VStack(alignment: .leading, spacing: 2) {
                Text(title)
                    .font(.subheadline.weight(.bold))
                    .foregroundStyle(.black)
                Text(isClaimed ? "Rewarded & added to wallet" : (isUnlocked ? "Unlocked today!" : "In progress"))
                    .font(.caption2)
                    .foregroundStyle(.secondary)
            }

            Spacer()

            Text(reward)
                .font(.caption.weight(.black))
                .padding(.horizontal, 10)
                .padding(.vertical, 5)
                .background(isUnlocked ? Color.healthTeal.opacity(0.15) : Color.healthPanelSoft)
                .foregroundStyle(isUnlocked ? Color.healthTeal : .secondary)
                .clipShape(Capsule())
        }
    }
}

// MARK: - No Watch Info Card

struct NoWatchInfoCard: View {
    var body: some View {
        HStack(spacing: 14) {
            ZStack {
                Circle()
                    .fill(Color.healthPurple.opacity(0.12))
                    .frame(width: 44, height: 44)
                Image(systemName: "iphone.gen3")
                    .font(.title3)
                    .foregroundStyle(Color.healthPurple)
            }

            VStack(alignment: .leading, spacing: 3) {
                Text("No Apple Watch Needed")
                    .font(.subheadline.weight(.black))
                    .foregroundStyle(.black)
                Text("Your steps, distance, and stairs are tracked directly by your iPhone's internal motion coprocessor (CoreMotion). Just keep your phone in your pocket or hand while walking.")
                    .font(.caption)
                    .foregroundStyle(.secondary)
                    .lineSpacing(2)
            }
        }
        .padding(16)
        .background(Color.white)
        .cornerRadius(16)
        .overlay(
            RoundedRectangle(cornerRadius: 16)
                .stroke(Color.healthPurple.opacity(0.25), lineWidth: 1)
        )
        .padding(.horizontal)
    }
}

// MARK: - Share Step Stats Card

struct ShareStepStatsCard: View {
    let summary: String
    @State private var showCopied: Bool = false

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {
            HStack {
                Label("SHARE IPHONE HEALTH STATS", systemImage: "figure.walk.motion")
                    .font(.caption2.weight(.black))
                    .foregroundStyle(Color.healthTeal)
                Spacer()
            }

            Text("Share your daily walking baseline, calories, and 7-day pedometer history with your doctor or friends.")
                .font(.caption)
                .foregroundStyle(.secondary)

            HStack(spacing: 10) {
                Button(action: {
                    ShareSheetBridge.share(text: summary)
                }) {
                    HStack(spacing: 6) {
                        Image(systemName: "square.and.arrow.up.fill")
                        Text("Share Stats")
                    }
                    .font(.subheadline.weight(.bold))
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 12)
                    .background(Color.healthTeal)
                    .foregroundStyle(.white)
                    .cornerRadius(12)
                    .shadow(color: Color.healthTeal.opacity(0.3), radius: 5, y: 2)
                }

                Button(action: {
                    ShareSheetBridge.copyToClipboard(text: summary)
                    showCopied = true
                    DispatchQueue.main.asyncAfter(deadline: .now() + 2.5) {
                        showCopied = false
                    }
                }) {
                    HStack(spacing: 6) {
                        Image(systemName: showCopied ? "checkmark.circle.fill" : "doc.on.doc.fill")
                        Text(showCopied ? "Copied!" : "Copy Stats")
                    }
                    .font(.subheadline.weight(.bold))
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 12)
                    .background(showCopied ? Color.green : Color.healthPurple.opacity(0.12))
                    .foregroundStyle(showCopied ? .white : Color.healthPurple)
                    .cornerRadius(12)
                }
            }
        }
        .padding(16)
        .background(Color.white)
        .cornerRadius(16)
        .overlay(
            RoundedRectangle(cornerRadius: 16)
                .stroke(Color.healthTeal.opacity(0.25), lineWidth: 1)
        )
        .padding(.horizontal)
    }
}

// MARK: - Manual Step Entry Sheet

struct ManualStepEntrySheet: View {
    @Binding var input: String
    let onSave: (Int) -> Void
    @Environment(\.dismiss) private var dismiss

    var body: some View {
        NavigationStack {
            VStack(spacing: 20) {
                Text("Enter steps walked while phone was stationary (e.g. on treadmill or desk).")
                    .font(.subheadline)
                    .foregroundStyle(.secondary)
                    .multilineTextAlignment(.center)
                    .padding(.top, 10)

                TextField("e.g. 2500", text: $input)
                    .keyboardType(.numberPad)
                    .font(.system(size: 32, weight: .black, design: .rounded))
                    .multilineTextAlignment(.center)
                    .padding(16)
                    .background(Color.healthPanelSoft)
                    .cornerRadius(16)
                    .padding(.horizontal, 40)

                Button(action: {
                    if let val = Int(input), val > 0 {
                        onSave(val)
                        dismiss()
                    }
                }) {
                    Text("Add Steps")
                        .font(.headline.weight(.black))
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 14)
                        .background(Color.healthTeal)
                        .foregroundStyle(.white)
                        .cornerRadius(14)
                }
                .padding(.horizontal, 40)
                .disabled(Int(input) == nil || (Int(input) ?? 0) <= 0)

                Spacer()
            }
            .padding()
            .navigationTitle("Add Manual Steps")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel") { dismiss() }
                }
            }
        }
        .presentationDetents([.height(280)])
    }
}
