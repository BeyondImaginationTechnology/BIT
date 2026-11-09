import SwiftUI
import UIKit

@MainActor
public struct TodayView: View {
    @StateObject private var store = HistoryStore.shared
    @State private var showingAcademySheet = false

    private let terracotta = Color(red: 0.690, green: 0.435, blue: 0.184)

    public init() {}

    public var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 20) {
                // Header Badge
                HStack {
                    Label("DAILY HISTORY FACT", systemImage: "scroll.fill")
                        .font(.caption)
                        .fontWeight(.heavy)
                        .foregroundColor(terracotta)
                    Spacer()
                    if let fact = store.currentFact {
                        Text("\(fact.number)/55")
                            .font(.caption)
                            .fontWeight(.bold)
                            .padding(.horizontal, 10)
                            .padding(.vertical, 4)
                            .background(terracotta.opacity(0.15))
                            .clipShape(Capsule())
                    }
                }

                // Main Fact Card
                VStack(alignment: .leading, spacing: 14) {
                    if let fact = store.currentFact {
                        Text(fact.title)
                            .font(.system(.largeTitle, design: .serif))
                            .fontWeight(.bold)

                        Text(fact.fact)
                            .font(.body)
                            .lineSpacing(4)
                            .foregroundColor(.primary)

                        if let lesson = fact.lesson {
                            Divider()
                                .padding(.vertical, 4)

                            VStack(alignment: .leading, spacing: 6) {
                                Text("HISTORICAL LESSON")
                                    .font(.caption2)
                                    .fontWeight(.black)
                                    .foregroundColor(.secondary)

                                Text(lesson)
                                    .font(.subheadline)
                                    .foregroundColor(.secondary)
                            }
                        }

                        // Action links
                        HStack(spacing: 16) {
                            if let sourceURL = fact.sourceURL {
                                Link(destination: sourceURL) {
                                    Label("Primary Source", systemImage: "arrow.up.right.square")
                                        .font(.subheadline)
                                        .fontWeight(.semibold)
                                }
                            }

                            if let instaURL = fact.instagramURL {
                                Link(destination: instaURL) {
                                    Label("Instagram", systemImage: "camera")
                                        .font(.subheadline)
                                        .fontWeight(.semibold)
                                }
                            }
                        }
                        .padding(.top, 8)
                    } else if store.isLoading {
                        ProgressView("Loading today's evidence...")
                            .padding()
                    }
                }
                .padding(22)
                .background(Color(UIColor.secondarySystemGroupedBackground))
                .cornerRadius(20)
                .shadow(color: Color.black.opacity(0.06), radius: 10, y: 4)

                // Launch Academy Button
                Button {
                    showingAcademySheet = true
                } label: {
                    HStack {
                        VStack(alignment: .leading, spacing: 4) {
                            Text("Open Evidence Lesson")
                                .font(.headline)
                            Text("Explore artifacts, sources & tests in the Academy")
                                .font(.caption)
                                .opacity(0.85)
                        }
                        Spacer()
                        Image(systemName: "arrow.right.circle.fill")
                            .font(.title2)
                    }
                    .foregroundColor(.white)
                    .padding()
                    .background(terracotta)
                    .cornerRadius(16)
                }

                // Ethos Note
                VStack(alignment: .leading, spacing: 6) {
                    Text("ABOUT BEYOND ANCIENT")
                        .font(.caption2)
                        .fontWeight(.black)
                        .foregroundColor(.secondary)

                    Text("Beyond Ancient distinguishes evidence, interpretation, tradition, and uncertainty. Human remains, sacred objects, and cultural heritage are studied with critical care and respect.")
                        .font(.caption)
                        .foregroundColor(.secondary)
                        .lineSpacing(2)
                }
                .padding(.top, 8)
            }
            .padding()
        }
        .navigationTitle("Beyond Ancient")
        .task {
            await store.fetchDailyFact()
        }
        .refreshable {
            await store.fetchDailyFact()
        }
        .sheet(isPresented: $showingAcademySheet) {
            NavigationStack {
                AcademyWebView()
                    .navigationTitle("Academy Campus")
                    .navigationBarTitleDisplayMode(.inline)
                    .toolbar {
                        ToolbarItem(placement: .cancellationAction) {
                            Button("Done") {
                                showingAcademySheet = false
                            }
                        }
                    }
            }
        }
    }
}
