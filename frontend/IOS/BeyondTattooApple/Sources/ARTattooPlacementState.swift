import SwiftUI
import UIKit
import Combine

enum TattooBlendMode: String, CaseIterable, Identifiable, Sendable {
    case violetStencil = "Violet Trace"
    case freshInk = "Fresh Ink"
    case healedInk = "Healed Ink"
    case whiteHighlight = "White Stencil"

    var id: String { rawValue }

    var iconName: String {
        switch self {
        case .violetStencil: return "pencil.and.outline"
        case .freshInk: return "drop.fill"
        case .healedInk: return "shadow"
        case .whiteHighlight: return "sun.max.fill"
        }
    }

    var tintColor: Color {
        switch self {
        case .violetStencil: return Color(red: 0.65, green: 0.28, blue: 0.98)
        case .freshInk: return Color(red: 0.08, green: 0.08, blue: 0.12)
        case .healedInk: return Color(red: 0.22, green: 0.22, blue: 0.26)
        case .whiteHighlight: return Color.white
        }
    }

    var swiftUIBlendMode: BlendMode {
        switch self {
        case .violetStencil: return .multiply
        case .freshInk: return .multiply
        case .healedInk: return .multiply
        case .whiteHighlight: return .screen
        }
    }

    var defaultOpacity: Double {
        switch self {
        case .violetStencil: return 0.85
        case .freshInk: return 0.92
        case .healedInk: return 0.74
        case .whiteHighlight: return 0.88
        }
    }
}

enum BodyPlacementGuide: String, CaseIterable, Identifiable, Sendable {
    case none = "Off"
    case forearm = "Forearm"
    case bicep = "Bicep"
    case chest = "Chest"
    case ribcage = "Ribcage"
    case back = "Back"
    case calf = "Calf"
    case collarbone = "Collarbone"

    var id: String { rawValue }

    var systemImage: String {
        switch self {
        case .none: return "eye.slash"
        case .forearm: return "hand.raised.fill"
        case .bicep: return "figure.arms.open"
        case .chest: return "shield.fill"
        case .ribcage: return "lines.measurement.horizontal"
        case .back: return "figure.stand"
        case .calf: return "shoeprints.fill"
        case .collarbone: return "waveform.path"
        }
    }

    var tipDescription: String {
        switch self {
        case .none: return "Free placement"
        case .forearm: return "Align along the inner forearm flexor line"
        case .bicep: return "Center across the bicep or deltoid curve"
        case .chest: return "Center between pectoral planes or sternum"
        case .ribcage: return "Align along rib contour with natural breath curve"
        case .back: return "Follow spine symmetry or shoulder blade"
        case .calf: return "Vertical alignment along outer gastrocnemius"
        case .collarbone: return "Follow the clavicle arch toward the shoulder"
        }
    }
}

struct ARStencilItem: Identifiable, Hashable {
    let id: String
    let title: String
    let collectionName: String
    let previewURL: URL?
    let localImage: UIImage?
    let style: String
    let recommendedPlacement: String

    init(
        id: String,
        title: String,
        collectionName: String,
        previewURL: URL? = nil,
        localImage: UIImage? = nil,
        style: String = "Black & Grey",
        recommendedPlacement: String = "Forearm / Arm"
    ) {
        self.id = id
        self.title = title
        self.collectionName = collectionName
        self.previewURL = previewURL
        self.localImage = localImage
        self.style = style
        self.recommendedPlacement = recommendedPlacement
    }

    static func from(drop: StencilDrop) -> ARStencilItem {
        ARStencilItem(
            id: drop.id,
            title: drop.title,
            collectionName: drop.collection,
            previewURL: drop.stencilURL,
            style: "Drop · \(drop.rewardBits) Bits",
            recommendedPlacement: drop.placement
        )
    }

    static func from(scheduled: ScheduledStencil, collection: String) -> ARStencilItem {
        ARStencilItem(
            id: scheduled.id,
            title: scheduled.name,
            collectionName: collection,
            previewURL: scheduled.stencilURL,
            style: scheduled.style,
            recommendedPlacement: scheduled.placement
        )
    }
}

@MainActor
final class ARTattooPlacementState: ObservableObject {
    @Published var offset: CGSize = .zero
    @Published var gestureOffset: CGSize = .zero

    @Published var scale: CGFloat = 1.0
    @Published var gestureScale: CGFloat = 1.0

    @Published var rotation: Angle = .zero
    @Published var gestureRotation: Angle = .zero

    @Published var opacity: Double = 0.85
    @Published var blendMode: TattooBlendMode = .violetStencil {
        didSet { reprocessCurrentImage() }
    }
    @Published var isMirrored: Bool = false
    @Published var isInverted: Bool = false {
        didSet { reprocessCurrentImage() }
    }
    @Published var bodyGuide: BodyPlacementGuide = .none

    @Published var selectedStencil: ARStencilItem?
    @Published var customImportedStencils: [ARStencilItem] = []

    // Loaded & background-stripped stencil image for accurate rendering & compositing
    @Published private(set) var rawStencilImage: UIImage?
    @Published private(set) var processedStencilImage: UIImage?
    @Published private(set) var isLoadingStencil: Bool = false

    private var imageLoadTask: Task<Void, Never>?

    var totalOffset: CGSize {
        CGSize(
            width: offset.width + gestureOffset.width,
            height: offset.height + gestureOffset.height
        )
    }

    var totalScale: CGFloat {
        max(0.15, min(4.5, scale * gestureScale))
    }

    var totalRotation: Angle {
        rotation + gestureRotation
    }

    static func baseStencilFrame(for viewSize: CGSize) -> CGSize {
        let maxW = min(280.0, max(160.0, viewSize.width * 0.72))
        let maxH = min(380.0, max(200.0, viewSize.height * 0.48))
        return CGSize(width: maxW, height: maxH)
    }

    func selectStencil(_ stencil: ARStencilItem) {
        selectedStencil = stencil
        resetTransform()
        loadStencilImage(for: stencil)
    }

    private func loadStencilImage(for stencil: ARStencilItem) {
        imageLoadTask?.cancel()
        if let local = stencil.localImage {
            rawStencilImage = local
            reprocessCurrentImage()
            isLoadingStencil = false
            return
        }
        guard let url = stencil.previewURL else {
            rawStencilImage = nil
            processedStencilImage = nil
            isLoadingStencil = false
            return
        }

        isLoadingStencil = true
        let mode = blendMode
        let inv = isInverted
        imageLoadTask = Task {
            do {
                let (data, _) = try await URLSession.shared.data(from: url)
                guard !Task.isCancelled, let loaded = UIImage(data: data) else { return }
                let processed = StencilProcessor.processStencilImage(loaded, mode: mode, inverted: inv)
                guard !Task.isCancelled else { return }
                self.rawStencilImage = loaded
                self.processedStencilImage = processed
                self.isLoadingStencil = false
            } catch {
                if !Task.isCancelled {
                    self.isLoadingStencil = false
                }
            }
        }
    }

    private func reprocessCurrentImage() {
        guard let raw = rawStencilImage else { return }
        processedStencilImage = StencilProcessor.processStencilImage(raw, mode: blendMode, inverted: isInverted)
    }

    func resetTransform() {
        offset = .zero
        gestureOffset = .zero
        scale = 1.0
        gestureScale = 1.0
        rotation = .zero
        gestureRotation = .zero
    }

    func toggleMirror() {
        isMirrored.toggle()
    }

    func cycleBlendMode() {
        let all = TattooBlendMode.allCases
        guard let index = all.firstIndex(of: blendMode) else { return }
        let nextIndex = (index + 1) % all.count
        blendMode = all[nextIndex]
        opacity = blendMode.defaultOpacity
    }

    func cycleBodyGuide() {
        let all = BodyPlacementGuide.allCases
        guard let index = all.firstIndex(of: bodyGuide) else { return }
        let nextIndex = (index + 1) % all.count
        bodyGuide = all[nextIndex]
    }

    func addCustomImported(image: UIImage, name: String = "My Stencil") {
        let item = ARStencilItem(
            id: UUID().uuidString,
            title: name,
            collectionName: "Imported",
            previewURL: nil,
            localImage: image,
            style: "Custom Import",
            recommendedPlacement: "Freeform"
        )
        customImportedStencils.insert(item, at: 0)
        selectStencil(item)
    }
}
