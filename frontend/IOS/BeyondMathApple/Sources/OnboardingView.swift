import SwiftUI

struct OnboardingView: View {
    @Binding var isPresented: Bool
    @EnvironmentObject private var auth: BeyondMathAuth
    @State private var currentStep = 0

    var body: some View {
        ZStack {
            Color.mathNavy.ignoresSafeArea()

            VStack(spacing: 24) {
                HStack {
                    Spacer()
                    Button("Skip") {
                        completeOnboarding()
                    }
                    .font(.subheadline.bold())
                    .foregroundStyle(Color.mathMuted)
                }
                .padding(.horizontal, 24)
                .padding(.top, 16)

                TabView(selection: $currentStep) {
                    OnboardingSlide(
                        icon: "function",
                        iconColor: .mathBlue,
                        title: "University Calculus & CS",
                        subtitle: "From Pre-Calculus 12 entrance benchmarks to Differential & Integral Calculus, Discrete Math, and 3D graphics linear algebra."
                    )
                    .tag(0)

                    OnboardingSlide(
                        icon: "brain.head.profile",
                        iconColor: .mathPurple,
                        title: "Socratic AI Tutor",
                        subtitle: "Interactive hints, difference quotients, Riemann sums, and algorithm step-throughs built for real understanding."
                    )
                    .tag(1)

                    OnboardingSlide(
                        icon: "person.crop.circle.badge.checkmark",
                        iconColor: .mathGreen,
                        title: "Sync with Beyond ID",
                        subtitle: "Track your progress, earn Bit$ rewards, save certificates, and continue across web and mobile seamlessly."
                    )
                    .tag(2)
                }
                .tabViewStyle(.page(indexDisplayMode: .always))

                VStack(spacing: 12) {
                    if currentStep == 2 {
                        Button {
                            auth.signIn()
                        } label: {
                            HStack(spacing: 8) {
                                Image(systemName: "person.fill.badge.plus")
                                Text(auth.isSignedIn ? "Signed in with Beyond ID" : "Sign In with Beyond ID")
                            }
                            .font(.headline.bold())
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 16)
                            .background(Color.mathBlue, in: RoundedRectangle(cornerRadius: 16))
                            .foregroundStyle(.white)
                        }
                        .buttonStyle(.plain)

                        Button {
                            completeOnboarding()
                        } label: {
                            Text("Continue as Guest")
                                .font(.headline)
                                .frame(maxWidth: .infinity)
                                .padding(.vertical, 14)
                                .background(Color.mathPanel, in: RoundedRectangle(cornerRadius: 16))
                                .foregroundStyle(Color.mathMuted)
                        }
                        .buttonStyle(.plain)
                    } else {
                        Button {
                            withAnimation { currentStep += 1 }
                        } label: {
                            HStack {
                                Text("Next")
                                Image(systemName: "arrow.right")
                            }
                            .font(.headline.bold())
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 16)
                            .background(Color.mathBlue, in: RoundedRectangle(cornerRadius: 16))
                            .foregroundStyle(.white)
                        }
                        .buttonStyle(.plain)
                    }
                }
                .padding(.horizontal, 24)
                .padding(.bottom, 28)
            }
        }
    }

    private func completeOnboarding() {
        UserDefaults.standard.set(true, forKey: "beyondMath.hasCompletedOnboarding")
        withAnimation {
            isPresented = false
        }
    }
}

private struct OnboardingSlide: View {
    let icon: String
    let iconColor: Color
    let title: String
    let subtitle: String

    var body: some View {
        VStack(spacing: 20) {
            Spacer()
            ZStack {
                Circle()
                    .fill(iconColor.opacity(0.15))
                    .frame(width: 120, height: 120)
                Image(systemName: icon)
                    .font(.system(size: 54, weight: .bold))
                    .foregroundStyle(iconColor)
            }

            Text(title)
                .font(.system(size: 28, weight: .bold, design: .rounded))
                .multilineTextAlignment(.center)
                .foregroundStyle(Color.mathText)
                .padding(.horizontal, 16)

            Text(subtitle)
                .font(.body)
                .multilineTextAlignment(.center)
                .foregroundStyle(Color.mathMuted)
                .lineSpacing(4)
                .padding(.horizontal, 24)

            Spacer()
        }
    }
}
