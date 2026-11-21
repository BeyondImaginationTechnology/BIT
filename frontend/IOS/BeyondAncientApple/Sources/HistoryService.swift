import Foundation
import Combine

@MainActor
public final class HistoryStore: ObservableObject {
    @Published public var currentFact: HistoryFact?
    @Published public var currentDate: String = ""
    @Published public var isLoading: Bool = false
    @Published public var errorMessage: String?

    public static let shared = HistoryStore()

    nonisolated public static let fallbackFact = HistoryFact(
        number: 12,
        title: "Knights Templar",
        fact: "The Knights Templar began in 1119 as warrior monks protecting pilgrims and later operated an international financial network: deposits in one city could be withdrawn in another, and they lent to kings.",
        lesson: "Separate the documented medieval banking network from later myths about treasure, the Grail, and Friday the 13th.",
        sourceURL: URL(string: "https://www.britannica.com/topic/Knights-Templar"),
        instagramURL: URL(string: "https://www.instagram.com/beyondancientapp/p/DcqjiGTm2ug/"),
        assetURL: nil
    )

    private let endpoint = URL(string: "https://beyondimagination.co.technology/beyond-ancient/api/daily-history-fact.php")!

    public init() {
        self.currentFact = Self.fallbackFact
    }

    public func fetchDailyFact() async {
        isLoading = true
        errorMessage = nil

        do {
            var request = URLRequest(url: endpoint)
            request.timeoutInterval = 10
            request.setValue("application/json", forHTTPHeaderField: "Accept")

            let (data, response) = try await URLSession.shared.data(for: request)
            guard let http = response as? HTTPURLResponse, (200...299).contains(http.statusCode) else {
                throw URLError(.badServerResponse)
            }

            let envelope = try JSONDecoder().decode(DailyHistoryEnvelope.self, from: data)
            if let fact = envelope.fact {
                self.currentFact = fact
                self.currentDate = envelope.date
            }
        } catch {
            self.errorMessage = error.localizedDescription
            if self.currentFact == nil {
                self.currentFact = Self.fallbackFact
            }
        }

        isLoading = false
    }
}
