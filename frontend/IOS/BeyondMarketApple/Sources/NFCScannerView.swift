import SwiftUI

public struct NFCScannerView: View {
    @EnvironmentObject private var store: MarketStore
    @State private var wavePulse = false

    public init() {}

    public var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 24) {
                    if let passport = store.scannedPassport {
                        passportCard(passport)
                    } else {
                        scannerPromptCard
                    }

                    howItWorksSection
                }
                .padding(.horizontal, 18)
                .padding(.top, 10)
            }
            .background(Color(red: 0.04, green: 0.05, blue: 0.08).ignoresSafeArea())
            .navigationTitle("Garment Passport")
            .navigationBarTitleDisplayMode(.inline)
        }
    }

    private var scannerPromptCard: some View {
        VStack(spacing: 20) {
            ZStack {
                Circle()
                    .stroke(Color.cyan.opacity(0.3), lineWidth: 2)
                    .frame(width: 140, height: 140)
                    .scaleEffect(wavePulse ? 1.25 : 0.95)
                    .opacity(wavePulse ? 0 : 0.8)
                    .animation(Animation.easeInOut(duration: 1.8).repeatForever(autoreverses: false), value: wavePulse)

                Circle()
                    .fill(
                        LinearGradient(
                            colors: [Color.cyan.opacity(0.2), Color.purple.opacity(0.3)],
                            startPoint: .topLeading,
                            endPoint: .bottomTrailing
                        )
                    )
                    .frame(width: 100, height: 100)

                Image(systemName: "wave.3.forward.circle.fill")
                    .font(.system(size: 46))
                    .foregroundStyle(.white)
            }
            .padding(.top, 20)
            .onAppear { wavePulse = true }

            VStack(spacing: 6) {
                Text("TAP PHYSICAL HOODIE NFC")
                    .font(.system(size: 16, weight: .black))
                    .foregroundStyle(.white)

                Text("Hold the top of your iPhone against the woven hem label of your physical BIT Atom Hoodie to verify digital provenance.")
                    .font(.system(size: 12, weight: .regular))
                    .foregroundStyle(.secondary)
                    .multilineTextAlignment(.center)
                    .padding(.horizontal, 10)
            }

            Button {
                store.scanGarmentNFC()
            } label: {
                HStack(spacing: 8) {
                    if store.isScanningNFC {
                        ProgressView().tint(.white)
                    } else {
                        Image(systemName: "sensor.tag.radiowaves.forward.fill")
                    }
                    Text(store.isScanningNFC ? "Scanning Tag..." : "Authenticate Garment")
                        .font(.system(size: 14, weight: .black))
                }
                .frame(maxWidth: .infinity)
                .padding(.vertical, 14)
                .background(
                    LinearGradient(colors: [.cyan, .purple], startPoint: .leading, endPoint: .trailing),
                    in: RoundedRectangle(cornerRadius: 14)
                )
                .foregroundStyle(.white)
            }
            .disabled(store.isScanningNFC)
        }
        .padding(24)
        .background(
            RoundedRectangle(cornerRadius: 24)
                .fill(Color(red: 0.08, green: 0.10, blue: 0.16))
                .overlay(RoundedRectangle(cornerRadius: 24).stroke(Color.white.opacity(0.08), lineWidth: 1))
        )
    }

    private func passportCard(_ passport: GarmentPassport) -> some View {
        VStack(spacing: 18) {
            HStack {
                VStack(alignment: .leading, spacing: 2) {
                    HStack(spacing: 6) {
                        Image(systemName: "checkmark.seal.fill")
                            .foregroundStyle(Color.green)
                        Text("AUTHENTICATED PROVENANCE")
                            .font(.system(size: 11, weight: .black))
                            .foregroundStyle(Color.green)
                    }

                    Text(passport.garmentTitle)
                        .font(.system(size: 20, weight: .black))
                        .foregroundStyle(.white)
                }
                Spacer()

                AtomLogoView(size: 38)
            }

            Divider().background(Color.white.opacity(0.1))

            VStack(spacing: 12) {
                passportRow(title: "EDITION", value: "#\(passport.editionNumber) / \(passport.totalEdition) (Founder Run)")
                passportRow(title: "SERIAL NUMBER", value: passport.serialNumber)
                passportRow(title: "COLORWAY / SIZE", value: "\(passport.colorway) · Size \(passport.size)")
                passportRow(title: "SPECIFICATION", value: passport.fabricSpec)
                passportRow(title: "AUTHENTICATION DATE", value: passport.mintDate)
            }

            Button {
                store.scannedPassport = nil
            } label: {
                Text("Scan Another Garment")
                    .font(.system(size: 12, weight: .bold))
                    .foregroundStyle(.cyan)
                    .padding(.top, 4)
            }
        }
        .padding(22)
        .background(
            RoundedRectangle(cornerRadius: 24)
                .fill(Color(red: 0.08, green: 0.11, blue: 0.19))
                .overlay(RoundedRectangle(cornerRadius: 24).stroke(Color.cyan.opacity(0.4), lineWidth: 1))
        )
    }

    private func passportRow(title: String, value: String) -> some View {
        HStack(alignment: .firstTextBaseline) {
            Text(title)
                .font(.system(size: 10, weight: .black))
                .foregroundStyle(.secondary)
                .frame(width: 120, alignment: .leading)

            Spacer()

            Text(value)
                .font(.system(size: 12, weight: .semibold))
                .foregroundStyle(.white)
                .multilineTextAlignment(.trailing)
        }
    }

    private var howItWorksSection: some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("THE BEYOND NFC PROTOCOL")
                .font(.system(size: 11, weight: .bold))
                .foregroundStyle(.secondary)

            VStack(alignment: .leading, spacing: 10) {
                bulletPoint(
                    icon: "lock.shield.fill",
                    title: "Hardware Cryptography",
                    desc: "An encrypted NTAG chip is sewn into every garment hem tag, resisting wash cycles and counterfeiting."
                )
                bulletPoint(
                    icon: "sparkles",
                    title: "Digital Ownership Pass",
                    desc: "Scanning associates your garment with your Beyond ID account and unlocks VIP digital asset drops."
                )
            }
            .padding(16)
            .background(
                RoundedRectangle(cornerRadius: 18)
                    .fill(Color.white.opacity(0.03))
                    .overlay(RoundedRectangle(cornerRadius: 18).stroke(Color.white.opacity(0.06), lineWidth: 1))
            )
        }
    }

    private func bulletPoint(icon: String, title: String, desc: String) -> some View {
        HStack(alignment: .top, spacing: 12) {
            Image(systemName: icon)
                .font(.system(size: 16))
                .foregroundStyle(Color.cyan)
                .frame(width: 24)

            VStack(alignment: .leading, spacing: 2) {
                Text(title)
                    .font(.system(size: 13, weight: .bold))
                    .foregroundStyle(.white)

                Text(desc)
                    .font(.system(size: 11, weight: .regular))
                    .foregroundStyle(Color(white: 0.65))
                    .lineSpacing(2)
            }
        }
    }
}
