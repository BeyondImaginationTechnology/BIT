import SwiftUI

struct HealingComparisonView: View {
    @ObservedObject var store: HealingTrackerStore
    @Environment(\.dismiss) private var dismiss

    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 20) {
                    if let active = store.activeTattoo {
                        VStack(spacing: 4) {
                            Text(active.name.uppercased())
                                .font(.system(size: 11, weight: .black))
                                .tracking(1.4)
                                .foregroundStyle(Color.tattooGold)
                            Text("Fresh vs. Current Evolution")
                                .font(.title3.weight(.black))
                                .foregroundStyle(Color.tattooInk)
                            Text("Compare ink saturation, swelling reduction, and settling.")
                                .font(.caption)
                                .foregroundStyle(.secondary)
                        }
                        .padding(.top, 10)

                        HStack(spacing: 12) {
                            // Left: Day 0
                            VStack(alignment: .leading, spacing: 8) {
                                Text("DAY 0 · FRESH")
                                    .font(.system(size: 10, weight: .black))
                                    .tracking(1.2)
                                    .foregroundStyle(Color.tattooGold)

                                ZStack {
                                    Color.black.opacity(0.6)
                                    if let d0 = store.day0Entry, let photo = store.getPhoto(for: d0) {
                                        Image(uiImage: photo)
                                            .resizable()
                                            .scaledToFill()
                                    } else {
                                        VStack(spacing: 6) {
                                            Image(systemName: "photo.badge.plus")
                                                .font(.title)
                                                .foregroundStyle(Color.tattooGold.opacity(0.6))
                                            Text("Day 0 Photo")
                                                .font(.caption2)
                                                .foregroundStyle(.secondary)
                                        }
                                    }
                                }
                                .frame(height: 240)
                                .clipShape(RoundedRectangle(cornerRadius: 12))
                                .overlay(RoundedRectangle(cornerRadius: 12).stroke(Color.white.opacity(0.15), lineWidth: 1))

                                Text(store.day0Entry?.notes ?? "Fresh ink session completed.")
                                    .font(.caption2)
                                    .foregroundStyle(.secondary)
                                    .lineLimit(3)
                            }
                            .frame(maxWidth: .infinity)

                            // Right: Current Day
                            VStack(alignment: .leading, spacing: 8) {
                                Text("DAY \(active.currentDay) · TODAY")
                                    .font(.system(size: 10, weight: .black))
                                    .tracking(1.2)
                                    .foregroundStyle(Color.tattooViolet)

                                ZStack {
                                    Color.black.opacity(0.6)
                                    if let latest = store.latestEntry, let photo = store.getPhoto(for: latest) {
                                        Image(uiImage: photo)
                                            .resizable()
                                            .scaledToFill()
                                    } else {
                                        VStack(spacing: 6) {
                                            Image(systemName: "camera.fill")
                                                .font(.title)
                                                .foregroundStyle(Color.tattooViolet.opacity(0.6))
                                            Text("Today's Photo")
                                                .font(.caption2)
                                                .foregroundStyle(.secondary)
                                        }
                                    }
                                }
                                .frame(height: 240)
                                .clipShape(RoundedRectangle(cornerRadius: 12))
                                .overlay(RoundedRectangle(cornerRadius: 12).stroke(Color.white.opacity(0.15), lineWidth: 1))

                                Text(store.latestEntry?.notes ?? "Current healing state.")
                                    .font(.caption2)
                                    .foregroundStyle(.secondary)
                                    .lineLimit(3)
                            }
                            .frame(maxWidth: .infinity)
                        }
                        .padding(.horizontal)

                        // Milestone comparison breakdown
                        VStack(alignment: .leading, spacing: 12) {
                            Text("What to Look For:")
                                .font(.headline.weight(.bold))
                                .foregroundStyle(Color.tattooInk)

                            HStack(alignment: .top, spacing: 10) {
                                Image(systemName: "checkmark.circle.fill")
                                    .foregroundStyle(.green)
                                Text("Line Crispness: Edges may look slightly thicker during the peeling window as dead epidermal cells lift; this settles into fine lines by week 3.")
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }

                            HStack(alignment: .top, spacing: 10) {
                                Image(systemName: "checkmark.circle.fill")
                                    .foregroundStyle(.green)
                                Text("Matte Settling: Fresh tattoos shine due to open plasma; settled tattoos exhibit a soft matte skin finish under natural light.")
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                        }
                        .padding()
                        .background(Color.tattooPanel, in: RoundedRectangle(cornerRadius: 14))
                        .padding(.horizontal)
                    }
                }
                .padding(.bottom, 20)
            }
            .background(Color.tattooBackground.ignoresSafeArea())
            .navigationTitle("Evolution Comparison")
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
