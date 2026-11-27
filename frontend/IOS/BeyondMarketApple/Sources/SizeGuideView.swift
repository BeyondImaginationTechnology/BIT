import SwiftUI

public struct SizeGuideView: View {
    @Environment(\.dismiss) private var dismiss
    @State private var isMetric = false

    public init() {}

    public var body: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 20) {
                    // Unit Segmented Picker
                    Picker("Measurement Units", selection: $isMetric) {
                        Text("Inches (in)").tag(false)
                        Text("Centimeters (cm)").tag(true)
                    }
                    .pickerStyle(.segmented)
                    .padding(.top, 8)

                    // Measurement Table
                    VStack(spacing: 0) {
                        // Header Row
                        HStack {
                            Text("SIZE")
                                .frame(width: 50, alignment: .leading)
                            Spacer()
                            Text("CHEST")
                                .frame(width: 75, alignment: .trailing)
                            Spacer()
                            Text("LENGTH")
                                .frame(width: 75, alignment: .trailing)
                            Spacer()
                            Text("SLEEVE")
                                .frame(width: 75, alignment: .trailing)
                        }
                        .font(.system(size: 11, weight: .black))
                        .foregroundStyle(.secondary)
                        .padding(.vertical, 12)
                        .padding(.horizontal, 16)
                        .background(Color.white.opacity(0.04))

                        Divider().background(Color.white.opacity(0.1))

                        // Size Rows
                        ForEach(HoodieSize.allCases) { size in
                            HStack {
                                Text(size.rawValue)
                                    .font(.system(size: 14, weight: .black))
                                    .foregroundStyle(.white)
                                    .frame(width: 50, alignment: .leading)

                                Spacer()

                                Text(formatValue(inVal: size.chestInches, cmVal: size.chestCm()))
                                    .font(.system(size: 13, weight: .bold))
                                    .foregroundStyle(Color(white: 0.85))
                                    .frame(width: 75, alignment: .trailing)

                                Spacer()

                                Text(formatValue(inVal: size.lengthInches, cmVal: size.lengthCm()))
                                    .font(.system(size: 13, weight: .bold))
                                    .foregroundStyle(Color(white: 0.85))
                                    .frame(width: 75, alignment: .trailing)

                                Spacer()

                                Text(formatValue(inVal: size.sleeveInches, cmVal: size.sleeveCm()))
                                    .font(.system(size: 13, weight: .bold))
                                    .foregroundStyle(Color(white: 0.85))
                                    .frame(width: 75, alignment: .trailing)
                            }
                            .padding(.vertical, 14)
                            .padding(.horizontal, 16)

                            if size != HoodieSize.allCases.last {
                                Divider().background(Color.white.opacity(0.06))
                            }
                        }
                    }
                    .background(
                        RoundedRectangle(cornerRadius: 18)
                            .fill(Color(red: 0.08, green: 0.10, blue: 0.16))
                            .overlay(RoundedRectangle(cornerRadius: 18).stroke(Color.white.opacity(0.08), lineWidth: 1))
                    )

                    // Fit Recommendation Advisory Box
                    VStack(alignment: .leading, spacing: 8) {
                        HStack(spacing: 6) {
                            Image(systemName: "info.circle.fill")
                                .foregroundStyle(Color.cyan)
                            Text("ARCHITECTURAL SILHOUETTE")
                                .font(.system(size: 11, weight: .black))
                                .foregroundStyle(Color.cyan)
                        }

                        Text("The BIT Atom Hoodie features a structured, relaxed boxy drape with tailored drop shoulders. If you prefer a relaxed modern fit, choose your standard size. For an exaggerated oversized streetwear slouch, order one size up.")
                            .font(.system(size: 12, weight: .regular))
                            .foregroundStyle(Color(white: 0.75))
                            .lineSpacing(3)
                    }
                    .padding(16)
                    .background(
                        RoundedRectangle(cornerRadius: 14)
                            .fill(Color.cyan.opacity(0.06))
                            .overlay(RoundedRectangle(cornerRadius: 14).stroke(Color.cyan.opacity(0.2), lineWidth: 1))
                    )
                }
                .padding(.horizontal, 20)
            }
            .background(Color(red: 0.04, green: 0.05, blue: 0.08).ignoresSafeArea())
            .navigationTitle("Garment Fit & Sizing")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    Button("Done") {
                        dismiss()
                    }
                    .font(.system(size: 14, weight: .bold))
                    .foregroundStyle(.white)
                }
            }
        }
    }

    private func formatValue(inVal: Double, cmVal: Double) -> String {
        if isMetric {
            return String(format: "%.1f cm", cmVal)
        } else {
            return String(format: "%.1f in", inVal)
        }
    }
}
