import SwiftUI

public struct CampusesView: View {
    @ObservedObject var store = AcademyStore.shared

    public var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 20) {
                // Header
                VStack(alignment: .leading, spacing: 8) {
                    Label("CONNECTED CAMPUSES", systemImage: "building.2.crop.circle.fill")
                        .font(.caption2)
                        .fontWeight(.heavy)
                        .foregroundStyle(Color(hex: "#ffbf32"))

                    Text("Explore Specialized Academies")
                        .font(.title.bold())

                    Text("Immersive interactive learning environments across university STEM, language fluency, history, theology, and developer engineering.")
                        .font(.subheadline)
                        .foregroundStyle(.secondary)
                        .lineSpacing(3)
                }
                .padding()
                .background(Color(uiColor: .secondarySystemGroupedBackground))
                .clipShape(RoundedRectangle(cornerRadius: 20))

                Text("Specialized Disciplines")
                    .font(.title3.bold())

                ForEach(store.campuses) { campus in
                    NavigationLink {
                        CampusHostView(campus: campus)
                    } label: {
                        HStack(alignment: .top, spacing: 16) {
                            ZStack {
                                RoundedRectangle(cornerRadius: 14)
                                    .fill(campus.accentColor.opacity(0.18))
                                    .frame(width: 48, height: 48)
                                Image(systemName: campus.icon)
                                    .font(.title3)
                                    .foregroundStyle(campus.accentColor)
                            }

                            VStack(alignment: .leading, spacing: 5) {
                                HStack {
                                    Text(campus.title)
                                        .font(.headline)
                                        .foregroundStyle(.primary)
                                    Spacer()
                                    Text(campus.category)
                                        .font(.caption2.bold())
                                        .padding(.horizontal, 8)
                                        .padding(.vertical, 3)
                                        .background(campus.accentColor.opacity(0.12))
                                        .foregroundStyle(campus.accentColor)
                                        .clipShape(Capsule())
                                }

                                Text(campus.subtitle)
                                    .font(.subheadline)
                                    .foregroundStyle(.secondary)
                                    .lineLimit(2)
                            }

                            Image(systemName: "chevron.right")
                                .font(.caption.bold())
                                .foregroundStyle(.secondary)
                                .padding(.top, 4)
                        }
                        .padding()
                        .background(Color(uiColor: .secondarySystemGroupedBackground))
                        .overlay(
                            RoundedRectangle(cornerRadius: 18)
                                .stroke(campus.accentColor.opacity(0.2), lineWidth: 1)
                        )
                        .clipShape(RoundedRectangle(cornerRadius: 18))
                    }
                    .buttonStyle(.plain)
                }
            }
            .padding()
        }
        .navigationTitle("Campuses")
    }
}

public struct CampusHostView: View {
    public let campus: SubjectCampus

    public var body: some View {
        VStack(spacing: 0) {
            AcademyWebView(url: campus.webURL)
                .ignoresSafeArea(edges: .bottom)
        }
        .navigationTitle(campus.title)
        .navigationBarTitleDisplayMode(.inline)
        .toolbar {
            ToolbarItem(placement: .topBarTrailing) {
                Link(destination: campus.webURL) {
                    Image(systemName: "safari")
                }
            }
        }
    }
}
