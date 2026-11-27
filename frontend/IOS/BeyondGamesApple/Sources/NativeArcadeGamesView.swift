import SwiftUI
import GameController

public struct PilotGameLauncherSheet: View {
    public let game: PilotGame
    @EnvironmentObject private var store: GamesStore
    @Environment(\.dismiss) private var dismiss
    @State private var showWebFallback = false
    @State private var rewardToast: String? = nil

    public init(game: PilotGame) {
        self.game = game
    }

    public var body: some View {
        NavigationStack {
            ZStack(alignment: .bottom) {
                Color(hex: "#080A1A").ignoresSafeArea()

                Group {
                    if showWebFallback, let urlString = game.webPath, let url = URL(string: urlString) {
                        BeyondGameWebView(url: url, gameSlug: game.slug) { score in
                            announceReward(score: score)
                        }
                    } else {
                        switch game.engineMode {
                        case .bitRunner:
                            BitRunnerNativeView(accent: game.accentColor) { finishRun(score: $0) }
                        case .beyondHoop:
                            BeyondHoopNativeView(accent: game.accentColor) { finishRun(score: $0) }
                        case .zaksKitchen:
                            ZaksKitchenNativeView(accent: game.accentColor) { finishRun(score: $0) }
                        case .tattooMaster:
                            TattooMasterNativeView(accent: game.accentColor) { finishRun(score: $0) }
                        case .frenchQuest:
                            FrenchQuestNativeView(accent: game.accentColor) { finishRun(score: $0) }
                        case .roadmap3D, .roadmap2D:
                            VStack(spacing: 18) {
                                Text(game.emoji).font(.system(size: 64))
                                Text(game.title).font(.title.bold())
                                Text(game.gameplay)
                                    .multilineTextAlignment(.center)
                                    .foregroundStyle(.secondary)
                                    .padding(.horizontal)
                            }
                        }
                    }
                }

                if let toast = rewardToast {
                    Text(toast)
                        .font(.footnote.weight(.bold))
                        .foregroundStyle(.white)
                        .padding(.horizontal, 16)
                        .padding(.vertical, 10)
                        .background(
                            Capsule()
                                .fill(Color(hex: "#161B3D"))
                                .overlay(Capsule().stroke(game.accentColor, lineWidth: 1.5))
                        )
                        .padding(.bottom, 16)
                        .transition(.move(edge: .bottom).combined(with: .opacity))
                }
            }
            .navigationTitle(game.title)
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarLeading) {
                    Button("Close") { dismiss() }
                }
                if game.webPath != nil && game.isNativePlayable {
                    ToolbarItem(placement: .topBarTrailing) {
                        Button(showWebFallback ? "Native Engine" : "Web Build") {
                            showWebFallback.toggle()
                        }
                        .font(.caption.weight(.semibold))
                    }
                }
            }
        }
    }

    private func finishRun(score: Int) {
        let outcome = store.recordGameSession(slug: game.slug, score: score)
        var parts: [String] = ["Run saved: \(score) pts"]
        if outcome.isNewBest { parts.append("NEW BEST!") }
        if outcome.bitsEarned > 0 {
            parts.append("+\(outcome.bitsEarned) demo bit$")
        } else if store.remainingDailyBits == 0 {
            parts.append("Daily 100 bit$ cap reached")
        }
        if let firstAch = outcome.newAchievements.first {
            parts.append("🏆 \(firstAch.title)")
        }
        withAnimation {
            rewardToast = parts.joined(separator: " · ")
        }
    }

    private func announceReward(score: Int) {
        withAnimation {
            rewardToast = "Web score synced: \(score) pts"
        }
    }
}

// MARK: - 1. BIT RUNNER (60fps 3-Lane Dodge & Data Core Runner + Gamepad)

public struct BitRunnerNativeView: View {
    public let accent: Color
    public let onFinish: (Int) -> Void

    private struct Entity: Identifiable {
        let id = UUID()
        var lane: Int
        var yProgress: Double // 0.0 top -> 1.0 bottom
        let isBonusCore: Bool
    }

    @EnvironmentObject private var store: GamesStore
    @State private var playerLane: Int = 1
    @State private var score: Int = 0
    @State private var shields: Int = 2
    @State private var isRunning: Bool = false
    @State private var isGameOver: Bool = false
    @State private var entities: [Entity] = []
    @State private var statusBanner: String = "Swipe left/right, tap a lane, or use a controller."
    @State private var tickCounter: Int = 0

    private let ticker = Timer.publish(every: 0.04, on: .main, in: .common).autoconnect()

    public var body: some View {
        VStack(spacing: 14) {
            HStack {
                statChip(label: "SCORE", value: "\(score)", tint: accent)
                statChip(label: "BEST", value: "\(max(score, store.highScore(for: "bit-runner")))", tint: Color(hex: "#61F5D7"))
                statChip(label: "SHIELDS", value: String(repeating: "🛡️", count: max(0, shields)), tint: .mint)
            }
            .padding(.horizontal)

            GeometryReader { geo in
                let laneWidth = (geo.size.width - 40) / 3.0
                ZStack {
                    RoundedRectangle(cornerRadius: 24)
                        .fill(
                            LinearGradient(
                                colors: [Color(hex: "#120F2E"), Color(hex: "#070918")],
                                startPoint: .top,
                                endPoint: .bottom
                            )
                        )
                        .overlay(
                            RoundedRectangle(cornerRadius: 24)
                                .stroke(accent.opacity(0.45), lineWidth: 1.5)
                        )

                    // 3 Interactive Lanes
                    HStack(spacing: 8) {
                        ForEach(0..<3, id: \.self) { lane in
                            RoundedRectangle(cornerRadius: 16)
                                .fill(Color.white.opacity(playerLane == lane ? 0.09 : 0.03))
                                .overlay(
                                    RoundedRectangle(cornerRadius: 16)
                                        .stroke(playerLane == lane ? accent.opacity(0.6) : Color.white.opacity(0.06), lineWidth: 1)
                                )
                                .contentShape(Rectangle())
                                .onTapGesture {
                                    moveToLane(lane)
                                }
                        }
                    }
                    .padding(12)

                    // Falling Viruses & Data Cores
                    ForEach(entities) { item in
                        let x: CGFloat = 20 + laneWidth * (CGFloat(item.lane) + 0.5)
                        let y: CGFloat = 32 + CGFloat(item.yProgress) * (geo.size.height - 72)
                        ZStack {
                            Circle()
                                .fill(item.isBonusCore ? Color(hex: "#61F5D7") : Color(hex: "#FF4D94"))
                                .frame(width: 42, height: 42)
                                .shadow(color: item.isBonusCore ? Color(hex: "#61F5D7") : Color(hex: "#FF4D94"), radius: 10)
                            Image(systemName: item.isBonusCore ? "bolt.circle.fill" : "ant.circle.fill")
                                .font(.title2.bold())
                                .foregroundStyle(.white)
                        }
                        .position(x: x, y: y)
                    }

                    // Player Runner Avatar
                    let playerX: CGFloat = 20 + laneWidth * (CGFloat(playerLane) + 0.5)
                    ZStack {
                        RoundedRectangle(cornerRadius: 14)
                            .fill(accent)
                            .frame(width: 52, height: 52)
                            .shadow(color: accent, radius: 14)
                        Text("⚡")
                            .font(.title2)
                    }
                    .position(x: playerX, y: geo.size.height - 52)
                    .animation(.spring(response: 0.20, dampingFraction: 0.78), value: playerLane)
                }
                .gesture(
                    DragGesture(minimumDistance: 20)
                        .onEnded { value in
                            if value.translation.width < -20 {
                                moveToLane(max(0, playerLane - 1))
                            } else if value.translation.width > 20 {
                                moveToLane(min(2, playerLane + 1))
                            }
                        }
                )
            }
            .padding(.horizontal)

            Text(statusBanner)
                .font(.footnote.weight(.medium))
                .foregroundStyle(.secondary)
                .multilineTextAlignment(.center)
                .padding(.horizontal)

            Button {
                startOrRestart()
            } label: {
                Label(isRunning ? "Restart Run" : (isGameOver ? "Run Again" : "Launch Bit Runner"), systemImage: "play.fill")
                    .font(.headline.weight(.bold))
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 14)
            }
            .buttonStyle(.borderedProminent)
            .tint(accent)
            .padding(.horizontal)
            .padding(.bottom, 12)
        }
        .padding(.top, 8)
        .onReceive(ticker) { _ in
            guard isRunning else { return }
            stepSimulation()
        }
    }

    private func moveToLane(_ lane: Int) {
        let clamped = min(2, max(0, lane))
        if clamped != playerLane {
            playerLane = clamped
            HapticsAndAudio.shared.tap(style: .light, enabled: store.hapticsEnabled)
        }
    }

    private func startOrRestart() {
        score = 0
        shields = 2
        playerLane = 1
        entities.removeAll()
        tickCounter = 0
        isGameOver = false
        isRunning = true
        statusBanner = "Sprint active! Dodge red viruses & grab cyan bit$ cores."
        HapticsAndAudio.shared.tap(style: .medium, enabled: store.hapticsEnabled)
    }

    private func stepSimulation() {
        pollGameController()
        tickCounter += 1

        let speed = min(0.048, 0.024 + Double(score) * 0.00005)
        var surviving: [Entity] = []

        for var item in entities {
            item.yProgress += speed
            if item.yProgress >= 0.84 && item.yProgress <= 0.96 && item.lane == playerLane {
                if item.isBonusCore {
                    score += 25
                    statusBanner = "Data core recovered! +25 pts"
                    HapticsAndAudio.shared.tap(style: .rigid, enabled: store.hapticsEnabled)
                } else {
                    shields -= 1
                    HapticsAndAudio.shared.notify(.warning, enabled: store.hapticsEnabled)
                    if shields < 0 {
                        isRunning = false
                        isGameOver = true
                        statusBanner = "Firewall breached at \(score) pts!"
                        onFinish(score)
                        return
                    } else {
                        statusBanner = "Shield absorbed virus impact! (\(shields) left)"
                    }
                }
                continue
            }
            if item.yProgress < 1.05 {
                surviving.append(item)
            } else if !item.isBonusCore {
                score += 5
            }
        }
        entities = surviving

        let spawnInterval = max(8, 16 - score / 80)
        if tickCounter % spawnInterval == 0 {
            let randomLane = Int.random(in: 0...2)
            let bonus = Int.random(in: 0...4) == 0
            entities.append(Entity(lane: randomLane, yProgress: 0.0, isBonusCore: bonus))
        }
    }

    private func pollGameController() {
        guard let pad = GCController.controllers().first?.extendedGamepad else { return }
        if pad.dpad.left.isPressed || pad.leftThumbstick.xAxis.value < -0.5 {
            if tickCounter % 4 == 0 { moveToLane(playerLane - 1) }
        } else if pad.dpad.right.isPressed || pad.leftThumbstick.xAxis.value > 0.5 {
            if tickCounter % 4 == 0 { moveToLane(playerLane + 1) }
        }
    }
}

// MARK: - 2. BEYOND HOOP (60-Second Rooftop Shooting Rush)

public struct BeyondHoopNativeView: View {
    public let accent: Color
    public let onFinish: (Int) -> Void

    @EnvironmentObject private var store: GamesStore
    @State private var score: Int = 0
    @State private var streak: Int = 0
    @State private var timeRemaining: Int = 45
    @State private var isPlaying: Bool = false
    @State private var meterPos: Double = 0.15
    @State private var meterDirection: Double = 1.0
    @State private var goldCenter: Double = 0.56
    @State private var ballArcProgress: Double = 0.0
    @State private var isBallInFlight: Bool = false
    @State private var shotFeedback: String = "Tap Shoot when the marker crosses the Gold Zone!"

    private let frameTimer = Timer.publish(every: 0.03, on: .main, in: .common).autoconnect()
    private let clockTimer = Timer.publish(every: 1.0, on: .main, in: .common).autoconnect()

    public var body: some View {
        VStack(spacing: 14) {
            HStack {
                statChip(label: "SCORE", value: "\(score)", tint: accent)
                statChip(label: "STREAK", value: streak >= 2 ? "🔥 \(streak)x" : "\(streak)", tint: .yellow)
                statChip(label: "CLOCK", value: "\(timeRemaining)s", tint: Color(hex: "#61F5D7"))
            }
            .padding(.horizontal)

            ZStack {
                RoundedRectangle(cornerRadius: 24)
                    .fill(
                        LinearGradient(
                            colors: [Color(hex: "#29143E"), Color(hex: "#090B1A")],
                            startPoint: .top,
                            endPoint: .bottom
                        )
                    )
                    .overlay(RoundedRectangle(cornerRadius: 24).stroke(accent.opacity(0.45), lineWidth: 1.5))

                VStack(spacing: 18) {
                    // Backboard & Rim
                    ZStack {
                        RoundedRectangle(cornerRadius: 12)
                            .stroke(Color.white.opacity(0.85), lineWidth: 3)
                            .frame(width: 150, height: 96)
                            .background(Color.white.opacity(0.06))
                        Rectangle()
                            .stroke(accent, lineWidth: 3)
                            .frame(width: 58, height: 42)
                            .offset(y: 12)
                        Capsule()
                            .fill(accent)
                            .frame(width: 72, height: 8)
                            .offset(y: 36)
                    }
                    .padding(.top, 20)

                    Spacer()

                    // Animated Basketball
                    Text("🏀")
                        .font(.system(size: 48))
                        .offset(y: isBallInFlight ? -CGFloat(sin(ballArcProgress * .pi) * 145) : 0)
                        .scaleEffect(isBallInFlight ? CGFloat(1.0 - 0.25 * ballArcProgress) : 1.0)

                    // Timing Power Meter
                    GeometryReader { barGeo in
                        let w = barGeo.size.width
                        ZStack(alignment: .leading) {
                            Capsule()
                                .fill(Color.white.opacity(0.10))
                            Capsule()
                                .fill(Color.yellow.opacity(0.85))
                                .frame(width: w * 0.20)
                                .offset(x: w * CGFloat(goldCenter - 0.10))
                            Circle()
                                .fill(.white)
                                .frame(width: 24, height: 24)
                                .shadow(color: accent, radius: 8)
                                .offset(x: max(0, min(w - 24, w * CGFloat(meterPos) - 12)))
                        }
                    }
                    .frame(height: 24)
                    .padding(.horizontal, 24)
                    .padding(.bottom, 18)
                }
            }
            .padding(.horizontal)

            Text(shotFeedback)
                .font(.footnote.weight(.semibold))
                .foregroundStyle(.secondary)

            HStack(spacing: 12) {
                if isPlaying {
                    Button {
                        releaseShot()
                    } label: {
                        Label("RELEASE SHOT", systemImage: "basketball.fill")
                            .font(.headline.weight(.heavy))
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 14)
                    }
                    .buttonStyle(.borderedProminent)
                    .tint(accent)
                } else {
                    Button {
                        startMatch()
                    } label: {
                        Label(score > 0 ? "Shoot Again" : "Start 45s Shootout", systemImage: "play.fill")
                            .font(.headline.weight(.bold))
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 14)
                    }
                    .buttonStyle(.borderedProminent)
                    .tint(accent)
                }
            }
            .padding(.horizontal)
            .padding(.bottom, 12)
        }
        .padding(.top, 8)
        .onReceive(frameTimer) { _ in
            guard isPlaying else { return }
            let speed = 0.022 + min(0.018, Double(streak) * 0.003)
            meterPos += speed * meterDirection
            if meterPos >= 0.96 { meterPos = 0.96; meterDirection = -1 }
            if meterPos <= 0.04 { meterPos = 0.04; meterDirection = 1 }

            if isBallInFlight {
                ballArcProgress += 0.09
                if ballArcProgress >= 1.0 {
                    isBallInFlight = false
                    ballArcProgress = 0
                }
            }
        }
        .onReceive(clockTimer) { _ in
            guard isPlaying else { return }
            timeRemaining -= 1
            if timeRemaining <= 0 {
                isPlaying = false
                shotFeedback = "Buzzer! Final rooftop score: \(score) pts."
                onFinish(score)
            }
        }
    }

    private func startMatch() {
        score = 0
        streak = 0
        timeRemaining = 45
        goldCenter = 0.52
        isPlaying = true
        shotFeedback = "Time your release inside the gold sweet spot!"
    }

    private func releaseShot() {
        guard !isBallInFlight else { return }
        isBallInFlight = true
        ballArcProgress = 0.01

        let delta = abs(meterPos - goldCenter)
        if delta <= 0.045 {
            streak += 1
            let pts = 25 + min(25, streak * 5)
            score += pts
            shotFeedback = "PURE SWISH! +\(pts) pts (\(streak)x streak)"
            HapticsAndAudio.shared.notify(.success, enabled: store.hapticsEnabled)
        } else if delta <= 0.11 {
            streak += 1
            let pts = 15 + min(15, streak * 3)
            score += pts
            shotFeedback = "Bank shot good! +\(pts) pts"
            HapticsAndAudio.shared.tap(style: .medium, enabled: store.hapticsEnabled)
        } else {
            streak = 0
            shotFeedback = "Off the rim — reset your rhythm!"
            HapticsAndAudio.shared.tap(style: .light, enabled: store.hapticsEnabled)
        }
        goldCenter = Double.random(in: 0.25...0.75)
    }
}

// MARK: - 3. ZAK'S KITCHEN RUSH (Culinary Ticket & Station Rush)

public struct ZaksKitchenNativeView: View {
    public let accent: Color
    public let onFinish: (Int) -> Void

    private struct RecipeOrder {
        let name: String
        let origin: String
        let emoji: String
        let steps: [String]
    }

    private let menu: [RecipeOrder] = [
        RecipeOrder(name: "Griot & Pikliz Plate", origin: "Haitian Classic", emoji: "🍖", steps: ["Prep", "Season", "Fry", "Plate"]),
        RecipeOrder(name: "Diri ak Djon Djon", origin: "Haitian Feast", emoji: "🍲", steps: ["Prep", "Season", "Simmer", "Plate"]),
        RecipeOrder(name: "Double Smash Burger", origin: "Diner Special", emoji: "🍔", steps: ["Prep", "Grill", "Season", "Plate"]),
        RecipeOrder(name: "Spiced Plantain Bowl", origin: "Island Fusion", emoji: "🍌", steps: ["Prep", "Fry", "Season", "Plate"])
    ]

    private let stations = [
        ("Prep", "🔪", "#47B9A8"),
        ("Season", "✦", "#E5A746"),
        ("Grill", "🔥", "#E23E2D"),
        ("Fry", "♨️", "#D8912E"),
        ("Simmer", "🍲", "#8E5CFF"),
        ("Plate", "🍽️", "#4E89D8")
    ]

    @EnvironmentObject private var store: GamesStore
    @State private var currentOrderIndex: Int = 0
    @State private var stepIndex: Int = 0
    @State private var score: Int = 0
    @State private var combo: Int = 0
    @State private var shiftSeconds: Int = 50
    @State private var isShiftOpen: Bool = false
    @State private var kitchenStatus: String = "Open the kitchen shift and tap stations in exact recipe order!"

    private let shiftClock = Timer.publish(every: 1.0, on: .main, in: .common).autoconnect()

    public var body: some View {
        let activeOrder = menu[currentOrderIndex]
        VStack(spacing: 14) {
            HStack {
                statChip(label: "COINS", value: "\(score)", tint: accent)
                statChip(label: "COMBO", value: combo >= 2 ? "🔥 \(combo)x" : "\(combo)", tint: .orange)
                statChip(label: "SHIFT", value: "\(shiftSeconds)s", tint: Color(hex: "#61F5D7"))
            }
            .padding(.horizontal)

            // Active Order Ticket
            VStack(alignment: .leading, spacing: 10) {
                HStack {
                    Text(activeOrder.emoji).font(.largeTitle)
                    VStack(alignment: .leading, spacing: 2) {
                        Text(activeOrder.origin.uppercased())
                            .font(.caption2.weight(.heavy))
                            .foregroundStyle(accent)
                        Text(activeOrder.name)
                            .font(.title3.weight(.bold))
                    }
                    Spacer()
                }

                HStack(spacing: 8) {
                    ForEach(Array(activeOrder.steps.enumerated()), id: \.offset) { idx, step in
                        Text("\(idx + 1). \(step)")
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .background(
                                Capsule().fill(
                                    idx < stepIndex ? Color.green.opacity(0.30) :
                                    (idx == stepIndex ? accent : Color.white.opacity(0.08))
                                )
                            )
                    }
                }
            }
            .padding(16)
            .background(
                RoundedRectangle(cornerRadius: 20)
                    .fill(Color(hex: "#1A1328"))
                    .overlay(RoundedRectangle(cornerRadius: 20).stroke(accent.opacity(0.45), lineWidth: 1.5))
            )
            .padding(.horizontal)

            // 6 Interactive 3D-Styled Kitchen Stations
            LazyVGrid(columns: [GridItem(.flexible()), GridItem(.flexible()), GridItem(.flexible())], spacing: 12) {
                ForEach(stations, id: \.0) { name, icon, hex in
                    let isExpected = isShiftOpen && activeOrder.steps[stepIndex] == name
                    Button {
                        tapStation(name)
                    } label: {
                        VStack(spacing: 8) {
                            Text(icon).font(.system(size: 30))
                            Text(name.uppercased())
                                .font(.caption.weight(.heavy))
                                .foregroundStyle(.white)
                        }
                        .frame(maxWidth: .infinity, minHeight: 92)
                        .background(
                            RoundedRectangle(cornerRadius: 18)
                                .fill(Color(hex: hex).opacity(isExpected ? 0.42 : 0.16))
                                .overlay(
                                    RoundedRectangle(cornerRadius: 18)
                                        .stroke(Color(hex: hex), lineWidth: isExpected ? 2.5 : 1)
                                )
                        )
                    }
                    .disabled(!isShiftOpen)
                }
            }
            .padding(.horizontal)

            Spacer(minLength: 4)

            Text(kitchenStatus)
                .font(.footnote.weight(.medium))
                .foregroundStyle(.secondary)
                .multilineTextAlignment(.center)
                .padding(.horizontal)

            Button {
                startShift()
            } label: {
                Label(isShiftOpen ? "Restart Shift" : "Start Kitchen Shift", systemImage: "flame.fill")
                    .font(.headline.weight(.bold))
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 14)
            }
            .buttonStyle(.borderedProminent)
            .tint(accent)
            .padding(.horizontal)
            .padding(.bottom, 12)
        }
        .padding(.top, 8)
        .onReceive(shiftClock) { _ in
            guard isShiftOpen else { return }
            shiftSeconds -= 1
            if shiftSeconds <= 0 {
                isShiftOpen = false
                kitchenStatus = "Shift complete! Total kitchen revenue: \(score) pts."
                onFinish(score)
            }
        }
    }

    private func startShift() {
        score = 0
        combo = 0
        shiftSeconds = 50
        stepIndex = 0
        currentOrderIndex = Int.random(in: 0..<menu.count)
        isShiftOpen = true
        kitchenStatus = "Order up! Follow each ticket step in order."
    }

    private func tapStation(_ stationName: String) {
        let order = menu[currentOrderIndex]
        if order.steps[stepIndex] == stationName {
            stepIndex += 1
            HapticsAndAudio.shared.tap(style: .light, enabled: store.hapticsEnabled)
            if stepIndex >= order.steps.count {
                combo += 1
                let earned = 35 + min(30, combo * 5)
                score += earned
                kitchenStatus = "Served \(order.name)! +\(earned) pts"
                HapticsAndAudio.shared.notify(.success, enabled: store.hapticsEnabled)
                stepIndex = 0
                currentOrderIndex = (currentOrderIndex + 1 + Int.random(in: 0...1)) % menu.count
            } else {
                kitchenStatus = "Nice! Next: \(order.steps[stepIndex])"
            }
        } else {
            combo = 0
            score = max(0, score - 5)
            kitchenStatus = "Wrong station! Ticket needs \(order.steps[stepIndex])."
            HapticsAndAudio.shared.notify(.warning, enabled: store.hapticsEnabled)
        }
    }
}

// MARK: - 4. TATTOO MASTER (Touch & Apple Pencil Stencil Tracing)

public struct TattooMasterNativeView: View {
    public let accent: Color
    public let onFinish: (Int) -> Void

    private enum StencilDesign: String, CaseIterable {
        case atomCircle = "Sacred Circle"
        case cyberDiamond = "Cyber Diamond"
        case starCrest = "Solar Cross"
    }

    @EnvironmentObject private var store: GamesStore
    @State private var selectedDesign: StencilDesign = .atomCircle
    @State private var tracedPoints: [CGPoint] = []
    @State private var precisionScore: Int = 0
    @State private var coveragePercent: Int = 0
    @State private var statusMessage: String = "Drag smoothly with your finger or Apple Pencil along the stencil guide."

    public var body: some View {
        VStack(spacing: 14) {
            HStack {
                statChip(label: "PRECISION", value: "\(precisionScore)%", tint: accent)
                statChip(label: "COVERAGE", value: "\(coveragePercent)%", tint: Color(hex: "#61F5D7"))
                statChip(label: "BEST", value: "\(store.highScore(for: "tattoo-master"))%", tint: .yellow)
            }
            .padding(.horizontal)

            Picker("Stencil", selection: $selectedDesign) {
                ForEach(StencilDesign.allCases, id: \.self) { design in
                    Text(design.rawValue).tag(design)
                }
            }
            .pickerStyle(.segmented)
            .padding(.horizontal)
            .onChange(of: selectedDesign) { _, _ in
                clearCanvas()
            }

            GeometryReader { geo in
                let size = geo.size
                let guidePoints = buildGuidePoints(in: size, for: selectedDesign)

                Canvas { context, _ in
                    // Guide Path
                    if let first = guidePoints.first {
                        var guidePath = Path()
                        guidePath.move(to: first)
                        for pt in guidePoints.dropFirst() {
                            guidePath.addLine(to: pt)
                        }
                        context.stroke(
                            guidePath,
                            with: .color(Color.black.opacity(0.28)),
                            style: StrokeStyle(lineWidth: 7, lineCap: .round, lineJoin: .round, dash: [10, 8])
                        )
                    }

                    // User Ink Stroke
                    if let firstInk = tracedPoints.first {
                        var inkPath = Path()
                        inkPath.move(to: firstInk)
                        for pt in tracedPoints.dropFirst() {
                            inkPath.addLine(to: pt)
                        }
                        context.stroke(
                            inkPath,
                            with: .color(Color(hex: "#191528")),
                            style: StrokeStyle(lineWidth: 5, lineCap: .round, lineJoin: .round)
                        )
                    }
                }
                .background(
                    RoundedRectangle(cornerRadius: 24)
                        .fill(Color(hex: "#F4ECE1"))
                        .overlay(RoundedRectangle(cornerRadius: 24).stroke(accent, lineWidth: 2))
                )
                .gesture(
                    DragGesture(minimumDistance: 0)
                        .onChanged { value in
                            tracedPoints.append(value.location)
                            if tracedPoints.count % 8 == 0 {
                                HapticsAndAudio.shared.tap(style: .light, enabled: store.hapticsEnabled)
                            }
                            evaluateStencil(in: size, guide: guidePoints)
                        }
                        .onEnded { _ in
                            evaluateStencil(in: size, guide: guidePoints)
                            if coveragePercent >= 70 {
                                statusMessage = "Stencil locked in at \(precisionScore)% precision!"
                                onFinish(precisionScore)
                            } else {
                                statusMessage = "Keep tracing until coverage reaches at least 70%."
                            }
                        }
                )
            }
            .padding(.horizontal)

            Text(statusMessage)
                .font(.footnote.weight(.medium))
                .foregroundStyle(.secondary)
                .multilineTextAlignment(.center)
                .padding(.horizontal)

            HStack(spacing: 12) {
                Button("Fresh Stencil") {
                    clearCanvas()
                }
                .buttonStyle(.bordered)

                Button {
                    onFinish(precisionScore)
                    statusMessage = "Session saved: \(precisionScore)% Ink Quality!"
                } label: {
                    Label("Submit Ink (\(precisionScore)%)", systemImage: "checkmark.seal.fill")
                        .font(.headline.weight(.bold))
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 10)
                }
                .buttonStyle(.borderedProminent)
                .tint(accent)
                .disabled(tracedPoints.count < 12)
            }
            .padding(.horizontal)
            .padding(.bottom, 12)
        }
        .padding(.top, 8)
    }

    private func clearCanvas() {
        tracedPoints.removeAll()
        precisionScore = 0
        coveragePercent = 0
        statusMessage = "Drag smoothly along the dashed stencil lines."
    }

    private func buildGuidePoints(in size: CGSize, for design: StencilDesign) -> [CGPoint] {
        let cx = size.width / 2
        let cy = size.height / 2
        let radius = min(size.width, size.height) * 0.33
        var pts: [CGPoint] = []

        switch design {
        case .atomCircle:
            for step in 0...48 {
                let angle = (Double(step) / 48.0) * Double.pi * 2.0
                pts.append(CGPoint(x: cx + CGFloat(cos(angle)) * radius, y: cy + CGFloat(sin(angle)) * radius))
            }
        case .cyberDiamond:
            let corners = [
                CGPoint(x: cx, y: cy - radius),
                CGPoint(x: cx + radius, y: cy),
                CGPoint(x: cx, y: cy + radius),
                CGPoint(x: cx - radius, y: cy),
                CGPoint(x: cx, y: cy - radius)
            ]
            for idx in 0..<(corners.count - 1) {
                let a = corners[idx]
                let b = corners[idx + 1]
                for t in 0...12 {
                    let f = CGFloat(t) / 12.0
                    pts.append(CGPoint(x: a.x + (b.x - a.x) * f, y: a.y + (b.y - a.y) * f))
                }
            }
        case .starCrest:
            for t in 0...24 {
                let f = CGFloat(t) / 24.0
                pts.append(CGPoint(x: cx - radius + 2 * radius * f, y: cy))
            }
            for t in 0...24 {
                let f = CGFloat(t) / 24.0
                pts.append(CGPoint(x: cx, y: cy - radius + 2 * radius * f))
            }
        }
        return pts
    }

    private func evaluateStencil(in size: CGSize, guide: [CGPoint]) {
        guard !tracedPoints.isEmpty, !guide.isEmpty else { return }

        var totalError: CGFloat = 0
        for p in tracedPoints {
            let nearest = guide.map { hypot($0.x - p.x, $0.y - p.y) }.min() ?? 50
            totalError += nearest
        }
        let avgError = totalError / CGFloat(tracedPoints.count)

        var coveredCount = 0
        for g in guide {
            let hit = tracedPoints.contains { hypot($0.x - g.x, $0.y - g.y) < 26 }
            if hit { coveredCount += 1 }
        }
        let cov = Int((Double(coveredCount) / Double(guide.count)) * 100.0)
        coveragePercent = min(100, cov)

        let accuracyRaw = max(0.0, 100.0 - Double(avgError) * 1.6)
        precisionScore = Int((accuracyRaw * 0.65) + (Double(coveragePercent) * 0.35))
    }
}

// MARK: - 5. FRENCH QUEST (Montréal, Paris & Haiti Dialogue Adventure)

public struct FrenchQuestNativeView: View {
    public let accent: Color
    public let onFinish: (Int) -> Void

    private struct DialogueScene {
        let city: String
        let flag: String
        let promptFrench: String
        let contextEnglish: String
        let options: [String]
        let correctIndex: Int
    }

    private let scenes: [DialogueScene] = [
        DialogueScene(
            city: "Montréal · Café Saint-Denis",
            flag: "🇨🇦",
            promptFrench: "Bonjour! Que désirez-vous boire ce matin?",
            contextEnglish: "The barista greets you warmly and asks what you would like to drink.",
            options: ["Un café au lait, s'il vous plaît.", "Où est la bibliothèque?", "Il pleut demain."],
            correctIndex: 0
        ),
        DialogueScene(
            city: "Paris · Gare du Nord",
            flag: "🇫🇷",
            promptFrench: "Excusez-moi, cherchez-vous le quai numéro quatre?",
            contextEnglish: "A station attendant asks if you are looking for platform four.",
            options: ["Je m'appelle lundi.", "Oui, merci beaucoup pour votre aide!", "Fermez la fenêtre."],
            correctIndex: 1
        ),
        DialogueScene(
            city: "Port-au-Prince · Marché Artisanal",
            flag: "🇭🇹",
            promptFrench: "Bienvenue! Comment trouvez-vous ces peintures locales?",
            contextEnglish: "An artist welcomes you and asks what you think of the local paintings.",
            options: ["Elles sont magnifiques!", "J'ai perdu mon parapluie.", "À hier soir."],
            correctIndex: 0
        ),
        DialogueScene(
            city: "Montréal · Station Métro Berri",
            flag: "🇨🇦",
            promptFrench: "Pour rejoindre le Vieux-Port, prenez la ligne orange.",
            contextEnglish: "A commuter gives you directions to the Old Port.",
            options: ["C'est très gentil, bonne journée!", "Trois pommes rouges.", "Je dors maintenant."],
            correctIndex: 0
        ),
        DialogueScene(
            city: "Paris · Boulangerie du Quartier",
            flag: "🇫🇷",
            promptFrench: "Voici votre baguette chaude. Ça fait deux euros.",
            contextEnglish: "The baker hands you a warm baguette and states the total.",
            options: ["Voici deux euros, merci!", "Le train part vite.", "Non, je nage."],
            correctIndex: 0
        )
    ]

    @EnvironmentObject private var store: GamesStore
    @State private var index: Int = 0
    @State private var score: Int = 0
    @State private var streak: Int = 0
    @State private var completed: Bool = false
    @State private var feedback: String = "Tap Listen to hear native French pronunciation, then pick the natural reply."

    public var body: some View {
        let scene = scenes[index]
        VStack(spacing: 16) {
            HStack {
                statChip(label: "SCORE", value: "\(score)", tint: accent)
                statChip(label: "MISSION", value: "\(index + 1)/\(scenes.count)", tint: Color(hex: "#61F5D7"))
                statChip(label: "STREAK", value: "\(streak)x", tint: .yellow)
            }
            .padding(.horizontal)

            VStack(alignment: .leading, spacing: 12) {
                HStack {
                    Text("\(scene.flag) \(scene.city.uppercased())")
                        .font(.caption.weight(.heavy))
                        .foregroundStyle(accent)
                    Spacer()
                    Button {
                        HapticsAndAudio.shared.speakFrench(scene.promptFrench, enabled: store.audioEnabled)
                    } label: {
                        Label("Listen", systemImage: "speaker.wave.2.fill")
                            .font(.caption.weight(.bold))
                    }
                    .buttonStyle(.borderedProminent)
                    .tint(accent)
                }

                Text("“\(scene.promptFrench)”")
                    .font(.title3.weight(.bold))
                    .foregroundStyle(.white)

                Text(scene.contextEnglish)
                    .font(.footnote)
                    .foregroundStyle(.secondary)
            }
            .padding(18)
            .background(
                RoundedRectangle(cornerRadius: 22)
                    .fill(Color(hex: "#131C3B"))
                    .overlay(RoundedRectangle(cornerRadius: 22).stroke(accent.opacity(0.45), lineWidth: 1.5))
            )
            .padding(.horizontal)

            if !completed {
                VStack(spacing: 10) {
                    ForEach(Array(scene.options.enumerated()), id: \.offset) { optIdx, text in
                        Button {
                            chooseOption(optIdx)
                        } label: {
                            HStack {
                                Text(text)
                                    .font(.subheadline.weight(.semibold))
                                    .multilineTextAlignment(.leading)
                                Spacer()
                                Image(systemName: "chevron.right.circle.fill")
                            }
                            .padding(16)
                            .frame(maxWidth: .infinity)
                            .background(
                                RoundedRectangle(cornerRadius: 16)
                                    .fill(Color.white.opacity(0.06))
                                    .overlay(RoundedRectangle(cornerRadius: 16).stroke(accent.opacity(0.35), lineWidth: 1))
                            )
                        }
                        .foregroundStyle(.white)
                    }
                }
                .padding(.horizontal)
            } else {
                Button {
                    restartQuest()
                } label: {
                    Label("Replay French Quest Tour", systemImage: "arrow.counterclockwise")
                        .font(.headline.weight(.bold))
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 14)
                }
                .buttonStyle(.borderedProminent)
                .tint(accent)
                .padding(.horizontal)
            }

            Spacer()

            Text(feedback)
                .font(.footnote.weight(.medium))
                .foregroundStyle(.secondary)
                .multilineTextAlignment(.center)
                .padding(.horizontal)
                .padding(.bottom, 16)
        }
        .padding(.top, 8)
    }

    private func chooseOption(_ selected: Int) {
        let scene = scenes[index]
        if selected == scene.correctIndex {
            streak += 1
            let pts = 25 + streak * 5
            score += pts
            feedback = "Très bien! +\(pts) pts"
            HapticsAndAudio.shared.speakFrench(scene.options[selected], enabled: store.audioEnabled)
            HapticsAndAudio.shared.notify(.success, enabled: store.hapticsEnabled)
        } else {
            streak = 0
            feedback = "Not quite — expected: “\(scene.options[scene.correctIndex])”"
            HapticsAndAudio.shared.notify(.warning, enabled: store.hapticsEnabled)
        }

        if index + 1 < scenes.count {
            index += 1
        } else {
            completed = true
            feedback = "Tour complete! Final score: \(score) pts."
            onFinish(score)
        }
    }

    private func restartQuest() {
        index = 0
        score = 0
        streak = 0
        completed = false
        feedback = "New Francophonie tour started!"
    }
}

// MARK: - Shared HUD Stat Chip

private func statChip(label: String, value: String, tint: Color) -> some View {
    VStack(alignment: .leading, spacing: 2) {
        Text(label)
            .font(.system(size: 10, weight: .heavy))
            .foregroundStyle(.secondary)
        Text(value)
            .font(.subheadline.weight(.black))
            .foregroundStyle(tint)
            .lineLimit(1)
    }
    .frame(maxWidth: .infinity, alignment: .leading)
    .padding(.horizontal, 12)
    .padding(.vertical, 9)
    .background(
        RoundedRectangle(cornerRadius: 14)
            .fill(Color.white.opacity(0.05))
            .overlay(RoundedRectangle(cornerRadius: 14).stroke(tint.opacity(0.28), lineWidth: 1))
    )
}
