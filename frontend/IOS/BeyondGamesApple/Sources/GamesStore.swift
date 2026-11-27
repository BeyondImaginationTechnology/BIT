import Foundation
import SwiftUI
import Combine
import GameController

public final class GamesStore: ObservableObject {
    public static let shared = GamesStore()

    @Published public var games: [PilotGame] = BeyondGamesCatalog.games
    @Published public var achievements: [GameAchievement] = BeyondGamesCatalog.achievements
    @Published public var highScores: [String: Int] = [:]
    @Published public var unlockedAchievements: Set<String> = []
    @Published public var watchlist: Set<String> = []
    @Published public var recentSessions: [GameSessionRecord] = []
    @Published public var playerCallsign: String = "Pilot One"
    @Published public var beyondID: String = "BIT-GP-2026"
    @Published public var lifetimeDemoBits: Int = 0
    @Published public var todayDemoBits: Int = 0
    @Published public var hapticsEnabled: Bool = true
    @Published public var audioEnabled: Bool = true
    @Published public var connectedControllerName: String? = nil

    private let defaults: UserDefaults
    private var lastCapDateString: String = ""
    private var cancellables = Set<AnyCancellable>()

    private enum Keys {
        static let highScores = "BeyondGames.HighScores"
        static let achievements = "BeyondGames.UnlockedAchievements"
        static let watchlist = "BeyondGames.Watchlist"
        static let sessions = "BeyondGames.RecentSessions"
        static let callsign = "BeyondGames.PlayerCallsign"
        static let lifetimeBits = "BeyondGames.LifetimeDemoBits"
        static let todayBits = "BeyondGames.TodayDemoBits"
        static let lastCapDate = "BeyondGames.LastCapDate"
        static let haptics = "BeyondGames.HapticsEnabled"
        static let audio = "BeyondGames.AudioEnabled"
    }

    public init(defaults: UserDefaults = .standard) {
        self.defaults = defaults
        loadPersistedState()
        refreshDailyCapIfNeeded()
        observeGameControllers()
    }

    public var playablePilotGames: [PilotGame] {
        games.filter { $0.isNativePlayable }
    }

    public var threeDGames: [PilotGame] {
        games.filter { $0.dimension.uppercased() == "3D" }
    }

    public var twoDGames: [PilotGame] {
        games.filter { $0.dimension.uppercased() == "2D" }
    }

    public var multiplayerGames: [PilotGame] {
        games.filter { $0.isMultiplayer }
    }

    public var remainingDailyBits: Int {
        max(0, BeyondGamesCatalog.dailyBitCap - todayDemoBits)
    }

    public func filteredGames(filter: String, search: String = "") -> [PilotGame] {
        let base: [PilotGame]
        switch filter.lowercased() {
        case "playable":
            base = playablePilotGames
        case "3d":
            base = threeDGames
        case "2d":
            base = twoDGames
        case "multiplayer":
            base = multiplayerGames
        case "all", "":
            base = games
        default:
            base = games.filter { $0.category.caseInsensitiveCompare(filter) == .orderedSame }
        }

        let trimmed = search.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !trimmed.isEmpty else { return base }
        return base.filter {
            $0.title.localizedCaseInsensitiveContains(trimmed) ||
            $0.tagline.localizedCaseInsensitiveContains(trimmed) ||
            $0.category.localizedCaseInsensitiveContains(trimmed)
        }
    }

    public func highScore(for slug: String) -> Int {
        highScores[slug] ?? 0
    }

    public func isFollowing(_ slug: String) -> Bool {
        watchlist.contains(slug)
    }

    public func toggleFollow(_ slug: String) {
        if watchlist.contains(slug) {
            watchlist.remove(slug)
        } else {
            watchlist.insert(slug)
        }
        HapticsAndAudio.shared.tap(style: .light, enabled: hapticsEnabled)
        savePersistedState()
    }

    @discardableResult
    public func recordGameSession(slug: String, score: Int) -> (bitsEarned: Int, newAchievements: [GameAchievement], isNewBest: Bool) {
        refreshDailyCapIfNeeded()

        let sanitizedScore = max(0, score)
        let previousBest = highScores[slug] ?? 0
        let isNewBest = sanitizedScore > previousBest
        if isNewBest {
            highScores[slug] = sanitizedScore
        }

        // Base skill-based demo bit$ calculation (1 bit$ per 10 points, max 25 per single session before bonus)
        var rawReward = min(25, max(1, sanitizedScore / 10))
        if sanitizedScore == 0 {
            rawReward = 0
        }

        // Check newly unlocked achievements
        var newlyUnlocked: [GameAchievement] = []
        for achievement in achievements where achievement.gameSlug == slug {
            if sanitizedScore >= achievement.minimumScore && !unlockedAchievements.contains(achievement.id) {
                unlockedAchievements.insert(achievement.id)
                newlyUnlocked.append(achievement)
                rawReward += achievement.bonusBits
            }
        }

        // Strictly enforce 100 daily demo bit$ cap
        let availableCap = max(0, BeyondGamesCatalog.dailyBitCap - todayDemoBits)
        let awarded = min(rawReward, availableCap)

        todayDemoBits += awarded
        lifetimeDemoBits += awarded

        let title = games.first(where: { $0.slug == slug })?.title ?? slug
        let record = GameSessionRecord(
            gameSlug: slug,
            gameTitle: title,
            score: sanitizedScore,
            bitsAwarded: awarded
        )
        recentSessions.insert(record, at: 0)
        if recentSessions.count > 25 {
            recentSessions = Array(recentSessions.prefix(25))
        }

        savePersistedState()
        return (awarded, newlyUnlocked, isNewBest)
    }

    public func resetProgressForTesting() {
        highScores.removeAll()
        unlockedAchievements.removeAll()
        watchlist.removeAll()
        recentSessions.removeAll()
        lifetimeDemoBits = 0
        todayDemoBits = 0
        lastCapDateString = Self.todayStamp()
        savePersistedState()
    }

    private func refreshDailyCapIfNeeded() {
        let today = Self.todayStamp()
        if lastCapDateString != today {
            todayDemoBits = 0
            lastCapDateString = today
            savePersistedState()
        }
    }

    private static func todayStamp() -> String {
        let formatter = DateFormatter()
        formatter.calendar = Calendar(identifier: .gregorian)
        formatter.dateFormat = "yyyy-MM-dd"
        return formatter.string(from: Date())
    }

    private func observeGameControllers() {
        updateControllerState()
        NotificationCenter.default.publisher(for: .GCControllerDidConnect)
            .receive(on: RunLoop.main)
            .sink { [weak self] _ in self?.updateControllerState() }
            .store(in: &cancellables)

        NotificationCenter.default.publisher(for: .GCControllerDidDisconnect)
            .receive(on: RunLoop.main)
            .sink { [weak self] _ in self?.updateControllerState() }
            .store(in: &cancellables)
    }

    private func updateControllerState() {
        if let controller = GCController.controllers().first {
            connectedControllerName = controller.vendorName ?? "Wireless Controller"
        } else {
            connectedControllerName = nil
        }
    }

    private func loadPersistedState() {
        if let data = defaults.data(forKey: Keys.highScores),
           let decoded = try? JSONDecoder().decode([String: Int].self, from: data) {
            highScores = decoded
        }
        if let array = defaults.stringArray(forKey: Keys.achievements) {
            unlockedAchievements = Set(array)
        }
        if let array = defaults.stringArray(forKey: Keys.watchlist) {
            watchlist = Set(array)
        }
        if let data = defaults.data(forKey: Keys.sessions),
           let decoded = try? JSONDecoder().decode([GameSessionRecord].self, from: data) {
            recentSessions = decoded
        }
        if let savedCallsign = defaults.string(forKey: Keys.callsign), !savedCallsign.isEmpty {
            playerCallsign = savedCallsign
        }
        lifetimeDemoBits = defaults.integer(forKey: Keys.lifetimeBits)
        todayDemoBits = defaults.integer(forKey: Keys.todayBits)
        lastCapDateString = defaults.string(forKey: Keys.lastCapDate) ?? Self.todayStamp()
        if defaults.object(forKey: Keys.haptics) != nil {
            hapticsEnabled = defaults.bool(forKey: Keys.haptics)
        }
        if defaults.object(forKey: Keys.audio) != nil {
            audioEnabled = defaults.bool(forKey: Keys.audio)
        }
    }

    public func savePersistedState() {
        if let encoded = try? JSONEncoder().encode(highScores) {
            defaults.set(encoded, forKey: Keys.highScores)
        }
        defaults.set(Array(unlockedAchievements), forKey: Keys.achievements)
        defaults.set(Array(watchlist), forKey: Keys.watchlist)
        if let encodedSessions = try? JSONEncoder().encode(recentSessions) {
            defaults.set(encodedSessions, forKey: Keys.sessions)
        }
        defaults.set(playerCallsign, forKey: Keys.callsign)
        defaults.set(lifetimeDemoBits, forKey: Keys.lifetimeBits)
        defaults.set(todayDemoBits, forKey: Keys.todayBits)
        defaults.set(lastCapDateString, forKey: Keys.lastCapDate)
        defaults.set(hapticsEnabled, forKey: Keys.haptics)
        defaults.set(audioEnabled, forKey: Keys.audio)
    }
}
