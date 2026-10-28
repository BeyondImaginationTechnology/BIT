import SwiftUI

struct TodayView: View {
    @EnvironmentObject private var store: HealthStore
    @State private var showDentalHub: Bool = false

    // Timer to update prompt states every minute
    let timer = Timer.publish(every: 60, on: .main, in: .common).autoconnect()

    var body: some View {
        ScrollView {
            VStack(spacing: 16) {
                // Header Bar with BIT$ Balance & Dental Hub Shortcut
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
                        // Dental Health Hub Pill
                        Button(action: {
                            showDentalHub = true
                        }) {
                            HStack(spacing: 4) {
                                Image(systemName: "mouth.fill")
                                    .font(.caption)
                                    .foregroundStyle(Color.healthTeal)
                                Text("Teeth")
                                    .font(.caption.weight(.black))
                                    .foregroundStyle(.black)
                                if store.dentalBrushingStreak > 0 {
                                    Text("\(store.dentalBrushingStreak)d")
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
                            Text("\(String(format: "%.2f", store.bitBalance)) BIT$")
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

                // Member Selector
                if store.members.count > 1 {
                    ScrollView(.horizontal, showsIndicators: false) {
                        HStack(spacing: 12) {
                            ForEach(store.members) { member in
                                Button(action: {
                                    withAnimation { store.selectedMemberID = member.id }
                                }) {
                                    VStack {
                                        ZStack {
                                            Circle()
                                                .fill(store.selectedMemberID == member.id ? member.accent.color : Color.healthPanelSoft)
                                                .frame(width: 50, height: 50)
                                            Text(String(member.name.prefix(1)).uppercased())
                                                .font(.headline)
                                                .foregroundStyle(store.selectedMemberID == member.id ? .black : .white)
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
                    HealthPanel {
                        VStack(spacing: 6) {
                            Text("All caught up!")
                                .font(.title2.weight(.black))
                                .foregroundStyle(Color.healthTeal)
                            Text("All 31 milestones completed for today. Rest well!")
                                .font(.subheadline.weight(.semibold))
                                .foregroundStyle(.black)
                        }
                        .frame(maxWidth: .infinity)
                    }
                    .padding(.horizontal)
                    .padding(.top, 16)
                }

                Spacer(minLength: 40)
            }
            .padding(.vertical)
        }
        .background(Color.healthBackground.ignoresSafeArea())
        .navigationBarHidden(true)
        .sheet(isPresented: $showDentalHub) {
            DentalHealthHubView()
        }
        .onAppear {
            store.generateDailyPromptsIfNeeded()
        }
        .onReceive(timer) { _ in
            store.updatePromptStates()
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
            HStack {
                VStack(alignment: .leading, spacing: 6) {
                    HStack(spacing: 6) {
                        HealthEyebrow(text: "CURRENT TASK")
                            .foregroundStyle(Color.healthTeal)
                            .font(.subheadline.weight(.heavy))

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

            // Task Specific Inputs
            if task.type == .water {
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
            } else if task.type == .hygiene {
                VStack(alignment: .leading, spacing: 8) {
                    // Direct Teeth ML Kit Photo Tracking Button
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
                        TeethVisionScannerView(
                            initialSessionType: task.scheduledTime < Calendar.current.date(bySettingHour: 12, minute: 0, second: 0, of: Date.now)! ? .morning : .evening,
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
            } else if task.type == .meal {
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
            } else if task.type == .workout {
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
            } else if task.type == .herb {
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
            } else if task.type == .wake {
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
            } else {
                TextField("Notes (optional)", text: $inputValue)
                    .font(.subheadline.weight(.bold))
                    .padding(14)
                    .background(Color.healthPanelSoft)
                    .cornerRadius(12)
                    .foregroundStyle(.black)
                    .padding(.top, 8)
            }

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
            HStack(spacing: 12) {
                Button(action: {
                    store.snoozePrompt(id: task.id)
                }) {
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
                    store.completePrompt(id: task.id, value: val, text: inputValue.isEmpty ? nil : "Logged: \(inputValue)")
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
