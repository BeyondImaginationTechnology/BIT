import SwiftUI

private enum TranslateMode: String, CaseIterable, Identifiable {
    case translate
    case ask

    var id: String { rawValue }
    var title: String { self == .translate ? "Translate" : "Ask" }
}

private enum SourceLanguage: String, CaseIterable, Identifiable {
    case english, spanish, kreyol, patois, italian, german, portuguese, russian, lingala, swahili, arabic, french

    var id: String { rawValue }
    var title: String {
        switch self {
        case .english: "English"
        case .spanish: "Spanish"
        case .kreyol: "Haitian Kreyòl"
        case .patois: "Jamaican Patois"
        case .italian: "Italian"
        case .german: "German"
        case .portuguese: "Portuguese"
        case .russian: "Russian"
        case .lingala: "Lingala"
        case .swahili: "Swahili"
        case .arabic: "Arabic"
        case .french: "French"
        }
    }
}

struct TranslateView: View {
    @EnvironmentObject private var store: AppStore
    @FocusState private var isInputFocused: Bool
    @State private var mode: TranslateMode = .translate
    @State private var source: SourceLanguage = .english
    @State private var input = ""
    @State private var output = ""
    @State private var answer = ""
    @State private var pronunciation = ""
    @State private var errorMessage = ""
    @State private var isLoading = false
    @State private var hasCopied = false

    private let endpoint = URL(string: "https://beyondimagination.co.technology/beyond-french/api/jaguar.php")!

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 18) {
                Text("French is the destination")
                    .font(.largeTitle.weight(.black))
                Text("Translate any phrase into French or ask for language guidance.")
                    .foregroundStyle(.secondary)

                Picker("Mode", selection: $mode) {
                    ForEach(TranslateMode.allCases) { option in
                        Text(option.title).tag(option)
                    }
                }
                .pickerStyle(.segmented)
                .onChange(of: mode) { _ in
                    output = ""
                    answer = ""
                    errorMessage = ""
                    pronunciation = ""
                }

                if mode == .translate {
                    HStack {
                        Picker("From", selection: $source) {
                            ForEach(SourceLanguage.allCases) { language in
                                Text(language.title).tag(language)
                            }
                        }
                        .tint(store.appTheme.accent)
                        Spacer()
                        Label("French", systemImage: "arrow.right")
                            .font(.subheadline.weight(.bold))
                            .foregroundStyle(store.appTheme.accent)
                    }
                    .padding(12)
                    .background(store.appTheme.cardFill, in: RoundedRectangle(cornerRadius: 14))
                }

                HStack {
                    Text(mode == .translate ? "YOUR PHRASE" : "ASK ABOUT FRENCH")
                        .font(.caption.weight(.black))
                        .tracking(1.4)
                        .foregroundStyle(store.appTheme.accent)
                    Spacer()
                    if !input.isEmpty {
                        Button {
                            input = ""
                        } label: {
                            Image(systemName: "xmark.circle.fill")
                                .foregroundStyle(.secondary)
                        }
                        .buttonStyle(.plain)
                        .accessibilityLabel("Clear text")
                    }
                }

                ZStack(alignment: .topLeading) {
                    if input.isEmpty {
                        Text(mode == .translate ? "Type any phrase in \(source.title)..." : "Ask about grammar, culture, or pronunciation (e.g., tu vs vous)...")
                            .foregroundStyle(.secondary.opacity(0.6))
                            .padding(.horizontal, 16)
                            .padding(.vertical, 20)
                            .allowsHitTesting(false)
                    }
                    TextEditor(text: $input)
                        .focused($isInputFocused)
                        .frame(minHeight: 120)
                        .scrollContentBackground(.hidden)
                        .padding(12)
                        .background(Color.white.opacity(0.08), in: RoundedRectangle(cornerRadius: 16))
                        .accessibilityLabel(mode == .translate ? "Phrase to translate" : "French language question")
                }

                Button {
                    isInputFocused = false
                    Task { await submit() }
                } label: {
                    HStack {
                        if isLoading { SwiftUI.ProgressView() }
                        Text(mode == .translate ? "Translate into French" : "Ask Question")
                    }
                    .frame(maxWidth: .infinity)
                }
                .buttonStyle(.borderedProminent)
                .controlSize(.large)
                .disabled(isLoading || input.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty)

                if !errorMessage.isEmpty {
                    HStack(spacing: 10) {
                        Image(systemName: "exclamationmark.triangle.fill")
                            .foregroundStyle(.orange)
                        Text(errorMessage)
                            .font(.subheadline)
                            .foregroundStyle(.primary)
                    }
                    .padding(14)
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .background(Color.orange.opacity(0.12), in: RoundedRectangle(cornerRadius: 14))
                }

                if !answer.isEmpty {
                    VStack(alignment: .leading, spacing: 10) {
                        Text("ANSWER")
                            .font(.caption.weight(.black))
                            .foregroundStyle(store.appTheme.accent)
                        Text(answer)
                            .font(.body)
                            .lineSpacing(3)
                            .textSelection(.enabled)
                    }
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .padding(18)
                    .background(store.appTheme.cardFill, in: RoundedRectangle(cornerRadius: 18))
                }

                if !output.isEmpty {
                    VStack(alignment: .leading, spacing: 12) {
                        HStack {
                            Text(mode == .translate ? "FRENCH" : "FRENCH PHRASE")
                                .font(.caption.weight(.black))
                                .foregroundStyle(store.appTheme.accent)
                            Spacer()
                            Button {
                                UIPasteboard.general.string = output
                                withAnimation { hasCopied = true }
                                DispatchQueue.main.asyncAfter(deadline: .now() + 2) {
                                    withAnimation { hasCopied = false }
                                }
                            } label: {
                                Label(hasCopied ? "Copied" : "Copy", systemImage: hasCopied ? "checkmark" : "doc.on.doc")
                                    .font(.caption.weight(.bold))
                                    .foregroundStyle(hasCopied ? .green : store.appTheme.accent)
                            }
                            .buttonStyle(.bordered)
                            .buttonBorderShape(.capsule)
                            .controlSize(.mini)
                        }

                        Text(output)
                            .font(.title3.weight(.bold))
                            .textSelection(.enabled)

                        if !pronunciation.isEmpty {
                            Text(pronunciation)
                                .font(.subheadline)
                                .foregroundStyle(.secondary)
                        }

                        Button {
                            store.speak(output, language: "fr-FR", character: "louis")
                        } label: {
                            Label("Listen with Louis", systemImage: "speaker.wave.2.fill")
                                .font(.subheadline.weight(.semibold))
                        }
                        .buttonStyle(.bordered)
                        .tint(store.appTheme.accent)
                        .controlSize(.small)
                    }
                    .frame(maxWidth: .infinity, alignment: .leading)
                    .padding(18)
                    .background(store.appTheme.cardFill, in: RoundedRectangle(cornerRadius: 18))
                }
            }
            .padding(20)
        }
        .contentShape(Rectangle())
        .onTapGesture {
            isInputFocused = false
        }
        .scrollDismissesKeyboard(.interactively)
        .background(store.appTheme.appBackground.ignoresSafeArea())
        .navigationTitle("Translate")
        .navigationBarTitleDisplayMode(.inline)
        .toolbar {
            ToolbarItemGroup(placement: .keyboard) {
                Spacer()
                Button("Done") {
                    isInputFocused = false
                }
                .fontWeight(.semibold)
            }
        }
    }

    private func submit() async {
        isInputFocused = false
        let text = input.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !text.isEmpty else { return }
        isLoading = true
        errorMessage = ""
        output = ""
        answer = ""
        pronunciation = ""
        defer { isLoading = false }

        var request = URLRequest(url: endpoint)
        request.httpMethod = "POST"
        request.setValue("application/json", forHTTPHeaderField: "Content-Type")
        request.httpBody = try? JSONSerialization.data(withJSONObject: [
            "input": text,
            "from": mode == .ask ? "french" : source.rawValue,
            "to": "french",
            "mode": mode == .ask ? "question" : "translate"
        ])
        do {
            let (data, response) = try await URLSession.shared.data(for: request)
            let json = try JSONSerialization.jsonObject(with: data) as? [String: Any]
            guard let http = response as? HTTPURLResponse, (200..<300).contains(http.statusCode) else {
                errorMessage = json?["message"] as? String ?? "Translation is unavailable. Try again later."
                return
            }
            let model = json?["response"] as? [String: Any]
            let trans = (json?["translation"] as? String)
                ?? (model?["translation"] as? String)
            let msg = (json?["message"] as? String)
                ?? (model?["message"] as? String)

            pronunciation = (json?["pronunciation"] as? String)
                ?? (model?["pronunciation"] as? String)
                ?? ""

            if mode == .ask {
                answer = msg ?? ""
                output = trans ?? ""
            } else {
                if let trans = trans, !trans.isEmpty {
                    output = trans
                } else if let fallback = offlineTranslation(for: text) {
                    output = fallback
                } else {
                    errorMessage = msg ?? "No French translation was returned."
                }
            }
        } catch {
            if let fallback = offlineTranslation(for: text) {
                output = fallback
                pronunciation = ""
            } else {
                errorMessage = "Translation is unavailable offline. Try a word from the Dictionary."
            }
        }
    }

    private func offlineTranslation(for text: String) -> String? {
        let key = text.trimmingCharacters(in: .whitespacesAndNewlines)
        return store.dictionary.first { word in
            [word.english, word.french, word.spanish, word.kreyol, word.patois]
                .contains { $0.compare(key, options: [.caseInsensitive, .diacriticInsensitive]) == .orderedSame }
        }?.french
    }
}
