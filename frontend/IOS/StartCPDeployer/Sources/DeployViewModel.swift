import Foundation
import SwiftUI
import Combine
import UIKit


enum DeploymentState {
    case idle
    case queuing
    case running
    case success(String)
    case failed(String)
}

struct DeploymentStatusResponse: Codable {
    let result: String?
    let message: String?
    let branch: String?
    let commit: String?
    let requestedAt: String?
    let startedAt: String?
    let finishedAt: String?
    let stdout: String?
    let stderr: String?

    enum CodingKeys: String, CodingKey {
        case result, message, branch, commit
        case requestedAt = "requested_at"
        case startedAt = "started_at"
        case finishedAt = "finished_at"
        case stdout, stderr
    }
}

struct DeployApiResponse: Codable {
    let ok: Bool
    let message: String?
    let workerOutput: String?
    let exitCode: Int?
    let status: DeploymentStatusResponse?

    enum CodingKeys: String, CodingKey {
        case ok, message, status
        case workerOutput = "worker_output"
        case exitCode = "exit_code"
    }
}

@MainActor
final class DeployViewModel: ObservableObject {
    @Published var serverUrl: String = UserDefaults.standard.string(forKey: "startcp_server_url") ?? "https://beyondimagination.co.technology/beyond-id/api/deploy-trigger.php"
    @Published var deployToken: String = UserDefaults.standard.string(forKey: "startcp_deploy_token") ?? "beyond-startcp-deploy-2026"
    @Published var state: DeploymentState = .idle
    @Published var lastMessage: String = "Ready for 1-click deployment"
    @Published var currentCommit: String = "---"
    @Published var logOutput: String = "Console output will appear here after deployment..."
    @Published var isPolling: Bool = false
    @Published var showingSettings: Bool = false

    var isLoading: Bool {
        switch state {
        case .queuing, .running:
            return true
        default:
            return isPolling
        }
    }

    private var timer: AnyCancellable?

    init() {
        saveSettings()
        fetchStatus()
    }

    func saveSettings() {
        UserDefaults.standard.set(serverUrl, forKey: "startcp_server_url")
        UserDefaults.standard.set(deployToken, forKey: "startcp_deploy_token")
    }

    func triggerDeploy(instant: Bool = false) {
        saveSettings()
        let impact = UIImpactFeedbackGenerator(style: .heavy)
        impact.impactOccurred()

        state = .queuing
        isPolling = true
        lastMessage = instant ? "Executing instant deployment on StartCP server..." : "Queuing deployment on StartCP server..."

        guard let baseUrl = URL(string: serverUrl) else {
            state = .failed("Invalid Server URL")
            isPolling = false
            return
        }

        var components = URLComponents(url: baseUrl, resolvingAgainstBaseURL: false)
        if instant {
            components?.queryItems = [URLQueryItem(name: "action", value: "execute")]
        }
        guard let url = components?.url else { return }

        var request = URLRequest(url: url)
        request.httpMethod = "POST"
        request.setValue(deployToken, forHTTPHeaderField: "X-Deploy-Token")
        request.timeoutInterval = instant ? 120.0 : 20.0

        URLSession.shared.dataTask(with: request) { [weak self] data, response, error in
            Task { @MainActor [weak self] in
                guard let self = self else { return }
                if let error = error {
                    self.state = .failed(error.localizedDescription)
                    self.lastMessage = "Network error: \(error.localizedDescription)"
                    self.stopPolling()
                    return
                }

                guard let data = data else {
                    self.state = .failed("No response received from server")
                    self.stopPolling()
                    return
                }

                do {
                    let apiResp = try JSONDecoder().decode(DeployApiResponse.self, from: data)
                    if apiResp.ok {
                        self.state = .running
                        self.lastMessage = apiResp.message ?? "Deployment running..."
                        if let workerOutput = apiResp.workerOutput, !workerOutput.isEmpty {
                            self.logOutput = workerOutput
                        }
                        self.updateStatusUI(apiResp.status)
                        if case .running = self.state {
                            self.startPolling()
                        } else if case .queuing = self.state {
                            self.startPolling()
                        }
                    } else {
                        let msg = apiResp.message ?? "Deployment failed."
                        self.state = .failed(msg)
                        self.lastMessage = msg
                        self.stopPolling()
                    }
                } catch {
                    self.state = .failed("Invalid server response format")
                    self.lastMessage = "Failed to parse API JSON"
                    self.stopPolling()
                }
            }
        }.resume()
    }

    func clearQueue() {
        guard let baseUrl = URL(string: serverUrl) else { return }
        var components = URLComponents(url: baseUrl, resolvingAgainstBaseURL: false)
        components?.queryItems = [URLQueryItem(name: "action", value: "clean")]
        guard let url = components?.url else { return }

        var request = URLRequest(url: url)
        request.httpMethod = "POST"
        request.setValue(deployToken, forHTTPHeaderField: "X-Deploy-Token")

        URLSession.shared.dataTask(with: request) { [weak self] data, _, _ in
            Task { @MainActor [weak self] in
                guard let self = self, let data = data else { return }
                if let apiResp = try? JSONDecoder().decode(DeployApiResponse.self, from: data) {
                    self.lastMessage = apiResp.message ?? "Deployment queue cleared"
                    self.updateStatusUI(apiResp.status)
                }
            }
        }.resume()
    }

    func fetchStatus() {
        guard let baseUrl = URL(string: serverUrl) else { return }
        var components = URLComponents(url: baseUrl, resolvingAgainstBaseURL: false)
        components?.queryItems = [URLQueryItem(name: "action", value: "status")]

        guard let url = components?.url else { return }

        var request = URLRequest(url: url)
        request.httpMethod = "GET"
        request.setValue(deployToken, forHTTPHeaderField: "X-Deploy-Token")
        request.timeoutInterval = 10.0

        URLSession.shared.dataTask(with: request) { [weak self] data, response, error in
            Task { @MainActor [weak self] in
                guard let self = self, let data = data else { return }
                if let apiResp = try? JSONDecoder().decode(DeployApiResponse.self, from: data),
                   let status = apiResp.status {
                    self.updateStatusUI(status)
                }
            }
        }.resume()
    }

    private func updateStatusUI(_ status: DeploymentStatusResponse?) {
        guard let status = status else { return }
        if let commit = status.commit, !commit.isEmpty {
            self.currentCommit = String(commit.prefix(12))
        }

        let stdout = status.stdout ?? ""
        let stderr = status.stderr ?? ""
        let combined = stdout.isEmpty ? stderr : stdout
        if !combined.isEmpty {
            self.logOutput = combined
        }

        let result = status.result ?? ""
        if result == "success" {
            self.state = .success("Deployment completed successfully!")
            self.lastMessage = "Live on production (Commit: \(self.currentCommit))"
            self.stopPolling()
            UINotificationFeedbackGenerator().notificationOccurred(.success)
        } else if result == "failed" {
            self.state = .failed(status.message ?? "Deployment failed")
            self.lastMessage = status.message ?? "Deployment failed"
            self.stopPolling()
            UINotificationFeedbackGenerator().notificationOccurred(.error)
        } else if result == "running" {
            self.state = .running
            self.lastMessage = status.message ?? "Deploy worker running..."
        }
    }

    private func startPolling() {
        stopPolling()
        isPolling = true
        timer = Timer.publish(every: 3.0, on: .main, in: .common)
            .autoconnect()
            .sink { [weak self] _ in
                self?.fetchStatus()
            }
    }

    private func stopPolling() {
        isPolling = false
        timer?.cancel()
        timer = nil
    }
}
