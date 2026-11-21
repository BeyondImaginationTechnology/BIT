import SwiftUI

public struct VerifyView: View {
    @ObservedObject var store = AcademyStore.shared
    @State private var inputID: String = ""
    @State private var verificationResult: (valid: Bool, message: String, certificate: IssuedCertificate?)? = nil
    @State private var showingCertificateSheet: Bool = false

    public var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 22) {
                // Verification Header
                VStack(alignment: .leading, spacing: 8) {
                    Label("CRYPTOGRAPHIC INTEGRITY", systemImage: "checkmark.shield.fill")
                        .font(.caption2)
                        .fontWeight(.heavy)
                        .foregroundStyle(Color(hex: "#ffbf32"))

                    Text("Verify Skill Credentials")
                        .font(.title.bold())

                    Text("Every Beyond-issued skills certificate carries a permanent cryptographically generated Credential ID queryable across the public ledger.")
                        .font(.subheadline)
                        .foregroundStyle(.secondary)
                        .lineSpacing(3)
                }
                .padding()
                .background(Color(uiColor: .secondarySystemGroupedBackground))
                .clipShape(RoundedRectangle(cornerRadius: 20))

                // Input Box
                VStack(alignment: .leading, spacing: 12) {
                    Text("Enter Credential ID")
                        .font(.headline)

                    HStack {
                        Image(systemName: "number")
                            .foregroundStyle(.secondary)
                        TextField("e.g. BVC-94KA82PL19MZ", text: $inputID)
                            .autocorrectionDisabled()
                            .textInputAutocapitalization(.characters)
                            .font(.body.monospaced())
                    }
                    .padding()
                    .background(Color(uiColor: .tertiarySystemGroupedBackground))
                    .clipShape(RoundedRectangle(cornerRadius: 12))

                    Button {
                        verificationResult = store.verifyCredential(id: inputID)
                    } label: {
                        HStack {
                            Spacer()
                            Label("Verify Credential", systemImage: "magnifyingglass")
                                .font(.headline)
                                .fontWeight(.bold)
                            Spacer()
                        }
                        .padding()
                        .background(Color(hex: "#ffbf32"))
                        .foregroundStyle(.black)
                        .clipShape(RoundedRectangle(cornerRadius: 14))
                    }
                    .disabled(inputID.trimmingCharacters(in: .whitespaces).isEmpty)
                }
                .padding()
                .background(Color(uiColor: .secondarySystemGroupedBackground))
                .clipShape(RoundedRectangle(cornerRadius: 18))

                // Result Box
                if let res = verificationResult {
                    VStack(alignment: .leading, spacing: 14) {
                        HStack {
                            Image(systemName: res.valid ? "checkmark.circle.fill" : "xmark.octagon.fill")
                                .font(.title)
                                .foregroundStyle(res.valid ? .green : .red)
                            VStack(alignment: .leading, spacing: 2) {
                                Text(res.valid ? "Cryptographic Credential Valid" : "Verification Failed")
                                    .font(.headline)
                                Text(res.message)
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                        }

                        if let cert = res.certificate {
                            Divider()

                            VStack(alignment: .leading, spacing: 8) {
                                HStack {
                                    Text("LEARNER:")
                                        .font(.caption2.bold())
                                        .foregroundStyle(.secondary)
                                    Text(cert.learnerName)
                                        .font(.subheadline.bold())
                                }

                                HStack {
                                    Text("PATHWAY:")
                                        .font(.caption2.bold())
                                        .foregroundStyle(.secondary)
                                    Text(cert.courseTitle)
                                        .font(.subheadline)
                                }

                                HStack {
                                    Text("SCORE:")
                                        .font(.caption2.bold())
                                        .foregroundStyle(.secondary)
                                    Text("\(cert.score)/\(cert.totalQuestions) (Passed)")
                                        .font(.subheadline)
                                        .foregroundStyle(.green)
                                }

                                HStack {
                                    Text("ISSUED:")
                                        .font(.caption2.bold())
                                        .foregroundStyle(.secondary)
                                    Text(cert.issuedAt.formatted(date: .long, time: .omitted))
                                        .font(.caption)
                                }
                            }
                            .padding(.vertical, 4)

                            Button {
                                showingCertificateSheet = true
                            } label: {
                                HStack {
                                    Spacer()
                                    Label("Inspect Full Certificate", systemImage: "doc.text.magnifyingglass")
                                        .font(.subheadline.bold())
                                    Spacer()
                                }
                                .padding()
                                .background(Color.blue)
                                .foregroundStyle(.white)
                                .clipShape(RoundedRectangle(cornerRadius: 12))
                            }
                        }
                    }
                    .padding()
                    .background(Color(uiColor: .secondarySystemGroupedBackground))
                    .overlay(
                        RoundedRectangle(cornerRadius: 18)
                            .stroke(res.valid ? Color.green.opacity(0.3) : Color.red.opacity(0.3), lineWidth: 1)
                    )
                    .clipShape(RoundedRectangle(cornerRadius: 18))
                }

                // Public Registry Link
                Link(destination: URL(string: "https://beyondimagination.co.technology/academy/verify.php")!) {
                    HStack {
                        Image(systemName: "globe")
                            .foregroundStyle(Color(hex: "#ffbf32"))
                        VStack(alignment: .leading, spacing: 2) {
                            Text("Open Public Web Verifier")
                                .font(.subheadline.bold())
                                .foregroundStyle(.primary)
                            Text("https://beyondimagination.co.technology/academy/verify.php")
                                .font(.caption2)
                                .foregroundStyle(.secondary)
                        }
                        Spacer()
                        Image(systemName: "arrow.up.right")
                            .font(.caption.bold())
                            .foregroundStyle(.secondary)
                    }
                    .padding()
                    .background(Color(uiColor: .secondarySystemGroupedBackground))
                    .clipShape(RoundedRectangle(cornerRadius: 16))
                }
            }
            .padding()
        }
        .navigationTitle("Verify")
        .sheet(isPresented: $showingCertificateSheet) {
            if let cert = verificationResult?.certificate {
                CertificateModalView(cert: cert)
            }
        }
    }
}
