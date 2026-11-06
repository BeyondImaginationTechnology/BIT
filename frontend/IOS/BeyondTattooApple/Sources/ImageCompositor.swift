import UIKit
import CoreGraphics

enum ImageCompositor {
    @MainActor
    static func composite(
        backgroundImage: UIImage,
        stencilImage: UIImage,
        state: ARTattooPlacementState,
        viewSize: CGSize,
        isFrontCamera: Bool = false,
        poseAnchor: BodyPoseAnchor? = nil
    ) -> UIImage {
        guard viewSize.width > 0, viewSize.height > 0 else { return backgroundImage }

        // Render at high resolution matching the viewport's aspect ratio
        let renderScale: CGFloat = 3.0
        let outputSize = CGSize(width: viewSize.width * renderScale, height: viewSize.height * renderScale)

        let processedStencil = state.processedStencilImage ?? StencilProcessor.processStencilImage(
            stencilImage,
            mode: state.blendMode,
            inverted: state.isInverted
        )

        let renderer = UIGraphicsImageRenderer(size: outputSize)
        return renderer.image { context in
            let cgContext = context.cgContext

            // 1. Draw camera background using aspect-fill into outputSize (matching AVCaptureVideoPreviewLayer .resizeAspectFill)
            let bgSize = backgroundImage.size
            if bgSize.width > 0 && bgSize.height > 0 {
                let fillScale = max(outputSize.width / bgSize.width, outputSize.height / bgSize.height)
                let drawWidth = bgSize.width * fillScale
                let drawHeight = bgSize.height * fillScale
                let drawRect = CGRect(
                    x: (outputSize.width - drawWidth) / 2,
                    y: (outputSize.height - drawHeight) / 2,
                    width: drawWidth,
                    height: drawHeight
                )

                cgContext.saveGState()
                if isFrontCamera {
                    // Mirror front camera capture horizontally to match selfie viewfinder
                    cgContext.translateBy(x: outputSize.width, y: 0)
                    cgContext.scaleBy(x: -1.0, y: 1.0)
                }
                backgroundImage.draw(in: drawRect)
                cgContext.restoreGState()
            }

            // 2. Compute exact stencil size matching TattooPlacementCanvasView (.scaledToFit inside baseStencilFrame)
            let baseBox = ARTattooPlacementState.baseStencilFrame(for: viewSize)
            let stencilNatural = processedStencil.size
            guard stencilNatural.width > 0, stencilNatural.height > 0 else { return }

            let fitScale = min(baseBox.width / stencilNatural.width, baseBox.height / stencilNatural.height)
            let fittedWidth = stencilNatural.width * fitScale * state.totalScale * renderScale
            let fittedHeight = stencilNatural.height * fitScale * state.totalScale * renderScale

            // 3. Compute center point including Vision pose anchor (if active) + manual user offset
            let anchorOffsetX = ((poseAnchor?.centerNormalized.x ?? 0.5) - 0.5) * viewSize.width
            let anchorOffsetY = ((poseAnchor?.centerNormalized.y ?? 0.5) - 0.5) * viewSize.height

            let centerX = (outputSize.width / 2) + (state.totalOffset.width + anchorOffsetX) * renderScale
            let centerY = (outputSize.height / 2) + (state.totalOffset.height + anchorOffsetY) * renderScale
            let totalAngle = CGFloat(state.totalRotation.radians + (poseAnchor?.angleRadians ?? 0.0))

            cgContext.saveGState()
            cgContext.translateBy(x: centerX, y: centerY)
            cgContext.rotate(by: totalAngle)

            if state.isMirrored {
                cgContext.scaleBy(x: -1.0, y: 1.0)
            }

            let cgBlendMode: CGBlendMode = {
                switch state.blendMode {
                case .violetStencil, .freshInk, .healedInk:
                    return .multiply
                case .whiteHighlight:
                    return .screen
                }
            }()

            let stencilRect = CGRect(
                x: -fittedWidth / 2,
                y: -fittedHeight / 2,
                width: fittedWidth,
                height: fittedHeight
            )

            processedStencil.draw(in: stencilRect, blendMode: cgBlendMode, alpha: CGFloat(state.opacity))
            cgContext.restoreGState()
        }
    }
}
