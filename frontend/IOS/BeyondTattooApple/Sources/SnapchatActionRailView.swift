import SwiftUI
import PhotosUI

struct SnapchatActionRailView: View {
    @ObservedObject var cameraService: CameraService
    @ObservedObject var placementState: ARTattooPlacementState
    @Binding var showNeedleBot: Bool
    @Binding var showCreateStencil: Bool
    @Binding var showOpacityControl: Bool

    var body: some View {
        VStack(spacing: 12) {
            // Flip Camera
            SnapchatRailButton(
                iconName: "arrow.triangle.2.circlepath.camera.fill",
                label: "Flip"
            ) {
                cameraService.flipCamera()
            }

            // Flash / Torch
            SnapchatRailButton(
                iconName: cameraService.isTorchOn ? "bolt.fill" : "bolt.slash.fill",
                label: "Flash",
                isActive: cameraService.isTorchOn
            ) {
                cameraService.toggleTorch()
            }

            // Vision Body-Pose Tracking Anchor
            SnapchatRailButton(
                iconName: "figure.arms.open",
                label: cameraService.isVisionTrackingEnabled ? "ML Track" : "Track",
                isActive: cameraService.isVisionTrackingEnabled,
                accentColor: cameraService.isVisionTrackingEnabled ? Color.green : nil
            ) {
                cameraService.setVisionTracking(
                    enabled: !cameraService.isVisionTrackingEnabled,
                    guide: placementState.bodyGuide
                )
            }

            // Blend Mode / Ink Style (Violet Stencil, Fresh Ink, Healed, White)
            SnapchatRailButton(
                iconName: placementState.blendMode.iconName,
                label: placementState.blendMode.rawValue,
                badgeText: "Ink",
                accentColor: placementState.blendMode.tintColor
            ) {
                placementState.cycleBlendMode()
            }

            // Stencil Mirror / Horizontal Flip
            SnapchatRailButton(
                iconName: "arrow.left.and.right.righttriangle.left.righttriangle.right.fill",
                label: "Mirror",
                isActive: placementState.isMirrored
            ) {
                placementState.toggleMirror()
            }

            // Body Anatomy Guide
            SnapchatRailButton(
                iconName: placementState.bodyGuide.systemImage,
                label: placementState.bodyGuide.rawValue,
                badgeText: "Guide",
                isActive: placementState.bodyGuide != .none
            ) {
                placementState.cycleBodyGuide()
                if cameraService.isVisionTrackingEnabled {
                    cameraService.setVisionTracking(enabled: true, guide: placementState.bodyGuide)
                }
            }

            // Opacity Fine-Tuning Slider Toggle
            SnapchatRailButton(
                iconName: "slider.horizontal.3",
                label: "\(Int(placementState.opacity * 100))%",
                isActive: showOpacityControl
            ) {
                withAnimation(.spring(response: 0.35, dampingFraction: 0.8)) {
                    showOpacityControl.toggle()
                }
            }

            // Violet Trace / Stencil Creator
            SnapchatRailButton(
                iconName: "wand.and.stars",
                label: "Trace",
                accentColor: Color.tattooGold
            ) {
                showCreateStencil = true
            }

            // Reset Placement
            if placementState.offset != .zero || placementState.scale != 1.0 || placementState.rotation != .zero {
                SnapchatRailButton(
                    iconName: "arrow.counterclockwise",
                    label: "Reset"
                ) {
                    withAnimation(.spring()) {
                        placementState.resetTransform()
                    }
                }
            }

            // Needle Bot AI Assistant
            SnapchatRailButton(
                iconName: "sparkles",
                label: "AI Advice",
                accentColor: Color.tattooGold
            ) {
                showNeedleBot = true
            }
        }
        .padding(.trailing, 14)
    }
}

struct SnapchatRailButton: View {
    let iconName: String
    let label: String
    var badgeText: String? = nil
    var isActive: Bool = false
    var accentColor: Color? = nil
    let action: () -> Void

    var body: some View {
        Button(action: {
            let impact = UIImpactFeedbackGenerator(style: .light)
            impact.impactOccurred()
            action()
        }) {
            VStack(spacing: 3) {
                ZStack {
                    Circle()
                        .fill(isActive ? Color.tattooViolet.opacity(0.85) : Color.black.opacity(0.55))
                        .frame(width: 42, height: 42)
                        .overlay(
                            Circle()
                                .stroke(isActive ? Color.tattooGold : Color.white.opacity(0.25), lineWidth: 1)
                        )
                        .shadow(color: .black.opacity(0.4), radius: 6, x: 0, y: 3)

                    Image(systemName: iconName)
                        .font(.system(size: 18, weight: .bold))
                        .foregroundStyle(accentColor ?? (isActive ? Color.white : Color.white.opacity(0.92)))
                }

                Text(label)
                    .font(.system(size: 9.5, weight: .bold))
                    .foregroundStyle(.white)
                    .shadow(color: .black.opacity(0.9), radius: 3, x: 0, y: 1)
                    .lineLimit(1)
            }
        }
        .buttonStyle(.plain)
    }
}
