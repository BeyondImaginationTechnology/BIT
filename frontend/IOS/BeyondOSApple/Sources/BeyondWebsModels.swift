import Foundation

struct BITFlavour: Identifiable, Codable, Equatable {
    let id: String
    let icon: String
    let tagline: String
    let description: String

    static let allReleased: [BITFlavour] = [
        BITFlavour(id: "Home", icon: "⌂", tagline: "Personal desktop", description: "A comfortable personal desktop for everyday life, browsing, and productivity."),
        BITFlavour(id: "Core", icon: "◎", tagline: "Base workstation", description: "Clean, minimal BIT OS base workstation engineered for low-overhead reliability."),
        BITFlavour(id: "Creator", icon: "✦", tagline: "Media & design", description: "Studio environment with Blender, Krita, GIMP, and Kdenlive preconfigured."),
        BITFlavour(id: "Academy", icon: "◈", tagline: "Learning & STEM", description: "Interactive coding, math, and science lab environment for students and educators."),
        BITFlavour(id: "Cyber", icon: "⌬", tagline: "Security & netops", description: "Network diagnostics, defensive security auditing, and hardened workspace tools."),
        BITFlavour(id: "Gaming", icon: "⌁", tagline: "Linux gaming", description: "Low-latency gaming desktop with native Linux strategy and simulation titles."),
        BITFlavour(id: "Sentinel", icon: "⛨", tagline: "Infrastructure ops", description: "Fleet observability, cloud deployment control, and resilient operations console.")
    ]
}

struct BITMachineProfile: Identifiable, Codable, Equatable {
    let id: String
    let label: String
    let vcpus: Int
    let ramGb: Int
    let ssdGb: Int
    let gpu: String
    let summary: String
    let hourlyRateLabel: String

    enum CodingKeys: String, CodingKey {
        case id, label, vcpus, gpu, summary
        case ramGb = "ram_gb"
        case ssdGb = "ssd_gb"
    }

    init(id: String, label: String, vcpus: Int, ramGb: Int, ssdGb: Int, gpu: String, summary: String, hourlyRateLabel: String) {
        self.id = id
        self.label = label
        self.vcpus = vcpus
        self.ramGb = ramGb
        self.ssdGb = ssdGb
        self.gpu = gpu
        self.summary = summary
        self.hourlyRateLabel = hourlyRateLabel
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        id = try container.decode(String.self, forKey: .id)
        label = (try? container.decode(String.self, forKey: .label)) ?? id
        vcpus = (try? container.decode(Int.self, forKey: .vcpus)) ?? 4
        ramGb = (try? container.decode(Int.self, forKey: .ramGb)) ?? 16
        ssdGb = (try? container.decode(Int.self, forKey: .ssdGb)) ?? 256
        gpu = (try? container.decode(String.self, forKey: .gpu)) ?? "none"
        summary = (try? container.decode(String.self, forKey: .summary)) ?? ""
        switch id {
        case "Launch": hourlyRateLabel = "$0.65 CAD/hour"
        case "Power": hourlyRateLabel = "$2.40 CAD/hour"
        default: hourlyRateLabel = "$1.25 CAD/hour"
        }
    }

    static let defaults: [BITMachineProfile] = [
        BITMachineProfile(id: "Launch", label: "Starter", vcpus: 4, ramGb: 16, ssdGb: 256, gpu: "none", summary: "Responsive daily BIT OS desktop for coding, writing, and study.", hourlyRateLabel: "$0.65 CAD/hour"),
        BITMachineProfile(id: "Build", label: "Balanced", vcpus: 8, ramGb: 32, ssdGb: 512, gpu: "optional", summary: "Full-stack development, multi-container builds, and creative workflows.", hourlyRateLabel: "$1.25 CAD/hour"),
        BITMachineProfile(id: "Power", label: "Performance", vcpus: 16, ramGb: 64, ssdGb: 1024, gpu: "optional", summary: "Heavy compilation, 3D rendering, and high-concurrency workloads.", hourlyRateLabel: "$2.40 CAD/hour")
    ]
}

struct BITWorkMode: Identifiable, Equatable {
    let id: String
    let title: String
    let subtitle: String
    let icon: String

    static let all: [BITWorkMode] = [
        BITWorkMode(id: "developer", title: "Linux developer workstation", subtitle: "Code OSS · Git · Python · containers", icon: "terminal.fill"),
        BITWorkMode(id: "creative", title: "Linux creator workstation", subtitle: "3D · illustration · images · video", icon: "paintbrush.pointed.fill"),
        BITWorkMode(id: "gaming", title: "Linux game launcher", subtitle: "Strategy · simulation · multiplayer", icon: "gamecontroller.fill")
    ]
}

struct BeyondWebsSessionRequest: Codable, Equatable {
    let requestId: String
    let flavour: String
    let plan: String
    let workMode: String
    let status: String
    let requestedAt: String
    let updatedAt: String?
    let sessionRuntimeSeconds: Int?
    let hourlyRate: String?
    let billableHoursEstimate: Int?
    let usageSecondsEstimate: Int?
    let sessionAccessReady: Bool?
    let startEnabled: Bool?

    enum CodingKeys: String, CodingKey {
        case requestId = "request_id"
        case flavour
        case plan
        case workMode = "work_mode"
        case status
        case requestedAt = "requested_at"
        case updatedAt = "updated_at"
        case sessionRuntimeSeconds = "session_runtime_seconds"
        case hourlyRate = "hourly_rate"
        case billableHoursEstimate = "billable_hours_estimate"
        case usageSecondsEstimate = "usage_seconds_estimate"
        case sessionAccessReady = "session_access_ready"
        case startEnabled = "start_enabled"
    }
}

struct BeyondWebsVPN: Codable, Equatable {
    let status: String
    let `protocol`: String
    let region: String
    let virtualIp: String
    let meshSubnet: String
    let pingMs: Int
    let killSwitch: Bool
    let lastConnectedAt: String?

    enum CodingKeys: String, CodingKey {
        case status
        case `protocol`
        case region
        case virtualIp = "virtual_ip"
        case meshSubnet = "mesh_subnet"
        case pingMs = "ping_ms"
        case killSwitch = "kill_switch"
        case lastConnectedAt = "last_connected_at"
    }
}

struct BeyondWebsBotAgent: Codable, Equatable {
    let tier: String
    let name: String
    let batteryPercent: Int
    let batteryHoursRemaining: Double
    let batteryColor: String
    let batteryExpression: String
    let powerMode: String
    let status: String
    let lastRechargeAt: String?

    enum CodingKeys: String, CodingKey {
        case tier
        case name
        case batteryPercent = "battery_percent"
        case batteryHoursRemaining = "battery_hours_remaining"
        case batteryColor = "battery_color"
        case batteryExpression = "battery_expression"
        case powerMode = "power_mode"
        case status
        case lastRechargeAt = "last_recharge_at"
    }

    init(from decoder: Decoder) throws {
        let container = try decoder.container(keyedBy: CodingKeys.self)
        tier = (try? container.decode(String.self, forKey: .tier)) ?? "automate"
        name = (try? container.decode(String.self, forKey: .name)) ?? "Jaguar Automate"
        batteryPercent = (try? container.decode(Int.self, forKey: .batteryPercent)) ?? 85
        if let dbl = try? container.decode(Double.self, forKey: .batteryHoursRemaining) {
            batteryHoursRemaining = dbl
        } else if let intVal = try? container.decode(Int.self, forKey: .batteryHoursRemaining) {
            batteryHoursRemaining = Double(intVal)
        } else {
            batteryHoursRemaining = 72.4
        }
        let pct = batteryPercent
        batteryColor = (try? container.decode(String.self, forKey: .batteryColor)) ?? (pct > 60 ? "green" : pct >= 25 ? "amber" : "red")
        batteryExpression = (try? container.decode(String.self, forKey: .batteryExpression)) ?? (pct > 60 ? "^ ‿ ^" : pct >= 25 ? "• ‿ •" : "> ﹏ <")
        powerMode = (try? container.decode(String.self, forKey: .powerMode)) ?? "balanced"
        status = (try? container.decode(String.self, forKey: .status)) ?? "active"
        lastRechargeAt = try? container.decode(String.self, forKey: .lastRechargeAt)
    }
}

struct BeyondWebsStateResponse: Codable {
    let request: BeyondWebsSessionRequest?
    let vpn: BeyondWebsVPN?
    let botAgent: BeyondWebsBotAgent?
    let csrf: String?
    let error: String?

    enum CodingKeys: String, CodingKey {
        case request
        case vpn
        case botAgent = "bot_agent"
        case csrf
        case error
    }
}

struct BeyondWebsTicketResponse: Codable, Identifiable {
    var id: String { ticket }
    let ticket: String
    let gatewayOrigin: String
    let playerUrl: String?

    enum CodingKeys: String, CodingKey {
        case ticket
        case gatewayOrigin = "gateway_origin"
        case playerUrl = "player_url"
    }
}

struct BeyondWebsTokenResponse: Codable {
    let ok: Bool?
    let accessToken: String?
    let refreshToken: String?
    let expiresIn: Int?
    let error: String?

    enum CodingKeys: String, CodingKey {
        case ok, error
        case accessToken = "access_token"
        case refreshToken = "refresh_token"
        case expiresIn = "expires_in"
    }
}

struct BeyondWebsIdentityResponse: Codable {
    struct User: Codable {
        let id: Int
        let email: String?
        let name: String?

        enum CodingKeys: String, CodingKey {
            case id, email, name
        }

        init(id: Int, email: String?, name: String?) {
            self.id = id
            self.email = email
            self.name = name
        }

        init(from decoder: Decoder) throws {
            let container = try decoder.container(keyedBy: CodingKeys.self)
            if let intVal = try? container.decode(Int.self, forKey: .id) {
                self.id = intVal
            } else if let strVal = try? container.decode(String.self, forKey: .id), let intVal = Int(strVal) {
                self.id = intVal
            } else {
                self.id = 0
            }
            self.email = try? container.decode(String.self, forKey: .email)
            self.name = try? container.decode(String.self, forKey: .name)
        }
    }
    let ok: Bool
    let authenticated: Bool
    let user: User
}

