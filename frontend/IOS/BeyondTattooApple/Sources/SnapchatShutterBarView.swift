import SwiftUI

struct SnapchatShutterBarView: View {
    let onCapture: () -> Void
    let onOpenLibrary: () -> Void
    let onOpenStudios: () -> Void
    let onOpenHealing: () -> Void
    let isCapturing: Bool

    @State private var isPressed = false

    var body: some View {
        HStack(alignment: .center, spacing: 18) {
            // Left 1: Library & Stencils Catalog Button
            Button(action: {
                let impact = UIImpactFeedbackGenerator(style: .medium)
                impact.impactOccurred()
                onOpenLibrary()
            }) {
                VStack(spacing: 3) {
                    ZStack {
                        Circle()
                            .fill(Color.black.opacity(0.6))
                            .frame(width: 46, height: 46)
                            .overlay(
                                Circle().stroke(Color.white.opacity(0.3), lineWidth: 1)
                            )
                        Image(systemName: "square.grid.2x2.fill")
                            .font(.system(size: 19, weight: .bold))
                            .foregroundStyle(Color.tattooGold)
                    }
                    Text("Library")
                        .font(.system(size: 10, weight: .bold))
                        .foregroundStyle(.white)
                        .shadow(color: .black, radius: 2)
                }
            }
            .buttonStyle(.plain)

            // Left 2: Studios Directory Button
            Button(action: {
                let impact = UIImpactFeedbackGenerator(style: .medium)
                impact.impactOccurred()
                onOpenStudios()
            }) {
                VStack(spacing: 3) {
                    ZStack {
                        Circle()
                            .fill(Color.black.opacity(0.6))
                            .frame(width: 46, height: 46)
                            .overlay(
                                Circle().stroke(Color.white.opacity(0.3), lineWidth: 1)
                            )
                        Image(systemName: "mappin.and.ellipse")
                            .font(.system(size: 19, weight: .bold))
                            .foregroundStyle(Color.tattooInk)
                    }
                    Text("Studios")
                        .font(.system(size: 10, weight: .bold))
                        .foregroundStyle(.white)
                        .shadow(color: .black, radius: 2)
                }
            }
            .buttonStyle(.plain)

            Spacer(minLength: 8)

            // Center: Snapchat-style Shutter Button
            Button(action: {
                let generator = UIImpactFeedbackGenerator(style: .heavy)
                generator.impactOccurred()
                onCapture()
            }) {
                ZStack {
                    Circle()
                        .strokeBorder(
                            LinearGradient(
                                colors: [Color.white, Color.tattooGold, Color.white],
                                startPoint: .topLeading,
                                endPoint: .bottomTrailing
                            ),
                            lineWidth: 4.5
                        )
                        .frame(width: 80, height: 80)
                        .shadow(color: Color.tattooViolet.opacity(0.5), radius: 10)

                    if isCapturing {
                        ProgressView()
                            .tint(Color.tattooViolet)
                    } else {
                        Circle()
                            .fill(Color.white)
                            .frame(width: 64, height: 64)
                            .scaleEffect(isPressed ? 0.88 : 1.0)
                            .overlay(
                                Circle()
                                    .stroke(Color.tattooGold.opacity(0.4), lineWidth: 1)
                            )
                    }
                }
            }
            .buttonStyle(.plain)
            .disabled(isCapturing)
            .simultaneousGesture(
                DragGesture(minimumDistance: 0)
                    .onChanged { _ in
                        withAnimation(.easeInOut(duration: 0.1)) {
                            isPressed = true
                        }
                    }
                    .onEnded { _ in
                        withAnimation(.easeInOut(duration: 0.1)) {
                            isPressed = false
                        }
                    }
            )

            Spacer(minLength: 8)

            // Right: Healing Companion & Tracker Button
            Button(action: {
                let impact = UIImpactFeedbackGenerator(style: .medium)
                impact.impactOccurred()
                onOpenHealing()
            }) {
                VStack(spacing: 3) {
                    ZStack {
                        Circle()
                            .fill(Color.black.opacity(0.6))
                            .frame(width: 48, height: 48)
                            .overlay(
                                Circle().stroke(Color.tattooViolet.opacity(0.6), lineWidth: 1.5)
                            )
                        Image(systemName: "cross.case.fill")
                            .font(.system(size: 20, weight: .bold))
                            .foregroundStyle(Color.tattooViolet)
                    }
                    Text("Healing")
                        .font(.system(size: 10, weight: .bold))
                        .foregroundStyle(.white)
                        .shadow(color: .black, radius: 2)
                }
            }
            .buttonStyle(.plain)
        }
        .padding(.horizontal, 24)
        .padding(.bottom, 12)
    }
}
