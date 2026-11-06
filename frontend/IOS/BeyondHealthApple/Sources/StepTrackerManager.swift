import Foundation
import CoreMotion
import SwiftUI

public struct DailyStepRecord: Identifiable, Codable, Hashable {
    public var id: String { dateString }
    public let date: Date
    public let dateString: String
    public let dayLabel: String
    public var steps: Int
    public var distanceMeters: Double
    public var floors: Int

    public var distanceMiles: Double {
        distanceMeters / 1609.344
    }

    public var distanceKilometers: Double {
        distanceMeters / 1000.0
    }

    public var caloriesEstimated: Int {
        Int(Double(steps) * 0.04)
    }
}

@MainActor
final class StepTrackerManager: ObservableObject {
    static let shared = StepTrackerManager()

    // MARK: - Published Properties
    @Published var todaySteps: Int = 0
    @Published var todayDistanceMeters: Double = 0.0
    @Published var todayFloors: Int = 0
    @Published var currentCadence: Double = 0.0 // steps/sec
    @Published var currentPaceSecondsPerMeter: Double = 0.0
    @Published var pastWeekSteps: [DailyStepRecord] = []
    @Published var isPedometerAvailable: Bool = false
    @Published var isTrackingLive: Bool = false
    @Published var permissionStatus: String = "Unknown"
    @Published var errorMessage: String? = nil

    @Published var dailyStepGoal: Int {
        didSet {
            UserDefaults.standard.set(dailyStepGoal, forKey: "beyond_health_daily_step_goal")
        }
    }

    @Published var rewardedMilestones: Set<Int> = [] {
        didSet {
            let array = Array(rewardedMilestones)
            UserDefaults.standard.set(array, forKey: "beyond_health_rewarded_step_milestones")
        }
    }

    private let pedometer = CMPedometer()
    private var isQuerying = false

    var todayDistanceMiles: Double {
        todayDistanceMeters / 1609.344
    }

    var todayDistanceKilometers: Double {
        todayDistanceMeters / 1000.0
    }

    var todayCaloriesEstimated: Int {
        Int(Double(todaySteps) * 0.04)
    }

    var goalProgress: Double {
        guard dailyStepGoal > 0 else { return 0 }
        return min(Double(todaySteps) / Double(dailyStepGoal), 1.0)
    }

    var goalPercentageInt: Int {
        Int(goalProgress * 100)
    }

    // MARK: - Init
    init() {
        let storedGoal = UserDefaults.standard.integer(forKey: "beyond_health_daily_step_goal")
        self.dailyStepGoal = storedGoal > 0 ? storedGoal : 8000

        if let storedRewards = UserDefaults.standard.array(forKey: "beyond_health_rewarded_step_milestones") as? [Int] {
            self.rewardedMilestones = Set(storedRewards)
        }

        self.isPedometerAvailable = CMPedometer.isStepCountingAvailable()
        startTracking()
    }

    // MARK: - Core Motion Tracking (No Watch Needed)
    func startTracking() {
        guard CMPedometer.isStepCountingAvailable() else {
            self.isPedometerAvailable = false
            self.permissionStatus = "Hardware Unavailable"
            return
        }

        self.isPedometerAvailable = true
        fetchTodaySteps()
        fetchPastWeekSteps()
        startLivePedometerUpdates()
    }

    func fetchTodaySteps() {
        guard CMPedometer.isStepCountingAvailable() else { return }

        let calendar = Calendar.current
        let startOfDay = calendar.startOfDay(for: Date.now)
        let now = Date.now

        pedometer.queryPedometerData(from: startOfDay, to: now) { [weak self] data, error in
            DispatchQueue.main.async {
                guard let self = self else { return }
                if let error = error {
                    self.errorMessage = error.localizedDescription
                    self.permissionStatus = "Denied or Restricted"
                    return
                }

                if let data = data {
                    self.permissionStatus = "Authorized (iPhone Pedometer)"
                    self.todaySteps = data.numberOfSteps.intValue
                    if let dist = data.distance {
                        self.todayDistanceMeters = dist.doubleValue
                    }
                    if let floors = data.floorsAscended {
                        self.todayFloors = floors.intValue
                    }
                }
            }
        }
    }

    func startLivePedometerUpdates() {
        guard CMPedometer.isStepCountingAvailable() else { return }

        let startOfDay = Calendar.current.startOfDay(for: Date.now)
        isTrackingLive = true

        pedometer.startUpdates(from: startOfDay) { [weak self] data, error in
            DispatchQueue.main.async {
                guard let self = self else { return }
                if let error = error {
                    self.isTrackingLive = false
                    self.errorMessage = error.localizedDescription
                    return
                }

                if let data = data {
                    self.todaySteps = data.numberOfSteps.intValue
                    if let dist = data.distance {
                        self.todayDistanceMeters = dist.doubleValue
                    }
                    if let floors = data.floorsAscended {
                        self.todayFloors = floors.intValue
                    }
                    if let cadence = data.currentCadence {
                        self.currentCadence = cadence.doubleValue
                    }
                    if let pace = data.currentPace {
                        self.currentPaceSecondsPerMeter = pace.doubleValue
                    }
                }
            }
        }
    }

    func fetchPastWeekSteps() {
        guard CMPedometer.isStepCountingAvailable(), !isQuerying else { return }
        isQuerying = true

        let calendar = Calendar.current
        let today = calendar.startOfDay(for: Date.now)
        var records: [DailyStepRecord] = []
        let group = DispatchGroup()

        let dayFormatter = DateFormatter()
        dayFormatter.dateFormat = "EEE"

        let isoFormatter = DateFormatter()
        isoFormatter.dateFormat = "yyyy-MM-dd"

        for dayOffset in (0...6).reversed() {
            guard let dayStart = calendar.date(byAdding: .day, value: -dayOffset, to: today),
                  let dayEnd = calendar.date(byAdding: .day, value: 1, to: dayStart) else { continue }

            let queryEnd = (dayOffset == 0) ? Date.now : dayEnd
            let dateStr = isoFormatter.string(from: dayStart)
            let dayLbl = dayOffset == 0 ? "Today" : dayFormatter.string(from: dayStart)

            group.enter()
            pedometer.queryPedometerData(from: dayStart, to: queryEnd) { data, _ in
                let steps = data?.numberOfSteps.intValue ?? 0
                let distance = data?.distance?.doubleValue ?? 0.0
                let floors = data?.floorsAscended?.intValue ?? 0

                let record = DailyStepRecord(
                    date: dayStart,
                    dateString: dateStr,
                    dayLabel: dayLbl,
                    steps: steps,
                    distanceMeters: distance,
                    floors: floors
                )
                DispatchQueue.main.async {
                    records.append(record)
                    group.leave()
                }
            }
        }

        group.notify(queue: .main) { [weak self] in
            guard let self = self else { return }
            self.isQuerying = false
            // Sort chronologically from 6 days ago up to today
            records.sort { $0.date < $1.date }
            self.pastWeekSteps = records
        }
    }

    func addManualSteps(count: Int) {
        todaySteps += count
        todayDistanceMeters += Double(count) * 0.762 // ~0.762m per stride average
    }

    // Check and award BIT$ milestone rewards
    func checkMilestoneRewards(healthStore: HealthStore) {
        let milestones = [
            (steps: 5000, reward: 0.05, label: "5,000 Steps Daily Goal"),
            (steps: 10000, reward: 0.10, label: "10,000 Steps Master Milestone")
        ]

        for m in milestones {
            if todaySteps >= m.steps && !rewardedMilestones.contains(m.steps) {
                rewardedMilestones.insert(m.steps)
                healthStore.bitBalance += m.reward
                healthStore.persist()
            }
        }
    }
}
