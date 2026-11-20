import SwiftUI
import UIKit


struct DeployView: View {
    @StateObject private var viewModel = DeployViewModel()
    @State private var selectedConsoleTab: ConsoleTab = .activity
    @State private var userSelectedTab: Bool = false
    @State private var spinAngle: Double = 0

    enum ConsoleTab: String, CaseIterable {
        case activity = "Live Activity"
        case terminal = "Terminal Log"
    }

    var body: some View {
        NavigationStack {
            TimelineView(.periodic(from: .now, by: 1.0)) { timeline in
                let now = timeline.date
                let stuck = viewModel.isStuck(at: now)
                let elapsed = viewModel.elapsedSeconds(at: now)

                ZStack {
                    LinearGradient(
                        gradient: Gradient(colors: [
                            Color(red: 0.03, green: 0.04, blue: 0.09),
                            Color(red: 0.08, green: 0.09, blue: 0.18)
                        ]),
                        startPoint: .topLeading,
                        endPoint: .bottomTrailing
                    )
                    .ignoresSafeArea()

                    ScrollView(.vertical, showsIndicators: false) {
                        VStack(spacing: 18) {
                            headerBar(now: now)

                            deployOrbSection(elapsed: elapsed, stuck: stuck)

                            stepPipelineBar(stuck: stuck)

                            if viewModel.state.isActive || stuck || isFailedState {
                                actionControlCard(elapsed: elapsed, stuck: stuck)
                            }

                            telemetryCard(now: now)

                            consoleSection
                        }
                        .padding(.vertical, 12)
                    }
                }
            }
            .toolbar(.hidden, for: .navigationBar)
            .sheet(isPresented: $viewModel.showingSettings) {
                SettingsView(viewModel: viewModel)
            }
            .onChange(of: viewModel.logOutput) {
                if !userSelectedTab && !viewModel.logOutput.isEmpty && viewModel.state == .running {
                    selectedConsoleTab = .terminal
                }
            }
            .onChange(of: viewModel.state) {
                if viewModel.state == .sending {
                    userSelectedTab = false
                    selectedConsoleTab = .activity
                }
            }
        }
    }

    private var isFailedState: Bool {
        if case .failed = viewModel.state { return true }
        return false
    }

    // MARK: - Header

    private func headerBar(now: Date) -> some View {
        HStack(spacing: 12) {
            ZStack {
                Circle()
                    .fill(LinearGradient(colors: [.purple, .pink], startPoint: .topLeading, endPoint: .bottomTrailing))
                    .frame(width: 44, height: 44)

                Image(systemName: "bolt.horizontal.circle.fill")
                    .font(.system(size: 22, weight: .bold))
                    .foregroundColor(.white)
            }

            VStack(alignment: .leading, spacing: 2) {
                Text("StartCP Deployer")
                    .font(.system(size: 20, weight: .black, design: .rounded))
                    .foregroundColor(.white)

                HStack(spacing: 6) {
                    Circle()
                        .fill(statusDotColor)
                        .frame(width: 7, height: 7)
                    Text(pollStatusSubtitle(now: now))
                        .font(.system(size: 11, weight: .semibold, design: .monospaced))
                        .foregroundColor(.gray)
                }
            }

            Spacer()

            Button {
                viewModel.manualRefresh()
            } label: {
                Image(systemName: "arrow.clockwise")
                    .font(.system(size: 16, weight: .bold))
                    .foregroundColor(.white)
                    .padding(10)
                    .background(Color.white.opacity(0.1))
                    .clipShape(Circle())
            }
            .accessibilityLabel("Refresh status")

            Button {
                viewModel.showingSettings = true
            } label: {
                Image(systemName: "gearshape.fill")
                    .font(.system(size: 16, weight: .bold))
                    .foregroundColor(.white)
                    .padding(10)
                    .background(Color.white.opacity(0.1))
                    .clipShape(Circle())
            }
            .accessibilityLabel("Deployer settings")
        }
        .padding(.horizontal)
    }

    private var statusDotColor: Color {
        if viewModel.consecutivePollFailures > 0 { return .red }
        if viewModel.isPolling { return .green }
        return .gray
    }

    private func pollStatusSubtitle(now: Date) -> String {
        if viewModel.consecutivePollFailures > 0 {
            return "Offline (\(viewModel.consecutivePollFailures)x retry)"
        }
        if let polled = viewModel.lastPolledAt {
            let ago = max(0, Int(now.timeIntervalSince(polled)))
            return viewModel.isPolling ? "Live • checked \(ago)s ago" : "Checked \(ago)s ago"
        }
        return "Connecting…"
    }

    // MARK: - Deploy Orb

    private func deployOrbSection(elapsed: Int, stuck: Bool) -> some View {
        VStack(spacing: 12) {
            Button {
                viewModel.triggerDeploy()
            } label: {
                ZStack {
                    if viewModel.state.isActive {
                        Circle()
                            .stroke(Color.white.opacity(0.12), lineWidth: 5)
                            .frame(width: 196, height: 196)

                        Circle()
                            .trim(from: 0.08, to: 0.45)
                            .stroke(
                                AngularGradient(colors: orbColors(stuck: stuck) + [.white], center: .center),
                                style: StrokeStyle(lineWidth: 5, lineCap: .round)
                            )
                            .frame(width: 196, height: 196)
                            .rotationEffect(.degrees(spinAngle))
                            .onAppear { startSpinAnimation() }
                    }

                    Circle()
                        .fill(
                            LinearGradient(
                                colors: orbColors(stuck: stuck),
                                startPoint: .topLeading,
                                endPoint: .bottomTrailing
                            )
                        )
                        .frame(width: 176, height: 176)
                        .shadow(color: orbColors(stuck: stuck).first?.opacity(0.55) ?? .purple, radius: 22, x: 0, y: 8)

                    VStack(spacing: 6) {
                        Image(systemName: orbIcon(stuck: stuck))
                            .font(.system(size: 46, weight: .bold))
                            .foregroundColor(.white)

                        Text(orbLabel(stuck: stuck))
                            .font(.system(size: 16, weight: .black, design: .rounded))
                            .foregroundColor(.white)
                            .tracking(1.0)

                        if viewModel.state.isActive {
                            Text(formatDuration(elapsed))
                                .font(.system(size: 13, weight: .bold, design: .monospaced))
                                .foregroundColor(.white.opacity(0.9))
                                .padding(.horizontal, 10)
                                .padding(.vertical, 2)
                                .background(Color.black.opacity(0.25))
                                .clipShape(Capsule())
                        }
                    }
                }
            }
            .disabled(viewModel.state.isActive)

            Text(viewModel.state.title)
                .font(.system(size: 13, weight: .heavy, design: .rounded))
                .foregroundColor(.white)

            Text(viewModel.lastMessage)
                .font(.system(size: 13, weight: .medium, design: .rounded))
                .foregroundColor(stuck ? .orange : Color.white.opacity(0.78))
                .multilineTextAlignment(.center)
                .padding(.horizontal, 24)
        }
        .onChange(of: viewModel.state.isActive) {
            if viewModel.state.isActive {
                startSpinAnimation()
            } else {
                spinAngle = 0
            }
        }
    }

    private func startSpinAnimation() {
        spinAngle = 0
        withAnimation(.linear(duration: 1.6).repeatForever(autoreverses: false)) {
            spinAngle = 360
        }
    }

    private func orbColors(stuck: Bool) -> [Color] {
        if stuck {
            return [Color(red: 0.95, green: 0.52, blue: 0.12), Color(red: 0.85, green: 0.25, blue: 0.35)]
        }
        switch viewModel.state {
        case .idle:
            return [Color(red: 0.42, green: 0.22, blue: 0.98), Color(red: 0.88, green: 0.27, blue: 0.65)]
        case .sending:
            return [Color(red: 0.25, green: 0.45, blue: 0.98), Color(red: 0.48, green: 0.25, blue: 0.95)]
        case .queued:
            return [Color(red: 0.58, green: 0.32, blue: 0.95), Color(red: 0.95, green: 0.52, blue: 0.20)]
        case .running:
            return [Color(red: 0.08, green: 0.58, blue: 0.96), Color(red: 0.20, green: 0.82, blue: 0.68)]
        case .success:
            return [Color(red: 0.10, green: 0.72, blue: 0.45), Color(red: 0.08, green: 0.52, blue: 0.65)]
        case .failed:
            return [Color(red: 0.86, green: 0.20, blue: 0.28), Color(red: 0.58, green: 0.14, blue: 0.36)]
        }
    }

    private func orbIcon(stuck: Bool) -> String {
        if stuck { return "clock.badge.exclamationmark.fill" }
        switch viewModel.state {
        case .idle: return "arrow.up.circle.fill"
        case .sending: return "paperplane.circle.fill"
        case .queued: return "clock.badge.checkmark.fill"
        case .running: return "gearshape.2.fill"
        case .success: return "checkmark.seal.fill"
        case .failed: return "arrow.clockwise.circle.fill"
        }
    }

    private func orbLabel(stuck: Bool) -> String {
        if stuck { return "QUEUE DELAYED" }
        switch viewModel.state {
        case .idle: return "DEPLOY NOW"
        case .sending: return "SENDING…"
        case .queued: return "IN QUEUE"
        case .running: return "DEPLOYING…"
        case .success: return "DEPLOY AGAIN"
        case .failed: return "RETRY DEPLOY"
        }
    }

    // MARK: - Step Pipeline

    private func stepPipelineBar(stuck: Bool) -> some View {
        let steps: [(Int, String, String)] = [
            (1, "Request", "paperplane.fill"),
            (2, "Queued", "tray.full.fill"),
            (3, "Running", "terminal.fill"),
            (4, "Live", "checkmark.circle.fill")
        ]
        let current = viewModel.state.stepIndex

        return HStack(spacing: 6) {
            ForEach(steps, id: \.0) { index, label, icon in
                let isDone = current > index || (current == 4 && index == 4)
                let isCurrent = current == index && current < 4

                HStack(spacing: 5) {
                    Image(systemName: isDone ? "checkmark.circle.fill" : icon)
                        .font(.system(size: 11, weight: .bold))
                    Text(label)
                        .font(.system(size: 11, weight: .bold, design: .rounded))
                        .lineLimit(1)
                }
                .foregroundColor(stepForeground(isDone: isDone, isCurrent: isCurrent, stuck: stuck && index == 2))
                .frame(maxWidth: .infinity)
                .padding(.vertical, 8)
                .background(stepBackground(isDone: isDone, isCurrent: isCurrent, stuck: stuck && index == 2))
                .cornerRadius(10)
            }
        }
        .padding(.horizontal)
    }

    private func stepForeground(isDone: Bool, isCurrent: Bool, stuck: Bool) -> Color {
        if stuck { return .orange }
        if isDone { return .green }
        if isCurrent { return .white }
        return .gray.opacity(0.7)
    }

    private func stepBackground(isDone: Bool, isCurrent: Bool, stuck: Bool) -> Color {
        if stuck { return Color.orange.opacity(0.22) }
        if isDone { return Color.green.opacity(0.16) }
        if isCurrent { return Color.purple.opacity(0.38) }
        return Color.white.opacity(0.05)
    }

    // MARK: - Interactive Queue / Recovery Controls

    private func actionControlCard(elapsed: Int, stuck: Bool) -> some View {
        VStack(alignment: .leading, spacing: 10) {
            HStack(spacing: 8) {
                Image(systemName: stuck ? "exclamationmark.triangle.fill" : "bolt.badge.clock.fill")
                    .foregroundColor(stuck ? .orange : .purple)
                Text(controlHeadline(elapsed: elapsed, stuck: stuck))
                    .font(.system(size: 12, weight: .bold, design: .rounded))
                    .foregroundColor(.white)
                Spacer()
            }

            Text(controlExplanation(elapsed: elapsed, stuck: stuck))
                .font(.system(size: 12))
                .foregroundColor(.white.opacity(0.75))

            HStack(spacing: 10) {
                if viewModel.state == .queued || stuck || isFailedState {
                    Button {
                        viewModel.runNow()
                    } label: {
                        HStack(spacing: 6) {
                            if viewModel.isRunningNow {
                                ProgressView()
                                    .tint(.white)
                                    .scaleEffect(0.8)
                            } else {
                                Image(systemName: "play.fill")
                            }
                            Text(stuck ? "Run Worker Now" : "Run Now (Skip Cron)")
                                .font(.system(size: 12, weight: .bold))
                        }
                        .foregroundColor(.white)
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 10)
                        .background(stuck ? Color.orange : Color.purple)
                        .cornerRadius(10)
                    }
                    .disabled(viewModel.isRunningNow)
                }

                Button {
                    viewModel.resetQueue()
                } label: {
                    HStack(spacing: 5) {
                        Image(systemName: "trash.slash.fill")
                        Text("Reset Queue")
                            .font(.system(size: 12, weight: .bold))
                    }
                    .foregroundColor(.white.opacity(0.9))
                    .padding(.horizontal, 12)
                    .padding(.vertical, 10)
                    .background(Color.white.opacity(0.12))
                    .cornerRadius(10)
                }

                if viewModel.isPolling {
                    Button {
                        viewModel.cancelWatching()
                    } label: {
                        Image(systemName: "pause.fill")
                            .font(.system(size: 12, weight: .bold))
                            .foregroundColor(.white.opacity(0.85))
                            .padding(10)
                            .background(Color.white.opacity(0.10))
                            .cornerRadius(10)
                    }
                    .accessibilityLabel("Pause monitoring")
                }
            }
        }
        .padding(14)
        .background(stuck ? Color.orange.opacity(0.14) : Color.white.opacity(0.07))
        .overlay(
            RoundedRectangle(cornerRadius: 14)
                .stroke(stuck ? Color.orange.opacity(0.5) : Color.white.opacity(0.12), lineWidth: 1)
        )
        .cornerRadius(14)
        .padding(.horizontal)
    }

    private func controlHeadline(elapsed: Int, stuck: Bool) -> String {
        if stuck {
            return "Queue Appears Stuck (\(formatDuration(elapsed)))"
        }
        switch viewModel.state {
        case .sending:
            return "Sending Request…"
        case .queued:
            let remaining = max(0, Int(viewModel.stuckThreshold) - elapsed)
            return "Waiting for Cron Worker (~\(remaining)s)"
        case .running:
            return "Deployment Script Running (\(formatDuration(elapsed)))"
        case .failed:
            return "Deployment Did Not Complete"
        default:
            return "Deployment Controls"
        }
    }

    private func controlExplanation(elapsed: Int, stuck: Bool) -> String {
        if stuck {
            if viewModel.queuePending == false && viewModel.workerActive == false {
                return "The queue file expired before cron picked it up. Tap 'Run Worker Now' to execute directly, or 'Reset Queue' to start fresh."
            }
            return "The 1-minute server cron hasn't claimed this job yet. Tap 'Run Worker Now' to run deploy-worker.php immediately over HTTPS."
        }
        switch viewModel.state {
        case .queued:
            return "StartCP queues deployments for a 1-minute cron job. You can wait for cron or tap 'Run Now' to start the worker immediately."
        case .running:
            return "Git pull and production sync are running on the server. Live stdout/stderr streams into the Terminal tab every few seconds."
        case .failed:
            return "Check the Terminal Log tab for error details, or reset the queue and retry."
        default:
            return "Contacting StartCP deployment endpoint…"
        }
    }

    // MARK: - Telemetry Card

    private func telemetryCard(now: Date) -> some View {
        HStack(spacing: 12) {
            VStack(alignment: .leading, spacing: 3) {
                Text("LIVE COMMIT")
                    .font(.system(size: 10, weight: .black))
                    .foregroundColor(.gray)

                Text(viewModel.currentCommit)
                    .font(.system(size: 14, weight: .bold, design: .monospaced))
                    .foregroundColor(.white)
            }

            Spacer()

            VStack(alignment: .center, spacing: 3) {
                Text("SERVER WORKER")
                    .font(.system(size: 10, weight: .black))
                    .foregroundColor(.gray)

                Text(workerStateBadge)
                    .font(.system(size: 12, weight: .bold, design: .monospaced))
                    .foregroundColor(workerStateBadgeColor)
            }

            Spacer()

            VStack(alignment: .trailing, spacing: 3) {
                Text("BRANCH")
                    .font(.system(size: 10, weight: .black))
                    .foregroundColor(.gray)

                Text(viewModel.currentBranch)
                    .font(.system(size: 14, weight: .bold, design: .monospaced))
                    .foregroundColor(.green)
            }
        }
        .padding(14)
        .background(Color.white.opacity(0.05))
        .cornerRadius(14)
        .padding(.horizontal)
    }

    private var workerStateBadge: String {
        if viewModel.workerActive == true || viewModel.state == .running { return "ACTIVE" }
        if viewModel.queuePending == true || viewModel.state == .queued { return "QUEUED" }
        return "IDLE"
    }

    private var workerStateBadgeColor: Color {
        if viewModel.workerActive == true || viewModel.state == .running { return .cyan }
        if viewModel.queuePending == true || viewModel.state == .queued { return .orange }
        return .gray
    }

    // MARK: - Console (Activity Feed + Terminal Output)

    private var consoleSection: some View {
        VStack(alignment: .leading, spacing: 8) {
            HStack {
                Picker("Console View", selection: Binding(
                    get: { selectedConsoleTab },
                    set: { newValue in
                        userSelectedTab = true
                        selectedConsoleTab = newValue
                    }
                )) {
                    Text("Activity (\(viewModel.events.count))").tag(ConsoleTab.activity)
                    Text(viewModel.logOutput.isEmpty ? "Terminal" : "Terminal • Live").tag(ConsoleTab.terminal)
                }
                .pickerStyle(.segmented)

                Button {
                    let content = selectedConsoleTab == .activity
                        ? viewModel.events.map { "[\(timeString($0.date))] \($0.text)" }.joined(separator: "\n")
                        : viewModel.logOutput
                    UIPasteboard.general.string = content
                    UINotificationFeedbackGenerator().notificationOccurred(.success)
                } label: {
                    Image(systemName: "doc.on.doc")
                        .font(.system(size: 14, weight: .semibold))
                        .foregroundColor(.purple)
                        .padding(8)
                        .background(Color.white.opacity(0.08))
                        .cornerRadius(8)
                }
                .accessibilityLabel("Copy console output")
            }

            Group {
                if selectedConsoleTab == .activity {
                    activityFeedView
                } else {
                    terminalLogView
                }
            }
            .frame(height: 210)
            .background(Color.black.opacity(0.62))
            .cornerRadius(12)
            .overlay(
                RoundedRectangle(cornerRadius: 12)
                    .stroke(Color.white.opacity(0.1), lineWidth: 1)
            )
        }
        .padding(.horizontal)
    }

    private var activityFeedView: some View {
        ScrollViewReader { proxy in
            ScrollView {
                LazyVStack(alignment: .leading, spacing: 6) {
                    ForEach(viewModel.events) { event in
                        HStack(alignment: .top, spacing: 8) {
                            Text(timeString(event.date))
                                .font(.system(size: 11, weight: .regular, design: .monospaced))
                                .foregroundColor(.gray)

                            Circle()
                                .fill(eventColor(event.kind))
                                .frame(width: 6, height: 6)
                                .padding(.top, 5)

                            Text(event.text)
                                .font(.system(size: 12, weight: .medium, design: .monospaced))
                                .foregroundColor(eventTextColor(event.kind))
                                .frame(maxWidth: .infinity, alignment: .leading)
                        }
                        .id(event.id)
                    }
                }
                .padding(12)
            }
            .onChange(of: viewModel.events.count) {
                if let lastId = viewModel.events.last?.id {
                    withAnimation(.easeOut(duration: 0.2)) {
                        proxy.scrollTo(lastId, anchor: .bottom)
                    }
                }
            }
        }
    }

    private var terminalLogView: some View {
        ScrollViewReader { proxy in
            ScrollView {
                VStack(alignment: .leading, spacing: 0) {
                    Text(viewModel.logOutput.isEmpty
                         ? "Waiting for bash stdout / stderr from deploy-production.sh…\n(Switch to Activity tab to watch queue & poll progress.)"
                         : viewModel.logOutput)
                        .font(.system(size: 12, weight: .regular, design: .monospaced))
                        .foregroundColor(viewModel.logOutput.isEmpty
                                         ? .gray
                                         : Color(red: 0.6, green: 0.95, blue: 0.7))
                        .frame(maxWidth: .infinity, alignment: .leading)
                        .padding(12)

                    Color.clear
                        .frame(height: 1)
                        .id("terminal-bottom")
                }
            }
            .onChange(of: viewModel.logOutput) {
                withAnimation(.easeOut(duration: 0.2)) {
                    proxy.scrollTo("terminal-bottom", anchor: .bottom)
                }
            }
        }
    }

    // MARK: - Formatting Helpers

    private func eventColor(_ kind: ActivityEvent.Kind) -> Color {
        switch kind {
        case .info: return .cyan
        case .success: return .green
        case .warning: return .orange
        case .error: return .red
        }
    }

    private func eventTextColor(_ kind: ActivityEvent.Kind) -> Color {
        switch kind {
        case .info: return .white.opacity(0.9)
        case .success: return Color(red: 0.55, green: 0.96, blue: 0.68)
        case .warning: return .orange
        case .error: return Color(red: 1.0, green: 0.55, blue: 0.55)
        }
    }

    private func formatDuration(_ seconds: Int) -> String {
        let mins = seconds / 60
        let secs = seconds % 60
        return String(format: "%02d:%02d", mins, secs)
    }

    private static let clockFormatter: DateFormatter = {
        let f = DateFormatter()
        f.dateFormat = "HH:mm:ss"
        return f
    }()

    private func timeString(_ date: Date) -> String {
        Self.clockFormatter.string(from: date)
    }
}

struct SettingsView: View {
    @ObservedObject var viewModel: DeployViewModel
    @Environment(\.dismiss) private var dismiss

    var body: some View {
        NavigationStack {
            Form {
                Section(header: Text("StartCP Server Config")) {
                    TextField("Server Deploy API URL", text: $viewModel.serverUrl)
                        .textInputAutocapitalization(.never)
                        .autocorrectionDisabled()
                        .keyboardType(.URL)

                    SecureField("Deployment Token", text: $viewModel.deployToken)
                        .textInputAutocapitalization(.never)
                        .autocorrectionDisabled()
                }

                Section(header: Text("Troubleshooting")) {
                    Button(role: .destructive) {
                        viewModel.resetQueue()
                        dismiss()
                    } label: {
                        Label("Force Clear Server Queue & Lock", systemImage: "trash.slash")
                    }

                    Button {
                        viewModel.runNow()
                        dismiss()
                    } label: {
                        Label("Run Deploy Worker Directly (Bypass Cron)", systemImage: "bolt.fill")
                    }
                }
            }
            .navigationTitle("Deployer Settings")
            .toolbar {
                ToolbarItem(placement: .confirmationAction) {
                    Button("Done") {
                        viewModel.saveSettings()
                        dismiss()
                    }
                }
            }
        }
    }
}
