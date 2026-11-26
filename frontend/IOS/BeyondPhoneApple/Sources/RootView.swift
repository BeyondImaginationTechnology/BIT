import SwiftUI

struct RootView: View {
    @EnvironmentObject var auth: BeyondPhoneAuth
    @EnvironmentObject var store: BeyondPhoneStore

    @State private var dialDigits: String = "0199"
    @State private var selectedAreaCode: String = "250"
    @State private var newLineLabel: String = "BC Line"
    @State private var customExtension: String = ""
    @State private var selectedPlanCode: String = "mx_ca_10gb_30d"

    // SMS State
    @State private var smsRecipient: String = ""
    @State private var smsBody: String = ""
    @State private var selectedSmsThread: SmsThreadItem?

    private let areaCodes = ["250", "236", "778", "604", "310", "613", "416", "514", "403"]
    private let keypadRows = [
        ["1", "2", "3"],
        ["4", "5", "6"],
        ["7", "8", "9"],
        ["*", "0", "#"]
    ]

    var body: some View {
        TabView {
            softphoneTab
                .tabItem {
                    Label("Keypad", systemImage: "phone.fill")
                }

            messagesTab
                .tabItem {
                    Label("Messages", systemImage: "message.fill")
                }

            numbersTab
                .tabItem {
                    Label("Lines", systemImage: "number.square.fill")
                }

            esimTab
                .tabItem {
                    Label("Cellular Data", systemImage: "simcard.2.fill")
                }

            recentsTab
                .tabItem {
                    Label("Recents", systemImage: "clock.arrow.circlepath")
                }
        }
        .preferredColorScheme(.dark)
        .task {
            await store.refresh(token: auth.accessToken)
        }
    }

    // MARK: - Voice / Keypad Tab
    private var softphoneTab: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 16) {
                    HStack {
                        VStack(alignment: .leading, spacing: 4) {
                            Text("TELNYX GATEWAY +1 (236) 482-0613")
                                .font(.caption2.bold())
                                .foregroundStyle(.cyan)
                            Text(store.statusBanner)
                                .font(.footnote)
                                .foregroundStyle(.secondary)
                        }
                        Spacer()
                        if auth.isSignedIn {
                            Button("Sign Out") { auth.signOut() }
                                .buttonStyle(.bordered)
                                .controlSize(.small)
                        } else {
                            Button("Beyond ID") {
                                auth.signIn { token in
                                    Task { await store.refresh(token: token) }
                                }
                            }
                            .buttonStyle(.borderedProminent)
                            .controlSize(.small)
                        }
                    }
                    .padding()
                    .background(Color.white.opacity(0.06))
                    .clipShape(RoundedRectangle(cornerRadius: 14))

                    if let call = store.activeCall {
                        VStack(spacing: 10) {
                            Text(call.status.uppercased())
                                .font(.caption.bold())
                                .padding(.horizontal, 10)
                                .padding(.vertical, 4)
                                .background(Color.green.opacity(0.25))
                                .clipShape(Capsule())
                            Text(call.to_formatted)
                                .font(.title2.bold())
                            Text(call.notes)
                                .font(.caption)
                                .foregroundStyle(.secondary)
                                .multilineTextAlignment(.center)
                            Button(role: .destructive) {
                                Task { await store.endActiveCall(token: auth.accessToken) }
                            } label: {
                                Label("End WebRTC Call", systemImage: "phone.down.fill")
                                    .frame(maxWidth: .infinity)
                            }
                            .buttonStyle(.borderedProminent)
                        }
                        .padding()
                        .background(Color.red.opacity(0.15))
                        .clipShape(RoundedRectangle(cornerRadius: 14))
                    }

                    // Dial Screen
                    VStack(spacing: 6) {
                        Text(dialDigits.isEmpty ? "Enter Number or Extension" : dialDigits)
                            .font(.system(size: 34, weight: .bold, design: .rounded))
                            .lineLimit(1)
                            .minimumScaleFactor(0.6)
                            .frame(height: 48)

                        Text("Dial 4-digit extension or outside phone")
                            .font(.caption)
                            .foregroundStyle(.secondary)
                    }
                    .padding(.top, 8)

                    // Keypad Grid
                    VStack(spacing: 12) {
                        ForEach(keypadRows, id: \.self) { row in
                            HStack(spacing: 20) {
                                ForEach(row, id: \.self) { digit in
                                    Button {
                                        dialDigits.append(digit)
                                    } label: {
                                        Text(digit)
                                            .font(.title)
                                            .frame(width: 72, height: 72)
                                            .background(Color.white.opacity(0.12))
                                            .clipShape(Circle())
                                    }
                                    .buttonStyle(.plain)
                                }
                            }
                        }
                    }

                    HStack(spacing: 30) {
                        Button {
                            if !dialDigits.isEmpty {
                                dialDigits.removeLast()
                            }
                        } label: {
                            Image(systemName: "delete.left.fill")
                                .font(.title2)
                                .frame(width: 56, height: 56)
                                .foregroundStyle(.secondary)
                        }

                        Button {
                            guard !dialDigits.isEmpty else { return }
                            let caller = store.numbers.first?.e164_number ?? "+12505556952"
                            Task {
                                await store.placeCall(fromNumber: caller, toNumber: dialDigits, token: auth.accessToken)
                            }
                        } label: {
                            Image(systemName: "phone.fill")
                                .font(.title)
                                .foregroundStyle(.white)
                                .frame(width: 72, height: 72)
                                .background(Color.green)
                                .clipShape(Circle())
                        }

                        Button {
                            dialDigits = ""
                        } label: {
                            Text("Clear")
                                .font(.footnote.bold())
                                .frame(width: 56, height: 56)
                                .foregroundStyle(.secondary)
                        }
                    }
                    .padding(.top, 10)
                }
                .padding()
            }
            .navigationTitle("Beyond Phone")
        }
    }

    // MARK: - SMS Messages Tab
    private var messagesTab: some View {
        NavigationStack {
            VStack(spacing: 0) {
                // Compose Bar
                VStack(spacing: 8) {
                    HStack {
                        TextField("Recipient (+1 or 4-digit ext)", text: $smsRecipient)
                            .textFieldStyle(.roundedBorder)
                            .keyboardType(.phonePad)
                        
                        Button {
                            guard !smsRecipient.isEmpty, !smsBody.isEmpty else { return }
                            let myLine = store.numbers.first?.e164_number ?? "+12505556952"
                            Task {
                                await store.sendSms(fromNumber: myLine, toNumber: smsRecipient, body: smsBody, token: auth.accessToken)
                                smsBody = ""
                            }
                        } label: {
                            Image(systemName: "arrow.up.circle.fill")
                                .font(.title2)
                                .foregroundStyle(.cyan)
                        }
                    }

                    TextField("Type a text message...", text: $smsBody)
                        .textFieldStyle(.roundedBorder)
                }
                .padding()
                .background(Color.white.opacity(0.06))

                // Threads List
                List(store.smsThreads) { thread in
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
                        Text("Via line: \(thread.my_line_formatted) (EXT \(thread.my_extension))")
                            .font(.caption2)
                            .foregroundStyle(.cyan)
                    }
                    .padding(.vertical, 4)
                    .contentShape(Rectangle())
                    .onTapGesture {
                        smsRecipient = thread.peer_number
                    }
                }
            }
            .navigationTitle("Messages (SMS)")
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    Button {
                        Task { await store.refresh(token: auth.accessToken) }
                    } label: {
                        Image(systemName: "arrow.clockwise")
                    }
                }
            }
        }
    }

    // MARK: - Virtual Lines Tab
    private var numbersTab: some View {
        NavigationStack {
            List {
                Section("Telnyx Gateway Trunk") {
                    HStack {
                        VStack(alignment: .leading) {
                            Text("+1 (236) 482-0613")
                                .font(.title3.bold())
                            Text("Primary PSTN Inbound/Outbound Switchboard")
                                .font(.caption)
                                .foregroundStyle(.secondary)
                        }
                        Spacer()
                        Text("Active")
                            .font(.caption.bold())
                            .padding(.horizontal, 8)
                            .padding(.vertical, 4)
                            .background(Color.green.opacity(0.2))
                            .foregroundStyle(.green)
                            .clipShape(Capsule())
                    }
                }

                Section("Your Virtual Lines") {
                    ForEach(store.numbers) { (num: VirtualPhoneNumber) in
                        VStack(alignment: .leading, spacing: 4) {
                            HStack {
                                Text(num.formatted_number)
                                    .font(.headline)
                                Spacer()
                                Text("EXT \(num.ext)")
                                    .font(.caption.bold())
                                    .padding(.horizontal, 6)
                                    .padding(.vertical, 2)
                                    .background(Color.cyan.opacity(0.2))
                                    .clipShape(Capsule())
                            }
                            Text(num.label)
                                .font(.caption)
                                .foregroundStyle(.secondary)
                        }
                    }
                }
            }
            .navigationTitle("Your Numbers")
        }
    }

    // MARK: - MegaEsim Cellular Data Tab
    private var esimTab: some View {
        NavigationStack {
            List {
                Section("Active Data Profiles") {
                    ForEach(store.esims) { sim in
                        VStack(alignment: .leading, spacing: 8) {
                            HStack {
                                Text(sim.plan_name)
                                    .font(.headline)
                                Spacer()
                                Text("\(Int(sim.data_gb)) GB")
                                    .font(.caption.bold())
                                    .padding(.horizontal, 8)
                                    .padding(.vertical, 4)
                                    .background(Color.blue.opacity(0.25))
                                    .clipShape(Capsule())
                            }
                            Text(sim.region)
                                .font(.caption)
                                .foregroundStyle(.secondary)
                            Text("ICCID: \(sim.iccid)")
                                .font(.system(.caption2, design: .monospaced))
                                .foregroundStyle(.secondary)
                            Text("Status: Active over LTE / 5G")
                                .font(.caption2.bold())
                                .foregroundStyle(.green)
                        }
                        .padding(.vertical, 4)
                    }
                }
            }
            .navigationTitle("Cellular Data")
        }
    }

    // MARK: - Recents / Call History Tab
    private var recentsTab: some View {
        NavigationStack {
            List(store.callHistory) { call in
                VStack(alignment: .leading, spacing: 4) {
                    HStack {
                        Text(call.to_formatted)
                            .font(.headline)
                        Spacer()
                        Text(call.status.uppercased())
                            .font(.caption.bold())
                            .foregroundStyle(call.status == "completed" ? .green : .orange)
                    }
                    Text(call.notes)
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }
                .padding(.vertical, 2)
            }
            .navigationTitle("Call History")
        }
    }
}
