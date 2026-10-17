import SwiftUI

struct TattooPlacementCanvasView: View {
    @ObservedObject var state: ARTattooPlacementState
    var poseAnchor: BodyPoseAnchor? = nil

    var body: some View {
        GeometryReader { geometry in
            let baseFrame = ARTattooPlacementState.baseStencilFrame(for: geometry.size)
            let anchorOffset: CGSize = {
                guard let anchor = poseAnchor else { return .zero }
                return CGSize(
                    width: (anchor.centerNormalized.x - 0.5) * geometry.size.width,
                    height: (anchor.centerNormalized.y - 0.5) * geometry.size.height
                )
            }()
            let anchorAngle: Angle = {
                guard let anchor = poseAnchor else { return .zero }
                return .radians(anchor.angleRadians)
            }()

            ZStack {
                // Body Anatomy Alignment Guide
                if state.bodyGuide != .none {
                    BodyGuideOverlayView(guide: state.bodyGuide)
                        .transition(.opacity)
                }

                // Active Vision Body-Pose Anchor Indicator
                if let anchor = poseAnchor {
                    VStack {
                        HStack(spacing: 6) {
                            Circle()
                                .fill(Color.green)
                                .frame(width: 7, height: 7)
                            Text(anchor.label.uppercased())
                                .font(.system(size: 10, weight: .black))
                                .tracking(1.1)
                                .foregroundStyle(.white)
                        }
                        .padding(.horizontal, 12)
                        .padding(.vertical, 5)
                        .background(Color.black.opacity(0.65), in: Capsule())
                        .overlay(Capsule().stroke(Color.green.opacity(0.55), lineWidth: 1))
                        .padding(.top, 58)
                        Spacer()
                    }
                    .allowsHitTesting(false)
                }

                // Interactive Stencil Canvas
                if state.selectedStencil != nil {
                    StencilImageView(state: state, baseFrame: baseFrame)
                        .scaleEffect(x: state.isMirrored ? -state.totalScale : state.totalScale, y: state.totalScale)
                        .rotationEffect(state.totalRotation + anchorAngle)
                        .offset(
                            x: state.totalOffset.width + anchorOffset.width,
                            y: state.totalOffset.height + anchorOffset.height
                        )
                        .opacity(state.opacity)
                        .blendMode(state.blendMode.swiftUIBlendMode)
                        .gesture(
                            SimultaneousGesture(
                                DragGesture()
                                    .onChanged { value in
                                        state.gestureOffset = value.translation
                                    }
                                    .onEnded { value in
                                        state.offset.width += value.translation.width
                                        state.offset.height += value.translation.height
                                        state.gestureOffset = .zero
                                    },
                                SimultaneousGesture(
                                    MagnificationGesture()
                                        .onChanged { value in
                                            state.gestureScale = value
                                        }
                                        .onEnded { value in
                                            state.scale = max(0.2, min(4.5, state.scale * value))
                                            state.gestureScale = 1.0
                                        },
                                    RotationGesture()
                                        .onChanged { angle in
                                            state.gestureRotation = angle
                                        }
                                        .onEnded { angle in
                                            state.rotation += angle
                                            state.gestureRotation = .zero
                                        }
                                )
                            )
                        )
                } else {
                    VStack(spacing: 8) {
                        Image(systemName: "sparkles")
                            .font(.system(size: 38))
                            .foregroundStyle(Color.tattooGold)
                        Text("Select a stencil below to test placement")
                            .font(.subheadline.weight(.semibold))
                            .foregroundStyle(.white.opacity(0.85))
                            .shadow(color: .black.opacity(0.8), radius: 4)
                    }
                    .frame(maxWidth: .infinity, maxHeight: .infinity)
                }
            }
            .frame(width: geometry.size.width, height: geometry.size.height)
        }
    }
}

private struct StencilImageView: View {
    @ObservedObject var state: ARTattooPlacementState
    let baseFrame: CGSize

    var body: some View {
        Group {
            if let processed = state.processedStencilImage {
                Image(uiImage: processed)
                    .resizable()
                    .scaledToFit()
                    .frame(maxWidth: baseFrame.width, maxHeight: baseFrame.height)
            } else if state.isLoadingStencil {
                ProgressView()
                    .tint(.white)
                    .frame(width: baseFrame.width, height: baseFrame.height)
            } else if let url = state.selectedStencil?.previewURL {
                AsyncImage(url: url) { phase in
                    switch phase {
                    case .success(let image):
                        image
                            .resizable()
                            .scaledToFit()
                            .colorMultiply(state.blendMode.tintColor)
                            .frame(maxWidth: baseFrame.width, maxHeight: baseFrame.height)
                    case .empty:
                        ProgressView().tint(.white)
                    case .failure:
                        Image(systemName: "photo.badge.exclamationmark")
                            .font(.largeTitle)
                            .foregroundStyle(.white)
                    @unknown default:
                        EmptyView()
                    }
                }
            }
        }
    }
}

private struct BodyGuideOverlayView: View {
    let guide: BodyPlacementGuide

    var body: some View {
        ZStack {
            switch guide {
            case .forearm:
                VStack(spacing: 24) {
                    RoundedRectangle(cornerRadius: 36)
                        .strokeBorder(
                            Color.tattooGold.opacity(0.45),
                            style: StrokeStyle(lineWidth: 1.5, dash: [8, 6])
                        )
                        .frame(width: 170, height: 380)
                        .overlay(alignment: .top) {
                            Text("FOREARM / WRIST LINE")
                                .font(.system(size: 10, weight: .black))
                                .tracking(1.4)
                                .foregroundStyle(Color.tattooGold)
                                .padding(.top, 12)
                        }
                }
            case .bicep:
                RoundedRectangle(cornerRadius: 48)
                    .strokeBorder(
                        Color.tattooGold.opacity(0.45),
                        style: StrokeStyle(lineWidth: 1.5, dash: [8, 6])
                    )
                    .frame(width: 220, height: 320)
                    .overlay(alignment: .top) {
                        Text("BICEP / DELTOID ZONE")
                            .font(.system(size: 10, weight: .black))
                            .tracking(1.4)
                            .foregroundStyle(Color.tattooGold)
                            .padding(.top, 12)
                    }
            case .chest:
                HStack(spacing: 18) {
                    RoundedRectangle(cornerRadius: 32)
                        .strokeBorder(Color.tattooGold.opacity(0.4), style: StrokeStyle(lineWidth: 1.5, dash: [8, 6]))
                        .frame(width: 140, height: 260)
                    RoundedRectangle(cornerRadius: 32)
                        .strokeBorder(Color.tattooGold.opacity(0.4), style: StrokeStyle(lineWidth: 1.5, dash: [8, 6]))
                        .frame(width: 140, height: 260)
                }
                .overlay(alignment: .top) {
                    Text("CHEST / STERNUM CENTER")
                        .font(.system(size: 10, weight: .black))
                        .tracking(1.4)
                        .foregroundStyle(Color.tattooGold)
                        .padding(.top, -24)
                }
            case .back:
                VStack(spacing: 0) {
                    Rectangle()
                        .fill(Color.tattooGold.opacity(0.5))
                        .frame(width: 1.5, height: 420)
                        .overlay(alignment: .top) {
                            Text("SPINE LINE")
                                .font(.system(size: 10, weight: .black))
                                .tracking(1.4)
                                .foregroundStyle(Color.tattooGold)
                                .padding(.top, -20)
                        }
                }
            case .calf:
                RoundedRectangle(cornerRadius: 40)
                    .strokeBorder(
                        Color.tattooGold.opacity(0.45),
                        style: StrokeStyle(lineWidth: 1.5, dash: [8, 6])
                    )
                    .frame(width: 160, height: 400)
                    .overlay(alignment: .top) {
                        Text("CALF / SHIN CONTOUR")
                            .font(.system(size: 10, weight: .black))
                            .tracking(1.4)
                            .foregroundStyle(Color.tattooGold)
                            .padding(.top, 12)
                    }
            case .ribcage:
                VStack(spacing: 16) {
                    ForEach(0..<4, id: \.self) { _ in
                        Capsule()
                            .strokeBorder(Color.tattooGold.opacity(0.35), style: StrokeStyle(lineWidth: 1.5, dash: [6, 6]))
                            .frame(width: 260, height: 38)
                    }
                }
                .overlay(alignment: .top) {
                    Text("RIBCAGE CONTOUR")
                        .font(.system(size: 10, weight: .black))
                        .tracking(1.4)
                        .foregroundStyle(Color.tattooGold)
                        .padding(.top, -24)
                }
            case .collarbone:
                HStack(spacing: 12) {
                    Capsule()
                        .strokeBorder(Color.tattooGold.opacity(0.45), style: StrokeStyle(lineWidth: 1.5, dash: [6, 6]))
                        .frame(width: 130, height: 24)
                        .rotationEffect(.degrees(-10))
                    Capsule()
                        .strokeBorder(Color.tattooGold.opacity(0.45), style: StrokeStyle(lineWidth: 1.5, dash: [6, 6]))
                        .frame(width: 130, height: 24)
                        .rotationEffect(.degrees(10))
                }
                .overlay(alignment: .top) {
                    Text("COLLARBONE / CLAVICLE")
                        .font(.system(size: 10, weight: .black))
                        .tracking(1.4)
                        .foregroundStyle(Color.tattooGold)
                        .padding(.top, -24)
                }
            case .none:
                EmptyView()
            }
        }
        .allowsHitTesting(false)
    }
}
