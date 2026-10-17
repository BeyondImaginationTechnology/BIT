import UIKit
import CoreGraphics

enum StencilProcessor {
    /// Converts white/near-white background pixels into transparent alpha and tints linework
    /// according to the active `TattooBlendMode`.
    static func processStencilImage(_ source: UIImage, mode: TattooBlendMode, inverted: Bool = false) -> UIImage {
        guard let cgImage = source.cgImage else { return source }

        let width = cgImage.width
        let height = cgImage.height
        guard width > 0, height > 0 else { return source }

        let bytesPerPixel = 4
        let bytesPerRow = bytesPerPixel * width
        let bitsPerComponent = 8

        var rawData = [UInt8](repeating: 0, count: width * height * bytesPerPixel)
        guard let colorSpace = CGColorSpace(name: CGColorSpace.sRGB),
              let context = CGContext(
                  data: &rawData,
                  width: width,
                  height: height,
                  bitsPerComponent: bitsPerComponent,
                  bytesPerRow: bytesPerRow,
                  space: colorSpace,
                  bitmapInfo: CGImageAlphaInfo.premultipliedLast.rawValue | CGBitmapInfo.byteOrder32Big.rawValue
              ) else {
            return source
        }

        context.draw(cgImage, in: CGRect(x: 0, y: 0, width: width, height: height))

        let targetRGB: (r: UInt8, g: UInt8, b: UInt8) = {
            switch mode {
            case .violetStencil:
                return (142, 54, 235) // Thermal carbon purple
            case .freshInk:
                return (16, 16, 22)   // Crisp fresh black ink
            case .healedInk:
                return (48, 52, 60)   // Settled charcoal matte ink
            case .whiteHighlight:
                return (248, 246, 255) // White stencil linework
            }
        }()

        let pixelCount = width * height
        for i in 0..<pixelCount {
            let offset = i * 4
            let r = rawData[offset]
            let g = rawData[offset + 1]
            let b = rawData[offset + 2]
            let a = rawData[offset + 3]

            if a < 10 {
                // Already transparent pixel
                rawData[offset] = 0
                rawData[offset + 1] = 0
                rawData[offset + 2] = 0
                rawData[offset + 3] = 0
                continue
            }

            // Perceived luminance (0 = black line, 255 = white paper background)
            let luminance = (Int(r) * 299 + Int(g) * 587 + Int(b) * 114) / 1000
            let darkness = inverted ? luminance : (255 - luminance)

            // Threshold out white/near-white background (darkness < 28 becomes transparent)
            if darkness < 28 {
                rawData[offset] = 0
                rawData[offset + 1] = 0
                rawData[offset + 2] = 0
                rawData[offset + 3] = 0
            } else {
                // Smooth alpha ramp from threshold to solid line
                let normalizedAlpha = min(255, (darkness - 28) * 255 / 180)
                let finalAlpha = (normalizedAlpha * Int(a)) / 255

                // Premultiply RGB by finalAlpha
                rawData[offset] = UInt8((Int(targetRGB.r) * finalAlpha) / 255)
                rawData[offset + 1] = UInt8((Int(targetRGB.g) * finalAlpha) / 255)
                rawData[offset + 2] = UInt8((Int(targetRGB.b) * finalAlpha) / 255)
                rawData[offset + 3] = UInt8(finalAlpha)
            }
        }

        guard let outputCGImage = context.makeImage() else {
            return source
        }
        return UIImage(cgImage: outputCGImage, scale: source.scale, orientation: source.imageOrientation)
    }
}
