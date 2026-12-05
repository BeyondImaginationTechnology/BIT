import AVFoundation
import AudioToolbox
import Combine
import Foundation
import TelnyxRTC
import UIKit
import UserNotifications

struct VirtualPhoneNumber: Identifiable, Codable, Equatable {
    let id: Int
    let e164_number: String
    let formatted_number: String
    let area_code: String
    let ext: String
    let label: String
    let line_type: String
    let caller_name: String?
    let port_status: String?
    let is_primary: Bool
    let gateway_display: String

    var isPendingPort: Bool {
        port_status == "pending_port" || line_type == "pending_port"
    }

    enum CodingKeys: String, CodingKey {
        case id, e164_number, formatted_number, area_code
        case ext = "extension"
        case label, line_type, caller_name, port_status, is_primary, gateway_display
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
    let caller_name: String?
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

private final class BeyondNotificationDelegate: NSObject, UNUserNotificationCenterDelegate {
    static let shared = BeyondNotificationDelegate()

    func userNotificationCenter(
        _ center: UNUserNotificationCenter,
        willPresent notification: UNNotification,
        withCompletionHandler completionHandler: @escaping (UNNotificationPresentationOptions) -> Void
    ) {
        completionHandler([.banner, .list, .sound, .badge])
    }
}

@MainActor
final class BeyondPhoneStore: ObservableObject, TxClientDelegate {
    @Published var numbers: [VirtualPhoneNumber] = []
    @Published var esims: [EsimProfile] = []
    @Published var esimCatalogue: [EsimPlanOption] = []
    @Published var callHistory: [CallRecord] = []
    @Published var activeCall: CallRecord?
    @Published var incomingCall: CallRecord?
    @Published var smsThreads: [SmsThreadItem] = []
    @Published var smsMessages: [SmsMessageItem] = []
    @Published var isAdmin = false
    @Published var statusBanner: String = "Toll-Free +1 (833) 777-0504 · West +1 (236) 482-0613 · East +1 (613) 304-7810"
    @Published var isLoading = false
    @Published var isMuted = false
    @Published var isSpeakerOn = true
    @Published var callElapsedSeconds = 0

    private let voiceEndpoint = URL(string: "https://beyondimagination.co.technology/beyond-phone/api/voice.php")!
    private let smsEndpoint = URL(string: "https://beyondimagination.co.technology/beyond-messages/api/messages.php")!
    private static let retiredSmsNumbers: Set<String> = ["+16135550100", "+16135550199"]
    private var callTimerTask: Task<Void, Never>?
    private var lastRequestError: String?
    private var telnyxClient: TxClient?
    private var telnyxCall: Call?
    private var incomingTelnyxCall: Call?
    private var telnyxCallId: UUID?
    private var telnyxIsReady = false
    private var telnyxReadyContinuation: CheckedContinuation<Void, Error>?
    private var activeCallAuth: BeyondPhoneAuth?
    private var isFinishingCall = false
    private var isPlacingCall = false
    private var lastKnownInboundSmsId: Int = 0
    private var hasLoadedInitialSms = false
    private var lastNotifiedCallSid: String = ""
    private var pollingTask: Task<Void, Never>?

    func requestNotificationPermission() {
        let center = UNUserNotificationCenter.current()
        center.delegate = BeyondNotificationDelegate.shared
        center.requestAuthorization(options: [.alert, .sound, .badge]) { _, _ in }
    }

    func startRealtimeListener(auth: BeyondPhoneAuth) {
        pollingTask?.cancel()
        pollingTask = Task { [weak self] in
            guard let self else { return }
            try? await self.ensureTelnyxReady(auth: auth)
            while !Task.isCancelled {
                try? await Task.sleep(nanoseconds: 5_000_000_000)
                guard !Task.isCancelled else { break }
                await self.refreshVoice(auth: auth)
                await self.refreshSms(auth: auth)
            }
        }
    }

    private func postLocalNotification(title: String, body: String) {
        let content = UNMutableNotificationContent()
        content.title = title
        content.body = body
        content.sound = .default
        let request = UNNotificationRequest(
            identifier: "beyond-phone-\(UUID().uuidString)",
            content: content,
            trigger: nil
        )
        UNUserNotificationCenter.current().add(request)
    }

    private static let dtmfSoundIds: [String: SystemSoundID] = [
        "0": 1200, "1": 1201, "2": 1202, "3": 1203,
        "4": 1204, "5": 1205, "6": 1206, "7": 1207,
        "8": 1208, "9": 1209, "*": 1210, "#": 1211
    ]

    func playKeypadTone(_ digit: String) {
        if let soundId = Self.dtmfSoundIds[digit] {
            AudioServicesPlaySystemSound(soundId)
        }
        if activeCall?.status == "in_progress" {
            telnyxCall?.dtmf(dtmf: digit)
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
        if isMuted {
            telnyxCall?.muteAudio()
        } else {
            telnyxCall?.unmuteAudio()
        }
        statusBanner = isMuted ? "Microphone muted" : "Microphone live"
    }

    func toggleSpeaker() {
        isSpeakerOn.toggle()
        configureAudioSession(speaker: isSpeakerOn)
        statusBanner = isSpeakerOn ? "Audio routed to Speaker" : "Audio routed to Earpiece"
    }

    private func ensureMicrophonePermission() async -> Bool {
        await withCheckedContinuation { continuation in
            AVAudioSession.sharedInstance().requestRecordPermission { granted in
                continuation.resume(returning: granted)
            }
        }
    }

    private func configureAudioSession(speaker: Bool) {
        let session = AVAudioSession.sharedInstance()
        try? session.setCategory(.playAndRecord, mode: .voiceChat, options: [.allowBluetooth, .defaultToSpeaker])
        try? session.setActive(true)
        telnyxClient?.enableAudioSession(audioSession: session)
        try? session.overrideOutputAudioPort(speaker ? .speaker : .none)
        if speaker {
            telnyxClient?.setSpeaker()
        } else {
            telnyxClient?.setEarpiece()
        }
    }

    private func ensureTelnyxReady(auth: BeyondPhoneAuth) async throws {
        if telnyxIsReady { return }
        guard let tokenResponse = await authorizedData(
            url: voiceEndpoint,
            method: "POST",
            payload: ["action": "voice_token"],
            auth: auth
        ), let token = tokenResponse["token"] as? String, !token.isEmpty else {
            throw NSError(
                domain: "BeyondPhone",
                code: 1,
                userInfo: [NSLocalizedDescriptionKey: lastRequestError ?? "Could not obtain a Telnyx WebRTC session token."]
            )
        }

        let client = TxClient()
        client.delegate = self
        telnyxClient = client
        let config = TxConfig(token: token)

        try await withCheckedThrowingContinuation { (continuation: CheckedContinuation<Void, Error>) in
            telnyxReadyContinuation = continuation
            do {
                try client.connect(txConfig: config)
            } catch {
                completeTelnyxReady(.failure(error))
                return
            }

            Task { @MainActor [weak self] in
                try? await Task.sleep(nanoseconds: 20_000_000_000)
                guard let self, self.telnyxReadyContinuation != nil else { return }
                self.completeTelnyxReady(.failure(NSError(
                    domain: "BeyondPhone",
                    code: 2,
                    userInfo: [NSLocalizedDescriptionKey: "Timed out connecting to Telnyx WebRTC."]
                )))
            }
        }
    }

    private func completeTelnyxReady(_ result: Result<Void, Error>) {
        guard let continuation = telnyxReadyContinuation else { return }
        telnyxReadyContinuation = nil
        switch result {
        case .success:
            telnyxIsReady = true
            continuation.resume()
        case .failure(let error):
            telnyxIsReady = false
            telnyxClient?.disconnect()
            telnyxClient = nil
            continuation.resume(throwing: error)
        }
    }

    @discardableResult
    private func updateCallState(_ status: String, auth: BeyondPhoneAuth) async -> Bool {
        guard let current = activeCall else { return false }
        let payload: [String: Any] = [
            "action": "update_call_state",
            "call_sid": current.call_sid,
            "status": status,
            "duration_seconds": status == "completed" ? callElapsedSeconds : 0
        ]
        return await authorizedData(url: voiceEndpoint, method: "POST", payload: payload, auth: auth) != nil
    }

    private func handleTelnyxCallState(_ status: String, callId: UUID) {
        guard callId == telnyxCallId, let current = activeCall else { return }
        switch status {
        case "active":
            guard current.status != "in_progress" else { return }
            configureAudioSession(speaker: isSpeakerOn)
            telnyxCall?.unmuteAudio()
            activeCall = CallRecord(
                call_sid: current.call_sid,
                from_number: current.from_number,
                from_formatted: current.from_formatted,
                caller_name: current.caller_name,
                to_number: current.to_number,
                to_formatted: current.to_formatted,
                gateway_extension: current.gateway_extension,
                routing_mode: current.routing_mode,
                direction: current.direction,
                status: "in_progress",
                duration_seconds: 0,
                bot_greeting: nil,
                notes: current.notes,
                started_at: current.started_at
            )
            startCallTimer()
            statusBanner = "Connected to \(current.to_formatted) through Telnyx WebRTC"
            if let auth = activeCallAuth {
                Task { await updateCallState("in_progress", auth: auth) }
            }
        case "held":
            statusBanner = "Call on hold"
        case "done":
            let finalStatus = current.status == "in_progress" ? "completed" : "missed"
            if let auth = activeCallAuth {
                Task { await finishTelnyxCall(finalStatus, auth: auth) }
            }
        case "dropped":
            if let auth = activeCallAuth {
                Task { await finishTelnyxCall("failed", auth: auth) }
            }
        default:
            break
        }
    }

    private func finishTelnyxCall(_ status: String, auth: BeyondPhoneAuth) async {
        guard !isFinishingCall, activeCall != nil else { return }
        isFinishingCall = true
        if status == "failed" {
            telnyxCall?.hangup()
        }
        let stateSaved = await updateCallState(status, auth: auth)
        let elapsed = callElapsedSeconds
        stopCallTimerAndAudio()
        telnyxCall = nil
        telnyxCallId = nil
        activeCall = nil
        activeCallAuth = nil
        isFinishingCall = false
        let finalMessage = status == "completed"
            ? "Call ended (\(formattedElapsed(elapsed)))"
            : (status == "missed" ? "No answer" : "Call failed")
        statusBanner = stateSaved ? finalMessage : "\(finalMessage). \(lastRequestError ?? "Call status could not be saved.")"
        await refreshVoice(auth: auth)
    }

    nonisolated func onSocketConnected() {}

    nonisolated func onSocketDisconnected() {
        Task { @MainActor [weak self] in
            self?.telnyxIsReady = false
        }
    }

    nonisolated func onClientError(error: Error) {
        let message = error.localizedDescription
        Task { @MainActor [weak self] in
            guard let self else { return }
            self.completeTelnyxReady(.failure(NSError(
                domain: "BeyondPhone",
                code: 3,
                userInfo: [NSLocalizedDescriptionKey: message]
            )))
            if let auth = self.activeCallAuth {
                self.statusBanner = message
                Task { await self.finishTelnyxCall("failed", auth: auth) }
            } else {
                self.statusBanner = message
            }
        }
    }

    nonisolated func onClientReady() {
        Task { @MainActor [weak self] in
            self?.completeTelnyxReady(.success(()))
        }
    }

    nonisolated func onPushDisabled(success: Bool, message: String) {}

    nonisolated func onSessionUpdated(sessionId: String) {}

    nonisolated func onCallStateUpdated(callState: CallState, callId: UUID) {
        let state: String
        switch callState {
        case .ACTIVE:
            state = "active"
        case .HELD:
            state = "held"
        case .DONE:
            state = "done"
        case .DROPPED:
            state = "dropped"
        default:
            state = "other"
        }
        Task { @MainActor [weak self] in
            self?.handleTelnyxCallState(state, callId: callId)
        }
    }

    nonisolated func onIncomingCall(call: Call) {
        let callerNum = call.callInfo?.callerNumber ?? "Unknown Caller"
        let callerName = call.callInfo?.callerName ?? callerNum
        let callUuid = call.callInfo?.callId ?? UUID()
        Task { @MainActor [weak self] in
            guard let self else { return }
            self.incomingTelnyxCall = call
            self.telnyxCallId = callUuid
            self.incomingCall = CallRecord(
                call_sid: "WEBRTC-\(callUuid.uuidString)",
                from_number: callerNum,
                from_formatted: callerName,
                caller_name: "Beyond Phone",
                to_number: "+12364820613",
                to_formatted: "+1 (236) 482-0613",
                gateway_extension: "0613",
                routing_mode: "live_webrtc",
                direction: "inbound",
                status: "ringing",
                duration_seconds: 0,
                bot_greeting: nil,
                notes: "Incoming Telnyx WebRTC Call",
                started_at: nil
            )
            self.statusBanner = "Incoming call from \(callerName)"
            AudioServicesPlaySystemSound(1005)
            self.postLocalNotification(
                title: "Incoming Beyond Phone Call",
                body: "\(callerName) is calling you"
            )
        }
    }

    nonisolated func onRemoteCallEnded(callId: UUID, reason: CallTerminationReason?) {
        Task { @MainActor [weak self] in
            guard let self else { return }
            if self.incomingTelnyxCall?.callInfo?.callId == callId {
                self.incomingTelnyxCall = nil
                self.incomingCall = nil
                self.statusBanner = "Missed incoming call"
            } else {
                self.handleTelnyxCallState("done", callId: callId)
            }
        }
    }

    nonisolated func onPushCall(call: Call) {
        onIncomingCall(call: call)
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
        callElapsedSeconds = 0
        isMuted = false
        let session = AVAudioSession.sharedInstance()
        telnyxClient?.disableAudioSession(audioSession: session)
        try? session.setActive(false, options: .notifyOthersOnDeactivation)
    }

    func refresh(auth: BeyondPhoneAuth) async {
        isLoading = true
        defer { isLoading = false }

        await refreshVoice(auth: auth)
        await refreshSms(auth: auth)
    }

    private func authorizedData(
        url: URL,
        method: String = "GET",
        payload: [String: Any]? = nil,
        auth: BeyondPhoneAuth,
        onError: ((String) -> Void)? = nil
    ) async -> [String: Any]? {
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
                onError?("No response from Beyond Messages. Check the conversation before retrying.")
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
                onError?(errMsg)
            } else {
                let errMsg = "Beyond Gateway error (HTTP \(http.statusCode))"
                lastRequestError = errMsg
                statusBanner = errMsg
                onError?(errMsg)
            }
            return nil
        }
        return nil
    }

    private func refreshVoice(auth: BeyondPhoneAuth) async {
        guard let json = await authorizedData(url: voiceEndpoint, auth: auth) else {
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

        if let adminFlag = json["is_admin"] as? Bool {
            isAdmin = adminFlag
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
            if let serverRinging = decodedActive.first(where: { $0.direction == "inbound" && $0.status == "ringing" }) {
                if incomingCall == nil {
                    incomingCall = serverRinging
                }
                if lastNotifiedCallSid != serverRinging.call_sid {
                    lastNotifiedCallSid = serverRinging.call_sid
                    AudioServicesPlaySystemSound(1005)
                    postLocalNotification(
                        title: "Incoming Beyond Phone Call",
                        body: "\(serverRinging.from_formatted) is calling"
                    )
                }
            } else if incomingTelnyxCall == nil {
                incomingCall = nil
            }
        }
        if let histData = try? JSONSerialization.data(withJSONObject: json["call_history"] ?? []),
           let decodedHist = try? JSONDecoder().decode([CallRecord].self, from: histData) {
            callHistory = decodedHist
        }
    }

    func refreshSms(auth: BeyondPhoneAuth) async {
        guard let json = await authorizedData(url: smsEndpoint, auth: auth) else {
            return
        }
        if let thData = try? JSONSerialization.data(withJSONObject: json["threads"] ?? []),
           let decodedTh = try? JSONDecoder().decode([SmsThreadItem].self, from: thData) {
            smsThreads = decodedTh.filter { !Self.retiredSmsNumbers.contains($0.peer_number) }
        }
        if let msgData = try? JSONSerialization.data(withJSONObject: json["messages"] ?? []),
           let allMessages = try? JSONDecoder().decode([SmsMessageItem].self, from: msgData) {
            let decodedMsg = allMessages.filter { !Self.retiredSmsNumbers.contains($0.peer_number) }
            let newestInbound = decodedMsg.filter { $0.direction == "inbound" }.max(by: { $0.id < $1.id })
            if hasLoadedInitialSms, let inbound = newestInbound, inbound.id > lastKnownInboundSmsId {
                AudioServicesPlaySystemSound(1007)
                postLocalNotification(
                    title: "New Text from \(inbound.peer_formatted)",
                    body: inbound.body
                )
            }
            if let maxId = newestInbound?.id {
                lastKnownInboundSmsId = max(lastKnownInboundSmsId, maxId)
            }
            hasLoadedInitialSms = true
            smsMessages = decodedMsg
        }
    }

    func messages(for threadKey: String) -> [SmsMessageItem] {
        smsMessages.filter { $0.thread_key == threadKey }
    }

    func placeCall(fromNumber: String, toNumber: String, auth: BeyondPhoneAuth) async {
        guard activeCall == nil, !isPlacingCall else { return }
        isPlacingCall = true
        defer { isPlacingCall = false }
        stopCallTimerAndAudio()
        guard await ensureMicrophonePermission() else {
            statusBanner = "Microphone permission is required for voice calls. Enable it in iPhone Settings → Beyond Phone."
            return
        }
        statusBanner = "Connecting to Telnyx WebRTC..."
        do {
            try await ensureTelnyxReady(auth: auth)
            configureAudioSession(speaker: isSpeakerOn)
            let payload: [String: Any] = [
                "action": "start_call",
                "transport": "webrtc_client",
                "from_number": fromNumber,
                "to_number": toNumber
            ]
            guard let response = await authorizedData(
                url: voiceEndpoint,
                method: "POST",
                payload: payload,
                auth: auth
            ), let callDict = response["call"],
               let callData = try? JSONSerialization.data(withJSONObject: callDict),
               let decoded = try? JSONDecoder().decode(CallRecord.self, from: callData) else {
                throw NSError(
                    domain: "BeyondPhone",
                    code: 4,
                    userInfo: [NSLocalizedDescriptionKey: lastRequestError ?? "Could not create the call."]
                )
            }

            activeCall = decoded
            activeCallAuth = auth
            isFinishingCall = false
            let callId = UUID()
            telnyxCallId = callId
            telnyxCall = try telnyxClient?.newCall(
                callerName: decoded.caller_name ?? "Beyond Phone",
                callerNumber: decoded.from_number.filter(\.isNumber),
                destinationNumber: decoded.to_number.filter(\.isNumber),
                callId: callId
            )
            guard telnyxCall != nil else {
                throw NSError(
                    domain: "BeyondPhone",
                    code: 5,
                    userInfo: [NSLocalizedDescriptionKey: "Telnyx could not start the WebRTC call."]
                )
            }
            configureAudioSession(speaker: isSpeakerOn)
            statusBanner = "Calling \(decoded.to_formatted) through Telnyx WebRTC..."
            await refreshVoice(auth: auth)
        } catch {
            isFinishingCall = true
            telnyxCall?.hangup()
            if activeCall != nil {
                await updateCallState("failed", auth: auth)
            }
            stopCallTimerAndAudio()
            telnyxCall = nil
            telnyxCallId = nil
            activeCall = nil
            activeCallAuth = nil
            isFinishingCall = false
            statusBanner = error.localizedDescription
        }
    }

    func answerIncomingCall(auth: BeyondPhoneAuth) async {
        guard let ringing = incomingCall else { return }
        if let call = incomingTelnyxCall {
            configureAudioSession(speaker: isSpeakerOn)
            telnyxCall = call
            telnyxCallId = call.callInfo?.callId
            incomingTelnyxCall = nil
            activeCallAuth = auth
            call.answer()
            activeCall = CallRecord(
                call_sid: ringing.call_sid,
                from_number: ringing.from_number,
                from_formatted: ringing.from_formatted,
                caller_name: ringing.caller_name,
                to_number: ringing.to_number,
                to_formatted: ringing.to_formatted,
                gateway_extension: ringing.gateway_extension,
                routing_mode: ringing.routing_mode,
                direction: "inbound",
                status: "in_progress",
                duration_seconds: 0,
                bot_greeting: nil,
                notes: "Live 2-Way WebRTC Audio Connected",
                started_at: ringing.started_at
            )
            incomingCall = nil
            startCallTimer()
            statusBanner = "Connected to \(ringing.from_formatted)"
            return
        }
        statusBanner = "Waiting for WebRTC media leg from \(ringing.from_formatted)..."
    }

    func declineIncomingCall(auth: BeyondPhoneAuth) async {
        guard let ringing = incomingCall else { return }
        incomingTelnyxCall?.hangup()
        incomingTelnyxCall = nil
        if !ringing.call_sid.hasPrefix("WEBRTC-") {
            let payload: [String: Any] = [
                "action": "end_call",
                "call_sid": ringing.call_sid,
                "duration_seconds": 0
            ]
            _ = await authorizedData(url: voiceEndpoint, method: "POST", payload: payload, auth: auth)
        }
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
        let finalStatus = current.status == "in_progress" ? "completed" : "missed"
        isFinishingCall = true
        telnyxCall?.hangup()
        let stateSaved = await updateCallState(finalStatus, auth: auth)
        stopCallTimerAndAudio()
        telnyxCall = nil
        telnyxCallId = nil
        activeCall = nil
        activeCallAuth = nil
        isFinishingCall = false
        let finalMessage = finalStatus == "completed"
            ? "Call ended (\(formattedElapsed(elapsed)))"
            : "No answer"
        statusBanner = stateSaved ? finalMessage : "\(finalMessage). \(lastRequestError ?? "Call status could not be saved.")"
        await refreshVoice(auth: auth)
    }

    func sendSms(fromNumber: String, toNumber: String, body: String, auth: BeyondPhoneAuth) async -> String? {
        let payload: [String: Any] = [
            "action": "send_sms",
            "from_number": fromNumber,
            "to_number": toNumber,
            "body": body
        ]
        var failure = "Could not send the SMS."
        guard let json = await authorizedData(
            url: smsEndpoint,
            method: "POST",
            payload: payload,
            auth: auth,
            onError: { failure = $0 }
        ) else {
            return failure
        }
        statusBanner = (json["message"] as? String) ?? "SMS sent via Beyond Gateway"
        await refreshSms(auth: auth)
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
                e164_number: "+12364820613",
                formatted_number: "+1 (236) 482-0613",
                area_code: "236",
                ext: "0613",
                label: "Beyond West Gateway (CAN/US West)",
                line_type: "carrier",
                caller_name: "Beyond Phone",
                port_status: "active",
                is_primary: true,
                gateway_display: "+1 (236) 482-0613"
            ),
            VirtualPhoneNumber(
                id: 2,
                e164_number: "+16133047810",
                formatted_number: "+1 (613) 304-7810",
                area_code: "613",
                ext: "7810",
                label: "Beyond East Gateway (CAN/US East)",
                line_type: "carrier",
                caller_name: "Beyond Phone",
                port_status: "active",
                is_primary: false,
                gateway_display: "+1 (613) 304-7810"
            ),
            VirtualPhoneNumber(
                id: 3,
                e164_number: "+18337770504",
                formatted_number: "+1 (833) 777-0504",
                area_code: "833",
                ext: "0504",
                label: "Beyond Customer Service (Toll-Free)",
                line_type: "toll_free",
                caller_name: "Beyond Phone",
                port_status: "active",
                is_primary: false,
                gateway_display: "+1 (833) 777-0504"
            ),
            VirtualPhoneNumber(
                id: 4,
                e164_number: "+16042586909",
                formatted_number: "+1 (604) 258-6909",
                area_code: "604",
                ext: "1604",
                label: "Personal Main Line",
                line_type: "personal",
                caller_name: "Grégoire Rosier",
                port_status: "active",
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
                linked_number: "+12364820613",
                mode: "live",
                expires_at: "2027-05-25"
            )
        ]
        smsThreads = [
            SmsThreadItem(
                thread_key: "+12364820613|+16135550199",
                my_line: "+12364820613",
                my_line_formatted: "+1 (236) 482-0613",
                my_extension: "0613",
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
                thread_key: "+12364820613|+16135550199",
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
