import SwiftUI

struct WorkoutView: View {
    @EnvironmentObject private var store: HealthStore

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 18) {
                WorkoutHeader()
                WorkoutStepBanner()
                RecommendedWorkoutCard()
                MovementRoutinesList()
                Spacer(minLength: 40)
            }
        }
        .background(Color.healthBackground.ignoresSafeArea())
        .navigationTitle("Workout")
    }
}

struct WorkoutHeader: View {
    var body: some View {
        VStack(alignment: .leading, spacing: 4) {
            Text("Workout & Movement")
                .font(.largeTitle.weight(.black))
                .foregroundStyle(.black)
            Text("Daily movement routines and active recovery recommendations.")
                .font(.subheadline.weight(.bold))
                .foregroundStyle(.black)
        }
        .padding(.horizontal)
        .padding(.top, 16)
    }
}

struct RecommendedWorkoutCard: View {
    @EnvironmentObject private var store: HealthStore

    var body: some View {
        if let recommended = store.recommendedWorkout {
            RecommendedWorkoutDetailCard(recommended: recommended)
        }
    }
}

struct RecommendedWorkoutHeader: View {
    let intensity: String

    var body: some View {
        HStack {
            Text("RECOMMENDED FOR YOU")
                .font(.caption.weight(.black))
                .foregroundStyle(Color.healthPurple)
            Spacer()
            Text(intensity)
                .font(.caption2.weight(.bold))
                .padding(.horizontal, 8)
                .padding(.vertical, 4)
                .background(Color.healthPurple.opacity(0.12))
                .foregroundStyle(Color.healthPurple)
                .clipShape(Capsule())
        }
    }
}

struct WorkoutMovesList: View {
    let moves: [String]

    var body: some View {
        VStack(alignment: .leading, spacing: 6) {
            Text("MOVES:")
                .font(.caption2.weight(.heavy))
                .foregroundStyle(.black)
            ForEach(moves, id: \.self) { (move: String) in
                HStack(spacing: 8) {
                    Image(systemName: "checkmark.circle.fill")
                        .foregroundStyle(Color.healthPurple)
                    Text(move)
                        .font(.subheadline.weight(.bold))
                        .foregroundStyle(.black)
                }
            }
        }
        .padding(.top, 4)
    }
}

struct LogWorkoutButton: View {
    let durationMinutes: Int
    let onLog: () -> Void

    var body: some View {
        Button(action: onLog) {
            HStack {
                Image(systemName: "play.circle.fill")
                Text("Log Completed (\(durationMinutes)m)")
            }
            .font(.headline.weight(.bold))
            .frame(maxWidth: .infinity)
            .padding(.vertical, 14)
            .background(Color.healthPurple)
            .foregroundStyle(.white)
            .cornerRadius(12)
        }
        .padding(.top, 8)
    }
}

struct RecommendedWorkoutDetailCard: View {
    @EnvironmentObject private var store: HealthStore
    let recommended: WorkoutRecommendation

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {
            RecommendedWorkoutHeader(intensity: recommended.intensity)

            Text(recommended.title)
                .font(.title2.weight(.black))
                .foregroundStyle(.black)

            Text(recommended.reason)
                .font(.subheadline.weight(.semibold))
                .foregroundStyle(.black)

            WorkoutMovesList(moves: recommended.moves)

            LogWorkoutButton(durationMinutes: recommended.durationMinutes) {
                store.addEntry(
                    category: .workout,
                    title: "Completed: \(recommended.title)",
                    detail: "\(recommended.durationMinutes) min \(recommended.intensity) workout logged.",
                    date: .now
                )
            }
        }
        .padding(20)
        .background(Color.white)
        .cornerRadius(20)
        .overlay(
            RoundedRectangle(cornerRadius: 20)
                .stroke(Color.black.opacity(0.2), lineWidth: 1.5)
        )
        .shadow(color: Color.black.opacity(0.06), radius: 10, x: 0, y: 4)
        .padding(.horizontal)
    }
}

struct MovementRoutinesList: View {
    @EnvironmentObject private var store: HealthStore

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {
            Text("All Movement Routines")
                .font(.title3.weight(.black))
                .foregroundStyle(.black)
                .padding(.horizontal)

            ForEach(store.workouts) { workout in
                VStack(alignment: .leading, spacing: 8) {
                    HStack {
                        Text(workout.title)
                            .font(.headline.weight(.black))
                            .foregroundStyle(.black)
                        Spacer()
                        Text("\(workout.durationMinutes) mins")
                            .font(.caption.weight(.heavy))
                            .foregroundStyle(.black)
                    }
                    Text(workout.reason)
                        .font(.caption.weight(.semibold))
                        .foregroundStyle(.black)
                }
                .padding(16)
                .background(Color.white)
                .cornerRadius(14)
                .overlay(
                    RoundedRectangle(cornerRadius: 14)
                        .stroke(Color.black.opacity(0.15), lineWidth: 1)
                )
                .padding(.horizontal)
            }
        }
    }
}

struct WorkoutStepBanner: View {
    @ObservedObject private var stepManager = StepTrackerManager.shared
    @State private var showStepDetail: Bool = false

    var body: some View {
        Button(action: {
            showStepDetail = true
        }) {
            HStack(spacing: 14) {
                ZStack {
                    Circle()
                        .fill(Color.healthTeal.opacity(0.15))
                        .frame(width: 48, height: 48)
                    Image(systemName: "figure.walk")
                        .font(.title3)
                        .foregroundStyle(Color.healthTeal)
                }

                VStack(alignment: .leading, spacing: 2) {
                    HStack {
                        Text("\(stepManager.todaySteps) Steps Today")
                            .font(.headline.weight(.black))
                            .foregroundStyle(.black)
                        Spacer()
                        Text("\(Int(stepManager.goalProgress * 100))% of goal")
                            .font(.caption2.weight(.black))
                            .padding(.horizontal, 6)
                            .padding(.vertical, 2)
                            .background(Color.healthTeal.opacity(0.15))
                            .foregroundStyle(Color.healthTeal)
                            .clipShape(Capsule())
                    }

                    Text("iPhone pedometer · \(String(format: "%.1f", stepManager.todayDistanceMiles)) mi · \(stepManager.todayCaloriesEstimated) kcal · No Watch Needed")
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }

                Image(systemName: "chevron.right")
                    .font(.caption.weight(.bold))
                    .foregroundStyle(.black)
            }
            .padding(16)
            .background(Color.white)
            .cornerRadius(16)
            .overlay(
                RoundedRectangle(cornerRadius: 16)
                    .stroke(Color.black.opacity(0.12), lineWidth: 1)
            )
        }
        .padding(.horizontal)
        .buttonStyle(.plain)
        .sheet(isPresented: $showStepDetail) {
            StepTrackerDetailView()
        }
    }
}
