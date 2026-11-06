@preconcurrency import AVFoundation
@preconcurrency import Foundation
@preconcurrency import MediaPlayer
@preconcurrency import ObjectiveC
import UIKit

@MainActor
final class AudioPlayer: NSObject {
    private let player = AVPlayer()
    private var currentURL: URL?
    private var endObserver: NSObjectProtocol?
    private var failureObserver: NSObjectProtocol?
    private var timeObserverToken: Any?
    private var isConfigured = false
    private var lastArtworkURL: URL?
    private var currentArtwork: MPMediaItemArtwork?

    var onPlaybackFinished: (() -> Void)?
    var onTimeUpdate: ((_ current: Double, _ duration: Double) -> Void)?
    var onRemotePlay: (() -> Void)?
    var onRemotePause: (() -> Void)?
    var onRemoteNext: (() -> Void)?
    var onRemotePrevious: (() -> Void)?
    var onRemoteSeek: ((_ targetSeconds: Double) -> Void)?

    override init() {
        super.init()
        player.actionAtItemEnd = .none
        setupAudioSessionObservers()
    }

    func configureForBackgroundPlayback() {
        guard !isConfigured else { return }
        isConfigured = true

        do {
            let session = AVAudioSession.sharedInstance()
            try session.setCategory(.playback, mode: .default, options: [])
            try session.setActive(true)
        } catch {
            print("Unable to configure audio session: \(error.localizedDescription)")
        }

        setupRemoteCommands()
    }

    private func setupAudioSessionObservers() {
        NotificationCenter.default.addObserver(
            forName: AVAudioSession.interruptionNotification,
            object: AVAudioSession.sharedInstance(),
            queue: .main
        ) { [weak self] notification in
            guard let self,
                  let userInfo = notification.userInfo,
                  let typeValue = userInfo[AVAudioSessionInterruptionTypeKey] as? UInt,
                  let type = AVAudioSession.InterruptionType(rawValue: typeValue) else {
                return
            }
            if type == .ended {
                if let optionsValue = userInfo[AVAudioSessionInterruptionOptionKey] as? UInt {
                    let options = AVAudioSession.InterruptionOptions(rawValue: optionsValue)
                    if options.contains(.shouldResume) {
                        self.player.play()
                    }
                }
            }
        }
    }

    private func setupRemoteCommands() {
        let commandCenter = MPRemoteCommandCenter.shared()

        commandCenter.playCommand.isEnabled = true
        commandCenter.playCommand.addTarget { [weak self] _ in
            Task { @MainActor in
                self?.onRemotePlay?()
            }
            return .success
        }

        commandCenter.pauseCommand.isEnabled = true
        commandCenter.pauseCommand.addTarget { [weak self] _ in
            Task { @MainActor in
                self?.onRemotePause?()
            }
            return .success
        }

        commandCenter.togglePlayPauseStatusCommand.isEnabled = true
        commandCenter.togglePlayPauseStatusCommand.addTarget { [weak self] _ in
            Task { @MainActor in
                self?.onRemotePlay?()
            }
            return .success
        }

        commandCenter.nextTrackCommand.isEnabled = true
        commandCenter.nextTrackCommand.addTarget { [weak self] _ in
            Task { @MainActor in
                self?.onRemoteNext?()
            }
            return .success
        }

        commandCenter.previousTrackCommand.isEnabled = true
        commandCenter.previousTrackCommand.addTarget { [weak self] _ in
            Task { @MainActor in
                self?.onRemotePrevious?()
            }
            return .success
        }

        commandCenter.changePlaybackPositionCommand.isEnabled = true
        commandCenter.changePlaybackPositionCommand.addTarget { [weak self] event in
            guard let self, let posEvent = event as? MPChangePlaybackPositionCommandEvent else {
                return .commandFailed
            }
            Task { @MainActor in
                self.seek(to: posEvent.positionTime)
                self.onRemoteSeek?(posEvent.positionTime)
            }
            return .success
        }
    }

    func play(url: URL, title: String? = nil, artist: String? = nil, durationSeconds: Int? = nil, artworkURL: URL? = nil) {
        try? AVAudioSession.sharedInstance().setActive(true)

        if currentURL == url {
            let currentSec = player.currentTime().seconds
            let totalSec = player.currentItem?.duration.seconds ?? 0
            if totalSec > 0 && currentSec >= totalSec - 1.0 {
                player.seek(to: .zero)
            }
            player.play()
            updateNowPlaying(title: title, artist: artist, durationSeconds: durationSeconds, isPlaying: true, artworkURL: artworkURL)
            return
        }

        currentURL = url
        removeObservers()

        let item = AVPlayerItem(url: url)
        endObserver = NotificationCenter.default.addObserver(
            forName: .AVPlayerItemDidPlayToEndTime,
            object: item,
            queue: .main
        ) { [weak self] _ in
            Task { @MainActor in
                self?.onPlaybackFinished?()
            }
        }

        failureObserver = NotificationCenter.default.addObserver(
            forName: .AVPlayerItemFailedToPlayToEndTime,
            object: item,
            queue: .main
        ) { [weak self] _ in
            Task { @MainActor in
                self?.onPlaybackFinished?()
            }
        }

        player.replaceCurrentItem(with: item)
        setupTimeObserver()
        player.play()
        updateNowPlaying(title: title, artist: artist, durationSeconds: durationSeconds, isPlaying: true, artworkURL: artworkURL)
    }

    func seek(to seconds: Double) {
        let time = CMTime(seconds: max(0, seconds), preferredTimescale: 600)
        player.seek(to: time)
        updateNowPlayingElapsedAndRate(seconds: max(0, seconds), isPlaying: player.timeControlStatus == .playing)
    }

    func pause() {
        player.pause()
        updateNowPlayingPlaybackRate(0.0)
    }

    func stop() {
        player.pause()
        removeObservers()
        player.replaceCurrentItem(with: nil)
        currentURL = nil
        lastArtworkURL = nil
        currentArtwork = nil
        MPNowPlayingInfoCenter.default().nowPlayingInfo = nil
    }

    private func setupTimeObserver() {
        if let timeObserverToken {
            player.removeTimeObserver(timeObserverToken)
            self.timeObserverToken = nil
        }
        let interval = CMTime(seconds: 0.5, preferredTimescale: 600)
        timeObserverToken = player.addPeriodicTimeObserver(forInterval: interval, queue: .main) { [weak self] time in
            guard let self else { return }
            let cur = time.seconds
            let dur = self.player.currentItem?.duration.seconds ?? 0
            self.onTimeUpdate?(cur.isFinite && !cur.isNaN ? cur : 0, dur.isFinite && !dur.isNaN ? dur : 0)
        }
    }

    private func removeObservers() {
        if let endObserver {
            NotificationCenter.default.removeObserver(endObserver)
            self.endObserver = nil
        }
        if let failureObserver {
            NotificationCenter.default.removeObserver(failureObserver)
            self.failureObserver = nil
        }
        if let timeObserverToken {
            player.removeTimeObserver(timeObserverToken)
            self.timeObserverToken = nil
        }
    }

    func updateNowPlaying(title: String?, artist: String?, durationSeconds: Int?, isPlaying: Bool, artworkURL: URL? = nil) {
        guard let title else { return }
        var info: [String: Any] = [
            MPMediaItemPropertyTitle: title,
            MPNowPlayingInfoPropertyPlaybackRate: isPlaying ? 1.0 : 0.0,
            MPNowPlayingInfoPropertyElapsedPlaybackTime: player.currentTime().seconds
        ]
        if let artist, !artist.isEmpty {
            info[MPMediaItemPropertyArtist] = artist
        }
        if let duration = durationSeconds, duration > 0 {
            info[MPMediaItemPropertyPlaybackDuration] = Double(duration)
        } else if let curDuration = player.currentItem?.duration.seconds, curDuration.isFinite && curDuration > 0 {
            info[MPMediaItemPropertyPlaybackDuration] = curDuration
        }

        if let currentArtwork {
            info[MPMediaItemPropertyArtwork] = currentArtwork
        }

        MPNowPlayingInfoCenter.default().nowPlayingInfo = info

        if let artworkURL, artworkURL != lastArtworkURL {
            lastArtworkURL = artworkURL
            loadArtwork(from: artworkURL, fallbackTitle: title)
        } else if artworkURL == nil && currentArtwork == nil {
            generateDefaultArtwork(for: title)
        }
    }

    private func updateNowPlayingPlaybackRate(_ rate: Double) {
        guard var info = MPNowPlayingInfoCenter.default().nowPlayingInfo else { return }
        info[MPNowPlayingInfoPropertyPlaybackRate] = rate
        info[MPNowPlayingInfoPropertyElapsedPlaybackTime] = player.currentTime().seconds
        MPNowPlayingInfoCenter.default().nowPlayingInfo = info
    }

    private func updateNowPlayingElapsedAndRate(seconds: Double, isPlaying: Bool) {
        guard var info = MPNowPlayingInfoCenter.default().nowPlayingInfo else { return }
        info[MPNowPlayingInfoPropertyPlaybackRate] = isPlaying ? 1.0 : 0.0
        info[MPNowPlayingInfoPropertyElapsedPlaybackTime] = seconds
        MPNowPlayingInfoCenter.default().nowPlayingInfo = info
    }

    private func loadArtwork(from url: URL, fallbackTitle: String) {
        Task { [weak self] in
            do {
                let (data, _) = try await URLSession.shared.data(from: url)
                guard let image = UIImage(data: data) else {
                    self?.generateDefaultArtwork(for: fallbackTitle)
                    return
                }
                let artwork = MPMediaItemArtwork(boundsSize: image.size) { _ in image }
                self?.currentArtwork = artwork
                if var currentInfo = MPNowPlayingInfoCenter.default().nowPlayingInfo {
                    currentInfo[MPMediaItemPropertyArtwork] = artwork
                    MPNowPlayingInfoCenter.default().nowPlayingInfo = currentInfo
                }
            } catch {
                self?.generateDefaultArtwork(for: fallbackTitle)
            }
        }
    }

    private func generateDefaultArtwork(for title: String) {
        let size = CGSize(width: 512, height: 512)
        let renderer = UIGraphicsImageRenderer(size: size)
        let image = renderer.image { context in
            let rect = CGRect(origin: .zero, size: size)
            // Cyberpunk obsidian gradient
            let colors = [
                UIColor(red: 0.040, green: 0.042, blue: 0.068, alpha: 1.0).cgColor,
                UIColor(red: 0.080, green: 0.088, blue: 0.138, alpha: 1.0).cgColor
            ] as CFArray
            let colorSpace = CGColorSpaceCreateDeviceRGB()
            if let gradient = CGGradient(colorsSpace: colorSpace, colors: colors, locations: [0.0, 1.0]) {
                context.cgContext.drawLinearGradient(gradient, start: .zero, end: CGPoint(x: size.width, y: size.height), options: [])
            }

            // Draw cyan neon accent circle
            let circleRect = CGRect(x: 106, y: 106, width: 300, height: 300)
            context.cgContext.setStrokeColor(UIColor(red: 0.0, green: 0.94, blue: 1.0, alpha: 0.6).cgColor)
            context.cgContext.setLineWidth(6)
            context.cgContext.strokeEllipse(in: circleRect)

            // Draw waveform / music note symbol
            if let symbol = UIImage(systemName: "waveform")?.withTintColor(UIColor(red: 0.0, green: 0.94, blue: 1.0, alpha: 1.0), renderingMode: .alwaysOriginal) {
                let symbolRect = CGRect(x: 166, y: 166, width: 180, height: 180)
                symbol.draw(in: symbolRect)
            }
        }
        let artwork = MPMediaItemArtwork(boundsSize: size) { _ in image }
        currentArtwork = artwork
        if var currentInfo = MPNowPlayingInfoCenter.default().nowPlayingInfo {
            currentInfo[MPMediaItemPropertyArtwork] = artwork
            MPNowPlayingInfoCenter.default().nowPlayingInfo = currentInfo
        }
    }
}
