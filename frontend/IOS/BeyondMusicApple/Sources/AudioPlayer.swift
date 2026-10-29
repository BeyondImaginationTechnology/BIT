@preconcurrency import AVFoundation
@preconcurrency import Foundation
@preconcurrency import MediaPlayer
@preconcurrency import ObjectiveC

@MainActor
final class AudioPlayer: NSObject {
    private let player = AVPlayer()
    private var currentURL: URL?
    private var endObserver: NSObjectProtocol?
    private var failureObserver: NSObjectProtocol?
    private var timeObserverToken: Any?
    private var isConfigured = false

    var onPlaybackFinished: (() -> Void)?
    var onTimeUpdate: ((_ current: Double, _ duration: Double) -> Void)?
    var onRemotePlay: (() -> Void)?
    var onRemotePause: (() -> Void)?
    var onRemoteNext: (() -> Void)?
    var onRemotePrevious: (() -> Void)?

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
    }

    func play(url: URL, title: String? = nil, artist: String? = nil, durationSeconds: Int? = nil) {
        try? AVAudioSession.sharedInstance().setActive(true)

        if currentURL == url {
            let currentSec = player.currentTime().seconds
            let totalSec = player.currentItem?.duration.seconds ?? 0
            if totalSec > 0 && currentSec >= totalSec - 1.0 {
                player.seek(to: .zero)
            }
            player.play()
            updateNowPlaying(title: title, artist: artist, durationSeconds: durationSeconds, isPlaying: true)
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
        updateNowPlaying(title: title, artist: artist, durationSeconds: durationSeconds, isPlaying: true)
    }

    func seek(to seconds: Double) {
        let time = CMTime(seconds: max(0, seconds), preferredTimescale: 600)
        player.seek(to: time)
        updateNowPlayingPlaybackRate(player.timeControlStatus == .playing ? 1.0 : 0.0)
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

    func updateNowPlaying(title: String?, artist: String?, durationSeconds: Int?, isPlaying: Bool) {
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
        MPNowPlayingInfoCenter.default().nowPlayingInfo = info
    }

    private func updateNowPlayingPlaybackRate(_ rate: Double) {
        guard var info = MPNowPlayingInfoCenter.default().nowPlayingInfo else { return }
        info[MPNowPlayingInfoPropertyPlaybackRate] = rate
        info[MPNowPlayingInfoPropertyElapsedPlaybackTime] = player.currentTime().seconds
        MPNowPlayingInfoCenter.default().nowPlayingInfo = info
    }
}
