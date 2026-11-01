import SwiftUI

struct DentalHealthHubView: View {
    @EnvironmentObject private var store: HealthStore
    @Environment(\.dismiss) private var dismiss
    @State private var showingTeethScanner = false
    @State private var selectedRecordForDetail: DentalRecord? = nil

    private var averageGumScore: Double {
        guard !store.dentalRecords.isEmpty else { return 4.0 }
        let sum = store.dentalRecords.reduce(0) { $0 + $1.gumHealthScore }
        return Double(sum) / Double(store.dentalRecords.count)
    }

    private var averageWhitenessScore: Double {
        guard !store.dentalRecords.isEmpty else { return 4.0 }
        let sum = store.dentalRecords.reduce(0) { $0 + $1.whitenessScore }
        return Double(sum) / Double(store.dentalRecords.count)
    }

    private var dentistReportSummary: String {
        var report = "=== BEYOND HEALTH DENTAL & TEETH REPORT ===\n"
        report += "Patient: \(store.selectedMember.name)\n"
        report += "Date Generated: \(Date.now.formatted(date: .long, time: .shortened))\n"
        report += "Brushing Consistency Streak: \(store.dentalBrushingStreak) days\n"
        report += "Total Photo References: \(store.dentalRecords.count)\n"
        report += "Average Gum Health Score: \(String(format: "%.1f", averageGumScore)) / 5\n"
        report += "Average Cleanliness/Whiteness: \(String(format: "%.1f", averageWhitenessScore)) / 5\n\n"
        report += "--- RECENT NOTES FOR DENTIST ---\n"
        for rec in store.dentalRecords.prefix(10) {
            let note = rec.notesForDentist.isEmpty ? "Routine clean" : rec.notesForDentist
            report += "• [\(rec.date.formatted(date: .numeric, time: .omitted))] \(rec.sessionType.rawValue) (\(rec.angle.rawValue)): \(note)\n"
        }
        return report
    }

    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 18) {
                    // Top Overview Card
                    VStack(spacing: 12) {
                        HStack {
                            VStack(alignment: .leading, spacing: 4) {
                                Text("Dental & Teeth Health")
                                    .font(.title.weight(.black))
                                    .foregroundStyle(.black)
                                Text("ML Kit photo tracking & dentist references")
                                    .font(.subheadline.weight(.semibold))
                                    .foregroundStyle(.secondary)
                            }
                            Spacer()
                            ZStack {
                                Circle()
                                    .fill(Color.healthTeal.opacity(0.12))
                                    .frame(width: 54, height: 54)
                                Image(systemName: "mouth.fill")
                                    .font(.title2)
                                    .foregroundStyle(Color.healthTeal)
                            }
                        }

                        // Stats Grid
                        HStack(spacing: 10) {
                            statBadge(
                                title: "Brushing Streak",
                                value: "\(store.dentalBrushingStreak) Days",
                                icon: "flame.fill",
                                color: .orange
                            )
                            statBadge(
                                title: "Photo References",
                                value: "\(store.dentalRecords.count)",
                                icon: "photo.stack.fill",
                                color: Color.healthPurple
                            )
                            statBadge(
                                title: "Avg Gum Score",
                                value: "\(String(format: "%.1f", averageGumScore)) / 5",
                                icon: "star.fill",
                                color: Color.healthGold
                            )
                        }
                    }
                    .padding(18)
                    .background(Color.white)
                    .cornerRadius(20)
                    .overlay(
                        RoundedRectangle(cornerRadius: 20)
                            .stroke(Color.black.opacity(0.12), lineWidth: 1)
                    )
                    .padding(.horizontal)

                    // Quick Action: Take New Teeth Photo
                    Button(action: {
                        showingTeethScanner = true
                    }) {
                        HStack(spacing: 10) {
                            Image(systemName: "camera.viewfinder")
                                .font(.title3.weight(.bold))
                            Text("Take Teeth Photo with ML Kit")
                                .font(.headline.weight(.black))
                        }
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 16)
                        .background(Color.healthTeal)
                        .foregroundStyle(.white)
                        .cornerRadius(16)
                        .shadow(color: Color.healthTeal.opacity(0.35), radius: 8, y: 4)
                    }
                    .padding(.horizontal)

                    // Dentist Appointment Reference Card
                    VStack(alignment: .leading, spacing: 10) {
                        HStack {
                            Label("DENTIST APPOINTMENT REFERENCE", systemImage: "cross.case.fill")
                                .font(.caption.weight(.black))
                                .foregroundStyle(Color.healthPurple)
                            Spacer()
                            Button(action: {
                                ShareSheetBridge.share(text: dentistReportSummary)
                            }) {
                                Label("Export Report", systemImage: "square.and.arrow.up")
                                    .font(.caption.weight(.bold))
                                    .padding(.horizontal, 10)
                                    .padding(.vertical, 5)
                                    .background(Color.healthPurple.opacity(0.12))
                                    .foregroundStyle(Color.healthPurple)
                                    .clipShape(Capsule())
                            }
                        }

                        Text("Show this timeline and photo progression to your dentist or dental hygienist during routine cleanings or appointments.")
                            .font(.caption)
                            .foregroundStyle(.secondary)

                        // Highlight Notes
                        let recentNotes = store.dentalRecords.filter { !$0.notesForDentist.isEmpty }
                        if recentNotes.isEmpty {
                            Text("No special symptoms or notes recorded yet. Teeth tracking records will appear here.")
                                .font(.caption.weight(.semibold))
                                .foregroundStyle(.secondary)
                                .padding(.top, 4)
                        } else {
                            VStack(alignment: .leading, spacing: 6) {
                                ForEach(recentNotes.prefix(3)) { rec in
                                    HStack(alignment: .top, spacing: 6) {
                                        Image(systemName: "note.text")
                                            .font(.caption2)
                                            .foregroundStyle(Color.healthPurple)
                                        Text("[\(rec.date.formatted(date: .numeric, time: .omitted))] \(rec.notesForDentist)")
                                            .font(.caption.weight(.bold))
                                            .foregroundStyle(.black)
                                    }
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
                            .stroke(Color.healthPurple.opacity(0.25), lineWidth: 1.5)
                    )
                    .padding(.horizontal)

                    // Teeth Photo History Gallery
                    VStack(alignment: .leading, spacing: 12) {
                        Text("TEETH PHOTO PROGRESSION GALLERY")
                            .font(.caption2.weight(.black))
                            .foregroundStyle(.secondary)
                            .padding(.horizontal)

                        if store.dentalRecords.isEmpty {
                            HealthPanel {
                                VStack(spacing: 8) {
                                    Image(systemName: "camera.badge.ellipsis")
                                        .font(.system(size: 38))
                                        .foregroundStyle(Color.healthTeal)
                                    Text("No Teeth Photos Yet")
                                        .font(.headline.weight(.black))
                                        .foregroundStyle(.black)
                                    Text("Capture your first teeth photo during morning or evening brushing.")
                                        .font(.subheadline)
                                        .foregroundStyle(.secondary)
                                        .multilineTextAlignment(.center)
                                }
                                .frame(maxWidth: .infinity)
                                .padding(.vertical, 16)
                            }
                            .padding(.horizontal)
                        } else {
                            LazyVGrid(columns: [GridItem(.flexible()), GridItem(.flexible())], spacing: 14) {
                                ForEach(store.dentalRecords) { record in
                                    DentalPhotoCard(record: record) {
                                        selectedRecordForDetail = record
                                    }
                                }
                            }
                            .padding(.horizontal)
                        }
                    }

                    Spacer(minLength: 40)
                }
                .padding(.vertical)
            }
            .background(Color.healthBackground.ignoresSafeArea())
            .navigationTitle("Dental Health")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Close") { dismiss() }
                }
            }
            .sheet(isPresented: $showingTeethScanner) {
                TeethVisionScannerView()
            }
            .sheet(item: $selectedRecordForDetail) { record in
                DentalRecordDetailSheet(record: record)
            }
        }
    }

    private func statBadge(title: String, value: String, icon: String, color: Color) -> some View {
        VStack(alignment: .leading, spacing: 4) {
            HStack(spacing: 4) {
                Image(systemName: icon)
                    .font(.caption2)
                    .foregroundStyle(color)
                Text(title)
                    .font(.caption2.weight(.bold))
                    .foregroundStyle(.secondary)
            }
            Text(value)
                .font(.headline.weight(.black))
                .foregroundStyle(.black)
        }
        .frame(maxWidth: .infinity, alignment: .leading)
        .padding(10)
        .background(Color.healthPanelSoft)
        .cornerRadius(12)
    }
}

// MARK: - Photo Card

struct DentalPhotoCard: View {
    let record: DentalRecord
    let onTap: () -> Void
    @EnvironmentObject private var store: HealthStore

    var body: some View {
        Button(action: onTap) {
            VStack(alignment: .leading, spacing: 8) {
                ZStack {
                    RoundedRectangle(cornerRadius: 14)
                        .fill(Color.healthPanelSoft)
                        .frame(height: 130)

                    if let fileName = record.imageFileName,
                       let uiImage = store.loadDentalImage(fileName: fileName) {
                        Image(uiImage: uiImage)
                            .resizable()
                            .scaledToFill()
                            .frame(height: 130)
                            .clipShape(RoundedRectangle(cornerRadius: 14))
                    } else {
                        Image(systemName: "mouth.fill")
                            .font(.system(size: 36))
                            .foregroundStyle(Color.healthTeal)
                    }

                    // Date Badge
                    VStack {
                        HStack {
                            Text(record.date.formatted(date: .numeric, time: .omitted))
                                .font(.caption2.weight(.heavy))
                                .padding(.horizontal, 6)
                                .padding(.vertical, 3)
                                .background(Color.black.opacity(0.65))
                                .foregroundStyle(.white)
                                .clipShape(Capsule())
                            Spacer()
                        }
                        Spacer()
                    }
                    .padding(6)
                }

                VStack(alignment: .leading, spacing: 2) {
                    Text(record.sessionType.rawValue)
                        .font(.caption.weight(.black))
                        .foregroundStyle(.black)
                    Text(record.angle.rawValue)
                        .font(.caption2.weight(.semibold))
                        .foregroundStyle(.secondary)

                    HStack(spacing: 2) {
                        ForEach(1...5, id: \.self) { star in
                            Image(systemName: star <= record.gumHealthScore ? "star.fill" : "star")
                                .font(.system(size: 8))
                                .foregroundStyle(Color.healthGold)
                        }
                    }
                    .padding(.top, 2)
                }
                .padding(.horizontal, 4)
                .padding(.bottom, 6)
            }
            .background(Color.white)
            .cornerRadius(16)
            .shadow(color: Color.black.opacity(0.06), radius: 6, x: 0, y: 3)
        }
        .buttonStyle(.plain)
    }
}

// MARK: - Detail Sheet

struct DentalRecordDetailSheet: View {
    let record: DentalRecord
    @Environment(\.dismiss) private var dismiss
    @EnvironmentObject private var store: HealthStore

    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 18) {
                    if let fn = record.imageFileName,
                       let img = store.loadDentalImage(fileName: fn) {
                        Image(uiImage: img)
                            .resizable()
                            .scaledToFit()
                            .frame(maxHeight: 320)
                            .cornerRadius(18)
                            .shadow(color: Color.black.opacity(0.12), radius: 10, y: 5)
                            .padding(.horizontal)
                    }

                    VStack(alignment: .leading, spacing: 12) {
                        Text(record.sessionType.rawValue)
                            .font(.title2.weight(.black))
                            .foregroundStyle(.black)

                        Text("Angle: \(record.angle.rawValue)")
                            .font(.subheadline.weight(.semibold))
                            .foregroundStyle(.secondary)

                        Text("Recorded: \(record.date.formatted(date: .complete, time: .shortened))")
                            .font(.caption.weight(.bold))
                            .foregroundStyle(.secondary)

                        Divider()

                        HStack {
                            VStack(alignment: .leading, spacing: 2) {
                                Text("Gum Health")
                                    .font(.caption2.weight(.black))
                                    .foregroundStyle(.secondary)
                                Text("\(record.gumHealthScore) / 5")
                                    .font(.headline.weight(.black))
                            }
                            Spacer()
                            VStack(alignment: .leading, spacing: 2) {
                                Text("Whiteness Score")
                                    .font(.caption2.weight(.black))
                                    .foregroundStyle(.secondary)
                                Text("\(record.whitenessScore) / 5")
                                    .font(.headline.weight(.black))
                            }
                            Spacer()
                            VStack(alignment: .leading, spacing: 2) {
                                Text("Flossed")
                                    .font(.caption2.weight(.black))
                                    .foregroundStyle(.secondary)
                                Text(record.flossed ? "Yes ✓" : "No")
                                    .font(.headline.weight(.black))
                                    .foregroundStyle(record.flossed ? .green : .secondary)
                            }
                        }
                        .padding(12)
                        .background(Color.healthPanelSoft)
                        .cornerRadius(12)

                        if !record.notesForDentist.isEmpty {
                            VStack(alignment: .leading, spacing: 4) {
                                Text("Notes for Dentist:")
                                    .font(.caption.weight(.black))
                                    .foregroundStyle(Color.healthPurple)
                                Text(record.notesForDentist)
                                    .font(.subheadline)
                                    .foregroundStyle(.black)
                                    .padding(12)
                                    .frame(maxWidth: .infinity, alignment: .leading)
                                    .background(Color.healthPurple.opacity(0.08))
                                    .cornerRadius(10)
                            }
                        }

                        Button(role: .destructive, action: {
                            store.deleteDentalRecord(id: record.id)
                            dismiss()
                        }) {
                            Label("Delete Record", systemImage: "trash")
                                .font(.caption.weight(.bold))
                                .frame(maxWidth: .infinity)
                                .padding(.vertical, 12)
                                .background(Color.red.opacity(0.1))
                                .foregroundStyle(.red)
                                .cornerRadius(10)
                        }
                        .padding(.top, 12)
                    }
                    .padding(20)
                    .background(Color.white)
                    .cornerRadius(20)
                    .padding(.horizontal)
                }
                .padding(.vertical)
            }
            .background(Color.healthBackground.ignoresSafeArea())
            .navigationTitle("Teeth Record Detail")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Done") { dismiss() }
                }
            }
        }
    }
}
