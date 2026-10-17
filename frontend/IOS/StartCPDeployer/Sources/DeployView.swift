import SwiftUI
import UIKit


struct DeployView: View {
    @StateObject private var viewModel = DeployViewModel()
    @State private var isAnimatingLogo = false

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
                            viewModel.triggerDeploy()
                        } label: {
                            ZStack {
                                Circle()
                                    .fill(
                                        LinearGradient(
                                            gradient: Gradient(colors: [
                                                Color(red: 0.42, green: 0.22, blue: 0.98),
                                                Color(red: 0.88, green: 0.27, blue: 0.65)
                                            ]),
                                            startPoint: .topLeading,
                                            endPoint: .bottomTrailing
                                        )
                                    )
                                    .frame(width: 220, height: 220)
                                    .shadow(color: Color.purple.opacity(0.6), radius: 25, x: 0, y: 10)

                                VStack(spacing: 10) {
                                    Image(systemName: "arrow.up.circle.fill")
                                        .font(.system(size: 64, weight: .bold))
                                        .foregroundColor(.white)

                                    Text("DEPLOY NOW")
                                        .font(.system(size: 20, weight: .black, design: .rounded))
                                        .foregroundColor(.white)
                                        .letterSpacing(1.2)
                                }
                            }
                        }
                        .disabled(viewModel.isPolling)
                        .opacity(viewModel.isPolling ? 0.7 : 1.0)

                        // Status Message
                        Text(viewModel.lastMessage)
                            .font(.system(size: 14, weight: .bold, design: .rounded))
                            .foregroundColor(Color.purple.opacity(0.9))
                            .multilineTextAlignment(.center)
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
