<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

$timezone = new DateTimeZone('America/Vancouver');
$now = new DateTimeImmutable('now', $timezone);
$minutes = ((int)$now->format('G') * 60) + (int)$now->format('i');

// 24-hour timeblock schedule (America/Vancouver)
$blocks = [
    [
        'start' => 0,
        'end' => 270, // 00:00 - 04:30
        'window' => '12:00 AM – 4:30 AM',
        'block_name' => 'Beyond After Dark',
        'icon' => '🌙',
        'slug' => 'beyond-after-dark',
        'endpoint' => 'channel-stream.php?slug=beyond-after-dark',
    ],
    [
        'start' => 270,
        'end' => 360, // 04:30 - 06:00
        'window' => '4:30 AM – 6:00 AM',
        'block_name' => 'Morning Calm & Health',
        'icon' => '🌿',
        'slug' => 'beyond-health',
        'endpoint' => 'schedule-live.php?slug=beyond-health',
    ],
    [
        'start' => 360,
        'end' => 420, // 06:00 - 07:00
        'window' => '6:00 AM – 7:00 AM',
        'block_name' => 'Beyond News Morning',
        'icon' => '📰',
        'slug' => 'global-news',
        'endpoint' => 'schedule-live.php?slug=global-news',
    ],
    [
        'start' => 420,
        'end' => 480, // 07:00 - 08:00
        'window' => '7:00 AM – 8:00 AM',
        'block_name' => 'Morning Calm & Health',
        'icon' => '🌿',
        'slug' => 'beyond-health',
        'endpoint' => 'schedule-live.php?slug=beyond-health',
    ],
    [
        'start' => 480,
        'end' => 660, // 08:00 - 11:00
        'window' => '8:00 AM – 11:00 AM',
        'block_name' => 'Preschool & Learning',
        'icon' => '🐾',
        'slug' => 'bubble-guppies',
        'endpoint' => 'bluey-live.php',
    ],
    [
        'start' => 660,
        'end' => 960, // 11:00 AM - 4:00 PM
        'window' => '11:00 AM – 4:00 PM',
        'block_name' => 'Daytime Discovery',
        'icon' => '🛰️',
        'slug' => 'space-tv',
        'endpoint' => 'space-live.php',
    ],
    [
        'start' => 960,
        'end' => 1080, // 4:00 PM - 6:00 PM
        'window' => '4:00 PM – 6:00 PM',
        'block_name' => 'Afternoon Animation',
        'icon' => '📺',
        'slug' => 'beyond-cartoons',
        'endpoint' => 'beyond-cartoons-live.php',
    ],
    [
        'start' => 1080,
        'end' => 1140, // 6:00 PM - 7:00 PM
        'window' => '6:00 PM – 7:00 PM',
        'block_name' => 'Beyond News Evening',
        'icon' => '📰',
        'slug' => 'global-news',
        'endpoint' => 'schedule-live.php?slug=global-news',
    ],
    [
        'start' => 1140,
        'end' => 1440, // 7:00 PM - 12:00 AM
        'window' => '7:00 PM – 12:00 AM',
        'block_name' => 'Primetime',
        'icon' => '🎭',
        'slug' => 'beyond-comedy',
        'endpoint' => 'channel-stream.php?slug=beyond-comedy',
    ],
];

$activeBlock = $blocks[0];
$nextBlock = $blocks[1];
foreach ($blocks as $i => $block) {
    if ($minutes >= $block['start'] && $minutes < $block['end']) {
        $activeBlock = $block;
        $nextBlock = $blocks[($i + 1) % count($blocks)];
        break;
    }
}

// Resolve the active block's live payload internally
$_GET['slug'] = $activeBlock['slug'];
$targetScript = __DIR__ . '/' . strtok($activeBlock['endpoint'], '?');
$payload = [];
if (is_file($targetScript)) {
    ob_start();
    include $targetScript;
    $raw = (string)ob_get_clean();
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $payload = $decoded;
    }
}

$state = is_array($payload['state'] ?? null) ? $payload['state'] : [];
$state['block_name'] = $activeBlock['block_name'];
$state['block_window'] = $activeBlock['window'];
$state['active_channel_slug'] = $activeBlock['slug'];
$state['next_block'] = [
    'name' => $nextBlock['block_name'],
    'window' => $nextBlock['window'],
    'icon' => $nextBlock['icon'],
];

echo json_encode([
    'ok' => true,
    'channel' => 'beyond-tv-live',
    'number' => 0,
    'mode' => 'timeblock-broadcast',
    'timezone' => 'America/Vancouver',
    'server_time' => $now->format(DATE_ATOM),
    'block' => $activeBlock,
    'next_block' => $nextBlock,
    'state' => $state,
    'sources' => $payload['sources'] ?? ($state['sources'] ?? []),
    'start_offset' => $payload['start_offset'] ?? ($state['start_offset'] ?? 0),
    'player_url' => $payload['player_url'] ?? ($state['player_url'] ?? null),
    'embed_url' => $payload['embed_url'] ?? ($state['embed_url'] ?? null),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
