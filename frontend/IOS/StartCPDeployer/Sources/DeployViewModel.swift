import Foundation
import SwiftUI
import Combine
import UIKit


enum DeploymentState: Equatable {
    case idle
    case sending
    case queued
    case running
    case success(String)
    case failed(String)

    var isActive: Bool {
        switch self {
        case .sending, .queued, .running: return true
        default: return false
        }
    }

    var stepIndex: Int {
        switch self {
        case .idle: return 0
        case .sending: return 1
        case .queued: return 2
        case .running: return 3
        case .success: return 4
        case .failed: return -1
        }
    }

    var title: String {
        switch self {
        case .idle: return "Ready"
        case .sending: return "Contacting Server…"
        case .queued: return "Queued — Waiting for Cron"
        case .running: return "Deploying Live…"
        case .success: return "Deployed Live"
        case .failed: return "Deployment Failed"
        }
    }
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

/// Single tolerant shape for every deploy-trigger.php response (deploy, status, execute, clean, errors).
struct DeployApiResponse: Codable {
    let ok: Bool?
    let message: String?
    let error: String?
    let status: DeploymentStatusResponse?
    let queuePending: Bool?
    let workerActive: Bool?
    let serverTime: String?
    let workerOutput: String?

    enum CodingKeys: String, CodingKey {
        case ok, message, error, status
        case queuePending = "queue_pending"
        case workerActive = "worker_active"
        case serverTime = "server_time"
        case workerOutput = "worker_output"
    }

    var text: String { message ?? error ?? "" }
}

struct ActivityEvent: Identifiable, Equatable {
    enum Kind { case info, success, warning, error }
    let id = UUID()
    let date: Date
    let kind: Kind
    let text: String
}

@MainActor
final class DeployViewModel: ObservableObject {
    @Published var serverUrl: String = UserDefaults.standard.string(forKey: "startcp_server_url") ?? "https://beyondimagination.co.technology/beyond-id/api/deploy-trigger.php"
    @Published var deployToken: String = UserDefaults.standard.string(forKey: "startcp_deploy_token") ?? "beyond-startcp-deploy-2026"
    @Published var state: DeploymentState = .idle
    @Published var lastMessage: String = "Ready for 1-click deployment"
    @Published var currentCommit: String = "---"
    @Published var currentBranch: String = "main"
    @Published var logOutput: String = ""
    @Published var events: [ActivityEvent] = []
    @Published var phaseStartedAt: Date?
    @Published var lastPolledAt: Date?
    @Published var pollCount: Int = 0
    @Published var consecutivePollFailures: Int = 0
    @Published var queuePending: Bool?
    @Published var workerActive: Bool?
    @Published var isRunningNow: Bool = false
    @Published var showingSettings: Bool = false

    /// Seconds a job may sit in the queue before we flag the cron worker as stuck.
    let stuckThreshold: TimeInterval = 70

    private var pollTask: Task<Void, Never>?
    private var lastServerResult: String = ""
    private var hasLoadedInitialStatus: Bool = false
    private var warnedOrphanQueue: Bool = false
    private var serverClockOffset: TimeInterval = 0
    private let isoFormatter: ISO8601DateFormatter = {
        let f = ISO8601DateFormatter()
        f.formatOptions = [.withInternetDateTime]
        return f
    }()

    var isPolling: Bool { pollTask != nil }

    var isStuck: Bool { isStuck(at: Date()) }

    func isStuck(at now: Date) -> Bool {
        guard state == .queued else { return false }
        if queuePending == false && workerActive == false { return true }
        guard let since = phaseStartedAt else { return false }
        return now.timeIntervalSince(since) > stuckThreshold
    }

    func elapsedSeconds(at now: Date) -> Int {
        guard let since = phaseStartedAt else { return 0 }
        return max(0, Int(now.timeIntervalSince(since)))
    }

    init() {
        saveSettings()
        log(.info, "Connected to \(hostLabel). Checking server status…")
        Task { await refreshStatus(startPollingIfActive: true) }
    }

    func saveSettings() {
        UserDefaults.standard.set(serverUrl, forKey: "startcp_server_url")
        UserDefaults.standard.set(deployToken, forKey: "startcp_deploy_token")
    }

    // MARK: - Actions

    func triggerDeploy() {
        saveSettings()
        UIImpactFeedbackGenerator(style: .heavy).impactOccurred()
        logOutput = ""
        pollCount = 0
        warnedOrphanQueue = false
        hasLoadedInitialStatus = true
        setState(.sending, message: "Sending deploy request to StartCP…")
        log(.info, "POST deploy trigger → \(hostLabel)")

        Task {
            do {
                let resp = try await request(action: nil, method: "POST", timeout: 20)
                let text = resp.text
                if resp.ok == true {
                    log(.success, text.isEmpty ? "Deployment queued on server." : text)
                    apply(resp, isInitialLoad: false)
                    if !state.isActive {
                        setState(.queued, message: "Waiting for 1-min cron worker (or tap Run Now)…")
                    }
                    startPolling()
                } else if text.localizedCaseInsensitiveContains("already") {
                    log(.warning, "\(text) Attaching live monitor…")
                    await refreshStatus(startPollingIfActive: true)
                    if !state.isActive {
                        setState(.queued, message: text)
                        startPolling()
                    }
                } else {
                    fail(text.isEmpty ? "Server rejected the deploy request." : text)
                }
            } catch {
                fail("Network error: \(error.localizedDescription)")
            }
        }
    }

    /// Runs the worker synchronously on the server (bypasses cron). Use anytime queue is slow or stuck.
    func runNow() {
        guard !isRunningNow else { return }
        isRunningNow = true
        warnedOrphanQueue = false
        hasLoadedInitialStatus = true
        UIImpactFeedbackGenerator(style: .medium).impactOccurred()
        setState(.running, message: "Running deploy worker directly on server…")
        log(.info, "Direct execution started (action=execute, bypassing cron)…")
        startPolling()

        Task {
            defer { isRunningNow = false }
            do {
                let resp = try await request(action: "execute", method: "POST", timeout: 600)
                if let out = resp.workerOutput?.trimmingCharacters(in: .whitespacesAndNewlines), !out.isEmpty {
                    log(.info, "Worker: \(out)")
                }
                apply(resp, isInitialLoad: false)
                if state.isActive {
                    if resp.ok == true {
                        succeed()
                    } else {
                        fail(resp.text.isEmpty ? "Direct worker execution failed." : resp.text)
                    }
                }
            } catch {
                log(.warning, "Direct HTTP connection closed (\(error.localizedDescription)). Continuing status poll…")
            }
        }
    }

    /// Clears a stale queue/processing/lock on the server.
    func resetQueue() {
        UIImpactFeedbackGenerator(style: .light).impactOccurred()
        log(.warning, "Clearing server queue & lock (action=clean)…")
        stopPolling()
        Task {
            do {
                let resp = try await request(action: "clean", method: "POST", timeout: 20)
                queuePending = false
                workerActive = false
                warnedOrphanQueue = false
                log(resp.ok == true ? .success : .error, resp.text.isEmpty ? "Queue reset." : resp.text)
                setState(.idle, message: "Queue & lock cleared. Ready to deploy.")
            } catch {
                log(.error, "Reset failed: \(error.localizedDescription)")
            }
        }
    }

    func manualRefresh() {
        UISelectionFeedbackGenerator().selectionChanged()
        log(.info, "Refreshing deployment status…")
        Task { await refreshStatus(startPollingIfActive: true) }
    }

    func cancelWatching() {
        stopPolling()
        log(.warning, "Paused live polling. Server job (if any) continues in background.")
        setState(.idle, message: "Monitoring paused. Tap Refresh to check status.")
    }

    // MARK: - Polling

    private func startPolling() {
        guard pollTask == nil else { return }
        log(.info, "Live polling active (every 3s)…")
        pollTask = Task { [weak self] in
            while !Task.isCancelled {
                try? await Task.sleep(nanoseconds: 3_000_000_000)
                guard let self, !Task.isCancelled else { return }
                await self.refreshStatus(startPollingIfActive: false)
                if !self.state.isActive && !self.isRunningNow {
                    self.stopPolling()
                    return
                }
            }
        }
        objectWillChange.send()
    }

    private func stopPolling() {
        pollTask?.cancel()
        pollTask = nil
        objectWillChange.send()
    }

    private func refreshStatus(startPollingIfActive: Bool) async {
        let initial = !hasLoadedInitialStatus
        do {
            let resp = try await request(action: "status", method: "GET", timeout: 15)
            hasLoadedInitialStatus = true
            lastPolledAt = Date()
            pollCount += 1
            if consecutivePollFailures > 0 {
                log(.success, "Server connection restored.")
                consecutivePollFailures = 0
            }
            apply(resp, isInitialLoad: initial)
            if startPollingIfActive && state.isActive { startPolling() }
            objectWillChange.send()
        } catch {
            hasLoadedInitialStatus = true
            consecutivePollFailures += 1
            if consecutivePollFailures == 1 || consecutivePollFailures % 5 == 0 {
                log(.error, "Status check failed (\(consecutivePollFailures)x): \(error.localizedDescription)")
            }
        }
    }

    // MARK: - Response handling

    private func apply(_ resp: DeployApiResponse, isInitialLoad: Bool) {
        if let serverTime = resp.serverTime, let date = isoFormatter.date(from: serverTime) {
            serverClockOffset = Date().timeIntervalSince(date)
        }
        if let qp = resp.queuePending { queuePending = qp }
        if let wa = resp.workerActive { workerActive = wa }

        guard let status = resp.status else { return }

        if let commit = status.commit, !commit.isEmpty { currentCommit = String(commit.prefix(12)) }
        if let branch = status.branch, !branch.isEmpty { currentBranch = branch }

        let stdout = status.stdout ?? ""
        let stderr = status.stderr ?? ""
        let combined = [stdout, stderr.isEmpty ? "" : "--- stderr ---\n" + stderr]
            .filter { !$0.isEmpty }.joined(separator: "\n")
        if !combined.isEmpty && combined != logOutput {
            let previousLines = logOutput.components(separatedBy: "\n").count
            let newLines = combined.components(separatedBy: "\n").count
            logOutput = combined
            if !isInitialLoad && newLines > previousLines {
                log(.info, "Received terminal output (\(newLines) lines)")
            }
        }

        let result = status.result ?? ""
        let changed = result != lastServerResult
        lastServerResult = result
        let serverMessage = status.message ?? ""

        if isInitialLoad && result != "queued" && result != "running" {
            if !result.isEmpty && result != "never" {
                lastMessage = "Last deploy: \(result) • Commit \(currentCommit)"
                log(.info, "Server idle — last deploy \(result) on \(currentBranch) (\(currentCommit)).")
            } else {
                log(.info, "Server ready for deployment.")
            }
            return
        }

        switch result {
        case "queued":
            if changed { log(.info, "Queued on server: \(serverMessage.isEmpty ? "waiting for cron worker" : serverMessage)") }
            if state != .queued && !isRunningNow {
                setState(.queued, message: serverMessage.isEmpty ? "Waiting for cron worker…" : serverMessage, since: serverDate(status.requestedAt))
            }
            if resp.queuePending == false && resp.workerActive == false && !warnedOrphanQueue {
                warnedOrphanQueue = true
                log(.warning, "Queue file expired or missing while status says queued. Tap 'Run Worker Now' or 'Reset Queue'.")
            }
        case "running":
            if changed { log(.success, "Cron worker picked up deployment! Running git & build script…") }
            if state != .running {
                setState(.running, message: serverMessage.isEmpty ? "Updating repository & deploying main…" : serverMessage, since: serverDate(status.startedAt))
            }
        case "success":
            if state.isActive || changed { succeed() }
        case "failed":
            if state.isActive || changed { fail(serverMessage.isEmpty ? "Deployment failed" : serverMessage) }
        case "cancelled":
            if state.isActive {
                stopPolling()
                setState(.idle, message: "Deployment queue was reset.")
                log(.warning, "Queue cancelled on server.")
            }
        default:
            break
        }
    }

    private func succeed() {
        setState(.success("Deployment completed successfully!"), message: "Live on production (Commit: \(currentCommit))")
        log(.success, "Deployment succeeded! Live at commit \(currentCommit).")
        stopPolling()
        UINotificationFeedbackGenerator().notificationOccurred(.success)
    }

    private func fail(_ message: String) {
        setState(.failed(message), message: message)
        log(.error, message)
        stopPolling()
        UINotificationFeedbackGenerator().notificationOccurred(.error)
    }

    private func setState(_ newState: DeploymentState, message: String, since: Date? = nil) {
        if newState != state { phaseStartedAt = since ?? Date() }
        state = newState
        if !message.isEmpty { lastMessage = message }
    }

    private func log(_ kind: ActivityEvent.Kind, _ text: String) {
        events.append(ActivityEvent(date: Date(), kind: kind, text: text))
        if events.count > 200 { events.removeFirst(events.count - 200) }
    }

    private func serverDate(_ iso: String?) -> Date? {
        guard let iso, !iso.isEmpty, let date = isoFormatter.date(from: iso) else { return nil }
        return date.addingTimeInterval(serverClockOffset)
    }

    var hostLabel: String { URL(string: serverUrl)?.host ?? serverUrl }

    // MARK: - Networking

    private func request(action: String?, method: String, timeout: TimeInterval) async throws -> DeployApiResponse {
        guard let baseUrl = URL(string: serverUrl) else { throw DeployError.invalidUrl }
        var components = URLComponents(url: baseUrl, resolvingAgainstBaseURL: false)
        if let action { components?.queryItems = [URLQueryItem(name: "action", value: action)] }
        guard let url = components?.url else { throw DeployError.invalidUrl }

        var req = URLRequest(url: url)
        req.httpMethod = method
        req.timeoutInterval = timeout
        req.cachePolicy = .reloadIgnoringLocalCacheData
        req.setValue(deployToken, forHTTPHeaderField: "X-Deploy-Token")

        let (data, response) = try await URLSession.shared.data(for: req)
        let code = (response as? HTTPURLResponse)?.statusCode ?? 0
        if let decoded = try? JSONDecoder().decode(DeployApiResponse.self, from: data) {
            if code == 401 { throw DeployError.server(decoded.text.isEmpty ? "Unauthorized — check Deploy Token in Settings." : decoded.text) }
            return decoded
        }
        let snippet = String(data: data.prefix(200), encoding: .utf8) ?? ""
        throw DeployError.server("HTTP \(code): unexpected response \(snippet.isEmpty ? "(empty)" : "— \(snippet)")")
    }

    enum DeployError: LocalizedError {
        case invalidUrl
        case server(String)
        var errorDescription: String? {
            switch self {
            case .invalidUrl: return "Invalid Server URL"
            case .server(let msg): return msg
            }
        }
    }
}
