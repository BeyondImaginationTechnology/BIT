import SwiftUI

struct RootView: View {
    @EnvironmentObject private var auth: BeyondWebsAuth
    @EnvironmentObject private var store: BeyondWebsStore
    @State private var selectedTab = 0
    @State private var showStartConfirmation = false
    @State private var showStopConfirmation = false

    var body: some View {
        TabView(selection: $selectedTab) {
            sessionDashboardTab
                .tabItem {
                    Label("VPS Session", systemImage: "server.rack")
                }
                .tag(0)

            configureTab
                .tabItem {
                    Label("Configure", systemImage: "slider.horizontal.3")
                }
                .tag(1)

            accountTab
                .tabItem {
                    Label("Beyond ID", systemImage: "person.badge.key.fill")
                }
                .tag(2)
        }
        .tint(.cyan)
        .preferredColorScheme(.dark)
        .onAppear {
            auth.onSignInSuccess = { token in
                await store.refresh(token: token)
            }
        }
        .fullScreenCover(item: $store.activeDesktopTicket) { ticket in
            RemoteDesktopSheet(
                ticketResponse: ticket,
                flavour: store.currentRequest?.flavour ?? store.selectedFlavour
            )
        }
        .confirmationDialog(
            "Start BIT OS VPS Session?",
            isPresented: $showStartConfirmation,
            titleVisibility: .visible
        ) {
            Button("Accept Rate & Start VPS") {
                Task {
                    if let token = await auth.usableAccessToken() {
                        await store.startSession(token: token)
                    }
                }
            }
            Button("Cancel", role: .cancel) {}
        } message: {
            let rate = store.currentRequest?.hourlyRate ?? "$1.25 CAD/hour"
            Text("Start this \(store.currentRequest?.flavour ?? store.selectedFlavour) (\(store.currentRequest?.plan ?? store.selectedPlan)) VPS session at \(rate)? Compute usage is metered by the hour.")
        }
        .confirmationDialog(
            "Stop VPS Session?",
            isPresented: $showStopConfirmation,
            titleVisibility: .visible
        ) {
            Button("Stop VPS Session", role: .destructive) {
                Task {
                    if let token = await auth.usableAccessToken() {
                        await store.stopSession(token: token)
                    }
                }
            }
            Button("Cancel", role: .cancel) {}
        } message: {
            Text("Stop your running VPS session now? Your SSD data is retained for your next session.")
        }
    }

    private var sessionDashboardTab: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 20) {
                    headerBanner

                    if !auth.isSignedIn {
                        signInPromptCard
                    } else {
                        activeSessionCard
                        quickFlavourSwitchCard
                    }
                }
                .padding(20)
            }
            .background(Color(red: 0.031, green: 0.043, blue: 0.094).ignoresSafeArea())
            .navigationTitle("Beyond Webs")
            .toolbar {
                if auth.isSignedIn {
                    ToolbarItem(placement: .topBarTrailing) {
                        Button {
                            Task {
                                if let token = await auth.usableAccessToken() {
                                    await store.refresh(token: token)
                                }
                            }
                        } label: {
                            Image(systemName: "arrow.clockwise")
                        }
                        .disabled(store.isLoading || store.isBusy)
                    }
                }
            }
        }
    }

    private var headerBanner: some View {
        VStack(alignment: .leading, spacing: 8) {
            HStack(spacing: 8) {
                Text("BEYOND WEBS")
                    .font(.caption.weight(.heavy))
                    .tracking(2)
                    .foregroundStyle(.cyan)
                Spacer()
                Text("7 BIT OS EDITIONS")
                    .font(.caption2.weight(.bold))
                    .padding(.horizontal, 8)
                    .padding(.vertical, 4)
                    .background(Color.cyan.opacity(0.15))
                    .foregroundStyle(.cyan)
                    .clipShape(Capsule())
            }
            Text("Per-User Cloud Desktop")
                .font(.title.weight(.bold))
                .foregroundStyle(.white)
            Text("Dedicated BIT OS virtual machines isolated to your Beyond ID account with private noVNC streaming.")
                .font(.subheadline)
                .foregroundStyle(.secondary)
        }
        .padding(18)
        .background(
            LinearGradient(
                colors: [Color(red: 0.08, green: 0.12, blue: 0.24), Color(red: 0.05, green: 0.07, blue: 0.15)],
                startPoint: .topLeading,
                endPoint: .bottomTrailing
            )
        )
        .clipShape(RoundedRectangle(cornerRadius: 18))
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(Color.cyan.opacity(0.25), lineWidth: 1))
    }

    private var signInPromptCard: some View {
        VStack(alignment: .leading, spacing: 14) {
            Label("Sign in with Beyond ID", systemImage: "person.crop.circle.badge.checkmark")
                .font(.headline)
                .foregroundStyle(.white)
            Text("Connect your Beyond ID to provision your own isolated BIT OS VPS session in any of the 7 released flavours.")
                .font(.subheadline)
                .foregroundStyle(.secondary)
            Button {
                auth.signIn()
            } label: {
                HStack {
                    Text("Continue with Beyond ID")
                        .fontWeight(.bold)
                    Spacer()
                    Image(systemName: "arrow.up.right")
                }
                .padding(14)
                .background(Color.cyan)
                .foregroundStyle(.black)
                .clipShape(RoundedRectangle(cornerRadius: 12))
            }
            if let msg = auth.message {
                Text(msg)
                    .font(.caption)
                    .foregroundStyle(.orange)
            }
        }
        .padding(18)
        .background(Color(red: 0.06, green: 0.09, blue: 0.16))
        .clipShape(RoundedRectangle(cornerRadius: 18))
    }

    private var activeSessionCard: some View {
        VStack(alignment: .leading, spacing: 16) {
            HStack {
                VStack(alignment: .leading, spacing: 4) {
                    Text("MY VPS REQUEST")
                        .font(.caption2.weight(.heavy))
                        .tracking(1.5)
                        .foregroundStyle(.secondary)
                    Text(statusTitle)
                        .font(.title3.weight(.bold))
                        .foregroundStyle(.white)
                }
                Spacer()
                statusBadge
            }

            if let req = store.currentRequest {
                Divider().overlay(Color.white.opacity(0.1))

                HStack(spacing: 12) {
                    metricPill(title: "FLAVOUR", value: req.flavour)
                    metricPill(title: "PROFILE", value: req.plan)
                    metricPill(title: "MODE", value: req.workMode.capitalized)
                }

                VStack(spacing: 8) {
                    detailRow(label: "Request ID", value: String(req.requestId.prefix(12)) + "…")
                    detailRow(label: "Hourly Rate", value: req.hourlyRate ?? "Configured")
                    detailRow(label: "Metered Usage", value: formattedUsage(req.usageSecondsEstimate ?? 0))
                    detailRow(label: "Desktop Access", value: (req.sessionAccessReady == true) ? "Ready · Protected noVNC" : "Pending start")
                }
                .padding(12)
                .background(Color.black.opacity(0.28))
                .clipShape(RoundedRectangle(cornerRadius: 12))

                if let statusMsg = store.statusMessage {
                    HStack(spacing: 10) {
                        if store.isBusy {
                            ProgressView().tint(.cyan)
                        }
                        Text(statusMsg)
                            .font(.caption)
                            .foregroundStyle(.cyan)
                    }
                }
                if let errMsg = store.errorMessage {
                    Text(errMsg)
                        .font(.caption)
                        .foregroundStyle(.red)
                }

                VStack(spacing: 10) {
                    if req.status == "running" && req.sessionAccessReady == true {
                        Button {
                            Task {
                                if let token = await auth.usableAccessToken() {
                                    await store.openDesktop(token: token)
                                }
                            }
                        } label: {
                            HStack {
                                Image(systemName: "display")
                                Text("Open BIT OS \(req.flavour) Desktop")
                                    .fontWeight(.bold)
                                Spacer()
                                Image(systemName: "arrow.up.left.and.arrow.down.right")
                            }
                            .padding(14)
                            .background(Color.cyan)
                            .foregroundStyle(.black)
                            .clipShape(RoundedRectangle(cornerRadius: 12))
                        }
                        .disabled(store.isBusy)
                    }

                    if req.status == "requested" || req.status == "stopped" {
                        Button {
                            showStartConfirmation = true
                        } label: {
                            HStack {
                                Image(systemName: "play.fill")
                                Text(req.status == "stopped" ? "Resume VPS Session" : "Start VPS Session")
                                    .fontWeight(.bold)
                                Spacer()
                                Image(systemName: "arrow.right")
                            }
                            .padding(14)
                            .background(Color.green)
                            .foregroundStyle(.black)
                            .clipShape(RoundedRectangle(cornerRadius: 12))
                        }
                        .disabled(store.isBusy)
                    }

                    if req.status == "running" {
                        Button {
                            showStopConfirmation = true
                        } label: {
                            HStack {
                                Image(systemName: "stop.fill")
                                Text("Stop VPS Session")
                                    .fontWeight(.semibold)
                                Spacer()
                            }
                            .padding(14)
                            .background(Color.red.opacity(0.2))
                            .foregroundStyle(.red)
                            .clipShape(RoundedRectangle(cornerRadius: 12))
                        }
                        .disabled(store.isBusy)
                    }
                }
            } else {
                Text("No VPS request saved yet. Choose one of the 7 BIT OS flavours and save your configuration to begin.")
                    .font(.subheadline)
                    .foregroundStyle(.secondary)
                Button {
                    selectedTab = 1
                } label: {
                    HStack {
                        Text("Configure Your BIT OS Session")
                            .fontWeight(.bold)
                        Spacer()
                        Image(systemName: "arrow.right")
                    }
                    .padding(14)
                    .background(Color.cyan)
                    .foregroundStyle(.black)
                    .clipShape(RoundedRectangle(cornerRadius: 12))
                }
            }
        }
        .padding(18)
        .background(Color(red: 0.06, green: 0.09, blue: 0.16))
        .clipShape(RoundedRectangle(cornerRadius: 18))
    }

    private var quickFlavourSwitchCard: some View {
        VStack(alignment: .leading, spacing: 12) {
            HStack {
                Text("SWITCH BIT OS EDITION")
                    .font(.caption.weight(.heavy))
                    .tracking(1.4)
                    .foregroundStyle(.cyan)
                Spacer()
                Button("Full Config →") {
                    selectedTab = 1
                }
                .font(.caption.weight(.bold))
            }
            ScrollView(.horizontal, showsIndicators: false) {
                HStack(spacing: 10) {
                    ForEach(BITFlavour.allReleased) { flavour in
                        let selected = store.selectedFlavour == flavour.id
                        Button {
                            store.selectedFlavour = flavour.id
                            selectedTab = 1
                        } label: {
                            VStack(alignment: .leading, spacing: 4) {
                                Text("\(flavour.icon) \(flavour.id)")
                                    .font(.subheadline.weight(.bold))
                                    .foregroundStyle(selected ? .black : .white)
                                Text(flavour.tagline)
                                    .font(.caption2)
                                    .foregroundStyle(selected ? .black.opacity(0.75) : .secondary)
                            }
                            .padding(.horizontal, 14)
                            .padding(.vertical, 10)
                            .background(selected ? Color.cyan : Color.white.opacity(0.06))
                            .clipShape(RoundedRectangle(cornerRadius: 12))
                        }
                    }
                }
            }
        }
        .padding(18)
        .background(Color(red: 0.06, green: 0.09, blue: 0.16))
        .clipShape(RoundedRectangle(cornerRadius: 18))
    }

    private var configureTab: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 22) {
                    if store.isConfigurationLocked {
                        HStack(spacing: 10) {
                            Image(systemName: "lock.fill").foregroundStyle(.orange)
                            Text("Stop your running VPS session on the Session tab before switching BIT OS flavours or machine size.")
                                .font(.caption)
                                .foregroundStyle(.orange)
                        }
                        .padding(12)
                        .background(Color.orange.opacity(0.12))
                        .clipShape(RoundedRectangle(cornerRadius: 12))
                    }

                    VStack(alignment: .leading, spacing: 10) {
                        Text("01 · CHOOSE BIT OS FLAVOUR")
                            .font(.caption.weight(.heavy))
                            .tracking(1.5)
                            .foregroundStyle(.cyan)
                        ForEach(BITFlavour.allReleased) { flavour in
                            let isSelected = store.selectedFlavour == flavour.id
                            Button {
                                store.selectedFlavour = flavour.id
                            } label: {
                                HStack(spacing: 14) {
                                    Text(flavour.icon)
                                        .font(.title2)
                                        .frame(width: 36, height: 36)
                                        .background(isSelected ? Color.cyan : Color.white.opacity(0.08))
                                        .foregroundStyle(isSelected ? .black : .cyan)
                                        .clipShape(RoundedRectangle(cornerRadius: 10))
                                    VStack(alignment: .leading, spacing: 2) {
                                        HStack {
                                            Text("BIT OS \(flavour.id)")
                                                .font(.headline)
                                                .foregroundStyle(.white)
                                            Text(flavour.tagline)
                                                .font(.caption)
                                                .foregroundStyle(.cyan)
                                        }
                                        Text(flavour.description)
                                            .font(.caption)
                                            .foregroundStyle(.secondary)
                                            .multilineTextAlignment(.leading)
                                    }
                                    Spacer()
                                    if isSelected {
                                        Image(systemName: "checkmark.circle.fill")
                                            .foregroundStyle(.cyan)
                                    }
                                }
                                .padding(14)
                                .background(Color(red: 0.06, green: 0.09, blue: 0.16))
                                .clipShape(RoundedRectangle(cornerRadius: 14))
                                .overlay(
                                    RoundedRectangle(cornerRadius: 14)
                                        .stroke(isSelected ? Color.cyan : Color.white.opacity(0.08), lineWidth: isSelected ? 1.5 : 1)
                                )
                            }
                            .buttonStyle(.plain)
                            .disabled(store.isConfigurationLocked)
                        }
                    }

                    VStack(alignment: .leading, spacing: 10) {
                        Text("02 · CHOOSE MACHINE PROFILE")
                            .font(.caption.weight(.heavy))
                            .tracking(1.5)
                            .foregroundStyle(.cyan)
                        ForEach(BITMachineProfile.defaults) { profile in
                            let isSelected = store.selectedPlan == profile.id
                            Button {
                                store.selectedPlan = profile.id
                            } label: {
                                VStack(alignment: .leading, spacing: 6) {
                                    HStack {
                                        Text("\(profile.id) · \(profile.label)")
                                            .font(.headline)
                                            .foregroundStyle(.white)
                                        Spacer()
                                        Text(profile.hourlyRateLabel)
                                            .font(.caption.weight(.bold))
                                            .foregroundStyle(.cyan)
                                    }
                                    Text("\(profile.vcpus) vCPUs · \(profile.ramGb) GB RAM · \(profile.ssdGb) GB SSD")
                                        .font(.caption.weight(.semibold))
                                        .foregroundStyle(.white.opacity(0.85))
                                    Text(profile.summary)
                                        .font(.caption)
                                        .foregroundStyle(.secondary)
                                }
                                .padding(14)
                                .background(Color(red: 0.06, green: 0.09, blue: 0.16))
                                .clipShape(RoundedRectangle(cornerRadius: 14))
                                .overlay(
                                    RoundedRectangle(cornerRadius: 14)
                                        .stroke(isSelected ? Color.cyan : Color.white.opacity(0.08), lineWidth: isSelected ? 1.5 : 1)
                                )
                            }
                            .buttonStyle(.plain)
                            .disabled(store.isConfigurationLocked)
                        }
                    }

                    VStack(alignment: .leading, spacing: 10) {
                        Text("03 · CHOOSE WORK MODE")
                            .font(.caption.weight(.heavy))
                            .tracking(1.5)
                            .foregroundStyle(.cyan)
                        ForEach(BITWorkMode.all) { mode in
                            let isSelected = store.selectedWorkMode == mode.id
                            Button {
                                store.selectedWorkMode = mode.id
                            } label: {
                                HStack(spacing: 12) {
                                    Image(systemName: mode.icon)
                                        .foregroundStyle(isSelected ? .cyan : .secondary)
                                        .frame(width: 28)
                                    VStack(alignment: .leading, spacing: 2) {
                                        Text(mode.title)
                                            .font(.subheadline.weight(.bold))
                                            .foregroundStyle(.white)
                                        Text(mode.subtitle)
                                            .font(.caption)
                                            .foregroundStyle(.secondary)
                                    }
                                    Spacer()
                                    if isSelected {
                                        Image(systemName: "checkmark.circle.fill")
                                            .foregroundStyle(.cyan)
                                    }
                                }
                                .padding(14)
                                .background(Color(red: 0.06, green: 0.09, blue: 0.16))
                                .clipShape(RoundedRectangle(cornerRadius: 14))
                                .overlay(
                                    RoundedRectangle(cornerRadius: 14)
                                        .stroke(isSelected ? Color.cyan : Color.white.opacity(0.08), lineWidth: isSelected ? 1.5 : 1)
                                )
                            }
                            .buttonStyle(.plain)
                            .disabled(store.isConfigurationLocked)
                        }
                    }

                    if auth.isSignedIn {
                        Button {
                            Task {
                                if let token = await auth.usableAccessToken() {
                                    await store.saveConfiguration(token: token)
                                    selectedTab = 0
                                }
                            }
                        } label: {
                            HStack {
                                Text(store.currentRequest == nil ? "Save Session Request" : "Update Session Request")
                                    .fontWeight(.bold)
                                Spacer()
                                Image(systemName: "checkmark.seal.fill")
                            }
                            .padding(16)
                            .background((store.isConfigurationLocked || store.isConfigurationUnchanged) ? Color.gray.opacity(0.3) : Color.cyan)
                            .foregroundStyle((store.isConfigurationLocked || store.isConfigurationUnchanged) ? .secondary : .black)
                            .clipShape(RoundedRectangle(cornerRadius: 14))
                        }
                        .disabled(store.isConfigurationLocked || store.isConfigurationUnchanged || store.isBusy)
                    } else {
                        Button {
                            auth.signIn()
                        } label: {
                            HStack {
                                Text("Sign in with Beyond ID to Save")
                                    .fontWeight(.bold)
                                Spacer()
                                Image(systemName: "arrow.up.right")
                            }
                            .padding(16)
                            .background(Color.cyan)
                            .foregroundStyle(.black)
                            .clipShape(RoundedRectangle(cornerRadius: 14))
                        }
                    }
                }
                .padding(20)
            }
            .background(Color(red: 0.031, green: 0.043, blue: 0.094).ignoresSafeArea())
            .navigationTitle("Configure VPS")
        }
    }

    private var accountTab: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 18) {
                    VStack(alignment: .leading, spacing: 12) {
                        Text("BEYOND ID ACCOUNT")
                            .font(.caption.weight(.heavy))
                            .tracking(1.5)
                            .foregroundStyle(.cyan)
                        if auth.isSignedIn {
                            detailRow(label: "Status", value: "Authenticated")
                            detailRow(label: "User ID", value: "#\(auth.userID ?? 0)")
                            if let name = auth.userName, !name.isEmpty {
                                detailRow(label: "Name", value: name)
                            }
                            if let email = auth.userEmail, !email.isEmpty {
                                detailRow(label: "Email", value: email)
                            }
                            Button(role: .destructive) {
                                auth.signOut()
                                store.currentRequest = nil
                            } label: {
                                HStack {
                                    Image(systemName: "rectangle.portrait.and.arrow.right")
                                    Text("Sign Out")
                                        .fontWeight(.semibold)
                                    Spacer()
                                }
                                .padding(14)
                                .background(Color.red.opacity(0.18))
                                .foregroundStyle(.red)
                                .clipShape(RoundedRectangle(cornerRadius: 12))
                            }
                        } else {
                            Text("Sign in with your Beyond ID to provision and connect to your personal BIT OS cloud workstation.")
                                .font(.subheadline)
                                .foregroundStyle(.secondary)
                            Button {
                                auth.signIn()
                            } label: {
                                HStack {
                                    Text("Sign in with Beyond ID")
                                        .fontWeight(.bold)
                                    Spacer()
                                    Image(systemName: "arrow.up.right")
                                }
                                .padding(14)
                                .background(Color.cyan)
                                .foregroundStyle(.black)
                                .clipShape(RoundedRectangle(cornerRadius: 12))
                            }
                        }
                    }
                    .padding(18)
                    .background(Color(red: 0.06, green: 0.09, blue: 0.16))
                    .clipShape(RoundedRectangle(cornerRadius: 18))

                    VStack(alignment: .leading, spacing: 10) {
                        Text("SESSION RETENTION & BILLING")
                            .font(.caption.weight(.heavy))
                            .tracking(1.5)
                            .foregroundStyle(.cyan)
                        Text("• Every Beyond ID user receives an isolated Google Cloud VM instance (`bw-<request_id>`) booted with their chosen BIT OS edition.")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                        Text("• Sessions automatically stop at the 4-hour runtime limit to prevent runaway compute charges.")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                        Text("• Stopped sessions retain their persistent SSD for up to 30 days and can be resumed or reconfigured to another BIT OS edition at any time.")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                    }
                    .padding(18)
                    .background(Color(red: 0.06, green: 0.09, blue: 0.16))
                    .clipShape(RoundedRectangle(cornerRadius: 18))
                }
                .padding(20)
            }
            .background(Color(red: 0.031, green: 0.043, blue: 0.094).ignoresSafeArea())
            .navigationTitle("Account")
        }
    }

    private var statusTitle: String {
        guard let req = store.currentRequest else { return "No Request Saved" }
        switch req.status {
        case "running": return "VPS Session Running"
        case "provisioning": return "Provisioning VM…"
        case "stopped": return "VPS Session Stopped"
        case "requested": return "Request Saved"
        default: return req.status.capitalized
        }
    }

    private var statusBadge: some View {
        let status = store.currentRequest?.status ?? "none"
        let color: Color = status == "running" ? .green : (status == "provisioning" ? .orange : .cyan)
        return Text(status.uppercased())
            .font(.caption2.weight(.heavy))
            .padding(.horizontal, 10)
            .padding(.vertical, 5)
            .background(color.opacity(0.18))
            .foregroundStyle(color)
            .clipShape(Capsule())
    }

    private func metricPill(title: String, value: String) -> some View {
        VStack(alignment: .leading, spacing: 3) {
            Text(title)
                .font(.system(size: 10, weight: .bold))
                .foregroundStyle(.secondary)
            Text(value)
                .font(.subheadline.weight(.bold))
                .foregroundStyle(.white)
        }
        .frame(maxWidth: .infinity, alignment: .leading)
        .padding(10)
        .background(Color.white.opacity(0.05))
        .clipShape(RoundedRectangle(cornerRadius: 10))
    }

    private func detailRow(label: String, value: String) -> some View {
        HStack {
            Text(label)
                .font(.caption)
                .foregroundStyle(.secondary)
            Spacer()
            Text(value)
                .font(.caption.weight(.semibold))
                .foregroundStyle(.white)
        }
    }

    private func formattedUsage(_ seconds: Int) -> String {
        guard seconds > 0 else { return "Not started" }
        return "\(seconds / 3600)h \((seconds % 3600) / 60)m"
    }
}
