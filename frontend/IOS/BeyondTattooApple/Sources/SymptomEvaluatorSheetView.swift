import SwiftUI

struct SymptomEvaluatorSheetView: View {
    @Environment(\.dismiss) private var dismiss
    @State private var selectedSymptom: HealingSymptom = .flaking

    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 20) {
                    // Header Card
                    VStack(alignment: .leading, spacing: 8) {
                        Text("TATTOO HEALTH CHECK")
                            .font(.system(size: 11, weight: .black))
                            .tracking(1.4)
                            .foregroundStyle(Color.tattooGold)

                        Text("Is My Tattoo Healing Normally?")
                            .font(.title2.weight(.black))
                            .foregroundStyle(Color.tattooInk)

                        Text("Select what you're noticing on your tattoo for immediate stage-appropriate guidance.")
                            .font(.subheadline)
                            .foregroundStyle(.secondary)
                    }
                    .padding()
                    .background(Color.tattooPanel, in: RoundedRectangle(cornerRadius: 14))

                    // Symptom Selector Grid
                    LazyVGrid(columns: [GridItem(.adaptive(minimum: 150), spacing: 10)], spacing: 10) {
                        ForEach(HealingSymptom.allCases) { symptom in
                            Button(action: {
                                let impact = UIImpactFeedbackGenerator(style: .light)
                                impact.impactOccurred()
                                selectedSymptom = symptom
                            }) {
                                HStack(spacing: 8) {
                                    Circle()
                                        .fill(symptom.isWarning ? .red : (selectedSymptom == symptom ? Color.tattooGold : .green))
                                        .frame(width: 8, height: 8)
                                    Text(symptom.rawValue)
                                        .font(.system(size: 12, weight: .bold))
                                        .foregroundStyle(selectedSymptom == symptom ? .white : .primary)
                                        .lineLimit(1)
                                }
                                .padding(.horizontal, 12)
                                .padding(.vertical, 10)
                                .frame(maxWidth: .infinity, alignment: .leading)
                                .background(
                                    selectedSymptom == symptom ?
                                        (symptom.isWarning ? Color.red.opacity(0.3) : Color.tattooViolet.opacity(0.4)) :
                                        Color.tattooPanel,
                                    in: RoundedRectangle(cornerRadius: 10)
                                )
                                .overlay(
                                    RoundedRectangle(cornerRadius: 10)
                                        .stroke(selectedSymptom == symptom ? (symptom.isWarning ? .red : Color.tattooGold) : Color.white.opacity(0.1), lineWidth: 1)
                                )
                            }
                            .buttonStyle(.plain)
                        }
                    }

                    // Guidance Card
                    VStack(alignment: .leading, spacing: 14) {
                        HStack(spacing: 8) {
                            Image(systemName: selectedSymptom.isWarning ? "exclamationmark.triangle.fill" : "checkmark.seal.fill")
                                .font(.title2)
                                .foregroundStyle(selectedSymptom.isWarning ? .red : .green)

                            VStack(alignment: .leading, spacing: 2) {
                                Text(selectedSymptom.isWarning ? "Requires Attention" : "Expected Healing Reaction")
                                    .font(.headline.weight(.black))
                                    .foregroundStyle(selectedSymptom.isWarning ? .red : Color.tattooInk)
                                Text(selectedSymptom.rawValue)
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                        }

                        Text(selectedSymptom.advice)
                            .font(.body)
                            .foregroundStyle(.secondary)
                            .lineSpacing(4)

                        if selectedSymptom.isWarning {
                            VStack(alignment: .leading, spacing: 6) {
                                Text("What to do immediately:")
                                    .font(.subheadline.weight(.bold))
                                    .foregroundStyle(.white)
                                Text("1. Do not apply thick ointments or suffocating bandages.\n2. Wash gently with lukewarm water and clean paper towels.\n3. Send a clear photo to your tattoo artist.\n4. Seek evaluation at a walk-in medical clinic if fever or radiating red streaks occur.")
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                            .padding(12)
                            .background(Color.red.opacity(0.12), in: RoundedRectangle(cornerRadius: 10))
                        }
                    }
                    .padding()
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .background(Color.tattooPanel, in: RoundedRectangle(cornerRadius: 14))

                    // Needle Bot Consultation Link
                    VStack(alignment: .leading, spacing: 8) {
                        Text("Need a personalized evaluation?")
                            .font(.headline.weight(.bold))
                            .foregroundStyle(Color.tattooInk)
                        Text("Needle Bot can answer specific questions regarding your wrap type, ink saturation, and aftercare products.")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                    }
                    .padding()
                    .background(Color.tattooPanel, in: RoundedRectangle(cornerRadius: 14))

                    // Medical Disclaimer
                    Text("Educational aftercare guidance only — not medical advice or a clinical diagnosis. If you experience spreading redness, severe pain, pus discharge, or fever, consult a licensed physician or healthcare provider immediately.")
                        .font(.caption2)
                        .foregroundStyle(.secondary)
                        .padding(.horizontal, 4)
                }
                .padding()
            }
            .background(Color.tattooBackground.ignoresSafeArea())
            .navigationTitle("Symptom Companion")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .confirmationAction) {
                    Button("Done") { dismiss() }
                        .fontWeight(.bold)
                }
            }
        }
    }
}
