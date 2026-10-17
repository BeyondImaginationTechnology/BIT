import Foundation
import AVFoundation
import UIKit
import Combine

@MainActor
final class CameraService: NSObject, ObservableObject {
    @Published var isSessionRunning = false
    @Published var isAuthorized = false
    @Published var cameraPosition: AVCaptureDevice.Position = .back
    @Published var isTorchOn = false
    @Published var capturedImage: UIImage?
    @Published var errorMessage: String?
    @Published var isSimulator = false

    private let captureSession = AVCaptureSession()
    private var photoOutput = AVCapturePhotoOutput()
    private var videoDeviceInput: AVCaptureDeviceInput?
    private let sessionQueue = DispatchQueue(label: "technology.co.beyondimagination.beyondtattoo.cameraQueue")

    override init() {
        super.init()
        #if targetEnvironment(simulator)
        isSimulator = true
        isAuthorized = true
        #else
        checkPermissions()
        #endif
    }

    var session: AVCaptureSession {
        captureSession
    }

    func checkPermissions() {
        switch AVCaptureDevice.authorizationStatus(for: .video) {
        case .authorized:
            isAuthorized = true
            sessionQueue.async { [weak self] in
                self?.configureSession()
            }
        case .notDetermined:
            AVCaptureDevice.requestAccess(for: .video) { [weak self] granted in
                DispatchQueue.main.async {
                    self?.isAuthorized = granted
                    if granted {
                        self?.sessionQueue.async {
                            self?.configureSession()
                        }
                    } else {
                        self?.errorMessage = "Camera permission is required for AR tattoo preview."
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

    private func configureSession() {
        guard !isSimulator else { return }
        captureSession.beginConfiguration()
        captureSession.sessionPreset = .photo

        // Remove existing input
        if let currentInput = videoDeviceInput {
            captureSession.removeInput(currentInput)
        }

        // Add video device input
        do {
            let cameraType: AVCaptureDevice.DeviceType = .builtInWideAngleCamera
            let device = AVCaptureDevice.default(cameraType, for: .video, position: cameraPosition)
            guard let videoDevice = device else {
                captureSession.commitConfiguration()
                return
            }
            let input = try AVCaptureDeviceInput(device: videoDevice)
            if captureSession.canAddInput(input) {
                captureSession.addInput(input)
                self.videoDeviceInput = input
            }

            if !captureSession.outputs.contains(photoOutput) {
                if captureSession.canAddOutput(photoOutput) {
                    captureSession.addOutput(photoOutput)
                    photoOutput.isHighResolutionCaptureEnabled = true
                }
            }

            captureSession.commitConfiguration()
            captureSession.startRunning()

            DispatchQueue.main.async {
                self.isSessionRunning = self.captureSession.isRunning
            }
        } catch {
            captureSession.commitConfiguration()
            DispatchQueue.main.async {
                self.errorMessage = "Failed to access camera: \(error.localizedDescription)"
            }
        }
    }

    func startSession() {
        #if targetEnvironment(simulator)
        isSessionRunning = true
        return
        #endif

        guard isAuthorized else {
            checkPermissions()
            return
        }

        sessionQueue.async { [weak self] in
            guard let self = self else { return }
            if !self.captureSession.isRunning {
                self.captureSession.startRunning()
                DispatchQueue.main.async {
                    self.isSessionRunning = self.captureSession.isRunning
                }
            }
        }
    }

    func stopSession() {
        #if targetEnvironment(simulator)
        isSessionRunning = false
        return
        #endif

        sessionQueue.async { [weak self] in
            guard let self = self else { return }
            if self.captureSession.isRunning {
                self.captureSession.stopRunning()
                DispatchQueue.main.async {
                    self.isSessionRunning = false
                }
            }
        }
    }

    func flipCamera() {
        guard !isSimulator else {
            cameraPosition = (cameraPosition == .back) ? .front : .back
            return
        }

        cameraPosition = (cameraPosition == .back) ? .front : .back
        isTorchOn = false
        sessionQueue.async { [weak self] in
            self?.configureSession()
        }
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

    func capturePhoto(completion: @escaping (UIImage?) -> Void) {
        #if targetEnvironment(simulator)
        // In simulator, generate a realistic studio skin preview
        let simImage = Self.generateSimulatorFrame()
        completion(simImage)
        return
        #else
        guard captureSession.isRunning else {
            completion(nil)
            return
        }

        let settings = AVCapturePhotoSettings()
        if isTorchOn, let device = videoDeviceInput?.device, device.hasFlash {
            settings.flashMode = .on
        } else {
            settings.flashMode = .off
        }

        let photoCaptureDelegate = PhotoCaptureProcessor { [weak self] image in
            DispatchQueue.main.async {
                self?.capturedImage = image
                completion(image)
            }
        }

        photoOutput.capturePhoto(with: settings, delegate: photoCaptureDelegate)
        #endif
    }

    #if targetEnvironment(simulator)
    private static func generateSimulatorFrame() -> UIImage {
        let size = CGSize(width: 1080, height: 1920)
        let renderer = UIGraphicsImageRenderer(size: size)
        return renderer.image { ctx in
            // Subtle ambient skin background gradient for simulator testing
            let colors = [
                UIColor(red: 0.16, green: 0.14, blue: 0.18, alpha: 1.0).cgColor,
                UIColor(red: 0.08, green: 0.07, blue: 0.10, alpha: 1.0).cgColor
            ]
            let gradient = CGGradient(colorsSpace: CGColorSpaceCreateDeviceRGB(), colors: colors as CFArray, locations: [0.0, 1.0])!
            ctx.cgContext.drawLinearGradient(gradient, start: .zero, end: CGPoint(x: 0, y: size.height), options: [])

            // Arm/canvas silhouette outline for stencil placement testing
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
    #endif
}

private final class PhotoCaptureProcessor: NSObject, AVCapturePhotoCaptureDelegate {
    private let completion: (UIImage?) -> Void

    init(completion: @escaping (UIImage?) -> Void) {
        self.completion = completion
    }

    func photoOutput(_ output: AVCapturePhotoOutput, didFinishProcessingPhoto photo: AVCapturePhoto, error: Error?) {
        guard error == nil, let data = photo.fileDataRepresentation(), let image = UIImage(data: data) else {
            completion(nil)
            return
        }
        completion(image)
    }
}
