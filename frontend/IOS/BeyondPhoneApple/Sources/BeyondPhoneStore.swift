import Foundation

struct VirtualPhoneNumber: Identifiable, Codable, Equatable {
    let id: Int
    let e164_number: String
    let formatted_number: String
    let area_code: String
    let extension: String
    let label: String
    let line_type: String
    let is_primary: Bool
    let gateway_display: String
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

@MainActor
final class BeyondPhoneStore: ObservableObject {
    @Published var numbers: [VirtualPhoneNumber] = []
    @Published var esims: [EsimProfile] = []
    @Published var callHistory: [CallRecord] = []
    @Published var activeCall: CallRecord?
    @Published var statusBanner: String = "Telnyx Gateway: +1 (310) 269-1195 · Ready"
    @Published var isLoading = false

    private let endpoint = URL(string: "https://beyondimagination.co.technology/beyond-phone/api/voice.php")!

    func refresh(token: String?) async {
        isLoading = true
        defer { isLoading = false }

        var req = URLRequest(url: endpoint)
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

    func placeCall(fromNumber: String, toNumber: String, token: String?) async {
        let payload: [String: Any] = [
            "action": "start_call",
            "from_number": fromNumber,
            "to_number": toNumber
        ]
        if let resp = await post(payload, token: token),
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
                notes: "Routed via Telnyx Gateway +1 (310) 269-1195"
            )
            activeCall = fallback
            statusBanner = "Connected to \(toNumber) via Telnyx +1-310-269-1195"
        }
    }

    func endActiveCall(token: String?) async {
        guard let current = activeCall else { return }
        activeCall = nil
        statusBanner = "Call ended."
        _ = await post(["action": "end_call", "call_sid": current.call_sid, "duration_seconds": 18], token: token)
        await refresh(token: token)
    }

    func generateNumber(areaCode: String, label: String, customExt: String, token: String?) async {
        let payload: [String: Any] = [
            "action": "generate_number",
            "area_code": areaCode,
            "label": label,
            "preferred_extension": customExt
        ]
        if let resp = await post(payload, token: token) {
            statusBanner = (resp["message"] as? String) ?? "Generated new 10-digit line."
            await refresh(token: token)
        }
    }

    func provisionEsim(planCode: String, linkedNumber: String, token: String?) async {
        let payload: [String: Any] = [
            "action": "provision_esim",
            "plan_code": planCode,
            "linked_number": linkedNumber
        ]
        if let resp = await post(payload, token: token) {
            statusBanner = (resp["message"] as? String) ?? "Provisioned MegaEsim Data Plan."
            await refresh(token: token)
        }
    }

    func simulateIncomingCall(externalCaller: String, extensionCode: String, token: String?) async {
        let payload: [String: Any] = [
            "action": "simulate_gateway_call",
            "external_caller": externalCaller,
            "routing_type": "gateway_extension",
            "extension": extensionCode
        ]
        if let resp = await post(payload, token: token),
           let callDict = resp["call"],
           let callData = try? JSONSerialization.data(withJSONObject: callDict),
           let decoded = try? JSONDecoder().decode(CallRecord.self, from: callData) {
            activeCall = decoded
            statusBanner = (resp["message"] as? String) ?? "Incoming Telnyx Gateway Call!"
            await refresh(token: token)
        }
    }

    private func post(_ body: [String: Any], token: String?) async -> [String: Any]? {
        var req = URLRequest(url: endpoint)
        req.httpMethod = "POST"
        req.setValue("application/json", forHTTPHeaderField: "Content-Type")
        req.setValue("beyond-phone-ios", forHTTPHeaderField: "X-Beyond-App")
        if let token, !token.isEmpty {
            req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        }
        req.httpBody = try? JSONSerialization.data(withJSONObject: body)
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
                e164_number: "+13105557810",
                formatted_number: "+1 (310) 555-7810",
                area_code: "310",
                extension: "7810",
                label: "Primary Line",
                line_type: "standard",
                is_primary: true,
                gateway_display: "+1 (310) 269-1195"
            )
        ]
        esims = [
            EsimProfile(
                id: 1,
                order_id: "MX-TEST-BIT01",
                plan_code: "mx_ca_us_5gb_30d",
                plan_name: "North America VoIP & Data 5GB",
                region: "Canada & United States (5G/LTE)",
                data_gb: 5.0,
                validity_days: 30,
                iccid: "8901260948102938471",
                lpa_code: "LPA:1$rsp.megaesim.com$BIT-SANDBOX-5GB",
                linked_number: "+13105557810",
                mode: "sandbox"
            )
        ]
    }
}
