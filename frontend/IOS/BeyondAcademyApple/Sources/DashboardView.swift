import SwiftUI

public struct DashboardView: View {
    @ObservedObject var store = AcademyStore.shared
    @State private var showingEditName = false
    @State private var tempName = ""
    @State private var selectedCert: IssuedCertificate? = nil

    public var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 22) {
                // Profile Banner
                HStack(spacing: 16) {
                    ZStack {
                        Circle()
                            .fill(LinearGradient(colors: [Color(hex: "#ffbf32"), Color(hex: "#f59e0b")], startPoint: .topLeading, endPoint: .bottomTrailing))
                            .frame(width: 58, height: 58)
                        Text(store.learnerName.prefix(1).uppercased())
                            .font(.title2.bold())
                            .foregroundStyle(.black)
                    }

                    VStack(alignment: .leading, spacing: 4) {
                        HStack {
                            Text(store.learnerName)
                                .font(.title3.bold())
                            Button {
                                tempName = store.learnerName
                                showingEditName = true
                            } label: {
                                Image(systemName: "pencil")
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                        }

                        Text("Beyond ID: \(store.beyondID) · Verified Learner")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                    }

                    Spacer()
                }
                .padding()
                .background(Color(uiColor: .secondarySystemGroupedBackground))
                .clipShape(RoundedRectangle(cornerRadius: 20))

                // Learning Summary Metrics
                Text("Learning Summary")
                    .font(.title3.bold())

                HStack(spacing: 12) {
                    MetricStatCard(
                        value: "\(store.totalCompletedLessons)/\(store.totalLessonsCount)",
                        label: "Lessons Done",
                        icon: "book.fill",
                        color: Color(hex: "#448cff")
                    )

                    MetricStatCard(
                        value: "\(store.totalCertificatesCount)/3",
                        label: "Certificates",
                        icon: "rosette",
                        color: Color(hex: "#51db78")
                    )

                    MetricStatCard(
                        value: "\(store.totalCertificatesCount > 0 ? store.totalCertificatesCount * 2 : 1)",
                        label: "ID Badges",
                        icon: "shield.star.fill",
                        color: Color(hex: "#ffbf32")
                    )
                }

                // Earned Certificates
                Text("Earned Certificates")
                    .font(.title3.bold())
                    .padding(.top, 4)

                if store.certificates.isEmpty {
                    VStack(spacing: 10) {
                        Image(systemName: "doc.badge.ellipsis")
                            .font(.largeTitle)
                            .foregroundStyle(.secondary)
                        Text("No certificates earned yet")
                            .font(.headline)
                        Text("Complete all lessons in a pathway and score 80%+ on the assessment to earn your official Beyond ID certificate.")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                            .multilineTextAlignment(.center)
                    }
                    .frame(maxWidth: .infinity)
                    .padding(26)
                    .background(Color(uiColor: .secondarySystemGroupedBackground))
                    .clipShape(RoundedRectangle(cornerRadius: 18))
                } else {
                    ForEach(store.certificates) { cert in
                        Button {
                            selectedCert = cert
                        } label: {
                            HStack {
                                ZStack {
                                    Circle()
                                        .fill(Color.green.opacity(0.18))
                                        .frame(width: 44, height: 44)
                                    Image(systemName: "checkmark.seal.fill")
                                        .font(.title3)
                                        .foregroundStyle(.green)
                                }

                                VStack(alignment: .leading, spacing: 3) {
                                    Text(cert.courseTitle)
                                        .font(.subheadline.bold())
                                        .foregroundStyle(.primary)

                                    Text("\(cert.credentialId) · \(cert.issuedAt.formatted(date: .abbreviated, time: .omitted))")
                                        .font(.caption2.monospaced())
                                        .foregroundStyle(.secondary)
                                }

                                Spacer()

                                Image(systemName: "chevron.right")
                                    .font(.caption.bold())
                                    .foregroundStyle(.secondary)
                            }
                            .padding()
                            .background(Color(uiColor: .secondarySystemGroupedBackground))
                            .overlay(
                                RoundedRectangle(cornerRadius: 16)
                                    .stroke(Color.green.opacity(0.25), lineWidth: 1)
                            )
                            .clipShape(RoundedRectangle(cornerRadius: 16))
                        }
                        .buttonStyle(.plain)
                    }
                }

                // Disclaimer
                VStack(alignment: .leading, spacing: 6) {
                    Label("CREDENTIAL INTEGRITY STATEMENT", systemImage: "info.circle.fill")
                        .font(.caption2)
                        .fontWeight(.heavy)
                        .foregroundStyle(Color(hex: "#ffbf32"))

                    Text("Beyond-issued skills certificates confirm course completion and assessment performance. They represent demonstrated mastery within Beyond OS and do not substitute for government-accredited degrees or regulated professional licenses.")
                        .font(.caption2)
                        .foregroundStyle(.secondary)
                        .lineSpacing(2)
                }
                .padding()
                .background(Color(hex: "#ffbf32").opacity(0.08))
                .overlay(
                    RoundedRectangle(cornerRadius: 16)
                        .stroke(Color(hex: "#ffbf32").opacity(0.25), lineWidth: 1)
                )
                .clipShape(RoundedRectangle(cornerRadius: 16))
                .padding(.top, 4)
            }
            .padding()
        }
        .navigationTitle("Dashboard")
        .alert("Edit Learner Name", isPresented: $showingEditName) {
            TextField("Full Name", text: $tempName)
            Button("Cancel", role: .cancel) {}
            Button("Save") {
                if !tempName.trimmingCharacters(in: .whitespaces).isEmpty {
                    store.learnerName = tempName
                }
            }
        }
        .sheet(item: $selectedCert) { cert in
            CertificateModalView(cert: cert)
        }
    }
}

public struct MetricStatCard: View {
    public let value: String
    public let label: String
    public let icon: String
    public let color: Color

    public var body: some View {
        VStack(alignment: .leading, spacing: 8) {
            Image(systemName: icon)
                .font(.headline)
                .foregroundStyle(color)

            Text(value)
                .font(.title2.bold())

            Text(label)
                .font(.caption2)
                .foregroundStyle(.secondary)
        }
        .frame(maxWidth: .infinity, alignment: .leading)
        .padding()
        .background(Color(uiColor: .secondarySystemGroupedBackground))
        .clipShape(RoundedRectangle(cornerRadius: 16))
    }
}
