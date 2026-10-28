import SwiftUI

struct TodayView: View {
    @EnvironmentObject private var store: HealthStore

    // Timer to update prompt states every minute
    let timer = Timer.publish(every: 60, on: .main, in: .common).autoconnect()

    var body: some View {
        ScrollView {
            VStack(spacing: 20) {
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
                                            .font(.caption)
                                            .foregroundStyle(store.selectedMemberID == member.id ? .white : .secondary)
                                    }
                                }
                            }
                        }
                        .padding(.horizontal)
                    }
                    .padding(.top, 10)
                }

                // Current Action / Next Action Prompts
                let currentTasks = store.dailyPrompts.filter { $0.state == .current }
                let pendingTasks = store.dailyPrompts.filter { $0.state == .pending }

                if let current = currentTasks.first {
                    CurrentPromptCard(task: current)
                        .padding(.horizontal)
                        .padding(.top, 20)
                }

                if let next = pendingTasks.first {
                    NextPromptCard(task: next)
                        .padding(.horizontal)
                        .padding(.top, 10)
                }

                if currentTasks.isEmpty && pendingTasks.isEmpty {
                    HealthPanel {
                        Text("All caught up!")
                            .font(.title2.weight(.bold))
                            .foregroundStyle(Color.healthTeal)
                        Text("No more prompts scheduled for today.")
                            .font(.subheadline)
                            .foregroundStyle(.secondary)
                    }
                    .padding(.horizontal)
                    .padding(.top, 20)
                }

                Spacer(minLength: 40)
            }
            .padding(.vertical)
        }
        .background(Color.healthBackground.ignoresSafeArea())
        .navigationTitle("Today")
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

    var body: some View {
        HealthPanel {
            HStack {
                VStack(alignment: .leading, spacing: 6) {
                    HealthEyebrow(text: "CURRENT TASK")
                        .foregroundStyle(Color.healthTeal)
                        .font(.subheadline.weight(.heavy))

                    Text(task.title)
                        .font(.system(size: 32, weight: .heavy, design: .rounded))
                        .foregroundStyle(.primary)

                    Text(task.subtitle)
                        .font(.title3)
                        .foregroundStyle(.secondary)
                }
                Spacer()
                Text(task.scheduledTime.formatted(date: .omitted, time: .shortened))
                    .font(.subheadline.weight(.bold))
                    .padding(.horizontal, 12)
                    .padding(.vertical, 8)
                    .background(Color.healthTeal.opacity(0.15))
                    .foregroundStyle(Color.healthTeal)
                    .clipShape(Capsule())
            }

            // Task Specific Inputs
            if task.type == .water {
                HStack {
                    TextField("Ounces", text: $inputValue)
                        .keyboardType(.decimalPad)
                        .font(.title2.weight(.semibold))
                        .padding(16)
                        .background(Color.healthPanelSoft)
                        .cornerRadius(12)
                        .foregroundStyle(.primary)
                    Text("oz")
                        .font(.title3.weight(.bold))
                        .foregroundStyle(.secondary)
                }
                .padding(.top, 10)
            } else if task.type == .herb {
                HStack {
                    TextField("Grams", text: $inputValue)
                        .keyboardType(.decimalPad)
                        .font(.title2.weight(.semibold))
                        .padding(16)
                        .background(Color.healthPanelSoft)
                        .cornerRadius(12)
                        .foregroundStyle(.primary)
                    Text("g")
                        .font(.title3.weight(.bold))
                        .foregroundStyle(.secondary)
                }
                .padding(.top, 10)
            } else if task.type == .wake {
                HStack {
                    TextField("Time (e.g. 6:00)", text: $inputValue)
                        .font(.title2.weight(.semibold))
                        .padding(16)
                        .background(Color.healthPanelSoft)
                        .cornerRadius(12)
                        .foregroundStyle(.primary)
                }
                .padding(.top, 10)
            }

            // Actions
            HStack(spacing: 12) {
                Button(action: {
                    store.snoozePrompt(id: task.id)
                }) {
                    Text("Snooze 15m")
                        .font(.headline.weight(.semibold))
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 16)
                        .background(Color.healthPanelSoft)
                        .foregroundStyle(.primary)
                        .cornerRadius(14)
                }

                Button(action: {
                    let val = Double(inputValue)
                    store.completePrompt(id: task.id, value: val, text: inputValue.isEmpty ? nil : "Logged: \(inputValue)")
                }) {
                    Text("Log & Complete")
                        .font(.headline.weight(.heavy))
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 16)
                        .background(Color.healthTeal)
                        .foregroundStyle(.white)
                        .cornerRadius(14)
                        .shadow(color: Color.healthTeal.opacity(0.3), radius: 8, x: 0, y: 4)
                }
            }
            .padding(.top, 16)

            if task.type == .water || task.type == .herb {
                Button(action: {
                    showCamera = true
                }) {
                    HStack {
                        Image(systemName: "camera.viewfinder")
                        Text("Camera Assisted Tracking")
                    }
                    .font(.subheadline.weight(.bold))
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 14)
                    .background(Color.healthPanelSoft)
                    .foregroundStyle(Color.healthTeal)
                    .cornerRadius(12)
                }
                .padding(.top, 8)
                .sheet(isPresented: $showCamera) {
                    CameraTrackingPlaceholder()
                }
            }
        }
        .padding(6)
        .overlay(
            RoundedRectangle(cornerRadius: 24)
                .stroke(Color.healthTeal.opacity(0.5), lineWidth: 2)
        )
        .shadow(color: Color.healthTeal.opacity(0.15), radius: 15, x: 0, y: 5)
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
                        .font(.headline)
                        .foregroundStyle(.primary)

                    Text(task.subtitle)
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }
                Spacer()
                Text(task.scheduledTime.formatted(date: .omitted, time: .shortened))
                    .font(.caption.weight(.bold))
                    .padding(.horizontal, 8)
                    .padding(.vertical, 4)
                    .background(Color.healthPanelSoft)
                    .foregroundStyle(.primary)
                    .clipShape(Capsule())
            }
        }
        .opacity(0.8)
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
                .font(.caption2.weight(.bold))
                .foregroundStyle(.secondary)
                .frame(width: 55, alignment: .trailing)
                .padding(.top, 4)

            // Timeline line & dot
            VStack(spacing: 0) {
                Circle()
                    .fill(color)
                    .frame(width: 10, height: 10)
                    .padding(.top, 6)

                Rectangle()
                    .fill(Color.healthPanelSoft)
                    .frame(width: 2)
            }

            // Content
            VStack(alignment: .leading, spacing: 4) {
                Text(task.title)
                    .font(.subheadline.weight(.semibold))
                    .foregroundStyle(task.state == .pending || task.state == .missed ? AnyShapeStyle(Color.secondary) : AnyShapeStyle(Color.black))

                if let val = task.loggedText {
                    Text(val)
                        .font(.caption)
                        .foregroundStyle(color)
                }

                if task.state == .missed {
                    Text("Missed")
                        .font(.caption2.weight(.bold))
                        .foregroundStyle(.red)
                } else if task.state == .snoozed {
                    Text("Snoozed")
                        .font(.caption2.weight(.bold))
                        .foregroundStyle(.orange)
                }
            }
            .padding(.bottom, 24)

            Spacer()
        }
        .padding(.horizontal)
    }
}

// MARK: - Camera Placeholder

struct CameraTrackingPlaceholder: View {
    @Environment(\.dismiss) var dismiss

    var body: some View {
        NavigationView {
            ZStack {
                Color.black.ignoresSafeArea()

                VStack(spacing: 20) {
                    Image(systemName: "camera.viewfinder")
                        .font(.system(size: 60))
                        .foregroundStyle(Color.healthTeal)

                    Text("Camera Assisted Tracking")
                        .font(.title2.weight(.bold))
                        .foregroundStyle(.white)

                    Text("Computer vision models will analyze fluid levels and weights to automatically log measurements.")
                        .font(.subheadline)
                        .multilineTextAlignment(.center)
                        .foregroundStyle(.secondary)
                        .padding(.horizontal, 40)

                    Text("Feature in development.")
                        .font(.caption.weight(.bold))
                        .padding(8)
                        .background(Color.healthPanelSoft)
                        .cornerRadius(8)
                }
            }
            .navigationTitle("Scanner")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Close") { dismiss() }
                }
            }
        }
    }
}
