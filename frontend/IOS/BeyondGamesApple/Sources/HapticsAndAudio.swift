import Foundation
import UIKit
import AVFoundation

public final class HapticsAndAudio {
    public static let shared = HapticsAndAudio()

    private let speechSynthesizer = AVSpeechSynthesizer()

    private init() {}

    public func tap(style: UIImpactFeedbackGenerator.FeedbackStyle = .medium, enabled: Bool = true) {
        guard enabled else { return }
        let generator = UIImpactFeedbackGenerator(style: style)
        generator.prepare()
        generator.impactOccurred()
    }

    public func notify(_ type: UINotificationFeedbackGenerator.FeedbackType, enabled: Bool = true) {
        guard enabled else { return }
        let generator = UINotificationFeedbackGenerator()
        generator.prepare()
        generator.notificationOccurred(type)
    }

    public func speakFrench(_ text: String, enabled: Bool = true) {
        guard enabled else { return }
        if speechSynthesizer.isSpeaking {
            speechSynthesizer.stopSpeaking(at: .immediate)
        }
        let utterance = AVSpeechUtterance(string: text)
        utterance.voice = AVSpeechSynthesisVoice(language: "fr-CA") ?? AVSpeechSynthesisVoice(language: "fr-FR")
        utterance.rate = 0.46
        utterance.pitchMultiplier = 1.02
        speechSynthesizer.speak(utterance)
    }
}
