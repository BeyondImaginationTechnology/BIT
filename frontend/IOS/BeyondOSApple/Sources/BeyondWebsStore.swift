import Combine
import Foundation

@MainActor
final class BeyondWebsStore: ObservableObject {
    @Published var currentRequest: BeyondWebsSessionRequest?
    @Published var vpn: BeyondWebsVPN?
    @Published var botAgent: BeyondWebsBotAgent?
    @Published var selectedFlavour = "Home"
    @Published var selectedPlan = "Build"
    @Published var selectedWorkMode = "developer"
    @Published var isLoading = false
    @Published var isBusy = false
    @Published var statusMessage: String?
    @Published var errorMessage: String?
    @Published var activeDesktopTicket: BeyondWebsTicketResponse?

    private let audience = "beyond-webs-ios"
    private let sessionEndpoint = URL(string: "https://beyondimagination.co.technology/beyond-webs/api/session.php")!

    var isConfigurationLocked: Bool {
        guard let req = currentRequest else { return false }
        return req.status != "requested" && req.status != "stopped"
    }

    var isConfigurationUnchanged: Bool {
        guard let req = currentRequest else { return false }
        return (req.status == "requested" || req.status == "stopped")
            && req.flavour == selectedFlavour
            && req.plan == selectedPlan
            && req.workMode == selectedWorkMode
    }

    func refresh(token: String) async {
        isLoading = true
        errorMessage = nil
        defer { isLoading = false }

        var request = URLRequest(url: sessionEndpoint)
        request.httpMethod = "GET"
        request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        request.setValue(audience, forHTTPHeaderField: "X-Beyond-App")
        request.cachePolicy = .reloadIgnoringLocalCacheData

        do {
            let (data, response) = try await URLSession.shared.data(for: request)
            guard let http = response as? HTTPURLResponse else {
                errorMessage = "Could not reach Beyond Webs."
                return
            }
            let decoded = try JSONDecoder().decode(BeyondWebsStateResponse.self, from: data)
            if http.statusCode != 200 {
                errorMessage = decoded.error ?? "Could not load your VPS session."
                return
            }
            applyState(decoded)
        } catch {
            errorMessage = "Could not load VPS session status."
        }
    }

    func toggleVPN(token: String) async {
        isBusy = true
        errorMessage = nil
        statusMessage = "Updating Beyond VPN mesh tunnel…"
        defer { isBusy = false }

        let payload: [String: Any] = ["action": "vpn-toggle"]
        await performPost(token: token, payload: payload, successMessage: (vpn?.status == "connected") ? "Beyond VPN disconnected." : "Secure Beyond VPN tunnel connected.")
    }

    func setVPNProtocol(token: String, proto: String) async {
        isBusy = true
        errorMessage = nil
        statusMessage = "Switching VPN protocol to \(proto)…"
        defer { isBusy = false }

        let payload: [String: Any] = ["action": "vpn-protocol", "protocol": proto]
        await performPost(token: token, payload: payload, successMessage: "VPN protocol switched to \(proto).")
    }

    func deployBot(token: String, tier: String = "automate") async {
        isBusy = true
        errorMessage = nil
        statusMessage = "Deploying Jaguar Automate meta app…"
        defer { isBusy = false }

        let payload: [String: Any] = ["action": "bot-deploy", "tier": "automate"]
        await performPost(token: token, payload: payload, successMessage: "Successfully deployed Jaguar Automate! Meta app ready for user tax account setup automation.")
    }

    func rechargeBot(token: String, hours: Double = 100.0) async {
        isBusy = true
        errorMessage = nil
        statusMessage = "Recharging bot battery pack…"
        defer { isBusy = false }

        let payload: [String: Any] = ["action": "bot-recharge", "hours": hours]
        await performPost(token: token, payload: payload, successMessage: "⚡ Battery recharged! Energy restored.")
    }

    func setBotMode(token: String, mode: String) async {
        isBusy = true
        errorMessage = nil
        defer { isBusy = false }

        let payload: [String: Any] = ["action": "bot-mode", "mode": mode]
        await performPost(token: token, payload: payload, successMessage: "Power mode set to \(mode).")
    }

    func drainBot(token: String, percent: Int = 15) async {
        isBusy = true
        errorMessage = nil
        statusMessage = "Executing tax account setup automation step…"
        defer { isBusy = false }

        let payload: [String: Any] = ["action": "bot-drain", "percent": percent]
        await performPost(token: token, payload: payload, successMessage: "Tax account automation step executed. Battery drained by \(percent)%.")
    }

    func saveConfiguration(token: String) async {
        isBusy = true
        errorMessage = nil
        statusMessage = "Saving your BIT OS configuration…"
        defer { isBusy = false }

        let payload: [String: Any] = [
            "action": "save",
            "flavour": selectedFlavour,
            "plan": selectedPlan,
            "work_mode": selectedWorkMode
        ]
        await performPost(token: token, payload: payload, successMessage: "Saved \(selectedFlavour) · \(selectedPlan) to your Beyond ID.")
    }

    func startSession(token: String) async {
        isBusy = true
        errorMessage = nil
        statusMessage = "Google Cloud is provisioning your \(selectedFlavour) VPS…"
        defer { isBusy = false }

        let acceptRate = currentRequest?.hourlyRate ?? "accept"
        let payload: [String: Any] = [
            "action": "start",
            "accept_rate": acceptRate
        ]
        await performPost(token: token, payload: payload, successMessage: "VPS session is running and ready for remote desktop connection.", timeout: 280)
    }

    func stopSession(token: String) async {
        isBusy = true
        errorMessage = nil
        statusMessage = "Stopping your VPS session…"
        defer { isBusy = false }

        let payload: [String: Any] = [
            "action": "stop"
        ]
        await performPost(token: token, payload: payload, successMessage: "VPS session stopped. Your disk is retained for your next session.", timeout: 120)
    }

    func openDesktop(token: String) async {
        isBusy = true
        errorMessage = nil
        statusMessage = "Requesting protected desktop ticket…"
        defer { isBusy = false }

        var components = URLComponents(url: sessionEndpoint, resolvingAgainstBaseURL: false)!
        components.queryItems = [URLQueryItem(name: "action", value: "access-ticket")]
        guard let url = components.url else { return }

        var request = URLRequest(url: url)
        request.httpMethod = "GET"
        request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        request.setValue(audience, forHTTPHeaderField: "X-Beyond-App")
        request.cachePolicy = .reloadIgnoringLocalCacheData

        do {
            let (data, response) = try await URLSession.shared.data(for: request)
            guard let http = response as? HTTPURLResponse else {
                errorMessage = "Could not connect to desktop gateway."
                return
            }
            if http.statusCode != 200 {
                let err = try? JSONDecoder().decode(BeyondWebsStateResponse.self, from: data)
                errorMessage = err?.error ?? "Could not authorize desktop access."
                return
            }
            let ticket = try JSONDecoder().decode(BeyondWebsTicketResponse.self, from: data)
            statusMessage = nil
            activeDesktopTicket = ticket
        } catch {
            errorMessage = "Could not authorize BIT OS remote desktop."
        }
    }

    private func performPost(token: String, payload: [String: Any], successMessage: String, timeout: TimeInterval = 45) async {
        var request = URLRequest(url: sessionEndpoint, timeoutInterval: timeout)
        request.httpMethod = "POST"
        request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        request.setValue(audience, forHTTPHeaderField: "X-Beyond-App")
        request.setValue("application/json", forHTTPHeaderField: "Content-Type")
        request.httpBody = try? JSONSerialization.data(withJSONObject: payload)

        do {
            let (data, response) = try await URLSession.shared.data(for: request)
            guard let http = response as? HTTPURLResponse else {
                errorMessage = "Network request failed."
                statusMessage = nil
                return
            }
            let decoded = try JSONDecoder().decode(BeyondWebsStateResponse.self, from: data)
            if http.statusCode != 200 {
                errorMessage = decoded.error ?? "Action could not be completed."
                statusMessage = nil
                return
            }
            applyState(decoded)
            statusMessage = successMessage
        } catch {
            errorMessage = error.localizedDescription
            statusMessage = nil
        }
    }

    private func applyState(_ decoded: BeyondWebsStateResponse) {
        if let req = decoded.request {
            applyRequest(req)
        }
        if let vpn = decoded.vpn {
            self.vpn = vpn
        }
        if let bot = decoded.botAgent {
            self.botAgent = bot
        }
    }

    private func applyRequest(_ req: BeyondWebsSessionRequest?) {
        currentRequest = req
        if let req {
            selectedFlavour = req.flavour
            selectedPlan = req.plan
            selectedWorkMode = req.workMode
        }
    }
}
