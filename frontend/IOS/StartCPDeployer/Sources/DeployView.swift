import SwiftUI
import UIKit


struct DeployView: View {
    @StateObject private var viewModel = DeployViewModel()

    var body: some View {
        NavigationView {
            ZStack {
                // Dark Space Theme
                LinearGradient(
                    gradient: Gradient(colors: [
                        Color(red: 0.03, green: 0.04, blue: 0.09),
                        Color(red: 0.08, green: 0.09, blue: 0.18)
                    ]),
                    startPoint: .topLeading,
                    endPoint: .bottomTrailing
                )
                .ignoresSafeArea()

                VStack(spacing: 24) {
                    // Header Brand
                    HStack(spacing: 12) {
                        ZStack {
                            Circle()
                                .fill(LinearGradient(gradient: Gradient(colors: [Color.purple, Color.pink]), startPoint: .topLeading, endPoint: .bottomTrailing))
                                .frame(width: 48, height: 48)

                            Image(systemName: "bolt.horizontal.circle.fill")
                                .font(.system(size: 24, weight: .bold))
                                .foregroundColor(.white)
                        }

                        VStack(alignment: .leading, spacing: 2) {
                            Text("StartCP Deployer")
                                .font(.system(size: 22, weight: .black, design: .rounded))
                                .foregroundColor(.white)

                            Text("BIT OS Production One-Click")
                                .font(.system(size: 13, weight: .semibold))
                                .foregroundColor(Color.gray)
                        }

                        Spacer()

                        Button {
                            viewModel.showingSettings = true
                        } label: {
                            Image(systemName: "gearshape.fill")
                                .font(.system(size: 20))
                                .foregroundColor(.white)
                                .padding(10)
                                .background(Color.white.opacity(0.1))
                                .clipShape(Circle())
                        }
                    }
                    .padding(.horizontal)

                    // Main 1-Click Deploy Button
                    VStack(spacing: 16) {
                        Button {
                            viewModel.triggerDeploy(instant: true)
                        } label: {
                            ZStack {
                                // Pulsing ambient halo and continuous spinning ring when running or queuing
                                if viewModel.isLoading {
                                    DeployPulsingHalo()
                                    DeploySpinningRing()
                                }

                                Circle()
                                    .fill(
                                        LinearGradient(
                                            gradient: Gradient(colors: viewModel.isLoading ? [
                                                Color(red: 0.08, green: 0.32, blue: 0.72),
                                                Color(red: 0.18, green: 0.75, blue: 0.88)
                                            ] : [
                                                Color(red: 0.42, green: 0.22, blue: 0.98),
                                                Color(red: 0.88, green: 0.27, blue: 0.65)
                                            ]),
                                            startPoint: .topLeading,
                                            endPoint: .bottomTrailing
                                        )
                                    )
                                    .frame(width: 220, height: 220)
                                    .shadow(color: (viewModel.isLoading ? Color.cyan : Color.purple).opacity(0.6), radius: 25, x: 0, y: 10)

                                VStack(spacing: 12) {
                                    if viewModel.isLoading {
                                        ProgressView()
                                            .progressViewStyle(CircularProgressViewStyle())
                                            .tint(.white)
                                            .scaleEffect(2.2)
                                            .frame(height: 54)
                                    } else {
                                        Image(systemName: "arrow.up.circle.fill")
                                            .font(.system(size: 64, weight: .bold))
                                            .foregroundColor(.white)
                                            .frame(height: 54)
                                    }

                                    Text(viewModel.isLoading ? "DEPLOYING..." : "DEPLOY NOW")
                                        .font(.system(size: 20, weight: .black, design: .rounded))
                                        .foregroundColor(.white)
                                        .tracking(1.2)
                                }
                            }
                        }
                        .disabled(viewModel.isLoading)

                        // Status Message with inline spinner and full text wrap
                        HStack(spacing: 8) {
                            if viewModel.isLoading {
                                ProgressView()
                                    .progressViewStyle(CircularProgressViewStyle())
                                    .tint(.cyan)
                                    .scaleEffect(0.85)
                            }

                            Text(viewModel.lastMessage)
                                .font(.system(size: 14, weight: .bold, design: .rounded))
                                .foregroundColor(viewModel.isLoading ? Color.cyan : Color.purple.opacity(0.9))
                                .multilineTextAlignment(.center)
                                .fixedSize(horizontal: false, vertical: true)
                        }
                        .padding(.horizontal)
                    }
                    .padding(.vertical, 10)

                    // Commit & Branch Summary Card
                    HStack {
                        VStack(alignment: .leading, spacing: 4) {
                            Text("LIVE COMMIT")
                                .font(.system(size: 10, weight: .black))
                                .foregroundColor(.gray)

                            Text(viewModel.currentCommit)
                                .font(.system(size: 15, weight: .bold, design: .monospaced))
                                .foregroundColor(.white)
                        }

                        Spacer()

                        VStack(alignment: .trailing, spacing: 4) {
                            Text("BRANCH")
                                .font(.system(size: 10, weight: .black))
                                .foregroundColor(.gray)

                            Text("main")
                                .font(.system(size: 15, weight: .bold, design: .monospaced))
                                .foregroundColor(.green)
                        }
                    }
                    .padding()
                    .background(Color.white.opacity(0.05))
                    .cornerRadius(16)
                    .padding(.horizontal)

                    // Live Deployment Console Log Terminal
                    VStack(alignment: .leading, spacing: 8) {
                        HStack {
                            Text("DEPLOYMENT TERMINAL LOG")
                                .font(.system(size: 11, weight: .bold))
                                .foregroundColor(.gray)

                            Spacer()

                            Button {
                                UIPasteboard.general.string = viewModel.logOutput
                            } label: {
                                Image(systemName: "doc.on.doc")
                                    .font(.system(size: 12))
                                    .foregroundColor(.purple)
                            }
                        }

                        ScrollView {
                            Text(viewModel.logOutput)
                                .font(.system(size: 12, weight: .regular, design: .monospaced))
                                .foregroundColor(Color(red: 0.6, green: 0.95, blue: 0.7))
                                .frame(maxWidth: .infinity, alignment: .leading)
                                .padding(12)
                        }
                        .background(Color.black.opacity(0.6))
                        .cornerRadius(12)
                        .overlay(
                            RoundedRectangle(cornerRadius: 12)
                                .stroke(Color.white.opacity(0.1), lineWidth: 1)
                        )
                    }
                    .padding(.horizontal)

                    Spacer()
                }
                .padding(.top)
            }
            .navigationBarHidden(true)
            .sheet(isPresented: $viewModel.showingSettings) {
                SettingsView(viewModel: viewModel)
            }
        }
    }
}

struct SettingsView: View {
    @ObservedObject var viewModel: DeployViewModel
    @Environment(\.presentationMode) var presentationMode

    var body: some View {
        NavigationView {
            Form {
                Section(header: Text("StartCP Server Config")) {
                    TextField("Server Deploy API URL", text: $viewModel.serverUrl)
                        .autocapitalization(.none)
                        .disableAutocorrection(true)

                    SecureField("Deployment Token", text: $viewModel.deployToken)
                }
            }
            .navigationTitle("Deployer Settings")
            .navigationBarItems(trailing: Button("Done") {
                viewModel.saveSettings()
                presentationMode.wrappedValue.dismiss()
            })
        }
    }
}

struct DeploySpinningRing: View {
    @State private var isRotating = false

    var body: some View {
        Circle()
            .trim(from: 0.08, to: 0.85)
            .stroke(
                AngularGradient(
                    gradient: Gradient(colors: [
                        Color(red: 0.27, green: 0.91, blue: 1.0),
                        Color(red: 0.66, green: 0.51, blue: 1.0),
                        Color(red: 0.27, green: 0.91, blue: 1.0)
                    ]),
                    center: .center
                ),
                style: StrokeStyle(lineWidth: 6, lineCap: .round)
            )
            .frame(width: 246, height: 246)
            .rotationEffect(.degrees(isRotating ? 360 : 0))
            .animation(Animation.linear(duration: 1.1).repeatForever(autoreverses: false), value: isRotating)
            .onAppear {
                isRotating = true
            }
    }
}

struct DeployPulsingHalo: View {
    @State private var isPulsing = false

    var body: some View {
        Circle()
            .stroke(Color.cyan.opacity(0.4), lineWidth: 4)
            .frame(width: 262, height: 262)
            .scaleEffect(isPulsing ? 1.08 : 0.94)
            .opacity(isPulsing ? 0.85 : 0.2)
            .animation(Animation.easeInOut(duration: 1.0).repeatForever(autoreverses: true), value: isPulsing)
            .onAppear {
                isPulsing = true
            }
    }
}

