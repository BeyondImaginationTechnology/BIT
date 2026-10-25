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

            beyondVPNTab
                .tabItem {
                    Label("Beyond VPN", systemImage: "shield.checkered")
                }
                .tag(1)

            jaguarBotTab
                .tabItem {
                    Label("Jaguar Bot", systemImage: "bolt.batteryblock.fill")
                }
                .tag(2)

            configureTab
                .tabItem {
                    Label("Configure", systemImage: "slider.horizontal.3")
                }
                .tag(3)

            accountTab
                .tabItem {
                    Label("Beyond ID", systemImage: "person.badge.key.fill")
                }
                .tag(4)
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
                    selectedTab = 3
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
                    selectedTab = 3
                }
                .font(.caption.weight(.bold))
            }
            ScrollView(.horizontal, showsIndicators: false) {
                HStack(spacing: 10) {
                    ForEach(BITFlavour.allReleased) { flavour in
                        QuickFlavourPill(
                            flavour: flavour,
                            isSelected: store.selectedFlavour == flavour.id,
                            onSelect: {
                                store.selectedFlavour = flavour.id
                                selectedTab = 3
                            }
                        )
                    }
                }
            }
        }
        .padding(18)
        .background(Color(red: 0.06, green: 0.09, blue: 0.16))
        .clipShape(RoundedRectangle(cornerRadius: 18))
    }

    private var beyondVPNTab: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 20) {
                    vpnHeaderBanner

                    if !auth.isSignedIn {
                        signInPromptCard
                    } else {
                        vpnStatusCard
                        vpnDeviceSetupCard
                    }
                }
                .padding(20)
            }
            .background(Color(red: 0.031, green: 0.043, blue: 0.094).ignoresSafeArea())
            .navigationTitle("Beyond VPN")
        }
    }

    private var vpnHeaderBanner: some View {
        VStack(alignment: .leading, spacing: 8) {
            HStack(spacing: 8) {
                Circle().fill(Color.emeraldGreen).frame(width: 8, height: 8)
                Text("PRIVATE MESH TUNNEL")
                    .font(.caption.weight(.heavy))
                    .foregroundStyle(Color.cyan)
                    .tracking(1.2)
            }
            Text("Secure BIT OS Mesh")
                .font(.title2.weight(.bold))
                .foregroundStyle(.white)
            Text("Encrypted WireGuard and OpenVPN tunnels routing traffic directly to your private BIT OS cloud network (10.188.0.0/20).")
                .font(.footnote)
                .foregroundStyle(Color.white.opacity(0.7))
        }
    }

    private var vpnStatusCard: some View {
        let isConnected = (store.vpn?.status == "connected")
        let virtualIp = store.vpn?.virtualIp ?? "10.188.4.12"
        let ping = store.vpn?.pingMs ?? 18
        let proto = store.vpn?.protocol ?? "wireguard"

        return VStack(alignment: .leading, spacing: 18) {
            HStack {
                HStack(spacing: 8) {
                    Circle()
                        .fill(isConnected ? Color.emeraldGreen : Color.secondary)
                        .frame(width: 10, height: 10)
                        .shadow(color: isConnected ? Color.emeraldGreen : Color.clear, radius: 6)
                    Text(isConnected ? "CONNECTED" : "DISCONNECTED")
                        .font(.caption.weight(.heavy))
                        .foregroundStyle(isConnected ? Color.emeraldGreen : Color.secondary)
                }
                .padding(.horizontal, 12)
                .padding(.vertical, 6)
                .background(Color.white.opacity(0.06))
                .clipShape(Capsule())

                Spacer()

                Text("\(ping) ms latency")
                    .font(.caption.weight(.medium))
                    .foregroundStyle(Color.secondary)
            }

            Divider().overlay(Color.white.opacity(0.1))

            VStack(spacing: 12) {
                vpnMetricRow(label: "Assigned Virtual IP", value: "\(virtualIp) / 20")
                vpnMetricRow(label: "Mesh Subnet", value: "10.188.0.0/20")
                vpnMetricRow(label: "Gateway Region", value: "northamerica-northeast2")
                vpnMetricRow(label: "Kill Switch", value: "Active & Guarded", valueColor: Color.emeraldGreen)
            }

            Divider().overlay(Color.white.opacity(0.1))

            VStack(alignment: .leading, spacing: 10) {
                Text("Tunnel Protocol")
                    .font(.caption.weight(.bold))
                    .foregroundStyle(Color.white)

                HStack(spacing: 12) {
                    Button {
                        Task {
                            if let token = await auth.usableAccessToken() {
                                await store.setVPNProtocol(token: token, proto: "wireguard")
                            }
                        }
                    } label: {
                        HStack {
                            Image(systemName: proto == "wireguard" ? "checkmark.circle.fill" : "circle")
                            Text("WireGuard")
                        }
                        .font(.footnote.weight(.semibold))
                        .foregroundStyle(proto == "wireguard" ? Color.cyan : Color.white.opacity(0.7))
                        .padding(.horizontal, 14)
                        .padding(.vertical, 8)
                        .background(proto == "wireguard" ? Color.cyan.opacity(0.15) : Color.white.opacity(0.05))
                        .clipShape(RoundedRectangle(cornerRadius: 10))
                        .overlay(RoundedRectangle(cornerRadius: 10).stroke(proto == "wireguard" ? Color.cyan : Color.white.opacity(0.1), lineWidth: 1))
                    }
                    .buttonStyle(.plain)

                    Button {
                        Task {
                            if let token = await auth.usableAccessToken() {
                                await store.setVPNProtocol(token: token, proto: "openvpn")
                            }
                        }
                    } label: {
                        HStack {
                            Image(systemName: proto == "openvpn" ? "checkmark.circle.fill" : "circle")
                            Text("OpenVPN")
                        }
                        .font(.footnote.weight(.semibold))
                        .foregroundStyle(proto == "openvpn" ? Color.cyan : Color.white.opacity(0.7))
                        .padding(.horizontal, 14)
                        .padding(.vertical, 8)
                        .background(proto == "openvpn" ? Color.cyan.opacity(0.15) : Color.white.opacity(0.05))
                        .clipShape(RoundedRectangle(cornerRadius: 10))
                        .overlay(RoundedRectangle(cornerRadius: 10).stroke(proto == "openvpn" ? Color.cyan : Color.white.opacity(0.1), lineWidth: 1))
                    }
                    .buttonStyle(.plain)
                }
            }

            Button {
                Task {
                    if let token = await auth.usableAccessToken() {
                        await store.toggleVPN(token: token)
                    }
                }
            } label: {
                HStack {
                    Image(systemName: isConnected ? "stop.circle.fill" : "play.circle.fill")
                    Text(isConnected ? "Disconnect VPN Tunnel" : "Connect VPN Tunnel")
                }
                .font(.subheadline.weight(.bold))
                .foregroundStyle(isConnected ? Color.white : Color.black)
                .frame(maxWidth: .infinity)
                .padding(.vertical, 14)
                .background(isConnected ? Color.white.opacity(0.15) : Color.cyan)
                .clipShape(RoundedRectangle(cornerRadius: 12))
            }
            .buttonStyle(.plain)
            .disabled(store.isBusy)
        }
        .padding(20)
        .background(Color(red: 0.06, green: 0.09, blue: 0.16))
        .clipShape(RoundedRectangle(cornerRadius: 18))
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(Color.white.opacity(0.08), lineWidth: 1))
    }

    private func vpnMetricRow(label: String, value: String, valueColor: Color = .white) -> some View {
        HStack {
            Text(label)
                .font(.footnote)
                .foregroundStyle(Color.secondary)
            Spacer()
            Text(value)
                .font(.footnote.weight(.semibold))
                .foregroundStyle(valueColor)
        }
    }

    private var vpnDeviceSetupCard: some View {
        VStack(alignment: .leading, spacing: 14) {
            Text("DEVICE ONBOARDING")
                .font(.caption.weight(.heavy))
                .foregroundStyle(Color.cyan)

            Text("Connect any iOS, macOS, Windows or Linux client")
                .font(.subheadline.weight(.bold))
                .foregroundStyle(.white)

            VStack(alignment: .leading, spacing: 8) {
                Text("1. Install the official WireGuard or OpenVPN app on your device.")
                Text("2. The tunnel assigns you an isolated 10.188.4.x address.")
                Text("3. Access your BIT OS remote sessions without open firewall ports.")
            }
            .font(.footnote)
            .foregroundStyle(Color.white.opacity(0.75))
        }
        .padding(20)
        .background(Color(red: 0.06, green: 0.09, blue: 0.16))
        .clipShape(RoundedRectangle(cornerRadius: 18))
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(Color.white.opacity(0.08), lineWidth: 1))
    }

    private var jaguarBotTab: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 20) {
                    botHeaderBanner

                    if !auth.isSignedIn {
                        signInPromptCard
                    } else {
                        let bot = store.botAgent
                        let percent = bot?.batteryPercent ?? 85
                        let hours = bot?.batteryHoursRemaining ?? 72.4
                        let name = bot?.name ?? "Jaguar Automate"
                        let expr = bot?.batteryExpression ?? (percent > 60 ? "^ ‿ ^" : percent >= 25 ? "• ‿ •" : "> ﹏ <")

                        BatteryMascotView(
                            percent: percent,
                            hoursRemaining: hours,
                            botName: name,
                            expression: expr
                        )

                        botPowerControlsCard
                        botCatalogSection
                    }
                }
                .padding(20)
            }
            .background(Color(red: 0.031, green: 0.043, blue: 0.094).ignoresSafeArea())
            .navigationTitle("Buy a Bot: Jaguar Automate")
        }
    }

    private var botHeaderBanner: some View {
        VStack(alignment: .leading, spacing: 8) {
            HStack(spacing: 8) {
                Circle().fill(Color.purple).frame(width: 8, height: 8)
                Text("JAGUAR AUTOMATE · META APP")
                    .font(.caption.weight(.heavy))
                    .foregroundStyle(Color.purple)
                    .tracking(1.2)
            }
            Text("Jaguar Automate")
                .font(.title2.weight(.bold))
                .foregroundStyle(.white)
            Text("Autonomous AI meta app for user tax account setup, business tax registration (CRA, IRS, GST/HST), document OCR intake, bookkeeping ledger categorization, and compliance filings. Metered visually by real-time battery life.")
                .font(.footnote)
                .foregroundStyle(Color.white.opacity(0.7))
        }
    }

    private var botPowerControlsCard: some View {
        let currentMode = store.botAgent?.powerMode ?? "balanced"

        return VStack(alignment: .leading, spacing: 16) {
            Text("TAX AUTOMATION & USAGE CONTROLS")
                .font(.caption.weight(.heavy))
                .foregroundStyle(Color.purple)

            VStack(alignment: .leading, spacing: 10) {
                Text("Power Mode")
                    .font(.caption.weight(.bold))
                    .foregroundStyle(Color.white)

                HStack(spacing: 8) {
                    ForEach(["eco", "balanced", "turbo"], id: \.self) { mode in
                        Button {
                            Task {
                                if let token = await auth.usableAccessToken() {
                                    await store.setBotMode(token: token, mode: mode)
                                }
                            }
                        } label: {
                            Text(mode == "eco" ? "Eco (0.5x)" : mode == "balanced" ? "Balanced (1.0x)" : "Turbo (2.5x)")
                                .font(.caption.weight(.semibold))
                                .foregroundStyle(currentMode == mode ? Color.purple : Color.white.opacity(0.7))
                                .frame(maxWidth: .infinity)
                                .padding(.vertical, 8)
                                .background(currentMode == mode ? Color.purple.opacity(0.2) : Color.white.opacity(0.05))
                                .clipShape(RoundedRectangle(cornerRadius: 10))
                                .overlay(RoundedRectangle(cornerRadius: 10).stroke(currentMode == mode ? Color.purple : Color.white.opacity(0.1), lineWidth: 1))
                        }
                        .buttonStyle(.plain)
                    }
                }
            }

            Divider().overlay(Color.white.opacity(0.1))

            HStack(spacing: 12) {
                Button {
                    Task {
                        if let token = await auth.usableAccessToken() {
                            await store.drainBot(token: token, percent: 15)
                        }
                    }
                } label: {
                    HStack {
                        Image(systemName: "arrow.down.forward.and.arrow.up.backward")
                        Text("Run Tax Setup (-15%)")
                    }
                    .font(.footnote.weight(.semibold))
                    .foregroundStyle(Color.white)
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 12)
                    .background(Color.white.opacity(0.1))
                    .clipShape(RoundedRectangle(cornerRadius: 10))
                }
                .buttonStyle(.plain)

                Button {
                    Task {
                        if let token = await auth.usableAccessToken() {
                            await store.rechargeBot(token: token, hours: 100)
                        }
                    }
                } label: {
                    HStack {
                        Image(systemName: "bolt.fill")
                        Text("Recharge +100h")
                    }
                    .font(.footnote.weight(.bold))
                    .foregroundStyle(Color.black)
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 12)
                    .background(Color(red: 0.133, green: 0.773, blue: 0.369))
                    .clipShape(RoundedRectangle(cornerRadius: 10))
                }
                .buttonStyle(.plain)
            }
        }
        .padding(20)
        .background(Color(red: 0.06, green: 0.09, blue: 0.16))
        .clipShape(RoundedRectangle(cornerRadius: 18))
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(Color.white.opacity(0.08), lineWidth: 1))
    }

    private var botCatalogSection: some View {
        VStack(alignment: .leading, spacing: 16) {
            Text("BOT CATALOGUE: EXCLUSIVE META APP")
                .font(.caption.weight(.heavy))
                .foregroundStyle(Color.purple)

            jaguarAutomateMetaAppCard
        }
    }

    private var jaguarAutomateMetaAppCard: some View {
        VStack(alignment: .leading, spacing: 16) {
            HStack {
                VStack(alignment: .leading, spacing: 2) {
                    HStack(spacing: 8) {
                        Text("Jaguar Automate")
                            .font(.title3.weight(.bold))
                            .foregroundStyle(.white)
                        Text("META APP")
                            .font(.system(size: 9, weight: .black))
                            .foregroundStyle(.white)
                            .padding(.horizontal, 8)
                            .padding(.vertical, 3)
                            .background(Color.purple)
                            .clipShape(Capsule())
                    }
                    Text("$29/month or $0.12/hr · included with BIT OS Pro")
                        .font(.caption)
                        .foregroundStyle(Color.secondary)
                }
                Spacer()
                Text("350h Battery")
                    .font(.caption.weight(.bold))
                    .foregroundStyle(Color(red: 0.133, green: 0.773, blue: 0.369))
                    .padding(.horizontal, 10)
                    .padding(.vertical, 4)
                    .background(Color(red: 0.133, green: 0.773, blue: 0.369).opacity(0.15))
                    .clipShape(Capsule())
            }

            Text("End-to-end user tax account setup and compliance automation running as a native meta app inside your remote BIT OS desktop.")
                .font(.subheadline)
                .foregroundStyle(Color.white.opacity(0.85))

            VStack(alignment: .leading, spacing: 10) {
                taxFeatureBullet(icon: "building.columns.fill", title: "User Tax Account Setup", desc: "Automated registration and verification of CRA Business Numbers, GST/HST, IRS EINs, and sales tax IDs.")
                taxFeatureBullet(icon: "doc.text.viewfinder", title: "Automated Document OCR", desc: "Watches BIT OS folders for invoices, bank statements, T4/W-2/1099 slips, extracting itemized entries.")
                taxFeatureBullet(icon: "chart.bar.doc.horizontal.fill", title: "Intelligent Bookkeeping", desc: "Auto-categorizes deductible expenses, amortizes capital assets, and maintains double-entry ledgers.")
                taxFeatureBullet(icon: "lock.shield.fill", title: "Cryptographic Filing Prep", desc: "Pre-fills quarterly & annual tax returns, calculates liabilities, and outputs verified filing packages.")
            }
            .padding(.vertical, 4)

            Button {
                Task {
                    if let token = await auth.usableAccessToken() {
                        await store.deployBot(token: token, tier: "automate")
                    }
                }
            } label: {
                HStack {
                    Image(systemName: "sparkles")
                    Text("Deploy Jaguar Automate Meta App")
                }
                .font(.subheadline.weight(.bold))
                .foregroundStyle(.white)
                .frame(maxWidth: .infinity)
                .padding(.vertical, 14)
                .background(
                    LinearGradient(
                        colors: [Color.purple, Color.blue],
                        startPoint: .leading,
                        endPoint: .trailing
                    )
                )
                .clipShape(RoundedRectangle(cornerRadius: 12))
            }
            .buttonStyle(.plain)
            .disabled(store.isBusy)
        }
        .padding(20)
        .background(Color(red: 0.06, green: 0.09, blue: 0.16))
        .clipShape(RoundedRectangle(cornerRadius: 18))
        .overlay(RoundedRectangle(cornerRadius: 18).stroke(Color.purple, lineWidth: 1.5))
    }

    private func taxFeatureBullet(icon: String, title: String, desc: String) -> some View {
        HStack(alignment: .top, spacing: 12) {
            Image(systemName: icon)
                .font(.subheadline)
                .foregroundStyle(Color.cyan)
                .frame(width: 22)
            VStack(alignment: .leading, spacing: 2) {
                Text(title)
                    .font(.footnote.weight(.bold))
                    .foregroundStyle(.white)
                Text(desc)
                    .font(.caption)
                    .foregroundStyle(Color.secondary)
            }
        }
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
                            FlavourSelectionCard(
                                flavour: flavour,
                                isSelected: store.selectedFlavour == flavour.id,
                                isDisabled: store.isConfigurationLocked,
                                onSelect: {
                                    store.selectedFlavour = flavour.id
                                }
                            )
                        }
                    }

                    VStack(alignment: .leading, spacing: 10) {
                        Text("02 · CHOOSE MACHINE PROFILE")
                            .font(.caption.weight(.heavy))
                            .tracking(1.5)
                            .foregroundStyle(.cyan)
                        ForEach(BITMachineProfile.defaults) { profile in
                            MachineProfileCard(
                                profile: profile,
                                isSelected: store.selectedPlan == profile.id,
                                isDisabled: store.isConfigurationLocked,
                                onSelect: {
                                    store.selectedPlan = profile.id
                                }
                            )
                        }
                    }

                    VStack(alignment: .leading, spacing: 10) {
                        Text("03 · CHOOSE WORK MODE")
                            .font(.caption.weight(.heavy))
                            .tracking(1.5)
                            .foregroundStyle(.cyan)
                        ForEach(BITWorkMode.all) { mode in
                            WorkModeCard(
                                mode: mode,
                                isSelected: store.selectedWorkMode == mode.id,
                                isDisabled: store.isConfigurationLocked,
                                onSelect: {
                                    store.selectedWorkMode = mode.id
                                }
                            )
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
                            .foregroundStyle((store.isConfigurationLocked || store.isConfigurationUnchanged) ? Color.secondary : Color.black)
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

struct QuickFlavourPill: View {
    let flavour: BITFlavour
    let isSelected: Bool
    let onSelect: () -> Void

    var body: some View {
        Button(action: onSelect) {
            VStack(alignment: .leading, spacing: 4) {
                Text("\(flavour.icon) \(flavour.id)")
                    .font(.subheadline.weight(.bold))
                    .foregroundStyle(isSelected ? Color.black : Color.white)
                Text(flavour.tagline)
                    .font(.caption2)
                    .foregroundStyle(isSelected ? Color.black.opacity(0.75) : Color.secondary)
            }
            .padding(.horizontal, 14)
            .padding(.vertical, 10)
            .background(isSelected ? Color.cyan : Color.white.opacity(0.06))
            .clipShape(RoundedRectangle(cornerRadius: 12))
        }
        .buttonStyle(.plain)
    }
}

struct FlavourSelectionCard: View {
    let flavour: BITFlavour
    let isSelected: Bool
    let isDisabled: Bool
    let onSelect: () -> Void

    var body: some View {
        Button(action: onSelect) {
            HStack(spacing: 14) {
                Text(flavour.icon)
                    .font(.title2)
                    .frame(width: 36, height: 36)
                    .background(isSelected ? Color.cyan : Color.white.opacity(0.08))
                    .foregroundStyle(isSelected ? Color.black : Color.cyan)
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
        .disabled(isDisabled)
    }
}

struct MachineProfileCard: View {
    let profile: BITMachineProfile
    let isSelected: Bool
    let isDisabled: Bool
    let onSelect: () -> Void

    var body: some View {
        Button(action: onSelect) {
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
        .disabled(isDisabled)
    }
}

struct WorkModeCard: View {
    let mode: BITWorkMode
    let isSelected: Bool
    let isDisabled: Bool
    let onSelect: () -> Void

    var body: some View {
        Button(action: onSelect) {
            HStack(spacing: 12) {
                Image(systemName: mode.icon)
                    .foregroundStyle(isSelected ? Color.cyan : Color.secondary)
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
        .disabled(isDisabled)
    }
}

extension Color {
    static let emeraldGreen = Color(red: 0.063, green: 0.725, blue: 0.506)
}

struct BatteryMascotView: View {
    let percent: Int
    let hoursRemaining: Double
    let botName: String
    let expression: String

    private var batteryColor: Color {
        if percent > 60 {
            return Color(red: 0.133, green: 0.773, blue: 0.369) // Emerald Green
        } else if percent >= 25 {
            return Color(red: 0.961, green: 0.620, blue: 0.043) // Amber Gold
        } else {
            return Color(red: 0.937, green: 0.267, blue: 0.267) // Crimson Red
        }
    }

    private var moodStatus: String {
        if percent > 60 {
            return "Status: Energetic & Ready"
        } else if percent >= 25 {
            return "Status: Active Processing"
        } else {
            return "Status: Battery Depleted - Needs Recharge!"
        }
    }

    var body: some View {
        VStack(spacing: 16) {
            // Battery Mascot Character
            VStack(spacing: 0) {
                // Battery Anode Cap
                RoundedRectangle(cornerRadius: 4)
                    .fill(
                        LinearGradient(
                            colors: [Color(white: 0.7), Color(white: 0.9), Color(white: 0.7)],
                            startPoint: .leading,
                            endPoint: .trailing
                        )
                    )
                    .frame(width: 40, height: 12)
                    .overlay(
                        RoundedRectangle(cornerRadius: 4)
                            .stroke(Color(white: 0.4), lineWidth: 1.5)
                    )

                // Battery Body Casing
                ZStack(alignment: .bottom) {
                    RoundedRectangle(cornerRadius: 18)
                        .fill(Color(red: 0.05, green: 0.08, blue: 0.15))
                        .overlay(
                            RoundedRectangle(cornerRadius: 18)
                                .stroke(Color(white: 0.25), lineWidth: 3)
                        )

                    // Fluid Fill (Draining visually with batteryColor transition)
                    let fillRatio = CGFloat(max(5, min(100, percent))) / 100.0
                    GeometryReader { geo in
                        VStack {
                            Spacer()
                            RoundedRectangle(cornerRadius: 15)
                                .fill(
                                    LinearGradient(
                                        colors: [batteryColor.opacity(0.85), batteryColor],
                                        startPoint: .top,
                                        endPoint: .bottom
                                    )
                                )
                                .frame(height: geo.size.height * fillRatio)
                                .shadow(color: batteryColor.opacity(0.7), radius: 12)
                        }
                    }

                    // Mascot Face overlay
                    VStack(spacing: 6) {
                        Text(expression)
                            .font(.system(size: 26, weight: .black, design: .rounded))
                            .foregroundColor(.white)
                            .shadow(color: .black.opacity(0.8), radius: 4, x: 0, y: 2)

                        Image(systemName: "bolt.fill")
                            .font(.system(size: 26))
                            .foregroundColor(Color(red: 1.0, green: 0.9, blue: 0.2))
                            .shadow(color: Color.yellow.opacity(0.8), radius: 8)

                        Text("\(percent)%")
                            .font(.system(size: 16, weight: .bold, design: .monospaced))
                            .foregroundColor(.white)
                            .shadow(color: .black.opacity(0.8), radius: 4, x: 0, y: 2)
                    }
                    .frame(maxWidth: .infinity, maxHeight: .infinity)
                }
                .frame(width: 130, height: 180)
            }

            // Mascot Name & Mood Info
            VStack(spacing: 6) {
                Text(botName)
                    .font(.title3.bold())
                    .foregroundColor(.white)

                Text(moodStatus)
                    .font(.caption.weight(.medium))
                    .foregroundColor(batteryColor)

                Text(String(format: "%.1f hours remaining", hoursRemaining))
                    .font(.caption2.bold())
                    .foregroundColor(Color(white: 0.8))
                    .padding(.horizontal, 12)
                    .padding(.vertical, 4)
                    .background(Color(white: 0.15))
                    .clipShape(Capsule())
            }
        }
        .padding(20)
        .frame(maxWidth: .infinity)
        .background(
            LinearGradient(
                colors: [Color(red: 0.04, green: 0.07, blue: 0.13), Color(red: 0.08, green: 0.12, blue: 0.22)],
                startPoint: .top,
                endPoint: .bottom
            )
        )
        .cornerRadius(18)
        .overlay(
            RoundedRectangle(cornerRadius: 18)
                .stroke(batteryColor.opacity(0.3), lineWidth: 1.5)
        )
    }
}

