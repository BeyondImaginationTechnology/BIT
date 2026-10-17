import UIKit
import CoreGraphics

enum ImageCompositor {
    static func composite(
        backgroundImage: UIImage,
        stencilImage: UIImage,
        state: ARTattooPlacementState,
        viewSize: CGSize
    ) -> UIImage {
        let targetSize = backgroundImage.size
        guard targetSize.width > 0, targetSize.height > 0 else { return backgroundImage }

        let renderer = UIGraphicsImageRenderer(size: targetSize)
        return renderer.image { context in
            let cgContext = context.cgContext

            // 1. Draw base camera photo
            backgroundImage.draw(in: CGRect(origin: .zero, size: targetSize))

            // 2. Calculate coordinate mapping from screen coordinates to image coordinates
            let scaleX = targetSize.width / max(viewSize.width, 1)
            let scaleY = targetSize.height / max(viewSize.height, 1)

            let centerX = (targetSize.width / 2) + (state.totalOffset.width * scaleX)
            let centerY = (targetSize.height / 2) + (state.totalOffset.height * scaleY)

            // Base stencil dimensions (proportional to target size)
            let baseStencilWidth = targetSize.width * 0.45 * state.totalScale
            let baseStencilHeight = baseStencilWidth * (stencilImage.size.height / max(stencilImage.size.width, 1))

            cgContext.saveGState()

            // Translate to center point for rotation and scaling
            cgContext.translateBy(x: centerX, y: centerY)
            cgContext.rotate(by: CGFloat(state.totalRotation.radians))

            if state.isMirrored {
                cgContext.scaleBy(x: -1.0, y: 1.0)
            }

            cgContext.setAlpha(CGFloat(state.opacity))

            // Set blend mode
            switch state.blendMode {
            case .violetStencil, .freshInk, .healedInk:
                cgContext.setBlendMode(.multiply)
            case .whiteHighlight:
                cgContext.setBlendMode(.screen)
            }

            let stencilRect = CGRect(
                x: -baseStencilWidth / 2,
                y: -baseStencilHeight / 2,
                width: baseStencilWidth,
                height: baseStencilHeight
            )

            // Stencil tinting if violet stencil
            if state.blendMode == .violetStencil {
                if let tintedStencil = tintStencil(image: stencilImage, color: UIColor(red: 0.65, green: 0.28, blue: 0.98, alpha: 1.0)) {
                    tintedStencil.draw(in: stencilRect)
                } else {
                    stencilImage.draw(in: stencilRect)
                }
            } else {
                stencilImage.draw(in: stencilRect)
            }

            cgContext.restoreGState()
        }
    }

    private static func tintStencil(image: UIImage, color: UIColor) -> UIImage? {
        let size = image.size
        let renderer = UIGraphicsImageRenderer(size: size)
        return renderer.image { ctx in
            color.setFill()
            ctx.fill(CGRect(origin: .zero, size: size))
            image.draw(in: CGRect(origin: .zero, size: size), blendMode: .destinationIn, alpha: 1.0)
        }
    }
}
