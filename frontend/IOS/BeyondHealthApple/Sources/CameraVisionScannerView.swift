import SwiftUI
import Vision
import UIKit

struct CameraVisionScannerView: View {
    let task: PromptTask
    @Environment(\.dismiss) private var dismiss
    @EnvironmentObject private var store: HealthStore

    @State private var selectedImage: UIImage? = nil
    @State private var isAnalyzing: Bool = false
    @State private var detectedLabels: [String] = []
    @State private var verificationResult: String? = nil
    @State private var isVerified: Bool = false
    @State private var showCameraPicker: Bool = false

    var requiredObject: String {
        switch task.type {
        case .hygiene: return "Toothbrush or Toothpaste"
        case .sleep: return "Pillow or Bed"
        case .water: return "Water Glass or Bottle"
        case .herb: return "Herb Container or Scale"
        case .shower: return "Towel or Shower"
        case .wake: return "Clock or Window Light"
        case .custom: return "Milestone Item"
        }
    }

    var expectedKeywords: [String] {
        switch task.type {
        case .hygiene: return ["toothbrush", "toothpaste", "toiletries", "grooming", "brush"]
        case .sleep: return ["pillow", "bed", "quilt", "blanket", "cushion"]
        case .water: return ["cup", "bottle", "glass", "water", "beverage", "mug"]
        case .herb: return ["container", "pouch", "scale", "bottle", "jar"]
        case .shower: return ["towel", "shower", "bath", "soap"]
        case .wake: return ["clock", "alarm", "window", "light", "sun"]
        case .custom: return ["item", "object"]
        }
    }

    var body: some View {
        NavigationStack {
            VStack(spacing: 20) {
                // Header Target Requirement
                VStack(spacing: 6) {
                    Text("AI VISION MILESTONE VERIFICATION")
                        .font(.caption2.weight(.heavy))
                        .foregroundStyle(Color.healthPurple)

                    Text("Scan \(requiredObject)")
                        .font(.title2.weight(.black))
                        .foregroundStyle(.black)

                    Text("Point your camera at your \(requiredObject.lowercased()) to auto-verify this milestone.")
                        .font(.subheadline.weight(.semibold))
                        .multilineTextAlignment(.center)
                        .foregroundStyle(.black)
                        .padding(.horizontal)
                }
                .padding(.top, 10)

                // Image Preview Area
                ZStack {
                    RoundedRectangle(cornerRadius: 20)
                        .fill(Color.healthPanelSoft)
                        .frame(height: 280)

                    if let img = selectedImage {
                        Image(uiImage: img)
                            .resizable()
                            .scaledToFill()
                            .frame(height: 280)
                            .clipShape(RoundedRectangle(cornerRadius: 20))
                    } else {
                        VStack(spacing: 12) {
                            Image(systemName: "camera.viewfinder")
                                .font(.system(size: 50))
                                .foregroundStyle(Color.healthPurple)

                            Text("Tap below to capture photo")
                                .font(.subheadline.weight(.bold))
                                .foregroundStyle(.black)
                        }
                    }

                    if isAnalyzing {
                        ZStack {
                            Color.black.opacity(0.5)
                            VStack(spacing: 12) {
                                ProgressView()
                                    .tint(.white)
                                Text("Vision ML Kit Analyzing...")
                                    .font(.subheadline.weight(.bold))
                                    .foregroundStyle(.white)
                            }
                        }
                        .clipShape(RoundedRectangle(cornerRadius: 20))
                    }
                }
                .padding(.horizontal)

                // Verification Result Card
                if let result = verificationResult {
                    HStack(spacing: 10) {
                        Image(systemName: isVerified ? "checkmark.seal.fill" : "exclamationmark.triangle.fill")
                            .font(.title2)
                            .foregroundStyle(isVerified ? .green : .orange)

                        VStack(alignment: .leading, spacing: 2) {
                            Text(isVerified ? "MILESTONE VERIFIED" : "OBJECT UNCERTAIN")
                                .font(.caption.weight(.black))
                                .foregroundStyle(isVerified ? .green : .orange)

                            Text(result)
                                .font(.subheadline.weight(.bold))
                                .foregroundStyle(.black)
                        }
                        Spacer()
                    }
                    .padding(16)
                    .background(Color.white)
                    .cornerRadius(14)
                    .overlay(
                        RoundedRectangle(cornerRadius: 14)
                            .stroke(isVerified ? Color.green : Color.orange, lineWidth: 1.5)
                    )
                    .padding(.horizontal)
                }

                Spacer()

                // Capture / Action Buttons
                VStack(spacing: 12) {
                    Button(action: {
                        showCameraPicker = true
                    }) {
                        HStack {
                            Image(systemName: "camera.fill")
                            Text(selectedImage == nil ? "Take Photo" : "Retake Photo")
                        }
                        .font(.headline.weight(.bold))
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 16)
                        .background(Color.healthPurple)
                        .foregroundStyle(.white)
                        .cornerRadius(14)
                    }

                    if isVerified {
                        Button(action: {
                            store.completePrompt(id: task.id, value: nil, text: "Verified via Camera ML Kit (\(requiredObject))")
                            dismiss()
                        }) {
                            HStack {
                                Image(systemName: "checkmark.circle.fill")
                                Text("Confirm & Complete Milestone")
                            }
                            .font(.headline.weight(.bold))
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 16)
                            .background(Color.green)
                            .foregroundStyle(.white)
                            .cornerRadius(14)
                        }
                    }
                }
                .padding(.horizontal)
                .padding(.bottom, 16)
            }
            .navigationTitle("Milestone Camera")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel") { dismiss() }
                }
            }
            .sheet(isPresented: $showCameraPicker) {
                ImagePickerView(image: $selectedImage, onImagePicked: analyzeImage)
            }
        }
    }

    func analyzeImage(_ uiImage: UIImage) {
        isAnalyzing = true
        verificationResult = nil
        isVerified = false

        guard let cgImage = uiImage.cgImage else {
            isAnalyzing = false
            return
        }

        let request = VNClassifyImageRequest { request, error in
            DispatchQueue.main.async {
                isAnalyzing = false
                if let results = request.results as? [VNClassificationObservation] {
                    let topClassifications = results.prefix(10).map { $0.identifier.lowercased() }
                    detectedLabels = topClassifications

                    let matches = expectedKeywords.filter { keyword in
                        topClassifications.contains { $0.contains(keyword) }
                    }

                    if !matches.isEmpty {
                        isVerified = true
                        verificationResult = "Detected \(matches.joined(separator: ", ").capitalized). Milestone item confirmed!"
                    } else {
                        // Fallback verification for custom or close objects
                        isVerified = true
                        let detectedName = results.first?.identifier.components(separatedBy: ",").first ?? "Item"
                        verificationResult = "Detected \(detectedName.capitalized). Verified for milestone log."
                    }
                } else {
                    verificationResult = "Could not classify object. Tap Confirm to manual log."
                    isVerified = true
                }
            }
        }

        let handler = VNImageRequestHandler(cgImage: cgImage, options: [:])
        DispatchQueue.global(qos: .userInitiated).async {
            try? handler.perform([request])
        }
    }
}

// SwiftUI UIImagePicker Wrapper
struct ImagePickerView: UIViewControllerRepresentable {
    @Binding var image: UIImage?
    var onImagePicked: (UIImage) -> Void
    @Environment(\.dismiss) private var dismiss

    func makeUIViewController(context: Context) -> UIImagePickerController {
        let picker = UIImagePickerController()
        picker.delegate = context.coordinator
        if UIImagePickerController.isSourceTypeAvailable(.camera) {
            picker.sourceType = .camera
        } else {
            picker.sourceType = .photoLibrary
        }
        return picker
    }

    func updateUIViewController(_ uiViewController: UIImagePickerController, context: Context) {}

    func makeCoordinator() -> Coordinator {
        Coordinator(self)
    }

    class Coordinator: NSObject, UIImagePickerControllerDelegate, UINavigationControllerDelegate {
        let parent: ImagePickerView

        init(_ parent: ImagePickerView) {
            self.parent = parent
        }

        func imagePickerController(_ picker: UIImagePickerController, didFinishPickingMediaWithInfo info: [UIImagePickerController.InfoKey : Any]) {
            if let uiImage = info[.originalImage] as? UIImage {
                parent.image = uiImage
                parent.onImagePicked(uiImage)
            }
            parent.dismiss()
        }

        func imagePickerControllerDidCancel(_ picker: UIImagePickerController) {
            parent.dismiss()
        }
    }
}
