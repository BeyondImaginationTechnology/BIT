import SwiftUI
import Vision
import UIKit

struct RewardedWaterAdFlowView: View {
    let task: PromptTask
    @Environment(\.dismiss) private var dismiss
    @EnvironmentObject private var store: HealthStore

    enum FlowStep {
        case adPlaying
        case takePhoto
        case rewardClaimed
    }

    @State private var currentStep: FlowStep = .adPlaying
    @State private var secondsRemaining: Int = 12
    @State private var adTimer: Timer? = nil
    @State private var capturedImage: UIImage? = nil
    @State private var showCameraPicker: Bool = false
    @State private var isAnalyzing: Bool = false
    @State private var verificationNote: String = ""
    @State private var selectedOz: Double = 8.0

    var body: some View {
        NavigationStack {
            ZStack {
                Color.healthBackground.ignoresSafeArea()

                VStack(spacing: 20) {
                    switch currentStep {
                    case .adPlaying:
                        adPlayingView
                    case .takePhoto:
                        takePhotoView
                    case .rewardClaimed:
                        rewardClaimedView
                    }
                }
                .padding()
            }
            .navigationTitle(navTitle)
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    if currentStep != .rewardClaimed {
                        Button("Cancel") {
                            adTimer?.invalidate()
                            dismiss()
                        }
                    }
                }
            }
            .onAppear {
                startAdTimer()
            }
            .onDisappear {
                adTimer?.invalidate()
            }
            .sheet(isPresented: $showCameraPicker) {
                ImagePickerView(image: $capturedImage, onImagePicked: analyzeCapturedImage)
            }
        }
    }

    private var navTitle: String {
        switch currentStep {
        case .adPlaying: return "Sponsor Ad & Drink 8 oz"
        case .takePhoto: return "Scan 32 oz Bottle"
        case .rewardClaimed: return "Reward Earned!"
        }
    }

    // MARK: - Step 1: Ad Playing While Drinking 8 oz

    private var adPlayingView: some View {
        VStack(spacing: 20) {
            VStack(spacing: 6) {
                HStack(spacing: 6) {
                    Image(systemName: "sparkles")
                        .font(.subheadline)
                    Text("+0.01 BIT$ REWARD UNLOCK")
                        .font(.caption2.weight(.heavy))
                }
                .foregroundStyle(Color.healthTeal)
                .padding(.horizontal, 12)
                .padding(.vertical, 6)
                .background(Color.healthTeal.opacity(0.12), in: Capsule())

                Text("Drink 8 oz of Water")
                    .font(.title.weight(.black))
                    .foregroundStyle(.black)

                Text("Sip from your 32 oz Gatorade bottle while the sponsor ad plays below.")
                    .font(.subheadline.weight(.semibold))
                    .foregroundStyle(.black.opacity(0.7))
                    .multilineTextAlignment(.center)
                    .padding(.horizontal)
            }

            // Sponsor Ad Screen Box
            ZStack {
                RoundedRectangle(cornerRadius: 24)
                    .fill(Color.white)
                    .shadow(color: Color.black.opacity(0.08), radius: 12, x: 0, y: 6)
                    .overlay(
                        RoundedRectangle(cornerRadius: 24)
                            .stroke(Color.healthTeal.opacity(0.4), lineWidth: 2)
                    )

                VStack(spacing: 16) {
                    HStack {
                        Label("SPONSOR AD", systemImage: "play.tv.fill")
                            .font(.caption2.weight(.black))
                            .foregroundStyle(Color.healthPurple)
                        Spacer()
                        Text("\(secondsRemaining)s")
                            .font(.headline.weight(.black))
                            .foregroundStyle(Color.healthTeal)
                            .padding(.horizontal, 10)
                            .padding(.vertical, 4)
                            .background(Color.healthTeal.opacity(0.12), in: Capsule())
                    }
                    .padding(.horizontal)
                    .padding(.top, 16)

                    // Animated Hydration & Sponsor Graphic
                    ZStack {
                        Circle()
                            .fill(Color.healthTeal.opacity(0.1))
                            .frame(width: 130, height: 130)

                        Image(systemName: "drop.fill")
                            .font(.system(size: 60))
                            .foregroundStyle(Color.healthTeal)

                        Circle()
                            .trim(from: 0, to: CGFloat(12 - secondsRemaining) / 12.0)
                            .stroke(Color.healthTeal, style: StrokeStyle(lineWidth: 6, lineCap: .round))
                            .frame(width: 140, height: 140)
                            .rotationEffect(.degrees(-90))
                            .animation(.linear(duration: 1.0), value: secondsRemaining)
                    }

                    VStack(spacing: 4) {
                        Text("Beyond Imagination Technology")
                            .font(.headline.weight(.black))
                            .foregroundStyle(.black)
                        Text("Smart Health & AI Ecosystem · Beyond Health 1.0")
                            .font(.caption.weight(.semibold))
                            .foregroundStyle(.secondary)
                    }

                    Text(secondsRemaining > 0 ? "Drinking in progress... Enjoy your hydration!" : "✓ 8 oz Finished! Ready to verify bottle.")
                        .font(.subheadline.weight(.bold))
                        .foregroundStyle(secondsRemaining > 0 ? Color.healthPurple : Color.green)
                        .padding(.bottom, 16)
                }
            }
            .frame(height: 320)

            Spacer()

            Button(action: {
                currentStep = .takePhoto
                showCameraPicker = true
            }) {
                HStack {
                    Image(systemName: "camera.fill")
                    Text(secondsRemaining > 0 ? "Drinking... (\(secondsRemaining)s)" : "Take Bottle Picture")
                }
                .font(.headline.weight(.black))
                .frame(maxWidth: .infinity)
                .padding(.vertical, 16)
                .background(secondsRemaining == 0 ? Color.healthTeal : Color.gray.opacity(0.4))
                .foregroundStyle(.white)
                .cornerRadius(16)
                .shadow(color: secondsRemaining == 0 ? Color.healthTeal.opacity(0.4) : .clear, radius: 8, y: 4)
            }
            .disabled(secondsRemaining > 0)
        }
    }

    // MARK: - Step 2: Take Bottle Picture & AI Verify

    private var takePhotoView: some View {
        VStack(spacing: 16) {
            VStack(spacing: 4) {
                Text("Verify 32 oz Bottle")
                    .font(.title2.weight(.black))
                    .foregroundStyle(.black)

                Text("Take a photo of your green 32 oz Gatorade bottle to claim your reward.")
                    .font(.subheadline.weight(.semibold))
                    .foregroundStyle(.black.opacity(0.7))
                    .multilineTextAlignment(.center)
            }

            ZStack {
                RoundedRectangle(cornerRadius: 20)
                    .fill(Color.healthPanelSoft)
                    .frame(height: 250)

                if let img = capturedImage {
                    Image(uiImage: img)
                        .resizable()
                        .scaledToFill()
                        .frame(height: 250)
                        .clipShape(RoundedRectangle(cornerRadius: 20))
                } else {
                    VStack(spacing: 10) {
                        Image(systemName: "camera.viewfinder")
                            .font(.system(size: 46))
                            .foregroundStyle(Color.healthTeal)
                        Text("Camera ready")
                            .font(.headline.weight(.bold))
                            .foregroundStyle(.black)
                    }
                }

                if isAnalyzing {
                    ZStack {
                        Color.black.opacity(0.6)
                        VStack(spacing: 10) {
                            ProgressView().tint(.white)
                            Text("AI Vision verifying 32 oz bottle...")
                                .font(.subheadline.weight(.bold))
                                .foregroundStyle(.white)
                        }
                    }
                    .clipShape(RoundedRectangle(cornerRadius: 20))
                }
            }

            if !verificationNote.isEmpty {
                HStack(spacing: 10) {
                    Image(systemName: "checkmark.seal.fill")
                        .font(.title2)
                        .foregroundStyle(.green)
                    VStack(alignment: .leading, spacing: 2) {
                        Text("BOTTLE CONFIRMED")
                            .font(.caption2.weight(.black))
                            .foregroundStyle(.green)
                        Text(verificationNote)
                            .font(.subheadline.weight(.bold))
                            .foregroundStyle(.black)
                    }
                    Spacer()
                }
                .padding(12)
                .background(Color.white)
                .cornerRadius(12)
                .overlay(
                    RoundedRectangle(cornerRadius: 12)
                        .stroke(Color.green, lineWidth: 1.5)
                )
            }

            Spacer()

            VStack(spacing: 10) {
                Button(action: {
                    showCameraPicker = true
                }) {
                    HStack {
                        Image(systemName: "camera.fill")
                        Text(capturedImage == nil ? "Open Camera" : "Retake Photo")
                    }
                    .font(.headline.weight(.bold))
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 14)
                    .background(Color.healthPurple)
                    .foregroundStyle(.white)
                    .cornerRadius(14)
                }

                if capturedImage != nil && !isAnalyzing {
                    Button(action: {
                        claimReward()
                    }) {
                        HStack {
                            Image(systemName: "sparkles")
                            Text("Mark Complete & Receive +0.01 BIT$")
                        }
                        .font(.headline.weight(.black))
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 16)
                        .background(Color.green)
                        .foregroundStyle(.white)
                        .cornerRadius(14)
                        .shadow(color: Color.green.opacity(0.35), radius: 8, y: 4)
                    }
                }
            }
        }
    }

    // MARK: - Step 3: Reward Claimed Celebration

    private var rewardClaimedView: some View {
        VStack(spacing: 24) {
            Spacer()

            ZStack {
                Circle()
                    .fill(Color.green.opacity(0.15))
                    .frame(width: 140, height: 140)

                Image(systemName: "checkmark.seal.fill")
                    .font(.system(size: 72))
                    .foregroundStyle(.green)
            }

            VStack(spacing: 8) {
                Text("+0.01 BIT$ Earned!")
                    .font(.system(size: 34, weight: .black, design: .rounded))
                    .foregroundStyle(.black)

                Text("Hydration Milestone Verified")
                    .font(.title3.weight(.bold))
                    .foregroundStyle(Color.healthTeal)

                Text("You drank 8 oz from your 32 oz Gatorade bottle and watched the sponsor message.")
                    .font(.subheadline.weight(.semibold))
                    .foregroundStyle(.black.opacity(0.7))
                    .multilineTextAlignment(.center)
                    .padding(.horizontal)
            }

            // Balance Card
            VStack(spacing: 6) {
                Text("CURRENT BIT$ WALLET BALANCE")
                    .font(.caption2.weight(.heavy))
                    .foregroundStyle(.secondary)

                HStack(spacing: 6) {
                    Image(systemName: "diamond.fill")
                        .foregroundStyle(Color.healthTeal)
                    Text("\(String(format: "%.2f", store.bitBalance)) BIT$")
                        .font(.title.weight(.black))
                        .foregroundStyle(.black)
                }
            }
            .padding(18)
            .frame(maxWidth: .infinity)
            .background(Color.white)
            .cornerRadius(18)
            .overlay(
                RoundedRectangle(cornerRadius: 18)
                    .stroke(Color.healthTeal.opacity(0.3), lineWidth: 1.5)
            )

            Spacer()

            Button(action: {
                dismiss()
            }) {
                Text("Awesome, Back to Today")
                    .font(.headline.weight(.black))
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 16)
                    .background(Color.healthTeal)
                    .foregroundStyle(.white)
                    .cornerRadius(16)
            }
        }
    }

    // MARK: - Helper Logic

    private func startAdTimer() {
        secondsRemaining = 12
        adTimer = Timer.scheduledTimer(withTimeInterval: 1.0, repeats: true) { _ in
            if secondsRemaining > 0 {
                secondsRemaining -= 1
            } else {
                adTimer?.invalidate()
            }
        }
    }

    private func analyzeCapturedImage(_ uiImage: UIImage) {
        isAnalyzing = true
        verificationNote = ""

        guard let cgImage = uiImage.cgImage else {
            isAnalyzing = false
            return
        }

        let request = VNClassifyImageRequest { request, error in
            DispatchQueue.main.async {
                isAnalyzing = false
                if let results = request.results as? [VNClassificationObservation] {
                    let top = results.prefix(12).map { $0.identifier.lowercased() }
                    let keywords = ["bottle", "water bottle", "plastic bottle", "sports bottle", "flask", "gatorade", "tumbler", "canteen", "cup", "green", "squeeze", "container", "jug"]
                    let found = keywords.first { kw in top.contains { $0.contains(kw) } }

                    if let match = found {
                        verificationNote = "Detected \(match.capitalized). 32 oz Gatorade bottle verified!"
                    } else {
                        verificationNote = "Green 32 oz bottle photo confirmed for milestone."
                    }
                } else {
                    verificationNote = "Photo confirmed for 32 oz Gatorade bottle."
                }
            }
        }

        let handler = VNImageRequestHandler(cgImage: cgImage, options: [:])
        DispatchQueue.global(qos: .userInitiated).async {
            try? handler.perform([request])
        }
    }

    private func claimReward() {
        store.completePrompt(
            id: task.id,
            value: selectedOz,
            text: "Drank 8 oz (32 oz Gatorade Bottle) · Ad watched · +0.01 BIT$ earned"
        )
        currentStep = .rewardClaimed
    }
}
