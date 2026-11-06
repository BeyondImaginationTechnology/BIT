import SwiftUI

struct HealingView: View {
    @EnvironmentObject private var store: TattooStore
    @EnvironmentObject private var healingStore: HealingTrackerStore

    @State private var showNewTattooSheet = false
    @State private var showLogPhotoSheet = false
    @State private var showSymptomSheet = false
    @State private var showComparisonSheet = false
    @State private var showNeedleBot = false
    @State private var selectedPhase: HealingPhase? = nil

    var body: some View {
        TattooScreen(title: "Healing Companion") {
            // 1. Active Tattoo Switcher & Add Button
            ScrollView(.horizontal, showsIndicators: false) {
                HStack(spacing: 10) {
                    ForEach(healingStore.tattoos) { tattoo in
                        Button(action: {
                            healingStore.activeTattooId = tattoo.id
                        }) {
                            HStack(spacing: 6) {
                                Circle()
                                    .fill(tattoo.id == healingStore.activeTattoo?.id ? Color.tattooGold : Color.secondary)
                                    .frame(width: 8, height: 8)
                                Text(tattoo.name)
                                    .font(.system(size: 13, weight: .bold))
                                    .foregroundStyle(tattoo.id == healingStore.activeTattoo?.id ? Color.tattooInk : .secondary)
                            }
                            .padding(.horizontal, 14)
                            .padding(.vertical, 8)
                            .background(
                                tattoo.id == healingStore.activeTattoo?.id ? Color.tattooViolet.opacity(0.35) : Color.tattooPanel,
                                in: Capsule()
                            )
                            .overlay(
                                Capsule().stroke(
                                    tattoo.id == healingStore.activeTattoo?.id ? Color.tattooGold : Color.white.opacity(0.12),
                                    lineWidth: 1
                                )
                            )
                        }
                    }

                    Button(action: { showNewTattooSheet = true }) {
                        Label("New Tattoo", systemImage: "plus")
                            .font(.system(size: 12, weight: .black))
                            .foregroundStyle(Color.tattooGold)
                            .padding(.horizontal, 14)
                            .padding(.vertical, 8)
                            .background(Color.tattooPanel, in: Capsule())
                            .overlay(Capsule().stroke(Color.tattooGold.opacity(0.4), lineWidth: 1))
                    }
                }
            }

            // 2. Active Tattoo Day & Stage Hero Card (or Empty State)
            if let active = healingStore.activeTattoo {
                VStack(alignment: .leading, spacing: 14) {
                    HStack(alignment: .top) {
                        VStack(alignment: .leading, spacing: 4) {
                            Text("ACTIVE HEALING TRACKER")
                                .font(.system(size: 10, weight: .black))
                                .tracking(1.4)
                                .foregroundStyle(Color.tattooGold)

                            Text("Day \(active.currentDay)")
                                .font(.system(size: 44, weight: .black, design: .rounded))
                                .foregroundStyle(Color.tattooInk)

                            Text(active.currentPhase.rawValue)
                                .font(.subheadline.weight(.bold))
                                .foregroundStyle(active.currentPhase.themeColor)
                        }

                        Spacer()

                        ZStack {
                            Circle()
                                .stroke(Color.white.opacity(0.1), lineWidth: 7)
                                .frame(width: 68, height: 68)
                            Circle()
                                .trim(from: 0, to: CGFloat(active.healingProgress))
                                .stroke(
                                    active.currentPhase.themeColor,
                                    style: StrokeStyle(lineWidth: 7, lineCap: .round)
                                )
                                .rotationEffect(.degrees(-90))
                                .frame(width: 68, height: 68)
                            VStack(spacing: 1) {
                                Text("\(Int(active.healingProgress * 100))%")
                                    .font(.system(size: 13, weight: .black))
                                    .foregroundStyle(Color.tattooInk)
                                Text("Day 30")
                                    .font(.system(size: 8, weight: .bold))
                                    .foregroundStyle(.secondary)
                            }
                        }
                    }

                    Text(active.currentPhase.description)
                        .font(.subheadline)
                        .foregroundStyle(.secondary)
                        .lineSpacing(3)

                    HStack(spacing: 8) {
                        Label(active.placement, systemImage: "mappin.circle.fill")
                            .font(.caption.weight(.semibold))
                        Text("•")
                            .foregroundStyle(.secondary)
                        Label(active.wrapType.rawValue, systemImage: active.wrapType.iconName)
                            .font(.caption.weight(.semibold))
                    }
                    .foregroundStyle(Color.tattooGold)
                    .padding(.horizontal, 10)
                    .padding(.vertical, 6)
                    .background(Color.black.opacity(0.4), in: RoundedRectangle(cornerRadius: 8))
                }
                .padding()
                .background(Color.tattooPanel, in: RoundedRectangle(cornerRadius: 14))
                .overlay(RoundedRectangle(cornerRadius: 14).stroke(Color.white.opacity(0.1), lineWidth: 1))
            } else {
                VStack(alignment: .leading, spacing: 12) {
                    Text("START TRACKING YOUR INK")
                        .font(.system(size: 10, weight: .black))
                        .tracking(1.4)
                        .foregroundStyle(Color.tattooGold)
                    Text("Track every stage from fresh wrap to settled dermis")
                        .font(.title3.weight(.black))
                        .foregroundStyle(Color.tattooInk)
                    Text("Add your tattoo session details, wrap type, and daily photos to follow tailored 30-day care milestones and earn Reward Bits.")
                        .font(.subheadline)
                        .foregroundStyle(.secondary)

                    Button(action: { showNewTattooSheet = true }) {
                        Label("Add Your Tattoo Session", systemImage: "plus.circle.fill")
                            .fontWeight(.bold)
                            .frame(maxWidth: .infinity)
                    }
                    .buttonStyle(.borderedProminent)
                    .tint(Color.tattooViolet)
                }
                .padding()
                .background(Color.tattooPanel, in: RoundedRectangle(cornerRadius: 14))
                .overlay(RoundedRectangle(cornerRadius: 14).stroke(Color.tattooGold.opacity(0.25), lineWidth: 1))
            }

            // 3. Quick Action Buttons
            HStack(spacing: 10) {
                // Log Photo
                Button(action: { showLogPhotoSheet = true }) {
                    VStack(spacing: 6) {
                        Image(systemName: "camera.badge.ellipsis")
                            .font(.title2)
                            .foregroundStyle(Color.tattooGold)
                        Text("Log Photo")
                            .font(.system(size: 11, weight: .bold))
                            .foregroundStyle(.white)
                    }
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 14)
                    .background(Color.tattooPanel, in: RoundedRectangle(cornerRadius: 12))
                    .overlay(RoundedRectangle(cornerRadius: 12).stroke(Color.tattooGold.opacity(0.3), lineWidth: 1))
                }

                // Health Check
                Button(action: { showSymptomSheet = true }) {
                    VStack(spacing: 6) {
                        Image(systemName: "cross.case.fill")
                            .font(.title2)
                            .foregroundStyle(Color.tattooViolet)
                        Text("Health Check")
                            .font(.system(size: 11, weight: .bold))
                            .foregroundStyle(.white)
                    }
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 14)
                    .background(Color.tattooPanel, in: RoundedRectangle(cornerRadius: 12))
                    .overlay(RoundedRectangle(cornerRadius: 12).stroke(Color.tattooViolet.opacity(0.3), lineWidth: 1))
                }

                // Compare Day 0
                Button(action: { showComparisonSheet = true }) {
                    VStack(spacing: 6) {
                        Image(systemName: "arrow.left.and.right.square.fill")
                            .font(.title2)
                            .foregroundStyle(Color(red: 0.35, green: 0.75, blue: 0.85))
                        Text("Compare")
                            .font(.system(size: 11, weight: .bold))
                            .foregroundStyle(.white)
                    }
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 14)
                    .background(Color.tattooPanel, in: RoundedRectangle(cornerRadius: 12))
                    .overlay(RoundedRectangle(cornerRadius: 12).stroke(Color.white.opacity(0.12), lineWidth: 1))
                }
            }

            // 4. Daily Care Routine Checklist
            VStack(alignment: .leading, spacing: 12) {
                HStack {
                    SectionTitle(text: "Daily Care Routine")
                    Spacer()
                    Text("\(healingStore.todayCompletedTasks.count)/\(healingStore.dailyCareItems.count) done")
                        .font(.caption.weight(.bold))
                        .foregroundStyle(Color.tattooGold)
                }

                ForEach(healingStore.dailyCareItems) { item in
                    let isDone = healingStore.todayCompletedTasks.contains(item.id)
                    Button(action: {
                        healingStore.toggleDailyTask(item.id)
                    }) {
                        HStack(spacing: 12) {
                            Image(systemName: isDone ? "checkmark.circle.fill" : "circle")
                                .font(.title3)
                                .foregroundStyle(isDone ? .green : .secondary)

                            VStack(alignment: .leading, spacing: 3) {
                                Text(item.title)
                                    .font(.headline)
                                    .foregroundStyle(isDone ? Color.tattooInk.opacity(0.7) : Color.tattooInk)
                                    .strikethrough(isDone, color: .secondary)
                                Text(item.subtitle)
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                            Spacer()
                            Text("+\(item.rewardBits) Bits")
                                .font(.system(size: 10, weight: .black))
                                .foregroundStyle(Color.tattooGold)
                                .padding(.horizontal, 8)
                                .padding(.vertical, 4)
                                .background(Color.tattooGold.opacity(0.12), in: Capsule())
                        }
                        .padding(.vertical, 6)
                    }
                    .buttonStyle(.plain)
                }
            }
            .padding()
            .background(Color.tattooPanel, in: RoundedRectangle(cornerRadius: 14))

            // 5. Photo Journal & Timeline
            VStack(alignment: .leading, spacing: 14) {
                HStack {
                    SectionTitle(text: "Visual Photo Timeline")
                    Spacer()
                    Label("\(healingStore.activeEntries.count) logs", systemImage: "photo.stack")
                        .font(.caption.weight(.bold))
                        .foregroundStyle(.secondary)
                }

                if healingStore.activeEntries.isEmpty {
                    VStack(spacing: 10) {
                        Image(systemName: "camera.badge.plus")
                            .font(.largeTitle)
                            .foregroundStyle(Color.tattooGold)
                        Text("No healing photos logged yet")
                            .font(.subheadline.weight(.bold))
                            .foregroundStyle(Color.tattooInk)
                        Text("Capture daily photos to monitor pigment retention and skin texture.")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                            .multilineTextAlignment(.center)
                    }
                    .frame(maxWidth: .infinity)
                    .padding(24)
                    .background(Color.black.opacity(0.3), in: RoundedRectangle(cornerRadius: 12))
                } else {
                    ForEach(healingStore.activeEntries) { entry in
                        JournalEntryRow(entry: entry, store: healingStore)
                    }
                }
            }
            .padding()
            .background(Color.tattooPanel, in: RoundedRectangle(cornerRadius: 14))

            // 6. Stage-by-Stage Protocols
            VStack(alignment: .leading, spacing: 12) {
                SectionTitle(text: "Healing Protocols & Milestones")
                ForEach(HealingPhase.allCases) { phase in
                    PhaseMilestoneAccordion(phase: phase)
                }
            }
            .padding()
            .background(Color.tattooPanel, in: RoundedRectangle(cornerRadius: 14))

            // 7. Needle Bot Consultation Shortcut
            VStack(alignment: .leading, spacing: 12) {
                SectionTitle(text: "AI Aftercare Companion")
                HStack(spacing: 12) {
                    Image(systemName: "sparkles")
                        .font(.title)
                        .foregroundStyle(Color.tattooGold)
                    VStack(alignment: .leading, spacing: 2) {
                        Text("Ask Needle Bot")
                            .font(.headline.weight(.black))
                            .foregroundStyle(Color.tattooInk)
                        Text("Instant answers on wraps, itching, lotions, workouts, and swimming.")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                    }
                }

                NavigationLink {
                    NeedleBotView()
                } label: {
                    Label("Chat with Needle Bot", systemImage: "sparkles")
                        .frame(maxWidth: .infinity)
                }
                .buttonStyle(.borderedProminent)
                .tint(Color.tattooViolet)
            }
            .padding()
            .background(Color.tattooPanel, in: RoundedRectangle(cornerRadius: 14))
        }
        .sheet(isPresented: $showNewTattooSheet) {
            NewTattooSheetView(store: healingStore)
        }
        .sheet(isPresented: $showLogPhotoSheet) {
            LogHealingPhotoSheetView(store: healingStore)
        }
        .sheet(isPresented: $showSymptomSheet) {
            SymptomEvaluatorSheetView()
        }
        .sheet(isPresented: $showComparisonSheet) {
            HealingComparisonView(store: healingStore)
        }
    }
}

private struct JournalEntryRow: View {
    let entry: HealingJournalEntry
    @ObservedObject var store: HealingTrackerStore

    var body: some View {
        VStack(alignment: .leading, spacing: 10) {
            HStack {
                Text("Day \(entry.dayNumber)")
                    .font(.system(size: 15, weight: .black))
                    .foregroundStyle(Color.tattooGold)

                Text("• \(entry.date.formatted(date: .abbreviated, time: .omitted))")
                    .font(.caption)
                    .foregroundStyle(.secondary)

                Spacer()

                Button(action: {
                    store.deleteEntry(id: entry.id)
                }) {
                    Image(systemName: "trash")
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }
            }

            if let photo = store.getPhoto(for: entry) {
                Image(uiImage: photo)
                    .resizable()
                    .scaledToFill()
                    .frame(height: 180)
                    .clipShape(RoundedRectangle(cornerRadius: 10))
            }

            if !entry.notes.isEmpty {
                Text(entry.notes)
                    .font(.subheadline)
                    .foregroundStyle(.secondary)
            }

            if !entry.symptoms.isEmpty {
                HStack(spacing: 6) {
                    ForEach(entry.symptoms) { symptom in
                        Text(symptom.rawValue)
                            .font(.system(size: 10, weight: .bold))
                            .padding(.horizontal, 8)
                            .padding(.vertical, 3)
                            .background(
                                symptom.isWarning ? Color.red.opacity(0.2) : Color.tattooViolet.opacity(0.2),
                                in: Capsule()
                            )
                            .foregroundStyle(symptom.isWarning ? .red : Color.tattooInk)
                    }
                }
            }
        }
        .padding(12)
        .background(Color.black.opacity(0.35), in: RoundedRectangle(cornerRadius: 12))
        .overlay(RoundedRectangle(cornerRadius: 12).stroke(Color.white.opacity(0.08), lineWidth: 1))
    }
}

private struct PhaseMilestoneAccordion: View {
    let phase: HealingPhase
    @State private var isExpanded = false

    var body: some View {
        VStack(alignment: .leading, spacing: 8) {
            Button(action: {
                withAnimation(.spring(response: 0.35, dampingFraction: 0.8)) {
                    isExpanded.toggle()
                }
            }) {
                HStack {
                    Circle()
                        .fill(phase.themeColor)
                        .frame(width: 10, height: 10)
                    Text(phase.rawValue)
                        .font(.headline)
                        .foregroundStyle(Color.tattooInk)
                    Spacer()
                    Image(systemName: isExpanded ? "chevron.up" : "chevron.down")
                        .font(.caption.weight(.bold))
                        .foregroundStyle(.secondary)
                }
                .padding(.vertical, 6)
            }
            .buttonStyle(.plain)

            if isExpanded {
                Text(phase.description)
                    .font(.caption)
                    .foregroundStyle(.secondary)
                    .lineSpacing(3)
                    .padding(.leading, 18)
                    .padding(.bottom, 6)
                    .transition(.opacity.combined(with: .move(edge: .top)))
            }
        }
        .padding(.vertical, 2)
    }
}
