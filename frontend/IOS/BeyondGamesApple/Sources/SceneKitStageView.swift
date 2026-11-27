import SwiftUI
import SceneKit
import UIKit

public enum StudioLightingPreset: String, CaseIterable, Identifiable {
    case cyberNeon = "Cyber Neon"
    case solarGold = "Solar Gold"
    case deepSpace = "Deep Space"

    public var id: String { rawValue }
}

public struct SceneKitStageView: UIViewRepresentable {
    public let kind: Showcase3DKind
    public let lighting: StudioLightingPreset
    public let autoRotate: Bool

    public init(
        kind: Showcase3DKind,
        lighting: StudioLightingPreset = .cyberNeon,
        autoRotate: Bool = true
    ) {
        self.kind = kind
        self.lighting = lighting
        self.autoRotate = autoRotate
    }

    public func makeCoordinator() -> Coordinator {
        Coordinator(kind: kind, lighting: lighting, autoRotate: autoRotate)
    }

    public func makeUIView(context: Context) -> SCNView {
        let scnView = SCNView()
        scnView.allowsCameraControl = true
        scnView.autoenablesDefaultLighting = false
        scnView.antialiasingMode = .multisampling4X
        scnView.backgroundColor = UIColor(hex: "#080A1A")
        scnView.scene = buildScene()
        return scnView
    }

    public func updateUIView(_ uiView: SCNView, context: Context) {
        if context.coordinator.kind != kind ||
           context.coordinator.lighting != lighting ||
           context.coordinator.autoRotate != autoRotate {
            context.coordinator.kind = kind
            context.coordinator.lighting = lighting
            context.coordinator.autoRotate = autoRotate
            uiView.scene = buildScene()
        }
    }

    public final class Coordinator {
        var kind: Showcase3DKind
        var lighting: StudioLightingPreset
        var autoRotate: Bool

        init(kind: Showcase3DKind, lighting: StudioLightingPreset, autoRotate: Bool) {
            self.kind = kind
            self.lighting = lighting
            self.autoRotate = autoRotate
        }
    }

    private func buildScene() -> SCNScene {
        let scene = SCNScene()
        scene.background.contents = backgroundColor(for: lighting)

        // Camera
        let cameraNode = SCNNode()
        let camera = SCNCamera()
        camera.fieldOfView = 46
        camera.wantsHDR = true
        cameraNode.camera = camera
        cameraNode.position = SCNVector3(0, 1.55, 4.6)
        cameraNode.eulerAngles = SCNVector3(-0.26, 0, 0)
        scene.rootNode.addChildNode(cameraNode)

        // Studio Pedestal Disc
        let pedestal = SCNCylinder(radius: 1.75, height: 0.10)
        let pedMat = SCNMaterial()
        pedMat.lightingModel = .physicallyBased
        pedMat.diffuse.contents = UIColor(hex: "#10142E")
        pedMat.metalness.contents = NSNumber(value: 0.85)
        pedMat.roughness.contents = NSNumber(value: 0.22)
        pedestal.materials = [pedMat]
        let pedNode = SCNNode(geometry: pedestal)
        pedNode.position = SCNVector3(0, -0.82, 0)
        scene.rootNode.addChildNode(pedNode)

        // Glowing Accent Rim on Pedestal
        let rimTorus = SCNTorus(ringRadius: 1.76, pipeRadius: 0.025)
        let rimMat = SCNMaterial()
        rimMat.diffuse.contents = UIColor(hex: kind.accentHex)
        rimMat.emission.contents = UIColor(hex: kind.accentHex)
        rimTorus.materials = [rimMat]
        let rimNode = SCNNode(geometry: rimTorus)
        rimNode.position = SCNVector3(0, -0.77, 0)
        scene.rootNode.addChildNode(rimNode)

        // Subject Node: Load Tripo3D/Blender USDZ if bundled, else build procedural PBR asset
        let subjectRoot = loadBundledModelIfAvailable() ?? buildProceduralAsset(for: kind)
        if autoRotate {
            let spin = SCNAction.repeatForever(SCNAction.rotateBy(x: 0, y: CGFloat.pi * 2, z: 0, duration: 11.0))
            subjectRoot.runAction(spin)
        }
        scene.rootNode.addChildNode(subjectRoot)

        // Studio Lights
        configureLighting(in: scene)
        return scene
    }

    private func loadBundledModelIfAvailable() -> SCNNode? {
        let extensions = ["usdz", "scn"]
        for ext in extensions {
            if let url = Bundle.main.url(forResource: kind.usdzAssetName, withExtension: ext, subdirectory: "Models3D") ??
                         Bundle.main.url(forResource: kind.usdzAssetName, withExtension: ext),
               let loadedScene = try? SCNScene(url: url, options: nil) {
                let container = SCNNode()
                for child in loadedScene.rootNode.childNodes {
                    container.addChildNode(child.clone())
                }
                return container
            }
        }
        return nil
    }

    private func buildProceduralAsset(for kind: Showcase3DKind) -> SCNNode {
        let root = SCNNode()

        switch kind {
        case .starship:
            // Sleek Interceptor Hull
            let hull = SCNCone(topRadius: 0.04, bottomRadius: 0.44, height: 2.1)
            hull.materials = [pbrMaterial(hex: "#1E294B", metalness: 0.88, roughness: 0.2)]
            let hullNode = SCNNode(geometry: hull)
            hullNode.eulerAngles = SCNVector3(-Float.pi / 2, 0, 0)
            root.addChildNode(hullNode)

            // Swept Delta Wings
            let wing = SCNBox(width: 2.2, height: 0.06, length: 0.85, chamferRadius: 0.02)
            wing.materials = [pbrMaterial(hex: "#438CFF", metalness: 0.75, roughness: 0.25)]
            let wingNode = SCNNode(geometry: wing)
            wingNode.position = SCNVector3(0, -0.05, 0.25)
            root.addChildNode(wingNode)

            // Twin Neon Ion Thrusters
            for xOffset in [-0.24, 0.24] as [Float] {
                let thruster = SCNCylinder(radius: 0.11, height: 0.26)
                thruster.materials = [emissiveMaterial(hex: "#38BDF8")]
                let tNode = SCNNode(geometry: thruster)
                tNode.eulerAngles = SCNVector3(Float.pi / 2, 0, 0)
                tNode.position = SCNVector3(xOffset, 0, 1.05)
                root.addChildNode(tNode)
            }

            // Orbiting Warp Ring
            let warp = SCNTorus(ringRadius: 1.35, pipeRadius: 0.03)
            warp.materials = [emissiveMaterial(hex: "#8E5CFF")]
            let warpNode = SCNNode(geometry: warp)
            warpNode.eulerAngles = SCNVector3(Float.pi / 2.4, 0.2, 0)
            root.addChildNode(warpNode)

        case .cyberCar:
            // Cyber Drift Chassis
            let body = SCNBox(width: 1.15, height: 0.34, length: 2.35, chamferRadius: 0.08)
            body.materials = [pbrMaterial(hex: "#191B34", metalness: 0.9, roughness: 0.16)]
            let bodyNode = SCNNode(geometry: body)
            bodyNode.position = SCNVector3(0, -0.22, 0)
            root.addChildNode(bodyNode)

            // Tinted Aero Cabin
            let cabin = SCNBox(width: 0.92, height: 0.28, length: 1.15, chamferRadius: 0.10)
            cabin.materials = [pbrMaterial(hex: "#FF4D74", metalness: 0.65, roughness: 0.12)]
            let cabinNode = SCNNode(geometry: cabin)
            cabinNode.position = SCNVector3(0, 0.06, -0.08)
            root.addChildNode(cabinNode)

            // Neon Underglow Strip
            let glow = SCNBox(width: 1.18, height: 0.03, length: 2.25, chamferRadius: 0.01)
            glow.materials = [emissiveMaterial(hex: "#FF4D74")]
            let glowNode = SCNNode(geometry: glow)
            glowNode.position = SCNVector3(0, -0.40, 0)
            root.addChildNode(glowNode)

            // 4 Wide Drift Wheels
            let wheelPositions: [(Float, Float)] = [(-0.62, -0.72), (0.62, -0.72), (-0.62, 0.72), (0.62, 0.72)]
            for (wx, wz) in wheelPositions {
                let wheel = SCNCylinder(radius: 0.24, height: 0.18)
                wheel.materials = [pbrMaterial(hex: "#0F172A", metalness: 0.4, roughness: 0.6)]
                let wNode = SCNNode(geometry: wheel)
                wNode.eulerAngles = SCNVector3(0, 0, Float.pi / 2)
                wNode.position = SCNVector3(wx, -0.32, wz)
                root.addChildNode(wNode)
            }

        case .skatePark:
            // Grind Rail
            let rail = SCNCylinder(radius: 0.05, height: 2.5)
            rail.materials = [emissiveMaterial(hex: "#23D7C4")]
            let railNode = SCNNode(geometry: rail)
            railNode.eulerAngles = SCNVector3(0, 0, Float.pi / 2)
            railNode.position = SCNVector3(0, -0.35, 0)
            root.addChildNode(railNode)

            // Custom Deck
            let deck = SCNBox(width: 0.56, height: 0.06, length: 2.05, chamferRadius: 0.22)
            deck.materials = [pbrMaterial(hex: "#8E5CFF", metalness: 0.45, roughness: 0.28)]
            let deckNode = SCNNode(geometry: deck)
            deckNode.eulerAngles = SCNVector3(0.08, 0.35, -0.12)
            deckNode.position = SCNVector3(0, 0.05, 0)
            root.addChildNode(deckNode)

        case .kitchenIsland:
            // Stainless Kitchen Counter
            let counter = SCNBox(width: 1.9, height: 0.78, length: 1.15, chamferRadius: 0.05)
            counter.materials = [pbrMaterial(hex: "#334155", metalness: 0.85, roughness: 0.22)]
            let counterNode = SCNNode(geometry: counter)
            counterNode.position = SCNVector3(0, -0.32, 0)
            root.addChildNode(counterNode)

            // Glowing Burners
            for bx in [-0.45, 0.45] as [Float] {
                let burner = SCNTorus(ringRadius: 0.22, pipeRadius: 0.03)
                burner.materials = [emissiveMaterial(hex: "#FF9948")]
                let bNode = SCNNode(geometry: burner)
                bNode.position = SCNVector3(bx, 0.09, 0)
                root.addChildNode(bNode)
            }

            // Stockpot
            let pot = SCNCylinder(radius: 0.24, height: 0.34)
            pot.materials = [pbrMaterial(hex: "#D97706", metalness: 0.88, roughness: 0.2)]
            let potNode = SCNNode(geometry: pot)
            potNode.position = SCNVector3(-0.45, 0.26, 0)
            root.addChildNode(potNode)

        case .streetHoop:
            // Pole
            let pole = SCNCylinder(radius: 0.07, height: 2.1)
            pole.materials = [pbrMaterial(hex: "#1E293B", metalness: 0.8, roughness: 0.3)]
            let poleNode = SCNNode(geometry: pole)
            poleNode.position = SCNVector3(0, 0.25, -0.55)
            root.addChildNode(poleNode)

            // Backboard
            let board = SCNBox(width: 1.45, height: 0.95, length: 0.06, chamferRadius: 0.03)
            board.materials = [pbrMaterial(hex: "#E2E8F0", metalness: 0.2, roughness: 0.15)]
            let boardNode = SCNNode(geometry: board)
            boardNode.position = SCNVector3(0, 0.92, -0.45)
            root.addChildNode(boardNode)

            // Rim
            let rim = SCNTorus(ringRadius: 0.28, pipeRadius: 0.025)
            rim.materials = [emissiveMaterial(hex: "#FF7A32")]
            let rimNode = SCNNode(geometry: rim)
            rimNode.position = SCNVector3(0, 0.62, -0.12)
            root.addChildNode(rimNode)

            // Basketball
            let ball = SCNSphere(radius: 0.20)
            ball.materials = [pbrMaterial(hex: "#EA580C", metalness: 0.1, roughness: 0.65)]
            let ballNode = SCNNode(geometry: ball)
            ballNode.position = SCNVector3(0, 1.05, 0.02)
            root.addChildNode(ballNode)

        case .atomCoin:
            // Gold Medallion Core
            let coin = SCNCylinder(radius: 0.42, height: 0.12)
            coin.materials = [pbrMaterial(hex: "#F59E0B", metalness: 0.92, roughness: 0.14)]
            let coinNode = SCNNode(geometry: coin)
            coinNode.eulerAngles = SCNVector3(Float.pi / 2, 0, 0)
            coinNode.position = SCNVector3(0, 0.22, 0)
            root.addChildNode(coinNode)

            // 3 Intersecting Electron Orbits
            let angles: [(Float, Float, String)] = [
                (0.55, 0.0, "#61F5D7"),
                (-0.55, 1.05, "#8E5CFF"),
                (Float.pi / 2, 0.52, "#38BDF8")
            ]
            for (ax, az, hex) in angles {
                let orbit = SCNTorus(ringRadius: 1.08, pipeRadius: 0.026)
                orbit.materials = [emissiveMaterial(hex: hex)]
                let oNode = SCNNode(geometry: orbit)
                oNode.position = SCNVector3(0, 0.22, 0)
                oNode.eulerAngles = SCNVector3(ax, 0, az)
                root.addChildNode(oNode)
            }
        }

        return root
    }

    private func pbrMaterial(hex: String, metalness: Double, roughness: Double) -> SCNMaterial {
        let mat = SCNMaterial()
        mat.lightingModel = .physicallyBased
        mat.diffuse.contents = UIColor(hex: hex)
        mat.metalness.contents = NSNumber(value: metalness)
        mat.roughness.contents = NSNumber(value: roughness)
        return mat
    }

    private func emissiveMaterial(hex: String) -> SCNMaterial {
        let mat = SCNMaterial()
        mat.diffuse.contents = UIColor(hex: hex)
        mat.emission.contents = UIColor(hex: hex)
        return mat
    }

    private func backgroundColor(for preset: StudioLightingPreset) -> UIColor {
        switch preset {
        case .cyberNeon: return UIColor(hex: "#080A1C")
        case .solarGold: return UIColor(hex: "#19101F")
        case .deepSpace: return UIColor(hex: "#03040B")
        }
    }

    private func configureLighting(in scene: SCNScene) {
        let ambient = SCNLight()
        ambient.type = .ambient
        ambient.intensity = 420
        ambient.color = UIColor.white
        let ambientNode = SCNNode()
        ambientNode.light = ambient
        scene.rootNode.addChildNode(ambientNode)

        let keyLight = SCNLight()
        keyLight.type = .omni
        let rimLight = SCNLight()
        rimLight.type = .omni

        switch lighting {
        case .cyberNeon:
            keyLight.color = UIColor(hex: "#8E5CFF")
            keyLight.intensity = 1350
            rimLight.color = UIColor(hex: "#23D7C4")
            rimLight.intensity = 1100
        case .solarGold:
            keyLight.color = UIColor(hex: "#F59E0B")
            keyLight.intensity = 1400
            rimLight.color = UIColor(hex: "#FB7185")
            rimLight.intensity = 1000
        case .deepSpace:
            keyLight.color = UIColor(hex: "#94A3B8")
            keyLight.intensity = 950
            rimLight.color = UIColor(hex: "#38BDF8")
            rimLight.intensity = 900
        }

        let keyNode = SCNNode()
        keyNode.light = keyLight
        keyNode.position = SCNVector3(3.2, 4.0, 3.8)
        scene.rootNode.addChildNode(keyNode)

        let rimNode = SCNNode()
        rimNode.light = rimLight
        rimNode.position = SCNVector3(-3.5, 2.5, -2.8)
        scene.rootNode.addChildNode(rimNode)
    }
}
