import SwiftUI

struct NewTattooSheetView: View {
    @ObservedObject var store: HealingTrackerStore
    @Environment(\.dismiss) private var dismiss

    @State private var name = ""
    @State private var artistName = ""
    @State private var studioName = ""
    @State private var placement = "Forearm"
    @State private var inkedDate = Date()
    @State private var wrapType: TattooWrapType = .secondSkin
    @State private var notes = ""

    private let placementOptions = [
        "Forearm", "Bicep / Shoulder", "Chest", "Ribcage", "Back / Spine",
        "Calf", "Thigh", "Wrist", "Hand", "Neck / Clavicle", "Ankle"
    ]

    var body: some View {
        NavigationStack {
            Form {
                Section("Tattoo Details") {
                    TextField("Tattoo Name (e.g. Japanese Dragon)", text: $name)
                    TextField("Artist Name (e.g. Alex Vance)", text: $artistName)
                    TextField("Studio (e.g. StonerInkk)", text: $studioName)

                    Picker("Placement", selection: $placement) {
                        ForEach(placementOptions, id: \.self) { option in
                            Text(option).tag(option)
                        }
                    }

                    DatePicker("Session Date", selection: $inkedDate, displayedComponents: [.date])
                }

                Section("Wrap & Dressing") {
                    Picker("Wrap Type", selection: $wrapType) {
                        ForEach(TattooWrapType.allCases) { type in
                            Label(type.rawValue, systemImage: type.iconName).tag(type)
                        }
                    }
                    .pickerStyle(.inline)

                    Text(wrapType.removalInstructions)
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }

                Section("Notes & Inks") {
                    TextField("Needle sizes, ink styles, artist instructions...", text: $notes, axis: .vertical)
                        .lineLimit(3...6)
                }
            }
            .scrollContentBackground(.hidden)
            .background(Color.tattooBackground.ignoresSafeArea())
            .navigationTitle("New Tattoo")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel") { dismiss() }
                }
                ToolbarItem(placement: .confirmationAction) {
                    Button("Start Tracking") {
                        let finalName = name.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty ? "New Tattoo" : name
                        store.addTattoo(
                            name: finalName,
                            artistName: artistName,
                            studioName: studioName,
                            placement: placement,
                            inkedDate: inkedDate,
                            wrapType: wrapType,
                            notes: notes
                        )
                        dismiss()
                    }
                    .fontWeight(.bold)
                    .tint(Color.tattooViolet)
                }
            }
        }
    }
}
