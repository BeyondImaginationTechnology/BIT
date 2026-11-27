import AVFoundation
import AudioToolbox
import Combine
import Foundation
import UIKit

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
    let data_used_gb: Double?
    let validity_days: Int
    let iccid: String
    let lpa_code: String
    let linked_number: String
    let mode: String
    let expires_at: String?
}

struct EsimPlanOption: Identifiable, Codable, Equatable {
    var id: String { plan_code }
    let plan_code: String
    let name: String
    let region: String
    let data_gb: Double
    let validity_days: Int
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
    let direction: String?
    let status: String
    let duration_seconds: Int?
    let bot_greeting: String?
    let notes: String
    let started_at: String?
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

private final class RingbackTonePlayer {
    private var engine: AVAudioEngine?
    private var isPlaying = false

    func start() {
        stop()
        let engine = AVAudioEngine()
        let sampleRate = 44100.0
        var sampleIndex: UInt64 = 0
        guard let format = AVAudioFormat(standardFormatWithSampleRate: sampleRate, channels: 1) else {
            return
        }

        let sourceNode = AVAudioSourceNode { _, _, frameCount, audioBufferList -> OSStatus in
            let ablPointer = UnsafeMutableAudioBufferListPointer(audioBufferList)
            let cycleSamples = UInt64(6.0 * sampleRate)
            let onSamples = UInt64(2.0 * sampleRate)

            for frame in 0..<Int(frameCount) {
                let posInCycle = sampleIndex % cycleSamples
                let sampleValue: Float
                if posInCycle < onSamples {
                    let t = Double(sampleIndex) / sampleRate
                    let tone = sin(2.0 * Double.pi * 440.0 * t) + sin(2.0 * Double.pi * 480.0 * t)
                    sampleValue = Float(tone * 0.08)
                } else {
                    sampleValue = 0.0
                }
                for buffer in ablPointer {
                    let buf = buffer.mData?.assumingMemoryBound(to: Float.self)
                    buf?[frame] = sampleValue
                }
                sampleIndex &+= 1
            }
            return noErr
        }

        engine.attach(sourceNode)
        engine.connect(sourceNode, to: engine.mainMixerNode, format: format)
        do {
            try engine.start()
            self.engine = engine
            self.isPlaying = true
        } catch {
            engine.stop()
        }
    }

    func stop() {
        guard isPlaying || engine != nil else { return }
        engine?.stop()
        engine = nil
        isPlaying = false
    }
}

@MainActor
final class BeyondPhoneStore: ObservableObject {
    @Published var numbers: [VirtualPhoneNumber] = []
    @Published var esims: [EsimProfile] = []
    @Published var esimCatalogue: [EsimPlanOption] = []
    @Published var callHistory: [CallRecord] = []
    @Published var activeCall: CallRecord?
    @Published var incomingCall: CallRecord?
    @Published var smsThreads: [SmsThreadItem] = []
    @Published var smsMessages: [SmsMessageItem] = []
    @Published var statusBanner: String = "Beyond Vancouver Gateway · CAN West · +1 (604) 258-6909"
    @Published var isLoading = false
    @Published var isMuted = false
    @Published var isSpeakerOn = true
    @Published var callElapsedSeconds = 0

    private let voiceEndpoint = URL(string: "https://beyondimagination.co.technology/beyond-phone/api/voice.php")!
    private let smsEndpoint = URL(string: "https://beyondimagination.co.technology/beyond-messages/api/messages.php")!
    private let speechSynthesizer = AVSpeechSynthesizer()
    private let ringbackPlayer = RingbackTonePlayer()
    private var callTimerTask: Task<Void, Never>?
    private var callPollTask: Task<Void, Never>?
    private var lastRequestError: String?

    private static let dtmfSoundIds: [String: SystemSoundID] = [
        "0": 1200, "1": 1201, "2": 1202, "3": 1203,
        "4": 1204, "5": 1205, "6": 1206, "7": 1207,
        "8": 1208, "9": 1209, "*": 1210, "#": 1211
    ]

    func playKeypadTone(_ digit: String) {
        if let soundId = Self.dtmfSoundIds[digit] {
            AudioServicesPlaySystemSound(soundId)
        }
        let generator = UIImpactFeedbackGenerator(style: .light)
        generator.impactOccurred()
    }

    func formattedElapsed(_ seconds: Int) -> String {
        let s = max(0, seconds)
        return String(format: "%02d:%02d", s / 60, s % 60)
    }

    func toggleMute() {
        isMuted.toggle()
        statusBanner = isMuted ? "Microphone muted" : "Microphone live"
    }

    func toggleSpeaker() {
        isSpeakerOn.toggle()
        configureAudioSession(speaker: isSpeakerOn)
        statusBanner = isSpeakerOn ? "Audio routed to Speaker" : "Audio routed to Earpiece"
    }

    private func configureAudioSession(speaker: Bool) {
        let session = AVAudioSession.sharedInstance()
        try? session.setCategory(.playAndRecord, mode: .voiceChat, options: [.allowBluetooth, .defaultToSpeaker])
        try? session.setActive(true)
        try? session.overrideOutputAudioPort(speaker ? .speaker : .none)
    }

    private func speakPrompt(_ text: String) {
        guard !text.isEmpty else { return }
        configureAudioSession(speaker: isSpeakerOn)
        if speechSynthesizer.isSpeaking {
            speechSynthesizer.stopSpeaking(at: .immediate)
        }
        let utterance = AVSpeechUtterance(string: text)
        utterance.voice = AVSpeechSynthesisVoice(language: "en-US")
        utterance.rate = 0.51
        speechSynthesizer.speak(utterance)
    }

    private func startCallTimer() {
        callTimerTask?.cancel()
        callElapsedSeconds = 0
        callTimerTask = Task { [weak self] in
            while !Task.isCancelled {
                try? await Task.sleep(nanoseconds: 1_000_000_000)
                guard let self, !Task.isCancelled else { break }
                self.callElapsedSeconds += 1
            }
        }
    }

    private func stopCallTimerAndAudio() {
        callTimerTask?.cancel()
        callTimerTask = nil
        callPollTask?.cancel()
        callPollTask = nil
        ringbackPlayer.stop()
        callElapsedSeconds = 0
        isMuted = false
        if speechSynthesizer.isSpeaking {
            speechSynthesizer.stopSpeaking(at: .immediate)
        }
        try? AVAudioSession.sharedInstance().setActive(false, options: .notifyOthersOnDeactivation)
    }

    private func startCallPolling(callSid: String, auth: BeyondPhoneAuth) {
        callPollTask?.cancel()
        let pollStart = Date()
        callPollTask = Task { [weak self] in
            while !Task.isCancelled {
                try? await Task.sleep(nanoseconds: 2_000_000_000)
                guard let self, !Task.isCancelled, self.activeCall?.call_sid == callSid else { break }

                if self.activeCall?.status == "ringing" && Date().timeIntervalSince(pollStart) >= 32 {
                    self.ringbackPlayer.stop()
                    await self.endActiveCall(auth: auth)
                    self.statusBanner = "No answer — timed out on CAN West Gateway"
                    break
                }

                guard let json = await self.authorizedData(url: self.voiceEndpoint, auth: auth) else {
                    continue
                }
                if let activeData = try? JSONSerialization.data(withJSONObject: json["active_calls"] ?? []),
                   let decodedActive = try? JSONDecoder().decode([CallRecord].self, from: activeData),
                   let match = decodedActive.first(where: { $0.call_sid == callSid }) {
                    let wasRinging = self.activeCall?.status == "ringing"
                    self.activeCall = match
                    if match.status == "in_progress" && wasRinging {
                        self.ringbackPlayer.stop()
                        self.startCallTimer()
                        self.statusBanner = "Connected to \(match.to_formatted) via Beyond Vancouver Gateway"
                    }
                    continue
                }

                if let histData = try? JSONSerialization.data(withJSONObject: json["call_history"] ?? []),
                   let decodedHist = try? JSONDecoder().decode([CallRecord].self, from: histData) {
                    self.callHistory = decodedHist
                    if let finished = decodedHist.first(where: { $0.call_sid == callSid }) {
                        self.stopCallTimerAndAudio()
                        self.activeCall = nil
                        self.statusBanner = finished.notes.isEmpty
                            ? (finished.status == "missed" ? "No answer" : "Call ended")
                            : finished.notes
                        break
                    }
                }
            }
        }
    }

    func refresh(auth: BeyondPhoneAuth) async {
        isLoading = true
        defer { isLoading = false }

        await refreshVoice(auth: auth)
        await refreshSms(auth: auth)
    }

    private func authorizedData(url: URL, method: String = "GET", payload: [String: Any]? = nil, auth: BeyondPhoneAuth) async -> [String: Any]? {
        lastRequestError = nil
        for attempt in 0..<2 {
            var req = URLRequest(url: url, cachePolicy: .reloadIgnoringLocalAndRemoteCacheData, timeoutInterval: 20)
            req.httpMethod = method
            req.setValue("beyond-phone-ios", forHTTPHeaderField: "X-Beyond-App")
            if method == "POST" {
                req.setValue("application/json", forHTTPHeaderField: "Content-Type")
                if let payload {
                    req.httpBody = try? JSONSerialization.data(withJSONObject: payload)
                }
            }
            if let token = auth.accessToken, !token.isEmpty {
                req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
            }

            guard let (data, resp) = try? await URLSession.shared.data(for: req),
                  let http = resp as? HTTPURLResponse else {
                return nil
            }

            if http.statusCode == 401 && attempt == 0 {
                if await auth.refreshAccessToken() != nil {
                    continue
                }
            }

            if (200..<300).contains(http.statusCode),
               let json = try? JSONSerialization.jsonObject(with: data) as? [String: Any] {
                return json
            }
            if let errJson = try? JSONSerialization.jsonObject(with: data) as? [String: Any],
               let errMsg = errJson["error"] as? String {
                lastRequestError = errMsg
                statusBanner = errMsg
            } else {
                let errMsg = "Beyond Gateway error (HTTP \(http.statusCode))"
                lastRequestError = errMsg
                statusBanner = errMsg
            }
            return nil
        }
        return nil
    }

    private func refreshVoice(auth: BeyondPhoneAuth) async {
        guard let json = await authorizedData(url: voiceEndpoint, auth: auth) else {
            if numbers.isEmpty {
                seedLocalFallback()
            }
            return
        }

        if let userDict = json["user"] as? [String: Any] {
            let isBearer = (userDict["is_bearer"] as? Bool) ?? false
            if isBearer || auth.isSignedIn {
                auth.updateProfile(
                    name: userDict["name"] as? String,
                    email: userDict["email"] as? String
                )
            }
        }

        if let numsData = try? JSONSerialization.data(withJSONObject: json["numbers"] ?? []),
           let decoded = try? JSONDecoder().decode([VirtualPhoneNumber].self, from: numsData) {
            numbers = decoded
        }
        if let catData = try? JSONSerialization.data(withJSONObject: json["esim_catalogue"] ?? []),
           let decodedCat = try? JSONDecoder().decode([EsimPlanOption].self, from: catData) {
            esimCatalogue = decodedCat
        }
        if let esimsData = try? JSONSerialization.data(withJSONObject: json["esims"] ?? []),
           let decodedEsims = try? JSONDecoder().decode([EsimProfile].self, from: esimsData) {
            esims = decodedEsims
        }
        if let activeData = try? JSONSerialization.data(withJSONObject: json["active_calls"] ?? []),
           let decodedActive = try? JSONDecoder().decode([CallRecord].self, from: activeData) {
            incomingCall = decodedActive.first(where: { $0.direction == "inbound" && $0.status == "ringing" })
        }
        if let histData = try? JSONSerialization.data(withJSONObject: json["call_history"] ?? []),
           let decodedHist = try? JSONDecoder().decode([CallRecord].self, from: histData) {
            callHistory = decodedHist
        }
    }

    private func refreshSms(auth: BeyondPhoneAuth) async {
        guard let json = await authorizedData(url: smsEndpoint, auth: auth) else {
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

    func messages(for threadKey: String) -> [SmsMessageItem] {
        smsMessages.filter { $0.thread_key == threadKey }
    }

    func placeCall(fromNumber: String, toNumber: String, auth: BeyondPhoneAuth) async {
        stopCallTimerAndAudio()
        let payload: [String: Any] = [
            "action": "start_call",
            "from_number": fromNumber,
            "to_number": toNumber
        ]
        configureAudioSession(speaker: isSpeakerOn)
        statusBanner = "Dialing \(toNumber) via Beyond Vancouver Gateway..."

        if let resp = await authorizedData(url: voiceEndpoint, method: "POST", payload: payload, auth: auth),
           let callDict = resp["call"],
           let callData = try? JSONSerialization.data(withJSONObject: callDict),
           let decoded = try? JSONDecoder().decode(CallRecord.self, from: callData) {
            activeCall = decoded
            if decoded.status == "ringing" {
                callTimerTask?.cancel()
                callElapsedSeconds = 0
                statusBanner = "Ringing \(decoded.to_formatted) via CAN West Gateway..."
                ringbackPlayer.start()
                startCallPolling(callSid: decoded.call_sid, auth: auth)
            } else {
                ringbackPlayer.stop()
                startCallTimer()
                statusBanner = (resp["message"] as? String) ?? "Call active"
                if let greeting = decoded.bot_greeting, !greeting.isEmpty {
                    speakPrompt(greeting)
                }
                if decoded.routing_mode == "outbound_gateway" {
                    startCallPolling(callSid: decoded.call_sid, auth: auth)
                }
            }
            await refreshVoice(auth: auth)
        } else if let serverErr = lastRequestError, !serverErr.isEmpty {
            stopCallTimerAndAudio()
            activeCall = nil
            statusBanner = serverErr
        } else {
            let fallback = CallRecord(
                call_sid: "CA-LOCAL-\(Int.random(in: 1000...9999))",
                from_number: fromNumber,
                from_formatted: fromNumber,
                to_number: toNumber,
                to_formatted: toNumber,
                gateway_extension: "0100",
                routing_mode: "beyond_gateway",
                direction: "outbound",
                status: "in_progress",
                duration_seconds: 0,
                bot_greeting: "Connecting call via Beyond Vancouver Gateway (CAN West) +1 (604) 258-6909 to \(toNumber).",
                notes: "Offline · Beyond Vancouver Gateway (CAN West) +1 (604) 258-6909",
                started_at: "Now"
            )
            activeCall = fallback
            startCallTimer()
            statusBanner = "Offline · Beyond Vancouver Gateway +1 (604) 258-6909"
            speakPrompt(fallback.bot_greeting ?? "")
        }
    }

    func answerIncomingCall(auth: BeyondPhoneAuth) async {
        guard let ringing = incomingCall else { return }
        let payload: [String: Any] = [
            "action": "answer_call",
            "call_sid": ringing.call_sid
        ]
        _ = await authorizedData(url: voiceEndpoint, method: "POST", payload: payload, auth: auth)
        activeCall = CallRecord(
            call_sid: ringing.call_sid,
            from_number: ringing.from_number,
            from_formatted: ringing.from_formatted,
            to_number: ringing.to_number,
            to_formatted: ringing.to_formatted,
            gateway_extension: ringing.gateway_extension,
            routing_mode: ringing.routing_mode,
            direction: "inbound",
            status: "in_progress",
            duration_seconds: 0,
            bot_greeting: nil,
            notes: ringing.notes,
            started_at: ringing.started_at
        )
        incomingCall = nil
        configureAudioSession(speaker: isSpeakerOn)
        startCallTimer()
        statusBanner = "Inbound call bridged via WebRTC"
        await refreshVoice(auth: auth)
    }

    func declineIncomingCall(auth: BeyondPhoneAuth) async {
        guard let ringing = incomingCall else { return }
        let payload: [String: Any] = [
            "action": "end_call",
            "call_sid": ringing.call_sid,
            "duration_seconds": 0
        ]
        _ = await authorizedData(url: voiceEndpoint, method: "POST", payload: payload, auth: auth)
        incomingCall = nil
        statusBanner = "Incoming call declined"
        await refreshVoice(auth: auth)
    }

    func simulateIncomingCall(auth: BeyondPhoneAuth) async {
        let ext = numbers.first(where: \.is_primary)?.ext ?? numbers.first?.ext ?? ""
        let payload: [String: Any] = [
            "action": "simulate_gateway_call",
            "routing_type": "gateway_extension",
            "extension": ext
        ]
        if let resp = await authorizedData(url: voiceEndpoint, method: "POST", payload: payload, auth: auth) {
            statusBanner = (resp["message"] as? String) ?? "Incoming test call ringing!"
            AudioServicesPlaySystemSound(1005)
            await refreshVoice(auth: auth)
        }
    }

    func endActiveCall(auth: BeyondPhoneAuth) async {
        guard let current = activeCall else { return }
        let elapsed = callElapsedSeconds
        stopCallTimerAndAudio()
        let payload: [String: Any] = [
            "action": "end_call",
            "call_sid": current.call_sid,
            "duration_seconds": elapsed
        ]
        _ = await authorizedData(url: voiceEndpoint, method: "POST", payload: payload, auth: auth)
        activeCall = nil
        statusBanner = "Call ended (\(formattedElapsed(elapsed)))"
        await refreshVoice(auth: auth)
    }

    func sendSms(fromNumber: String, toNumber: String, body: String, auth: BeyondPhoneAuth) async -> String? {
        let payload: [String: Any] = [
            "action": "send_sms",
            "from_number": fromNumber,
            "to_number": toNumber,
            "body": body
        ]
        if let json = await authorizedData(url: smsEndpoint, method: "POST", payload: payload, auth: auth) {
            statusBanner = (json["message"] as? String) ?? "SMS sent via Beyond Gateway"
            await refreshSms(auth: auth)
            return json["thread_key"] as? String
        }
        return nil
    }

    func provisionNumber(areaCode: String, label: String, lineType: String, ext: String, auth: BeyondPhoneAuth) async {
        let payload: [String: Any] = [
            "action": "generate_number",
            "area_code": areaCode,
            "label": label,
            "line_type": lineType,
            "preferred_extension": ext
        ]
        if let json = await authorizedData(url: voiceEndpoint, method: "POST", payload: payload, auth: auth) {
            statusBanner = (json["message"] as? String) ?? "Virtual line generated"
            await refresh(auth: auth)
        }
    }

    func setPrimaryNumber(numberId: Int, auth: BeyondPhoneAuth) async {
        let payload: [String: Any] = [
            "action": "set_primary_number",
            "number_id": numberId
        ]
        if let json = await authorizedData(url: voiceEndpoint, method: "POST", payload: payload, auth: auth) {
            statusBanner = (json["message"] as? String) ?? "Primary line updated"
            await refreshVoice(auth: auth)
        }
    }

    func releaseNumber(numberId: Int, auth: BeyondPhoneAuth) async {
        let payload: [String: Any] = [
            "action": "release_number",
            "number_id": numberId
        ]
        if let json = await authorizedData(url: voiceEndpoint, method: "POST", payload: payload, auth: auth) {
            statusBanner = (json["message"] as? String) ?? "Virtual number released"
            await refreshVoice(auth: auth)
        }
    }

    func orderEsim(planCode: String, linkedNumber: String, auth: BeyondPhoneAuth) async {
        let payload: [String: Any] = [
            "action": "provision_esim",
            "plan_code": planCode,
            "linked_number": linkedNumber
        ]
        if let json = await authorizedData(url: voiceEndpoint, method: "POST", payload: payload, auth: auth) {
            statusBanner = (json["message"] as? String) ?? "eSIM profile issued"
            await refreshVoice(auth: auth)
        }
    }

    private func seedLocalFallback() {
        numbers = [
            VirtualPhoneNumber(
                id: 1,
                e164_number: "+16042586909",
                formatted_number: "+1 (604) 258-6909",
                area_code: "604",
                ext: "6909",
                label: "Head Office (Vancouver, BC)",
                line_type: "standard",
                is_primary: true,
                gateway_display: "+1 (604) 258-6909"
            ),
            VirtualPhoneNumber(
                id: 2,
                e164_number: "+12364820613",
                formatted_number: "+1 (236) 482-0613",
                area_code: "236",
                ext: "0613",
                label: "BC Direct & PSTN Gateway",
                line_type: "standard",
                is_primary: false,
                gateway_display: "+1 (604) 258-6909"
            ),
            VirtualPhoneNumber(
                id: 3,
                e164_number: "+16133047810",
                formatted_number: "+1 (613) 304-7810",
                area_code: "613",
                ext: "7810",
                label: "Personal Line (Porting Dec 2)",
                line_type: "standard",
                is_primary: false,
                gateway_display: "+1 (604) 258-6909"
            )
        ]
        esimCatalogue = [
            EsimPlanOption(plan_code: "mx_ca_10gb_30d", name: "Canada Coast-to-Coast 10GB", region: "Canada Nationwide (5G/LTE)", data_gb: 10.0, validity_days: 30),
            EsimPlanOption(plan_code: "mx_ca_us_5gb_30d", name: "North America VoIP & Data 5GB", region: "Canada & United States (5G/LTE)", data_gb: 5.0, validity_days: 30),
            EsimPlanOption(plan_code: "mx_global_20gb_30d", name: "Global Roaming + VoIP Mesh 20GB", region: "130+ Countries Global Roaming", data_gb: 20.0, validity_days: 30)
        ]
        esims = [
            EsimProfile(
                id: 1,
                order_id: "MX-CA-10GB-ACTIVE",
                plan_code: "mx_ca_10gb_30d",
                plan_name: "Canada Coast-to-Coast 10GB",
                region: "Canada Nationwide (5G/LTE)",
                data_gb: 10.0,
                data_used_gb: 0.1,
                validity_days: 30,
                iccid: "891850000088858667",
                lpa_code: "LPA:1$rsp.megaesim.com$DA7BC11BC7DED1AD",
                linked_number: "+16042586909",
                mode: "live",
                expires_at: "2027-05-25"
            )
        ]
        smsThreads = [
            SmsThreadItem(
                thread_key: "+16042586909|+16135550199",
                my_line: "+16042586909",
                my_line_formatted: "+1 (604) 258-6909",
                my_extension: "6909",
                peer_number: "+16135550199",
                peer_formatted: "+1 (613) 555-0199",
                last_message: "Echo Test Line EXT 0199 is online. Tap to test two-way SMS & Voice over your 10GB MegaEsim!",
                last_direction: "inbound",
                routing_mode: "internal_network",
                updated_at: "Now"
            )
        ]
        smsMessages = [
            SmsMessageItem(
                id: 1,
                message_sid: "SM-LOCAL-1",
                thread_key: "+16042586909|+16135550199",
                peer_number: "+16135550199",
                peer_formatted: "+1 (613) 555-0199",
                direction: "inbound",
                routing_mode: "internal_network",
                body: "Echo Test Line EXT 0199 is online. Reply here to test instant two-way SMS routing!",
                created_at: "Now"
            )
        ]
    }
}
