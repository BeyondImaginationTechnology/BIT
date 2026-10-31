import SwiftUI

struct RootView: View {
    @EnvironmentObject var auth: BeyondPhoneAuth
    @EnvironmentObject var store: BeyondPhoneStore

    @State private var dialDigits: String = "0199"
    @State private var selectedAreaCode: String = "250"
    @State private var newLineLabel: String = "Business Line"
    @State private var customExtension: String = ""
    @State private var selectedPlanCode: String = "mx_ca_10gb_30d"
    @State private var simExternalCaller: String = "+12505558290"

    private let areaCodes = ["250", "310", "613", "416", "514", "778", "403", "212", "415", "305"]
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
                    Label("Softphone", systemImage: "phone.fill")
                }

            numbersTab
                .tabItem {
                    Label("Numbers", systemImage: "number.square.fill")
                }

            esimTab
                .tabItem {
                    Label("MegaEsim Data", systemImage: "simcard.2.fill")
                }

            switchboardTab
                .tabItem {
                    Label("Switchboard", systemImage: "waveform.path.ecg")
                }
        }
        .preferredColorScheme(.dark)
    }

    private var softphoneTab: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 16) {
                    HStack {
                        VStack(alignment: .leading, spacing: 4) {
                            Text("TELNYX GATEWAY +1-310-269-1195")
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
                                    await store.refresh(token: token)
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
                        .background(Color.cyan.opacity(0.16))
                        .clipShape(RoundedRectangle(cornerRadius: 16))
                    }

                    HStack {
                        TextField("+1 (310) 269-1195 or EXT 0199", text: $dialDigits)
                            .font(.title2.bold())
                            .multilineTextAlignment(.center)
                        if !dialDigits.isEmpty {
                            Button {
                                dialDigits.removeLast()
                            } label: {
                                Image(systemName: "delete.left.fill")
                                    .font(.title3)
                            }
                        }
                    }
                    .padding()
                    .background(Color.black.opacity(0.4))
                    .clipShape(RoundedRectangle(cornerRadius: 14))

                    ForEach(keypadRows, id: \.self) { row in
                        HStack(spacing: 12) {
                            ForEach(row, id: \.self) { digit in
                                Button {
                                    dialDigits.append(digit)
                                } label: {
                                    Text(digit)
                                        .font(.title2.bold())
                                        .frame(maxWidth: .infinity, minHeight: 54)
                                        .background(Color.white.opacity(0.08))
                                        .clipShape(RoundedRectangle(cornerRadius: 12))
                                }
                                .buttonStyle(.plain)
                            }
                        }
                    }

                    Button {
                        let fromLine = store.numbers.first?.e164_number ?? "+13105557810"
                        Task {
                            await store.placeCall(fromNumber: fromLine, toNumber: dialDigits, token: auth.accessToken)
                        }
                    } label: {
                        Label("Place Voice Call", systemImage: "phone.fill")
                            .font(.headline)
                            .frame(maxWidth: .infinity, minHeight: 50)
                    }
                    .buttonStyle(.borderedProminent)
                    .tint(.green)
                }
                .padding()
            }
            .navigationTitle("Beyond Phone")
        }
    }

    private var numbersTab: some View {
        NavigationStack {
            List {
                Section("Provision 10-Digit E.164 Line + 4-Digit Extension") {
                    Picker("Area Code", selection: $selectedAreaCode) {
                        ForEach(areaCodes, id: \.self) { code in
                            Text("+1 (\(code))").tag(code)
                        }
                    }
                    TextField("Line Label (e.g. Sales Desk)", text: $newLineLabel)
                    TextField("Optional 4-Digit EXT (e.g. 7810)", text: $customExtension)
                        .keyboardType(.numberPad)
                    Button("Generate Virtual Number + Extension") {
                        Task {
                            await store.generateNumber(
                                areaCode: selectedAreaCode,
                                label: newLineLabel,
                                customExt: customExtension,
                                token: auth.accessToken
                            )
                            customExtension = ""
                        }
                    }
                    .buttonStyle(.borderedProminent)
                }

                Section("Your Active Virtual Lines") {
                    ForEach(store.numbers) { line in
                        VStack(alignment: .leading, spacing: 6) {
                            HStack {
                                Text(line.formatted_number)
                                    .font(.headline)
                                Spacer()
                                Text("EXT \(line.extension)")
                                    .font(.caption.bold())
                                    .padding(.horizontal, 8)
                                    .padding(.vertical, 3)
                                    .background(Color.cyan.opacity(0.2))
                                    .clipShape(Capsule())
                            }
                            Text("\(line.label) · Routed via Telnyx \(line.gateway_display)")
                                .font(.caption)
                                .foregroundStyle(.secondary)
                        }
                        .padding(.vertical, 4)
                    }
                }
            }
            .navigationTitle("Virtual Numbers")
        }
    }

    private var esimTab: some View {
        NavigationStack {
            List {
                Section("MegaEsim Sandbox API · Label: BIT") {
                    Picker("Data Package", selection: $selectedPlanCode) {
                        Text("North America 5GB / 30 Days").tag("mx_ca_us_5gb_30d")
                        Text("USA 5G Trunk 10GB / 30 Days").tag("mx_us_10gb_30d")
                        Text("Canada Nationwide 10GB / 30 Days").tag("mx_ca_10gb_30d")
                        Text("Global Roaming 20GB / 30 Days").tag("mx_global_20gb_30d")
                    }
                    Button("Issue Unique Device eSIM Profile") {
                        let primary = store.numbers.first?.e164_number ?? "+13105557810"
                        Task {
                            await store.provisionEsim(planCode: selectedPlanCode, linkedNumber: primary, token: auth.accessToken)
                        }
                    }
                    .buttonStyle(.borderedProminent)
                    .tint(.purple)
                }

                Section("Installed / Issued eSIM Data Profiles") {
                    ForEach(store.esims) { esim in
                        VStack(alignment: .leading, spacing: 6) {
                            HStack {
                                Text(esim.plan_name)
                                    .font(.headline)
                                Spacer()
                                Text("\(Int(esim.data_gb)) GB · \(esim.mode.uppercased())")
                                    .font(.caption.bold())
                                    .foregroundStyle(.green)
                            }
                            Text("Order: \(esim.order_id) · ICCID: \(esim.iccid)")
                                .font(.caption)
                            Text("LPA Activation: \(esim.lpa_code)")
                                .font(.caption2.monospaced())
                                .foregroundStyle(.cyan)
                            Text("Step 1: Add eSIM in iOS Settings > Cellular for Internet Data.\nStep 2: Use Beyond Phone over data via Telnyx +1-310-269-1195.")
                                .font(.caption2)
                                .foregroundStyle(.secondary)
                        }
                        .padding(.vertical, 4)
                    }
                }
            }
            .navigationTitle("MegaEsim Data")
        }
    }

    private var switchboardTab: some View {
        NavigationStack {
            List {
                Section("Telnyx Single-Number Gateway (+1-310-269-1195)") {
                    TextField("Outside Caller E.164", text: $simExternalCaller)
                    Button("Simulate Incoming Telnyx Gateway Call") {
                        let ext = store.numbers.first?.extension ?? "7810"
                        Task {
                            await store.simulateIncomingCall(
                                externalCaller: simExternalCaller,
                                extensionCode: ext,
                                token: auth.accessToken
                            )
                        }
                    }
                    .buttonStyle(.borderedProminent)
                }

                Section("Recent Call Log") {
                    ForEach(store.callHistory) { rec in
                        VStack(alignment: .leading, spacing: 4) {
                            HStack {
                                Text("\(rec.from_formatted) ➔ \(rec.to_formatted)")
                                    .font(.subheadline.bold())
                                Spacer()
                                Text(rec.status.uppercased())
                                    .font(.caption2.bold())
                            }
                            Text("\(rec.routing_mode) · EXT \(rec.gateway_extension)")
                                .font(.caption)
                                .foregroundStyle(.secondary)
                        }
                    }
                }
            }
            .navigationTitle("Switchboard")
        }
    }
}
