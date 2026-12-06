import CoreImage.CIFilterBuiltins
import SwiftUI
import UIKit

struct KeypadKey: Identifiable, Hashable {
    var id: String { digit }
    let digit: String
    let letters: String
}

struct RootView: View {
    @EnvironmentObject var auth: BeyondPhoneAuth
    @EnvironmentObject var store: BeyondPhoneStore

    @State private var selectedTab: Int = 0
    @State private var dialDigits: String = ""
    @State private var selectedCallerE164: String = ""
    @State private var showInCallKeypad = false

    // Sheets
    @State private var showNewSmsSheet = false
    @State private var showProvisionLineSheet = false
    @State private var showOrderEsimSheet = false

    private let keypadRows: [[KeypadKey]] = [
        [KeypadKey(digit: "1", letters: "VOIP"), KeypadKey(digit: "2", letters: "ABC"), KeypadKey(digit: "3", letters: "DEF")],
        [KeypadKey(digit: "4", letters: "GHI"),  KeypadKey(digit: "5", letters: "JKL"), KeypadKey(digit: "6", letters: "MNO")],
        [KeypadKey(digit: "7", letters: "PQRS"), KeypadKey(digit: "8", letters: "TUV"), KeypadKey(digit: "9", letters: "WXYZ")],
        [KeypadKey(digit: "*", letters: "EXT"),  KeypadKey(digit: "0", letters: "+"),   KeypadKey(digit: "#", letters: "SEND")]
    ]

    private var activeCallerNumber: String {
        if !selectedCallerE164.isEmpty,
           store.numbers.contains(where: { $0.e164_number == selectedCallerE164 && !$0.isPendingPort }) {
            return selectedCallerE164
        }
        return store.numbers.first(where: { $0.is_primary && !$0.isPendingPort })?.e164_number
            ?? store.numbers.first(where: { !$0.isPendingPort })?.e164_number
            ?? "+12364820613"
    }

    var body: some View {
        TabView(selection: $selectedTab) {
            softphoneTab
                .tabItem {
                    Label("Keypad", systemImage: "phone.fill")
                }
                .tag(0)

            messagesTab
                .tabItem {
                    Label("Messages", systemImage: "message.fill")
                }
                .tag(1)

            numbersTab
                .tabItem {
                    Label("Lines", systemImage: "number.square.fill")
                }
                .tag(2)

            esimTab
                .tabItem {
                    Label("Cellular Data", systemImage: "simcard.2.fill")
                }
                .tag(3)

            recentsTab
                .tabItem {
                    Label("Recents", systemImage: "clock.arrow.circlepath")
                }
                .tag(4)
        }
        .tint(.cyan)
        .preferredColorScheme(.dark)
        .sheet(isPresented: $showNewSmsSheet) {
            NewSmsSheetView(defaultFromLine: activeCallerNumber)
                .environmentObject(auth)
                .environmentObject(store)
        }
        .sheet(isPresented: $showProvisionLineSheet) {
            ProvisionLineSheetView()
                .environmentObject(auth)
                .environmentObject(store)
        }
        .sheet(isPresented: $showOrderEsimSheet) {
            OrderEsimSheetView(defaultLinkedLine: activeCallerNumber)
                .environmentObject(auth)
                .environmentObject(store)
        }
        .sheet(isPresented: $showInCallKeypad) {
            inCallKeypadSheet
        }
        .onChange(of: store.activeCall?.status) { _, status in
            if status != "in_progress" {
                showInCallKeypad = false
            }
        }
    }

    // MARK: - Voice / Keypad Tab
    private var softphoneTab: some View {
        NavigationStack {
            VStack(spacing: 8) {
                compactGatewayHeader

                if let call = store.activeCall {
                    Spacer(minLength: 8)
                    activeCallFullScreen(call)
                    Spacer(minLength: 8)
                } else {
                    if let ringing = store.incomingCall {
                        incomingCallCard(ringing)
                    }

                    Spacer(minLength: 4)

                    // Dial Display & Caller ID
                    VStack(spacing: 4) {
                        if !store.numbers.isEmpty {
                            callerIdPickerPill
                        }

                        Text(dialDigits.isEmpty ? "Enter Number or EXT" : dialDigits)
                            .font(.system(size: 32, weight: .bold, design: .rounded))
                            .foregroundStyle(dialDigits.isEmpty ? .secondary : .primary)
                            .lineLimit(1)
                            .minimumScaleFactor(0.55)
                            .frame(height: 40)

                        Text("Beyond West Gateway (CAN/US West): +1 (236) 482-0613")
                            .font(.caption2)
                            .foregroundStyle(.secondary)
                    }

                    Spacer(minLength: 6)

                    // 12-Key DTMF Pad (Optimized 64x64 buttons for native iPhone fit)
                    VStack(spacing: 8) {
                        ForEach(keypadRows, id: \.self) { row in
                            HStack(spacing: 20) {
                                ForEach(row) { key in
                                    Button {
                                        store.playKeypadTone(key.digit)
                                        dialDigits.append(key.digit)
                                    } label: {
                                        VStack(spacing: 1) {
                                            Text(key.digit)
                                                .font(.system(size: 26, weight: .semibold, design: .rounded))
                                            Text(key.letters)
                                                .font(.system(size: 8, weight: .bold))
                                                .foregroundStyle(.secondary)
                                        }
                                        .frame(width: 64, height: 64)
                                        .background(Color.white.opacity(0.12))
                                        .clipShape(Circle())
                                    }
                                    .buttonStyle(.plain)
                                }
                            }
                        }
                    }

                    // Call Action Row (Always visible above tab bar)
                    HStack(spacing: 32) {
                        Button {
                            dialDigits = ""
                        } label: {
                            Text("Clear")
                                .font(.subheadline.bold())
                                .frame(width: 54, height: 54)
                                .foregroundStyle(dialDigits.isEmpty ? .clear : .secondary)
                        }
                        .disabled(dialDigits.isEmpty)

                        Button {
                            guard !dialDigits.isEmpty else { return }
                            let from = activeCallerNumber
                            let target = dialDigits
                            Task {
                                await store.placeCall(fromNumber: from, toNumber: target, auth: auth)
                            }
                        } label: {
                            Image(systemName: "phone.fill")
                                .font(.title2)
                                .foregroundStyle(.white)
                                .frame(width: 66, height: 66)
                                .background(
                                    LinearGradient(colors: [.green, .mint], startPoint: .topLeading, endPoint: .bottomTrailing)
                                )
                                .clipShape(Circle())
                                .shadow(color: .green.opacity(0.35), radius: 8, y: 3)
                        }

                        Button {
                            if !dialDigits.isEmpty {
                                dialDigits.removeLast()
                            }
                        } label: {
                            Image(systemName: "delete.left.fill")
                                .font(.title3)
                                .frame(width: 54, height: 54)
                                .foregroundStyle(dialDigits.isEmpty ? .clear : .secondary)
                        }
                        .disabled(dialDigits.isEmpty)
                    }
                    .padding(.top, 4)
                    .padding(.bottom, 6)
                }
            }
            .padding(.horizontal, 16)
            .padding(.top, 4)
            .navigationTitle("Beyond Phone")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarLeading) {
                    Menu {
                        Button {
                            store.playKeypadTone("0")
                            dialDigits = "0100"
                        } label: {
                            Label("Switchboard IVR (0100)", systemImage: "waveform")
                        }
                    } label: {
                        Image(systemName: "antenna.radiowaves.left.and.right")
                            .font(.subheadline)
                    }
                }
                ToolbarItem(placement: .topBarTrailing) {
                    Button {
                        Task { await store.refresh(auth: auth) }
                    } label: {
                        Image(systemName: "arrow.clockwise")
                    }
                }
            }
        }
    }

    private var compactGatewayHeader: some View {
        HStack(spacing: 8) {
            Circle()
                .fill(.green)
                .frame(width: 7, height: 7)
            Text(store.statusBanner)
                .font(.caption2)
                .foregroundStyle(.secondary)
                .lineLimit(2)
                .fixedSize(horizontal: false, vertical: true)
            Spacer()
            if auth.isSignedIn {
                Menu {
                    Text(auth.userName)
                    if !auth.userEmail.isEmpty {
                        Text(auth.userEmail)
                    }
                    Divider()
                    Button(role: .destructive) {
                        auth.signOut()
                        Task { await store.refresh(auth: auth) }
                    } label: {
                        Label("Sign Out", systemImage: "rectangle.portrait.and.arrow.right")
                    }
                } label: {
                    Label(auth.userName, systemImage: "person.crop.circle.badge.checkmark")
                        .font(.caption2.bold())
                        .lineLimit(1)
                }
                .buttonStyle(.bordered)
                .controlSize(.mini)
            } else {
                Button("Beyond ID") {
                    auth.signIn { _ in
                        await store.refresh(auth: auth)
                    }
                }
                .buttonStyle(.borderedProminent)
                .controlSize(.mini)
            }
        }
        .padding(.horizontal, 12)
        .padding(.vertical, 6)
        .background(Color.white.opacity(0.06))
        .clipShape(RoundedRectangle(cornerRadius: 10))
    }

    private var callerIdPickerPill: some View {
        HStack(spacing: 4) {
            Text("From:")
                .font(.caption2)
                .foregroundStyle(.secondary)
            Picker("Caller ID", selection: Binding(
                get: { activeCallerNumber },
                set: { selectedCallerE164 = $0 }
            )) {
                ForEach(store.numbers) { (num: VirtualPhoneNumber) in
                    Text("\(num.formatted_number) (\(num.label))")
                        .tag(num.e164_number)
                }
            }
            .pickerStyle(.menu)
            .tint(.cyan)
        }
        .font(.caption2.bold())
        .padding(.horizontal, 10)
        .padding(.vertical, 2)
        .background(Color.cyan.opacity(0.12))
        .clipShape(Capsule())
    }



    private func incomingCallCard(_ call: CallRecord) -> some View {
        VStack(spacing: 10) {
            HStack {
                Label("INCOMING CALL", systemImage: "phone.arrow.down.left.fill")
                    .font(.caption.bold())
                    .foregroundStyle(.green)
                Spacer()
                Text("EXT \(call.gateway_extension)")
                    .font(.caption2.bold())
                    .padding(.horizontal, 8)
                    .padding(.vertical, 3)
                    .background(Color.cyan.opacity(0.2))
                    .clipShape(Capsule())
            }
            Text(call.from_formatted)
                .font(.title3.bold())
            Text(call.notes)
                .font(.caption)
                .foregroundStyle(.secondary)
                .multilineTextAlignment(.center)

            HStack(spacing: 12) {
                Button {
                    Task { await store.answerIncomingCall(auth: auth) }
                } label: {
                    Label("Answer", systemImage: "phone.fill")
                        .frame(maxWidth: .infinity)
                }
                .buttonStyle(.borderedProminent)
                .tint(.green)

                Button(role: .destructive) {
                    Task { await store.declineIncomingCall(auth: auth) }
                } label: {
                    Label("Decline", systemImage: "phone.down.fill")
                        .frame(maxWidth: .infinity)
                }
                .buttonStyle(.borderedProminent)
            }
        }
        .padding()
        .background(Color.green.opacity(0.14))
        .clipShape(RoundedRectangle(cornerRadius: 16))
    }

    private func activeCallFullScreen(_ call: CallRecord) -> some View {
        let isRinging = call.status == "ringing"
        let pillTitle = isRinging ? "CAN WEST · BEYOND VANCOUVER GATEWAY" : "CAN WEST · CONNECTED"
        let pillColor: Color = isRinging ? .orange : .green
        let subtitle = isRinging ? "Ringing (CAN West Server)..." : store.formattedElapsed(store.callElapsedSeconds)

        return VStack(spacing: 18) {
            Text(pillTitle)
                .font(.caption.bold())
                .padding(.horizontal, 14)
                .padding(.vertical, 6)
                .background(pillColor.opacity(0.22))
                .foregroundStyle(pillColor)
                .clipShape(Capsule())

            VStack(spacing: 6) {
                Text(call.direction == "inbound" ? call.from_formatted : call.to_formatted)
                    .font(.system(size: 32, weight: .bold, design: .rounded))
                    .multilineTextAlignment(.center)

                Text("From: \(call.from_formatted)")
                    .font(.subheadline)
                    .foregroundStyle(.secondary)

                Text(subtitle)
                    .font(.system(.title3, design: .monospaced).bold())
                    .foregroundStyle(isRinging ? .orange : .cyan)
                    .padding(.top, 4)
            }

            Text(call.notes)
                .font(.caption)
                .foregroundStyle(.secondary)
                .multilineTextAlignment(.center)
                .padding(.horizontal, 8)

            if call.status == "in_progress" {
                Button {
                    showInCallKeypad = true
                } label: {
                    Label("Keypad", systemImage: "circle.grid.3x3.fill")
                        .font(.subheadline.bold())
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 10)
                }
                .buttonStyle(.bordered)
                .accessibilityHint("Open the keypad to send tones during this call")
            }

            HStack(spacing: 16) {
                Button {
                    store.toggleMute()
                } label: {
                    Label(store.isMuted ? "Unmute" : "Mute", systemImage: store.isMuted ? "mic.slash.fill" : "mic.fill")
                        .font(.subheadline.bold())
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 10)
                }
                .buttonStyle(.bordered)
                .tint(store.isMuted ? .orange : .white)

                Button {
                    store.toggleSpeaker()
                } label: {
                    Label(store.isSpeakerOn ? "Speaker" : "Earpiece", systemImage: store.isSpeakerOn ? "speaker.wave.3.fill" : "speaker.fill")
                        .font(.subheadline.bold())
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 10)
                }
                .buttonStyle(.bordered)
                .tint(store.isSpeakerOn ? .cyan : .white)
            }

            Button(role: .destructive) {
                Task { await store.endActiveCall(auth: auth) }
            } label: {
                Label("End Call", systemImage: "phone.down.fill")
                    .font(.headline)
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 10)
            }
            .buttonStyle(.borderedProminent)
            .tint(.red)
        }
        .padding(24)
        .background(Color.white.opacity(0.06))
        .clipShape(RoundedRectangle(cornerRadius: 24))
    }

    private var inCallKeypadSheet: some View {
        NavigationStack {
            VStack(spacing: 10) {
                Text("Tap a number to send a tone")
                    .font(.subheadline)
                    .foregroundStyle(.secondary)

                ForEach(keypadRows, id: \.self) { row in
                    HStack(spacing: 20) {
                        ForEach(row) { key in
                            Button {
                                store.playKeypadTone(key.digit)
                            } label: {
                                VStack(spacing: 1) {
                                    Text(key.digit)
                                        .font(.system(size: 26, weight: .semibold, design: .rounded))
                                    Text(key.letters)
                                        .font(.system(size: 8, weight: .bold))
                                        .foregroundStyle(.secondary)
                                }
                                .frame(width: 64, height: 64)
                                .background(Color.white.opacity(0.12))
                                .clipShape(Circle())
                                .contentShape(Circle())
                            }
                            .buttonStyle(.plain)
                            .accessibilityLabel(key.digit)
                            .accessibilityHint("Send this tone during the call")
                        }
                    }
                }
            }
            .frame(maxWidth: .infinity, maxHeight: .infinity)
            .padding(.vertical, 12)
            .navigationTitle("In-call Keypad")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    Button("Done") {
                        showInCallKeypad = false
                    }
                }
            }
        }
        .presentationDetents([.large])
        .presentationDragIndicator(.visible)
    }

    // MARK: - SMS Messages Tab
    private var messagesTab: some View {
        NavigationStack {
            Group {
                if store.smsThreads.isEmpty {
                    ContentUnavailableView(
                        "No Conversations Yet",
                        systemImage: "bubble.left.and.bubble.right.fill",
                        description: Text("Tap the compose icon to text a phone number or an active Beyond extension.")
                    )
                } else {
                    List(store.smsThreads) { (thread: SmsThreadItem) in
                        NavigationLink {
                            SmsConversationView(thread: thread)
                        } label: {
                            VStack(alignment: .leading, spacing: 6) {
                                HStack {
                                    Text(thread.peer_formatted)
                                        .font(.headline)
                                    Spacer()
                                    Text(thread.updated_at)
                                        .font(.caption2)
                                        .foregroundStyle(.secondary)
                                }
                                Text(thread.last_message)
                                    .font(.subheadline)
                                    .foregroundStyle(.secondary)
                                    .lineLimit(2)
                                HStack(spacing: 6) {
                                    Text("Line: \(thread.my_line_formatted)")
                                    if !thread.my_extension.isEmpty {
                                        Text("· EXT \(thread.my_extension)")
                                    }
                                }
                                .font(.caption2.bold())
                                .foregroundStyle(.cyan)
                            }
                            .padding(.vertical, 4)
                        }
                    }
                }
            }
            .navigationTitle("Messages")
            .toolbar {
                ToolbarItem(placement: .topBarLeading) {
                    Button {
                        Task { await store.refreshSms(auth: auth) }
                    } label: {
                        Image(systemName: "arrow.clockwise")
                    }
                }
                ToolbarItem(placement: .topBarTrailing) {
                    Button {
                        showNewSmsSheet = true
                    } label: {
                        Image(systemName: "square.and.pencil")
                    }
                }
            }
        }
    }

    // MARK: - Virtual Lines Tab
    private var numbersTab: some View {
        NavigationStack {
            List {
                Section("Head Office & Auto-Attendant") {
                    VStack(alignment: .leading, spacing: 8) {
                        HStack {
                            VStack(alignment: .leading, spacing: 2) {
                                Text("+1 (236) 482-0613")
                                    .font(.title3.bold())
                                Text("Beyond West Gateway · Main Switchboard Line")
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                            Spacer()
                            Text("LIVE")
                                .font(.caption2.bold())
                                .padding(.horizontal, 8)
                                .padding(.vertical, 4)
                                .background(Color.green.opacity(0.2))
                                .foregroundStyle(.green)
                                .clipShape(Capsule())
                        }
                        Text("Inbound callers hear: 'For Customer Service, press 1. For Technical Support, press 2. Or enter your party's 4-digit extension.'")
                            .font(.caption2)
                            .foregroundStyle(.secondary)

                        HStack(spacing: 12) {
                            Button {
                                dialDigits = "8337770504"
                                selectedTab = 0
                            } label: {
                                Label("Dial Toll-Free", systemImage: "phone.badge.waveform.fill")
                                    .font(.caption.bold())
                            }
                            .buttonStyle(.borderedProminent)
                            .tint(.green)

                            if store.isAdmin {
                                Button {
                                    Task {
                                        await store.simulateIncomingCall(auth: auth)
                                        selectedTab = 0
                                    }
                                } label: {
                                    Label("Simulate Call", systemImage: "bell.and.waves.left.and.right.fill")
                                        .font(.caption.bold())
                                }
                                .buttonStyle(.bordered)
                                .tint(.cyan)
                            }
                        }
                        .padding(.top, 2)
                    }
                    .padding(.vertical, 4)
                }

                Section("Your Virtual Numbers & Extensions") {
                    ForEach(store.numbers) { (num: VirtualPhoneNumber) in
                        VStack(alignment: .leading, spacing: 6) {
                            HStack {
                                Text(num.formatted_number)
                                    .font(.headline)
                                if num.is_primary {
                                    Text("PRIMARY")
                                        .font(.system(size: 9, weight: .bold))
                                        .padding(.horizontal, 6)
                                        .padding(.vertical, 2)
                                        .background(Color.green.opacity(0.22))
                                        .foregroundStyle(.green)
                                        .clipShape(Capsule())
                                }
                                Spacer()
                                Text("EXT \(num.ext)")
                                    .font(.caption.bold())
                                    .padding(.horizontal, 8)
                                    .padding(.vertical, 3)
                                    .background(Color.cyan.opacity(0.2))
                                    .foregroundStyle(.cyan)
                                    .clipShape(Capsule())
                            }
                            HStack {
                                Text("\(num.label) · \(num.line_type.capitalized)")
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                                Spacer()
                                if !num.is_primary {
                                    Button("Make Primary") {
                                        Task { await store.setPrimaryNumber(numberId: num.id, auth: auth) }
                                    }
                                    .font(.caption2.bold())
                                    .buttonStyle(.bordered)
                                    .controlSize(.mini)
                                }
                            }
                        }
                        .padding(.vertical, 4)
                        .swipeActions(edge: .trailing, allowsFullSwipe: false) {
                            if store.numbers.count > 1 {
                                Button(role: .destructive) {
                                    Task { await store.releaseNumber(numberId: num.id, auth: auth) }
                                } label: {
                                    Label("Release", systemImage: "trash")
                                }
                            }
                        }
                    }
                }
            }
            .navigationTitle("Your Lines")
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    Button {
                        showProvisionLineSheet = true
                    } label: {
                        Label("Add Line", systemImage: "plus")
                    }
                }
            }
        }
    }

    // MARK: - MegaEsim Cellular Data Tab
    private var esimTab: some View {
        NavigationStack {
            List {
                Section("Active MegaEsim Data Profiles") {
                    ForEach(store.esims) { (sim: EsimProfile) in
                        VStack(alignment: .leading, spacing: 10) {
                            HStack {
                                Text(sim.plan_name)
                                    .font(.headline)
                                Spacer()
                                Text("\(Int(sim.data_gb)) GB")
                                    .font(.caption.bold())
                                    .padding(.horizontal, 8)
                                    .padding(.vertical, 4)
                                    .background(Color.blue.opacity(0.25))
                                    .foregroundStyle(.cyan)
                                    .clipShape(Capsule())
                            }

                            Text("\(sim.region) · \(sim.validity_days) Days")
                                .font(.caption)
                                .foregroundStyle(.secondary)

                            let used = sim.data_used_gb ?? 0.05
                            ProgressView(value: min(used, sim.data_gb), total: max(sim.data_gb, 1.0))
                                .tint(.cyan)
                            Text(String(format: "%.2f GB used of %.0f GB · Order %@", used, sim.data_gb, sim.order_id))
                                .font(.caption2)
                                .foregroundStyle(.secondary)

                            Text("ICCID: \(sim.iccid)")
                                .font(.system(.caption2, design: .monospaced))
                                .foregroundStyle(.secondary)

                            if !sim.lpa_code.isEmpty {
                                HStack(spacing: 14) {
                                    QrCodeImageView(payload: sim.lpa_code)
                                        .frame(width: 92, height: 92)
                                        .padding(6)
                                        .background(Color.white)
                                        .clipShape(RoundedRectangle(cornerRadius: 10))

                                    VStack(alignment: .leading, spacing: 6) {
                                        Text("iPhone Cellular eSIM Setup")
                                            .font(.caption.bold())
                                        Text("Settings → Cellular → Add eSIM → Scan QR or paste LPA activation code.")
                                            .font(.caption2)
                                            .foregroundStyle(.secondary)
                                        Button {
                                            UIPasteboard.general.string = sim.lpa_code
                                            store.statusBanner = "Copied eSIM LPA activation code!"
                                        } label: {
                                            Label("Copy LPA Code", systemImage: "doc.on.doc")
                                                .font(.caption2.bold())
                                        }
                                        .buttonStyle(.bordered)
                                        .controlSize(.small)
                                    }
                                }
                                .padding(.top, 4)
                            }
                        }
                        .padding(.vertical, 6)
                    }
                }
            }
            .navigationTitle("Cellular Data")
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    Button {
                        showOrderEsimSheet = true
                    } label: {
                        Label("Add eSIM", systemImage: "plus")
                    }
                }
            }
        }
    }

    // MARK: - Recents / Call History Tab
    private var recentsTab: some View {
        NavigationStack {
            Group {
                if store.callHistory.isEmpty {
                    ContentUnavailableView(
                        "No Recent Calls",
                        systemImage: "clock.arrow.circlepath",
                        description: Text("Your inbound and outbound WebRTC and Beyond Gateway calls appear here.")
                    )
                } else {
                    List(store.callHistory) { (call: CallRecord) in
                        Button {
                            let peer = call.direction == "inbound" ? call.from_number : call.to_number
                            dialDigits = peer
                            selectedTab = 0
                        } label: {
                            HStack(spacing: 12) {
                                Image(systemName: call.direction == "inbound" ? "phone.arrow.down.left.fill" : "phone.arrow.up.right.fill")
                                    .foregroundStyle(call.status == "missed" ? .red : .cyan)
                                    .font(.subheadline)

                                VStack(alignment: .leading, spacing: 4) {
                                    HStack {
                                        Text(call.direction == "inbound" ? call.from_formatted : call.to_formatted)
                                            .font(.headline)
                                            .foregroundStyle(.primary)
                                        Spacer()
                                        Text(call.status.uppercased())
                                            .font(.caption2.bold())
                                            .foregroundStyle(call.status == "completed" ? .green : (call.status == "missed" ? .red : .orange))
                                    }
                                    Text(call.notes)
                                        .font(.caption)
                                        .foregroundStyle(.secondary)
                                        .lineLimit(2)
                                    if let dur = call.duration_seconds, dur > 0 {
                                        Text("Duration: \(store.formattedElapsed(dur)) · EXT \(call.gateway_extension)")
                                            .font(.caption2)
                                            .foregroundStyle(.secondary)
                                    }
                                }
                            }
                            .padding(.vertical, 2)
                        }
                    }
                }
            }
            .navigationTitle("Recents")
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    Button {
                        Task { await store.refresh(auth: auth) }
                    } label: {
                        Image(systemName: "arrow.clockwise")
                    }
                }
            }
        }
    }
}

// MARK: - SMS Thread Chat View
struct SmsConversationView: View {
    @EnvironmentObject var auth: BeyondPhoneAuth
    @EnvironmentObject var store: BeyondPhoneStore
    let thread: SmsThreadItem

    @State private var replyText: String = ""
    @State private var isSending = false
    @State private var sendError: String?

    var body: some View {
        VStack(spacing: 0) {
            ScrollViewReader { proxy in
                ScrollView {
                    LazyVStack(spacing: 10) {
                        let items = store.messages(for: thread.thread_key)
                        ForEach(items) { (msg: SmsMessageItem) in
                            let outbound = msg.direction == "outbound"
                            HStack {
                                if outbound { Spacer(minLength: 48) }
                                VStack(alignment: outbound ? .trailing : .leading, spacing: 4) {
                                    Text(msg.body)
                                        .font(.body)
                                        .padding(.horizontal, 14)
                                        .padding(.vertical, 10)
                                        .background(outbound ? Color.cyan.opacity(0.28) : Color.white.opacity(0.10))
                                        .foregroundStyle(.white)
                                        .clipShape(RoundedRectangle(cornerRadius: 16))
                                    Text("\(msg.created_at) · \(msg.routing_mode.replacingOccurrences(of: "_", with: " "))")
                                        .font(.system(size: 10))
                                        .foregroundStyle(.secondary)
                                }
                                if !outbound { Spacer(minLength: 48) }
                            }
                            .id(msg.id)
                        }
                    }
                    .padding()
                }
                .onAppear {
                    if let lastId = store.messages(for: thread.thread_key).last?.id {
                        proxy.scrollTo(lastId, anchor: .bottom)
                    }
                }
            }

            Divider()

            HStack(spacing: 10) {
                TextField("Message \(thread.peer_formatted)...", text: $replyText, axis: .vertical)
                    .textFieldStyle(.roundedBorder)
                    .lineLimit(1...4)
                    .disabled(isSending)

                Button {
                    let body = replyText.trimmingCharacters(in: .whitespacesAndNewlines)
                    guard !body.isEmpty, !isSending else { return }
                    isSending = true
                    Task {
                        sendError = await store.sendSms(
                            fromNumber: thread.my_line,
                            toNumber: thread.peer_number,
                            body: body,
                            auth: auth
                        )
                        if sendError == nil {
                            replyText = ""
                        }
                        isSending = false
                    }
                } label: {
                    Image(systemName: "arrow.up.circle.fill")
                        .font(.title2)
                        .foregroundStyle(replyText.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty ? .gray : .cyan)
                }
                .disabled(replyText.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty || isSending)
            }
            .padding(12)
            .background(Color.white.opacity(0.05))
        }
        .navigationTitle(thread.peer_formatted)
        .navigationBarTitleDisplayMode(.inline)
        .alert("SMS Send Failed", isPresented: Binding(
            get: { sendError != nil },
            set: { if !$0 { sendError = nil } }
        )) {
            Button("OK", role: .cancel) {}
        } message: {
            Text(sendError ?? "")
        }
    }
}

// MARK: - New SMS Sheet
struct NewSmsSheetView: View {
    @EnvironmentObject var auth: BeyondPhoneAuth
    @EnvironmentObject var store: BeyondPhoneStore
    @Environment(\.dismiss) private var dismiss

    let defaultFromLine: String
    @State private var fromLine: String = ""
    @State private var toRecipient: String = ""
    @State private var messageBody: String = ""
    @State private var isSending = false
    @State private var sendError: String?

    private var recipient: String { toRecipient.trimmingCharacters(in: .whitespacesAndNewlines) }
    private var bodyToSend: String { messageBody.trimmingCharacters(in: .whitespacesAndNewlines) }
    private var canSend: Bool {
        !isSending && !recipient.isEmpty && !bodyToSend.isEmpty
            && store.numbers.contains(where: { $0.e164_number == fromLine && !$0.isPendingPort })
    }

    var body: some View {
        NavigationStack {
            Form {
                Section("Send From Virtual Line") {
                    Picker("My Line", selection: $fromLine) {
                        ForEach(store.numbers.filter { !$0.isPendingPort }) { (num: VirtualPhoneNumber) in
                            Text("\(num.formatted_number) (EXT \(num.ext))")
                                .tag(num.e164_number)
                        }
                    }
                }

                Section("Recipient") {
                    TextField("Phone number or 4-digit extension", text: $toRecipient)
                        .keyboardType(.numbersAndPunctuation)
                }

                Section("Message") {
                    TextField("Write your text message...", text: $messageBody, axis: .vertical)
                        .lineLimit(3...6)
                }
            }
            .disabled(isSending)
            .navigationTitle("New SMS")
            .navigationBarTitleDisplayMode(.inline)
            .interactiveDismissDisabled(isSending)
            .onChange(of: store.numbers, initial: true) {
                let availableLines = store.numbers.filter { !$0.isPendingPort }
                guard !availableLines.contains(where: { $0.e164_number == fromLine }) else { return }
                fromLine = availableLines.first(where: { $0.e164_number == defaultFromLine })?.e164_number
                    ?? availableLines.first?.e164_number ?? ""
            }
            .alert("SMS Send Failed", isPresented: Binding(
                get: { sendError != nil },
                set: { if !$0 { sendError = nil } }
            )) {
                Button("OK", role: .cancel) {}
            } message: {
                Text(sendError ?? "")
            }
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel") { dismiss() }
                        .disabled(isSending)
                }
                ToolbarItem(placement: .confirmationAction) {
                    Button("Send") {
                        guard canSend else { return }
                        isSending = true
                        Task {
                            sendError = await store.sendSms(fromNumber: fromLine, toNumber: recipient, body: bodyToSend, auth: auth)
                            isSending = false
                            if sendError == nil {
                                dismiss()
                            }
                        }
                    }
                    .disabled(!canSend)
                }
            }
        }
    }
}

// MARK: - Provision Virtual Line Sheet
struct ProvisionLineSheetView: View {
    @EnvironmentObject var auth: BeyondPhoneAuth
    @EnvironmentObject var store: BeyondPhoneStore
    @Environment(\.dismiss) private var dismiss

    @State private var countryCode = "CA"
    @State private var areaCode = "236"
    @State private var label = "BC Direct Line"
    @State private var lineType = "standard"
    @State private var customExt = ""
    @State private var isCreating = false

    private let areaCodesByCountry: [String: [String]] = [
        "CA": ["604", "236", "613", "250", "778", "416", "514", "403"],
        "US": ["833", "310", "212", "415", "305"]
    ]
    private var availableAreaCodes: [String] { areaCodesByCountry[countryCode] ?? [] }
    private let lineTypes = ["standard", "business", "disposable"]

    var body: some View {
        NavigationStack {
            Form {
                Section("Region & Area Code") {
                    Picker("Country", selection: $countryCode) {
                        Text("Canada").tag("CA")
                        Text("United States").tag("US")
                    }
                    Picker("Area Code", selection: $areaCode) {
                        ForEach(availableAreaCodes, id: \.self) { code in
                            Text("+1 (\(code))").tag(code)
                        }
                    }
                }

                Section("Line Identity") {
                    TextField("Line Label (e.g. Primary Mobile, Sales)", text: $label)
                    Picker("Line Type", selection: $lineType) {
                        ForEach(lineTypes, id: \.self) { t in
                            Text(t.capitalized).tag(t)
                        }
                    }
                }

                Section("Custom 4-Digit Gateway Extension (Optional)") {
                    TextField("e.g. 7810 (leave blank for random)", text: $customExt)
                        .keyboardType(.numberPad)
                }
            }
            .onChange(of: countryCode) { _, newCountry in
                areaCode = areaCodesByCountry[newCountry]?.first ?? "236"
            }
            .navigationTitle("New Virtual Line")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel") { dismiss() }
                }
                ToolbarItem(placement: .confirmationAction) {
                    Button("Generate") {
                        isCreating = true
                        let cleanExt = String(customExt.filter(\.isNumber).prefix(4))
                        Task {
                            await store.provisionNumber(
                                areaCode: areaCode,
                                label: label.isEmpty ? "Virtual Line" : label,
                                lineType: lineType,
                                ext: cleanExt,
                                auth: auth
                            )
                            isCreating = false
                            dismiss()
                        }
                    }
                    .disabled(isCreating)
                }
            }
        }
    }
}

// MARK: - Order eSIM Sheet
struct OrderEsimSheetView: View {
    @EnvironmentObject var auth: BeyondPhoneAuth
    @EnvironmentObject var store: BeyondPhoneStore
    @Environment(\.dismiss) private var dismiss

    let defaultLinkedLine: String
    @State private var planCode = "mx_ca_10gb_30d"
    @State private var linkedLine = ""
    @State private var isOrdering = false

    var body: some View {
        NavigationStack {
            Form {
                Section("MegaEsim Data Plan") {
                    Picker("Plan", selection: $planCode) {
                        ForEach(store.esimCatalogue) { (plan: EsimPlanOption) in
                            Text("\(plan.name) (\(Int(plan.data_gb)) GB / \(plan.validity_days)d)")
                                .tag(plan.plan_code)
                        }
                    }
                }

                Section("Link to Virtual Number") {
                    Picker("Virtual Line", selection: $linkedLine) {
                        ForEach(store.numbers) { (num: VirtualPhoneNumber) in
                            Text("\(num.formatted_number) · EXT \(num.ext)")
                                .tag(num.e164_number)
                        }
                    }
                }
            }
            .navigationTitle("Activate eSIM Data")
            .navigationBarTitleDisplayMode(.inline)
            .onAppear {
                linkedLine = defaultLinkedLine
                if let firstPlan = store.esimCatalogue.first?.plan_code {
                    planCode = firstPlan
                }
            }
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel") { dismiss() }
                }
                ToolbarItem(placement: .confirmationAction) {
                    Button("Issue eSIM") {
                        isOrdering = true
                        Task {
                            await store.orderEsim(planCode: planCode, linkedNumber: linkedLine, auth: auth)
                            isOrdering = false
                            dismiss()
                        }
                    }
                    .disabled(isOrdering)
                }
            }
        }
    }
}

// MARK: - CoreImage Scannable QR Code View
struct QrCodeImageView: View {
    let payload: String
    private let context = CIContext()

    var body: some View {
        if let uiImage = generateQr(from: payload) {
            Image(uiImage: uiImage)
                .interpolation(.none)
                .resizable()
                .scaledToFit()
        } else {
            Image(systemName: "qrcode")
                .resizable()
                .scaledToFit()
                .foregroundStyle(.black)
        }
    }

    private func generateQr(from string: String) -> UIImage? {
        let filter = CIFilter.qrCodeGenerator()
        filter.message = Data(string.utf8)
        filter.correctionLevel = "M"
        guard let outputImage = filter.outputImage else { return nil }
        let scaled = outputImage.transformed(by: CGAffineTransform(scaleX: 8, y: 8))
        guard let cgImage = context.createCGImage(scaled, from: scaled.extent) else { return nil }
        return UIImage(cgImage: cgImage)
    }
}
