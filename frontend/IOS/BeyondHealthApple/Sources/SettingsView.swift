import SwiftUI

struct SettingsView: View {
    @EnvironmentObject private var store: HealthStore
    @State private var showingDeleteAlert = false

    private var memberInitial: String {
        let firstChar = store.selectedMember.name.prefix(1)
        return String(firstChar).uppercased()
    }

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 20) {
                // Header
                VStack(alignment: .leading, spacing: 4) {
                    Text("Settings & Profiles")
                        .font(.largeTitle.weight(.black))
                        .foregroundStyle(.black)
                    Text("Manage health profiles, preferences, and data security.")
                        .font(.subheadline.weight(.medium))
                        .foregroundStyle(Color(white: 0.3))
                }
                .padding(.horizontal)
                .padding(.top, 16)

                // Active Profile Info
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
                                .font(.title3.weight(.bold))
                                .foregroundStyle(.black)
                            Text("\(store.selectedMember.relationship) · \(store.selectedMember.ageSummary)")
                                .font(.subheadline)
                                .foregroundStyle(Color(white: 0.3))
                        }
                    }
                }
                .padding(20)
                .background(Color.white)
                .cornerRadius(20)
                .overlay(
                    RoundedRectangle(cornerRadius: 20)
                        .stroke(Color.black.opacity(0.12), lineWidth: 1)
                )
                .padding(.horizontal)

                // Data Backup & Privacy Section
                VStack(alignment: .leading, spacing: 14) {
                    Text("DATA & PRIVACY")
                        .font(.caption.weight(.black))
                        .foregroundStyle(Color.healthPurple)
                        .padding(.horizontal)

                    VStack(spacing: 12) {
                        ShareLink(item: store.exportJSON()) {
                            HStack {
                                Image(systemName: "square.and.arrow.up.fill")
                                Text("Export Health Data Backup (JSON)")
                                Spacer()
                                Image(systemName: "chevron.right")
                                    .font(.caption.weight(.bold))
                                    .foregroundStyle(.gray)
                            }
                            .font(.subheadline.weight(.bold))
                            .foregroundStyle(.black)
                            .padding(16)
                            .background(Color.white)
                            .cornerRadius(14)
                            .overlay(
                                RoundedRectangle(cornerRadius: 14)
                                    .stroke(Color.black.opacity(0.1), lineWidth: 1)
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

                // App Info
                VStack(alignment: .center, spacing: 6) {
                    Text("Beyond Health Mobile 1.0.0")
                        .font(.caption.weight(.bold))
                        .foregroundStyle(Color(white: 0.4))
                    Text("Beyond Imagination Corp. Technology")
                        .font(.caption2)
                        .foregroundStyle(Color(white: 0.5))
                }
                .frame(maxWidth: .infinity)
                .padding(.top, 20)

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
    }
}
