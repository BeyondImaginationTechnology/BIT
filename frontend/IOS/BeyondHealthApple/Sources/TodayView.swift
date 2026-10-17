import SwiftUI
import Combine

struct TodayView: View {
    @EnvironmentObject private var store: HealthStore
    @State private var showingBreathingSheet = false
    @State private var showingWorkoutSheet = false
    @State private var showingCheckinSheet = false
    @State private var showingBedtimeConfirm = false

    var body: some View {
        HealthScreen(title: "Today") {
            FamilySwitcher()

            // Header summary
            HealthPanel {
                HealthEyebrow(text: store.selectedMember.name)
                Text(Date.now.fullDayText)
                    .font(.title2.weight(.black))
                    .foregroundStyle(.white)
                Text("Mind, body & family daily health companion.")
                    .foregroundStyle(.secondary)

                HStack(spacing: 10) {
                    StatTile(title: "Entries", value: "\(store.selectedDayEntries.count)")
                    StatTile(title: "Routines", value: "\(Int(store.completionRatio * 100))%")
                    StatTile(title: "Meds Status", value: store.allMedsTakenToday ? "✓ All Taken" : "Pending")
                }
            }

            // Daily Check-in Card (Mood, Energy, Stress, Sleep)
            HealthPanel {
                HStack {
                    VStack(alignment: .leading, spacing: 4) {
                        HealthEyebrow(text: "Daily Reflection")
                        if let checkin = store.checkin(on: store.selectedDate, memberID: store.selectedMemberID) {
                            Text("Feeling \(checkin.mood)")
                                .font(.title3.weight(.bold))
                                .foregroundStyle(Color.healthGold)
                            Text("Energy: \(checkin.energy)/5 · Stress: \(checkin.stress)/5 · Sleep: \(checkin.sleepRating)/5")
                                .font(.subheadline)
                                .foregroundStyle(.secondary)
                        } else {
                            Text("How are you arriving?")
                                .font(.title3.weight(.bold))
                                .foregroundStyle(.white)
                            Text("Record your mood, energy, stress, and sleep rating.")
                                .font(.subheadline)
                                .foregroundStyle(.secondary)
                        }
                    }
                    Spacer()
                    Button {
                        showingCheckinSheet = true
                    } label: {
                        Text(store.checkin(on: store.selectedDate, memberID: store.selectedMemberID) != nil ? "Edit" : "Check in")
                            .font(.subheadline.weight(.bold))
                            .padding(.horizontal, 14)
                            .padding(.vertical, 8)
                            .background(Color.healthTeal, in: Capsule())
                            .foregroundStyle(.black)
                    }
                }
            }

            // Quick Actions: Going to Sleep, Brushing Teeth, Box Breathing
            HealthPanel {
                HealthEyebrow(text: "Daily Essentials")
                
                // Water Tracker
                let water = store.waterState(on: store.selectedDate, memberID: store.selectedMemberID)
                VStack(alignment: .leading, spacing: 8) {
                    HStack {
                        Label("Hydration Tracker", systemImage: "drop.fill")
                            .font(.subheadline.weight(.bold))
                            .foregroundStyle(Color.healthSky)
                        Spacer()
                        Text("\(water.total) glasses (\(water.dayGlasses) day · \(water.overnightGlasses) night)")
                            .font(.caption.weight(.semibold))
                            .foregroundStyle(.secondary)
                    }
                    HStack(spacing: 8) {
                        Button {
                            store.addWater(isOvernight: false, count: 1)
                        } label: {
                            Label("Day +1", systemImage: "sun.max.fill")
                                .font(.caption.weight(.bold))
                                .padding(.horizontal, 10)
                                .padding(.vertical, 6)
                                .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 6))
                                .foregroundStyle(Color.healthSky)
                        }
                        Button {
                            store.addWater(isOvernight: true, count: 1)
                        } label: {
                            Label("Overnight +1", systemImage: "moon.stars.fill")
                                .font(.caption.weight(.bold))
                                .padding(.horizontal, 10)
                                .padding(.vertical, 6)
                                .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 6))
                                .foregroundStyle(Color.healthLavender)
                        }
                    }
                }
                .padding(.vertical, 4)

                Divider().background(Color.secondary.opacity(0.3))

                // Going to sleep button
                HStack {
                    VStack(alignment: .leading, spacing: 2) {
                        Label("Going to Sleep", systemImage: "bed.double.fill")
                            .font(.subheadline.weight(.bold))
                            .foregroundStyle(Color.healthLavender)
                        Text("Logs bedtime & assumes sleep onset within ~25 mins")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                    }
                    Spacer()
                    Button {
                        store.logGoingToSleep()
                        showingBedtimeConfirm = true
                    } label: {
                        Text("Sleep Now")
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 12)
                            .padding(.vertical, 7)
                            .background(Color.healthLavender.opacity(0.2), in: Capsule())
                            .foregroundStyle(Color.healthLavender)
                    }
                }
                .padding(.vertical, 4)

                Divider().background(Color.secondary.opacity(0.3))

                // Brushing teeth quick logger
                HStack {
                    VStack(alignment: .leading, spacing: 2) {
                        Label("Brushing Teeth", systemImage: "sparkles")
                            .font(.subheadline.weight(.bold))
                            .foregroundStyle(Color.healthTeal)
                        Text("Dental hygiene routine tracker")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                    }
                    Spacer()
                    HStack(spacing: 6) {
                        Button("AM") { store.logBrushingTeeth(isNight: false) }
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 6))
                            .foregroundStyle(.white)
                        Button("PM") { store.logBrushingTeeth(isNight: true) }
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 6))
                            .foregroundStyle(.white)
                    }
                }
                .padding(.vertical, 4)

                Divider().background(Color.secondary.opacity(0.3))

                // Guided Box Breathing Trigger
                HStack {
                    VStack(alignment: .leading, spacing: 2) {
                        Label("Box Breathing Timer", systemImage: "lungs.fill")
                            .font(.subheadline.weight(.bold))
                            .foregroundStyle(Color.healthLeaf)
                        Text("Visual 4-4-4-4 rhythm for calm and autonomic reset")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                    }
                    Spacer()
                    Button {
                        showingBreathingSheet = true
                    } label: {
                        Text("Start 1m")
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 12)
                            .padding(.vertical, 7)
                            .background(Color.healthLeaf.opacity(0.2), in: Capsule())
                            .foregroundStyle(Color.healthLeaf)
                    }
                }
            }

            // Recommended Workout Card with Interactive Timer
            if let workout = store.recommendedWorkout {
                WorkoutCard(workout: workout) {
                    showingWorkoutSheet = true
                }
            }

            // Routine Checklist
            HealthPanel {
                HStack {
                    HealthEyebrow(text: "Routine Checklist")
                    Spacer()
                    Text(store.allMedsTakenToday ? "All Meds Taken ✓" : "")
                        .font(.caption2.weight(.bold))
                        .foregroundStyle(Color.healthTeal)
                }

                if store.selectedDayRoutineItems.isEmpty {
                    Text("No routines set for \(store.selectedMember.name). Add some in Family.")
                        .font(.caption)
                        .foregroundStyle(.secondary)
                } else {
                    ForEach(store.selectedDayRoutineItems) { item in
                        Button {
                            store.toggleRoutine(item)
                        } label: {
                            HStack(spacing: 12) {
                                Image(systemName: item.isComplete ? "checkmark.circle.fill" : "circle")
                                    .font(.title3)
                                    .foregroundStyle(item.isComplete ? Color.healthTeal : .secondary)
                                VStack(alignment: .leading, spacing: 2) {
                                    Text(item.title)
                                        .font(.subheadline.weight(.bold))
                                        .foregroundStyle(item.isComplete ? .secondary : .white)
                                        .strikethrough(item.isComplete)
                                    Text(item.dueTime)
                                        .font(.caption)
                                        .foregroundStyle(.secondary)
                                }
                                Spacer()
                                CategoryPill(category: item.category)
                            }
                        }
                        .buttonStyle(.plain)
                    }
                }
            }

            // Timeline entries
            HealthPanel {
                HealthEyebrow(text: "Timeline")
                if store.selectedDayEntries.isEmpty {
                    EmptyState(title: "No entries for this day yet", systemImage: "calendar.badge.plus")
                } else {
                    ForEach(store.selectedDayEntries) { entry in
                        LogEntryRow(entry: entry)
                    }
                }
            }
        }
        .sheet(isPresented: $showingBreathingSheet) {
            BoxBreathingView()
        }
        .sheet(isPresented: $showingWorkoutSheet) {
            if let workout = store.recommendedWorkout {
                WorkoutPlayerView(workout: workout)
            }
        }
        .sheet(isPresented: $showingCheckinSheet) {
            DailyCheckinSheet()
        }
        .alert("Sleep Logged", isPresented: $showingBedtimeConfirm) {
            Button("OK", role: .cancel) { }
        } message: {
            Text("Bedtime recorded. Beyond Health estimated sleep onset in ~25 minutes. Rest well!")
        }
    }
}

struct WorkoutCard: View {
    let workout: WorkoutRecommendation
    let onStart: () -> Void

    var body: some View {
        HealthPanel {
            HStack {
                VStack(alignment: .leading, spacing: 4) {
                    HealthEyebrow(text: "Personalized Workout")
                    Text(workout.title)
                        .font(.title3.weight(.black))
                        .foregroundStyle(.white)
                    Text(workout.reason)
                        .font(.subheadline)
                        .foregroundStyle(.secondary)
                }
                Spacer()
                VStack {
                    Text("\(workout.durationMinutes)")
                        .font(.title.weight(.black))
                        .foregroundStyle(Color.healthTeal)
                    Text("min")
                        .font(.caption.weight(.bold))
                        .foregroundStyle(.secondary)
                }
            }
            Text(workout.moves.joined(separator: " · "))
                .font(.footnote.weight(.semibold))
                .foregroundStyle(.white)

            Button(action: onStart) {
                Label("Begin Guided Workout", systemImage: "play.circle.fill")
                    .font(.subheadline.weight(.bold))
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 8)
            }
            .buttonStyle(.borderedProminent)
            .tint(Color.healthTeal)
        }
    }
}

// Visual 4-4-4-4 Box Breathing interactive pacer
struct BoxBreathingView: View {
    @Environment(\.dismiss) private var dismiss
    @EnvironmentObject private var store: HealthStore
    @State private var phase = 0 // 0: Inhale, 1: Hold, 2: Exhale, 3: Hold
    @State private var secondsRemaining = 60
    @State private var timer: Publishers.Autoconnect<Timer.TimerPublisher>? = nil
    @State private var scale: CGFloat = 1.0

    private let phases = ["Inhale (4s)", "Hold (4s)", "Exhale (4s)", "Hold (4s)"]

    var body: some View {
        NavigationStack {
            VStack(spacing: 36) {
                Text(phases[phase])
                    .font(.title.weight(.black))
                    .foregroundStyle(Color.healthLeaf)

                ZStack {
                    Circle()
                        .stroke(Color.healthLeaf.opacity(0.3), lineWidth: 8)
                        .frame(width: 220, height: 220)

                    Circle()
                        .fill(Color.healthLeaf.opacity(0.2))
                        .frame(width: 200, height: 200)
                        .scaleEffect(scale)
                        .animation(.easeInOut(duration: 4.0), value: scale)

                    VStack {
                        Image(systemName: "lungs.fill")
                            .font(.system(size: 44))
                            .foregroundStyle(Color.healthLeaf)
                        Text("\(secondsRemaining)s")
                            .font(.headline.weight(.bold))
                            .foregroundStyle(.white)
                    }
                }

                Text("Box breathing balances oxygen and carbon dioxide, signaling safety to the vagus nerve.")
                    .font(.footnote)
                    .foregroundStyle(.secondary)
                    .multilineTextAlignment(.center)
                    .padding(.horizontal)

                Button("Finish Practice") {
                    store.addEntry(
                        category: .body,
                        title: "Box Breathing (1 min)",
                        detail: "Completed 4-4-4-4 vagal tone reset exercise.",
                        attachmentLabel: "Mindfulness",
                        date: .now
                    )
                    dismiss()
                }
                .buttonStyle(.borderedProminent)
                .tint(Color.healthLeaf)
            }
            .padding()
            .frame(maxWidth: .infinity, maxHeight: .infinity)
            .background(Color.healthBackground.ignoresSafeArea())
            .navigationTitle("Guided Breathing")
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Close") { dismiss() }
                }
            }
            .onAppear {
                startCycle()
            }
        }
    }

    private func startCycle() {
        scale = 1.3
        Timer.scheduledTimer(withTimeInterval: 1.0, repeats: true) { t in
            if secondsRemaining > 0 {
                secondsRemaining -= 1
                let cycleTime = (60 - secondsRemaining) % 16
                let newPhase = cycleTime / 4
                if newPhase != phase {
                    phase = newPhase
                    if phase == 0 { scale = 1.3 }
                    else if phase == 2 { scale = 0.8 }
                }
            } else {
                t.invalidate()
            }
        }
    }
}

// Step-by-step Guided Workout Player
struct WorkoutPlayerView: View {
    let workout: WorkoutRecommendation
    @Environment(\.dismiss) private var dismiss
    @EnvironmentObject private var store: HealthStore
    @State private var currentMoveIndex = 0
    @State private var moveSecondsRemaining = 45

    var body: some View {
        NavigationStack {
            VStack(spacing: 28) {
                HealthEyebrow(text: workout.title)

                Text(workout.moves.indices.contains(currentMoveIndex) ? workout.moves[currentMoveIndex] : "Complete!")
                    .font(.largeTitle.weight(.black))
                    .foregroundStyle(.white)
                    .multilineTextAlignment(.center)

                Text("Move \(currentMoveIndex + 1) of \(workout.moves.count)")
                    .font(.subheadline)
                    .foregroundStyle(.secondary)

                ZStack {
                    Circle()
                        .stroke(Color.healthTeal.opacity(0.3), lineWidth: 10)
                        .frame(width: 180, height: 180)
                    Text("\(moveSecondsRemaining)s")
                        .font(.system(size: 48, weight: .black))
                        .foregroundStyle(Color.healthTeal)
                }

                HStack(spacing: 16) {
                    Button("Previous") {
                        if currentMoveIndex > 0 {
                            currentMoveIndex -= 1
                            moveSecondsRemaining = 45
                        }
                    }
                    .disabled(currentMoveIndex == 0)

                    Button(currentMoveIndex < workout.moves.count - 1 ? "Next Move" : "Complete") {
                        if currentMoveIndex < workout.moves.count - 1 {
                            currentMoveIndex += 1
                            moveSecondsRemaining = 45
                        } else {
                            store.addEntry(
                                category: .workout,
                                title: workout.title,
                                detail: "Completed full \(workout.durationMinutes)-minute routine (\(workout.moves.joined(separator: ", "))).",
                                attachmentLabel: "Completed Workout",
                                metrics: ["minutes": Double(workout.durationMinutes)],
                                date: .now
                            )
                            dismiss()
                        }
                    }
                    .buttonStyle(.borderedProminent)
                    .tint(Color.healthTeal)
                }
            }
            .padding()
            .frame(maxWidth: .infinity, maxHeight: .infinity)
            .background(Color.healthBackground.ignoresSafeArea())
            .navigationTitle("Workout Session")
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("End") { dismiss() }
                }
            }
        }
    }
}

// Daily check-in sheet (Web parity: Mood, Energy, Stress, Sleep)
struct DailyCheckinSheet: View {
    @Environment(\.dismiss) private var dismiss
    @EnvironmentObject private var store: HealthStore
    @State private var selectedMood = "Grounded"
    @State private var energy = 3
    @State private var stress = 3
    @State private var sleep = 3
    @State private var note = ""

    let moods = ["Grounded", "Tired", "Stretched", "Hopeful", "Heavy", "Focused", "Calm"]

    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 20) {
                    HealthEyebrow(text: "Arrival & Energy")
                    Text("Give today a name. A quick, honest signal is enough.")
                        .font(.subheadline)
                        .foregroundStyle(.secondary)

                    ScrollView(.horizontal, showsIndicators: false) {
                        HStack(spacing: 8) {
                            ForEach(moods, id: \.self) { mood in
                                Button {
                                    selectedMood = mood
                                } label: {
                                    Text(mood)
                                        .font(.subheadline.weight(.bold))
                                        .padding(.horizontal, 14)
                                        .padding(.vertical, 8)
                                        .background(selectedMood == mood ? Color.healthGold : Color.healthPanelSoft, in: Capsule())
                                        .foregroundStyle(selectedMood == mood ? .black : .white)
                                }
                            }
                        }
                    }

                    VStack(spacing: 14) {
                        HStack {
                            Text("Energy: \(energy)/5")
                                .font(.subheadline.weight(.bold))
                            Spacer()
                        }
                        Slider(value: Binding(get: { Double(energy) }, set: { energy = Int($0) }), in: 1...5, step: 1)
                            .tint(Color.healthTeal)

                        HStack {
                            Text("Stress: \(stress)/5")
                                .font(.subheadline.weight(.bold))
                            Spacer()
                        }
                        Slider(value: Binding(get: { Double(stress) }, set: { stress = Int($0) }), in: 1...5, step: 1)
                            .tint(Color.healthRose)

                        HStack {
                            Text("Sleep Quality: \(sleep)/5")
                                .font(.subheadline.weight(.bold))
                            Spacer()
                        }
                        Slider(value: Binding(get: { Double(sleep) }, set: { sleep = Int($0) }), in: 1...5, step: 1)
                            .tint(Color.healthSky)
                    }
                    .padding(14)
                    .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))

                    TextField("Reflection note (optional)", text: $note)
                        .padding(12)
                        .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))

                    Button {
                        store.saveCheckin(mood: selectedMood, energy: energy, stress: stress, sleepRating: sleep, note: note)
                        dismiss()
                    } label: {
                        Text("Save Check-in")
                            .font(.headline.weight(.bold))
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 10)
                    }
                    .buttonStyle(.borderedProminent)
                    .tint(Color.healthTeal)
                }
                .padding()
            }
            .background(Color.healthBackground.ignoresSafeArea())
            .navigationTitle("Daily Check-in")
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel") { dismiss() }
                }
            }
            .onAppear {
                if let existing = store.checkin(on: store.selectedDate, memberID: store.selectedMemberID) {
                    selectedMood = existing.mood
                    energy = existing.energy
                    stress = existing.stress
                    sleep = existing.sleepRating
                    note = existing.note ?? ""
                }
            }
        }
    }
}

struct LogEntryRow: View {
    let entry: HealthLogEntry

    var body: some View {
        HStack(alignment: .top, spacing: 12) {
            Image(systemName: entry.category.systemImage)
                .frame(width: 34, height: 34)
                .foregroundStyle(entry.category.color)
                .background(entry.category.color.opacity(0.14), in: RoundedRectangle(cornerRadius: 8))
            VStack(alignment: .leading, spacing: 4) {
                HStack {
                    Text(entry.title)
                        .font(.subheadline.weight(.bold))
                        .foregroundStyle(.white)
                    Spacer()
                    Text(entry.date.timeText)
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }
                Text(entry.detail)
                    .font(.footnote)
                    .foregroundStyle(.secondary)
                if let attachmentLabel = entry.attachmentLabel {
                    Label(attachmentLabel, systemImage: "sparkles")
                        .font(.caption.weight(.bold))
                        .foregroundStyle(Color.healthGold)
                }
            }
        }
    }
}

struct StatTile: View {
    let title: String
    let value: String

    var body: some View {
        VStack(alignment: .leading, spacing: 6) {
            Text(title.uppercased())
                .font(.caption2.weight(.black))
                .foregroundStyle(.secondary)
            Text(value)
                .font(.headline.weight(.black))
                .foregroundStyle(.white)
        }
        .padding(14)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 8))
    }
}
