import SwiftUI

public struct HoodieCanvasView: View {
    let colorway: HoodieColorway
    let angle: HoodieAngle
    @State private var dragOffset: CGSize = .zero

    public init(colorway: HoodieColorway, angle: HoodieAngle) {
        self.colorway = colorway
        self.angle = angle
    }

    public var body: some View {
        ZStack {
            // Ambient Neon Core Glow
            Circle()
                .fill(colorway.glowColor)
                .frame(width: 260, height: 260)
                .blur(radius: 40)

            switch angle {
            case .front:
                frontHoodieView
            case .back:
                backBlueprintView
            case .macro:
                macroStitchView
            }
        }
        .frame(width: 320, height: 340)
        .rotation3DEffect(
            .degrees(Double(dragOffset.width / 12)),
            axis: (x: 0, y: 1, z: 0)
        )
        .rotation3DEffect(
            .degrees(Double(-dragOffset.height / 12)),
            axis: (x: 1, y: 0, z: 0)
        )
        .gesture(
            DragGesture()
                .onChanged { value in
                    dragOffset = value.translation
                }
                .onEnded { _ in
                    withAnimation(.spring(response: 0.4, dampingFraction: 0.6)) {
                        dragOffset = .zero
                    }
                }
        )
    }

    private var frontHoodieView: some View {
        ZStack {
            // Torso & Body Base
            RoundedRectangle(cornerRadius: 38)
                .fill(
                    LinearGradient(
                        colors: [colorway.secondaryColor, colorway.primaryColor],
                        startPoint: .top,
                        endPoint: .bottom
                    )
                )
                .frame(width: 220, height: 230)
                .offset(y: 35)
                .shadow(color: .black.opacity(0.55), radius: 24, y: 14)

            // Sleeves (Left & Right)
            HStack(spacing: 160) {
                // Left Sleeve
                RoundedRectangle(cornerRadius: 24)
                    .fill(colorway.primaryColor)
                    .frame(width: 60, height: 160)
                    .rotationEffect(.degrees(22))
                    .offset(y: 40)

                // Right Sleeve
                RoundedRectangle(cornerRadius: 24)
                    .fill(colorway.primaryColor)
                    .frame(width: 60, height: 160)
                    .rotationEffect(.degrees(-22))
                    .offset(y: 40)
            }

            // Kangaroo Pocket
            RoundedRectangle(cornerRadius: 18)
                .fill(colorway.primaryColor.opacity(0.85))
                .frame(width: 150, height: 75)
                .overlay(
                    RoundedRectangle(cornerRadius: 18)
                        .stroke(Color.white.opacity(0.08), lineWidth: 1)
                )
                .offset(y: 90)

            // Ribbed Hem & Cuffs
            RoundedRectangle(cornerRadius: 12)
                .fill(colorway.ribColor)
                .frame(width: 200, height: 22)
                .offset(y: 140)

            // Architectural Crossover Hood
            ZStack {
                Circle()
                    .fill(colorway.primaryColor)
                    .frame(width: 120, height: 100)
                    .offset(y: -55)

                Circle()
                    .fill(Color.black.opacity(0.65))
                    .frame(width: 78, height: 60)
                    .offset(y: -48)

                // Drawstrings with Iridescent Aglets
                HStack(spacing: 28) {
                    VStack(spacing: 0) {
                        Capsule().fill(Color.white.opacity(0.7)).frame(width: 2.5, height: 42)
                        Capsule().fill(LinearGradient(colors: [.cyan, .purple, .pink], startPoint: .top, endPoint: .bottom)).frame(width: 4, height: 12)
                    }
                    VStack(spacing: 0) {
                        Capsule().fill(Color.white.opacity(0.7)).frame(width: 2.5, height: 42)
                        Capsule().fill(LinearGradient(colors: [.cyan, .purple, .pink], startPoint: .top, endPoint: .bottom)).frame(width: 4, height: 12)
                    }
                }
                .offset(y: -8)
            }

            // Precision Embroidered Luminous BIT Atom Crest (Chest)
            AtomLogoView(size: 42)
                .offset(x: 34, y: 12)

            // Woven NFC Tag (Hem)
            HStack(spacing: 4) {
                Text("NFC")
                    .font(.system(size: 7, weight: .black))
                    .foregroundStyle(Color.cyan)
                Image(systemName: "wave.3.forward")
                    .font(.system(size: 6))
                    .foregroundStyle(.white)
            }
            .padding(.horizontal, 6)
            .padding(.vertical, 3)
            .background(Color.black.opacity(0.85), in: Capsule())
            .overlay(Capsule().stroke(Color.white.opacity(0.2), lineWidth: 0.5))
            .offset(x: -64, y: 138)
        }
    }

    private var backBlueprintView: some View {
        ZStack {
            // Torso Back Base
            RoundedRectangle(cornerRadius: 38)
                .fill(
                    LinearGradient(
                        colors: [colorway.secondaryColor, colorway.primaryColor],
                        startPoint: .top,
                        endPoint: .bottom
                    )
                )
                .frame(width: 220, height: 230)
                .offset(y: 35)

            // Hood Resting Back
            Circle()
                .fill(colorway.primaryColor)
                .frame(width: 125, height: 80)
                .offset(y: -50)

            // Massive Technical Blueprint Graphic
            VStack(spacing: 12) {
                ZStack {
                    Circle()
                        .stroke(LinearGradient(colors: [.cyan, .purple, .pink], startPoint: .topLeading, endPoint: .bottomTrailing), style: StrokeStyle(lineWidth: 1, dash: [4, 4]))
                        .frame(width: 110, height: 110)

                    AtomLogoView(size: 86)
                }

                VStack(spacing: 3) {
                    Text("BEYOND IMAGINATION")
                        .font(.system(size: 8, weight: .black))
                        .tracking(3)
                        .foregroundStyle(.white)
                    Text("SPEC 2.3 · ATOM CORE 01")
                        .font(.system(size: 6.5, weight: .bold))
                        .tracking(1.5)
                        .foregroundStyle(Color.cyan)
                }
            }
            .offset(y: 35)
        }
    }

    private var macroStitchView: some View {
        ZStack {
            RoundedRectangle(cornerRadius: 24)
                .fill(
                    LinearGradient(
                        colors: [colorway.secondaryColor, colorway.primaryColor],
                        startPoint: .topLeading,
                        endPoint: .bottomTrailing
                    )
                )
                .frame(width: 280, height: 280)
                .overlay(
                    RoundedRectangle(cornerRadius: 24)
                        .stroke(Color.white.opacity(0.12), lineWidth: 1)
                )

            VStack(spacing: 16) {
                AtomLogoView(size: 130)

                VStack(spacing: 5) {
                    Text("REFLECTIVE METALLIC THREAD")
                        .font(.system(size: 10, weight: .black))
                        .tracking(2)
                        .foregroundStyle(.white)
                    Text("460 GSM ORGANIC FRENCH TERRY FLEECE")
                        .font(.system(size: 8, weight: .bold))
                        .tracking(1)
                        .foregroundStyle(Color.cyan)
                }
            }
        }
    }
}

public struct AtomLogoView: View {
    let size: CGFloat

    public var body: some View {
        ZStack {
            // Orbit Ellipse 1 (Horizontal)
            Ellipse()
                .stroke(
                    LinearGradient(colors: [.cyan, .purple, .pink], startPoint: .leading, endPoint: .trailing),
                    lineWidth: max(1.5, size * 0.04)
                )
                .frame(width: size, height: size * 0.38)

            // Orbit Ellipse 2 (60 Deg)
            Ellipse()
                .stroke(
                    LinearGradient(colors: [.cyan, .purple, .pink], startPoint: .leading, endPoint: .trailing),
                    lineWidth: max(1.5, size * 0.04)
                )
                .frame(width: size, height: size * 0.38)
                .rotationEffect(.degrees(60))

            // Orbit Ellipse 3 (120 Deg)
            Ellipse()
                .stroke(
                    LinearGradient(colors: [.cyan, .purple, .pink], startPoint: .leading, endPoint: .trailing),
                    lineWidth: max(1.5, size * 0.04)
                )
                .frame(width: size, height: size * 0.38)
                .rotationEffect(.degrees(120))

            // Keyhole Gateway Center
            KeyholeShape()
                .stroke(Color.white, lineWidth: max(1.6, size * 0.045))
                .frame(width: size * 0.26, height: size * 0.36)
                .shadow(color: .white.opacity(0.8), radius: 6)

            // Luminous Particle Nodes
            Circle()
                .fill(Color.white)
                .frame(width: max(3, size * 0.06), height: max(3, size * 0.06))
                .offset(x: size * 0.45, y: -size * 0.06)

            Circle()
                .fill(Color.white)
                .frame(width: max(2.5, size * 0.05), height: max(2.5, size * 0.05))
                .offset(x: -size * 0.28, y: -size * 0.34)
        }
    }
}

struct KeyholeShape: Shape {
    func path(in rect: CGRect) -> Path {
        var path = Path()
        let w = rect.width
        let h = rect.height

        // Arch head
        path.addArc(
            center: CGPoint(x: w / 2, y: h * 0.32),
            radius: w * 0.38,
            startAngle: .degrees(150),
            endAngle: .degrees(30),
            clockwise: false
        )
        // Right taper down
        path.addLine(to: CGPoint(x: w * 0.85, y: h * 0.95))
        // Bottom base
        path.addLine(to: CGPoint(x: w * 0.15, y: h * 0.95))
        // Left taper up
        path.closeSubpath()
        return path
    }
}
