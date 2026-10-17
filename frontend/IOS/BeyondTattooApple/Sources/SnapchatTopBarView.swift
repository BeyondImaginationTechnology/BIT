import SwiftUI

struct SnapchatTopBarView: View {
    let bitBalance: Int
    let onOpenProfile: () -> Void
    let onOpenToday: () -> Void

    var body: some View {
        HStack {
            // Profile & Bit count button
            Button(action: {
                let impact = UIImpactFeedbackGenerator(style: .light)
                impact.impactOccurred()
                onOpenProfile()
            }) {
                HStack(spacing: 7) {
                    ZStack {
                        Circle()
                            .fill(Color.tattooViolet.opacity(0.85))
                            .frame(width: 38, height: 38)
                            .overlay(Circle().stroke(Color.tattooGold, lineWidth: 1.5))
                        Image(systemName: "person.crop.circle.fill")
                            .font(.system(size: 20))
                            .foregroundStyle(.white)
                    }

                    VStack(alignment: .leading, spacing: 1) {
                        Text("\(bitBalance) BITS")
                            .font(.system(size: 10, weight: .black))
                            .foregroundStyle(Color.tattooGold)
                        Text("Profile")
                            .font(.system(size: 9, weight: .semibold))
                            .foregroundStyle(.white.opacity(0.8))
                    }
                }
                .padding(.trailing, 10)
                .padding(.leading, 3)
                .padding(.vertical, 3)
                .background(Color.black.opacity(0.55), in: Capsule())
                .overlay(Capsule().stroke(Color.white.opacity(0.18), lineWidth: 1))
            }
            .buttonStyle(.plain)

            Spacer()

            // Center Branding Pill
            HStack(spacing: 6) {
                Image("BeyondTattooLogo")
                    .resizable()
                    .scaledToFit()
                    .frame(width: 18, height: 18)
                    .clipShape(RoundedRectangle(cornerRadius: 4))
                Text("BEYOND TATTOO")
                    .font(.system(size: 12, weight: .black))
                    .tracking(1.4)
                    .foregroundStyle(.white)
            }
            .padding(.horizontal, 14)
            .padding(.vertical, 7)
            .background(Color.black.opacity(0.55), in: Capsule())
            .overlay(Capsule().stroke(Color.tattooGold.opacity(0.3), lineWidth: 1))
            .shadow(color: .black.opacity(0.4), radius: 4)

            Spacer()

            // Today's Drop Shortcut
            Button(action: {
                let impact = UIImpactFeedbackGenerator(style: .light)
                impact.impactOccurred()
                onOpenToday()
            }) {
                HStack(spacing: 5) {
                    Image(systemName: "sparkles.rectangle.stack.fill")
                        .font(.system(size: 13, weight: .bold))
                        .foregroundStyle(Color.tattooGold)
                    Text("Today")
                        .font(.system(size: 11, weight: .black))
                        .foregroundStyle(.white)
                }
                .padding(.horizontal, 12)
                .padding(.vertical, 8)
                .background(Color.black.opacity(0.55), in: Capsule())
                .overlay(Capsule().stroke(Color.white.opacity(0.18), lineWidth: 1))
            }
            .buttonStyle(.plain)
        }
        .padding(.horizontal, 16)
        .padding(.top, 6)
    }
}
