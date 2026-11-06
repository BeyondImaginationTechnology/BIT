import SwiftUI

struct ClinicalCareHubView: View {
    @EnvironmentObject private var store: HealthStore
    @Environment(\.dismiss) private var dismiss
    @State private var selectedCareTab: PractitionerType = .familyDoctor

    @State private var showingAddPrescriptionSheet: Bool = false
    @State private var showingAddAppointmentSheet: Bool = false
    @State private var showingAddQuestionSheet: Bool = false
    @State private var showingDentalHubSheet: Bool = false

    private var clinicalDossierSummary: String {
        var report = "=== PROVINCIAL CLINICAL INTAKE DOSSIER ===\n"
        report += "Jurisdiction: British Columbia (Island Health / Nanaimo Region)\n"
        report += "Patient Name: \(store.selectedMember.name)\n"
        report += "Age / Demographics: \(store.selectedMember.ageSummary) (\(store.selectedMember.relationship))\n"
        report += "Date Generated: \(Date.now.formatted(date: .long, time: .shortened))\n"
        report += "Clinical Readiness Score: \(store.clinicalReadinessScore)%\n\n"

        report += "--- 1. OBJECTIVE VITAL & MOVEMENT BASELINES (CoreMotion Pedometer) ---\n"
        report += "• Today's Steps: \(StepTrackerManager.shared.todaySteps) (Goal: \(StepTrackerManager.shared.dailyStepGoal))\n"
        report += "• Active Walking Distance: \(String(format: "%.2f", StepTrackerManager.shared.todayDistanceMiles)) miles\n"
        report += "• Estimated Active Caloric Burn: \(StepTrackerManager.shared.todayCaloriesEstimated) kcal\n"
        report += "• Flights of Stairs Climbed: \(StepTrackerManager.shared.todayFloors)\n\n"

        report += "--- 2. CIRCADIAN RHYTHM & SLEEP-WAKE BASELINE ---\n"
        report += "• Morning Wake Alarm: 05:45 AM (Daily prayer & Daily Breath devotional consistency)\n"
        report += "• Evening Transition: Dinner scheduled at 5:00 PM, 10:00 PM wind down\n\n"

        report += "--- 3. HYDRATION & NUTRITION BASELINE ---\n"
        report += "• Hydration Container: 32 oz Gatorade Sports Bottle tracked in 8 oz increments\n"
        let waterTasks = store.dailyPrompts.filter { $0.type == .water && $0.state == .completed }
        report += "• Today's Water Completed: \(waterTasks.count * 8) oz (\(waterTasks.count) check-ins)\n\n"

        report += "--- 4. SUBSTANCE & HERB TRANSPARENCY ---\n"
        let herbTasks = store.dailyPrompts.filter { $0.type == .herb && $0.state == .completed }
        if herbTasks.isEmpty {
            report += "• Herb / Smoke: Scheduled evening micro-doses logged in grams.\n"
        } else {
            for h in herbTasks {
                report += "• Herb Logged at \(h.scheduledTime.formatted(date: .omitted, time: .shortened)): \(h.loggedText ?? "Logged in grams")\n"
            }
        }
        report += "\n"

        report += "--- 5. VISION & OPTOMETRY PRESCRIPTION ---\n"
        if let latestVision = store.visionPrescriptions.first {
            report += "• Prescription Date: \(latestVision.date.formatted(date: .numeric, time: .omitted)) (\(latestVision.clinic))\n"
            report += "  - OD (Right Eye): SPH \(latestVision.odSphere) | CYL \(latestVision.odCylinder) | Axis \(latestVision.odAxis)\n"
            report += "  - OS (Left Eye): SPH \(latestVision.osSphere) | CYL \(latestVision.osCylinder) | Axis \(latestVision.osAxis)\n"
            report += "  - Pupillary Distance (PD): \(latestVision.pupillaryDistance) mm\n"
            report += "  - Lens Type: \(latestVision.glassesType)\n"
        } else {
            report += "• Vision: No current prescription on file. Routine eye exam recommended.\n"
        }
        report += "\n"

        report += "--- 6. ORAL & DENTAL HEALTH STATUS ---\n"
        report += "• Brushing Consistency Streak: \(store.dentalBrushingStreak) days\n"
        report += "• High-Resolution Photo Records: \(store.dentalRecords.count) reference photos (Vision ML Kit)\n"
        let flossedCount = store.dentalRecords.filter { $0.flossed }.count
        report += "• Flossing Compliance: \(flossedCount) / \(max(store.dentalRecords.count, 1)) recorded sessions\n\n"

        report += "--- 7. QUESTIONS & TOPICS FOR PRACTITIONER ---\n"
        let pendingQ = store.practitionerQuestions.filter { !$0.isDiscussed }
        if pendingQ.isEmpty {
            report += "• Routine clinical baseline review and family doctor attachment.\n"
        } else {
            for q in pendingQ {
                report += "• [\(q.practitionerType.rawValue)] \(q.question)\n"
            }
        }

        return report
    }

    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 18) {
                    // Hero Score & Export Card
                    ClinicalReadinessHeroCard(
                        score: store.clinicalReadinessScore,
                        dossierSummary: clinicalDossierSummary
                    )

                    // Care Pillar Picker (Doctor, Optometrist, Dentist)
                    CarePillarPicker(selectedTab: $selectedCareTab)

                    // Pillar Details
                    switch selectedCareTab {
                    case .familyDoctor:
                        FamilyDoctorCareSection(
                            onAddQuestion: { showingAddQuestionSheet = true }
                        )
                    case .optometrist:
                        OptometristCareSection(
                            prescriptions: store.visionPrescriptions,
                            onAddPrescription: { showingAddPrescriptionSheet = true },
                            onDeletePrescription: { id in store.deleteVisionPrescription(id) }
                        )
                    case .dentist:
                        DentistCareSection(
                            dentalRecordsCount: store.dentalRecords.count,
                            brushingStreak: store.dentalBrushingStreak,
                            onOpenDentalHub: { showingDentalHubSheet = true }
                        )
                    }

                    // Unified Questions Notebook
                    PractitionerQuestionsCard(
                        questions: store.practitionerQuestions,
                        onAdd: { showingAddQuestionSheet = true },
                        onToggle: { id in store.togglePractitionerQuestion(id) },
                        onDelete: { id in store.deletePractitionerQuestion(id) }
                    )

                    Spacer(minLength: 30)
                }
                .padding(.top, 12)
            }
            .background(Color.healthBackground.ignoresSafeArea())
            .navigationTitle("Clinical Care & Dossier")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Close") { dismiss() }
                }
            }
            .sheet(isPresented: $showingAddPrescriptionSheet) {
                AddVisionPrescriptionSheet { prescription in
                    store.saveVisionPrescription(prescription)
                }
            }
            .sheet(isPresented: $showingAddQuestionSheet) {
                AddPractitionerQuestionSheet(defaultType: selectedCareTab) { text, type in
                    store.addPractitionerQuestion(text: text, type: type)
                }
            }
            .sheet(isPresented: $showingDentalHubSheet) {
                DentalHealthHubView()
            }
        }
    }
}

// MARK: - Hero Readiness Card

struct ClinicalReadinessHeroCard: View {
    let score: Int
    let dossierSummary: String
    @State private var showCopiedAlert: Bool = false

    var body: some View {
        VStack(spacing: 14) {
            HStack(spacing: 14) {
                ZStack {
                    Circle()
                        .stroke(Color.healthPanelSoft, lineWidth: 8)
                        .frame(width: 72, height: 72)
                    Circle()
                        .trim(from: 0, to: CGFloat(Double(score) / 100.0))
                        .stroke(
                            LinearGradient(
                                colors: [Color.healthTeal, Color.healthPurple],
                                startPoint: .topLeading,
                                endPoint: .bottomTrailing
                            ),
                            style: StrokeStyle(lineWidth: 8, lineCap: .round)
                        )
                        .frame(width: 72, height: 72)
                        .rotationEffect(.degrees(-90))

                    Text("\(score)%")
                        .font(.headline.weight(.black))
                        .foregroundStyle(.black)
                }

                VStack(alignment: .leading, spacing: 3) {
                    Text("Doctor Readiness Dossier")
                        .font(.headline.weight(.black))
                        .foregroundStyle(.black)
                    Text("Objective 30-day baseline for Family Doctors, Optometrists, and Dentists in BC.")
                        .font(.caption)
                        .foregroundStyle(.secondary)
                        .lineSpacing(2)
                }

                Spacer()
            }

            Divider()

            HStack(spacing: 10) {
                Button(action: {
                    ShareSheetBridge.share(text: dossierSummary)
                }) {
                    HStack(spacing: 6) {
                        Image(systemName: "square.and.arrow.up.fill")
                        Text("Share Dossier")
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
                    ShareSheetBridge.copyToClipboard(text: dossierSummary)
                    showCopiedAlert = true
                    DispatchQueue.main.asyncAfter(deadline: .now() + 2.5) {
                        showCopiedAlert = false
                    }
                }) {
                    HStack(spacing: 6) {
                        Image(systemName: showCopiedAlert ? "checkmark.circle.fill" : "doc.on.doc.fill")
                        Text(showCopiedAlert ? "Copied!" : "Copy Text")
                    }
                    .font(.subheadline.weight(.bold))
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 12)
                    .background(showCopiedAlert ? Color.green : Color.healthPurple.opacity(0.12))
                    .foregroundStyle(showCopiedAlert ? .white : Color.healthPurple)
                    .cornerRadius(12)
                }
            }
        }
        .padding(18)
        .background(Color.white)
        .cornerRadius(20)
        .overlay(
            RoundedRectangle(cornerRadius: 20)
                .stroke(Color.healthTeal.opacity(0.35), lineWidth: 1.5)
        )
        .padding(.horizontal)
    }
}

// MARK: - Care Pillar Picker

struct CarePillarPicker: View {
    @Binding var selectedTab: PractitionerType

    var body: some View {
        HStack(spacing: 8) {
            ForEach(PractitionerType.allCases) { type in
                let isSelected = selectedTab == type
                Button(action: {
                    withAnimation { selectedTab = type }
                }) {
                    HStack(spacing: 5) {
                        Image(systemName: type.systemImage)
                            .font(.caption)
                        Text(type.rawValue.components(separatedBy: " ").first ?? "")
                            .font(.caption.weight(.bold))
                    }
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 10)
                    .background(isSelected ? Color.healthTeal : Color.white)
                    .foregroundStyle(isSelected ? .white : .black)
                    .cornerRadius(12)
                    .overlay(
                        RoundedRectangle(cornerRadius: 12)
                            .stroke(isSelected ? Color.clear : Color.black.opacity(0.12), lineWidth: 1)
                    )
                }
            }
        }
        .padding(.horizontal)
    }
}

// MARK: - Family Doctor Care Section

struct FamilyDoctorCareSection: View {
    let onAddQuestion: () -> Void

    var body: some View {
        VStack(spacing: 12) {
            // BC Health Connect Registry Card
            VStack(alignment: .leading, spacing: 10) {
                HStack {
                    ZStack {
                        Circle()
                            .fill(Color.healthPurple.opacity(0.12))
                            .frame(width: 38, height: 38)
                        Image(systemName: "cross.fill")
                            .font(.caption)
                            .foregroundStyle(Color.healthPurple)
                    }

                    VStack(alignment: .leading, spacing: 2) {
                        Text("BC Health Connect Registry")
                            .font(.subheadline.weight(.black))
                            .foregroundStyle(.black)
                        Text("Island Health / Nanaimo Family Doctor Registry")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                    }
                    Spacer()
                }

                Text("Registering links you with local family physicians and nurse practitioners taking on new patients in Nanaimo.")
                    .font(.caption)
                    .foregroundStyle(.black.opacity(0.75))

                HStack(spacing: 10) {
                    Link(destination: URL(string: "https://www.healthlinkbc.ca/health-connect-registry")!) {
                        HStack {
                            Image(systemName: "safari.fill")
                            Text("Open BC Registry")
                        }
                        .font(.caption.weight(.bold))
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 9)
                        .background(Color.healthPurple)
                        .foregroundStyle(.white)
                        .cornerRadius(10)
                    }

                    Link(destination: URL(string: "tel:811")!) {
                        HStack {
                            Image(systemName: "phone.fill")
                            Text("Call 8-1-1")
                        }
                        .font(.caption.weight(.bold))
                        .padding(.horizontal, 14)
                        .padding(.vertical, 9)
                        .background(Color.healthPanelSoft)
                        .foregroundStyle(.black)
                        .cornerRadius(10)
                    }
                }
            }
            .padding(16)
            .background(Color.white)
            .cornerRadius(16)
            .overlay(
                RoundedRectangle(cornerRadius: 16)
                    .stroke(Color.black.opacity(0.12), lineWidth: 1)
            )
            .padding(.horizontal)

            // Nanaimo Urgent & Primary Care Centre (UPCC) Card
            VStack(alignment: .leading, spacing: 8) {
                HStack {
                    Text("NANAIMO PRIMARY CARE (UNATTACHED INTAKE)")
                        .font(.caption2.weight(.black))
                        .foregroundStyle(Color.healthTeal)
                    Spacer()
                }

                Text("Nanaimo UPCC (Prideaux St)")
                    .font(.subheadline.weight(.black))
                    .foregroundStyle(.black)
                Text("203–285 Prideaux St · (250) 739-5555\nWalk-in & same-day primary care. Doctors can evaluate attachment when you bring your organized Beyond Health baseline.")
                    .font(.caption)
                    .foregroundStyle(.secondary)
                    .lineSpacing(2)

                HStack {
                    Link(destination: URL(string: "tel:2507395555")!) {
                        Label("Call Nanaimo UPCC", systemImage: "phone.fill")
                            .font(.caption.weight(.bold))
                            .foregroundStyle(Color.healthTeal)
                    }
                    Spacer()
                    Link(destination: URL(string: "https://maps.apple.com/?address=285+Prideaux+St,Nanaimo,BC")!) {
                        Label("Directions", systemImage: "map.fill")
                            .font(.caption.weight(.bold))
                            .foregroundStyle(.secondary)
                    }
                }
                .padding(.top, 4)
            }
            .padding(16)
            .background(Color.white)
            .cornerRadius(16)
            .overlay(
                RoundedRectangle(cornerRadius: 16)
                    .stroke(Color.black.opacity(0.12), lineWidth: 1)
            )
            .padding(.horizontal)
        }
    }
}

// MARK: - Optometrist & Glasses Care Section

struct OptometristCareSection: View {
    let prescriptions: [VisionPrescription]
    let onAddPrescription: () -> Void
    let onDeletePrescription: (UUID) -> Void

    var body: some View {
        VStack(spacing: 12) {
            // Glasses Prescription Card
            VStack(alignment: .leading, spacing: 12) {
                HStack {
                    VStack(alignment: .leading, spacing: 2) {
                        Text("Glasses & Vision Prescription")
                            .font(.subheadline.weight(.black))
                            .foregroundStyle(.black)
                        Text("OD (Right Eye) · OS (Left Eye) · PD")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                    }
                    Spacer()
                    Button(action: onAddPrescription) {
                        Label("Update", systemImage: "plus")
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .background(Color.healthTeal)
                            .foregroundStyle(.white)
                            .clipShape(Capsule())
                    }
                }

                if let latest = prescriptions.first {
                    VStack(spacing: 8) {
                        HStack {
                            Text(latest.clinic.isEmpty ? "Prescription" : latest.clinic)
                                .font(.caption.weight(.black))
                                .foregroundStyle(Color.healthPurple)
                            Spacer()
                            Text(latest.date.formatted(date: .numeric, time: .omitted))
                                .font(.caption2)
                                .foregroundStyle(.secondary)
                        }

                        // OD Table Row
                        HStack {
                            Text("OD (Right):")
                                .font(.caption.weight(.bold))
                                .frame(width: 80, alignment: .leading)
                            Text("SPH: \(latest.odSphere.isEmpty ? "0.00" : latest.odSphere)")
                            Spacer()
                            Text("CYL: \(latest.odCylinder.isEmpty ? "0.00" : latest.odCylinder)")
                            Spacer()
                            Text("Axis: \(latest.odAxis.isEmpty ? "0" : latest.odAxis)")
                        }
                        .font(.caption.weight(.semibold))
                        .padding(8)
                        .background(Color.healthPanelSoft.opacity(0.6))
                        .cornerRadius(8)

                        // OS Table Row
                        HStack {
                            Text("OS (Left):")
                                .font(.caption.weight(.bold))
                                .frame(width: 80, alignment: .leading)
                            Text("SPH: \(latest.osSphere.isEmpty ? "0.00" : latest.osSphere)")
                            Spacer()
                            Text("CYL: \(latest.osCylinder.isEmpty ? "0.00" : latest.osCylinder)")
                            Spacer()
                            Text("Axis: \(latest.osAxis.isEmpty ? "0" : latest.osAxis)")
                        }
                        .font(.caption.weight(.semibold))
                        .padding(8)
                        .background(Color.healthPanelSoft.opacity(0.6))
                        .cornerRadius(8)

                        if !latest.pupillaryDistance.isEmpty {
                            HStack {
                                Text("Pupillary Distance (PD):")
                                    .font(.caption.weight(.bold))
                                Spacer()
                                Text("\(latest.pupillaryDistance) mm")
                                    .font(.caption.weight(.black))
                                    .foregroundStyle(Color.healthTeal)
                            }
                            .padding(.top, 2)
                        }

                        if !latest.glassesType.isEmpty {
                            HStack {
                                Text("Lens Coating / Type:")
                                    .font(.caption.weight(.bold))
                                Spacer()
                                Text(latest.glassesType)
                                    .font(.caption.weight(.semibold))
                                    .foregroundStyle(.secondary)
                            }
                        }
                    }
                } else {
                    HStack {
                        Image(systemName: "eyeglasses")
                            .font(.title2)
                            .foregroundStyle(.secondary)
                        VStack(alignment: .leading, spacing: 2) {
                            Text("No Prescription Recorded")
                                .font(.caption.weight(.bold))
                            Text("Tap 'Update' to store your Sphere, Cylinder, and PD values for appointments.")
                                .font(.caption2)
                                .foregroundStyle(.secondary)
                        }
                    }
                    .padding(.vertical, 8)
                }
            }
            .padding(16)
            .background(Color.white)
            .cornerRadius(16)
            .overlay(
                RoundedRectangle(cornerRadius: 16)
                    .stroke(Color.black.opacity(0.12), lineWidth: 1)
            )
            .padding(.horizontal)

            // Nanaimo Optometry Clinics Card
            VStack(alignment: .leading, spacing: 6) {
                Text("NANAIMO EYE EXAMS & OPTOMETRY")
                    .font(.caption2.weight(.black))
                    .foregroundStyle(Color.healthPurple)

                Text("• Specsavers (Woodgrove / Port Place Nanaimo) — Eye exams & glasses\n• FYidoctors Nanaimo — Comprehensive optometrist health exams\n• Island Eyecare — Eyewear & contact lens fittings")
                    .font(.caption)
                    .foregroundStyle(.secondary)
                    .lineSpacing(3)
            }
            .padding(16)
            .frame(maxWidth: .infinity, alignment: .leading)
            .background(Color.white)
            .cornerRadius(16)
            .overlay(
                RoundedRectangle(cornerRadius: 16)
                    .stroke(Color.black.opacity(0.12), lineWidth: 1)
            )
            .padding(.horizontal)
        }
    }
}

// MARK: - Dentist Care Section

struct DentistCareSection: View {
    let dentalRecordsCount: Int
    let brushingStreak: Int
    let onOpenDentalHub: () -> Void

    var body: some View {
        VStack(spacing: 12) {
            VStack(alignment: .leading, spacing: 12) {
                HStack {
                    ZStack {
                        Circle()
                            .fill(Color.healthTeal.opacity(0.12))
                            .frame(width: 40, height: 40)
                        Image(systemName: "mouth.fill")
                            .font(.headline)
                            .foregroundStyle(Color.healthTeal)
                    }

                    VStack(alignment: .leading, spacing: 2) {
                        Text("Dental & Oral Health Hub")
                            .font(.subheadline.weight(.black))
                            .foregroundStyle(.black)
                        Text("\(dentalRecordsCount) photo references · \(brushingStreak) day streak")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                    }
                    Spacer()

                    Button(action: onOpenDentalHub) {
                        Text("Open Hub")
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .background(Color.healthTeal)
                            .foregroundStyle(.white)
                            .clipShape(Capsule())
                    }
                }

                Text("Your ML Kit teeth photos, gum scores, and flossing streaks are compiled into an exportable report ready for dental cleanings.")
                    .font(.caption)
                    .foregroundStyle(.secondary)

                HStack(spacing: 12) {
                    HStack {
                        Image(systemName: "flame.fill")
                            .foregroundStyle(.orange)
                        Text("\(brushingStreak) Days Streak")
                            .font(.caption.weight(.bold))
                    }
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 8)
                    .background(Color.healthPanelSoft)
                    .cornerRadius(10)

                    HStack {
                        Image(systemName: "camera.fill")
                            .foregroundStyle(Color.healthTeal)
                        Text("\(dentalRecordsCount) Photos")
                            .font(.caption.weight(.bold))
                    }
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 8)
                    .background(Color.healthPanelSoft)
                    .cornerRadius(10)
                }
            }
            .padding(16)
            .background(Color.white)
            .cornerRadius(16)
            .overlay(
                RoundedRectangle(cornerRadius: 16)
                    .stroke(Color.black.opacity(0.12), lineWidth: 1)
            )
            .padding(.horizontal)
        }
    }
}

// MARK: - Practitioner Questions Notebook

struct PractitionerQuestionsCard: View {
    let questions: [DoctorQuestion]
    let onAdd: () -> Void
    let onToggle: (UUID) -> Void
    let onDelete: (UUID) -> Void

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {
            HStack {
                VStack(alignment: .leading, spacing: 2) {
                    Text("Questions for Your Practitioners")
                        .font(.subheadline.weight(.black))
                        .foregroundStyle(.black)
                    Text("Jot down symptoms or questions so you never forget during appointments.")
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }
                Spacer()
                Button(action: onAdd) {
                    Image(systemName: "plus.circle.fill")
                        .font(.title3)
                        .foregroundStyle(Color.healthTeal)
                }
            }

            if questions.isEmpty {
                Text("No questions saved yet. Tap '+' to add a note for your Doctor, Optometrist, or Dentist.")
                    .font(.caption)
                    .foregroundStyle(.secondary)
                    .padding(.vertical, 8)
            } else {
                VStack(spacing: 8) {
                    ForEach(questions) { q in
                        PractitionerQuestionRow(
                            question: q,
                            onToggle: onToggle,
                            onDelete: onDelete
                        )
                    }
                }
            }
        }
        .padding(16)
        .background(Color.white)
        .cornerRadius(16)
        .overlay(
            RoundedRectangle(cornerRadius: 16)
                .stroke(Color.black.opacity(0.12), lineWidth: 1)
        )
        .padding(.horizontal)
    }
}

struct PractitionerQuestionRow: View {
    let question: DoctorQuestion
    let onToggle: (UUID) -> Void
    let onDelete: (UUID) -> Void

    var body: some View {
        HStack(alignment: .top, spacing: 10) {
            Button(action: { onToggle(question.id) }) {
                Image(systemName: question.isDiscussed ? "checkmark.circle.fill" : "circle")
                    .foregroundStyle(question.isDiscussed ? Color.green : Color.secondary)
            }
            .padding(.top, 2)

            VStack(alignment: .leading, spacing: 2) {
                Text(question.question)
                    .font(.subheadline.weight(.semibold))
                    .foregroundStyle(question.isDiscussed ? Color.secondary : Color.black)
                    .strikethrough(question.isDiscussed)
                Text(question.practitionerType.rawValue)
                    .font(.caption2.weight(.bold))
                    .foregroundStyle(Color.healthPurple)
            }

            Spacer()

            Button(action: { onDelete(question.id) }) {
                Image(systemName: "trash")
                    .font(.caption2)
                    .foregroundStyle(Color.secondary.opacity(0.7))
            }
            .padding(.top, 2)
        }
        .padding(10)
        .background(Color.healthPanelSoft.opacity(0.5))
        .cornerRadius(10)
    }
}

// MARK: - Add Vision Prescription Sheet

struct AddVisionPrescriptionSheet: View {
    @Environment(\.dismiss) private var dismiss
    let onSave: (VisionPrescription) -> Void

    @State private var clinic: String = "Specsavers Nanaimo"
    @State private var odSphere: String = "-1.25"
    @State private var odCylinder: String = "-0.50"
    @State private var odAxis: String = "90"
    @State private var osSphere: String = "-1.50"
    @State private var osCylinder: String = "-0.25"
    @State private var osAxis: String = "85"
    @State private var pd: String = "64"
    @State private var glassesType: String = "Blue-light / Screen & Daily"
    @State private var notes: String = "Anti-glare screen glasses for VIU coding sprints"

    var body: some View {
        NavigationStack {
            Form {
                Section("Clinic / Optometrist") {
                    TextField("e.g. Specsavers Nanaimo, FYidoctors", text: $clinic)
                }

                Section("OD (Right Eye)") {
                    TextField("Sphere (SPH)", text: $odSphere)
                    TextField("Cylinder (CYL)", text: $odCylinder)
                    TextField("Axis", text: $odAxis)
                }

                Section("OS (Left Eye)") {
                    TextField("Sphere (SPH)", text: $osSphere)
                    TextField("Cylinder (CYL)", text: $osCylinder)
                    TextField("Axis", text: $osAxis)
                }

                Section("Pupillary Distance & Lens Type") {
                    TextField("Pupillary Distance (PD in mm)", text: $pd)
                    TextField("Lens Type / Coating", text: $glassesType)
                    TextField("Notes (optional)", text: $notes)
                }
            }
            .navigationTitle("Save Vision Prescription")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel") { dismiss() }
                }
                ToolbarItem(placement: .confirmationAction) {
                    Button("Save") {
                        let prescription = VisionPrescription(
                            date: Date.now,
                            clinic: clinic,
                            odSphere: odSphere,
                            odCylinder: odCylinder,
                            odAxis: odAxis,
                            osSphere: osSphere,
                            osCylinder: osCylinder,
                            osAxis: osAxis,
                            pupillaryDistance: pd,
                            glassesType: glassesType,
                            notes: notes
                        )
                        onSave(prescription)
                        dismiss()
                    }
                }
            }
        }
    }
}

// MARK: - Add Practitioner Question Sheet

struct AddPractitionerQuestionSheet: View {
    @Environment(\.dismiss) private var dismiss
    let defaultType: PractitionerType
    let onSave: (String, PractitionerType) -> Void

    @State private var questionText: String = ""
    @State private var practitionerType: PractitionerType = .familyDoctor

    init(defaultType: PractitionerType = .familyDoctor, onSave: @escaping (String, PractitionerType) -> Void) {
        self.defaultType = defaultType
        self.onSave = onSave
        _practitionerType = State(initialValue: defaultType)
    }

    var body: some View {
        NavigationStack {
            Form {
                Section("Target Practitioner") {
                    Picker("Practitioner", selection: $practitionerType) {
                        ForEach(PractitionerType.allCases) { type in
                            Text(type.rawValue).tag(type)
                        }
                    }
                    .pickerStyle(.segmented)
                }

                Section("Your Question or Symptom") {
                    TextField("e.g. Ask doctor about routine bloodwork, or optometrist about dry eyes during coding", text: $questionText, axis: .vertical)
                        .lineLimit(3...6)
                }
            }
            .navigationTitle("Add Question for Visit")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel") { dismiss() }
                }
                ToolbarItem(placement: .confirmationAction) {
                    Button("Add") {
                        onSave(questionText, practitionerType)
                        dismiss()
                    }
                    .disabled(questionText.trimmingCharacters(in: .whitespaces).isEmpty)
                }
            }
        }
    }
}
