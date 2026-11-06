import SwiftUI
import Photos

struct CapturedSnapshotReviewView: View {
    let compositeImage: UIImage
    let stencil: ARStencilItem?
    var onSaveToHealing: ((UIImage) -> Void)? = nil
    let onDismiss: () -> Void

    @State private var isSavedToPhotos = false
    @State private var showSaveAlert = false
    @State private var alertMessage = ""

    var body: some View {
        ZStack {
            Color.black.ignoresSafeArea()

            // Captured Photo Preview
            Image(uiImage: compositeImage)
                .resizable()
                .scaledToFit()
                .frame(maxWidth: .infinity, maxHeight: .infinity)
                .ignoresSafeArea()

            // Top Action Rail
            VStack {
                HStack {
                    // Close button
                    Button(action: onDismiss) {
                        Image(systemName: "xmark")
                            .font(.system(size: 18, weight: .bold))
                            .foregroundStyle(.white)
                            .frame(width: 44, height: 44)
                            .background(Color.black.opacity(0.6), in: Circle())
                            .overlay(Circle().stroke(Color.white.opacity(0.2), lineWidth: 1))
                    }

                    Spacer()

                    // Stencil watermark badge
                    if let stencil {
                        VStack(alignment: .trailing, spacing: 2) {
                            Text(stencil.title.uppercased())
                                .font(.system(size: 11, weight: .black))
                                .foregroundStyle(Color.tattooGold)
                            Text("Beyond Tattoo AR")
                                .font(.system(size: 9, weight: .bold))
                                .foregroundStyle(.white.opacity(0.8))
                        }
                        .padding(.horizontal, 12)
                        .padding(.vertical, 6)
                        .background(Color.black.opacity(0.6), in: Capsule())
                    }

                    Spacer()

                    // Save & Share Buttons
                    HStack(spacing: 12) {
                        // Save to Photos
                        Button(action: saveToPhotoLibrary) {
                            Image(systemName: isSavedToPhotos ? "checkmark" : "arrow.down")
                                .font(.system(size: 17, weight: .bold))
                                .foregroundStyle(isSavedToPhotos ? .green : .white)
                                .frame(width: 44, height: 44)
                                .background(Color.black.opacity(0.6), in: Circle())
                                .overlay(Circle().stroke(Color.white.opacity(0.2), lineWidth: 1))
                        }

                        // Share Sheet
                        ShareLink(item: Image(uiImage: compositeImage), preview: SharePreview("Beyond Tattoo Placement Preview", image: Image(uiImage: compositeImage))) {
                            Image(systemName: "square.and.arrow.up")
                                .font(.system(size: 17, weight: .bold))
                                .foregroundStyle(.white)
                                .frame(width: 44, height: 44)
                                .background(Color.black.opacity(0.6), in: Circle())
                                .overlay(Circle().stroke(Color.white.opacity(0.2), lineWidth: 1))
                        }
                    }
                }
                .padding(.horizontal, 18)
                .padding(.top, 14)

                Spacer()

                // Bottom Action Card
                VStack(spacing: 12) {
                    HStack(spacing: 12) {
                        if let stencil, let url = stencil.previewURL {
                            Link(destination: url) {
                                Label("Download", systemImage: "arrow.down.doc.fill")
                                    .font(.system(size: 13, weight: .bold))
                                    .frame(maxWidth: .infinity)
                            }
                            .buttonStyle(.borderedProminent)
                            .tint(Color.tattooViolet)
                        }

                        if let onSaveToHealing {
                            Button(action: {
                                onSaveToHealing(compositeImage)
                                alertMessage = "Photo logged to your Tattoo Healing Journal."
                                showSaveAlert = true
                            }) {
                                Label("Log Healing", systemImage: "cross.case.fill")
                                    .font(.system(size: 13, weight: .bold))
                                    .frame(maxWidth: .infinity)
                            }
                            .buttonStyle(.bordered)
                            .tint(Color.tattooViolet)
                        }

                        Button(action: saveToPhotoLibrary) {
                            Label(isSavedToPhotos ? "Saved" : "Save Image", systemImage: isSavedToPhotos ? "checkmark" : "photo.fill")
                                .font(.system(size: 13, weight: .bold))
                                .frame(maxWidth: .infinity)
                        }
                        .buttonStyle(.bordered)
                        .tint(Color.tattooGold)
                    }

                    Text("Take this placement reference to your tattoo artist to verify scale, anatomy & transfer.")
                        .font(.system(size: 11))
                        .foregroundStyle(.white.opacity(0.75))
                        .multilineTextAlignment(.center)
                }
                .padding(18)
                .background(Color.black.opacity(0.75), in: RoundedRectangle(cornerRadius: 18))
                .overlay(
                    RoundedRectangle(cornerRadius: 18)
                        .stroke(Color.white.opacity(0.15), lineWidth: 1)
                )
                .padding(.horizontal, 18)
                .padding(.bottom, 24)
            }
        }
        .alert(isPresented: $showSaveAlert) {
            Alert(
                title: Text("Photo Saved"),
                message: Text(alertMessage),
                dismissButton: .default(Text("OK"))
            )
        }
    }

    private func saveToPhotoLibrary() {
        PHPhotoLibrary.requestAuthorization(for: .addOnly) { status in
            DispatchQueue.main.async {
                switch status {
                case .authorized, .limited:
                    UIImageWriteToSavedPhotosAlbum(compositeImage, nil, nil, nil)
                    isSavedToPhotos = true
                    alertMessage = "Your AR tattoo placement snapshot was saved to your Photos album."
                    showSaveAlert = true
                case .denied, .restricted:
                    alertMessage = "Photo library access was not granted. Please enable access in Settings."
                    showSaveAlert = true
                case .notDetermined:
                    break
                @unknown default:
                    break
                }
            }
        }
    }
}
