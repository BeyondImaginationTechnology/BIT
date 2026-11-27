<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=30, stale-while-revalidate=120');

$slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($_GET['slug'] ?? '')));
$channels = json_decode((string)file_get_contents(dirname(__DIR__) . '/data/channels.json'), true) ?: [];
$schedules = json_decode((string)file_get_contents(dirname(__DIR__) . '/data/channel-schedules.json'), true) ?: [];
$channel = null;
foreach ($channels as $candidate) {
    if (($candidate['slug'] ?? '') === $slug) { $channel = $candidate; break; }
}
if (!$channel) {
    http_response_code(404);
    echo json_encode(['ok'=>false, 'error'=>'Unknown channel']);
    exit;
}

require_once dirname(__DIR__) . '/includes/eight-channel-guide.php';

$timezone = new DateTimeZone('America/Vancouver');
$now = new DateTimeImmutable('now', $timezone);
$minutesSinceMidnight = ((int)$now->format('G') * 60) + (int)$now->format('i');
$schedule = beyond_tv_channel_resolved_rows($slug, $channel);
$currentIndex = 0;
foreach ($schedule as $index => $block) {
    $start = (float)($block['start'] ?? 0) * 60;
    $end = (float)($block['end'] ?? 24) * 60;
    $matches = $end > $start ? ($minutesSinceMidnight >= $start && $minutesSinceMidnight < $end) : ($minutesSinceMidnight >= $start || $minutesSinceMidnight < $end);
    if ($matches) { $currentIndex = (int)$index; break; }
}
$fallbackCurrent = ['icon'=>$channel['icon'] ?? '▶', 'title'=>$channel['now'] ?? 'Live now', 'lineup'=>$channel['now'] ?? 'Live now'];
$fallbackNext = ['title'=>$channel['up_next'] ?? 'Next scheduled program'];
$current = $schedule[$currentIndex] ?? $fallbackCurrent;
$next = $schedule ? ($schedule[($currentIndex + 1) % count($schedule)] ?? $fallbackNext) : $fallbackNext;
$embedUrl = null;
if (!empty($channel['embed_url'])) {
    $embedUrl = (string)$channel['embed_url'];
} elseif (($channel['source_type'] ?? '') === 'youtube_playlist_embed' && !empty($channel['youtube_playlist_id'])) {
    $query = [
        'list' => (string)$channel['youtube_playlist_id'],
        'autoplay' => 1,
        'mute' => 1,
        'controls' => 1,
        'rel' => 0,
        'playsinline' => 1,
        'enablejsapi' => 1,
    ];
    $embedUrl = 'https://www.youtube-nocookie.com/embed/videoseries?' . http_build_query($query);
} elseif (($channel['source_type'] ?? '') === 'youtube_embed' && !empty($channel['youtube_id'])) {
    $youtubeId = (string)$channel['youtube_id'];
    $playlistId = trim((string)($channel['youtube_playlist_id'] ?? ''));
    $query = [
        'autoplay'=>!empty($channel['youtube_autoplay']) ? 1 : 0,
        'mute'=>!empty($channel['youtube_muted']) ? 1 : 0,
        'controls'=>1,
        'rel'=>0,
        'playsinline'=>1,
        'enablejsapi'=>1,
    ];
    if ($playlistId !== '') $query['list'] = $playlistId;
    if (strpos($youtubeId, '?') !== false) {
        $embedUrl = 'https://www.youtube-nocookie.com/embed/' . $youtubeId . '&' . http_build_query($query);
    } else {
        $embedUrl = 'https://www.youtube-nocookie.com/embed/' . rawurlencode($youtubeId)
            . '?' . http_build_query($query);
    }
}

echo json_encode([
    'ok'=>true,
    'mode'=>'scheduled-live',
    'timezone'=>'America/Vancouver',
    'server_time'=>$now->format(DATE_ATOM),
    'channel'=>['slug'=>$slug, 'name'=>$channel['name'] ?? $slug],
    'state'=>array_filter([
        'current'=>$current,
        'next'=>$next,
        'embed_url'=>$embedUrl,
        'schedule'=>$schedule,
    ], static fn($value): bool => $value !== null),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
