import Foundation
import AVFoundation
import Vision
import UIKit
import Combine

struct BodyPoseAnchor: Equatable, Sendable {
    let centerNormalized: CGPoint // 0...1 in portrait view space
    let widthNormalized: CGFloat  // 0...1 relative to view width
    let angleRadians: Double
    let label: String
}

@MainActor
final class CameraService: NSObject, ObservableObject {
    @Published var isSessionRunning = false
    @Published var isAuthorized = false
    @Published var cameraPosition: AVCaptureDevice.Position = .back
    @Published var isTorchOn = false
    @Published var capturedImage: UIImage?
    @Published var errorMessage: String?
    @Published var isSimulator = false
    @Published var isVisionTrackingEnabled = false
    @Published var targetBodyGuide: BodyPlacementGuide = .none
    @Published var detectedPoseAnchor: BodyPoseAnchor?

    nonisolated(unsafe) let session = AVCaptureSession()
    nonisolated(unsafe) private let photoOutput = AVCapturePhotoOutput()
    nonisolated(unsafe) private let videoDataOutput = AVCaptureVideoDataOutput()
    nonisolated(unsafe) private var videoDeviceInput: AVCaptureDeviceInput?
    private let sessionQueue = DispatchQueue(label: "technology.co.beyondimagination.beyondtattoo.cameraQueue")
    private let visionQueue = DispatchQueue(label: "technology.co.beyondimagination.beyondtattoo.visionQueue")

    // Strong retention of in-flight photo capture delegates so ARC never drops them before callback
    private var activePhotoProcessors: [Int64: PhotoCaptureProcessor] = [:]

    // Thread-safe mirror of tracking state for the vision background queue
    nonisolated(unsafe) private var visionTrackingActive = false
    nonisolated(unsafe) private var visionTargetGuide: BodyPlacementGuide = .none
    nonisolated(unsafe) private var currentCameraPosition: AVCaptureDevice.Position = .back

    override init() {
        super.init()
        #if targetEnvironment(simulator)
        isSimulator = true
        isAuthorized = true
        #else
        checkPermissions()
        #endif
    }

    func setVisionTracking(enabled: Bool, guide: BodyPlacementGuide) {
        isVisionTrackingEnabled = enabled
        targetBodyGuide = guide
        visionTrackingActive = enabled
        visionTargetGuide = guide
        if !enabled {
            detectedPoseAnchor = nil
        } else if isSimulator {
            // Provide simulated body pose anchor in simulator so UI can be tested
            detectedPoseAnchor = BodyPoseAnchor(
                centerNormalized: CGPoint(x: 0.5, y: 0.46),
                widthNormalized: 0.48,
                angleRadians: 0.0,
                label: guide == .none ? "Torso Anchor" : "\(guide.rawValue) Anchor"
            )
        }
    }

    func checkPermissions() {
        switch AVCaptureDevice.authorizationStatus(for: .video) {
        case .authorized:
            isAuthorized = true
            let pos = cameraPosition
            sessionQueue.async { [weak self] in
                self?.configureSessionOnQueue(position: pos)
            }
        case .notDetermined:
            AVCaptureDevice.requestAccess(for: .video) { [weak self] granted in
                Task { @MainActor [weak self] in
                    guard let self else { return }
                    self.isAuthorized = granted
                    if granted {
                        let pos = self.cameraPosition
                        self.sessionQueue.async { [weak self] in
                            self?.configureSessionOnQueue(position: pos)
                        }
                    } else {
                        self.errorMessage = "Camera permission is required for AR tattoo preview."
                    }
                }
            }
        case .denied, .restricted:
            isAuthorized = false
            errorMessage = "Camera permission was denied. Enable camera access in iOS Settings."
        @unknown default:
            isAuthorized = false
        }
    }

    nonisolated private func configureSessionOnQueue(position: AVCaptureDevice.Position) {
        session.beginConfiguration()
        session.sessionPreset = .photo

        if let currentInput = videoDeviceInput {
            session.removeInput(currentInput)
        }

        do {
            let device = AVCaptureDevice.default(.builtInWideAngleCamera, for: .video, position: position)
            guard let videoDevice = device else {
                session.commitConfiguration()
                return
            }
            let input = try AVCaptureDeviceInput(device: videoDevice)
            if session.canAddInput(input) {
                session.addInput(input)
                videoDeviceInput = input
            }

            if !session.outputs.contains(photoOutput) && session.canAddOutput(photoOutput) {
                session.addOutput(photoOutput)
            }

            if !session.outputs.contains(videoDataOutput) && session.canAddOutput(videoDataOutput) {
                videoDataOutput.alwaysDiscardsLateVideoFrames = true
                videoDataOutput.setSampleBufferDelegate(self, queue: visionQueue)
                session.addOutput(videoDataOutput)
            }

            session.commitConfiguration()
            if !session.isRunning {
                session.startRunning()
            }
            let running = session.isRunning
            Task { @MainActor [weak self] in
                self?.isSessionRunning = running
            }
        } catch {
            session.commitConfiguration()
            let message = error.localizedDescription
            Task { @MainActor [weak self] in
                self?.errorMessage = "Failed to access camera: \(message)"
            }
        }
    }

    func startSession() {
        #if targetEnvironment(simulator)
        isSessionRunning = true
        return
        #else
        guard isAuthorized else {
            checkPermissions()
            return
        }
        sessionQueue.async { [weak self] in
            guard let self else { return }
            if !self.session.isRunning {
                self.session.startRunning()
                let running = self.session.isRunning
                Task { @MainActor [weak self] in
                    self?.isSessionRunning = running
                }
            }
        }
        #endif
    }

    func stopSession() {
        #if targetEnvironment(simulator)
        isSessionRunning = false
        return
        #else
        sessionQueue.async { [weak self] in
            guard let self else { return }
            if self.session.isRunning {
                self.session.stopRunning()
                Task { @MainActor [weak self] in
                    self?.isSessionRunning = false
                }
            }
        }
        #endif
    }

    func flipCamera() {
        cameraPosition = (cameraPosition == .back) ? .front : .back
        currentCameraPosition = cameraPosition
        isTorchOn = false
        #if !targetEnvironment(simulator)
        let pos = cameraPosition
        sessionQueue.async { [weak self] in
            self?.configureSessionOnQueue(position: pos)
        }
        #endif
    }

    func toggleTorch() {
        guard cameraPosition == .back else { return }
        guard let device = videoDeviceInput?.device, device.hasTorch else { return }

        do {
            try device.lockForConfiguration()
            if device.torchMode == .on {
                device.torchMode = .off
                isTorchOn = false
            } else {
                try device.setTorchModeOn(level: 1.0)
                isTorchOn = true
            }
            device.unlockForConfiguration()
        } catch {
            errorMessage = "Torch error: \(error.localizedDescription)"
        }
    }

    func capturePhoto(completion: @escaping @MainActor (UIImage?) -> Void) {
        #if targetEnvironment(simulator)
        let simImage = Self.generateSimulatorFrame()
        capturedImage = simImage
        completion(simImage)
        return
        #else
        guard session.isRunning else {
            completion(nil)
            return
        }

        let settings = AVCapturePhotoSettings()
        if isTorchOn, let device = videoDeviceInput?.device, device.hasFlash {
            settings.flashMode = .on
        } else {
            settings.flashMode = .off
        }

        let uniqueID = settings.uniqueID
        let processor = PhotoCaptureProcessor(uniqueID: uniqueID) { [weak self] id, image in
            Task { @MainActor [weak self] in
                self?.activePhotoProcessors.removeValue(forKey: id)
                self?.capturedImage = image
                completion(image)
            }
        }
        activePhotoProcessors[uniqueID] = processor
        photoOutput.capturePhoto(with: settings, delegate: processor)
        #endif
    }

    private static func generateSimulatorFrame() -> UIImage {
        let size = CGSize(width: 1080, height: 1920)
        let renderer = UIGraphicsImageRenderer(size: size)
        return renderer.image { ctx in
            let colors = [
                UIColor(red: 0.16, green: 0.14, blue: 0.18, alpha: 1.0).cgColor,
                UIColor(red: 0.08, green: 0.07, blue: 0.10, alpha: 1.0).cgColor
            ]
            if let gradient = CGGradient(colorsSpace: CGColorSpaceCreateDeviceRGB(), colors: colors as CFArray, locations: [0.0, 1.0]) {
                ctx.cgContext.drawLinearGradient(gradient, start: .zero, end: CGPoint(x: 0, y: size.height), options: [])
            }

            let path = UIBezierPath()
            path.move(to: CGPoint(x: 200, y: 300))
            path.addCurve(to: CGPoint(x: 260, y: 1600), controlPoint1: CGPoint(x: 180, y: 800), controlPoint2: CGPoint(x: 230, y: 1200))
            path.addLine(to: CGPoint(x: 880, y: 1600))
            path.addCurve(to: CGPoint(x: 840, y: 300), controlPoint1: CGPoint(x: 860, y: 1200), controlPoint2: CGPoint(x: 890, y: 800))
            path.close()

            UIColor(red: 0.76, green: 0.65, blue: 0.58, alpha: 0.28).setFill()
            path.fill()
        }
    }
}

extension CameraService: AVCaptureVideoDataOutputSampleBufferDelegate {
    nonisolated func captureOutput(_ output: AVCaptureOutput, didOutput sampleBuffer: CMSampleBuffer, from connection: AVCaptureConnection) {
        guard visionTrackingActive else { return }
        guard let pixelBuffer = CMSampleBufferGetImageBuffer(sampleBuffer) else { return }

        let request = VNDetectHumanBodyPoseRequest()
        let orientation: CGImagePropertyOrientation = (currentCameraPosition == .front) ? .leftMirrored : .right
        let handler = VNImageRequestHandler(cvPixelBuffer: pixelBuffer, orientation: orientation, options: [:])

        do {
            try handler.perform([request])
            guard let observation = request.results?.first else {
                Task { @MainActor [weak self] in
                    self?.detectedPoseAnchor = nil
                }
                return
            }

            let anchor = Self.computeBodyAnchor(from: observation, guide: visionTargetGuide)
            Task { @MainActor [weak self] in
                self?.detectedPoseAnchor = anchor
            }
        } catch {
            // Ignore transient frame pose failures
        }
    }

    nonisolated private static func computeBodyAnchor(
        from observation: VNHumanBodyPoseObservation,
        guide: BodyPlacementGuide
    ) -> BodyPoseAnchor? {
        guard let points = try? observation.recognizedPoints(.all) else { return nil }

        // Vision coordinates have (0,0) at bottom-left; convert y to top-left (1 - y)
        func validPoint(_ key: VNHumanBodyPoseObservation.JointName) -> CGPoint? {
            guard let pt = points[key], pt.confidence > 0.3 else { return nil }
            return CGPoint(x: pt.location.x, y: 1.0 - pt.location.y)
        }

        switch guide {
        case .forearm:
            if let elbow = validPoint(.rightElbow) ?? validPoint(.leftElbow),
               let wrist = validPoint(.rightWrist) ?? validPoint(.leftWrist) {
                let mid = CGPoint(x: (elbow.x + wrist.x) / 2, y: (elbow.y + wrist.y) / 2)
                let dist = hypot(wrist.x - elbow.x, wrist.y - elbow.y)
                let angle = atan2(wrist.y - elbow.y, wrist.x - elbow.x) - (.pi / 2)
                return BodyPoseAnchor(
                    centerNormalized: mid,
                    widthNormalized: max(0.22, min(0.55, dist * 0.85)),
                    angleRadians: Double(angle),
                    label: "ML Forearm Anchor"
                )
            }
        case .bicep:
            if let shoulder = validPoint(.rightShoulder) ?? validPoint(.leftShoulder),
               let elbow = validPoint(.rightElbow) ?? validPoint(.leftElbow) {
                let mid = CGPoint(x: (shoulder.x + elbow.x) / 2, y: (shoulder.y + elbow.y) / 2)
                let dist = hypot(elbow.x - shoulder.x, elbow.y - shoulder.y)
                let angle = atan2(elbow.y - shoulder.y, elbow.x - shoulder.x) - (.pi / 2)
                return BodyPoseAnchor(
                    centerNormalized: mid,
                    widthNormalized: max(0.25, min(0.6, dist * 0.95)),
                    angleRadians: Double(angle),
                    label: "ML Bicep Anchor"
                )
            }
        case .collarbone:
            if let lShoulder = validPoint(.leftShoulder), let rShoulder = validPoint(.rightShoulder) {
                let mid = CGPoint(x: (lShoulder.x + rShoulder.x) / 2, y: (lShoulder.y + rShoulder.y) / 2)
                let span = hypot(rShoulder.x - lShoulder.x, rShoulder.y - lShoulder.y)
                return BodyPoseAnchor(
                    centerNormalized: mid,
                    widthNormalized: max(0.3, min(0.75, span * 0.9)),
                    angleRadians: 0,
                    label: "ML Collarbone Anchor"
                )
            }
        default:
            break
        }

        // Default Upper Torso / Chest / Spine anchor
        if let lShoulder = validPoint(.leftShoulder),
           let rShoulder = validPoint(.rightShoulder) {
            let shoulderMid = CGPoint(x: (lShoulder.x + rShoulder.x) / 2, y: (lShoulder.y + rShoulder.y) / 2)
            let span = hypot(rShoulder.x - lShoulder.x, rShoulder.y - lShoulder.y)
            if let lHip = validPoint(.leftHip), let rHip = validPoint(.rightHip) {
                let hipMid = CGPoint(x: (lHip.x + rHip.x) / 2, y: (lHip.y + rHip.y) / 2)
                let center = CGPoint(
                    x: shoulderMid.x * 0.58 + hipMid.x * 0.42,
                    y: shoulderMid.y * 0.58 + hipMid.y * 0.42
                )
                return BodyPoseAnchor(
                    centerNormalized: center,
                    widthNormalized: max(0.3, min(0.8, span * 1.25)),
                    angleRadians: 0,
                    label: "ML Torso Anchor"
                )
            } else {
                return BodyPoseAnchor(
                    centerNormalized: CGPoint(x: shoulderMid.x, y: min(0.85, shoulderMid.y + span * 0.45)),
                    widthNormalized: max(0.3, min(0.8, span * 1.2)),
                    angleRadians: 0,
                    label: "ML Chest Anchor"
                )
            }
        }

        return nil
    }
}

private final class PhotoCaptureProcessor: NSObject, AVCapturePhotoCaptureDelegate, @unchecked Sendable {
    private let uniqueID: Int64
    private let completion: @Sendable (Int64, UIImage?) -> Void

    init(uniqueID: Int64, completion: @escaping @Sendable (Int64, UIImage?) -> Void) {
        self.uniqueID = uniqueID
        self.completion = completion
    }

    func photoOutput(_ output: AVCapturePhotoOutput, didFinishProcessingPhoto photo: AVCapturePhoto, error: Error?) {
        guard error == nil, let data = photo.fileDataRepresentation(), let image = UIImage(data: data) else {
            completion(uniqueID, nil)
            return
        }
        completion(uniqueID, image)
    }
}
