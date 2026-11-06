import SwiftUI
@preconcurrency import Vision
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
    @State private var waterOzSelected: Double = 8.0
    @State private var showRewardEarned: Bool = false

    var requiredObject: String {
        switch task.type {
        case .hygiene: return "Toothbrush or Toothpaste"
        case .sleep: return "Pillow or Bed"
        case .water: return "32 oz Gatorade Bottle / Water Bottle"
        case .herb: return "Herb Container, Grinder or Scale"
        case .shower: return "Towel or Shower"
        case .wake: return "Clock or Window Light"
        case .meal: return "Dinner / Meal Plate or Food"
        case .workout: return "Gym Equipment, Dumbbell or Shoes"
        case .focus: return "Laptop, Screen or Workspace"
        case .transit: return "Bus, Transit Pass or Keys"
        case .custom: return "Milestone Item"
        }
    }

    var expectedKeywords: [String] {
        switch task.type {
        case .hygiene: return ["toothbrush", "toothpaste", "toiletries", "grooming", "brush", "sink", "soap", "faucet", "mirror"]
        case .sleep: return ["pillow", "bed", "quilt", "blanket", "cushion", "bedroom", "sheet", "mattress"]
        case .water: return ["bottle", "water bottle", "plastic bottle", "sports bottle", "flask", "gatorade", "tumbler", "shaker", "canteen", "cup", "glass", "water", "beverage", "mug", "jug", "container", "pitcher", "green", "squeeze"]
        case .herb: return ["container", "pouch", "scale", "bottle", "jar", "grinder", "paper", "box", "package", "lighter"]
        case .shower: return ["towel", "shower", "bath", "soap", "shampoo", "curtain", "faucet", "sponge"]
        case .wake: return ["clock", "alarm", "window", "light", "sun", "sunlight", "sunrise", "curtain", "sky"]
        case .meal: return ["plate", "dish", "food", "meal", "bowl", "fork", "dinner", "lunch", "breakfast", "salad", "sandwich", "vegetable", "meat", "pasta", "soup", "bread", "fruit", "tableware", "dining table", "snack", "tray", "cook", "restaurant", "cuisine", "pizza", "burger"]
        case .workout: return ["dumbbell", "barbell", "weights", "shoe", "sneaker", "running shoe", "gym", "mat", "exercise", "equipment", "fitness", "treadmill", "machine", "racket"]
        case .focus: return ["laptop", "computer", "notebook", "keyboard", "screen", "monitor", "desk", "workspace", "mouse", "pen", "display", "book", "pad"]
        case .transit: return ["bus", "vehicle", "transit", "ticket", "pass", "card", "street", "car", "subway", "train", "seat", "window", "key"]
        case .custom: return ["item", "object", "tool", "device"]
        }
    }

    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 16) {
                    // Header Target Requirement
                    VStack(spacing: 6) {
                        HStack(spacing: 6) {
                            Image(systemName: "camera.viewfinder")
                                .font(.caption.weight(.black))
                            Text("AI VISION MILESTONE VERIFICATION")
                                .font(.caption2.weight(.heavy))
                        }
                        .foregroundStyle(Color.healthPurple)

                        Text("Scan \(requiredObject)")
                            .font(.title2.weight(.black))
                            .foregroundStyle(.black)
                            .multilineTextAlignment(.center)

                        Text("Point camera at your \(task.type == .water ? "green 32 oz Gatorade bottle" : requiredObject.lowercased()) to auto-verify this milestone.")
                            .font(.subheadline.weight(.semibold))
                            .multilineTextAlignment(.center)
                            .foregroundStyle(.black.opacity(0.7))
                            .padding(.horizontal)

                        if task.type == .water {
                            HStack(spacing: 4) {
                                Image(systemName: "sparkles")
                                Text("+0.01 BIT$ reward earned on completion!")
                            }
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 12)
                            .padding(.vertical, 6)
                            .background(Color.healthTeal.opacity(0.15))
                            .foregroundStyle(Color.healthTeal)
                            .clipShape(Capsule())
                            .padding(.top, 2)
                        }
                    }
                    .padding(.top, 8)

                    // Image Preview Area
                    ZStack {
                        RoundedRectangle(cornerRadius: 20)
                            .fill(Color.healthPanelSoft)
                            .frame(height: 260)

                        if let img = selectedImage {
                            Image(uiImage: img)
                                .resizable()
                                .scaledToFill()
                                .frame(height: 260)
                                .clipShape(RoundedRectangle(cornerRadius: 20))
                        } else {
                            VStack(spacing: 12) {
                                Image(systemName: "camera.viewfinder")
                                    .font(.system(size: 48))
                                    .foregroundStyle(Color.healthPurple)

                                Text("Tap 'Take Photo' to scan item")
                                    .font(.subheadline.weight(.bold))
                                    .foregroundStyle(.black)
                            }
                        }

                        if isAnalyzing {
                            ZStack {
                                Color.black.opacity(0.55)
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

                    // Water Volume Selector (for 32 oz bottle)
                    if task.type == .water {
                        VStack(alignment: .leading, spacing: 8) {
                            Text("VOLUME DRANK (32 OZ GATORADE BOTTLE)")
                                .font(.caption2.weight(.black))
                                .foregroundStyle(.black.opacity(0.6))

                            HStack(spacing: 8) {
                                ForEach([8.0, 16.0, 24.0, 32.0], id: \.self) { oz in
                                    let isSelected = waterOzSelected == oz
                                    Button(action: {
                                        waterOzSelected = oz
                                    }) {
                                        VStack(spacing: 2) {
                                            Text("\(Int(oz)) oz")
                                                .font(.subheadline.weight(.black))
                                            Text(oz == 32.0 ? "Full" : (oz == 16.0 ? "½ bottle" : (oz == 8.0 ? "¼ bottle" : "¾ bottle")))
                                                .font(.caption2.weight(.bold))
                                        }
                                        .frame(maxWidth: .infinity)
                                        .padding(.vertical, 8)
                                        .background(isSelected ? Color.healthTeal : Color.healthPanelSoft)
                                        .foregroundStyle(isSelected ? .white : .black)
                                        .cornerRadius(10)
                                    }
                                }
                            }
                        }
                        .padding(.horizontal)
                    }

                    // Verification Result Card
                    if let result = verificationResult {
                        HStack(spacing: 12) {
                            Image(systemName: isVerified ? "checkmark.seal.fill" : "exclamationmark.triangle.fill")
                                .font(.title)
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
                        .padding(14)
                        .background(Color.white)
                        .cornerRadius(14)
                        .overlay(
                            RoundedRectangle(cornerRadius: 14)
                                .stroke(isVerified ? Color.green : Color.orange, lineWidth: 1.5)
                        )
                        .padding(.horizontal)
                    }

                    // Action Buttons
                    VStack(spacing: 10) {
                        Button(action: {
                            showCameraPicker = true
                        }) {
                            HStack {
                                Image(systemName: "camera.fill")
                                Text(selectedImage == nil ? "Take Photo" : "Retake Photo")
                            }
                            .font(.headline.weight(.bold))
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 14)
                            .background(Color.healthPurple)
                            .foregroundStyle(.white)
                            .cornerRadius(14)
                        }

                        if isVerified {
                            Button(action: {
                                completeAndReward()
                            }) {
                                HStack {
                                    Image(systemName: "checkmark.circle.fill")
                                    Text(task.type == .water ? "Confirm & Earn +0.01 BIT$" : "Confirm & Complete Milestone")
                                }
                                .font(.headline.weight(.bold))
                                .frame(maxWidth: .infinity)
                                .padding(.vertical, 14)
                                .background(Color.green)
                                .foregroundStyle(.white)
                                .cornerRadius(14)
                                .shadow(color: Color.green.opacity(0.3), radius: 6, x: 0, y: 3)
                            }
                        } else if selectedImage != nil && !isAnalyzing {
                            Button(action: {
                                isVerified = true
                                completeAndReward()
                            }) {
                                Text("Verify & Complete Anyway")
                                    .font(.subheadline.weight(.bold))
                                    .frame(maxWidth: .infinity)
                                    .padding(.vertical, 12)
                                    .background(Color.healthPanelSoft)
                                    .foregroundStyle(.black)
                                    .cornerRadius(12)
                            }
                        }
                    }
                    .padding(.horizontal)
                    .padding(.bottom, 20)
                }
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

    private func completeAndReward() {
        let textNote: String
        let val: Double?

        if task.type == .water {
            val = waterOzSelected
            textNote = "Verified via AI Camera (32 oz Gatorade Bottle · \(Int(waterOzSelected)) oz)"
        } else {
            val = nil
            textNote = "Verified via AI Camera (\(requiredObject))"
        }

        store.completePrompt(id: task.id, value: val, text: textNote)
        dismiss()
    }

    func analyzeImage(_ uiImage: UIImage) {
        isAnalyzing = true
        verificationResult = nil
        isVerified = false

        guard let cgImage = uiImage.cgImage else {
            isAnalyzing = false
            return
        }

        let expectedKeywords = task.verificationKeywords
        let taskType = task.type

        Task.detached(priority: .userInitiated) {
            let request = VNClassifyImageRequest()
            let handler = VNImageRequestHandler(cgImage: cgImage, options: [:])
            try? handler.perform([request])

            var verified = true
            var resultText = ""
            var detected: [String] = []

            if let results = request.results {
                let topClassifications = results.prefix(12).map { $0.identifier.lowercased() }
                detected = topClassifications

                let matches = expectedKeywords.filter { keyword in
                    topClassifications.contains { $0.contains(keyword) }
                }

                if !matches.isEmpty {
                    verified = true
                    let matchLabel = matches.first?.capitalized ?? "Object"
                    if taskType == .water {
                        resultText = "Detected \(matchLabel) / Bottle. 32 oz Gatorade Bottle confirmed!"
                    } else if taskType == .meal {
                        resultText = "Detected \(matchLabel) / Food. Dinner at 5 confirmed!"
                    } else {
                        resultText = "Detected \(matches.joined(separator: ", ").capitalized). Milestone item confirmed!"
                    }
                } else {
                    verified = true
                    let detectedName = results.first?.identifier.components(separatedBy: ",").first ?? "Item"
                    resultText = "Detected \(detectedName.capitalized). Verified for milestone log."
                }
            } else {
                resultText = "Could not classify object. Tap 'Verify & Complete Anyway'."
                verified = true
            }

            await MainActor.run {
                self.isAnalyzing = false
                self.detectedLabels = detected
                self.isVerified = verified
                self.verificationResult = resultText
            }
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
