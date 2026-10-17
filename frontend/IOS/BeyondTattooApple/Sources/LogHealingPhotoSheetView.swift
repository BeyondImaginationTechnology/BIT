import SwiftUI
import PhotosUI

struct LogHealingPhotoSheetView: View {
    @ObservedObject var store: HealingTrackerStore
    @Environment(\.dismiss) private var dismiss

    @State private var dayNumber: Int = 0
    @State private var notes = ""
    @State private var selectedSymptoms: Set<HealingSymptom> = [.normal]
    @State private var selectedPhotoItem: PhotosPickerItem? = nil
    @State private var selectedImage: UIImage? = nil

    var body: some View {
        NavigationStack {
            Form {
                if let active = store.activeTattoo {
                    Section("Tracking: \(active.name)") {
                        Stepper("Healing Day: Day \(dayNumber)", value: $dayNumber, in: 0...90)
                    }
                }

                Section("Daily Photo") {
                    if let selectedImage {
                        ZStack(alignment: .topTrailing) {
                            Image(uiImage: selectedImage)
                                .resizable()
                                .scaledToFit()
                                .frame(maxHeight: 220)
                                .clipShape(RoundedRectangle(cornerRadius: 12))

                            Button(action: { self.selectedImage = nil }) {
                                Image(systemName: "xmark.circle.fill")
                                    .font(.title2)
                                    .foregroundStyle(.white, Color.black.opacity(0.7))
                            }
                            .padding(8)
                        }
                    } else {
                        PhotosPicker(selection: $selectedPhotoItem, matching: .images) {
                            HStack {
                                Image(systemName: "camera.badge.ellipsis")
                                    .font(.title3)
                                    .foregroundStyle(Color.tattooGold)
                                Text("Select or Take Today’s Photo")
                                    .fontWeight(.semibold)
                                Spacer()
                                Image(systemName: "chevron.right")
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                            .padding(.vertical, 4)
                        }
                        .onChange(of: selectedPhotoItem) { newItem in
                            guard let newItem else { return }
                            Task {
                                if let data = try? await newItem.loadTransferable(type: Data.self),
                                   let img = UIImage(data: data) {
                                    await MainActor.run {
                                        self.selectedImage = img
                                    }
                                }
                            }
                        }
                    }
                }

                Section("How Does Your Skin Feel?") {
                    ForEach(HealingSymptom.allCases) { symptom in
                        Button(action: {
                            if selectedSymptoms.contains(symptom) {
                                selectedSymptoms.remove(symptom)
                            } else {
                                if symptom == .normal {
                                    selectedSymptoms.removeAll()
                                } else {
                                    selectedSymptoms.remove(.normal)
                                }
                                selectedSymptoms.insert(symptom)
                            }
                        }) {
                            HStack {
                                Text(symptom.rawValue)
                                    .foregroundStyle(symptom.isWarning ? .red : Color.primary)
                                Spacer()
                                if selectedSymptoms.contains(symptom) {
                                    Image(systemName: "checkmark.circle.fill")
                                        .foregroundStyle(symptom.isWarning ? .red : Color.tattooViolet)
                                }
                            }
                        }
                    }
                }

                Section("Care Notes") {
                    TextField("Lotion used, washing routine, flaking areas...", text: $notes, axis: .vertical)
                        .lineLimit(3...5)
                }
            }
            .scrollContentBackground(.hidden)
            .background(Color.tattooBackground.ignoresSafeArea())
            .navigationTitle("Log Healing Photo")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel") { dismiss() }
                }
                ToolbarItem(placement: .confirmationAction) {
                    Button("Save Log") {
                        store.addJournalEntry(
                            dayNumber: dayNumber,
                            notes: notes,
                            symptoms: Array(selectedSymptoms),
                            photoImage: selectedImage
                        )
                        dismiss()
                    }
                    .fontWeight(.bold)
                    .tint(Color.tattooGold)
                }
            }
            .onAppear {
                if let active = store.activeTattoo {
                    self.dayNumber = active.currentDay
                }
            }
        }
    }
}
