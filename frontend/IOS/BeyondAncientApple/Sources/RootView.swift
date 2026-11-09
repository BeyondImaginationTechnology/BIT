import SwiftUI

@MainActor
public struct RootView: View {
    private let terracotta = Color(red: 0.690, green: 0.435, blue: 0.184)

    public init() {}

    public var body: some View {
        TabView {
            NavigationStack {
                TodayView()
            }
            .tabItem {
                Label("Today", systemImage: "flame.fill")
            }

            NavigationStack {
                AcademyWebView()
                    .navigationTitle("Academy Campus")
                    .navigationBarTitleDisplayMode(.inline)
            }
            .tabItem {
                Label("Academy", systemImage: "book.closed.fill")
            }

            NavigationStack {
                ModulesListView()
            }
            .tabItem {
                Label("Modules", systemImage: "square.grid.2x2.fill")
            }
        }
        .tint(terracotta)
    }
}

@MainActor
struct ModulesListView: View {
    private let terracotta = Color(red: 0.690, green: 0.435, blue: 0.184)

    var body: some View {
        List {
            Section(header: Text("CURRICULUM OVERVIEW")) {
                ForEach(AcademyModule.catalog) { module in
                    VStack(alignment: .leading, spacing: 6) {
                        HStack {
                            Text(module.icon)
                                .font(.title2)
                            Text("MODULE \(module.number)")
                                .font(.caption)
                                .fontWeight(.black)
                                .foregroundColor(terracotta)
                            Spacer()
                        }
                        Text(module.title)
                            .font(.headline)
                        Text(module.description)
                            .font(.subheadline)
                            .foregroundColor(.secondary)
                    }
                    .padding(.vertical, 4)
                }
            }
        }
        .navigationTitle("50 Lessons")
    }
}
