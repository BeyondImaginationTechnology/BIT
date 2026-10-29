import SwiftUI

struct ScheduleView: View {
    @EnvironmentObject private var store: HealthStore

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 0) {
                HStack {
                    VStack(alignment: .leading, spacing: 4) {
                        Text("Today's Schedule")
                            .font(.largeTitle.weight(.black))
                            .foregroundStyle(.black)
                        Text("32 Daily milestones · 5:45 AM Alarm · Dinner at 5 PM")
                            .font(.subheadline.weight(.semibold))
                            .foregroundStyle(.secondary)
                    }
                    Spacer()
                    Button(action: {
                        store.generateDailyPromptsIfNeeded(forceRegenerate: true)
                    }) {
                        Label("Refresh", systemImage: "arrow.clockwise")
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .background(Color.healthPanelSoft)
                            .foregroundStyle(.black)
                            .clipShape(Capsule())
                    }
                }
                .padding(.horizontal)
                .padding(.vertical, 16)

                let todayPrompts = store.dailyPrompts.filter { Calendar.current.isDate($0.scheduledTime, inSameDayAs: Date.now) }

                // Apple Calendar & Native Alarms Sync Card
                if !todayPrompts.isEmpty {
                    CalendarSyncBanner(tasks: todayPrompts)
                }

                if todayPrompts.isEmpty {
                    HealthPanel {
                        VStack(spacing: 8) {
                            Text("No schedule for today.")
                                .font(.headline)
                                .foregroundStyle(.black)
                            Button("Load Master Schedule") {
                                store.generateDailyPromptsIfNeeded(forceRegenerate: true)
                            }
                            .buttonStyle(.borderedProminent)
                            .tint(Color.healthTeal)
                        }
                    }
                    .padding(.horizontal)
                } else {
                    ForEach(todayPrompts) { task in
                        TimelineRow(task: task)
                    }
                }
            }
            .padding(.top, 10)
            Spacer(minLength: 40)
        }
        .background(Color.healthBackground.ignoresSafeArea())
        .navigationTitle("Schedule")
    }
}

struct CalendarSyncBanner: View {
    let tasks: [PromptTask]
    @ObservedObject private var calendarManager = CalendarSyncManager.shared
    @State private var syncResultAlertMessage: String? = nil
    @State private var showingAlert: Bool = false

    var body: some View {
        VStack(alignment: .leading, spacing: 10) {
            HStack(spacing: 12) {
                ZStack {
                    Circle()
                        .fill(Color.healthTeal.opacity(0.15))
                        .frame(width: 44, height: 44)
                    Image(systemName: "calendar.badge.clock")
                        .font(.title3)
                        .foregroundStyle(Color.healthTeal)
                }

                VStack(alignment: .leading, spacing: 2) {
                    Text("Apple Calendar & Alarms")
                        .font(.headline.weight(.black))
                        .foregroundStyle(.black)
                    Text("Syncs 5:45 AM alarm, VIU bus transit, and Dinner at 5 PM to your iPhone Calendar.")
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }
            }

            if !calendarManager.statusMessage.isEmpty {
                Text(calendarManager.statusMessage)
                    .font(.caption2.weight(.bold))
                    .foregroundStyle(Color.healthTeal)
            }

            Button(action: {
                Task {
                    let result = await calendarManager.requestAccessAndSync(tasks: tasks)
                    syncResultAlertMessage = result.message
                    showingAlert = true
                }
            }) {
                HStack {
                    if calendarManager.isSyncing {
                        ProgressView().tint(.white)
                    } else {
                        Image(systemName: "arrow.triangle.2.circlepath")
                    }
                    Text(calendarManager.isSyncing ? "Syncing to Calendar..." : "Sync Schedule & Alarms to Apple Calendar")
                        .font(.subheadline.weight(.black))
                }
                .frame(maxWidth: .infinity)
                .padding(.vertical, 12)
                .background(Color.healthTeal)
                .foregroundStyle(.white)
                .cornerRadius(12)
                .shadow(color: Color.healthTeal.opacity(0.3), radius: 5, y: 2)
            }
            .disabled(calendarManager.isSyncing)
        }
        .padding(14)
        .background(Color.white)
        .cornerRadius(16)
        .overlay(
            RoundedRectangle(cornerRadius: 16)
                .stroke(Color.healthTeal.opacity(0.3), lineWidth: 1.5)
        )
        .padding(.horizontal)
        .padding(.bottom, 12)
        .alert("Apple Calendar Sync", isPresented: $showingAlert) {
            Button("OK", role: .cancel) {}
        } message: {
            Text(syncResultAlertMessage ?? "")
        }
    }
}
