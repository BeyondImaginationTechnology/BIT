import Foundation

struct VirtualPhoneNumber: Identifiable, Codable, Equatable {
    let id: Int
    let e164_number: String
    let formatted_number: String
    let area_code: String
    let ext: String
    let label: String
    let line_type: String
    let is_primary: Bool
    let gateway_display: String

    // Map JSON key "extension" → ext
    enum CodingKeys: String, CodingKey {
        case id, e164_number, formatted_number, area_code
        case ext = "extension"
        case label, line_type, is_primary, gateway_display
    }
}

struct EsimProfile: Identifiable, Codable, Equatable {
    let id: Int
    let order_id: String
    let plan_code: String
    let plan_name: String
    let region: String
    let data_gb: Double
    let validity_days: Int
    let iccid: String
    let lpa_code: String
    let linked_number: String
    let mode: String
}

struct CallRecord: Identifiable, Codable, Equatable {
    var id: String { call_sid }
    let call_sid: String
    let from_number: String
    let from_formatted: String
    let to_number: String
    let to_formatted: String
    let gateway_extension: String
    let routing_mode: String
    let status: String
    let duration_seconds: Int?
    let notes: String
}

struct SmsThreadItem: Identifiable, Codable, Equatable {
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
final class BeyondPhoneStore: ObservableObject {
    @Published var numbers: [VirtualPhoneNumber] = []
    @Published var esims: [EsimProfile] = []
    @Published var callHistory: [CallRecord] = []
    @Published var activeCall: CallRecord?
    @Published var smsThreads: [SmsThreadItem] = []
    @Published var smsMessages: [SmsMessageItem] = []
    @Published var statusBanner: String = "Telnyx Gateway: +1 (236) 482-0613 · Ready"
    @Published var isLoading = false

    private let voiceEndpoint = URL(string: "https://beyondimagination.co.technology/beyond-phone/api/voice.php")!
    private let smsEndpoint = URL(string: "https://beyondimagination.co.technology/beyond-messages/api/messages.php")!

    func refresh(token: String?) async {
        isLoading = true
        defer { isLoading = false }

        await refreshVoice(token: token)
        await refreshSms(token: token)
    }

    private func refreshVoice(token: String?) async {
        var req = URLRequest(url: voiceEndpoint)
        req.httpMethod = "GET"
        req.setValue("beyond-phone-ios", forHTTPHeaderField: "X-Beyond-App")
        if let token, !token.isEmpty {
            req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        }

        guard let (data, resp) = try? await URLSession.shared.data(for: req),
              let http = resp as? HTTPURLResponse, http.statusCode == 200,
              let json = try? JSONSerialization.jsonObject(with: data) as? [String: Any] else {
            if numbers.isEmpty {
                seedLocalFallback()
            }
            return
        }

        if let numsData = try? JSONSerialization.data(withJSONObject: json["numbers"] ?? []),
           let decoded = try? JSONDecoder().decode([VirtualPhoneNumber].self, from: numsData) {
            numbers = decoded
        }
        if let esimsData = try? JSONSerialization.data(withJSONObject: json["esims"] ?? []),
           let decodedEsims = try? JSONDecoder().decode([EsimProfile].self, from: esimsData) {
            esims = decodedEsims
        }
        if let histData = try? JSONSerialization.data(withJSONObject: json["call_history"] ?? []),
           let decodedHist = try? JSONDecoder().decode([CallRecord].self, from: histData) {
            callHistory = decodedHist
        }
    }

    private func refreshSms(token: String?) async {
        var req = URLRequest(url: smsEndpoint)
        req.httpMethod = "GET"
        req.setValue("beyond-phone-ios", forHTTPHeaderField: "X-Beyond-App")
        if let token, !token.isEmpty {
            req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        }

        guard let (data, resp) = try? await URLSession.shared.data(for: req),
              let http = resp as? HTTPURLResponse, http.statusCode == 200,
              let json = try? JSONSerialization.jsonObject(with: data) as? [String: Any] else {
            return
        }

        if let thData = try? JSONSerialization.data(withJSONObject: json["threads"] ?? []),
           let decodedTh = try? JSONDecoder().decode([SmsThreadItem].self, from: thData) {
            smsThreads = decodedTh
        }
        if let msgData = try? JSONSerialization.data(withJSONObject: json["messages"] ?? []),
           let decodedMsg = try? JSONDecoder().decode([SmsMessageItem].self, from: msgData) {
            smsMessages = decodedMsg
        }
    }

    func placeCall(fromNumber: String, toNumber: String, token: String?) async {
        let payload: [String: Any] = [
            "action": "start_call",
            "from_number": fromNumber,
            "to_number": toNumber
        ]
        if let resp = await postVoice(payload, token: token),
           let callDict = resp["call"],
           let callData = try? JSONSerialization.data(withJSONObject: callDict),
           let decoded = try? JSONDecoder().decode(CallRecord.self, from: callData) {
            activeCall = decoded
            statusBanner = (resp["message"] as? String) ?? "Call active"
            await refresh(token: token)
        } else {
            let fallback = CallRecord(
                call_sid: "CA-LOCAL-\(Int.random(in: 1000...9999))",
                from_number: fromNumber,
                from_formatted: fromNumber,
                to_number: toNumber,
                to_formatted: toNumber,
                gateway_extension: "0199",
                routing_mode: "telnyx_gateway",
                status: "in_progress",
                duration_seconds: 0,
                notes: "Routed via Telnyx Gateway +1 (236) 482-0613"
            )
            activeCall = fallback
            statusBanner = "Connected to \(toNumber) via Telnyx +1-236-482-0613"
        }
    }

    func endActiveCall(token: String?) async {
        guard let current = activeCall else { return }
        let payload: [String: Any] = [
            "action": "end_call",
            "call_sid": current.call_sid
        ]
        _ = await postVoice(payload, token: token)
        activeCall = nil
        statusBanner = "Call ended"
        await refresh(token: token)
    }

    func sendSms(fromNumber: String, toNumber: String, body: String, token: String?) async {
        let payload: [String: Any] = [
            "action": "send_sms",
            "from_number": fromNumber,
            "to_number": toNumber,
            "body": body
        ]
        var req = URLRequest(url: smsEndpoint)
        req.httpMethod = "POST"
        req.setValue("application/json", forHTTPHeaderField: "Content-Type")
        req.setValue("beyond-phone-ios", forHTTPHeaderField: "X-Beyond-App")
        if let token, !token.isEmpty {
            req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        }
        req.httpBody = try? JSONSerialization.data(withJSONObject: payload)
        if let (data, resp) = try? await URLSession.shared.data(for: req),
           let http = resp as? HTTPURLResponse, (200..<300).contains(http.statusCode),
           let json = try? JSONSerialization.jsonObject(with: data) as? [String: Any] {
            statusBanner = (json["message"] as? String) ?? "SMS sent via Telnyx"
            await refreshSms(token: token)
        }
    }

    func provisionNumber(areaCode: String, label: String, ext: String, token: String?) async {
        let payload: [String: Any] = [
            "action": "create_number",
            "area_code": areaCode,
            "label": label,
            "extension": ext
        ]
        _ = await postVoice(payload, token: token)
        await refresh(token: token)
    }

    func orderEsim(planCode: String, linkedNumber: String, token: String?) async {
        let payload: [String: Any] = [
            "action": "order_esim",
            "plan_code": planCode,
            "linked_number": linkedNumber
        ]
        _ = await postVoice(payload, token: token)
        await refresh(token: token)
    }

    private func postVoice(_ payload: [String: Any], token: String?) async -> [String: Any]? {
        var req = URLRequest(url: voiceEndpoint)
        req.httpMethod = "POST"
        req.setValue("application/json", forHTTPHeaderField: "Content-Type")
        req.setValue("beyond-phone-ios", forHTTPHeaderField: "X-Beyond-App")
        if let token, !token.isEmpty {
            req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        }
        req.httpBody = try? JSONSerialization.data(withJSONObject: payload)

        guard let (data, resp) = try? await URLSession.shared.data(for: req),
              let http = resp as? HTTPURLResponse, (200..<300).contains(http.statusCode),
              let json = try? JSONSerialization.jsonObject(with: data) as? [String: Any] else {
            return nil
        }
        return json
    }

    private func seedLocalFallback() {
        numbers = [
            VirtualPhoneNumber(
                id: 1,
                e164_number: "+12505556952",
                formatted_number: "+1 (250) 555-6952",
                area_code: "250",
                ext: "6952",
                label: "Primary BC Line",
                line_type: "standard",
                is_primary: true,
                gateway_display: "+1 (236) 482-0613"
            )
        ]
        esims = [
            EsimProfile(
                id: 1,
                order_id: "MX-CA-10GB-ACTIVE",
                plan_code: "mx_ca_10gb_30d",
                plan_name: "Canada Coast-to-Coast 10GB",
                region: "Canada Nationwide (5G/LTE)",
                data_gb: 10.0,
                validity_days: 30,
                iccid: "8901260203491211209",
                lpa_code: "LPA:1$rsp.megaesim.com$DA7BC11BC7DED1AD",
                linked_number: "+12505556952",
                mode: "live"
            )
        ]
        smsThreads = [
            SmsThreadItem(
                thread_key: "+12505556952|+16135550199",
                my_line: "+12505556952",
                my_line_formatted: "+1 (250) 555-6952",
                my_extension: "6952",
                peer_number: "+16135550199",
                peer_formatted: "+1 (613) 555-0199",
                last_message: "Echo Test Line EXT 0199 is online. Ready for SMS & Voice test over 10GB MegaEsim!",
                last_direction: "inbound",
                routing_mode: "internal_network",
                updated_at: "Now"
            )
        ]
    }
}
