import SwiftUI

struct SettingsView: View {
    @EnvironmentObject private var store: HealthStore
    @State private var showingDeleteAlert = false
    @State private var showingResetAlert = false

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 20) {
                SettingsHeader()
                ActiveProfileCard()
                WalletRewardsSection()
                StepTrackerSettingsSection()
                ClinicalCareSettingsSection()
                DentalHealthSection()
                AppleCalendarSettingsSection()
                ScheduleManagementSection(showingResetAlert: $showingResetAlert)
                DataPrivacySection(showingDeleteAlert: $showingDeleteAlert)
                AppInfoSection()
                Spacer(minLength: 40)
            }
        }
        .background(Color.healthBackground.ignoresSafeArea())
        .navigationTitle("Settings")
        .confirmationDialog(
            "Delete All Health Data?",
            isPresented: $showingDeleteAlert,
            titleVisibility: .visible
        ) {
            Button("Erase Everything", role: .destructive) {
                store.deleteAllHealthData()
            }
            Button("Cancel", role: .cancel) {}
        } message: {
            Text("This will immediately erase all saved logs and schedule tasks from this device.")
        }
        .alert("Reload Master Schedule?", isPresented: $showingResetAlert) {
            Button("Reload 32 Milestones", role: .none) {
                store.generateDailyPromptsIfNeeded(forceRegenerate: true)
            }
            Button("Cancel", role: .cancel) {}
        } message: {
            Text("This will replace today's schedule with the complete 32-milestone schedule (including 5:45 AM Wake/Prayer/Daily Breath, Dinner at 5 PM, and 32 oz Gatorade bottle hydration).")
        }
    }
}

struct SettingsHeader: View {
    var body: some View {
        VStack(alignment: .leading, spacing: 4) {
            Text("Settings & Profiles")
                .font(.largeTitle.weight(.black))
                .foregroundStyle(.black)
            Text("Manage health profiles, BIT$ rewards, and master schedule.")
                .font(.subheadline.weight(.bold))
                .foregroundStyle(.black)
        }
        .padding(.horizontal)
        .padding(.top, 16)
    }
}

struct ActiveProfileCard: View {
    @EnvironmentObject private var store: HealthStore

    private var memberInitial: String {
        let firstChar = store.selectedMember.name.prefix(1)
        return String(firstChar).uppercased()
    }

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("ACTIVE PROFILE")
                .font(.caption.weight(.black))
                .foregroundStyle(Color.healthPurple)

            HStack(spacing: 16) {
                Circle()
                    .fill(Color.healthPurple)
                    .frame(width: 50, height: 50)
                    .overlay(
                        Text(memberInitial)
                            .font(.title2.weight(.black))
                            .foregroundStyle(.white)
                    )

                VStack(alignment: .leading, spacing: 2) {
                    Text(store.selectedMember.name)
                        .font(.title3.weight(.black))
                        .foregroundStyle(.black)
                    Text("\(store.selectedMember.relationship) · \(store.selectedMember.ageSummary)")
                        .font(.subheadline.weight(.semibold))
                        .foregroundStyle(.black)
                }
            }
        }
        .padding(20)
        .background(Color.white)
        .cornerRadius(20)
        .overlay(
            RoundedRectangle(cornerRadius: 20)
                .stroke(Color.black.opacity(0.18), lineWidth: 1)
        )
        .padding(.horizontal)
    }
}

struct WalletRewardsSection: View {
    @EnvironmentObject private var store: HealthStore

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("BIT$ WALLET REWARDS")
                .font(.caption.weight(.black))
                .foregroundStyle(Color.healthTeal)
                .padding(.horizontal)

            VStack(alignment: .leading, spacing: 10) {
                HStack {
                    VStack(alignment: .leading, spacing: 4) {
                        Text("Current Balance")
                            .font(.caption.weight(.bold))
                            .foregroundStyle(.secondary)
                        HStack(spacing: 6) {
                            Image(systemName: "diamond.fill")
                                .foregroundStyle(Color.healthTeal)
                            Text("\(String(format: "%.2f", store.bitBalance)) BIT$")
                                .font(.title.weight(.black))
                                .foregroundStyle(.black)
                        }
                    }
                    Spacer()
                    Image(systemName: "sparkles")
                        .font(.title)
                        .foregroundStyle(Color.healthTeal)
                }

                Divider()

                HStack {
                    Image(systemName: "drop.fill")
                        .foregroundStyle(Color.healthTeal)
                    Text("Earn 0.01 BIT$ per water milestone with your 32 oz Gatorade bottle.")
                        .font(.caption.weight(.bold))
                        .foregroundStyle(.black)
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
}

struct StepTrackerSettingsSection: View {
    @ObservedObject private var stepManager = StepTrackerManager.shared
    @State private var showStepDetail: Bool = false

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("IPHONE STEP TRACKER (NO WATCH)")
                .font(.caption.weight(.black))
                .foregroundStyle(Color.healthTeal)
                .padding(.horizontal)

            Button(action: {
                showStepDetail = true
            }) {
                HStack(spacing: 14) {
                    ZStack {
                        Circle()
                            .fill(Color.healthTeal.opacity(0.15))
                            .frame(width: 44, height: 44)
                        Image(systemName: "figure.walk")
                            .font(.title3)
                            .foregroundStyle(Color.healthTeal)
                    }

                    VStack(alignment: .leading, spacing: 3) {
                        HStack {
                            Text("Daily Steps & Movement Hub")
                                .font(.subheadline.weight(.black))
                                .foregroundStyle(.black)
                            Spacer()
                            Text("\(stepManager.todaySteps) steps")
                                .font(.caption.weight(.black))
                                .foregroundStyle(Color.healthTeal)
                        }
                        Text("Goal: \(stepManager.dailyStepGoal) · iPhone CoreMotion pedometer · No Apple Watch required")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                    }

                    Image(systemName: "chevron.right")
                        .font(.caption.weight(.bold))
                        .foregroundStyle(.black)
                }
                .padding(16)
                .background(Color.white)
                .cornerRadius(16)
                .overlay(
                    RoundedRectangle(cornerRadius: 16)
                        .stroke(Color.black.opacity(0.15), lineWidth: 1)
                )
            }
            .padding(.horizontal)
            .sheet(isPresented: $showStepDetail) {
                StepTrackerDetailView()
            }
        }
    }
}

struct ClinicalCareSettingsSection: View {
    @EnvironmentObject private var store: HealthStore
    @State private var showClinicalCareHub: Bool = false

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("CLINICAL CARE, DOCTOR & OPTOMETRY")
                .font(.caption.weight(.black))
                .foregroundStyle(Color.healthPurple)
                .padding(.horizontal)

            Button(action: {
                showClinicalCareHub = true
            }) {
                HStack(spacing: 14) {
                    ZStack {
                        Circle()
                            .fill(Color.healthPurple.opacity(0.15))
                            .frame(width: 44, height: 44)
                        Image(systemName: "stethoscope")
                            .font(.title3)
                            .foregroundStyle(Color.healthPurple)
                    }

                    VStack(alignment: .leading, spacing: 3) {
                        HStack {
                            Text("Doctor, Optometrist & Dentist Hub")
                                .font(.subheadline.weight(.black))
                                .foregroundStyle(.black)
                            Spacer()
                            Text("\(store.clinicalReadinessScore)% Ready")
                                .font(.caption.weight(.black))
                                .foregroundStyle(Color.healthPurple)
                        }
                        Text("1-page clinical dossier export · BC Health Connect · Glasses prescription · Nanaimo UPCC")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                    }

                    Image(systemName: "chevron.right")
                        .font(.caption.weight(.bold))
                        .foregroundStyle(.black)
                }
                .padding(16)
                .background(Color.white)
                .cornerRadius(16)
                .overlay(
                    RoundedRectangle(cornerRadius: 16)
                        .stroke(Color.black.opacity(0.15), lineWidth: 1)
                )
            }
            .padding(.horizontal)
            .sheet(isPresented: $showClinicalCareHub) {
                ClinicalCareHubView()
            }
        }
    }
}

struct DentalHealthSection: View {
    @EnvironmentObject private var store: HealthStore
    @State private var showDentalHub = false

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("DENTAL HEALTH & TRACKING")
                .font(.caption.weight(.black))
                .foregroundStyle(Color.healthTeal)
                .padding(.horizontal)

            Button(action: {
                showDentalHub = true
            }) {
                HStack(spacing: 14) {
                    ZStack {
                        Circle()
                            .fill(Color.healthTeal.opacity(0.15))
                            .frame(width: 44, height: 44)
                        Image(systemName: "mouth.fill")
                            .font(.title3)
                            .foregroundStyle(Color.healthTeal)
                    }

                    VStack(alignment: .leading, spacing: 3) {
                        HStack {
                            Text("Teeth & Dentist Photo Hub")
                                .font(.subheadline.weight(.black))
                                .foregroundStyle(.black)
                            Spacer()
                            if store.dentalBrushingStreak > 0 {
                                Text("\(store.dentalBrushingStreak)d streak 🔥")
                                    .font(.caption.weight(.black))
                                    .foregroundStyle(.orange)
                            }
                        }
                        Text("\(store.dentalRecords.count) reference photos · ML Kit landmark logs & export report")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                    }

                    Image(systemName: "chevron.right")
                        .font(.caption.weight(.bold))
                        .foregroundStyle(.black)
                }
                .padding(16)
                .background(Color.white)
                .cornerRadius(16)
                .overlay(
                    RoundedRectangle(cornerRadius: 16)
                        .stroke(Color.black.opacity(0.15), lineWidth: 1)
                )
            }
            .padding(.horizontal)
            .sheet(isPresented: $showDentalHub) {
                DentalHealthHubView()
            }
        }
    }
}

struct AppleCalendarSettingsSection: View {
    @EnvironmentObject private var store: HealthStore
    @ObservedObject private var calendarManager = CalendarSyncManager.shared
    @State private var showingAlert: Bool = false
    @State private var alertMessage: String = ""

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("APPLE CALENDAR & ALARMS")
                .font(.caption.weight(.black))
                .foregroundStyle(Color.healthTeal)
                .padding(.horizontal)

            VStack(spacing: 12) {
                Toggle("Auto-Sync Daily Schedule to Calendar", isOn: $calendarManager.autoSyncEnabled)
                    .font(.subheadline.weight(.bold))

                Divider()

                Button(action: {
                    Task {
                        let res = await calendarManager.requestAccessAndSync(tasks: store.dailyPrompts)
                        alertMessage = res.message
                        showingAlert = true
                    }
                }) {
                    HStack {
                        Image(systemName: "calendar.badge.clock")
                            .font(.title3)
                            .foregroundStyle(Color.healthTeal)

                        VStack(alignment: .leading, spacing: 2) {
                            Text("Sync All 32 Milestones to Calendar")
                                .font(.subheadline.weight(.black))
                                .foregroundStyle(.black)
                            Text("Includes 5:45 AM alarm, 3:45/4:00 PM VIU bus alerts, and 5:00 PM dinner")
                                .font(.caption)
                                .foregroundStyle(.secondary)
                        }

                        Spacer()

                        if calendarManager.isSyncing {
                            ProgressView()
                        } else {
                            Image(systemName: "chevron.right")
                                .font(.caption.weight(.bold))
                                .foregroundStyle(.black)
                        }
                    }
                }
                .disabled(calendarManager.isSyncing)

                Divider()

                Button(action: {
                    ShareSheetBridge.share(text: calendarManager.generateICS(tasks: store.dailyPrompts))
                }) {
                    HStack {
                        Image(systemName: "square.and.arrow.up")
                            .foregroundStyle(Color.healthPurple)
                        Text("Export iCalendar (.ics) File")
                            .font(.subheadline.weight(.bold))
                            .foregroundStyle(.black)
                        Spacer()
                        Image(systemName: "chevron.right")
                            .font(.caption.weight(.bold))
                            .foregroundStyle(.black)
                    }
                }
            }
            .padding(16)
            .background(Color.white)
            .cornerRadius(16)
            .overlay(
                RoundedRectangle(cornerRadius: 16)
                    .stroke(Color.black.opacity(0.15), lineWidth: 1)
            )
            .padding(.horizontal)
            .alert("Calendar Sync", isPresented: $showingAlert) {
                Button("OK", role: .cancel) {}
            } message: {
                Text(alertMessage)
            }
        }
    }
}

struct ScheduleManagementSection: View {
    @EnvironmentObject private var store: HealthStore
    @Binding var showingResetAlert: Bool

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("SCHEDULE CONFIGURATION")
                .font(.caption.weight(.black))
                .foregroundStyle(Color.healthPurple)
                .padding(.horizontal)

            Button(action: {
                showingResetAlert = true
            }) {
                HStack {
                    Image(systemName: "calendar.badge.clock")
                        .font(.title3)
                        .foregroundStyle(Color.healthPurple)

                    VStack(alignment: .leading, spacing: 2) {
                        Text("Reload 32-Milestone Schedule")
                            .font(.subheadline.weight(.black))
                            .foregroundStyle(.black)
                        Text("5:45 AM alarm, Dinner at 5 PM & 32 oz Gatorade hydration check-ins")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                    }

                    Spacer()
                    Image(systemName: "arrow.clockwise")
                        .font(.caption.weight(.bold))
                        .foregroundStyle(Color.healthPurple)
                }
                .padding(16)
                .background(Color.white)
                .cornerRadius(16)
                .overlay(
                    RoundedRectangle(cornerRadius: 16)
                        .stroke(Color.black.opacity(0.15), lineWidth: 1)
                )
            }
            .padding(.horizontal)
        }
    }
}

struct DataPrivacySection: View {
    @EnvironmentObject private var store: HealthStore
    @Binding var showingDeleteAlert: Bool

    var body: some View {
        VStack(alignment: .leading, spacing: 14) {
            Text("DATA & PRIVACY")
                .font(.caption.weight(.black))
                .foregroundStyle(Color.healthPurple)
                .padding(.horizontal)

            VStack(spacing: 12) {
                Button(action: {
                    ShareSheetBridge.share(text: store.exportJSON())
                }) {
                    HStack {
                        Image(systemName: "square.and.arrow.up.fill")
                        Text("Export Health Data Backup (JSON)")
                        Spacer()
                        Image(systemName: "chevron.right")
                            .font(.caption.weight(.bold))
                            .foregroundStyle(.black)
                    }
                    .font(.subheadline.weight(.bold))
                    .foregroundStyle(.black)
                    .padding(16)
                    .background(Color.white)
                    .cornerRadius(14)
                    .overlay(
                        RoundedRectangle(cornerRadius: 14)
                            .stroke(Color.black.opacity(0.15), lineWidth: 1)
                    )
                }

                Button(role: .destructive, action: {
                    showingDeleteAlert = true
                }) {
                    HStack {
                        Image(systemName: "trash.fill")
                        Text("Delete All Local Health Data")
                        Spacer()
                    }
                    .font(.subheadline.weight(.bold))
                    .foregroundStyle(.red)
                    .padding(16)
                    .background(Color.white)
                    .cornerRadius(14)
                    .overlay(
                        RoundedRectangle(cornerRadius: 14)
                            .stroke(Color.red.opacity(0.3), lineWidth: 1)
                    )
                }
            }
            .padding(.horizontal)
        }
    }
}

struct AppInfoSection: View {
    var body: some View {
        VStack(alignment: .center, spacing: 6) {
            Text("Beyond Health Mobile 1.0.0")
                .font(.caption.weight(.black))
                .foregroundStyle(.black)
            Text("Beyond Imagination Corp. Technology")
                .font(.caption2.weight(.semibold))
                .foregroundStyle(.black)
        }
        .frame(maxWidth: .infinity)
        .padding(.top, 20)
    }
}
