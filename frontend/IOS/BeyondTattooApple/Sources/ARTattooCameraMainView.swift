import SwiftUI
import AVFoundation

struct ARTattooCameraMainView: View {
    @EnvironmentObject private var store: TattooStore
    @EnvironmentObject private var healingStore: HealingTrackerStore
    @StateObject private var cameraService = CameraService()
    @StateObject private var placementState = ARTattooPlacementState()

    @State private var showProfileSheet = false
    @State private var showTodaySheet = false
    @State private var showLibrarySheet = false
    @State private var showStudiosSheet = false
    @State private var showHealingSheet = false
    @State private var showCreateSheet = false
    @State private var showNeedleBotSheet = false
    @State private var showOpacityControl = false

    @State private var isCapturing = false
    @State private var capturedComposite: UIImage? = nil

    var body: some View {
        GeometryReader { geometry in
            ZStack {
                // 1. Edge-to-Edge Live Camera Viewfinder or Simulator Fallback
                if cameraService.isAuthorized && !cameraService.isSimulator {
                    CameraPreviewView(cameraService: cameraService)
                        .ignoresSafeArea()
                } else {
                    SimulatorCameraCanvasView(cameraPosition: cameraService.cameraPosition)
                        .ignoresSafeArea()
                }

                // 2. Interactive Tattoo Stencil Overlay with gestures, anatomical guides & Vision pose anchor
                TattooPlacementCanvasView(
                    state: placementState,
                    poseAnchor: cameraService.detectedPoseAnchor
                )

                // 3. UI Overlays (Snapchat Style)
                VStack(spacing: 0) {
                    // Top Navigation Bar
                    SnapchatTopBarView(
                        bitBalance: store.combinedRewardBits(with: healingStore),
                        onOpenProfile: { showProfileSheet = true },
                        onOpenToday: { showTodaySheet = true }
                    )

                    HStack(alignment: .top) {
                        // Left: Opacity slider popup when active
                        if showOpacityControl {
                            VStack(spacing: 8) {
                                Text("INK DENSITY")
                                    .font(.system(size: 9, weight: .black))
                                    .tracking(1.4)
                                    .foregroundStyle(Color.tattooGold)

                                Slider(value: $placementState.opacity, in: 0.15...1.0)
                                    .tint(Color.tattooViolet)
                                    .frame(width: 140)

                                Text("\(Int(placementState.opacity * 100))%")
                                    .font(.system(size: 11, weight: .bold))
                                    .foregroundStyle(.white)
                            }
                            .padding(.horizontal, 14)
                            .padding(.vertical, 10)
                            .background(Color.black.opacity(0.7), in: RoundedRectangle(cornerRadius: 14))
                            .overlay(RoundedRectangle(cornerRadius: 14).stroke(Color.white.opacity(0.18), lineWidth: 1))
                            .padding(.leading, 16)
                            .padding(.top, 10)
                            .transition(.opacity.combined(with: .scale(scale: 0.9)))
                        }

                        Spacer()

                        // Right: Snapchat Vertical Action Rail
                        SnapchatActionRailView(
                            cameraService: cameraService,
                            placementState: placementState,
                            showNeedleBot: $showNeedleBotSheet,
                            showCreateStencil: $showCreateSheet,
                            showOpacityControl: $showOpacityControl
                        )
                        .padding(.top, 12)
                    }

                    Spacer()

                    // Stencil Lens Carousel (Custom Imports + Store Stencils)
                    SnapchatLensCarouselView(
                        placementState: placementState,
                        availableStencils: placementState.customImportedStencils + store.allARStencils
                    )
                    .padding(.bottom, 10)

                    // Shutter Bar
                    SnapchatShutterBarView(
                        onCapture: {
                            performCapture(in: geometry.size)
                        },
                        onOpenLibrary: { showLibrarySheet = true },
                        onOpenStudios: { showStudiosSheet = true },
                        onOpenHealing: { showHealingSheet = true },
                        isCapturing: isCapturing
                    )
                }
            }
            .onAppear {
                cameraService.startSession()
                if placementState.selectedStencil == nil, let first = store.allARStencils.first {
                    placementState.selectStencil(first)
                }
            }
            .onDisappear {
                cameraService.stopSession()
            }
            // Snapshot review sheet
            .fullScreenCover(item: Binding<IdentifiableImage?>(
                get: { capturedComposite.map { IdentifiableImage(image: $0) } },
                set: { capturedComposite = $0?.image }
            )) { identifiable in
                CapturedSnapshotReviewView(
                    compositeImage: identifiable.image,
                    stencil: placementState.selectedStencil,
                    onSaveToHealing: { img in
                        healingStore.quickLogSnapshot(
                            image: img,
                            stencilTitle: placementState.selectedStencil?.title
                        )
                    },
                    onDismiss: { capturedComposite = nil }
                )
            }
            // Secondary sheets
            .sheet(isPresented: $showProfileSheet) {
                NavigationStack { ProfileView() }
                    .environmentObject(store)
                    .environmentObject(healingStore)
            }
            .sheet(isPresented: $showTodaySheet) {
                NavigationStack { TodayStencilView() }
                    .environmentObject(store)
                    .environmentObject(healingStore)
            }
            .sheet(isPresented: $showLibrarySheet) {
                NavigationStack { LibraryView() }
                    .environmentObject(store)
                    .environmentObject(healingStore)
            }
            .sheet(isPresented: $showStudiosSheet) {
                NavigationStack { StudiosView() }
                    .environmentObject(store)
                    .environmentObject(healingStore)
            }
            .sheet(isPresented: $showHealingSheet) {
                NavigationStack { HealingView() }
                    .environmentObject(store)
                    .environmentObject(healingStore)
            }
            .sheet(isPresented: $showCreateSheet) {
                NavigationStack { CreateStencilView() }
                    .environmentObject(store)
                    .environmentObject(healingStore)
            }
            .sheet(isPresented: $showNeedleBotSheet) {
                NavigationStack { NeedleBotView() }
                    .environmentObject(store)
                    .environmentObject(healingStore)
            }
        }
    }

    private func performCapture(in viewSize: CGSize) {
        guard !isCapturing else { return }
        isCapturing = true
        let isFront = (cameraService.cameraPosition == .front)
        let currentPoseAnchor = cameraService.detectedPoseAnchor

        cameraService.capturePhoto { bgPhoto in
            guard let bgPhoto else {
                isCapturing = false
                return
            }

            Task { @MainActor in
                var stencilUI: UIImage? = placementState.processedStencilImage ?? placementState.rawStencilImage ?? placementState.selectedStencil?.localImage
                if stencilUI == nil, let url = placementState.selectedStencil?.previewURL {
                    if let (data, _) = try? await URLSession.shared.data(from: url),
                       let loaded = UIImage(data: data) {
                        stencilUI = loaded
                    }
                }

                if let stencilUI {
                    let composite = ImageCompositor.composite(
                        backgroundImage: bgPhoto,
                        stencilImage: stencilUI,
                        state: placementState,
                        viewSize: viewSize,
                        isFrontCamera: isFront,
                        poseAnchor: currentPoseAnchor
                    )
                    self.capturedComposite = composite
                } else {
                    self.capturedComposite = bgPhoto
                }
                self.isCapturing = false
            }
        }
    }
}

private struct IdentifiableImage: Identifiable {
    let id = UUID()
    let image: UIImage
}

private struct SimulatorCameraCanvasView: View {
    let cameraPosition: AVCaptureDevice.Position

    var body: some View {
        ZStack {
            LinearGradient(
                colors: [
                    Color(red: 0.14, green: 0.12, blue: 0.17),
                    Color(red: 0.05, green: 0.04, blue: 0.07)
                ],
                startPoint: .topLeading,
                endPoint: .bottomTrailing
            )

            VStack(spacing: 12) {
                Image(systemName: cameraPosition == .front ? "person.crop.artframe" : "camera.viewfinder")
                    .font(.system(size: 64, weight: .light))
                    .foregroundStyle(Color.tattooViolet.opacity(0.35))
                Text("CAMERA VIEWFINDER ACTIVE")
                    .font(.system(size: 11, weight: .black))
                    .tracking(2.0)
                    .foregroundStyle(Color.tattooGold.opacity(0.6))
                Text("Place and scale your stencil freely on the canvas")
                    .font(.caption)
                    .foregroundStyle(.white.opacity(0.4))
            }
        }
    }
}
