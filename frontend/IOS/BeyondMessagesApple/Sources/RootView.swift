import SwiftUI

struct RootView: View {
    @EnvironmentObject var auth: BeyondMessagesAuth
    @EnvironmentObject var store: BeyondMessagesStore

    @State private var recipientInput = "0199"
    @State private var composeBody = ""
    @State private var simSender = "+14165558290"
    @State private var simBody = "@7810 Hello via Telnyx Gateway +1-310-269-1195!"

    var body: some View {
        TabView {
            threadsTab
                .tabItem {
                    Label("SMS Inbox", systemImage: "message.fill")
                }

            composeTab
                .tabItem {
                    Label("New Message", systemImage: "square.and.pencil")
                }

            gatewaySimulatorTab
                .tabItem {
                    Label("Telnyx Router", systemImage: "antenna.radiowaves.left.and.right")
                }
        }
        .preferredColorScheme(.dark)
    }

    private var threadsTab: some View {
        NavigationStack {
            List {
                Section {
                    HStack {
                        VStack(alignment: .leading, spacing: 4) {
                            Text("TELNYX SMS GATEWAY +1-310-269-1195")
                                .font(.caption2.bold())
                                .foregroundStyle(.green)
                            Text(store.statusNote)
                                .font(.caption)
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
                }

                Section("Active SMS Threads") {
                    ForEach(store.threads) { thread in
                        NavigationLink {
                            ThreadDetailView(thread: thread)
                        } label: {
                            VStack(alignment: .leading, spacing: 6) {
                                HStack {
                                    Text(thread.peer_formatted)
                                        .font(.headline)
                                    Spacer()
                                    Text("EXT \(thread.my_extension)")
                                        .font(.caption2.bold())
                                        .padding(.horizontal, 8)
                                        .padding(.vertical, 3)
                                        .background(Color.green.opacity(0.2))
                                        .clipShape(Capsule())
                                }
                                Text(thread.last_message)
                                    .font(.subheadline)
                                    .foregroundStyle(.secondary)
                                    .lineLimit(2)
                            }
                            .padding(.vertical, 4)
                        }
                    }
                }
            }
            .navigationTitle("Beyond Messages")
            .toolbar {
                Button("Sync") {
                    Task { await store.refresh(token: auth.accessToken) }
                }
            }
        }
    }

    private var composeTab: some View {
        NavigationStack {
            Form {
                Section("Recipient (10-Digit E.164 or 4-Digit EXT)") {
                    TextField("+1 (416) 555-8290 or EXT 0199", text: $recipientInput)
                }
                Section("Message Body") {
                    TextField("Type your SMS message...", text: $composeBody, axis: .vertical)
                        .lineLimit(3...6)
                    Button("Send SMS via Telnyx / Mesh") {
                        let fromLine = store.numbers.first?.e164_number ?? "+13105557810"
                        let body = composeBody
                        composeBody = ""
                        Task {
                            await store.sendSms(fromNumber: fromLine, toNumber: recipientInput, body: body, token: auth.accessToken)
                        }
                    }
                    .buttonStyle(.borderedProminent)
                    .tint(.green)
                    .disabled(composeBody.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty)
                }
            }
            .navigationTitle("Compose SMS")
        }
    }

    private var gatewaySimulatorTab: some View {
        NavigationStack {
            Form {
                Section("Simulate Incoming SMS to Telnyx +1-310-269-1195") {
                    TextField("Outside Sender E.164", text: $simSender)
                    TextField("SMS Body (e.g. @7810 Hello)", text: $simBody, axis: .vertical)
                    Button("Route Incoming Gateway SMS") {
                        Task {
                            await store.simulateIncomingSms(sender: simSender, body: simBody, token: auth.accessToken)
                        }
                    }
                    .buttonStyle(.borderedProminent)
                    .tint(.purple)
                }
            }
            .navigationTitle("Telnyx SMS Router")
        }
    }
}

struct ThreadDetailView: View {
    @EnvironmentObject var auth: BeyondMessagesAuth
    @EnvironmentObject var store: BeyondMessagesStore
    let thread: SmsThread
    @State private var replyText = ""

    private var threadMessages: [SmsMessageItem] {
        store.messages.filter { $0.thread_key == thread.thread_key }
    }

    var body: some View {
        VStack {
            List(threadMessages) { msg in
                VStack(alignment: msg.direction == "outbound" ? .trailing : .leading, spacing: 4) {
                    Text(msg.body)
                        .padding(10)
                        .background(msg.direction == "outbound" ? Color.green.opacity(0.3) : Color.white.opacity(0.1))
                        .clipShape(RoundedRectangle(cornerRadius: 12))
                    Text("\(msg.direction.uppercased()) · \(msg.routing_mode)")
                        .font(.caption2)
                        .foregroundStyle(.secondary)
                }
                .frame(maxWidth: .infinity, alignment: msg.direction == "outbound" ? .trailing : .leading)
                .listRowSeparator(.hidden)
            }

            HStack {
                TextField("Reply via \(thread.my_line_formatted)...", text: $replyText)
                    .textFieldStyle(.roundedBorder)
                Button("Send") {
                    let text = replyText
                    replyText = ""
                    Task {
                        await store.sendSms(fromNumber: thread.my_line, toNumber: thread.peer_number, body: text, token: auth.accessToken)
                    }
                }
                .buttonStyle(.borderedProminent)
                .tint(.green)
            }
            .padding()
        }
        .navigationTitle(thread.peer_formatted)
    }
}
