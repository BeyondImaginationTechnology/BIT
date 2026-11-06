import Foundation

struct SmsVirtualLine: Identifiable, Codable, Equatable {
    let id: Int
    let e164_number: String
    let formatted_number: String
    let extension: String
    let label: String
}

struct SmsThread: Identifiable, Codable, Equatable {
    var id: String { thread_key }
    let thread_key: String
    let my_line: String
    let my_line_formatted: String
    let my_extension: String
    let peer_number: String
    let peer_formatted: String
    let last_message: String
    let last_direction: String
    let routing_mode: String
    let updated_at: String
}

struct SmsMessageItem: Identifiable, Codable, Equatable {
    let id: Int
    let message_sid: String
    let thread_key: String
    let peer_number: String
    let peer_formatted: String
    let direction: String
    let routing_mode: String
    let body: String
    let created_at: String
}

@MainActor
final class BeyondMessagesStore: ObservableObject {
    @Published var numbers: [SmsVirtualLine] = []
    @Published var threads: [SmsThread] = []
    @Published var messages: [SmsMessageItem] = []
    @Published var statusNote = "Telnyx SMS Gateway: +1 (310) 269-1195"

    private let endpoint = URL(string: "https://beyondimagination.co.technology/beyond-messages/api/messages.php")!

    func refresh(token: String?) async {
        var req = URLRequest(url: endpoint)
        req.httpMethod = "GET"
        req.setValue("beyond-messages-ios", forHTTPHeaderField: "X-Beyond-App")
        if let token, !token.isEmpty {
            req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        }

        guard let (data, resp) = try? await URLSession.shared.data(for: req),
              let http = resp as? HTTPURLResponse, http.statusCode == 200,
              let json = try? JSONSerialization.jsonObject(with: data) as? [String: Any] else {
            if numbers.isEmpty {
                seedFallback()
            }
            return
        }

        if let numsData = try? JSONSerialization.data(withJSONObject: json["numbers"] ?? []),
           let decoded = try? JSONDecoder().decode([SmsVirtualLine].self, from: numsData) {
            numbers = decoded
        }
        if let thData = try? JSONSerialization.data(withJSONObject: json["threads"] ?? []),
           let decodedTh = try? JSONDecoder().decode([SmsThread].self, from: thData) {
            threads = decodedTh
        }
        if let msgData = try? JSONSerialization.data(withJSONObject: json["messages"] ?? []),
           let decodedMsg = try? JSONDecoder().decode([SmsMessageItem].self, from: msgData) {
            messages = decodedMsg
        }
    }

    func sendSms(fromNumber: String, toNumber: String, body: String, token: String?) async {
        let payload: [String: Any] = [
            "action": "send_sms",
            "from_number": fromNumber,
            "to_number": toNumber,
            "body": body
        ]
        var req = URLRequest(url: endpoint)
        req.httpMethod = "POST"
        req.setValue("application/json", forHTTPHeaderField: "Content-Type")
        req.setValue("beyond-messages-ios", forHTTPHeaderField: "X-Beyond-App")
        if let token, !token.isEmpty {
            req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        }
        req.httpBody = try? JSONSerialization.data(withJSONObject: payload)
        if let (data, resp) = try? await URLSession.shared.data(for: req),
           let http = resp as? HTTPURLResponse, (200..<300).contains(http.statusCode),
           let json = try? JSONSerialization.jsonObject(with: data) as? [String: Any] {
            statusNote = (json["message"] as? String) ?? "SMS sent."
            await refresh(token: token)
        }
    }

    func simulateIncomingSms(sender: String, body: String, token: String?) async {
        let payload: [String: Any] = [
            "action": "simulate_incoming_sms",
            "external_sender": sender,
            "body": body
        ]
        var req = URLRequest(url: endpoint)
        req.httpMethod = "POST"
        req.setValue("application/json", forHTTPHeaderField: "Content-Type")
        req.setValue("beyond-messages-ios", forHTTPHeaderField: "X-Beyond-App")
        if let token, !token.isEmpty {
            req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        }
        req.httpBody = try? JSONSerialization.data(withJSONObject: payload)
        if let (_, resp) = try? await URLSession.shared.data(for: req),
           let http = resp as? HTTPURLResponse, (200..<300).contains(http.statusCode) {
            statusNote = "Incoming Telnyx Gateway SMS routed to inbox!"
            await refresh(token: token)
        }
    }

    private func seedFallback() {
        numbers = [
            SmsVirtualLine(id: 1, e164_number: "+13105557810", formatted_number: "+1 (310) 555-7810", extension: "7810", label: "Primary SMS Line")
        ]
        threads = [
            SmsThread(
                thread_key: "+13105557810|+16135550199",
                my_line: "+13105557810",
                my_line_formatted: "+1 (310) 555-7810",
                my_extension: "7810",
                peer_number: "+16135550199",
                peer_formatted: "+1 (613) 555-0199",
                last_message: "Echo Test Line (+1 (613) 555-0199 · EXT 0199) is online. Reply to test two-way SMS routing!",
                last_direction: "inbound",
                routing_mode: "internal_network",
                updated_at: "Now"
            )
        ]
    }
}
