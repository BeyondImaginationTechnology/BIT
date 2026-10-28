import SwiftUI

struct WorkoutView: View {
    @EnvironmentObject private var store: HealthStore

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 18) {
                // Header
                VStack(alignment: .leading, spacing: 4) {
                    Text("Workout & Movement")
                        .font(.largeTitle.weight(.black))
                        .foregroundStyle(.black)
                    Text("Daily movement routines and active recovery recommendations.")
                        .font(.subheadline.weight(.medium))
                        .foregroundStyle(Color(white: 0.3))
                }
                .padding(.horizontal)
                .padding(.top, 16)

                // Recommended Workout Card
                if let recommended = store.recommendedWorkout {
                    VStack(alignment: .leading, spacing: 12) {
                        HStack {
                            Text("RECOMMENDED FOR YOU")
                                .font(.caption.weight(.black))
                                .foregroundStyle(Color.healthPurple)
                            Spacer()
                            Text(recommended.intensity)
                                .font(.caption2.weight(.bold))
                                .padding(.horizontal, 8)
                                .padding(.vertical, 4)
                                .background(Color.healthPurple.opacity(0.12))
                                .foregroundStyle(Color.healthPurple)
                                .clipShape(Capsule())
                        }

                        Text(recommended.title)
                            .font(.title2.weight(.black))
                            .foregroundStyle(.black)

                        Text(recommended.reason)
                            .font(.subheadline)
                            .foregroundStyle(Color(white: 0.25))

                        VStack(alignment: .leading, spacing: 6) {
                            Text("MOVES:")
                                .font(.caption2.weight(.heavy))
                                .foregroundStyle(.secondary)
                            ForEach(recommended.moves, id: \.self) { move in
                                HStack(spacing: 8) {
                                    Image(systemName: "checkmark.circle.fill")
                                        .foregroundStyle(Color.healthPurple)
                                    Text(move)
                                        .font(.subheadline.weight(.semibold))
                                        .foregroundStyle(.black)
                                }
                            }
                        }
                        .padding(.top, 4)

                        Button(action: {
                            store.addEntry(
                                category: .workout,
                                title: "Completed: \(recommended.title)",
                                detail: "\(recommended.durationMinutes) min \(recommended.intensity) workout logged.",
                                date: .now
                            )
                        }) {
                            HStack {
                                Image(systemName: "play.circle.fill")
                                Text("Log Completed (\(recommended.durationMinutes)m)")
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
                    .padding(20)
                    .background(Color.white)
                    .cornerRadius(20)
                    .overlay(
                        RoundedRectangle(cornerRadius: 20)
                            .stroke(Color.black.opacity(0.15), lineWidth: 1)
                    )
                    .shadow(color: Color.black.opacity(0.06), radius: 10, x: 0, y: 4)
                    .padding(.horizontal)
                }

                // All Workouts List
                VStack(alignment: .leading, spacing: 12) {
                    Text("All Movement Routines")
                        .font(.title3.weight(.bold))
                        .foregroundStyle(.black)
                        .padding(.horizontal)

                    ForEach(store.workouts) { workout in
                        VStack(alignment: .leading, spacing: 8) {
                            HStack {
                                Text(workout.title)
                                    .font(.headline.weight(.bold))
                                    .foregroundStyle(.black)
                                Spacer()
                                Text("\(workout.durationMinutes) mins")
                                    .font(.caption.weight(.bold))
                                    .foregroundStyle(Color(white: 0.3))
                            }
                            Text(workout.reason)
                                .font(.caption)
                                .foregroundStyle(Color(white: 0.3))
                        }
                        .padding(16)
                        .background(Color.white)
                        .cornerRadius(14)
                        .overlay(
                            RoundedRectangle(cornerRadius: 14)
                                .stroke(Color.black.opacity(0.1), lineWidth: 1)
                        )
                        .padding(.horizontal)
                    }
                }

                Spacer(minLength: 40)
            }
        }
        .background(Color.healthBackground.ignoresSafeArea())
        .navigationTitle("Workout")
    }
}
