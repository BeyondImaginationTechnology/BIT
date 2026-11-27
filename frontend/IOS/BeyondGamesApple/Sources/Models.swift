import Foundation
import SwiftUI
import UIKit

public enum PlayableEngineMode: String, Codable, CaseIterable, Hashable {
    case bitRunner
    case beyondHoop
    case zaksKitchen
    case tattooMaster
    case frenchQuest
    case roadmap3D
    case roadmap2D
}

public enum Showcase3DKind: String, Codable, CaseIterable, Identifiable, Hashable {
    case starship
    case cyberCar
    case skatePark
    case kitchenIsland
    case streetHoop
    case atomCoin

    public var id: String { rawValue }

    public var title: String {
        switch self {
        case .starship: return "Hero Interceptor"
        case .cyberCar: return "Cyber Drift Racer"
        case .skatePark: return "Custom Deck & Rail"
        case .kitchenIsland: return "Chef Zak 3D Station"
        case .streetHoop: return "Rooftop Hoop Rig"
        case .atomCoin: return "BIT Atom Medallion"
        }
    }

    public var gameTitle: String {
        switch self {
        case .starship: return "Beyond Space: Frontier"
        case .cyberCar: return "Beyond Circuit"
        case .skatePark: return "Beyond Skate"
        case .kitchenIsland: return "Zak's Kitchen Rush 3D"
        case .streetHoop: return "Beyond Hoop 3D"
        case .atomCoin: return "Beyond OS Shared Core"
        }
    }

    public var usdzAssetName: String {
        switch self {
        case .starship: return "space-ship-hero"
        case .cyberCar: return "car-cyber-drift"
        case .skatePark: return "skate-park-kit"
        case .kitchenIsland: return "chef-zak"
        case .streetHoop: return "hoop-street-goal"
        case .atomCoin: return "bit-atom-coin"
        }
    }

    public var accentHex: String {
        switch self {
        case .starship: return "#438CFF"
        case .cyberCar: return "#FF4D74"
        case .skatePark: return "#23D7C4"
        case .kitchenIsland: return "#FF9948"
        case .streetHoop: return "#FF7A32"
        case .atomCoin: return "#8E5CFF"
        }
    }

    public var polyBudgetLabel: String {
        switch self {
        case .starship: return "LOD0 · <18k tris · PBR"
        case .cyberCar: return "LOD0 · <16k tris · PBR"
        case .skatePark: return "Modular · <14k tris"
        case .kitchenIsland: return "Isometric · <15k tris"
        case .streetHoop: return "Physics Rig · <12k tris"
        case .atomCoin: return "Shared Asset · <8k tris"
        }
    }
}

public struct PilotGame: Identifiable, Codable, Hashable {
    public var id: String { slug }
    public let slug: String
    public let title: String
    public let category: String
    public let symbol: String
    public let emoji: String
    public let tagline: String
    public let gameplay: String
    public let status: String
    public let phase: String
    public let isLaunchLineup: Bool
    public let isNativePlayable: Bool
    public let dimension: String
    public let isMultiplayer: Bool
    public let multiplayerType: String?
    public let colorHex: String
    public let engineMode: PlayableEngineMode
    public let showcase3D: Showcase3DKind?
    public let webPath: String?
    public let features: [String]

    public var accentColor: Color {
        Color(hex: colorHex)
    }
}

public struct GameAchievement: Identifiable, Codable, Hashable {
    public let id: String
    public let gameSlug: String
    public let title: String
    public let subtitle: String
    public let symbol: String
    public let minimumScore: Int
    public let bonusBits: Int
}

public struct GameSessionRecord: Identifiable, Codable, Hashable {
    public let id: UUID
    public let gameSlug: String
    public let gameTitle: String
    public let score: Int
    public let bitsAwarded: Int
    public let playedAt: Date

    public init(
        id: UUID = UUID(),
        gameSlug: String,
        gameTitle: String,
        score: Int,
        bitsAwarded: Int,
        playedAt: Date = Date()
    ) {
        self.id = id
        self.gameSlug = gameSlug
        self.gameTitle = gameTitle
        self.score = score
        self.bitsAwarded = bitsAwarded
        self.playedAt = playedAt
    }
}

public enum BeyondGamesCatalog {
    public static let dailyBitCap: Int = 100

    public static let games: [PilotGame] = [
        // === THE PLAYABLE 5 (NATIVE iOS PILOT ARCADE) ===
        PilotGame(
            slug: "bit-runner",
            title: "Bit Runner",
            category: "Action & Adventure",
            symbol: "bolt.fill",
            emoji: "⚡",
            tagline: "Neon 3-lane action runner across Beyond OS.",
            gameplay: "Swipe lanes or use a game controller to dodge security viruses, chain speed boosts, and recover corrupted data cores.",
            status: "Playable Pilot",
            phase: "Launch lineup",
            isLaunchLineup: true,
            isNativePlayable: true,
            dimension: "2D",
            isMultiplayer: false,
            multiplayerType: nil,
            colorHex: "#8E5CFF",
            engineMode: .bitRunner,
            showcase3D: .atomCoin,
            webPath: "https://beyondimagination.co.technology/beyond-games/bit-runner.php",
            features: ["ProMotion 120Hz lane dash", "Hardware Gamepad support", "Haptic collision & pickup cues", "Capped daily demo bit$"]
        ),
        PilotGame(
            slug: "beyond-hoop",
            title: "Beyond Hoop",
            category: "Sports & Competition",
            symbol: "basketball.fill",
            emoji: "🏀",
            tagline: "60-second rooftop streetball shooting rush.",
            gameplay: "Hold and release inside the moving gold zone to sink rainbow arcs, ignite fire streaks, and own the rooftop court.",
            status: "Playable Pilot",
            phase: "Launch lineup",
            isLaunchLineup: true,
            isNativePlayable: true,
            dimension: "3D",
            isMultiplayer: true,
            multiplayerType: "1v1 Shootout & H-O-R-S-E",
            colorHex: "#FF7A32",
            engineMode: .beyondHoop,
            showcase3D: .streetHoop,
            webPath: "https://beyondimagination.co.technology/beyond-games/beyond-hoop.php",
            features: ["Hold-and-release shot meter", "Parabolic arc physics", "Fire streak multipliers", "Swish & rim haptics"]
        ),
        PilotGame(
            slug: "zaks-kitchen-rush",
            title: "Zak’s Kitchen Rush",
            category: "Creative & Simulation",
            symbol: "flame.fill",
            emoji: "🍲",
            tagline: "Fast-paced Haitian & American culinary rush.",
            gameplay: "Prep, season, grill, and plate Griot, Diri ak Djon Djon, and Smash Burgers in sequence before ticket timers expire.",
            status: "Playable Pilot",
            phase: "Launch lineup",
            isLaunchLineup: true,
            isNativePlayable: true,
            dimension: "3D",
            isMultiplayer: true,
            multiplayerType: "Co-op Kitchen Rush",
            colorHex: "#FF9948",
            engineMode: .zaksKitchen,
            showcase3D: .kitchenIsland,
            webPath: "https://beyondimagination.co.technology/beyond-games/zaks-kitchen-rush.php",
            features: ["Authentic Haitian & American dishes", "4-station recipe sequences", "Combo Rush multipliers", "In-shift station upgrades"]
        ),
        PilotGame(
            slug: "tattoo-master",
            title: "Tattoo Master",
            category: "Creative & Simulation",
            symbol: "pencil.and.scribble",
            emoji: "✒️",
            tagline: "Precision touch & Apple Pencil stencil studio.",
            gameplay: "Trace intricate geometric and traditional stencils with a steady hand, maintaining smooth line accuracy and depth.",
            status: "Playable Pilot",
            phase: "Launch lineup",
            isLaunchLineup: true,
            isNativePlayable: true,
            dimension: "2D",
            isMultiplayer: false,
            multiplayerType: nil,
            colorHex: "#E64FA2",
            engineMode: .tattooMaster,
            showcase3D: nil,
            webPath: "https://beyondimagination.co.technology/beyond-games/tattoo-master.php",
            features: ["Apple Pencil & finger precision", "Real-time path deviation scoring", "Tactile needle hum haptics", "Multi-stencil progression"]
        ),
        PilotGame(
            slug: "french-quest",
            title: "French Quest",
            category: "Learning Games",
            symbol: "character.bubble.fill",
            emoji: "🇫🇷",
            tagline: "Interactive dialogue missions across Francophonie.",
            gameplay: "Travel through Montréal, Paris, and Port-au-Prince solving real conversational encounters with native French audio.",
            status: "Playable Pilot",
            phase: "Launch lineup",
            isLaunchLineup: true,
            isNativePlayable: true,
            dimension: "2D",
            isMultiplayer: false,
            multiplayerType: nil,
            colorHex: "#3979EF",
            engineMode: .frenchQuest,
            showcase3D: nil,
            webPath: "https://beyondimagination.co.technology/beyond-games/french-quest.php",
            features: ["Native offline French speech", "Montréal, Paris & Haiti scenes", "Cultural context notes", "Streak mastery bonuses"]
        ),

        // === 3D WORLDS & MULTIPLAYER ROADMAP ===
        PilotGame(
            slug: "beyond-skate",
            title: "Beyond Skate",
            category: "Action & Adventure",
            symbol: "figure.skating",
            emoji: "🛹",
            tagline: "Stylish 3D skating with custom parks and decks.",
            gameplay: "Build trick lines, grind modular rails, design custom boards, and enter daily score competitions.",
            status: "3D Pre-production",
            phase: "Launch lineup",
            isLaunchLineup: true,
            isNativePlayable: false,
            dimension: "3D",
            isMultiplayer: true,
            multiplayerType: "Daily Competitions & Ghost Lines",
            colorHex: "#23D7C4",
            engineMode: .roadmap3D,
            showcase3D: .skatePark,
            webPath: "https://beyondimagination.co.technology/beyond-games/game.php?slug=beyond-skate",
            features: ["3D trick combo system", "Modular park builder", "Custom deck art", "Ghost line replays"]
        ),
        PilotGame(
            slug: "beyond-circuit",
            title: "Beyond Circuit",
            category: "Action & Adventure",
            symbol: "car.rear.and.tire.marks",
            emoji: "🏎️",
            tagline: "Futuristic neon arcade drift racing.",
            gameplay: "Compete in short sprints, master apex boost drifting, upgrade cyber vehicles, and race ghost records.",
            status: "3D Concept",
            phase: "Future release",
            isLaunchLineup: false,
            isNativePlayable: false,
            dimension: "3D",
            isMultiplayer: true,
            multiplayerType: "Ghost Racing & Time Trials",
            colorHex: "#FF4D74",
            engineMode: .roadmap3D,
            showcase3D: .cyberCar,
            webPath: "https://beyondimagination.co.technology/beyond-games/game.php?slug=beyond-circuit",
            features: ["Precision drift physics", "3D cyber vehicle garage", "Async ghost rivals", "60-second sprint tracks"]
        ),
        PilotGame(
            slug: "beyond-space-frontier",
            title: "Beyond Space: Frontier",
            category: "Action & Adventure",
            symbol: "sparkles",
            emoji: "🚀",
            tagline: "3D starship exploration and anomaly discovery.",
            gameplay: "Pilot sleek interceptors across uncharted sectors, mine asteroids, upgrade hulls, and chart cosmic warp gates.",
            status: "3D Concept",
            phase: "Future release",
            isLaunchLineup: false,
            isNativePlayable: false,
            dimension: "3D",
            isMultiplayer: true,
            multiplayerType: "Expedition Squads & Shared Galaxy",
            colorHex: "#438CFF",
            engineMode: .roadmap3D,
            showcase3D: .starship,
            webPath: "https://beyondimagination.co.technology/beyond-games/game.php?slug=beyond-space-frontier",
            features: ["3D starship flight", "Procedural sector scans", "Hull & thruster upgrades", "Shared galaxy discoveries"]
        ),
        PilotGame(
            slug: "codebreaker-academy",
            title: "Codebreaker Academy",
            category: "Learning Games",
            symbol: "cpu.fill",
            emoji: "🤖",
            tagline: "Visual logic puzzles inside automated chambers.",
            gameplay: "Program companion bots with visual instruction blocks to unlock security doors and solve logic rooms.",
            status: "Design phase",
            phase: "Launch lineup",
            isLaunchLineup: true,
            isNativePlayable: false,
            dimension: "2D",
            isMultiplayer: false,
            multiplayerType: nil,
            colorHex: "#4B9CFF",
            engineMode: .roadmap2D,
            showcase3D: nil,
            webPath: "https://beyondimagination.co.technology/beyond-games/game.php?slug=codebreaker-academy",
            features: ["Visual command blocks", "Bot upgrades", "Logic puzzle chambers", "Coding School sync"]
        ),
        PilotGame(
            slug: "bit-drop",
            title: "Bit Drop",
            category: "Casual & Daily",
            symbol: "circle.hexagongrid.fill",
            emoji: "◉",
            tagline: "Physics-based atomic core merge puzzle.",
            gameplay: "Drop and merge glowing bit cores to synthesize higher-tier atoms and climb the daily seed leaderboard.",
            status: "Design phase",
            phase: "Launch lineup",
            isLaunchLineup: true,
            isNativePlayable: false,
            dimension: "2D",
            isMultiplayer: false,
            multiplayerType: nil,
            colorHex: "#EFCE4F",
            engineMode: .roadmap2D,
            showcase3D: .atomCoin,
            webPath: "https://beyondimagination.co.technology/beyond-games/game.php?slug=bit-drop",
            features: ["One-hand physics merging", "Daily deterministic seed", "Chain combos", "Tactile merge haptics"]
        ),
        PilotGame(
            slug: "bit-defender",
            title: "Bit Defender",
            category: "Strategy & Puzzle",
            symbol: "shield.lefthalf.filled",
            emoji: "🛡️",
            tagline: "Co-op network defense across Beyond OS.",
            gameplay: "Deploy firewall nodes and clean-code turrets to protect Health, Academy, and Media sectors from virus waves.",
            status: "Concept",
            phase: "Future release",
            isLaunchLineup: false,
            isNativePlayable: false,
            dimension: "2D",
            isMultiplayer: true,
            multiplayerType: "Co-op Network Defense",
            colorHex: "#4DE8CD",
            engineMode: .roadmap2D,
            showcase3D: nil,
            webPath: "https://beyondimagination.co.technology/beyond-games/game.php?slug=bit-defender",
            features: ["Four OS sector maps", "Upgradeable firewall nodes", "Co-op wave defense", "Tactical loadouts"]
        ),
        PilotGame(
            slug: "beyond-city",
            title: "Beyond City",
            category: "Creative & Simulation",
            symbol: "building.2.fill",
            emoji: "🏙️",
            tagline: "Cozy 3D metropolitan neighborhood builder.",
            gameplay: "Design studios, cafés, parks, and cultural hubs connected across a living isometric 3D city.",
            status: "3D Concept",
            phase: "Future release",
            isLaunchLineup: false,
            isNativePlayable: false,
            dimension: "3D",
            isMultiplayer: true,
            multiplayerType: "Shared Metropolitan Hub",
            colorHex: "#57C889",
            engineMode: .roadmap3D,
            showcase3D: nil,
            webPath: "https://beyondimagination.co.technology/beyond-games/game.php?slug=beyond-city",
            features: ["Modular 3D buildings", "Cozy district planning", "Resident milestones", "Visiting friend plazas"]
        ),
        PilotGame(
            slug: "shadow-protocol",
            title: "Shadow Protocol",
            category: "Strategy & Puzzle",
            symbol: "eye.trianglebadge.exclamationmark.fill",
            emoji: "🥷",
            tagline: "Turn-based tactical cyber-stealth infiltration.",
            gameplay: "Outsmart security grids, loop camera cones, and breach encrypted terminals in compact turn-based arenas.",
            status: "Concept",
            phase: "Future release",
            isLaunchLineup: false,
            isNativePlayable: false,
            dimension: "2D",
            isMultiplayer: true,
            multiplayerType: "Turn-based 1v1 Infiltration",
            colorHex: "#7180A8",
            engineMode: .roadmap2D,
            showcase3D: nil,
            webPath: "https://beyondimagination.co.technology/beyond-games/game.php?slug=shadow-protocol",
            features: ["Vision-cone stealth", "Terminal cipher hacks", "1v1 tactical turns", "Replayable blueprints"]
        ),
        PilotGame(
            slug: "beyond-islands",
            title: "Beyond Islands",
            category: "Sports & Competition",
            symbol: "water.waves",
            emoji: "🏝️",
            tagline: "8-player 3D tropical obstacle party royale.",
            gameplay: "Sprint, vault, and team up across vibrant Caribbean-inspired archipelago obstacle courses.",
            status: "3D Concept",
            phase: "Future release",
            isLaunchLineup: false,
            isNativePlayable: false,
            dimension: "3D",
            isMultiplayer: true,
            multiplayerType: "8-Player Party Royale",
            colorHex: "#38C9E8",
            engineMode: .roadmap3D,
            showcase3D: nil,
            webPath: "https://beyondimagination.co.technology/beyond-games/game.php?slug=beyond-islands",
            features: ["3D island obstacle runs", "Survival elimination rounds", "Squad relays", "Seasonal archipelagos"]
        ),
        PilotGame(
            slug: "dreamforge",
            title: "Dreamforge",
            category: "Action & Adventure",
            symbol: "pawprint.fill",
            emoji: "🐲",
            tagline: "3D creature discovery and friendly arena battles.",
            gameplay: "Bond with original elemental companions, evolve their traits, and spar with friends.",
            status: "3D Concept",
            phase: "Future release",
            isLaunchLineup: false,
            isNativePlayable: false,
            dimension: "3D",
            isMultiplayer: true,
            multiplayerType: "Creature Battles & Trading",
            colorHex: "#BC6CFF",
            engineMode: .roadmap3D,
            showcase3D: nil,
            webPath: "https://beyondimagination.co.technology/beyond-games/game.php?slug=dreamforge",
            features: ["3D companion models", "Elemental synergies", "Biome expeditions", "Friendly PvP duels"]
        ),
        PilotGame(
            slug: "math-raiders",
            title: "Math Raiders",
            category: "Learning Games",
            symbol: "function",
            emoji: "🛸",
            tagline: "Tactical fleet defense powered by mental math.",
            gameplay: "Solve rapid calculations to charge laser batteries, calibrate shields, and protect orbital convoys.",
            status: "Concept",
            phase: "Learning roadmap",
            isLaunchLineup: false,
            isNativePlayable: false,
            dimension: "2D",
            isMultiplayer: true,
            multiplayerType: "Fleet Co-op Math Raids",
            colorHex: "#586DFF",
            engineMode: .roadmap2D,
            showcase3D: nil,
            webPath: "https://beyondimagination.co.technology/beyond-games/game.php?slug=math-raiders",
            features: ["Adaptive difficulty", "Co-op fleet shields", "Mental math streaks", "Beyond Math sync"]
        ),
        PilotGame(
            slug: "daily-breath-garden",
            title: "Daily Breath: Garden",
            category: "Learning Games",
            symbol: "leaf.fill",
            emoji: "🌱",
            tagline: "Calm 3D sanctuary grown through mindful breathing.",
            gameplay: "Complete guided breathing rhythms and reflections to cultivate a tranquil 3D botanical island.",
            status: "3D Concept",
            phase: "Learning roadmap",
            isLaunchLineup: false,
            isNativePlayable: false,
            dimension: "3D",
            isMultiplayer: false,
            multiplayerType: nil,
            colorHex: "#54C782",
            engineMode: .roadmap3D,
            showcase3D: nil,
            webPath: "https://beyondimagination.co.technology/beyond-games/game.php?slug=daily-breath-garden",
            features: ["Paced breath rings", "3D botanical growth", "Zero-pressure streaks", "Daily Breath sync"]
        ),
        PilotGame(
            slug: "word-voyage",
            title: "Word Voyage",
            category: "Learning Games",
            symbol: "safari.fill",
            emoji: "🧭",
            tagline: "Multilingual daily word expeditions.",
            gameplay: "Crack daily word grids across English, French, Spanish, Kreyòl, and Patois.",
            status: "Concept",
            phase: "Learning roadmap",
            isLaunchLineup: false,
            isNativePlayable: false,
            dimension: "2D",
            isMultiplayer: true,
            multiplayerType: "Daily Word Leaderboards",
            colorHex: "#2DC6AD",
            engineMode: .roadmap2D,
            showcase3D: nil,
            webPath: "https://beyondimagination.co.technology/beyond-games/game.php?slug=word-voyage",
            features: ["Five-language decks", "Daily global puzzle", "Atlas stamps", "Phrasebook unlocks"]
        ),
        PilotGame(
            slug: "daily-dash",
            title: "Daily Dash",
            category: "Casual & Daily",
            symbol: "timer",
            emoji: "⏱️",
            tagline: "One fresh 60-second microgame every day.",
            gameplay: "Master a rotating 60-second skill challenge and compare personal bests with friends.",
            status: "Concept",
            phase: "Casual roadmap",
            isLaunchLineup: false,
            isNativePlayable: false,
            dimension: "2D",
            isMultiplayer: true,
            multiplayerType: "Daily Rival Challenges",
            colorHex: "#FF6868",
            engineMode: .roadmap2D,
            showcase3D: nil,
            webPath: "https://beyondimagination.co.technology/beyond-games/game.php?slug=daily-dash",
            features: ["Rotating daily ruleset", "60-second bursts", "Rival score ghosts", "Instant retries"]
        )
    ]

    public static let achievements: [GameAchievement] = [
        GameAchievement(
            id: "runner-firewall-sprinter",
            gameSlug: "bit-runner",
            title: "Firewall Sprinter",
            subtitle: "Score 150+ in a single Bit Runner run.",
            symbol: "bolt.shield.fill",
            minimumScore: 150,
            bonusBits: 10
        ),
        GameAchievement(
            id: "runner-overclocked",
            gameSlug: "bit-runner",
            title: "Overclocked Core",
            subtitle: "Score 350+ in Bit Runner without crashing.",
            symbol: "cpu",
            minimumScore: 350,
            bonusBits: 20
        ),
        GameAchievement(
            id: "hoop-rooftop-sniper",
            gameSlug: "beyond-hoop",
            title: "Rooftop Sniper",
            subtitle: "Score 120+ points in Beyond Hoop.",
            symbol: "basketball.fill",
            minimumScore: 120,
            bonusBits: 10
        ),
        GameAchievement(
            id: "hoop-downtown-legend",
            gameSlug: "beyond-hoop",
            title: "Downtown Heat Check",
            subtitle: "Score 260+ points in Beyond Hoop.",
            symbol: "flame.circle.fill",
            minimumScore: 260,
            bonusBits: 20
        ),
        GameAchievement(
            id: "kitchen-sous-chef",
            gameSlug: "zaks-kitchen-rush",
            title: "Griot Maestro",
            subtitle: "Score 140+ points serving orders in Zak's Kitchen.",
            symbol: "fork.knife.circle.fill",
            minimumScore: 140,
            bonusBits: 10
        ),
        GameAchievement(
            id: "kitchen-head-chef",
            gameSlug: "zaks-kitchen-rush",
            title: "Five-Star Rush",
            subtitle: "Score 300+ points in Zak's Kitchen Rush.",
            symbol: "star.circle.fill",
            minimumScore: 300,
            bonusBits: 20
        ),
        GameAchievement(
            id: "tattoo-steady-needle",
            gameSlug: "tattoo-master",
            title: "Steady Needle",
            subtitle: "Complete a stencil with 80+ Precision Score.",
            symbol: "paintbrush.pointed.fill",
            minimumScore: 80,
            bonusBits: 10
        ),
        GameAchievement(
            id: "tattoo-master-artist",
            gameSlug: "tattoo-master",
            title: "Master Inksmith",
            subtitle: "Achieve 94+ Precision Score in Tattoo Master.",
            symbol: "crown.fill",
            minimumScore: 94,
            bonusBits: 20
        ),
        GameAchievement(
            id: "french-montreal-envoy",
            gameSlug: "french-quest",
            title: "Voyageur Francophone",
            subtitle: "Score 80+ in French Quest dialogue missions.",
            symbol: "globe.americas.fill",
            minimumScore: 80,
            bonusBits: 10
        ),
        GameAchievement(
            id: "french-diplomat",
            gameSlug: "french-quest",
            title: "Grand Diplomate",
            subtitle: "Score 140+ in a perfect French Quest tour.",
            symbol: "medal.fill",
            minimumScore: 140,
            bonusBits: 20
        )
    ]
}

public extension Color {
    init(hex: String) {
        let cleaned = hex.trimmingCharacters(in: CharacterSet.alphanumerics.inverted)
        var int: UInt64 = 0
        Scanner(string: cleaned).scanHexInt64(&int)
        let r, g, b: UInt64
        switch cleaned.count {
        case 6:
            (r, g, b) = ((int >> 16) & 0xFF, (int >> 8) & 0xFF, int & 0xFF)
        default:
            (r, g, b) = (142, 92, 255)
        }
        self.init(
            .sRGB,
            red: Double(r) / 255.0,
            green: Double(g) / 255.0,
            blue: Double(b) / 255.0,
            opacity: 1.0
        )
    }
}

public extension UIColor {
    convenience init(hex: String) {
        let cleaned = hex.trimmingCharacters(in: CharacterSet.alphanumerics.inverted)
        var int: UInt64 = 0
        Scanner(string: cleaned).scanHexInt64(&int)
        let r, g, b: UInt64
        switch cleaned.count {
        case 6:
            (r, g, b) = ((int >> 16) & 0xFF, (int >> 8) & 0xFF, int & 0xFF)
        default:
            (r, g, b) = (142, 92, 255)
        }
        self.init(
            red: CGFloat(r) / 255.0,
            green: CGFloat(g) / 255.0,
            blue: CGFloat(b) / 255.0,
            alpha: 1.0
        )
    }
}
