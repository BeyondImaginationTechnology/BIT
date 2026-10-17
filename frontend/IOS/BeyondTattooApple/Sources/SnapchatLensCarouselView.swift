import SwiftUI
import PhotosUI

struct SnapchatLensCarouselView: View {
    @ObservedObject var placementState: ARTattooPlacementState
    let availableStencils: [ARStencilItem]
    @State private var selectedPhotoItem: PhotosPickerItem? = nil

    var body: some View {
        VStack(spacing: 8) {
            // Selected Stencil Name & Info Badge
            if let active = placementState.selectedStencil {
                HStack(spacing: 6) {
                    Circle()
                        .fill(Color.tattooGold)
                        .frame(width: 6, height: 6)
                    Text(active.title.uppercased())
                        .font(.system(size: 11, weight: .black))
                        .tracking(1.2)
                        .foregroundStyle(Color.tattooInk)
                    Text("· \(active.collectionName)")
                        .font(.system(size: 10, weight: .bold))
                        .foregroundStyle(Color.tattooGold)
                }
                .padding(.horizontal, 14)
                .padding(.vertical, 5)
                .background(Color.black.opacity(0.65), in: Capsule())
                .overlay(Capsule().stroke(Color.white.opacity(0.18), lineWidth: 1))
                .shadow(color: .black.opacity(0.5), radius: 6)
                .transition(.opacity.combined(with: .scale(scale: 0.95)))
            }

            // Lens Carousel Discs
            ScrollViewReader { proxy in
                ScrollView(.horizontal, showsIndicators: false) {
                    HStack(spacing: 14) {
                        // Custom Photo / Stencil Import Circle
                        PhotosPicker(selection: $selectedPhotoItem, matching: .images) {
                            VStack(spacing: 4) {
                                ZStack {
                                    Circle()
                                        .fill(Color.black.opacity(0.6))
                                        .frame(width: 58, height: 58)
                                        .overlay(
                                            Circle()
                                                .strokeBorder(
                                                    LinearGradient(
                                                        colors: [Color.tattooViolet, Color.tattooGold],
                                                        startPoint: .topLeading,
                                                        endPoint: .bottomTrailing
                                                    ),
                                                    lineWidth: 2
                                                )
                                        )

                                    Image(systemName: "plus")
                                        .font(.system(size: 24, weight: .bold))
                                        .foregroundStyle(Color.tattooGold)
                                }
                                Text("Custom")
                                    .font(.system(size: 9.5, weight: .bold))
                                    .foregroundStyle(.white)
                                    .shadow(color: .black, radius: 2)
                            }
                        }
                        .onChange(of: selectedPhotoItem) { newItem in
                            guard let newItem else { return }
                            Task {
                                if let data = try? await newItem.loadTransferable(type: Data.self),
                                   let image = UIImage(data: data) {
                                    await MainActor.run {
                                        placementState.addCustomImported(image: image, name: "Imported Stencil")
                                    }
                                }
                            }
                        }

                        // Stencils list
                        ForEach(availableStencils) { stencil in
                            LensDiscItem(
                                stencil: stencil,
                                isSelected: placementState.selectedStencil?.id == stencil.id
                            ) {
                                withAnimation(.spring(response: 0.3, dampingFraction: 0.75)) {
                                    placementState.selectStencil(stencil)
                                }
                            }
                            .id(stencil.id)
                        }
                    }
                    .padding(.horizontal, 20)
                    .padding(.vertical, 4)
                }
                .onChange(of: placementState.selectedStencil?.id) { targetID in
                    if let targetID {
                        withAnimation {
                            proxy.scrollTo(targetID, anchor: .center)
                        }
                    }
                }
            }
        }
    }
}

private struct LensDiscItem: View {
    let stencil: ARStencilItem
    let isSelected: Bool
    let onSelect: () -> Void

    var body: some View {
        Button(action: {
            let impact = UIImpactFeedbackGenerator(style: .medium)
            impact.impactOccurred()
            onSelect()
        }) {
            VStack(spacing: 4) {
                ZStack {
                    Circle()
                        .fill(Color.black.opacity(0.75))
                        .frame(width: isSelected ? 64 : 54, height: isSelected ? 64 : 54)
                        .overlay(
                            Circle()
                                .strokeBorder(
                                    isSelected ? Color.tattooGold : Color.white.opacity(0.35),
                                    lineWidth: isSelected ? 3 : 1.5
                                )
                        )
                        .shadow(
                            color: isSelected ? Color.tattooViolet.opacity(0.6) : Color.black.opacity(0.3),
                            radius: isSelected ? 8 : 4
                        )

                    // Stencil thumbnail preview
                    Group {
                        if let local = stencil.localImage {
                            Image(uiImage: local)
                                .resizable()
                                .scaledToFit()
                                .padding(8)
                        } else if let url = stencil.previewURL {
                            AsyncImage(url: url) { phase in
                                switch phase {
                                case .success(let img):
                                    img.resizable().scaledToFit().padding(8)
                                default:
                                    Image(systemName: "sparkles")
                                        .font(.system(size: 20))
                                        .foregroundStyle(Color.tattooGold)
                                }
                            }
                        }
                    }
                    .frame(width: isSelected ? 48 : 40, height: isSelected ? 48 : 40)
                    .clipShape(Circle())
                }

                Text(stencil.title)
                    .font(.system(size: 9, weight: isSelected ? .black : .semibold))
                    .foregroundStyle(isSelected ? Color.tattooGold : Color.white.opacity(0.85))
                    .frame(width: 68)
                    .lineLimit(1)
                    .shadow(color: .black, radius: 2)
            }
        }
        .buttonStyle(.plain)
    }
}
